<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalEntryLine;
use App\Models\PriceQuote;
use App\Models\PriceQuoteReturn;
use App\Models\PriceQuoteReturnLine;
use App\Models\SalesInvoiceLine;

/**
 * قيود «عروض الأسعار» (مساحات «وزن بدون مخزون» فقط) بحسابات خاصة بالعروض:
 *   مدين: ذمم عروض الأسعار   دائن: إيرادات عروض الأسعار (مؤقتة) + ضريبة القيمة المضافة.
 * المسجَّل بالقيود = قيمة ما بقي لدى العميل (المعروض − المباع بفاتورة مرحّلة − المرتجع)، فيُحدَّث بقيد فرق
 * عند كل ترحيل فاتورة مرتبطة أو مرتجع عرض أو إلغائه أو حذف العرض، فلا تُحسب المبيعات مرتين.
 */
class PriceQuoteAccountingService
{
    public const RECEIVABLE_CODE = '12039001';

    public const REVENUE_CODE = '41019001';

    private const VAT_CODE = '22090001';

    public function __construct(private AccountingPostingService $posting) {}

    /** يطابق المسجَّل بقيود العرض مع قيمة ما بقي لدى العميل (يُستدعى داخل معاملة المستدعي). */
    public function sync(PriceQuote $quote, bool $release = false): void
    {
        if (! current_workspace_is_no_stock()) {
            return;
        }

        [$subtotal, $tax] = $release ? [0.0, 0.0] : $this->outstanding($quote);
        $dSub = round($subtotal - (float) $quote->booked_subtotal, 2);
        $dTax = round($tax - (float) $quote->booked_tax, 2);
        if (abs($dSub) < 0.005 && abs($dTax) < 0.005) {
            return;
        }

        $sign = $dSub + $dTax >= 0 ? 1 : -1; // + = إثبات ذمة، − = عكس
        $abs = fn (float $v) => round(abs($v), 2);
        $total = $abs($dSub + $dTax);

        $lines = [[
            'accounting_account_id' => $this->account(self::RECEIVABLE_CODE, 'ذمم عروض الأسعار', 'asset', 'debit', ['1203', '12']),
            $sign > 0 ? 'debit' : 'credit' => $total,
        ]];
        if ($abs($dSub) > 0) {
            $lines[] = [
                'accounting_account_id' => $this->account(self::REVENUE_CODE, 'إيرادات عروض الأسعار (مؤقتة)', 'revenue', 'credit', ['4101', '41']),
                $sign > 0 ? 'credit' : 'debit' => $abs($dSub),
            ];
        }
        if ($abs($dTax) > 0) {
            $lines[] = [
                'accounting_account_id' => $this->account(self::VAT_CODE, 'ضريبة القيمة المضافة على المبيعات', 'liability', 'credit', ['2209', '22']),
                $sign > 0 ? 'credit' : 'debit' => $abs($dTax),
            ];
        }

        $first = ! AccountingJournalEntry::where('source_type', 'price_quote')->where('source_id', $quote->id)->exists();

        $entry = $this->posting->createDraft(
            ($sign > 0 ? 'عرض سعر ' : 'تسوية عرض سعر ').$quote->quote_no,
            $lines,
            now()->toDateString(),
            // القيد الأول مربوط بالعرض؛ التسويات اللاحقة بلا ربط (فريد المصدر يسمح بقيد واحد لكل مصدر) ورقم العرض بوصفها.
            $first ? 'price_quote' : 'price_quote_adjust',
            $first ? $quote->id : null,
        );
        $this->posting->post($entry);

        $quote->forceFill(['booked_subtotal' => $subtotal, 'booked_tax' => $tax])->save();
    }

