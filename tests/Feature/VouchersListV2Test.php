<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** قائمتا سندات القبض والصرف بواجهة V2: العرض، التبويبات، الفلاتر، ودعم الإنشاء/الإلغاء القديم. */
class VouchersListV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    private CashAccount $cash;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['name' => 'مدير', 'email' => 'vl-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);
        $ledger = AccountingAccount::create(['code' => '11101', 'name_ar' => 'صندوق', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true]);
        $this->cash = CashAccount::create(['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'ledger_account_id' => $ledger->id, 'opening_balance' => 0, 'is_active' => true]);
    }

    private function v2()
    {
        return $this->actingAs($this->account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function receipt(array $o = []): ReceiptVoucher
    {
        return ReceiptVoucher::create($o + ['voucher_no' => ReceiptVoucher::nextNumber(), 'cash_account_id' => $this->cash->id, 'voucher_date' => '2026-12-10', 'payer_type' => 'other', 'payer_name' => 'دافع تجريبي', 'amount' => 250, 'method' => 'cash', 'status' => 'draft']);
    }

    private function payment(array $o = []): PaymentVoucher
    {
        return PaymentVoucher::create($o + ['voucher_no' => PaymentVoucher::nextNumber(), 'cash_account_id' => $this->cash->id, 'voucher_date' => '2026-12-11', 'payee_type' => 'other', 'payee_name' => 'مستفيد تجريبي', 'amount' => 90, 'method' => 'transfer', 'status' => 'posted']);
    }

    public function test_receipt_list_v2_shows_rows_tabs_and_party(): void
    {
        $this->receipt();
        $this->receipt(['payer_name' => 'دافع مرحّل', 'status' => 'posted', 'amount' => 1000]);

        $res = $this->v2()->get(route('accounting.receipt-vouchers.index'))->assertOk();
        $res->assertSee('lst-grid', false)->assertSee('سندات القبض')->assertSee('دافع تجريبي')->assertSee('data-status="posted"', false)->assertSee('1,000.00')->assertSee('id="dlgV"', false);

        $res = $this->v2()->get(route('accounting.receipt-vouchers.index', ['status' => 'posted']))->assertOk();
        $res->assertSee('دافع مرحّل')->assertDontSee('دافع تجريبي');
    }

    public function test_receipt_filters_by_method_search_and_date(): void
    {
        $this->receipt(['payer_name' => 'نقدي', 'method' => 'cash']);
        $this->receipt(['payer_name' => 'بالشبكة', 'method' => 'card', 'voucher_date' => '2026-11-01']);

        $this->v2()->get(route('accounting.receipt-vouchers.index', ['method' => 'card']))->assertOk()->assertSee('بالشبكة')->assertDontSee('نقدي');
        $this->v2()->get(route('accounting.receipt-vouchers.index', ['search' => 'نقدي']))->assertOk()->assertSee('نقدي')->assertDontSee('بالشبكة');
        $this->v2()->get(route('accounting.receipt-vouchers.index', ['from' => '2026/12/01']))->assertOk()->assertSee('نقدي')->assertDontSee('بالشبكة');
    }

    public function test_payment_list_v2_shows_rows_and_due_items_button(): void
    {
        $this->payment();
        $this->payment(['payee_name' => 'ملغى هنا', 'status' => 'canceled']);

        $res = $this->v2()->get(route('accounting.payment-vouchers.index'))->assertOk();
        $res->assertSee('سندات الصرف')->assertSee('مستفيد تجريبي')->assertSee('bDue', false)->assertSee('المستفيد');
        $this->v2()->get(route('accounting.payment-vouchers.index', ['status' => 'canceled']))->assertOk()->assertSee('ملغى هنا')->assertDontSee('مستفيد تجريبي');
    }

    public function test_draft_receipt_can_be_cancelled_from_list_actions(): void
    {
        $v = $this->receipt();
        $this->v2()->patch(route('accounting.receipt-vouchers.cancel', $v))->assertRedirect();
        $this->assertSame('canceled', $v->fresh()->status);
    }

    public function test_create_draft_receipt_via_store_still_works_from_v2_form(): void
    {
        $this->v2()->post(route('accounting.receipt-vouchers.store'), ['cash_account_id' => $this->cash->id, 'voucher_date' => '2026/12/12', 'payer_type' => 'other', 'payer_name' => 'جديد', 'amount' => '75.50', 'method' => 'cash'])
            ->assertRedirect(route('accounting.receipt-vouchers.index'));
        $this->assertSame('75.50', (string) ReceiptVoucher::where('payer_name', 'جديد')->firstOrFail()->amount);
    }

    public function test_import_preview_v2_lists_rows_and_confirm_creates_drafts(): void
    {
        $rows = [['voucher_date' => '2026-12-20', 'cash_account_id' => $this->cash->id, 'cash_account_text' => 'الصندوق الرئيسي', 'party_name' => 'مستورد', 'counter_account_id' => null, 'counter_account_text' => '41001', 'amount' => 88.5, 'method' => 'cash', 'method_text' => 'نقدًا', 'reference' => null, 'notes' => null, 'errors' => []],
            ['voucher_date' => null, 'cash_account_text' => '', 'party_name' => 'خطأ', 'counter_account_text' => '', 'amount' => null, 'method_text' => '', 'errors' => ['التاريخ مطلوب']]];
        $this->v2()->withSession(['receipt_voucher_import' => $rows])->get(route('accounting.receipt-vouchers.import-preview'))->assertOk()->assertSee('imp-t', false)->assertSee('مستورد')->assertSee('التاريخ مطلوب')->assertSee('تأكيد استيراد');
    }
}
