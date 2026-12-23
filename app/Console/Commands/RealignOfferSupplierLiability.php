<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * يعيد أسطر التزام سندات الأمانات من حسابات الأطراف المستقلة (2201 للمورد و2203 للعميل)
 * إلى حساب الأمانات المربوط بمستودع سند العرض (حسب نوع السند: مجوهرات/ساعات)، متفرّعًا على
 * نوع الطرف المصدر: سندات أمانات العملاء لأسطر العميل، وسندات أمانات الموردين لأسطر المورد.
 *
 * يلزم فقط للقواعد التي رُحِّلت عليها سندات عرض بالكود القديم — سواء عبر مهاجرة نقل الأرصدة
 * التي كانت تحمل التاريخ 2026_09_07_120000 (حُذفت مع عكس القرار)، أو بترحيل تم قبل هذا
 * الإصلاح. بدونه يبقى التزام أصلي على حساب وتُرحَّل مرتجعاته/دفعاته على حساب آخر، فلا
 * يتصفّى أي منهما.
 *
 * أسطر 2203 الناتجة عن فواتير شراء من عميل (source_type = purchase_invoice) خارج النطاق
 * عمدًا — الفلترة بمصدر القيد، فما يُنقل إلا ما نشأ من دورة الأمانات.
 *
 * افتراضيًا محاكاة فقط (dry run)؛ التنفيذ الفعلي بـ--execute وداخل معاملة واحدة.
 */
class RealignOfferSupplierLiability extends Command
{
    protected $signature = 'offers:realign-supplier-liability
        {--workspace= : مساحة العمل المطلوب معالجتها}
        {--execute : تنفيذ النقل فعليًا؛ بدون هذا الخيار تُعرض محاكاة فقط}';

    protected $description = 'ينقل أسطر التزام الأمانات من حسابات الأطراف (2201/2203) إلى حساب سندات الأمانات بمستودع سند العرض حسب نوع الطرف المصدر';

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');

        $workspaceIds = DB::table('accounting_journal_entries')->distinct()->pluck('workspace_id')->filter()->values();
        if ($this->option('workspace')) {
            $workspaceIds = collect([(int) $this->option('workspace')]);
        }

        $totalMoved = 0;
        $totalSkipped = 0;

        foreach ($workspaceIds as $workspaceId) {
            [$moved, $skipped] = $this->handleWorkspace((int) $workspaceId, $execute);
            $totalMoved += $moved;
            $totalSkipped += $skipped;
        }

        $this->newLine();
        if ($totalMoved === 0 && $totalSkipped === 0) {
            $this->info('لا توجد أسطر التزام أمانات على حسابات 2201/2203 — لا شيء للنقل.');

            return self::SUCCESS;
        }

        $this->line(($execute ? 'تم نقل ' : 'سيُنقل ').$totalMoved.' سطر.');
        if ($totalSkipped > 0) {
            $this->warn($totalSkipped.' سطر تعذّر تحديد مستودعه — راجعها يدويًا قبل الاعتماد على الأرصدة.');
        }
        if (! $execute) {
            $this->comment('محاكاة فقط. أعد التشغيل مع --execute للتنفيذ.');
        }

