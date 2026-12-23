<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\Customer;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnLine;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseDocumentPostingService;
use App\Services\SalesDocumentPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * الذهب بالوزن: استلام بفاتورة شراء يرفع رصيد التصنيف بالمستودع، وبيعه يخصم بمتوسط التكلفة المرجّح
 * ويرحّل قيدًا متوازنًا، ولا يُباع أكثر من الرصيد.
 */
class WeightPoolPostingTest extends TestCase
{
    use RefreshDatabase;

    private ProductCategory $category;

    private Warehouse $warehouse;

    private CashAccount $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->account('2201', 'الموردون', 'liability', 'credit', true);
        $this->account('2203', 'دائنون', 'liability', 'credit', true);
        $this->account('1203', 'العملاء', 'asset', 'debit', true);
        $this->account('12110001', 'ضريبة مدخلات', 'asset', 'debit');
        $this->account('22090001', 'ضريبة مخرجات', 'liability', 'credit');
        $inventory = $this->account('13010001', 'مخزون الذهب', 'asset', 'debit');
        $revenue = $this->account('41010001', 'مبيعات الذهب', 'revenue', 'credit');
        $cogs = $this->account('51010001', 'تكلفة مبيعات الذهب', 'cost_of_sales', 'debit');
        $manufacturing = $this->account('41010002', 'إيراد المصنعية', 'revenue', 'credit');
        $cashLedger = $this->account('12070001', 'الصندوق', 'asset', 'debit');

