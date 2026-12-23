<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\PaymentVoucher;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\ReceiptVoucher;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CashDocumentPostingService;
use App\Services\PurchaseDocumentPostingService;
use App\Services\PurchasePaymentService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** واجهة V2 للدفعات: لقطة السداد الحقيقية، فلتر ps، زر ومودال تسجيل الدفعة، لوحة المدفوعات، الإلغاء، سجل المستند. */
class PurchaseInvoicePaymentsUiTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $code, string $name, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], [
            'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true,
        ]);
    }

    private function user(array $invoiceActions = ['view'], ?array $payActions = null, bool $admin = false): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'purchase_invoices', 'actions' => $invoiceActions]);
        if ($payActions !== null) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'purchase_invoice_payments', 'actions' => $payActions]);
        }

        return $account;
    }

    /** @return array{invoice: PurchaseInvoice, cash: CashAccount} فاتورة آجلة مُرحّلة بإجمالي $total وصندوق ممول. */
    private function deferredInvoice(float $total = 1000, string $no = 'PI-UI-1'): array
    {
        $this->account('2201', 'الموردون', 'liability', 'credit', true);
        $this->account('12110001', 'ضريبة مدخلات', 'asset', 'debit');
        $ledger = $this->account('12070001', 'الصندوق', 'asset', 'debit');
        $funding = $this->account('41010001', 'تمويل', 'revenue', 'credit');
        $inventory = $this->account('13010001', 'مخزون', 'asset', 'debit');

        $cash = CashAccount::firstOrCreate(['name' => 'صندوق UI'], ['type' => 'cash', 'ledger_account_id' => $ledger->id, 'opening_balance' => 0, 'is_active' => true]);
        if (! ReceiptVoucher::where('voucher_no', 'RV-FUND')->exists()) {
            app(CashDocumentPostingService::class)->postReceipt(ReceiptVoucher::create([
                'voucher_no' => 'RV-FUND', 'cash_account_id' => $cash->id, 'counter_account_id' => $funding->id,
                'voucher_date' => now()->subDays(30)->toDateString(), 'payer_type' => 'other', 'payer_name' => 'تمويل',
                'amount' => 100000, 'method' => 'cash', 'status' => 'draft',
            ]));
        }

        $supplier = Supplier::firstOrCreate(['name' => 'مورد UI'], ['number' => 9101]);
        $category = ProductCategory::firstOrCreate(['name' => 'ذهب UI'], ['code_prefix' => 'GU', 'is_active' => true]);
        $warehouse = Warehouse::firstOrCreate(['code' => 'WU1'], ['name' => 'مخزن UI', 'type' => 'inventory', 'inventory_account_id' => $inventory->id]);

        $invoice = PurchaseInvoice::create([
            'invoice_no' => $no, 'party_type' => 'supplier', 'supplier_id' => $supplier->id,
            'invoice_date' => now()->subDay()->toDateString(), 'payment_timing' => 'deferred',
            'tax_mode' => 'no_tax', 'subtotal' => $total, 'tax_amount' => 0, 'total' => $total, 'status' => 'draft',
        ]);
        $invoice->lines()->create([
            'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'name' => 'قطعة', 'weight_g' => 10,
            'cost' => $total, 'additional_cost' => 0, 'sell_price' => 0, 'condition' => 'new',
        ]);
        app(PurchaseDocumentPostingService::class)->postPurchaseInvoice($invoice->fresh());

        return ['invoice' => $invoice->fresh(), 'cash' => $cash];
    }

    private function pay(PurchaseInvoice $invoice, CashAccount $cash, float $amount)
    {
        return app(PurchasePaymentService::class)->record($invoice, [
            'amount' => $amount, 'payment_date' => now()->toDateString(), 'cash_account_id' => $cash->id, 'method' => 'cash',
        ]);
    }

    private function show($user, PurchaseInvoice $invoice)
    {
        return $this->actingAs($user)->withUnencryptedCookie('ui_version', 'v2')->get(route('purchase-invoices.show', $invoice));
    }

    private function list($user, array $q = [])
    {
        return $this->actingAs($user)->withUnencryptedCookie('ui_version', 'v2')->get(route('purchase-invoices.index', $q));
    }

    private function postReturnAll(PurchaseInvoice $invoice): PurchaseReturn
    {
        $line = $invoice->lines()->firstOrFail();
        $return = PurchaseReturn::create(['return_no' => 'PR-UI-'.str()->random(4), 'purchase_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'status' => 'draft']);
        $return->lines()->create(['purchase_invoice_line_id' => $line->id, 'jewelry_item_id' => $line->jewelry_item_id]);
        app(PurchaseDocumentPostingService::class)->postPurchaseReturn($return);

        return $return;
    }

    public function test_snapshot_and_list_columns_use_real_payments(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->deferredInvoice(1000);
        $this->assertSame(['unpaid', 0.0, 1000.0], $invoice->paymentSnapshot());

        $this->pay($invoice, $cash, 400);
        $this->assertSame(['partial', 400.0, 600.0], $invoice->fresh()->paymentSnapshot());

        $this->pay($invoice, $cash, 700);
        $this->assertSame(['paid', 1100.0, -100.0], $invoice->fresh()->paymentSnapshot());

        $res = $this->list($this->user(['view']))->assertOk();
        $res->assertSee('1,100.00')->assertSee('<small>رصيد دائن</small>', false)->assertSee('مسدد')->assertDontSee('@else', false)->assertDontSee('@endif', false);
    }

    public function test_ps_filter_matches_row_status_including_returns_edge_case(): void
    {
        ['invoice' => $unpaid, 'cash' => $cash] = $this->deferredInvoice(500, 'PI-UNPAID');
        ['invoice' => $partial] = $this->deferredInvoice(600, 'PI-PARTIAL');
        ['invoice' => $paid] = $this->deferredInvoice(700, 'PI-PAID');
        ['invoice' => $returned] = $this->deferredInvoice(800, 'PI-RETURNED');
        ['invoice' => $over] = $this->deferredInvoice(900, 'PI-OVER');
        $imm = PurchaseInvoice::forceCreate([
            'invoice_no' => 'PI-IMM', 'party_type' => 'supplier', 'supplier_id' => $unpaid->supplier_id, 'invoice_date' => now()->toDateString(),
            'payment_timing' => 'immediate', 'payment_method' => 'cash', 'tax_mode' => 'no_tax', 'subtotal' => 50, 'tax_amount' => 0, 'total' => 50, 'status' => 'posted',
        ]);

        $this->pay($partial, $cash, 100);
        $this->pay($paid, $cash, 700);
        $this->pay($over, $cash, 950);
        $this->postReturnAll($returned); // مرتجع يغطي كامل الإجمالي: مسدد (كان يظهر «مسدد» بالصف و«جزئيًا» بالفلتر)
        $this->assertSame('paid', $returned->fresh()->paymentSnapshot()[0]);

        $user = $this->user(['view']);
        $this->list($user, ['ps' => 'unpaid'])->assertSee('PI-UNPAID')->assertDontSee('PI-PARTIAL')->assertDontSee('PI-PAID')->assertDontSee('PI-RETURNED')->assertDontSee('PI-OVER')->assertDontSee('PI-IMM');
        $this->list($user, ['ps' => 'partial'])->assertSee('PI-PARTIAL')->assertDontSee('PI-UNPAID')->assertDontSee('PI-PAID')->assertDontSee('PI-RETURNED')->assertDontSee('PI-OVER')->assertDontSee('PI-IMM');
        $this->list($user, ['ps' => 'paid'])->assertSee('PI-PAID')->assertSee('PI-RETURNED')->assertSee('PI-OVER')->assertSee('PI-IMM')->assertDontSee('PI-UNPAID')->assertDontSee('PI-PARTIAL');
    }

    public function test_pay_button_and_modal_appear_only_with_create_permission(): void
    {
        ['invoice' => $invoice] = $this->deferredInvoice(1000);

        $with = $this->show($this->user(['view'], ['view', 'create', 'cancel']), $invoice)->assertOk();
        $with->assertSee('id="bPay"', false)->assertSee('id="payForm"', false)->assertSee(str_replace('/', '\/', route('purchase-invoices.payments.store', $invoice)), false)
            ->assertSee(PaymentVoucher::nextNumber())->assertSee('المدفوعات')->assertSee('تسجيل دفعة');

        $without = $this->show($this->user(['view'], ['view']), $invoice)->assertOk();
        $without->assertDontSee('id="bPay"', false)->assertDontSee('id="payForm"', false);
    }

    public function test_pay_button_hidden_for_immediate_draft_and_canceled(): void
    {
        ['invoice' => $invoice] = $this->deferredInvoice(1000);
        $user = $this->user(['view'], ['view', 'create']);

        $invoice->update(['payment_timing' => 'immediate', 'payment_method' => 'cash']);
        $this->show($user, $invoice->fresh())->assertOk()->assertDontSee('id="bPay"', false);

        $invoice->update(['payment_timing' => 'deferred', 'status' => 'draft']);
        $this->show($user, $invoice->fresh())->assertOk()->assertDontSee('id="bPay"', false);

        $invoice->update(['status' => 'canceled']);
        $this->show($user, $invoice->fresh())->assertOk()->assertDontSee('id="bPay"', false);
    }

    public function test_payments_panel_lists_real_payments_cancel_action_and_log(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->deferredInvoice(1000);
        $payment = $this->pay($invoice, $cash, 300);
        $voucherNo = $payment->paymentVoucher->voucher_no;

        $res = $this->show($this->user(['view'], ['view', 'create', 'cancel']), $invoice->fresh())->assertOk();
        $res->assertSee($voucherNo)->assertSee('data-payc="'.$payment->id.'"', false)
            ->assertSee(route('purchase-invoices.payments.cancel', [$invoice, $payment]), false)
            ->assertSee('سُجّلت دفعة')->assertSee('مسدد جزئيًا')->assertSee('700.00');

        // بلا صلاحية الإلغاء: الدفعة ظاهرة لكن بلا زر إلغاء
        $this->show($this->user(['view'], ['view', 'create']), $invoice->fresh())->assertOk()->assertSee($voucherNo)->assertDontSee('data-payc=', false);
    }

    public function test_cancelled_payment_shows_struck_with_reversal_and_restores_remaining(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->deferredInvoice(1000);
        $payment = $this->pay($invoice, $cash, 1000);
        $this->assertSame('paid', $invoice->fresh()->payment_status);

        $user = $this->user(['view'], ['view', 'create', 'cancel']);
        $this->actingAs($user)->patchJson(route('purchase-invoices.payments.cancel', [$invoice, $payment]))
            ->assertOk()->assertJson(['payment_status' => 'unpaid', 'remaining_amount' => 1000, 'paid_amount' => 0]);

        $invoice = $invoice->fresh();
        $this->assertSame(['unpaid', 0.0, 1000.0], $invoice->paymentSnapshot());
        $reversal = ReceiptVoucher::find($payment->fresh()->reversal_receipt_voucher_id);
        $this->assertNotNull($reversal);

        $this->show($user, $invoice)->assertOk()->assertSee('ملغاة')->assertSee($reversal->voucher_no)->assertSee('أُلغيت دفعة')->assertSee('غير مسدد')
            ->assertDontSee('data-payc=', false);
    }

    public function test_overpayment_shows_credit_balance_on_show_page(): void
    {
        ['invoice' => $invoice, 'cash' => $cash] = $this->deferredInvoice(1000);
        $this->pay($invoice, $cash, 1250);

        $this->show($this->user(['view'], ['view', 'create']), $invoice->fresh())->assertOk()
            ->assertSee('رصيد دائن للمورد (زيادة دفع)')->assertSee('250.00')->assertSee('100%');
    }

    public function test_more_menu_has_payments_item_for_posted_invoice(): void
    {
        ['invoice' => $invoice] = $this->deferredInvoice(1000);
        $this->show($this->user(['view']), $invoice)->assertOk()->assertSee('data-m="pay"', false);
    }
}
