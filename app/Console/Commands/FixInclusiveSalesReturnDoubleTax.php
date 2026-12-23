<?php

namespace App\Console\Commands;

use App\Models\SalesReturn;
use App\Models\Workspace;
use App\Services\AccountingPostingService;
use App\Services\CashDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * تصحيح مرتجعات البيع المُرحَّلة قبل إصلاح 2026-10-30 على فواتير «الضريبة شاملة» (inclusive): كان المرتجع يجمع
 * `line_total` (شاملًا الضريبة) مع `line_tax` فتتكرر الضريبة، فيُسجَّل «مردودات المبيعات» بالإجمالي بدل الصافي، ويُسجَّل
 * المبلغ المستحق للعميل (وسند صرف الرد المرتبط) بالإجمالي + الضريبة بدل الإجمالي.
 *
 * التصحيح **في مكان القيد نفسه** (نفس رقم القيد والروابط، عبر rebuildDocumentEntry) وليس بقيد عكسي أو تسوية:
 *  - سطر مردودات المبيعات: مدين = الإجمالي − الضريبة.
 *  - سطر المستحق للعميل: دائن = الإجمالي.
 *  - سند الصرف المرتبط (إن وُجد): مبلغه = الإجمالي، وقيده يُعاد بناؤه عبر خدمة السندات.
 * تُصحَّح الدفاتر فقط؛ لا يُمسّ أي تحويل بنكي فعلي. يُسجَّل قبل/بعد في سجل النشاطات.
 *
 * يعمل فقط على النمط المعيب بالضبط (دائن التسوية = الإجمالي + الضريبة)، فإعادة التشغيل لا تغيّر شيئًا (idempotent)،
 * وأي مرتجع بنمط مختلف (حصة ربح أمانة، ذهب بالوزن، سند صرف مُرجَع) يُتخطّى مع تنبيه للمراجعة اليدوية.
 *
 * افتراضيًا محاكاة فقط؛ التنفيذ بـ--execute.
 */
class FixInclusiveSalesReturnDoubleTax extends Command
{
    protected $signature = 'sales-returns:fix-inclusive-double-tax
        {--workspace= : مساحة عمل واحدة}
        {--return= : رقم مرتجع واحد (return_no)}
        {--execute : تنفيذ التصحيح فعليًا؛ بدونه محاكاة فقط}';

    protected $description = 'يصحح قيد وسند صرف مرتجعات البيع المُرحَّلة على فواتير الضريبة الشاملة التي حُسبت ضريبتها مرتين';

    private const RETURNS_ACCOUNT_CODE = '41010002';

    public function handle(AccountingPostingService $posting, CashDocumentPostingService $cash): int
    {
        $execute = (bool) $this->option('execute');

        $candidates = DB::table('sales_returns as r')
            ->join('sales_invoices as i', 'i.id', '=', 'r.sales_invoice_id')
            ->where('r.status', 'posted')
            ->where('i.tax_mode', 'inclusive')
            ->whereNotNull('r.journal_entry_id')
            ->when($this->option('workspace'), fn ($q, $w) => $q->where('r.workspace_id', (int) $w))
            ->when($this->option('return'), fn ($q, $no) => $q->where('r.return_no', $no))
            ->orderBy('r.workspace_id')->orderBy('r.id')
            ->get(['r.id', 'r.workspace_id']);

        $fixed = 0;
        $attention = 0;

        foreach ($candidates as $candidate) {
            CurrentWorkspace::set(Workspace::find($candidate->workspace_id));
            $return = SalesReturn::with(['lines.salesInvoiceLine', 'salesInvoice', 'journalEntry.lines.account', 'paymentVoucher.journalEntry'])
                ->find($candidate->id);
            if (! $return) {
                continue;
            }

            try {
                $result = $this->plan($return);
            } catch (Throwable $e) {
                $this->warn("{$return->return_no} (مساحة {$return->workspace_id}): ".$e->getMessage());
                $attention++;

                continue;
            }

            if ($result === null) {
                continue; // لا خطأ بهذا المرتجع
            }
            if (is_string($result)) {
                $this->warn("{$return->return_no} (مساحة {$return->workspace_id}): $result");
                $attention++;

                continue;
            }

            $this->line(sprintf(
                '%s (مساحة %d) فاتورة %s: الإجمالي %s، الضريبة المكررة %s — مردودات %s ← %s، المستحق %s ← %s%s',
                $return->return_no, $return->workspace_id, $return->salesInvoice->invoice_no,
                number_format($result['gross'], 2), number_format($result['tax'], 2),
                number_format($result['returns_before'], 2), number_format($result['returns_after'], 2),
                number_format($result['payable_before'], 2), number_format($result['payable_after'], 2),
                $result['voucher'] ? sprintf(' — سند الصرف %s: %s ← %s', $result['voucher']->voucher_no, number_format((float) $result['voucher']->amount, 2), number_format($result['gross'], 2)) : ''
            ));

            if (! $execute) {
                $fixed++;

                continue;
            }

            try {
                DB::transaction(function () use ($return, $result, $posting, $cash) {
                    $reason = 'تصحيح ضريبة مكررة في مرتجع بيع على فاتورة ضريبة شاملة (قبل إصلاح 2026-10-30): المردودات بالصافي والمستحق بالإجمالي.';
                    $entry = $return->journalEntry;
                    $posting->rebuildDocumentEntry($entry, [
                        'entry_date' => $entry->entry_date->toDateString(),
                        'description' => $entry->description,
                        'correction_reason' => $reason,
                    ], $result['lines'], 'sales_return', (int) $return->id);

                    if ($result['voucher']) {
                        $voucher = $result['voucher'];
                        $cash->updatePayment($voucher, [
                            'cash_account_id' => $voucher->cash_account_id,
                            'counter_account_id' => $voucher->counter_account_id,
                            'voucher_date' => $voucher->voucher_date->toDateString(),
                            'payee_type' => $voucher->payee_type,
                            'customer_id' => $voucher->customer_id,
                            'payee_name' => $voucher->payee_name,
                            'amount' => $result['gross'],
                            'method' => $voucher->method,
                            'reference' => $voucher->reference,
                            'notes' => $voucher->notes,
                            'correction_reason' => $reason,
                        ]);
                    }
                });
                $fixed++;
            } catch (Throwable $e) {
                $this->error("تعذّر تصحيح {$return->return_no}: ".$e->getMessage());
                $attention++;
            }
        }

        CurrentWorkspace::set(null);
        $this->newLine();
        $this->line(($execute ? 'تم تصحيح ' : 'سيُصحَّح ').$fixed.' مرتجع.');
        if ($attention > 0) {
            $this->warn($attention.' مرتجع يحتاج مراجعة يدوية.');
        }
        if (! $execute) {
            $this->comment('محاكاة فقط. أعد التشغيل مع --execute للتنفيذ.');
        }

        return $attention > 0 && $execute ? self::FAILURE : self::SUCCESS;
    }

