<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Http\Middleware\CheckPagePermission;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\ResolveWorkspace;
use App\Models\Account;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * مسار الإنشاء الفعلي من الشاشة (POST offer-vouchers.store مع مفتاح "ترحيل مباشرة") —
 * لا استدعاء الخدمة مباشرة، عشان يتأكد إن القيد يتولّد فعلاً وقت الحفظ بالحسابين الصح.
 */
class OfferVoucherCreationPostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_supplier_voucher_with_immediate_posting_builds_the_journal_entry(): void
    {
        [$warehouse, $category] = $this->offerDependencies();
        $supplier = Supplier::create(['name' => 'مورد الساعات'])->refresh();

        $response = $this->asAccount()
            ->post(route('offer-vouchers.store'), $this->payload('supplier', $supplier->id, $warehouse->id, $category->id, 1000));

        $voucher = OfferVoucher::latest('id')->firstOrFail();

        $response->assertRedirect(route('offer-vouchers.show', $voucher));
        $response->assertSessionHasNoErrors();
        $this->assertNull(session('error'), 'الترحيل وقت الإنشاء ما يفترض يفشل: '.session('error'));

        $this->assertSame('posted', $voucher->status);
        $this->assertNotNull($voucher->journal_entry_id);

        $entry = $voucher->journalEntry;
        $this->assertSame('posted', $entry->status);
        $this->assertSame('offer_voucher', $entry->source_type);
        $this->assertCount(2, $entry->lines);

        $debit = $entry->lines->firstWhere(fn ($l) => (float) $l->debit > 0);
        $credit = $entry->lines->firstWhere(fn ($l) => (float) $l->credit > 0);

        $this->assertSame($warehouse->offer_holding_account_id, $debit->accounting_account_id);
        $this->assertEqualsWithDelta(1000, (float) $debit->debit, 0.001);

        $this->assertSame($warehouse->offer_liability_supplier_account_id, $credit->accounting_account_id);
        $this->assertNotSame('2201', substr($credit->account->code, 0, 4));
        $this->assertSame('supplier', $credit->party_type);
        $this->assertSame($supplier->id, $credit->party_id);
        $this->assertEqualsWithDelta(1000, (float) $credit->credit, 0.001);
    }

    public function test_creating_a_customer_voucher_with_immediate_posting_builds_the_journal_entry(): void
    {
        [$warehouse, $category] = $this->offerDependencies();
        $customer = Customer::create(['name' => 'احمد محمد عثمان'])->refresh();

        $response = $this->asAccount()
            ->post(route('offer-vouchers.store'), $this->payload('customer', $customer->id, $warehouse->id, $category->id, 1000));

        $voucher = OfferVoucher::latest('id')->firstOrFail();

        $response->assertRedirect(route('offer-vouchers.show', $voucher));
        $this->assertNull(session('error'), 'الترحيل وقت الإنشاء ما يفترض يفشل: '.session('error'));
        $this->assertSame('posted', $voucher->status);

        $entry = $voucher->journalEntry;
        $debit = $entry->lines->firstWhere(fn ($l) => (float) $l->debit > 0);
        $credit = $entry->lines->firstWhere(fn ($l) => (float) $l->credit > 0);

        // سند العميل: نفس حساب الحيازة المدين، والدائن حساب سندات أمانات العملاء
        // بالمستودع — لا حساب العميل الدائن تحت 2203 ولا حساب سندات أمانات الموردين.
        $this->assertSame($warehouse->offer_holding_account_id, $debit->accounting_account_id);
        $this->assertSame($warehouse->offer_liability_customer_account_id, $credit->accounting_account_id);
        $this->assertNotSame($customer->payable_accounting_account_id, $credit->accounting_account_id);
        $this->assertNotSame($warehouse->offer_liability_supplier_account_id, $credit->accounting_account_id);
        $this->assertSame('customer', $credit->party_type);
        $this->assertSame($customer->id, $credit->party_id);
    }

    public function test_creating_without_the_toggle_leaves_the_voucher_as_a_draft_with_no_entry(): void
    {
        [$warehouse, $category] = $this->offerDependencies();
        $supplier = Supplier::create(['name' => 'مورد المجوهرات'])->refresh();

        $payload = $this->payload('supplier', $supplier->id, $warehouse->id, $category->id, 500);
        unset($payload['post_immediately']);

        $response = $this->asAccount()
            ->post(route('offer-vouchers.store'), $payload);

        $voucher = OfferVoucher::latest('id')->firstOrFail();

        $response->assertRedirect(route('offer-vouchers.index'));
        $this->assertSame('draft', $voucher->status);
        $this->assertNull($voucher->journal_entry_id);
    }

    /**
     * الترحيل من صفحة العرض (زر "ترحيل") لازم يعطي نفس نتيجة الترحيل وقت الإنشاء.
     */
    public function test_posting_a_saved_draft_later_lands_on_the_same_consignment_payable_account(): void
    {
        [$warehouse, $category] = $this->offerDependencies();
        $supplier = Supplier::create(['name' => 'مورد لاحق'])->refresh();

        $payload = $this->payload('supplier', $supplier->id, $warehouse->id, $category->id, 750);
        unset($payload['post_immediately']);

        $this->asAccount()->post(route('offer-vouchers.store'), $payload);

        $voucher = OfferVoucher::latest('id')->firstOrFail();
        $response = $this->asAccount()->patch(route('offer-vouchers.post', $voucher));

        $response->assertRedirect(route('offer-vouchers.show', $voucher));
        $voucher->refresh();

        $this->assertSame('posted', $voucher->status);
        $credit = $voucher->journalEntry->lines->firstWhere(fn ($l) => (float) $l->credit > 0);
        $this->assertSame($warehouse->offer_liability_supplier_account_id, $credit->accounting_account_id);
    }

    /**
     * الطلبات المصادَقة تمر بحساب Account مرتبط بمساحة العمل — مو Employee مباشرة.
     */
    /**
     * تُستثنى الميدلوير الثلاث المسمّاة فقط — `withoutMiddleware()` بلا وسائط لزجة لبقية
     * الاختبار وتُسقط SubstituteBindings، فيصل الكنترولر موديل فاضي بدل السند المطلوب.
     */
    private function asAccount(): self
    {
        return $this->withViewErrors([])
            ->withoutMiddleware([EnsureSubscriptionActive::class, CheckPagePermission::class, ResolveWorkspace::class])
            ->actingAs($this->actor());
    }

    private function actor(): Account
    {
        return Account::firstWhere('email', 'offer-creation@example.test') ?? tap(Account::create([
            'name' => 'مسؤول سندات العرض',
            'email' => 'offer-creation@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]), fn ($a) => $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $partyType, int $partyId, int $warehouseId, int $categoryId, float $cost): array
    {
        return [
            'party_type' => $partyType,
            'party_id' => $partyId,
            'voucher_date' => '2026-09-07',
            'post_immediately' => '1',
            'lines' => [
                [
                    'category_id' => $categoryId,
                    'warehouse_id' => $warehouseId,
                    'name' => 'ساعة رجالية',
                    'karat' => '21',
                    'weight_g' => '10',
                    'cost' => (string) $cost,
                    'sell_price' => '1500',
                    'condition' => 'new',
                ],
            ],
        ];
    }

    /**
     * @return array{0: Warehouse, 1: ProductCategory}
     */
    private function offerDependencies(): array
    {
        $this->account('2201', 'الموردون', 'liability', 'credit', true);
        $this->account('2203', 'دائنون', 'liability', 'credit', true);
        $holding = $this->account('12010002', 'سجل الساعات', 'asset', 'debit');
        $customerLiability = $this->account('22080003', 'سندات أمانات عملاء الساعات', 'liability', 'credit');
        $supplierLiability = $this->account('22080004', 'سندات أمانات موردي الساعات', 'liability', 'credit');

        $warehouse = Warehouse::create([
            'name' => 'سجل امانات الساعات',
            'code' => 'C',
            'type' => 'offer',
            'offer_holding_account_id' => $holding->id,
            'offer_liability_customer_account_id' => $customerLiability->id,
            'offer_liability_supplier_account_id' => $supplierLiability->id,
        ]);

        $category = ProductCategory::create(['name' => 'ساعات', 'code_prefix' => 'WCH']);

        return [$warehouse, $category];
    }

    private function account(string $code, string $name, string $type, string $balance, bool $isGroup = false): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $balance,
            'is_group' => $isGroup,
            'is_system' => false,
            'allow_manual_entries' => ! $isGroup,
            'level' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }
}
