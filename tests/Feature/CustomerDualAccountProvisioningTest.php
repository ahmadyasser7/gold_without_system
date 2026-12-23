<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Services\PartyAccountProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDualAccountProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_payable_and_receivable_accounts_are_both_created_on_registration(): void
    {
        $receivables = $this->group('1203', 'العملاء', 'asset', 'debit');
        $payables = $this->group('2203', 'دائنون', 'liability', 'credit');

        $customer = Customer::create([
            'name' => 'محمد',
            'phone' => '0500000000',
        ])->refresh();

        // قرار المالك (V2): حساب المديونية (1203) يُنشأ مع العميل كحساب الدائنية (2203)، وليس عند أول بيع.
        $this->assertNotNull($customer->accounting_account_id);
        $this->assertNotNull($customer->payable_accounting_account_id);
        $this->assertSame($payables->id, $customer->payableAccountingAccount->parent_id);
        $this->assertSame("22030001", $customer->payableAccountingAccount->code);
        $this->assertSame($receivables->id, $customer->accountingAccount->parent_id);
        $this->assertSame("12030001", $customer->accountingAccount->code);

        // الدالة الكسولة الموجودة تعيد نفس الحساب ولا تنشئ آخر
        $receivableId = app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        $this->assertSame($receivableId, $customer->refresh()->accounting_account_id);
        $this->assertSame(1, AccountingAccount::where("parent_id", $receivables->id)->count());

        $this->assertNotSame($customer->accounting_account_id, $customer->payable_accounting_account_id);
    }

    public function test_receivable_is_skipped_when_group_1203_is_missing(): void
    {
        $this->group("2203", "دائنون", "liability", "credit");

        $customer = Customer::create(["name" => "بلا شجرة مدينين", "phone" => "0500000001"])->refresh();

        $this->assertNull($customer->accounting_account_id);
        $this->assertNotNull($customer->payable_accounting_account_id);
    }

    private function group(string $code, string $name, string $type, string $balance): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $balance,
            'is_group' => true,
            'is_system' => false,
            'allow_manual_entries' => false,
            'level' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }
}
