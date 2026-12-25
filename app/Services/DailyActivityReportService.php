<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\PaymentVoucher;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use Carbon\Carbon;

/**
 * «تقرير اليوم»: خلاصة حركة يوم واحد داخل مساحة العمل الحالية (النطاق يطبّقه BelongsToWorkspace):
 * مبيعات ومشتريات (المرحَّلة فقط، الملغاة والمسوّدات مستبعدة)، سندات القبض والصرف، وصافي حركة النقد.
 * نوعان: «وزن بدون مخزون» (kind=no_stock): المبيعات والمقبوضات والمصاريف وملخص النقد، بلا مشتريات (لا مشتريات في هذا النوع).
 * المساحات الأخرى (kind=standard): الأقسام نفسها مع المشتريات. بطاقات الملخص في النوعين مبنية على رصيد أمس الافتتاحي مع تفنيد المقبوضات والمصاريف والختامي إلى نقد وبنك.
 */
class DailyActivityReportService
{
    public const METHOD_LABELS = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];

    public function build(string $date): array
    {
        $day = Carbon::parse($date)->toDateString();
        $withPurchases = \App\Support\WorkspaceModules::enabled('purchases');
        $kind = $withPurchases ? 'standard' : 'no_stock';

        $sales = SalesInvoice::with('customer')
            ->where('status', 'posted')->whereDate('posted_at', $day)->orderBy('posted_at')->get();

        $salesReturns = SalesReturn::with(['salesInvoice.customer', 'lines.salesInvoiceLine.salesInvoice'])
            ->where('status', 'posted')->whereDate('return_date', $day)->orderBy('id')->get()
            ->each(function ($return) {
                $return->report_amount = round($return->lines->sum(
                    fn ($line) => $line->salesInvoiceLine?->grossAmount($line->salesInvoiceLine->salesInvoice?->tax_mode) ?? 0
                ), 2);
            });

        $purchases = collect();
        $purchaseReturns = collect();
        if ($withPurchases) {
            $purchases = PurchaseInvoice::with(['customer', 'supplier'])
                ->where('status', 'posted')->whereDate('invoice_date', $day)->orderBy('id')->get();
            $purchaseReturns = PurchaseReturn::with(['purchaseInvoice.customer', 'purchaseInvoice.supplier'])
                ->where('status', 'posted')->whereDate('return_date', $day)->orderBy('id')->get();
        }

        $sales->each(fn ($invoice) => $invoice->report_payment = self::paymentSummary($invoice));
        $purchases->each(fn ($invoice) => $invoice->report_payment = self::paymentSummary($invoice));

        $boxNames = CashAccount::pluck('name', 'id');
        $sales->each(fn ($invoice) => $invoice->report_box = self::boxLabel($invoice, $boxNames));
        $purchases->each(fn ($invoice) => $invoice->report_box = self::boxLabel($invoice, $boxNames));

        $receipts = ReceiptVoucher::with(['customer', 'supplier', 'employee'])
            ->where('status', 'posted')->whereDate('voucher_date', $day)->orderBy('id')->get();
        $payments = PaymentVoucher::with(['customer', 'supplier', 'employee'])
            ->where('status', 'posted')->whereDate('voucher_date', $day)->orderBy('id')->get();
        $receipts->each(fn ($v) => $v->report_box = self::boxLabel($v, $boxNames));
        $payments->each(fn ($v) => $v->report_box = self::boxLabel($v, $boxNames));

        $byMethod = fn ($vouchers) => collect(self::METHOD_LABELS)->map(fn ($label, $key) => [
            'label' => $label,
            'count' => $vouchers->where('method', $key)->count(),
            'total' => round((float) $vouchers->where('method', $key)->sum('amount'), 2),
        ])->filter(fn ($row) => $row['count'] > 0)->values();

        $salesTotal = round((float) $sales->sum('total'), 2);
        $salesReturnsTotal = round((float) $salesReturns->sum('report_amount'), 2);
        $purchasesTotal = round((float) $purchases->sum('total'), 2);
        $receiptsTotal = round((float) $receipts->sum('amount'), 2);
        $paymentsTotal = round((float) $payments->sum('amount'), 2);

        return [
            'date' => $day,
            'kind' => $kind,
            'with_purchases' => $withPurchases,
            'sales' => $sales,
            'sales_returns' => $salesReturns,
            'purchases' => $purchases,
            'purchase_returns' => $purchaseReturns,
            'receipts' => $receipts,
            'payments' => $payments,
            'receipts_by_method' => $byMethod($receipts),
            'payments_by_method' => $byMethod($payments),
            'cash' => $this->cashSummary($day),
            'bank' => $this->cashSummary($day, 'bank'),
            'totals' => [
                'sales' => $salesTotal,
                'sales_tax' => round((float) $sales->sum('tax'), 2),
                'sales_returns' => $salesReturnsTotal,
                'net_sales' => round($salesTotal - $salesReturnsTotal, 2),
                'purchases' => $purchasesTotal,
                'purchases_tax' => round((float) $purchases->sum('tax_amount'), 2),
                'receipts' => $receiptsTotal,
                'payments' => $paymentsTotal,
                'net_cash' => round($receiptsTotal - $paymentsTotal, 2),
            ],
        ];
    }

    /**
     * إحصائيات النقد فقط (صناديق النوع «نقد»، بلا الشبكات/التحويل/صناديق المعارض) من دفتر الأستاذ:
     * الرصيد الافتتاحي = رصيد نهاية أمس، المقبوضات والمصروفات = كل حركة النقد في اليوم، والختامي = الرصيد بنهاية اليوم.
     *
     * @return array{opening: float, receipts: float, payments: float, closing: float}
     */
    public function cashSummary(string $day, string $type = 'cash'): array
    {
        $closing = app(DailyClosingService::class);
        $sum = ['opening' => 0.0, 'receipts' => 0.0, 'payments' => 0.0, 'closing' => 0.0];
        foreach (CashAccount::where('type', $type)->whereNull('exhibition_id')->whereNotNull('ledger_account_id')->get() as $account) {
            $snap = $closing->computeSnapshotForPeriod($account, $day, $day);
            $sum['opening'] += $snap['opening_balance'];
            $sum['receipts'] += $snap['total_in'];
            $sum['payments'] += $snap['total_out'];
            $sum['closing'] += $snap['expected_closing_balance'];
        }

        return array_map(fn ($v) => round($v, 2), $sum);
    }

    /**
     * بطاقات الملخص العلوية (نفسها في النوعين): الرصيد الافتتاحي (رصيد نهاية أمس) ثم المقبوضات والمصاريف ثم الختامي،
     * كلٌّ مجموع النقد والبنك مع تفنيدهما.
     *
     * @return array<int, array{label: string, value: float, sub: string, key: string}>
     */
    public static function summaryCards(array $report): array
    {
        $cash = $report['cash'];
        $bank = $report['bank'];
        $fmt = fn ($n) => number_format((float) $n, 2);
        $split = fn (string $key) => 'نقد '.$fmt($cash[$key]).' · بنك '.$fmt($bank[$key]);

        return [
            ['key' => 'opening', 'label' => 'الرصيد الافتتاحي', 'value' => $cash['opening'] + $bank['opening'], 'sub' => 'رصيد نهاية أمس — '.$split('opening')],
            ['key' => 'receipts', 'label' => 'المقبوضات', 'value' => $cash['receipts'] + $bank['receipts'], 'sub' => $split('receipts')],
            ['key' => 'payments', 'label' => 'المصروفات', 'value' => $cash['payments'] + $bank['payments'], 'sub' => $split('payments')],
            ['key' => 'closing', 'label' => 'الرصيد الختامي', 'value' => $cash['closing'] + $bank['closing'], 'sub' => $split('closing')],
        ];
    }

    /** اسم الصندوق/الصناديق للمستند: حسب توزيع الدفع المختلط أو الصندوق الواحد، وإلا «—» (آجل). */
    public static function boxLabel($doc, $boxNames): string
    {
        $parts = [];
        foreach ((array) ($doc->payment_allocations ?? []) as $allocation) {
            $name = $boxNames[$allocation['cash_account_id'] ?? 0] ?? null;
            if ($name) {
                $parts[$name] = ($parts[$name] ?? 0) + (float) ($allocation['amount'] ?? 0);
            }
        }
        if (count($parts) > 1) {
            return collect($parts)->map(fn ($amount, $name) => $name.' '.number_format($amount, 2))->implode(' + ');
        }
        if (count($parts) === 1) {
            return (string) array_key_first($parts);
        }

        return (string) ($boxNames[$doc->cash_account_id ?? 0] ?? '—');
    }

    /**
     * طريقة دفع الفاتورة: نقدًا/شبكة/تحويل بنكي، أو «مختلط» مع مبلغ كل طريقة (الدفع المقسّم)، أو «آجل» للمشتريات الآجلة.
     *
     * @return array{label: string, detail: string}
     */
    public static function paymentSummary($invoice): array
    {
        $labels = self::METHOD_LABELS;
        $parts = [];
        foreach ((array) ($invoice->payment_allocations ?? []) as $allocation) {
            $method = (string) ($allocation['method'] ?? '');
            $amount = (float) ($allocation['amount'] ?? 0);
            if ($method !== '' && $amount >= 0.005) {
                $parts[$method] = round(($parts[$method] ?? 0) + $amount, 2);
            }
        }
        if ($parts === []) {
            if (($invoice->payment_timing ?? null) === 'deferred') {
                return ['label' => 'آجل', 'detail' => ''];
            }
            $method = (string) ($invoice->payment_method ?? '');

            return ['label' => $labels[$method] ?? '—', 'detail' => ''];
        }
        if (count($parts) === 1) {
            return ['label' => $labels[array_key_first($parts)] ?? (string) array_key_first($parts), 'detail' => ''];
        }

        return [
            'label' => 'مختلط',
            'detail' => collect($parts)->map(fn ($amount, $method) => ($labels[$method] ?? $method).' '.number_format($amount, 2))->implode(' + '),
        ];
    }

    /** اسم الجهة في السند: الاسم المكتوب ثم العميل/المورد/الموظف المرتبط. */
    public static function voucherParty($voucher): string
    {
        $named = $voucher->payer_name ?? $voucher->payee_name ?? null;

        return (string) ($named ?: $voucher->customer?->name ?: $voucher->supplier?->name ?: $voucher->employee?->name ?: '—');
    }
}