        return $totalSkipped > 0 && $execute ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function handleWorkspace(int $workspaceId, bool $execute): array
    {
        $candidates = DB::table('accounting_journal_entry_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.accounting_account_id')
            ->where('e.workspace_id', $workspaceId)
            ->whereIn('l.party_type', ['supplier', 'customer'])
            ->where(function ($q) {
                $q->where('a.code', 'like', '2201%')->orWhere('a.code', 'like', '2203%');
            })
            ->where(function ($q) {
                $q->whereIn('e.source_type', ['offer_voucher', 'offer_return', 'customer_payout_payment'])
                    ->orWhere('l.description', 'like', 'نصيب ربح القطعة%');
            })
            ->get([
                'l.id', 'l.debit', 'l.credit', 'l.description', 'l.accounting_account_id', 'l.party_type',
                'e.source_type', 'e.source_id', 'e.entry_no',
            ]);

        if ($candidates->isEmpty()) {
            return [0, 0];
        }

        $this->line('مساحة العمل '.$workspaceId.': '.$candidates->count().' سطر مرشّح.');

        $moves = [];
        $skipped = 0;

        foreach ($candidates as $line) {
            $warehouseId = $this->resolveWarehouseId($workspaceId, $line);

            // الحساب الهدف يتبع نوع الطرف المصدر تمامًا مثل الترحيل الجديد: سندات أمانات
            // العملاء لأسطر العميل، وسندات أمانات الموردين لأسطر المورد.
            $targetColumn = $line->party_type === 'customer'
                ? 'offer_liability_customer_account_id'
                : 'offer_liability_supplier_account_id';

            $targetAccountId = $warehouseId
                ? DB::table('warehouses')->where('id', $warehouseId)->value($targetColumn)
                : null;

            if (! $targetAccountId) {
                $skipped++;
                $this->warn('  تعذّر: قيد '.$line->entry_no.' سطر #'.$line->id.' ('.$line->source_type.')'
                    .($warehouseId ? ' — المستودع '.$warehouseId.' غير مربوط بحساب سندات أمانات '.($line->party_type === 'customer' ? 'العملاء' : 'الموردين') : ' — تعذّر تحديد المستودع'));

                continue;
            }

            if ((int) $targetAccountId === (int) $line->accounting_account_id) {
                continue;
            }

            $moves[] = ['line_id' => $line->id, 'account_id' => (int) $targetAccountId];
            $this->line('  قيد '.$line->entry_no.' سطر #'.$line->id.' → حساب '.$targetAccountId
                .' (مبلغ '.max((float) $line->debit, (float) $line->credit).')');
        }

        if ($execute && $moves !== []) {
            DB::transaction(function () use ($moves) {
                foreach ($moves as $move) {
                    DB::table('accounting_journal_entry_lines')
                        ->where('id', $move['line_id'])
                        ->update(['accounting_account_id' => $move['account_id'], 'updated_at' => now()]);
                }
            });
        }

        return [count($moves), $skipped];
    }

    /**
     * مستودع سطر سند العرض الذي يخصّه هذا السطر. الترتيب مقصود: كود القطعة بالوصف أدقّ
     * مصدر حين يوجد (دفعات الصرف ونصيب الربح)، وإلا يُشتق من مستند القيد نفسه.
     */
    private function resolveWarehouseId(int $workspaceId, object $line): ?int
    {
        if ($warehouseId = $this->warehouseFromDescription($workspaceId, $line->description)) {
            return $warehouseId;
        }

        $voucherId = match ($line->source_type) {
            'offer_voucher' => (int) $line->source_id,
            'offer_return' => (int) DB::table('offer_returns')->where('id', $line->source_id)->value('offer_voucher_id'),
            default => null,
        };

        if (! $voucherId) {
            return null;
        }

        $amount = round(max((float) $line->debit, (float) $line->credit), 2);

        $subtotals = DB::table('offer_voucher_lines')
            ->where('offer_voucher_id', $voucherId)
            ->selectRaw('warehouse_id, SUM(cost) as total')
            ->groupBy('warehouse_id')
            ->get()
            ->pluck('total', 'warehouse_id');

        if ($subtotals->count() === 1) {
            return (int) $subtotals->keys()->first();
        }

        // سند بأكثر من نوع: السطر أُنشئ بمبلغ مساوٍ لمجموع مستودعه، فالمطابقة بالمبلغ حاسمة
        // ما لم يتساوَ مستودعان بنفس المبلغ — عندها نتركه للمراجعة اليدوية.
        $matches = $subtotals->filter(fn ($sum) => abs(round((float) $sum, 2) - $amount) < 0.01);

        return $matches->count() === 1 ? (int) $matches->keys()->first() : null;
    }

    private function warehouseFromDescription(int $workspaceId, ?string $description): ?int
    {
        if (! $description || ! preg_match('/القطعة\s+(\S+)/u', $description, $m)) {
            return null;
        }

        return DB::table('jewelry_items as i')
            ->join('offer_voucher_lines as ol', 'ol.id', '=', 'i.offer_voucher_line_id')
            ->where('i.workspace_id', $workspaceId)
            ->where('i.item_code', $m[1])
            ->value('ol.warehouse_id');
    }
}
