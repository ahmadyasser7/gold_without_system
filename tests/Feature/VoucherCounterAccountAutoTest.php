<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Models\Supplier;
use App\Services\CashDocumentPostingService;
use App\Services\PartyAccountProvisioningService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * الحساب المقابل لسندات القبض والصرف يُحدَّد تلقائيًا من العميل/المورد المختار
 * (حساب ذمته)، ويبقى اختيار المستخدم اليدوي هو الأولوية.
 */
class VoucherCounterAccountAutoTest extends TestCase
{
    use RefreshDatabase;

    private AccountingAccount $customersGroup;

    private AccountingAccount $customerPayablesGroup;

    private AccountingAccount $suppliersGroup;

    private CashAccount $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customersGroup = $this->group('1203', 'العملاء', 'asset', 'debit');
        $this->customerPayablesGroup = $this->group('2203', 'دائنون', 'liability', 'credit');
        $this->suppliersGroup = $this->group('2201', 'الموردون', 'liability', 'credit');

        $ledger = AccountingAccount::create([
            'code' => '110101', 'name_ar' => 'الصندوق', 'account_type' => 'asset', 'normal_balance' => 'debit',
            'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true,
        ]);
        $this->cash = CashAccount::create([
            'name' => 'صندوق الاختبار', 'type' => 'cash', 'ledger_account_id' => $ledger->id, 'is_active' => true,
        ]);

        // تمويل الصندوق ليسمح بسندات الصرف (يُرفض الصرف عند عدم كفاية الرصيد).
        $fundingCounter = AccountingAccount::create([
            'code' => '310001', 'name_ar' => 'رأس المال', 'account_type' => 'equity', 'normal_balance' => 'credit',
            'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true,
        ]);
        $funding = ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND-1', 'cash_account_id' => $this->cash->id, 'counter_account_id' => $fundingCounter->id,
            'voucher_date' => now()->toDateString(), 'payer_type' => 'other', 'payer_name' => 'تمويل', 'amount' => 1000,
            'method' => 'cash', 'status' => 'draft',
        ]);
        app(CashDocumentPostingService::class)->postReceipt($funding);
    }

    public function test_receipt_from_a_customer_uses_the_customer_receivable_account(): void
    {
        $customer = Customer::create(['name' => 'خالد', 'phone' => '0500000001']);

        $this->actingAsAdmin()->post(route('accounting.receipt-vouchers.store'), $this->receipt(['payer_type' => 'customer', 'customer_id' => $customer->id]))
            ->assertRedirect();

        $voucher = ReceiptVoucher::latest('id')->firstOrFail();
        $expected = app(PartyAccountProvisioningService::class)->customerAccountId($customer->fresh());
        $this->assertSame($expected, $voucher->counter_account_id);
        $this->assertSame($this->customersGroup->id, AccountingAccount::find($voucher->counter_account_id)->parent_id);
    }

    public function test_receipt_from_a_supplier_uses_the_supplier_account(): void
    {
        $supplier = Supplier::create(['name' => 'مورد الاختبار']);

        $this->actingAsAdmin()->post(route('accounting.receipt-vouchers.store'), $this->receipt(['payer_type' => 'supplier', 'supplier_id' => $supplier->id]))
            ->assertRedirect();

        $voucher = ReceiptVoucher::latest('id')->firstOrFail();
        $this->assertSame($this->suppliersGroup->id, AccountingAccount::find($voucher->counter_account_id)->parent_id);
        $this->assertSame($supplier->fresh()->accounting_account_id, $voucher->counter_account_id);
    }

    public function test_payment_to_a_supplier_uses_the_supplier_account(): void
    {
        $supplier = Supplier::create(['name' => 'مورد الصرف']);

        $this->actingAsAdmin()->post(route('accounting.payment-vouchers.store'), $this->payment(['payee_type' => 'supplier', 'supplier_id' => $supplier->id]))
            ->assertRedirect();

        $voucher = PaymentVoucher::latest('id')->firstOrFail();
        $this->assertSame($supplier->fresh()->accounting_account_id, $voucher->counter_account_id);
        $this->assertSame($this->suppliersGroup->id, AccountingAccount::find($voucher->counter_account_id)->parent_id);
    }

    public function test_payment_to_a_customer_uses_the_customer_payable_account(): void
    {
        $customer = Customer::create(['name' => 'عميل دائن', 'phone' => '0500000002'])->refresh();

        $this->actingAsAdmin()->post(route('accounting.payment-vouchers.store'), $this->payment(['payee_type' => 'customer', 'customer_id' => $customer->id]))
            ->assertRedirect();

        $voucher = PaymentVoucher::latest('id')->firstOrFail();
        $this->assertSame($customer->payable_accounting_account_id, $voucher->counter_account_id);
        $this->assertSame($this->customerPayablesGroup->id, AccountingAccount::find($voucher->counter_account_id)->parent_id);
    }

    public function test_an_explicit_counter_account_is_kept(): void
    {
        $customer = Customer::create(['name' => 'عميل بحساب يدوي', 'phone' => '0500000003']);
        $manual = AccountingAccount::create([
            'code' => '119999', 'name_ar' => 'حساب يدوي', 'account_type' => 'asset', 'normal_balance' => 'debit',
            'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true,
        ]);

        $this->actingAsAdmin()->post(route('accounting.receipt-vouchers.store'), $this->receipt([
            'payer_type' => 'customer', 'customer_id' => $customer->id, 'counter_account_id' => $manual->id,
        ]))->assertRedirect();

        $this->assertSame($manual->id, ReceiptVoucher::latest('id')->firstOrFail()->counter_account_id);
    }

    public function test_an_other_payer_without_counter_account_is_still_rejected(): void
    {
        $this->actingAsAdmin()->post(route('accounting.receipt-vouchers.store'), $this->receipt(['payer_type' => 'other', 'payer_name' => 'جهة']))
            ->assertRedirect();

        $voucher = ReceiptVoucher::latest('id')->first();
        $this->assertNotNull($voucher);
        $this->assertNull($voucher->counter_account_id);
    }

    public function test_the_create_modals_ship_the_autofill_script_with_party_accounts(): void
    {
        $supplier = Supplier::create(['name' => 'مورد ظاهر']);
        app(PartyAccountProvisioningService::class)->supplierAccountId($supplier);
        $account = $supplier->fresh()->accounting_account_id;

        $admin = $this->actingAsAdmin();
        foreach (['accounting.receipt-vouchers.index', 'accounting.payment-vouchers.index'] as $route) {
            $html = $admin->get(route($route))->assertOk()->getContent();
            $this->assertTrue(str_contains($html, 'تم تحديد الحساب المقابل تلقائيًا'), $route.': autofill script missing');
            $this->assertTrue(str_contains($html, '"'.$supplier->id.'":'.$account), $route.': supplier account map missing');
        }
    }

    private function receipt(array $overrides): array
    {
        return $overrides + [
            'cash_account_id' => $this->cash->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'customer',
            'amount' => 50,
            'method' => 'cash',
        ];
    }

    private function payment(array $overrides): array
    {
        return $overrides + [
            'cash_account_id' => $this->cash->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'supplier',
            'amount' => 50,
            'method' => 'cash',
        ];
    }

    private function actingAsAdmin(): self
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'vc-'.str()->uuid().'@example.test', 'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account);
    }

    private function group(string $code, string $name, string $type, string $balance): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $balance,
            'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false,
            'level' => 3, 'sort_order' => 1, 'is_active' => true,
        ]);
    }
}