        $this->warehouse = Warehouse::create([
            'name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory',
            'inventory_account_id' => $inventory->id, 'revenue_account_id' => $revenue->id,
            'cost_of_sales_account_id' => $cogs->id, 'manufacturing_revenue_account_id' => $manufacturing->id,
        ]);
        $this->category = ProductCategory::create([
            'name' => 'ذهب عيار 21', 'code_prefix' => 'WG', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21,
        ]);
        $this->cash = CashAccount::create([
            'name' => 'الصندوق', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true,
        ]);
    }

    public function test_receiving_then_selling_gold_by_weight_moves_the_pool_with_balanced_entries(): void
    {
        $this->receive(100, 5000);
        $this->receive(100, 7000);

        $balance = $this->balance();
        $this->assertEqualsWithDelta(200, (float) $balance->weight_grams, 0.001);
        $this->assertEqualsWithDelta(12000, (float) $balance->total_cost, 0.01);

        // بيع 50 جم بسعر 300 للجرام + مصنعية 500: المتوسط المرجّح 60 ر.س/جم => تكلفة 3000
        $invoice = $this->sell(50, 300, 500);
        app(SalesDocumentPostingService::class)->postSalesInvoice($invoice);

        $balance = $this->balance();
        $this->assertEqualsWithDelta(150, (float) $balance->weight_grams, 0.001);
        $this->assertEqualsWithDelta(9000, (float) $balance->total_cost, 0.01);

        $invoice->refresh();
        $this->assertSame('posted', $invoice->status);
        $entry = AccountingJournalEntry::with('lines')->findOrFail($invoice->journal_entry_id);
        $this->assertEqualsWithDelta((float) $entry->lines->sum('debit'), (float) $entry->lines->sum('credit'), 0.001);
        $this->assertEqualsWithDelta(3000, (float) $invoice->lines->first()->cogs_locked, 0.01);
    }

    public function test_selling_more_than_the_pool_balance_is_rejected_and_changes_nothing(): void
    {
        $this->receive(10, 500);
        $invoice = $this->sell(25, 300, 0);

        try {
            app(SalesDocumentPostingService::class)->postSalesInvoice($invoice);
            $this->fail('كان يجب رفض بيع وزن أكبر من الرصيد.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        $this->assertEqualsWithDelta(10, (float) $this->balance()->weight_grams, 0.001);
        $this->assertSame('draft', $invoice->fresh()->status);
    }

    public function test_a_partial_purchase_return_of_gold_by_weight_reverses_cost_proportionally(): void
    {
        $invoice = $this->receive(100, 5000);
        $line = $invoice->lines()->firstOrFail();

        $return = PurchaseReturn::create([
            'return_no' => PurchaseReturn::nextNumber(), 'purchase_invoice_id' => $invoice->id,
            'return_date' => '2026-09-30', 'status' => 'draft',
        ]);
        PurchaseReturnLine::create([
            'purchase_return_id' => $return->id, 'purchase_invoice_line_id' => $line->id,
            'line_type' => 'weight_pool', 'weight_g_returned' => 40,
        ]);

        $posted = app(PurchaseDocumentPostingService::class)->postPurchaseReturn($return->fresh());

        $balance = $this->balance();
        $this->assertEqualsWithDelta(60, (float) $balance->weight_grams, 0.001);
        $this->assertEqualsWithDelta(3000, (float) $balance->total_cost, 0.01);

        $entry = AccountingJournalEntry::with('lines')->findOrFail($posted->journal_entry_id);
        $this->assertEqualsWithDelta((float) $entry->lines->sum('debit'), (float) $entry->lines->sum('credit'), 0.001);
        $this->assertEqualsWithDelta(2000, (float) $entry->lines->sum('credit'), 0.01);

        // لا يمكن تصحيح مرتجع فيه ذهب بالوزن
        try {
            app(PurchaseDocumentPostingService::class)->updatePostedPurchaseReturn($posted, ['return_date' => '2026-09-30'], 'محاولة تصحيح مرتجع وزن');
            $this->fail('كان يجب رفض تصحيح مرتجع الوزن.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('return', $e->errors());
        }

        // مرتجع ثانٍ يتجاوز المتبقي من وزن السطر الأصلي مرفوض
        $second = PurchaseReturn::create([
            'return_no' => PurchaseReturn::nextNumber(), 'purchase_invoice_id' => $invoice->id,
            'return_date' => '2026-09-30', 'status' => 'draft',
        ]);
        PurchaseReturnLine::create([
            'purchase_return_id' => $second->id, 'purchase_invoice_line_id' => $line->id,
            'line_type' => 'weight_pool', 'weight_g_returned' => 70,
        ]);
        $this->expectException(ValidationException::class);
        app(PurchaseDocumentPostingService::class)->postPurchaseReturn($second->fresh());
    }

    public function test_a_mixed_tax_invoice_posts_balanced_with_vat_only_on_the_inclusive_line(): void
    {
        $k24 = ProductCategory::create(['name' => 'ذهب 24', 'code_prefix' => 'WG24', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 24]);
        $workspaceId = \App\Support\CurrentWorkspace::id();
        foreach ([[$this->category, 100, 5000], [$k24, 100, 8000]] as [$category, $grams, $cost]) {
            CategoryWeightBalance::receive($category->id, $this->warehouse->id, $workspaceId, $grams, $cost, ['movement_type' => 'opening_in', 'moved_at' => now()]);
        }

        $customer = Customer::firstOrCreate(['name' => 'عميل الذهب']);
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-MIX-'.uniqid(), 'customer_id' => $customer->id, 'status' => 'draft', 'tax_mode' => 'mixed',
            'subtotal' => 4608.70, 'tax' => 391.30, 'total' => 5000, 'deposit_applied' => 0,
            'payment_method' => 'cash', 'cash_account_id' => $this->cash->id,
        ]);
        foreach ([[$this->category, 10, 300, 3000, 391.30, 'inclusive'], [$k24, 5, 400, 2000, 0, 'none']] as [$category, $grams, $rate, $total, $tax, $mode]) {
            SalesInvoiceLine::create([
                'sales_invoice_id' => $invoice->id, 'line_type' => 'weight_pool', 'product_category_id' => $category->id,
                'warehouse_id' => $this->warehouse->id, 'weight_g' => $grams, 'gold_price_per_gram' => $rate, 'manufacturing_fee' => 0,
                'qty' => 1, 'unit_price' => $total, 'line_total' => $total, 'line_tax' => $tax, 'tax_mode' => $mode,
            ]);
        }

        app(SalesDocumentPostingService::class)->postSalesInvoice($invoice->fresh());

        $entry = AccountingJournalEntry::with('lines')->findOrFail($invoice->fresh()->journal_entry_id);
        $this->assertEqualsWithDelta((float) $entry->lines->sum('debit'), (float) $entry->lines->sum('credit'), 0.001);
        $this->assertTrue($entry->lines->contains(fn ($l) => abs((float) $l->credit - 391.30) < 0.005), 'ضريبة المخرجات 391.30 فقط');
        $this->assertEqualsWithDelta(4608.70, (float) $entry->lines->whereIn('accounting_account_id', [AccountingAccount::where('code', '41010001')->value('id')])->sum('credit'), 0.01);
    }

    private function receive(float $weight, float $cost): PurchaseInvoice
    {
        $supplier = Supplier::firstOrCreate(['name' => 'مورد الذهب']);
        $invoice = PurchaseInvoice::create([
            'invoice_no' => PurchaseInvoice::nextNumber(), 'party_type' => 'supplier', 'supplier_id' => $supplier->id,
            'invoice_date' => '2026-09-29', 'payment_timing' => 'deferred', 'tax_mode' => 'no_tax',
            'subtotal' => $cost, 'tax_amount' => 0, 'total' => $cost, 'status' => 'draft',
        ]);
        PurchaseInvoiceLine::create([
            'purchase_invoice_id' => $invoice->id, 'line_type' => 'weight_pool', 'category_id' => $this->category->id,
            'warehouse_id' => $this->warehouse->id, 'weight_g' => $weight, 'cost' => $cost, 'condition' => 'new',
        ]);

        return app(PurchaseDocumentPostingService::class)->postPurchaseInvoice($invoice->fresh());
    }

    private function sell(float $weight, float $pricePerGram, float $fee): SalesInvoice
    {
        $customer = Customer::firstOrCreate(['name' => 'عميل الذهب']);
        $lineTotal = round($weight * $pricePerGram + $fee, 2);
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-WP-'.uniqid(), 'customer_id' => $customer->id, 'status' => 'draft', 'tax_mode' => 'no_tax',
            'subtotal' => $lineTotal, 'tax' => 0, 'total' => $lineTotal, 'deposit_applied' => 0,
            'payment_method' => 'cash', 'cash_account_id' => $this->cash->id,
        ]);
        SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id, 'line_type' => 'weight_pool', 'product_category_id' => $this->category->id,
            'warehouse_id' => $this->warehouse->id, 'weight_g' => $weight, 'gold_price_per_gram' => $pricePerGram,
            'manufacturing_fee' => $fee, 'qty' => 1, 'unit_price' => $lineTotal, 'line_total' => $lineTotal, 'line_tax' => 0,
        ]);

        return $invoice->fresh();
    }

    private function balance(): CategoryWeightBalance
    {
        return CategoryWeightBalance::where('product_category_id', $this->category->id)
            ->where('warehouse_id', $this->warehouse->id)->firstOrFail();
    }

    private function account(string $code, string $name, string $type, string $balance, bool $isGroup = false): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $balance, 'is_group' => $isGroup,
            'is_system' => false, 'allow_manual_entries' => ! $isGroup, 'level' => 3, 'sort_order' => 1, 'is_active' => true,
        ]);
    }
}
