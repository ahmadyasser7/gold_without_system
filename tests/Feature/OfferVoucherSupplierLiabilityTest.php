<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\OfferReturn;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\AccountingPostingService;
use App\Services\FinancialReportService;
use App\Services\PartyLedgerService;
use App\Services\PurchaseDocumentPostingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * التزام أمانات سندات العرض يتبع بُعدين معًا: نوع السند (مجوهرات/ساعات) من مستودع السند،
 * تمامًا كما يتبعه الطرف المدين (حساب الحيازة)، ونوع الطرف المصدر (عميل/مورد) من حقلي
 * الالتزام على المستودع. فسند «سجل أمانات المجوهرات» يُنتج مدين 12010001 بالحالتين،
 * ودائن 22080001 لسند العميل و22080002 لسند المورد.
 */
class OfferVoucherSupplierLiabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_offer_voucher_credits_the_warehouse_consignment_payable_account(): void
    {
        [$jewelryWarehouse, , $category] = $this->offerDependencies();

        $supplier = Supplier::create(['name' => 'مورد المجوهرات'])->refresh();
        $voucher = $this->voucher($supplier, [[$jewelryWarehouse, 1000.0]]);

        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher);

        $entry = $voucher->refresh()->journalEntry;
        $this->assertSame('posted', $voucher->status);

        $credit = $entry->lines->firstWhere(fn ($line) => (float) $line->credit > 0);
        $this->assertNotNull($credit);
        $this->assertSame($jewelryWarehouse->offer_liability_supplier_account_id, $credit->accounting_account_id);
        $this->assertEqualsWithDelta(1000, (float) $credit->credit, 0.001);

        // الوسم بالطرف هو ما يبني كشف حساب المورد (PartyLedgerService)، فمشاركة الحساب
        // بين موردي نفس النوع لا تُفقد أي تفصيل.
        $this->assertSame('supplier', $credit->party_type);
        $this->assertSame($supplier->id, $credit->party_id);

        $debit = $entry->lines->firstWhere(fn ($line) => (float) $line->debit > 0);
        $this->assertSame($jewelryWarehouse->offer_holding_account_id, $debit->accounting_account_id);

        $this->assertFalse(
            $entry->lines->contains(fn ($line) => str_starts_with($line->account->code, '2201')),
            'التزام الأمانة لا يختلط بذمم فواتير الشراء العادية للمورد تحت 2201.',
        );
    }

    public function test_a_voucher_mixing_jewelry_and_watch_lines_splits_the_liability_by_type(): void
    {
        [$jewelryWarehouse, $watchWarehouse, $category] = $this->offerDependencies();

        $supplier = Supplier::create(['name' => 'مورد مشترك'])->refresh();
        $voucher = $this->voucher($supplier, [[$jewelryWarehouse, 1000.0], [$watchWarehouse, 2000.0]]);

        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher);

        $lines = $voucher->refresh()->journalEntry->lines;
        $creditFor = fn (int $accountId) => (float) $lines->firstWhere('accounting_account_id', $accountId)?->credit;
        $debitFor = fn (int $accountId) => (float) $lines->firstWhere('accounting_account_id', $accountId)?->debit;

        $this->assertEqualsWithDelta(1000, $creditFor($jewelryWarehouse->offer_liability_supplier_account_id), 0.001);
        $this->assertEqualsWithDelta(2000, $creditFor($watchWarehouse->offer_liability_supplier_account_id), 0.001);
        $this->assertEqualsWithDelta(1000, $debitFor($jewelryWarehouse->offer_holding_account_id), 0.001);
        $this->assertEqualsWithDelta(2000, $debitFor($watchWarehouse->offer_holding_account_id), 0.001);
    }

    /**
     * مستودع القطعة قابل للتعديل من صفحة القطع بلا أي قيد ينقل الرصيد، فالعكس لازم
     * يتبع مستودع سطر السند الأصلي وإلا بقي رصيد معلّق بحساب ووهمي بآخر.
     */
    public function test_offer_return_reverses_on_the_voucher_warehouse_even_after_the_item_moved(): void
    {
        [$jewelryWarehouse, $watchWarehouse, $category] = $this->offerDependencies();

        $supplier = Supplier::create(['name' => 'مورد مرتجع'])->refresh();
        $voucher = $this->voucher($supplier, [[$jewelryWarehouse, 750.0]]);

        $service = app(PurchaseDocumentPostingService::class);
        $service->postOfferVoucher($voucher);
        $voucher->refresh()->load('lines.jewelryItem');

        $line = $voucher->lines->first();
        $line->jewelryItem->update(['warehouse_id' => $watchWarehouse->id]);

        $return = OfferReturn::create([
            'return_no' => 'OR-2026-000001',
            'offer_voucher_id' => $voucher->id,
            'return_date' => '2026-09-07',
            'status' => 'draft',
        ]);
        $return->lines()->create([
            'offer_voucher_line_id' => $line->id,
            'jewelry_item_id' => $line->jewelry_item_id,
        ]);

        $service->postOfferReturn($return);

        $lines = $return->refresh()->journalEntry->lines;

        $debit = $lines->firstWhere(fn ($l) => (float) $l->debit > 0);
        $this->assertSame($jewelryWarehouse->offer_liability_supplier_account_id, $debit->accounting_account_id);
        $this->assertEqualsWithDelta(750, (float) $debit->debit, 0.001);

        $credit = $lines->firstWhere(fn ($l) => (float) $l->credit > 0);
        $this->assertSame($jewelryWarehouse->offer_holding_account_id, $credit->accounting_account_id);

        $this->assertFalse(
            $lines->contains('accounting_account_id', $watchWarehouse->offer_liability_supplier_account_id),
            'مرتجع سند مجوهرات لا يمس حساب موردي أمانات الساعات.',
        );
    }

    public function test_archived_supplier_still_posts_to_the_warehouse_account(): void
    {
        [$jewelryWarehouse] = $this->offerDependencies();

        $supplier = Supplier::create(['name' => 'مورد مؤرشف'])->refresh();
        $voucher = $this->voucher($supplier, [[$jewelryWarehouse, 320.0]]);
        $supplier->delete();

        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher);

        $credit = $voucher->refresh()->journalEntry->lines->firstWhere(fn ($line) => (float) $line->credit > 0);
        $this->assertSame($jewelryWarehouse->offer_liability_supplier_account_id, $credit->accounting_account_id);
        $this->assertSame($supplier->id, $credit->party_id);
    }

    /**
     * سند عرض العميل: المدين يتبع نوع السند (12010001) مثل سند المورد بالضبط، والدائن
     * حساب سندات أمانات العملاء بالمستودع (22080001) — لا حساب العميل الدائن تحت 2203
     * ولا حساب سندات أمانات الموردين (22080002) المخصّص لسندات المورد.
     */
    public function test_customer_offer_voucher_credits_the_warehouse_customer_consignment_account(): void
    {
        [$jewelryWarehouse] = $this->offerDependencies();

        $customer = Customer::create(['name' => 'عميل أمانة'])->refresh();
        $voucher = $this->voucher($customer, [[$jewelryWarehouse, 400.0]]);

        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher);

        $entry = $voucher->refresh()->journalEntry;

        $debit = $entry->lines->firstWhere(fn ($line) => (float) $line->debit > 0);
        $this->assertSame('12010001', $debit->account->code);
        $this->assertEqualsWithDelta(400, (float) $debit->debit, 0.001);

        $credit = $entry->lines->firstWhere(fn ($line) => (float) $line->credit > 0);
        $this->assertSame('22080001', $credit->account->code);
        $this->assertSame($jewelryWarehouse->offer_liability_customer_account_id, $credit->accounting_account_id);
        $this->assertEqualsWithDelta(400, (float) $credit->credit, 0.001);

        $this->assertSame('customer', $credit->party_type);
        $this->assertSame($customer->id, $credit->party_id);

        $this->assertFalse(
            $entry->lines->contains('accounting_account_id', $jewelryWarehouse->offer_liability_supplier_account_id),
            'حساب سندات أمانات الموردين لا يُستخدم لسندات العملاء.',
        );
        $this->assertFalse(
            $entry->lines->contains(fn ($line) => str_starts_with($line->account->code, '2203')),
            'التزام الأمانة لا يختلط بذمم العميل الدائنة العادية تحت 2203.',
        );
    }

    /**
     * نفس المستودع ونفس النوع، والفرق الوحيد مصدر القطعة: العميل على 22080001 والمورد
     * على 22080002، فلا يختلط رصيد المصدرين بحساب واحد.
     */
    public function test_the_same_warehouse_splits_the_liability_by_source_party_type(): void
    {
        [$jewelryWarehouse] = $this->offerDependencies();

        $customer = Customer::create(['name' => 'عميل نفس السجل'])->refresh();
        $supplier = Supplier::create(['name' => 'مورد نفس السجل'])->refresh();

        $service = app(PurchaseDocumentPostingService::class);
        $customerVoucher = $this->voucher($customer, [[$jewelryWarehouse, 500.0]]);
        $service->postOfferVoucher($customerVoucher);
        $supplierVoucher = $this->voucher($supplier, [[$jewelryWarehouse, 700.0]]);
        $service->postOfferVoucher($supplierVoucher);

        $creditOf = fn (OfferVoucher $v) => $v->refresh()->journalEntry->lines
            ->firstWhere(fn ($line) => (float) $line->credit > 0);

        $this->assertSame('22080001', $creditOf($customerVoucher)->account->code);
        $this->assertSame('22080002', $creditOf($supplierVoucher)->account->code);

        // الطرف المدين واحد للحالتين: القطعة دخلت نفس سجل الحيازة.
        $debitOf = fn (OfferVoucher $v) => $v->refresh()->journalEntry->lines
            ->firstWhere(fn ($line) => (float) $line->debit > 0);
        $this->assertSame('12010001', $debitOf($customerVoucher)->account->code);
        $this->assertSame('12010001', $debitOf($supplierVoucher)->account->code);
    }

    /**
     * سجل الساعات يطبّق نفس القاعدة بحسابيه الخاصين، فالتفريع على المصدر ليس خاصًا
     * بسجل المجوهرات: مدين `12010002` بالحالتين، ودائن `22080003` للعميل و`22080004`
     * للمورد.
     */
    public function test_the_watch_register_applies_the_same_split_with_its_own_accounts(): void
    {
        [, $watchWarehouse] = $this->offerDependencies();

        $customer = Customer::create(['name' => 'عميل ساعات'])->refresh();
        $supplier = Supplier::create(['name' => 'مورد ساعات'])->refresh();

        $service = app(PurchaseDocumentPostingService::class);
        $customerVoucher = $this->voucher($customer, [[$watchWarehouse, 300.0]]);
        $service->postOfferVoucher($customerVoucher);
        $supplierVoucher = $this->voucher($supplier, [[$watchWarehouse, 900.0]]);
        $service->postOfferVoucher($supplierVoucher);

        $creditOf = fn (OfferVoucher $v) => $v->refresh()->journalEntry->lines
            ->firstWhere(fn ($line) => (float) $line->credit > 0);
        $debitOf = fn (OfferVoucher $v) => $v->refresh()->journalEntry->lines
            ->firstWhere(fn ($line) => (float) $line->debit > 0);

        $this->assertSame('22080003', $creditOf($customerVoucher)->account->code);
        $this->assertSame('22080004', $creditOf($supplierVoucher)->account->code);
        $this->assertSame('12010002', $debitOf($customerVoucher)->account->code);
        $this->assertSame('12010002', $debitOf($supplierVoucher)->account->code);

        // حسابا المجوهرات لا يُمسّان بسند ساعات، فالبُعدان مستقلان فعلًا.
        $this->assertSame('customer', $creditOf($customerVoucher)->party_type);
        $this->assertSame($customer->id, $creditOf($customerVoucher)->party_id);
        $this->assertSame($supplier->id, $creditOf($supplierVoucher)->party_id);
    }

    /**
     * إنشاء سند العرض يثبت الأمانة في حسابات 2208 فقط، ولا يدخل كشف الطرف
     * إلا بعد بيع القطعة أو صرف مستحقها.
     */
    public function test_offer_voucher_receipt_does_not_affect_party_statement_until_sale_or_payout(): void
    {
        [$jewelryWarehouse] = $this->offerDependencies();

        $customer = Customer::create(['name' => 'عميل كشف'])->refresh();
        $supplier = Supplier::create(['name' => 'مورد كشف'])->refresh();

        $service = app(PurchaseDocumentPostingService::class);
        $service->postOfferVoucher($this->voucher($customer, [[$jewelryWarehouse, 4500.0]]));
        $service->postOfferVoucher($this->voucher($supplier, [[$jewelryWarehouse, 3000.0]]));

        $ledger = app(PartyLedgerService::class);

        $customerEntries = $ledger->customerEntries($customer->id);

        $this->assertCount(0, $customerEntries, 'إنشاء سند العرض لا يجب أن يضيف قيمة السند في كشف حساب العميل قبل بيع القطعة.');
        $this->assertCount(0, $ledger->supplierEntries($supplier->id), 'سند العرض لا يظهر بكشف حساب المورد.');
        $this->assertEqualsWithDelta(0, $ledger->customerBalance($customer->id), 0.001);
        $this->assertEqualsWithDelta(0, $ledger->supplierBalance($supplier->id), 0.001);

        $this->assertFalse($ledger->allCustomerIdsWithActivity()->contains($customer->id));
        $this->assertFalse($ledger->allSupplierIdsWithActivity()->contains($supplier->id));

        // قائمة أرصدة الأطراف لازم تطابق الكشف — ما تظهر قيمة الأمانة كرصيد وهمي.
        $partyBalances = app(FinancialReportService::class)->partyBalances();
        $this->assertFalse($partyBalances->contains(fn ($row) => $row['party_type'] === 'customer' && (int) $row['party_id'] === (int) $customer->id));
        $this->assertFalse($partyBalances->contains(fn ($row) => $row['party_type'] === 'supplier' && (int) $row['party_id'] === (int) $supplier->id));
    }

    public function test_offer_sale_and_payout_lines_affect_customer_statement_after_sale(): void
    {
        [$jewelryWarehouse] = $this->offerDependencies();

        $customer = Customer::create(['name' => 'عميل أمانات'])->refresh();
        $offsetAccount = $this->account('999901', 'حساب مقابل اختبار', 'expense', 'debit');

        $posting = app(AccountingPostingService::class);
        $entry = $posting->createDraft('سطر إظهار بيع أمانة', [
            [
                'accounting_account_id' => $offsetAccount->id,
                'debit' => 1200,
            ],
            [
                'accounting_account_id' => $jewelryWarehouse->offer_holding_account_id,
                'credit' => 1200,
                'party_type' => 'customer',
                'party_id' => $customer->id,
                'description' => 'تكلفة القطعة TEST',
            ],
        ], '2026-09-07', 'sales_invoice', 1);
        $posting->post($entry);

        $ledger = app(PartyLedgerService::class);

        $entries = $ledger->customerEntries($customer->id);
        $this->assertCount(1, $entries);
        $this->assertEqualsWithDelta(0, (float) $entries->first()['debit'], 0.001);
        $this->assertEqualsWithDelta(1200, (float) $entries->first()['credit'], 0.001);
        $this->assertEqualsWithDelta(-1200, $ledger->customerBalance($customer->id), 0.001);
        $this->assertTrue($ledger->allCustomerIdsWithActivity()->contains($customer->id));

        $payoutEntry = $posting->createDraft('دفعة سند صرف أمانة', [
            [
                'accounting_account_id' => $jewelryWarehouse->offer_liability_customer_account_id,
                'debit' => 1200,
                'party_type' => 'customer',
                'party_id' => $customer->id,
                'description' => 'دفعة تكلفة القطعة TEST',
            ],
            [
                'accounting_account_id' => $offsetAccount->id,
                'credit' => 1200,
            ],
        ], '2026-09-08', 'customer_payout_payment', 1);
        $posting->post($payoutEntry);

        $this->assertCount(2, $ledger->customerEntries($customer->id));
        $this->assertEqualsWithDelta(0, $ledger->customerBalance($customer->id), 0.001);
    }

    public function test_customer_offer_liability_account_names_are_corrected_for_linked_offer_warehouses(): void
    {
        [$jewelryWarehouse, $watchWarehouse] = $this->offerDependencies();

        $jewelryWarehouse->offerLiabilityCustomerAccount()->update([
            'name_ar' => 'موردي سندات أمانات المجوهرات',
        ]);
        $watchWarehouse->offerLiabilityCustomerAccount()->update([
            'name_ar' => 'موردي سندات أمانات الساعات',
        ]);

        $migration = require database_path('migrations/2026_09_08_120000_rename_customer_offer_liability_accounts.php');
        $migration->up();

        $this->assertSame(
            'سندات أمانات عملاء المجوهرات',
            $jewelryWarehouse->offerLiabilityCustomerAccount()->value('name_ar'),
        );
        $this->assertSame(
            'سندات أمانات عملاء الساعات',
            $watchWarehouse->offerLiabilityCustomerAccount()->value('name_ar'),
        );
    }

    public function test_posting_fails_when_the_offer_warehouse_has_no_consignment_payable_account(): void
    {
        [, , $category] = $this->offerDependencies();

        $unlinked = Warehouse::create([
            'name' => 'مستودع بلا ربط',
            'code' => 'X',
            'type' => 'offer',
            'offer_holding_account_id' => $this->account('12010009', 'سجل ثالث', 'asset', 'debit')->id,
        ]);

        $supplier = Supplier::create(['name' => 'مورد بلا حساب'])->refresh();
        $voucher = $this->voucher($supplier, [[$unlinked, 100.0]]);

        $this->expectExceptionMessage('سندات أمانات الموردين');
        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher);
    }

    public function test_posting_fails_when_the_offer_warehouse_has_no_customer_consignment_account(): void
    {
        [, , $category] = $this->offerDependencies();

        $unlinked = Warehouse::create([
            'name' => 'مستودع بلا حساب عملاء',
            'code' => 'Y',
            'type' => 'offer',
            'offer_holding_account_id' => $this->account('12010010', 'سجل رابع', 'asset', 'debit')->id,
            'offer_liability_supplier_account_id' => $this->account('22080009', 'سندات موردين', 'liability', 'credit')->id,
        ]);

        $customer = Customer::create(['name' => 'عميل بلا حساب'])->refresh();
        $voucher = $this->voucher($customer, [[$unlinked, 100.0]]);

        $this->expectExceptionMessage('سندات أمانات العملاء');
        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher);
    }

    /**
     * @return array{0: Warehouse, 1: Warehouse, 2: ProductCategory}
     */
    private function offerDependencies(): array
    {
        $this->account('2201', 'الموردون', 'liability', 'credit', true);
        $this->account('2203', 'دائنون', 'liability', 'credit', true);

        $jewelry = Warehouse::create([
            'name' => 'سجل الأمانات',
            'code' => 'A',
            'type' => 'offer',
            'offer_holding_account_id' => $this->account('12010001', 'سجل الامانات', 'asset', 'debit')->id,
            'offer_liability_customer_account_id' => $this->account('22080001', 'سندات أمانات عملاء المجوهرات', 'liability', 'credit')->id,
            'offer_liability_supplier_account_id' => $this->account('22080002', 'سندات أمانات موردي المجوهرات', 'liability', 'credit')->id,
        ]);

        $watches = Warehouse::create([
            'name' => 'سجل الساعات',
            'code' => 'C',
            'type' => 'offer',
            'offer_holding_account_id' => $this->account('12010002', 'سجل الساعات', 'asset', 'debit')->id,
            'offer_liability_customer_account_id' => $this->account('22080003', 'سندات أمانات عملاء الساعات', 'liability', 'credit')->id,
            'offer_liability_supplier_account_id' => $this->account('22080004', 'سندات أمانات موردي الساعات', 'liability', 'credit')->id,
        ]);

        $this->category ??= ProductCategory::create(['name' => 'عام', 'code_prefix' => 'GEN']);

        return [$jewelry, $watches, $this->category];
    }

    private ?ProductCategory $category = null;

    /**
     * @param  Supplier|Customer  $party
     * @param  array<int, array{0: Warehouse, 1: float}>  $lines
     */
    private function voucher(Model $party, array $lines): OfferVoucher
    {
        $isSupplier = $party instanceof Supplier;

        $voucher = OfferVoucher::create([
            'voucher_no' => OfferVoucher::nextNumber(),
            'party_type' => $isSupplier ? 'supplier' : 'customer',
            'supplier_id' => $isSupplier ? $party->id : null,
            'customer_id' => $isSupplier ? null : $party->id,
            'voucher_date' => '2026-09-07',
            'payment_timing' => 'deferred',
            'subtotal' => array_sum(array_column($lines, 1)),
        ]);

        foreach ($lines as [$warehouse, $cost]) {
            $voucher->lines()->create([
                'category_id' => $this->category->id,
                'warehouse_id' => $warehouse->id,
                'weight_g' => 10,
                'cost' => $cost,
                'condition' => 'new',
            ]);
        }

        return $voucher->refresh();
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
