<?php

namespace App\Services;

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
 * المشتريات تُستثنى كليًا في مساحة «وزن بدون مخزون».
 */
class DailyActivityReportService
{
    public const METHOD_LABELS = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];

    public function build(string $date): array
    {
        $day = Carbon::parse($date)->toDateString();
        $withPurchases = ! current_workspace_is_no_stock();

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

        $receipts = ReceiptVoucher::with(['customer', 'supplier', 'employee'])
            ->where('status', 'posted')->whereDate('voucher_date', $day)->orderBy('id')->get();
        $payments = PaymentVoucher::with(['customer', 'supplier', 'employee'])
            ->where('status', 'posted')->whereDate('voucher_date', $day)->orderBy('id')->get();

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
            'with_purchases' => $withPurchases,
            'sales' => $sales,
            'sales_returns' => $salesReturns,
            'purchases' => $purchases,
            'purchase_returns' => $purchaseReturns,
            'receipts' => $receipts,
            'payments' => $payments,
            'receipts_by_method' => $byMethod($receipts),
            'payments_by_method' => $byMethod($payments),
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
