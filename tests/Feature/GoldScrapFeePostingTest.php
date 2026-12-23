<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\Employee;
use App\Models\GoldScrap;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Services\CashDocumentPostingService;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * مصنعية إتلاف الذهب تُرحَّل: مدين حساب مخزون المستودع، ودائن الصندوق (سند صرف) أو المورد (آجل).
 */
class GoldScrapFeePostingTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private ProductCategory $k18;

    private ProductCategory $k24;

    private AccountingAccount $inventory;

    private CashAccount $cash;

    private function ledger(string $code, string $name, string $type, string $normal): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal,
            'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true, 'level' => 4, 'sort_order' => 0,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));

        $this->inventory = $this->ledger('12010099', 'مخزون الذهب بالوزن', 'asset', 'debit');
        $cashLedger = $this->ledger('12079990', 'صندوق', 'asset', 'debit');
        AccountingAccount::create([
            'code' => '2201', 'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit',
            'is_group' => true, 'allow_manual_entries' => false, 'level' => 3, 'is_active' => true,
        ]);
        $this->cash = CashAccount::create(['name' => 'صندوق', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 5000, 'is_active' => true]);
        $capital = $this->ledger('31010001', 'رأس المال', 'equity', 'credit');
        $receipt = ReceiptVoucher::create([
            'voucher_no' => ReceiptVoucher::nextNumber(), 'cash_account_id' => $this->cash->id, 'counter_account_id' => $capital->id,
            'voucher_date' => now()->toDateString(), 'payer_type' => 'other', 'payer_name' => 'تمويل', 'amount' => 5000,
            'method' => 'cash', 'status' => 'draft',
        ]);
        app(CashDocumentPostingService::class)->postReceipt($receipt);
        $this->warehouse = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory', 'inventory_account_id' => $this->inventory->id]);
        $this->k18 = ProductCategory::create(['name' => 'ذهب 18', 'code_prefix' => 'G18', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18]);
        $this->k24 = ProductCategory::create(['name' => 'ذهب 24', 'code_prefix' => 'G24', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 24]);
    }

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'gf-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function payload(array $extra): array
    {
        $source = CategoryWeightBalance::receive($this->k18->id, $this->warehouse->id, CurrentWorkspace::id(), 100, 6000, [
            'movement_type' => 'opening_in', 'moved_at' => now(),
        ]);

        return $extra + [
            'scrap_date' => now()->toDateString(), 'balance_id' => $source->id,
            'target_category_id' => $this->k24->id, 'weight_g' => 40, 'manufacturing_fee' => 150.5,
        ];
    }

    public function test_cash_fee_creates_a_posted_payment_voucher_debiting_the_inventory_account(): void
    {
        $this->actingAs($this->admin())->post(route('gold-scraps.store'), $this->payload([
            'fee_payment_type' => 'cash', 'fee_cash_account_id' => $this->cash->id,
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $scrap = GoldScrap::firstOrFail();
        $voucher = PaymentVoucher::findOrFail($scrap->fee_payment_voucher_id);
        $this->assertSame('posted', $voucher->status);
        $this->assertSame($scrap->scrap_no, $voucher->reference);
        $this->assertEqualsWithDelta(150.5, (float) $voucher->amount, 0.001);

        $this->assertEqualsWithDelta(2400, (float) $scrap->cost_amount, 0.01, 'التكلفة المنقولة من المصدر بلا المصنعية');
        $dst = CategoryWeightBalance::where('product_category_id', $this->k24->id)->firstOrFail();
        $this->assertEqualsWithDelta(30, (float) $dst->weight_grams, 0.001);
        $this->assertEqualsWithDelta(2550.5, (float) $dst->total_cost, 0.01, 'تكلفة 24 = المنقولة 2400 + المصنعية 150.5');
        $src = CategoryWeightBalance::where('product_category_id', $this->k18->id)->firstOrFail();
        $this->assertEqualsWithDelta(3600, (float) $src->total_cost, 0.01, 'المصدر يُخصم بتكلفته فقط');

        $lines = $voucher->journalEntry->lines;
        $this->assertEqualsWithDelta(150.5, (float) $lines->where('accounting_account_id', $this->inventory->id)->sum('debit'), 0.001);
        $this->assertEqualsWithDelta(150.5, (float) $lines->where('accounting_account_id', $this->cash->ledger_account_id)->sum('credit'), 0.001);
    }

    public function test_credit_fee_posts_a_supplier_liability_entry(): void
    {
        $supplier = Supplier::create(['name' => 'مصفاة الذهب']);

        $this->actingAs($this->admin())->post(route('gold-scraps.store'), $this->payload([
            'fee_payment_type' => 'supplier', 'fee_supplier_id' => $supplier->id,
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $scrap = GoldScrap::firstOrFail();
        $entry = AccountingJournalEntry::with('lines')->findOrFail($scrap->fee_journal_entry_id);
        $this->assertSame('posted', $entry->status);
        $this->assertSame('gold_scrap', $entry->source_type);
        $this->assertEqualsWithDelta(150.5, (float) $entry->lines->where('accounting_account_id', $this->inventory->id)->sum('debit'), 0.001);
        $supplierLine = $entry->lines->firstWhere('party_type', 'supplier');
        $this->assertSame($supplier->id, (int) $supplierLine->party_id);
        $this->assertEqualsWithDelta(150.5, (float) $supplierLine->credit, 0.001);
    }

    public function test_fee_requires_a_payment_source_and_an_inventory_account(): void
    {
        $this->actingAs($this->admin())->post(route('gold-scraps.store'), $this->payload([]))->assertSessionHasErrors('fee_payment_type');
        $this->assertSame(0, GoldScrap::count());

        $this->warehouse->update(['inventory_account_id' => null]);
        $this->actingAs($this->admin())->post(route('gold-scraps.store'), $this->payload([
            'fee_payment_type' => 'cash', 'fee_cash_account_id' => $this->cash->id,
        ]))->assertSessionHasErrors('manufacturing_fee');
        $this->assertSame(0, GoldScrap::count(), 'الفشل يلغي العملية كلها');
    }

    public function test_zero_fee_needs_no_posting(): void
    {
        $this->actingAs($this->admin())->post(route('gold-scraps.store'), $this->payload(['manufacturing_fee' => 0]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $scrap = GoldScrap::firstOrFail();
        $this->assertNull($scrap->fee_payment_voucher_id);
        $this->assertNull($scrap->fee_journal_entry_id);
    }
}
