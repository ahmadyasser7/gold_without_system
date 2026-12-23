<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\PaymentVoucher;
use App\Models\ProductCategory;
use App\Models\ReceiptVoucher;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CashDocumentPostingService;
use App\Services\CustomerReservationService;
use App\Services\PagePermissionService;
use App\Services\VoucherCounterAccountResolver;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * إرجاع سند قبض مُرحّل بترحيل عكسي (سند صرف جديد بتاريخ اليوم) + حراسه + صلاحيتا الإرجاع (`reverse` و`return-receipt`).
 */
class ReceiptVoucherReturnTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    private CashAccount $cash;

    private AccountingAccount $cashLedger;

    private AccountingAccount $revenue;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['2201', 'الموردون', 'liability', 'credit'], ['2203', 'دائنون', 'liability', 'credit'], ['1203', 'العملاء', 'asset', 'debit']] as [$code, $name, $type, $balance]) {
            AccountingAccount::create(['code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $balance,
                'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
        }

        $this->account = Account::create(['name' => 'مدير', 'email' => 'rvr-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);

        $this->cashLedger = $this->leaf('11101', 'صندوق', 'asset', 'debit');
        $this->revenue = $this->leaf('41101', 'إيراد', 'revenue', 'credit');
        $this->cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'ledger_account_id' => $this->cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);

        // رصيد افتتاحي للصندوق عبر سند قبض عادي (يُنفق منه في اختبارات نقص الرصيد).
        $this->postedReceipt(['amount' => 1000, 'payer_name' => 'تمويل']);
    }

    // ───── الإرجاع الناجح ─────

    public function test_a_posted_customer_receipt_is_returned_with_a_mirrored_posted_payment_voucher(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $receipt = $this->postedReceipt(['payer_type' => 'customer', 'customer_id' => $customer->id, 'payer_name' => null,
            'counter_account_id' => app(VoucherCounterAccountResolver::class)->forReceipt('customer', $customer->id, null),
            'amount' => 500, 'method' => 'transfer', 'voucher_date' => now()->subDays(5)->toDateString()]);
        $this->assertSame(1500.0, $this->cashBalance());

        $payment = app(CashDocumentPostingService::class)->returnReceipt($receipt);

        $this->assertTrue(Schema::hasColumn('receipt_vouchers', 'return_payment_voucher_id'));
        $this->assertSame('posted', $payment->status);
        $this->assertNotNull($payment->journal_entry_id);
        $this->assertSame(now()->toDateString(), $payment->voucher_date->toDateString());
        $this->assertSame($this->cash->id, (int) $payment->cash_account_id);
        $this->assertSame((int) $receipt->counter_account_id, (int) $payment->counter_account_id);
        $this->assertSame('customer', $payment->payee_type);
        $this->assertSame($customer->id, (int) $payment->customer_id);
        $this->assertNull($payment->supplier_id);
        $this->assertSame(500.0, (float) $payment->amount);
        $this->assertSame('transfer', $payment->method);
        $this->assertSame($receipt->voucher_no, $payment->reference);
        $this->assertSame('إرجاع سند قبض '.$receipt->voucher_no, $payment->notes);

        // قيد معكوس حرفيًا: مدين الحساب المقابل (بالطرف) ودائن الصندوق، والصندوق يعود لرصيده قبل السند.
        $lines = $payment->journalEntry->lines;
        $this->assertCount(2, $lines);
        $debit = $lines->firstWhere('debit', '>', 0);
        $credit = $lines->firstWhere('credit', '>', 0);
        $this->assertSame((int) $receipt->counter_account_id, (int) $debit->accounting_account_id);
        $this->assertSame(500.0, (float) $debit->debit);
        $this->assertSame('customer', $debit->party_type);
        $this->assertSame($customer->id, (int) $debit->party_id);
        $this->assertSame($this->cashLedger->id, (int) $credit->accounting_account_id);
        $this->assertSame(500.0, (float) $credit->credit);
        $this->assertSame(1000.0, $this->cashBalance());

        $receipt = $receipt->fresh();
        $this->assertSame($payment->id, (int) $receipt->return_payment_voucher_id);
        $this->assertNotNull($receipt->returned_at);
        $this->assertSame($payment->id, $receipt->returnPaymentVoucher->id);
        $this->assertSame($receipt->id, $payment->returnedReceiptVoucher->id);
        $this->assertSame('هذا السند هو إرجاع لسند قبض، ولا يمكن إرجاعه مرة أخرى.', $this->returnPaymentReason($payment));
        $this->assertSame('تم إرجاع هذا السند مسبقًا.', $receipt->returnBlockReason());
    }

    public function test_a_posted_supplier_receipt_is_returned(): void
    {
        $supplier = Supplier::create(['name' => 'مورد النور', 'phone' => '0500000002']);
        $receipt = $this->postedReceipt(['payer_type' => 'supplier', 'supplier_id' => $supplier->id, 'payer_name' => null,
            'counter_account_id' => app(VoucherCounterAccountResolver::class)->forReceipt('supplier', null, $supplier->id), 'amount' => 300]);

        $payment = app(CashDocumentPostingService::class)->returnReceipt($receipt);

        $this->assertSame('supplier', $payment->payee_type);
        $this->assertSame($supplier->id, (int) $payment->supplier_id);
        $this->assertNull($payment->customer_id);
        $debit = $payment->journalEntry->lines->firstWhere('debit', '>', 0);
        $this->assertSame((int) $receipt->counter_account_id, (int) $debit->accounting_account_id);
        $this->assertSame('supplier', $debit->party_type);
        $this->assertSame($supplier->id, (int) $debit->party_id);
        $this->assertSame(1000.0, $this->cashBalance());
        $this->assertSame($payment->id, (int) $receipt->fresh()->return_payment_voucher_id);
    }

    public function test_a_posted_other_party_receipt_is_returned_and_keeps_the_payer_name(): void
    {
        $receipt = $this->postedReceipt(['payer_type' => 'other', 'payer_name' => 'جهة أخرى', 'amount' => 250]);

        $payment = app(CashDocumentPostingService::class)->returnReceipt($receipt);

        $this->assertSame('other', $payment->payee_type);
        $this->assertSame('جهة أخرى', $payment->payee_name);
        $this->assertSame($this->revenue->id, (int) $payment->counter_account_id);
        $this->assertSame(1000.0, $this->cashBalance());
    }

    public function test_the_http_route_returns_the_receipt_and_redirects_to_the_new_payment_voucher(): void
    {
        $receipt = $this->postedReceipt(['amount' => 400]);

        $this->actingAs($this->account)->patch(route('accounting.receipt-vouchers.reverse', $receipt))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('accounting.payment-vouchers.show', PaymentVoucher::where('reference', $receipt->voucher_no)->firstOrFail()))
            ->assertSessionHas('status');

        $this->assertNotNull($receipt->fresh()->return_payment_voucher_id);
        $this->assertSame(1000.0, $this->cashBalance());

        // الإرجاع المزدوج عبر الراوت: رسالة خطأ بلا سند صرف ثانٍ.
        $this->actingAs($this->account)->patch(route('accounting.receipt-vouchers.reverse', $receipt))
            ->assertSessionHas('error', 'تم إرجاع هذا السند مسبقًا.');
        $this->assertSame(1, PaymentVoucher::where('reference', $receipt->voucher_no)->count());
    }

    public function test_the_receipt_and_payment_pages_still_render_after_a_return(): void
    {
        $receipt = $this->postedReceipt(['amount' => 120]);
        $untouched = $this->postedReceipt(['amount' => 55]);
        $payment = app(CashDocumentPostingService::class)->returnReceipt($receipt);

        $this->actingAs($this->account);
        $this->get(route('accounting.receipt-vouchers.index'))->assertOk();
        $this->get(route('accounting.receipt-vouchers.show', $untouched))->assertOk();   // مرحّل قابل للإرجاع
        $this->get(route('accounting.receipt-vouchers.show', $receipt))->assertOk();     // مُرجَع
        $this->get(route('accounting.payment-vouchers.index'))->assertOk();
        $this->get(route('accounting.payment-vouchers.show', $payment))->assertOk();     // السند العكسي

        // قوائم السندات تحمّل علاقات الإرجاع دفعة واحدة (بلا N+1): الصفحتان تعملان بصفوف مُرجَعة وغير مُرجَعة معًا.
        $this->assertTrue(PaymentVoucher::with('returnedReceiptVoucher')->get()->contains(fn ($v) => $v->returnedReceiptVoucher?->id === $receipt->id));
        $this->assertTrue(ReceiptVoucher::with('returnPaymentVoucher')->get()->contains(fn ($v) => $v->returnPaymentVoucher?->id === $payment->id));
    }

    // ───── المنع ─────

    public function test_a_receipt_cannot_be_returned_twice(): void
    {
        $receipt = $this->postedReceipt(['amount' => 200]);
        $service = app(CashDocumentPostingService::class);
        $service->returnReceipt($receipt);

        $this->assertReturnRejected($receipt->fresh(), 'تم إرجاع هذا السند مسبقًا.');
        $this->assertSame(1, PaymentVoucher::where('reference', $receipt->voucher_no)->count());
        $this->assertSame(1000.0, $this->cashBalance());
    }

    public function test_draft_and_canceled_receipts_cannot_be_returned(): void
    {
        $draft = $this->draftReceipt(['amount' => 90]);
        $this->assertReturnRejected($draft, 'إرجاع سند القبض متاح للسندات المرحّلة فقط.');

        $canceled = $this->draftReceipt(['amount' => 80]);
        $canceled->update(['status' => 'canceled']);
        $this->assertReturnRejected($canceled->fresh(), 'إرجاع سند القبض متاح للسندات المرحّلة فقط.');

        $this->assertSame(0, PaymentVoucher::count());
    }

    public function test_an_employee_receipt_cannot_be_returned(): void
    {
        $employee = Employee::factory()->create();
        $receipt = $this->postedReceipt(['payer_type' => 'employee', 'employee_id' => $employee->id, 'payer_name' => null, 'amount' => 60]);

        $this->assertReturnRejected($receipt, 'إرجاع سند القبض متاح لسندات العملاء والموردين والجهات الأخرى فقط.');
        $this->assertSame(0, PaymentVoucher::count());
    }

    public function test_a_receipt_that_is_itself_the_return_of_a_payment_voucher_cannot_be_returned(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $voucher = $this->postedPayment(['payee_type' => 'customer', 'customer_id' => $customer->id, 'payee_name' => null,
            'counter_account_id' => app(VoucherCounterAccountResolver::class)->forPayment('customer', $customer->id, null), 'amount' => 150]);

        $returnReceipt = app(CashDocumentPostingService::class)->returnPayment($voucher);

        $this->assertReturnRejected($returnReceipt, 'هذا السند هو إرجاع لسند صرف، ولا يمكن إرجاعه مرة أخرى.');
        $this->assertSame(1, PaymentVoucher::count());
    }

    public function test_a_payment_voucher_that_is_itself_the_return_of_a_receipt_cannot_be_returned(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $receipt = $this->postedReceipt(['payer_type' => 'customer', 'customer_id' => $customer->id, 'payer_name' => null,
            'counter_account_id' => app(VoucherCounterAccountResolver::class)->forReceipt('customer', $customer->id, null), 'amount' => 175]);
        $payment = app(CashDocumentPostingService::class)->returnReceipt($receipt);
        $receiptsBefore = ReceiptVoucher::count();

        try {
            app(CashDocumentPostingService::class)->returnPayment($payment);
            $this->fail('A payment voucher that is a receipt return must not be returned.');
        } catch (ValidationException $e) {
            $this->assertSame('هذا السند هو إرجاع لسند قبض، ولا يمكن إرجاعه مرة أخرى.', $e->errors()['voucher'][0]);
        }

        $this->assertSame($receiptsBefore, ReceiptVoucher::count());
        $this->assertNull($payment->fresh()->return_receipt_voucher_id);
    }

    public function test_the_reversal_payment_voucher_cannot_be_edited_and_offers_no_edit_button(): void
    {
        $receipt = $this->postedReceipt(['amount' => 220]);
        $payment = app(CashDocumentPostingService::class)->returnReceipt($receipt);
        $this->assertSame(1000.0, $this->cashBalance());

        try {
            app(CashDocumentPostingService::class)->updatePayment($payment->fresh(), [
                'cash_account_id' => $this->cash->id,
                'counter_account_id' => $this->revenue->id,
                'voucher_date' => now()->toDateString(),
                'payee_type' => 'other',
                'payee_name' => 'اسم جديد',
                'amount' => 50,
                'method' => 'cash',
                'correction_reason' => 'محاولة تعديل السند العكسي',
            ]);
            $this->fail('A receipt-return payment voucher must not be editable.');
        } catch (ValidationException $e) {
            $this->assertSame('لا يمكن تعديل سند صرف هو إرجاع لسند قبض.', $e->errors()['voucher'][0]);
        }

        $this->assertSame(220.0, (float) $payment->fresh()->amount);
        $this->assertSame(1000.0, $this->cashBalance());

        // لا زر تعديل بصفحة العرض ولا بالقائمة للسند العكسي، وبقي لسند صرف عادي بجانبه.
        $normal = $this->postedPayment(['amount' => 30]);
        $this->actingAs($this->account);
        $this->get(route('accounting.payment-vouchers.show', $payment))->assertOk()->assertDontSee('تعديل السند');
        $this->get(route('accounting.payment-vouchers.show', $normal))->assertOk()->assertSee('تعديل السند');
        $edit = fn ($v) => 'edit='.$v->id;
        $this->get(route('accounting.payment-vouchers.index'))->assertOk()
            ->assertDontSee($edit($payment).'"', false)
            ->assertSee($edit($normal).'"', false);
    }

    public function test_a_returned_receipt_cannot_be_edited(): void
    {
        $receipt = $this->postedReceipt(['amount' => 220]);
        app(CashDocumentPostingService::class)->returnReceipt($receipt);

        try {
            app(CashDocumentPostingService::class)->updateReceipt($receipt->fresh(), [
                'cash_account_id' => $this->cash->id,
                'counter_account_id' => $this->revenue->id,
                'voucher_date' => now()->toDateString(),
                'payer_type' => 'other',
                'payer_name' => 'اسم جديد',
                'amount' => 999,
                'method' => 'cash',
                'correction_reason' => 'محاولة تعديل بعد الإرجاع',
            ]);
            $this->fail('A returned receipt must not be editable.');
        } catch (ValidationException $e) {
            $this->assertSame('لا يمكن تعديل سند قبض تم إرجاعه.', $e->errors()['voucher'][0]);
        }

        $fresh = $receipt->fresh();
        $this->assertSame(220.0, (float) $fresh->amount);
        $this->assertSame('جهة اختبار', $fresh->payer_name);
    }

    public function test_reservation_deposit_vouchers_cannot_be_returned_from_here(): void
    {
        $depositAccount = $this->leaf(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'GD', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المستودع', 'code' => '90', 'type' => 'inventory']);
        $service = app(CustomerReservationService::class);
        $reserve = function (string $code, array $extra = []) use ($category, $warehouse, $service) {
            $item = JewelryItem::create([
                'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
                'name' => 'قطعة '.$code, 'cost' => 600, 'sell_price' => 1000, 'status' => 'in_stock', 'condition' => 'new',
            ]);

            return $service->create(array_merge([
                'customer_id' => null, 'walk_in_name' => 'عميل حجز', 'walk_in_phone' => null,
                'jewelry_item_id' => $item->id, 'agreed_price' => 1000, 'deposit_amount' => 200,
                'refundable' => true, 'expires_at' => now()->addDays(3), 'cash_account_id' => $this->cash->id,
                'payment_method' => 'cash', 'notes' => null,
            ], $extra));
        };

        // 1) سند العربون الأول + 2) دفعة عربون إضافية.
        $reservation = $reserve('RES-1');
        $service->addPayment($reservation, ['amount' => 100, 'cash_account_id' => $this->cash->id, 'method' => 'cash']);
        $primary = $reservation->fresh()->receiptVoucher;
        $extra = $reservation->fresh()->payments()->firstOrFail()->receiptVoucher;
        $this->assertSame($depositAccount->id, (int) $primary->counter_account_id);

        $reason = 'هذا السند عربون حجز، ويُسترد من شاشة الحجز لا من هنا.';
        $this->assertReturnRejected($primary, $reason);
        $this->assertReturnRejected($extra, $reason);

        // 3) سند ثانٍ من دفع مختلط: مذكور فقط داخل JSON توزيع الدفعات بلا عمود مباشر.
        $split = $reserve('RES-2', ['deposit_amount' => 300, 'payment_allocations' => [
            ['method' => 'cash', 'cash_account_id' => $this->cash->id, 'card_type_id' => null, 'amount' => 100],
            ['method' => 'cash', 'cash_account_id' => $this->cash->id, 'card_type_id' => null, 'amount' => 200],
        ]]);
        $secondVoucherId = (int) $split->payment_allocations[1]['receipt_voucher_id'];
        $this->assertNotSame($secondVoucherId, (int) $split->fresh()->receipt_voucher_id);
        $this->assertReturnRejected(ReceiptVoucher::findOrFail($secondVoucherId), $reason);

        // سند قبض عادي بجانبها يبقى قابلًا للإرجاع (لا حجب شامل).
        $this->assertNull($this->postedReceipt(['amount' => 70])->returnBlockReason());
        $this->assertSame(0, PaymentVoucher::count());
    }

    public function test_insufficient_cash_rejects_the_return_without_any_partial_effect(): void
    {
        $receipt = $this->postedReceipt(['amount' => 500]);
        $this->postedPayment(['amount' => 1200]); // الرصيد 1500 - 1200 = 300 < 500
        $this->assertSame(300.0, $this->cashBalance());
        $paymentsBefore = PaymentVoucher::count();
        $entriesBefore = AccountingJournalEntry::count();

        try {
            app(CashDocumentPostingService::class)->returnReceipt($receipt);
            $this->fail('The return must be rejected when the cash box cannot cover it.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('لا يكفي', $e->errors()['cash_account_id'][0]);
        }

        $this->assertSame($paymentsBefore, PaymentVoucher::count());
        $this->assertSame($entriesBefore, AccountingJournalEntry::count());
        $fresh = $receipt->fresh();
        $this->assertNull($fresh->return_payment_voucher_id);
        $this->assertNull($fresh->returned_at);
        $this->assertSame(300.0, $this->cashBalance());

        // وعبر الراوت: رسالة النقص تظهر كما هي والسند يبقى غير مُرجَع.
        $this->actingAs($this->account)->patch(route('accounting.receipt-vouchers.reverse', $receipt))
            ->assertSessionHas('error');
        $this->assertNull($receipt->fresh()->return_payment_voucher_id);
        $this->assertSame($paymentsBefore, PaymentVoucher::count());
    }

    // ───── الصلاحيات ─────

    public function test_the_permission_mapping_puts_both_return_routes_on_post(): void
    {
        $permissions = app(PagePermissionService::class);

        $this->assertSame(['page_key' => 'accounting_receipt_vouchers', 'action' => 'post'], $permissions->resolve('accounting.receipt-vouchers.reverse'));
        $this->assertSame(['page_key' => 'accounting_payment_vouchers', 'action' => 'post'], $permissions->resolve('accounting.payment-vouchers.return-receipt'));
        $this->assertSame('view', $permissions->resolve('accounting.payment-vouchers.show')['action']);
    }

    public function test_a_view_only_employee_cannot_return_a_receipt_but_a_post_employee_can(): void
    {
        $receipt = $this->postedReceipt(['amount' => 140]);

        $this->actingAsEmployee(['accounting_receipt_vouchers' => ['view']])
            ->patch(route('accounting.receipt-vouchers.reverse', $receipt))
            ->assertForbidden();
        $this->assertNull($receipt->fresh()->return_payment_voucher_id);
        $this->assertSame(0, PaymentVoucher::count());

        $this->actingAsEmployee(['accounting_receipt_vouchers' => ['view', 'post']])
            ->patch(route('accounting.receipt-vouchers.reverse', $receipt))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertNotNull($receipt->fresh()->return_payment_voucher_id);
        $this->assertSame(1000.0, $this->cashBalance());
    }

    public function test_a_view_only_employee_cannot_return_a_payment_voucher_but_a_post_employee_can(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $voucher = $this->postedPayment(['payee_type' => 'customer', 'customer_id' => $customer->id, 'payee_name' => null,
            'counter_account_id' => app(VoucherCounterAccountResolver::class)->forPayment('customer', $customer->id, null), 'amount' => 130]);

        $this->actingAsEmployee(['accounting_payment_vouchers' => ['view']])
            ->patch(route('accounting.payment-vouchers.return-receipt', $voucher))
            ->assertForbidden();
        $this->assertNull($voucher->fresh()->return_receipt_voucher_id);

        $this->actingAsEmployee(['accounting_payment_vouchers' => ['view', 'post']])
            ->patch(route('accounting.payment-vouchers.return-receipt', $voucher))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertNotNull($voucher->fresh()->return_receipt_voucher_id);
    }

    // ───── أدوات ─────

    private function leaf(string $code, string $name, string $type, string $balance): AccountingAccount
    {
        return AccountingAccount::create(['code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $balance, 'is_group' => false, 'is_active' => true]);
    }

    private function draftReceipt(array $overrides = []): ReceiptVoucher
    {
        return ReceiptVoucher::create(array_merge([
            'voucher_no' => ReceiptVoucher::nextNumber(),
            'cash_account_id' => $this->cash->id,
            'counter_account_id' => $this->revenue->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'جهة اختبار',
            'amount' => 500,
            'method' => 'cash',
            'status' => 'draft',
        ], $overrides));
    }

    private function postedReceipt(array $overrides = []): ReceiptVoucher
    {
        return app(CashDocumentPostingService::class)->postReceipt($this->draftReceipt($overrides));
    }

    private function postedPayment(array $overrides = []): PaymentVoucher
    {
        $voucher = PaymentVoucher::create(array_merge([
            'voucher_no' => PaymentVoucher::nextNumber(),
            'cash_account_id' => $this->cash->id,
            'counter_account_id' => $this->revenue->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'other',
            'payee_name' => 'مستفيد اختبار',
            'amount' => 100,
            'method' => 'cash',
            'status' => 'draft',
        ], $overrides));

        return app(CashDocumentPostingService::class)->postPayment($voucher);
    }

    /** رصيد دفتر أستاذ حساب الصندوق من القيود المُرحّلة (مدين − دائن). */
    private function cashBalance(): float
    {
        return round((float) DB::table('accounting_journal_entry_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.status', 'posted')
            ->where('l.accounting_account_id', $this->cashLedger->id)
            ->selectRaw('COALESCE(SUM(l.debit), 0) - COALESCE(SUM(l.credit), 0) as balance')
            ->value('balance'), 2);
    }

    private function assertReturnRejected(ReceiptVoucher $receipt, string $message): void
    {
        $this->assertSame($message, $receipt->returnBlockReason());
        $this->assertFalse($receipt->canBeReturned());

        try {
            app(CashDocumentPostingService::class)->returnReceipt($receipt);
            $this->fail('The receipt should not be returnable: '.$message);
        } catch (ValidationException $e) {
            $this->assertSame($message, $e->errors()['voucher'][0]);
        }
    }

    private function returnPaymentReason(PaymentVoucher $payment): ?string
    {
        try {
            app(CashDocumentPostingService::class)->returnPayment($payment);
        } catch (ValidationException $e) {
            return $e->errors()['voucher'][0];
        }

        return null;
    }

    /** @param  array<string, list<string>>  $grants  page_key => actions */
    private function actingAsEmployee(array $grants): self
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'rvr-emp-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => false]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        foreach ($grants as $pageKey => $actions) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => $pageKey, 'actions' => $actions]);
        }

        return $this->actingAs($account);
    }
}