    /**
     * null = لا خطأ، string = يحتاج مراجعة يدوية، array = خطة التصحيح.
     */
    private function plan(SalesReturn $return): array|string|null
    {
        $serialized = $return->lines->where('line_type', '!=', 'weight_pool');
        if ($serialized->isEmpty() || $return->lines->contains('line_type', 'weight_pool')) {
            return $return->lines->contains('line_type', 'weight_pool') ? 'يحتوي بند ذهب بالوزن — يُراجَع يدويًا.' : null;
        }

        $gross = round((float) $serialized->sum(fn ($l) => (float) $l->salesInvoiceLine->line_total), 2);
        $tax = round((float) $serialized->sum(fn ($l) => (float) $l->salesInvoiceLine->line_tax), 2);
        if ($tax <= 0) {
            return null;
        }

        $entryLines = $return->journalEntry->lines;
        $returnsLine = $entryLines->first(fn ($l) => $l->account?->code === self::RETURNS_ACCOUNT_CODE && (float) $l->debit > 0);
        $payableLines = $entryLines->filter(fn ($l) => (float) $l->credit > 0 && abs((float) $l->credit - ($gross + $tax)) < 0.02);

        if (! $returnsLine || $payableLines->isEmpty()) {
            return null; // ليس بالنمط المعيب (مصحَّح مسبقًا أو من النمط الصحيح)
        }
        if ($payableLines->count() !== 1 || abs((float) $returnsLine->debit - $gross) > 0.02) {
            return 'نمط القيد لا يطابق الخطأ المعروف (حصة ربح أو تقسيم) — يُراجَع يدويًا.';
        }

        $payable = $payableLines->first();
        $voucher = $return->paymentVoucher;
        if ($voucher) {
            if ($voucher->status !== 'posted' || $voucher->return_receipt_voucher_id) {
                return 'سند الصرف المرتبط غير مُرحَّل أو مُرجَع — يُراجَع يدويًا.';
            }
            if (abs((float) $voucher->amount - ($gross + $tax)) > 0.02) {
                return 'مبلغ سند الصرف لا يطابق المبلغ المكرر ('.number_format((float) $voucher->amount, 2).') — يُراجَع يدويًا.';
            }
        }

        $lines = $entryLines->map(function ($l) use ($returnsLine, $payable, $tax) {
            $debit = (float) $l->debit;
            $credit = (float) $l->credit;
            if ($l->id === $returnsLine->id) {
                $debit = round($debit - $tax, 2);
            }
            if ($l->id === $payable->id) {
                $credit = round($credit - $tax, 2);
            }

            return [
                'line_id' => $l->id,
                'accounting_account_id' => $l->accounting_account_id,
                'description' => $l->description,
                'debit' => $debit,
                'credit' => $credit,
                'party_type' => $l->party_type,
                'party_id' => $l->party_id,
            ];
        })->values()->all();

        return [
            'gross' => $gross,
            'tax' => $tax,
            'returns_before' => (float) $returnsLine->debit,
            'returns_after' => round((float) $returnsLine->debit - $tax, 2),
            'payable_before' => (float) $payable->credit,
            'payable_after' => round((float) $payable->credit - $tax, 2),
            'lines' => $lines,
            'voucher' => $voucher,
        ];
    }
}
