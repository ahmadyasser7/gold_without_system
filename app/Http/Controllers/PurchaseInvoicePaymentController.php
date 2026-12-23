<?php

namespace App\Http\Controllers;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoicePayment;
use App\Services\ActivityLogger;
use App\Services\DailyClosingService;
use App\Services\PurchasePaymentService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * دفعات فواتير الشراء الآجلة (قرارات المالك بـ docs/design-proposals/purchases/show/README.md). المنطق كله بـPurchasePaymentService.
 * الصلاحية: صفحة `purchase_invoice_payments` (store ← إضافة، cancel ← إلغاء) بنمط fail-open المعتاد.
 */
class PurchaseInvoicePaymentController extends Controller
{
    public function store(Request $request, PurchaseInvoice $purchaseInvoice, PurchasePaymentService $payments)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'payment_date' => ['required', 'date'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'method' => ['required', 'in:cash,transfer,card'],
            'notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            app(DailyClosingService::class)->assertDateOpen($validated['payment_date'], 'payment_date');
            $payment = $payments->record($purchaseInvoice, $validated, current_employee()?->id);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        $payment->load('paymentVoucher');
        $purchaseInvoice->refresh();

        ActivityLogger::log('purchase_invoice_payment', $purchaseInvoice, 'سجّل دفعة '.number_format((float) $payment->amount, 2).' على فاتورة الشراء '.$purchaseInvoice->invoice_no.' (سند '.$payment->paymentVoucher->voucher_no.')', [
            'payment_id' => $payment->id, 'voucher_no' => $payment->paymentVoucher->voucher_no, 'amount' => (float) $payment->amount,
        ]);

        return $this->respond($request, $purchaseInvoice, 'تم تسجيل الدفعة بسند الصرف '.$payment->paymentVoucher->voucher_no.'.', $payment);
    }

    public function cancel(Request $request, PurchaseInvoice $purchaseInvoice, PurchaseInvoicePayment $payment, PurchasePaymentService $payments)
    {
        abort_unless($payment->purchase_invoice_id === $purchaseInvoice->id, 404);

        try {
            $payment = $payments->cancel($payment, current_employee()?->id);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $purchaseInvoice->refresh();
        ActivityLogger::log('purchase_invoice_payment_cancel', $purchaseInvoice, 'ألغى دفعة '.number_format((float) $payment->amount, 2).' على فاتورة الشراء '.$purchaseInvoice->invoice_no, [
            'payment_id' => $payment->id, 'amount' => (float) $payment->amount,
        ]);

        return $this->respond($request, $purchaseInvoice, 'تم إلغاء الدفعة بسند قبض عكسي.', $payment);
    }

    private function respond(Request $request, PurchaseInvoice $invoice, string $message, PurchaseInvoicePayment $payment)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'payment_id' => $payment->id,
                'paid_amount' => $invoice->paid_amount,
                'returned_amount' => $invoice->returned_amount,
                'remaining_amount' => $invoice->remaining_amount,
                'credit_balance' => $invoice->credit_balance,
                'payment_status' => $invoice->payment_status,
            ]);
        }

        return redirect()->route('purchase-invoices.show', $invoice)->with('status', $message);
    }
}
