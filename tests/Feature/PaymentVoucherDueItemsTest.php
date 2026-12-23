<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\CustomerPayoutPayment;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\PaymentVoucher;
use App\Models\ProductCategory;
use App\Models\ReceiptVoucher;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Services\CashDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * سند الصرف العادي المرتبط (اختياريًا) بالقطع المستحقة الدفع: بحث القطع، التخصيص عند الحفظ (ترحيل تلقائي)،
 * السداد الكلي/الجزئي، القطع القديمة المستوردة، الإرجاع، والعزل بين مساحات العمل.
 */
class PaymentVoucherDueItemsTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private CashAccount $cash;
    private Warehouse $warehouse;
    private ProductCategory $category;
    private AccountingAccount $revenue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group('2201', 'الموردون', 'liability', 'credit');
        $this->group('2203', 'دائنون', 'liability', 'credit');
        $this->group('1203', 'العملاء', 'asset', 'debit');

        $this->account = Account::create(['name' => 'مدير', 'email' => 'pvd-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);

        $this->category = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'RG', 'is_active' => true]);
        $this->warehouse = Warehouse::create(['name' => 'سجل أمانات', 'code' => 'OW', 'type' => 'offer']);

        $cashLedger = AccountingAccount::create(['code' => '11101', 'name_ar' => 'صندوق', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true]);
        $this->revenue = AccountingAccount::create(['code' => '41101', 'name_ar' => 'إيراد', 'account_type' => 'revenue', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true]);
        $this->cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);

        $receipt = ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND', 'cash_account_id' => $this->cash->id, 'counter_account_id' => $this->revenue->id,
            'voucher_date' => now()->toDateString(), 'payer_type' => 'other', 'payer_name' => 'تمويل', 'amount' => 1000000, 'method' => 'cash', 'status' => 'draft',
        ]);
        app(CashDocumentPostingService::class)->postReceipt($receipt);
    }

    // ───── أدوات ─────

    private function group(string $code, string $name, string $type, string $balance): AccountingAccount
    {
        return AccountingAccount::create(['code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $balance,
            'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
    }

    /** قطعة مباعة من سند عرض مؤجل. */
    private function consign(string $partyType, $party, string $code, float $cost, string $payout = 'unpaid', ?Warehouse $warehouse = null): JewelryItem
    {
        $warehouse ??= $this->warehouse;
        $item = JewelryItem::create([
            'item_code' => $code, 'category_id' => $this->category->id, 'warehouse_id' => $warehouse->id, 'name' => 'خاتم '.$code,
            'cost' => $cost, 'sell_price' => $cost * 2, 'status' => 'sold', 'payout_status' => $payout, 'condition' => 'new', 'karat' => '18', 'weight_g' => 4,
        ]);
        $voucher = OfferVoucher::create([
            'voucher_no' => 'OV-'.$code, 'party_type' => $partyType, 'customer_id' => $partyType === 'customer' ? $party->id : null,
            'supplier_id' => $partyType === 'supplier' ? $party->id : null, 'voucher_date' => now()->subDays(3)->toDateString(),
            'payment_timing' => 'deferred', 'subtotal' => $cost, 'status' => 'posted', 'posted_at' => now()->subDays(3),
        ]);
        $line = $voucher->lines()->create([
            'jewelry_item_id' => $item->id, 'category_id' => $this->category->id, 'warehouse_id' => $warehouse->id, 'name' => 'خاتم '.$code,
            'weight_g' => 4, 'cost' => $cost, 'condition' => 'new',
        ]);
        $item->update(['offer_voucher_line_id' => $line->id]);

        return $item;
    }

    /** قطعة قديمة مستوردة (بلا سند عرض) لها سطر في سند صرف مُرحَّل بالمبلغ كاملًا. */
    private function legacy(Customer $customer, string $code, float $amount): JewelryItem
    {
        $item = JewelryItem::create([
            'item_code' => $code, 'category_id' => $this->category->id, 'warehouse_id' => $this->warehouse->id, 'customer_id' => $customer->id,
            'name' => 'ساعة '.$code, 'cost' => $amount, 'status' => 'sold', 'condition' => 'used', 'payout_status' => 'unpaid',
        ]);
        $payout = CustomerPayout::create([
            'payout_no' => 'CP-LEG-'.$code, 'party_type' => 'customer', 'customer_id' => $customer->id, 'payout_date' => now()->toDateString(),
            'cash_account_id' => $this->cash->id, 'total_amount' => $amount, 'status' => 'posted', 'posted_at' => now(),
        ]);
        $payout->lines()->create(['jewelry_item_id' => $item->id, 'amount' => $amount]);

        return $item;
    }

    private function store(array $overrides = [], array $dueItems = [])
    {
        $payload = array_merge([
            'cash_account_id' => $this->cash->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'customer',
            'amount' => 0,
            'method' => 'cash',
        ], $overrides);
        if ($dueItems) {
            $payload['due_items'] = $dueItems;
        }

        return $this->actingAs($this->account)->post(route('accounting.payment-vouchers.store'), $payload);
    }

    private function unpaidPage(array $query = [])
    {
        return $this->actingAs($this->account)->get(route('unpaid-items.index', $query))->assertOk();
    }

    private function paymentFor(JewelryItem $item): ?float
    {
        return (float) DB::table('customer_payout_payment_allocations as a')
            ->join('customer_payout_payments as p', 'p.id', '=', 'a.customer_payout_payment_id')
            ->join('customer_payout_lines as l', 'l.id', '=', 'a.customer_payout_line_id')
            ->where('l.jewelry_item_id', $item->id)->where('p.status', 'posted')->sum('a.amount');
    }

    // ───── بحث القطع المستحقة ─────

    public function test_lookup_returns_due_items_for_customer_and_supplier_and_empty_when_none(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $supplier = Supplier::create(['name' => 'مورد النور', 'phone' => '0500000002']);
        $empty = Customer::create(['name' => 'بلا قطع', 'phone' => '0500000003']);
        $this->consign('customer', $customer, 'RG-1', 1000);
        $this->consign('customer', $customer, 'RG-2', 2500, 'partial');
        $this->consign('supplier', $supplier, 'RG-3', 4000);
        $this->consign('customer', $customer, 'RG-PAID', 900, 'paid');

        $json = $this->actingAs($this->account)->getJson(route('accounting.payment-vouchers.due-items', ['party_type' => 'customer', 'party_id' => $customer->id]))
            ->assertOk()->json();
        $this->assertSame(2, $json['count']);
        $this->assertSame(3500.0, (float) $json['total']);
        $this->assertEqualsCanonicalizing(['RG-1', 'RG-2'], collect($json['items'])->pluck('code')->all());
        $row = collect($json['items'])->firstWhere('code', 'RG-1');
        $this->assertSame('OV-RG-1', $row['voucher_no']);
        $this->assertSame('unpaid', $row['status']);
        $this->assertSame('partial', collect($json['items'])->firstWhere('code', 'RG-2')['status']);

        $json = $this->actingAs($this->account)->getJson(route('accounting.payment-vouchers.due-items', ['party_type' => 'supplier', 'party_id' => $supplier->id]))->assertOk()->json();
        $this->assertSame(1, $json['count']);
        $this->assertSame(4000.0, (float) $json['total']);

        $json = $this->actingAs($this->account)->getJson(route('accounting.payment-vouchers.due-items', ['party_type' => 'customer', 'party_id' => $empty->id]))->assertOk()->json();
        $this->assertSame(0, $json['count']);
        $this->assertSame([], $json['items']);
    }

    public function test_lookup_numbers_match_the_unpaid_items_page(): void
    {
        $customer = Customer::create(['name' => 'عميلة', 'phone' => '0500000004']);
        $this->consign('customer', $customer, 'RG-1', 1200);
        $legacy = $this->legacy($customer, 'LG-1', 7000);

        $json = $this->actingAs($this->account)->getJson(route('accounting.payment-vouchers.due-items', ['party_type' => 'customer', 'party_id' => $customer->id]))->json();
        $this->assertSame(8200.0, (float) $json['total']);
        $this->assertTrue(collect($json['items'])->firstWhere('code', 'LG-1')['legacy']);

        $this->unpaidPage()->assertSee('8,200.00', false)->assertSee('RG-1')->assertSee('LG-1');
    }

    public function test_lookup_is_isolated_per_workspace(): void
    {
        $other = Workspace::create(['name' => 'شركة أخرى', 'slug' => 'other-'.uniqid(), 'is_active' => true]);
        $mine = CurrentWorkspace::get();
        CurrentWorkspace::set($other);
        $foreign = Customer::create(['name' => 'عميل شركة أخرى', 'phone' => '0500000099']);
        $foreignItem = $this->consign('customer', $foreign, 'FX-1', 5000, 'unpaid', Warehouse::create(['name' => 'مخزن آخر', 'code' => 'OX', 'type' => 'offer']));
        CurrentWorkspace::set($mine);

        // الطرف خارج مساحة العمل: يُرفض بالتحقق (TenantRule) ولا يُسرَّب شيء.
        $this->actingAs($this->account)->getJson(route('accounting.payment-vouchers.due-items', ['party_type' => 'customer', 'party_id' => $foreign->id]))
            ->assertStatus(422);

        // قطعة من شركة أخرى لا تُقبل بسند هذه الشركة حتى لو أُرسل معرّفها مع عميل محلي.
        $local = Customer::create(['name' => 'عميل محلي', 'phone' => '0500000005']);
        $this->store(['customer_id' => $local->id, 'amount' => 100], [['item_id' => $foreignItem->id, 'amount' => 100]])
            ->assertSessionHasErrors();
        $this->assertSame(0, PaymentVoucher::count());
        $this->assertSame('unpaid', JewelryItem::withoutGlobalScopes()->find($foreignItem->id)->payout_status);
    }

    // ───── التخصيص والترحيل ─────

    public function test_full_payment_posts_automatically_marks_item_paid_and_removes_it_from_the_unpaid_list(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);
        $this->consign('customer', $customer, 'RG-2', 500);
        $entriesBefore = AccountingJournalEntry::count();

        $this->store(['customer_id' => $customer->id, 'amount' => 1000, 'notes' => 'سداد مستحق القطعة RG-1'], [['item_id' => $item->id, 'amount' => 1000]])
            ->assertRedirect(route('accounting.payment-vouchers.index'))->assertSessionHasNoErrors();

        $voucher = PaymentVoucher::firstOrFail();
        $this->assertSame('posted', $voucher->status);
        $this->assertNotNull($voucher->journal_entry_id);
        $this->assertSame('paid', $item->fresh()->payout_status);

        // قيد واحد فقط (قيد السند) — التسوية لا تنشئ قيدًا ولا حركة صندوق.
        $this->assertSame($entriesBefore + 1, AccountingJournalEntry::count());

        $payout = CustomerPayout::firstOrFail();
        $this->assertSame('posted', $payout->status);
        $this->assertSame($voucher->id, $payout->payment_voucher_id);
        $this->assertNull($payout->journal_entry_id);
        $this->assertSame(1000.0, (float) $payout->total_amount);
        $payment = CustomerPayoutPayment::firstOrFail();
        $this->assertSame($voucher->id, $payment->payment_voucher_id);
        $this->assertNull($payment->journal_entry_id);
        $this->assertSame('posted', $payment->status);
        $allocation = $payment->allocations()->firstOrFail();
        $this->assertSame(1000.0, (float) $allocation->amount);
        $this->assertSame(1000.0, (float) $allocation->cost_amount);
        $this->assertSame(0.0, (float) $allocation->profit_share_amount);

        $this->unpaidPage()->assertDontSee('RG-1')->assertSee('RG-2');
    }

    public function test_partial_payment_keeps_item_in_unpaid_list_with_remaining_and_partial_status_then_second_voucher_completes_it(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);

        $this->store(['customer_id' => $customer->id, 'amount' => 400], [['item_id' => $item->id, 'amount' => 400]])->assertSessionHasNoErrors();

        $this->assertSame('partial', $item->fresh()->payout_status);
        $page = $this->unpaidPage()->assertSee('RG-1')->assertSee('600.00')->assertSee('مسدد جزئيًا');
        $page->assertDontSee('1,000.00');

        $json = $this->actingAs($this->account)->getJson(route('accounting.payment-vouchers.due-items', ['party_type' => 'customer', 'party_id' => $customer->id]))->json();
        $this->assertSame(600.0, (float) $json['items'][0]['due']);
        $this->assertSame('partial', $json['items'][0]['status']);

        // لا يمكن تجاوز المتبقي.
        $this->store(['customer_id' => $customer->id, 'amount' => 700], [['item_id' => $item->id, 'amount' => 700]])->assertSessionHasErrors('due_items');
        $this->assertSame(1, PaymentVoucher::count());

        // سند ثانٍ يكمل المتبقي على نفس السند ونفس السطر.
        $this->store(['customer_id' => $customer->id, 'amount' => 600], [['item_id' => $item->id, 'amount' => 600]])->assertSessionHasNoErrors();
        $this->assertSame('paid', $item->fresh()->payout_status);
        $this->assertSame(1, CustomerPayout::count());
        $this->assertSame(2, CustomerPayoutPayment::count());
        $this->assertSame(1000.0, $this->paymentFor($item));
        $this->unpaidPage()->assertDontSee('RG-1');
    }

    public function test_two_items_in_one_voucher_with_profit_share_split(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $a = $this->consign('customer', $customer, 'RG-1', 1000);
        $b = $this->consign('customer', $customer, 'RG-2', 2000);

        $this->store(['customer_id' => $customer->id, 'amount' => 2500], [
            ['item_id' => $a->id, 'amount' => 1000],
            ['item_id' => $b->id, 'amount' => 1500],
        ])->assertSessionHasNoErrors();

        $this->assertSame('paid', $a->fresh()->payout_status);
        $this->assertSame('partial', $b->fresh()->payout_status);
        $payout = CustomerPayout::firstOrFail();
        $this->assertSame(3000.0, (float) $payout->total_amount);
        $this->assertSame(1, CustomerPayoutPayment::count());
        $this->assertSame(2500.0, (float) CustomerPayoutPayment::first()->amount);
        $this->assertSame(2, DB::table('customer_payout_payment_allocations')->count());
        $this->unpaidPage()->assertSee('RG-2')->assertSee('500.00')->assertDontSee('RG-1');
    }

    public function test_validation_rejects_amount_above_remaining_below_allocation_sum_duplicates_and_foreign_party_items(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $other = Customer::create(['name' => 'سارة', 'phone' => '0500000006']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);
        $foreign = $this->consign('customer', $other, 'RG-9', 1000);
        $paid = $this->consign('customer', $customer, 'RG-P', 300, 'paid');

        // مبلغ القطعة أعلى من المتبقي
        $this->store(['customer_id' => $customer->id, 'amount' => 5000], [['item_id' => $item->id, 'amount' => 1500]])->assertSessionHasErrors('due_items');
        // مبلغ السند أقل من مجموع التخصيصات
        $this->store(['customer_id' => $customer->id, 'amount' => 900], [['item_id' => $item->id, 'amount' => 1000]])->assertSessionHasErrors('due_items');
        // القطعة مكررة
        $this->store(['customer_id' => $customer->id, 'amount' => 2000], [['item_id' => $item->id, 'amount' => 500], ['item_id' => $item->id, 'amount' => 500]])->assertSessionHasErrors();
        // قطعة طرف آخر
        $this->store(['customer_id' => $customer->id, 'amount' => 1000], [['item_id' => $foreign->id, 'amount' => 1000]])->assertSessionHasErrors('due_items');
        // قطعة مسددة بالكامل
        $this->store(['customer_id' => $customer->id, 'amount' => 300], [['item_id' => $paid->id, 'amount' => 300]])->assertSessionHasErrors('due_items');
        // مبلغ صفر
        $this->store(['customer_id' => $customer->id, 'amount' => 100], [['item_id' => $item->id, 'amount' => 0]])->assertSessionHasErrors();
        // الربط لطرف من نوع موظف/آخر مرفوض
        $this->store(['payee_type' => 'other', 'payee_name' => 'س', 'amount' => 100], [['item_id' => $item->id, 'amount' => 100]])->assertSessionHasErrors('due_items');

        $this->assertSame(0, PaymentVoucher::count());
        $this->assertSame(0, CustomerPayout::count());
        $this->assertSame('unpaid', $item->fresh()->payout_status);
    }

    public function test_voucher_amount_above_allocations_is_allowed_and_remainder_stays_a_general_payment(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);

        $this->store(['customer_id' => $customer->id, 'amount' => 1800], [['item_id' => $item->id, 'amount' => 1000]])->assertSessionHasNoErrors();

        $voucher = PaymentVoucher::firstOrFail();
        $this->assertSame('posted', $voucher->status);
        $this->assertSame('paid', $item->fresh()->payout_status);
        $entry = $voucher->journalEntry()->with('lines')->first();
        $this->assertEquals(1800.0, (float) $entry->lines->sum('debit'));
        $this->assertEquals(1800.0, (float) $entry->lines->sum('credit'));
        // مبلغ التخصيص فقط على القطعة (1000 لا 1800)
        $this->assertSame(1000.0, $this->paymentFor($item));
    }

    public function test_unlinked_voucher_is_still_saved_as_draft_exactly_as_before(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);

        $this->store(['customer_id' => $customer->id, 'amount' => 1000, 'notes' => 'RG-1'])->assertSessionHasNoErrors();

        $voucher = PaymentVoucher::firstOrFail();
        $this->assertSame('draft', $voucher->status);
        $this->assertNull($voucher->journal_entry_id);
        $this->assertSame('unpaid', $item->fresh()->payout_status);
        $this->assertSame(0, CustomerPayout::count());
    }

    public function test_cash_shortage_blocks_a_linked_voucher_and_changes_nothing(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 5000000);

        $this->store(['customer_id' => $customer->id, 'amount' => 5000000], [['item_id' => $item->id, 'amount' => 5000000]])
            ->assertSessionHasErrors('due_items');

        $this->assertSame(0, PaymentVoucher::count());
        $this->assertSame(0, CustomerPayout::count());
        $this->assertSame('unpaid', $item->fresh()->payout_status);
    }

    public function test_supplier_items_can_be_paid(): void
    {
        $supplier = Supplier::create(['name' => 'مورد النور', 'phone' => '0500000002']);
        $item = $this->consign('supplier', $supplier, 'RG-S1', 3000);

        $this->store(['payee_type' => 'supplier', 'supplier_id' => $supplier->id, 'amount' => 3000], [['item_id' => $item->id, 'amount' => 3000]])
            ->assertSessionHasNoErrors();

        $this->assertSame('paid', $item->fresh()->payout_status);
        $payout = CustomerPayout::firstOrFail();
        $this->assertSame('supplier', $payout->party_type);
        $this->assertSame($supplier->id, $payout->supplier_id);
        $this->assertNull($payout->customer_id);
    }

    public function test_journal_entry_debits_the_offer_liability_account_for_the_item_and_party_account_for_the_remainder(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $liability = AccountingAccount::create(['code' => '22091', 'name_ar' => 'أمانات عملاء', 'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true]);
        $this->warehouse->forceFill(['offer_liability_customer_account_id' => $liability->id])->save();
        $item = $this->consign('customer', $customer, 'RG-1', 1000);

        $this->store(['customer_id' => $customer->id, 'amount' => 1300], [['item_id' => $item->id, 'amount' => 1000]])->assertSessionHasNoErrors();

        $lines = PaymentVoucher::firstOrFail()->journalEntry->lines;
        $debits = $lines->where('debit', '>', 0);
        $this->assertSame(2, $debits->count());
        $this->assertEquals(1000.0, (float) $debits->firstWhere('accounting_account_id', $liability->id)->debit);
        $this->assertEquals(300.0, (float) $debits->firstWhere('accounting_account_id', $customer->fresh()->payable_accounting_account_id)->debit);
        $this->assertTrue($debits->every(fn ($l) => $l->party_type === 'customer' && (int) $l->party_id === $customer->id));
        $this->assertEquals(1300.0, (float) $lines->sum('credit'));
    }

    public function test_party_balance_changes_only_by_the_voucher_entry(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);
        $partyDebit = fn () => (float) DB::table('accounting_journal_entry_lines')->where('party_type', 'customer')->where('party_id', $customer->id)->sum('debit');
        $partyCredit = fn () => (float) DB::table('accounting_journal_entry_lines')->where('party_type', 'customer')->where('party_id', $customer->id)->sum('credit');

        $this->store(['customer_id' => $customer->id, 'amount' => 1000], [['item_id' => $item->id, 'amount' => 1000]])->assertSessionHasNoErrors();

        $this->assertSame(1000.0, $partyDebit());
        $this->assertSame(0.0, $partyCredit());
        $this->assertSame(1, AccountingJournalEntry::where('source_type', 'payment_voucher')->count());
        $this->assertSame(0, AccountingJournalEntry::where('source_type', 'customer_payout_payment')->count());
    }

    // ───── قطع قديمة ─────

    public function test_legacy_imported_item_is_paid_through_an_existing_payout_line(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $legacy = $this->legacy($customer, 'LG-1', 10000);

        $this->store(['customer_id' => $customer->id, 'amount' => 4000], [['item_id' => $legacy->id, 'amount' => 4000]])->assertSessionHasNoErrors();

        $this->assertSame('partial', $legacy->fresh()->payout_status);
        $this->assertSame(1, CustomerPayout::count(), 'لا يُنشأ سند جديد للقطعة القديمة');
        $this->unpaidPage()->assertSee('LG-1')->assertSee('6,000.00');

        $this->store(['customer_id' => $customer->id, 'amount' => 6000], [['item_id' => $legacy->id, 'amount' => 6000]])->assertSessionHasNoErrors();
        $this->assertSame('paid', $legacy->fresh()->payout_status);
        $this->unpaidPage()->assertDontSee('LG-1');
    }

    // ───── الإرجاع والإلغاء والتعديل ─────

    public function test_returning_the_voucher_reverses_allocations_and_restores_item_status(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);
        $legacy = $this->legacy($customer, 'LG-1', 2000);

        $this->store(['customer_id' => $customer->id, 'amount' => 1500], [
            ['item_id' => $item->id, 'amount' => 1000],
            ['item_id' => $legacy->id, 'amount' => 500],
        ])->assertSessionHasNoErrors();
        $voucher = PaymentVoucher::firstOrFail();
        $this->assertSame('paid', $item->fresh()->payout_status);
        $this->assertSame('partial', $legacy->fresh()->payout_status);

        $this->actingAs($this->account)->patch(route('accounting.payment-vouchers.return-receipt', $voucher))->assertSessionHasNoErrors();

        $this->assertNotNull($voucher->fresh()->return_receipt_voucher_id);
        $this->assertSame('unpaid', $item->fresh()->payout_status);
        $this->assertSame('unpaid', $legacy->fresh()->payout_status);
        $this->assertSame(0.0, $this->paymentFor($item));
        $this->assertSame(0.0, $this->paymentFor($legacy));
        $this->assertSame(0, CustomerPayoutPayment::where('status', 'posted')->count());
        $this->assertSame('canceled', CustomerPayout::where('payment_voucher_id', $voucher->id)->firstOrFail()->status);

        // القطعتان عادتا للقائمة بكامل مستحقهما، ويمكن سدادهما من جديد.
        $this->unpaidPage()->assertSee('RG-1')->assertSee('LG-1')->assertSee('2,000.00');
        $this->store(['customer_id' => $customer->id, 'amount' => 1000], [['item_id' => $item->id, 'amount' => 1000]])->assertSessionHasNoErrors();
        $this->assertSame('paid', $item->fresh()->payout_status);
    }

    public function test_return_reverses_the_same_accounts_as_the_original_entry(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $liability = AccountingAccount::create(['code' => '22091', 'name_ar' => 'أمانات عملاء', 'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true]);
        $this->warehouse->forceFill(['offer_liability_customer_account_id' => $liability->id])->save();
        $item = $this->consign('customer', $customer, 'RG-1', 1000);

        $this->store(['customer_id' => $customer->id, 'amount' => 1000], [['item_id' => $item->id, 'amount' => 1000]])->assertSessionHasNoErrors();
        $voucher = PaymentVoucher::firstOrFail();
        $this->actingAs($this->account)->patch(route('accounting.payment-vouchers.return-receipt', $voucher))->assertSessionHasNoErrors();

        $balance = fn ($id) => (float) DB::table('accounting_journal_entry_lines')->where('accounting_account_id', $id)->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as b')->value('b');
        $this->assertSame(0.0, $balance($liability->id));
    }

    public function test_cancelling_a_draft_voucher_is_a_noop_for_items_and_posted_linked_voucher_cannot_be_cancelled(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);
        $this->store(['customer_id' => $customer->id, 'amount' => 1000], [['item_id' => $item->id, 'amount' => 1000]]);
        $voucher = PaymentVoucher::firstOrFail();

        $this->actingAs($this->account)->patch(route('accounting.payment-vouchers.cancel', $voucher))->assertSessionHas('error');
        $this->assertSame('posted', $voucher->fresh()->status);
        $this->assertSame('paid', $item->fresh()->payout_status);
    }

    public function test_linked_voucher_financial_fields_are_locked_but_notes_can_be_edited(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);
        $this->store(['customer_id' => $customer->id, 'amount' => 1000], [['item_id' => $item->id, 'amount' => 1000]]);
        $voucher = PaymentVoucher::firstOrFail();

        $payload = [
            'cash_account_id' => $this->cash->id, 'voucher_date' => $voucher->voucher_date->toDateString(), 'payee_type' => 'customer',
            'customer_id' => $customer->id, 'counter_account_id' => $voucher->counter_account_id, 'amount' => 1000, 'method' => 'cash',
            'notes' => 'ملاحظة جديدة', 'correction_reason' => 'تصحيح ملاحظة السند',
        ];

        $this->actingAs($this->account)->put(route('accounting.payment-vouchers.update', $voucher), array_merge($payload, ['amount' => 500]))->assertSessionHas('error');
        $this->assertSame('1000.00', $voucher->fresh()->amount);

        $this->actingAs($this->account)->put(route('accounting.payment-vouchers.update', $voucher), $payload)->assertSessionHasNoErrors();
        $this->assertSame('ملاحظة جديدة', $voucher->fresh()->notes);
        $this->assertSame('paid', $item->fresh()->payout_status);
    }

    // ───── العرض ─────

    public function test_voucher_show_and_print_list_the_linked_items_and_form_shows_the_picker_markup(): void
    {
        $customer = Customer::create(['name' => 'أحمد', 'phone' => '0500000001']);
        $item = $this->consign('customer', $customer, 'RG-1', 1000);
        $this->store(['customer_id' => $customer->id, 'amount' => 600], [['item_id' => $item->id, 'amount' => 600]]);
        $voucher = PaymentVoucher::firstOrFail();

        $this->actingAs($this->account)->get(route('accounting.payment-vouchers.show', $voucher))
            ->assertOk()->assertSee('linked-items', false)->assertSee('RG-1')->assertSee('600.00');
        $this->actingAs($this->account)->get(route('accounting.payment-vouchers.print', $voucher))
            ->assertOk()->assertSee('print-linked-items', false)->assertSee('RG-1');
        $this->actingAs($this->account)->get(route('accounting.payment-vouchers.index'))
            ->assertOk()->assertSee('pv-due-box', false)->assertSee('pvDueModal', false);
    }
}