    /**
     * أسطر قيد (أو قيد تسوية) بالمبالغ المعطاة — قراءة فقط (معاينة V2): لا يُنشأ قيد ولا حساب. الاتجاه الموجب = إثبات ذمة (عرض جديد)،
     * والسالب/$reverse = عكس (مرتجع عرض أو فاتورة مرحّلة): ذمم العروض دائن والإيراد/الضريبة مدين. تُرجع [الكود، الاسم، مدين، دائن].
     *
     * @return array<int, array{code: string, name: string, debit: float, credit: float}>
     */
    public function previewLines(float $subtotal, float $tax, bool $reverse = false): array
    {
        $names = AccountingAccount::whereIn('code', [self::RECEIVABLE_CODE, self::REVENUE_CODE, self::VAT_CODE])->pluck('name_ar', 'code');
        $row = fn (string $code, string $fallback, float $amount, string $side) => [
            'code' => $code, 'name' => (string) ($names[$code] ?? $fallback),
            'debit' => $side === 'debit' ? round($amount, 2) : 0.0, 'credit' => $side === 'credit' ? round($amount, 2) : 0.0,
        ];
        $total = round($subtotal + $tax, 2);
        if ($total <= 0) {
            return [];
        }
        [$receivableSide, $otherSide] = $reverse ? ['credit', 'debit'] : ['debit', 'credit'];
        $lines = [$row(self::RECEIVABLE_CODE, 'ذمم عروض الأسعار', $total, $receivableSide)];
        if ($subtotal > 0) {
            $lines[] = $row(self::REVENUE_CODE, 'إيرادات عروض الأسعار (مؤقتة)', $subtotal, $otherSide);
        }
        if ($tax > 0) {
            $lines[] = $row(self::VAT_CODE, 'ضريبة القيمة المضافة على المبيعات', $tax, $otherSide);
        }

        return $lines;
    }

    /**
     * حذف نهائي لقيود العرض بلا أثر في دفتر الأستاذ: القيد الأصلي وقيود التسوية (وأي قيد عاكس لها) تُمحى من السجل
     * بدل عكسها. يُستعمل في الحذف الجماعي فقط، ويُستدعى داخل معاملة المستدعي.
     */
    public function purge(PriceQuote $quote): void
    {
        $ids = AccountingJournalEntry::where(fn ($q) => $q
            ->where(fn ($s) => $s->where('source_type', 'price_quote')->where('source_id', $quote->id))
            ->orWhere(fn ($s) => $s->where('source_type', 'price_quote_adjust')->whereIn('description', ['تسوية عرض سعر '.$quote->quote_no, 'عرض سعر '.$quote->quote_no])))
            ->pluck('id');
        $ids = $ids->merge(AccountingJournalEntry::whereIn('reversal_of_entry_id', $ids)->pluck('id'))->unique();
        if ($ids->isEmpty()) {
            return;
        }

        AccountingJournalEntryLine::whereIn('journal_entry_id', $ids)->delete();
        AccountingJournalEntry::whereIn('id', $ids)->delete();
    }

    /** @return array{0: float, 1: float} [قبل الضريبة، الضريبة] لما بقي لدى العميل. */
    public function outstanding(PriceQuote $quote): array
    {
        $quote->loadMissing('lines');
        $ids = $quote->lines->pluck('id');
        $sold = SalesInvoiceLine::whereIn('price_quote_line_id', $ids)
            ->whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted'))
            ->get()->groupBy('price_quote_line_id');
        $returned = PriceQuoteReturnLine::whereIn('price_quote_line_id', $ids)
            ->whereIn('price_quote_return_id', PriceQuoteReturn::where('price_quote_id', $quote->id)->where('status', 'active')->select('id'))
            ->get()->groupBy('price_quote_line_id');

        $subtotal = 0.0;
        $tax = 0.0;
        foreach ($quote->lines as $line) {
            $quoted = (float) $line->weight_g;
            if ($quoted <= 0) {
                continue;
            }
            $remaining = max(0.0, $quoted - (float) ($sold->get($line->id)?->sum('weight_g') ?? 0) - (float) ($returned->get($line->id)?->sum('weight_g') ?? 0));
            $fraction = min(1.0, $remaining / $quoted);
            $lineTax = round((float) $line->line_tax * $fraction, 2);
            $lineGross = round((float) $line->price * $fraction, 2);
            $tax += $lineTax;
            // تُخزَّن الأسعار شاملة الضريبة لغير عيار 24؛ المجموع الفرعي = الإجمالي − الضريبة.
            $subtotal += round($lineGross - ($line->tax_mode === 'inclusive' ? $lineTax : 0.0), 2);
        }

        return [round($subtotal, 2), round($tax, 2)];
    }

    private function account(string $code, string $name, string $type, string $balance, array $parentCodes): int
    {
        $existing = AccountingAccount::where('code', $code)->first();
        if ($existing) {
            return $existing->id;
        }
        $parent = null;
        foreach ($parentCodes as $parentCode) {
            if ($parent = AccountingAccount::where('code', $parentCode)->first()) {
                break;
            }
        }

        return AccountingAccount::create([
            'parent_id' => $parent?->id,
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $balance,
            'is_group' => false,
            'is_system' => true,
            'allow_manual_entries' => false,
            'level' => $parent ? $parent->level + 1 : 4,
            'sort_order' => 90,
            'is_active' => true,
        ])->id;
    }
}
