<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\PaymentVoucher;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoicePayment;
use App\Models\ReceiptVoucher;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CashDocumentPostingService;
use App\Services\PagePermissionService;
use App\Services\PartyLedgerService;
use App\Services\PurchaseDocumentPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** دفعات فواتير الشراء الآجلة عبر سندات صرف (PurchasePaymentService + PurchaseInvoicePaymentController). */
class PurchaseInvoicePaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $code, string $name, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], [
            'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true,
        ]);
    }

    /** @return array{invoice: PurchaseInvoice, cash: CashAccount, supplier: Supplier} */
    private function creditInvoice(float $total = 1000, string $timing = 'credit', string $status = 'posted'): array
    {
        $this->account('2201', 'الموردون', 'liability', 'credit', true);
        $this->account('12110001', 'ضريبة مدخلات', 'asset', 'debit');
        $ledger = $this->account('12070001', 'الصندوق', 'asset', 'debit');
        $funding = $this->account('41010001', 'تمويل', 'revenue', 'credit');
        $inventory = $this->account('13010001', 'مخزون', 'asset', 'debit');

        $cash = CashAccount::create(['name' => 'صندوق', 'type' => 'cash', 'ledger_account_id' => $ledger->id, 'opening_balance' => 0, 'is_active' => true]);
        app(CashDocumentPostingService::class)->postReceipt(ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND', 'cash_account_id' => $cash->id, 'counter_account_id' => $funding->id,
            'voucher_date' => now()->subDays(30)->toDateString(), 'payer_type' => 'other', 'payer_name' => 'تمويل',
            'amount' => 100000, 'method' => 'cash', 'status' => 'draft',
        ]));

        $supplier = Supplier::create(['number' => 9001, 'name' => 'مورد اختبار']);
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'GP', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مخزن', 'code' => 'W1', 'type' => 'inventory', 'inventory_account_id' => $inventory->id]);

        $invoice = PurchaseInvoice::create([
            'invoice_no' => 'PI-PAY-1', 'party_type' => 'supplier', 'supplier_id' => $supplier->id,
            'invoice_date' => now()->subDay()->toDateString(), 'payment_timing' => $timing,
            'cash_account_id' => $timing === 'immediate' ? $cash->id : null,
            'tax_mode' => 'no_tax', 'subtotal' => $total, 'tax_amount' => 0, 'total' => $total, 'status' => 'draft',
        ]);
        $invoice->lines()->create([
            'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'name' => 'قطعة', 'weight_g' => 10,
            'cost' => $total, 'additional_cost' => 0, 'sell_price' => 0, 'condition' => 'new',
        ]);

        if ($status === 'posted') {
            app(PurchaseDocumentPostingService::class)->postPurchaseInvoice($invoice->fresh());
        } elseif ($status === 'canceled') {
            $invoice->update(['status' => 'canceled']);
        }

        return ['invoice' => $invoice->fresh(), 'cash' => $cash, 'supplier' => $supplier];
    }

    private function asAdmin(): static
    {
        $account = \App\Models\Account::create([
            "name" => "مدير", "email" => "pay-".str()->uuid()."@example.test", "password" => "password", "is_admin" => true,
        ]);
        $account->workspaces()->attach(\App\Support\CurrentWorkspace::id(), ["is_owner" => true]);

        return $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\ResolveWorkspace::class,
            \App\Http\Middleware\EnsureSubscriptionActive::class,
            \App\Http\Middleware\CheckPagePermission::class,
        ])->actingAs($account);
    }

    private function pay(PurchaseInvoice $invoice, CashAccount $cash, float $amount, array $over = [])
    {
        return $this->asAdmin()
            ->postJson(route('purchase-invoices.payments.store', $invoice), array_replace([
                'amount' => $amount, 'payment_date' => now()->toDateString(), 'cash_account_id' => $cash->id, 'method' => 'cash',
            ], $over));
    }

    public function test_partial_then_full_payment_updates_status_and_remaining(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->creditInvoice(1000);
        $this->assertSame('unpaid', $invoice->payment_status);
        $this->assertSame(1000.0, $invoice->remaining_amount);

        $this->pay($invoice, $cash, 400)->assertOk()
            ->assertJson(['paid_amount' => 400, 'remaining_amount' => 600, 'payment_status' => 'partial', 'credit_balance' => 0]);

        $this->pay($invoice, $cash, 600, ['payment_date' => now()->toDateString(), 'notes' => 'ثانية'])->assertOk()
            ->assertJson(['paid_amount' => 1000, 'remaining_amount' => 0, 'payment_status' => 'paid']);

        $invoice = $invoice->fresh();
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertSame(2, $invoice->payments()->count());
        // كل دفعة سند صرف مُرحّل بقيد
        $this->assertSame(2, PaymentVoucher::where('status', 'posted')->whereNotNull('journal_entry_id')->count());
    }

    public function test_overpayment_is_allowed_and_becomes_credit_balance_without_extra_entry(): void
    {
        ['invoice' => $invoice, 'cash' => $cash, 'supplier' => $supplier] = $this->creditInvoice(1000);
        $entriesBefore = DB::table('accounting_journal_entries')->count();

        $this->pay($invoice, $cash, 1300)->assertOk()
            ->assertJson(['remaining_amount' => -300, 'credit_balance' => 300, 'payment_status' => 'paid']);

        // قيد واحد جديد فقط (قيد سند الصرف): لا قيد إضافي للزيادة
        $this->assertSame($entriesBefore + 1, DB::table('accounting_journal_entries')->count());
        // المورد صار مدينًا بـ300 (رصيد المورد = دائن − مدين = -300)
        $this->assertSame(-300.0, app(PartyLedgerService::class)->supplierBalance($supplier->id));
    }

    public function test_cannot_pay_draft_canceled_or_immediate_invoices_or_zero_amount(): void
    {
        ['invoice' => $draft, 'cash' => $cash] = $this->creditInvoice(500, 'credit', 'draft');
        $this->pay($draft, $cash, 100)->assertStatus(422);

        $draft->update(['status' => 'canceled']);
        $this->pay($draft->fresh(), $cash, 100)->assertStatus(422);
        $this->assertSame(0, PurchaseInvoicePayment::count());
        $this->assertSame(0, PaymentVoucher::count());

        $this->pay($draft->fresh(), $cash, 0)->assertStatus(422)->assertJsonValidationErrors('amount');
    }

    public function test_immediate_invoice_is_auto_paid_and_rejects_payments(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->creditInvoice(700, 'immediate');

        $this->assertSame('paid', $invoice->payment_status);
        $this->assertSame(700.0, $invoice->paid_amount);
        $this->assertSame(0.0, $invoice->remaining_amount);
        $this->assertSame(0, $invoice->payments()->count());
        $this->pay($invoice, $cash, 50)->assertStatus(422);
    }

    public function test_double_submit_with_same_key_or_within_window_creates_one_payment(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->creditInvoice(1000);

        $first = $this->pay($invoice, $cash, 200, ['idempotency_key' => 'k-1'])->assertOk();
        $second = $this->pay($invoice, $cash, 200, ['idempotency_key' => 'k-1'])->assertOk();
        $this->assertSame($first->json('payment_id'), $second->json('payment_id'));
        $this->assertSame(1, PurchaseInvoicePayment::count());
        $this->assertSame(1, PaymentVoucher::count());

        // بلا مفتاح: نفس المبلغ والصندوق بنفس اللحظة يُرفض كضغطة مكررة
        $emp = Employee::factory()->create(['is_admin' => true]);
        $this->actingAs($emp);
        $service = app(\App\Services\PurchasePaymentService::class);
        $data = ['amount' => 150, 'payment_date' => now()->toDateString(), 'cash_account_id' => $cash->id, 'method' => 'cash'];
        $service->record($invoice, $data, $emp->id);
        $this->expectException(ValidationException::class);
        $service->record($invoice, $data, $emp->id);
    }

    public function test_cancel_payment_reverses_via_receipt_voucher_and_restores_remaining(): void
    {
        ['invoice' => $invoice, 'cash' => $cash, 'supplier' => $supplier] = $this->creditInvoice(1000);
        $ledger = app(PartyLedgerService::class);
        $this->assertSame(1000.0, $ledger->supplierBalance($supplier->id));

        $paymentId = $this->pay($invoice, $cash, 400)->json('payment_id');
        $this->assertSame(600.0, $ledger->supplierBalance($supplier->id));

        $payment = PurchaseInvoicePayment::findOrFail($paymentId);
        $this->asAdmin()
            ->patchJson(route('purchase-invoices.payments.cancel', [$invoice, $payment]))
            ->assertOk()->assertJson(['paid_amount' => 0, 'remaining_amount' => 1000, 'payment_status' => 'unpaid']);

        $payment->refresh();
        $this->assertNotNull($payment->canceled_at);
        $this->assertNotNull($payment->reversal_receipt_voucher_id);
        $this->assertSame('posted', ReceiptVoucher::findOrFail($payment->reversal_receipt_voucher_id)->status);
        $this->assertNotNull($payment->paymentVoucher->fresh()->return_receipt_voucher_id);
        $this->assertSame(1000.0, $ledger->supplierBalance($supplier->id));

        // إلغاء مرتين مرفوض
        $this->asAdmin()
            ->patchJson(route('purchase-invoices.payments.cancel', [$invoice, $payment]))->assertStatus(422);
    }

    public function test_journals_stay_balanced_and_hit_supplier_and_cash_accounts(): void
    {
        ['invoice' => $invoice, 'cash' => $cash, 'supplier' => $supplier] = $this->creditInvoice(1000);
        $paymentId = $this->pay($invoice, $cash, 250)->json('payment_id');
        $payment = PurchaseInvoicePayment::with('paymentVoucher.journalEntry.lines')->findOrFail($paymentId);
        $entry = $payment->paymentVoucher->journalEntry;

        $this->assertSame('posted', $entry->status);
        $this->assertSame(250.0, (float) $entry->lines->sum('debit'));
        $this->assertSame(250.0, (float) $entry->lines->sum('credit'));
        $debit = $entry->lines->firstWhere('debit', '>', 0);
        $this->assertSame('supplier', $debit->party_type);
        $this->assertSame($supplier->id, (int) $debit->party_id);
        $this->assertSame($cash->ledger_account_id, $entry->lines->firstWhere('credit', '>', 0)->accounting_account_id);

        // موازنة عامة: كل القيود متوازنة
        $this->assertSame(
            round((float) DB::table('accounting_journal_entry_lines')->sum('debit'), 2),
            round((float) DB::table('accounting_journal_entry_lines')->sum('credit'), 2),
        );
        // كشف المورد يعرض الدفعة (مدين 250)
        $this->assertEqualsWithDelta(250.0, (float) app(PartyLedgerService::class)->supplierEntries($supplier->id)->sum('debit'), 0.001);
    }

    public function test_insufficient_cash_rolls_everything_back(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->creditInvoice(500000);

        $this->pay($invoice, $cash, 250000)->assertStatus(422);
        $this->assertSame(0, PurchaseInvoicePayment::count());
        $this->assertSame(0, PaymentVoucher::count());
    }

    public function test_payment_permission_is_a_separate_fail_open_page(): void
    {
        $service = app(PagePermissionService::class);
        $this->assertSame(['page_key' => 'purchase_invoice_payments', 'action' => 'create'], $service->resolve('purchase-invoices.payments.store'));
        $this->assertSame(['page_key' => 'purchase_invoice_payments', 'action' => 'cancel'], $service->resolve('purchase-invoices.payments.cancel'));
        $this->assertSame('purchase_invoices', $service->resolve('purchase-invoices.show')['page_key']);
    }

    public function test_posted_returns_reduce_remaining_and_drafts_do_not(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->creditInvoice(1000);
        $line = $invoice->lines()->firstOrFail();

        $return = \App\Models\PurchaseReturn::create([
            'return_no' => 'PR-PAY-1', 'purchase_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'status' => 'draft',
        ]);
        $return->lines()->create(['purchase_invoice_line_id' => $line->id, 'jewelry_item_id' => $line->jewelry_item_id]);

        $this->assertSame(1000.0, $invoice->fresh()->remaining_amount); // المسودة لا تُحسب

        app(PurchaseDocumentPostingService::class)->postPurchaseReturn($return);
        $invoice = $invoice->fresh();
        $this->assertSame(1000.0, $invoice->returned_amount);
        $this->assertSame(0.0, $invoice->remaining_amount);
        $this->assertSame('paid', $invoice->payment_status);

        // دفعة فوق المرتجع = رصيد دائن
        $this->pay($invoice, $cash, 100)->assertOk()->assertJson(['remaining_amount' => -100, 'credit_balance' => 100]);
    }
}
