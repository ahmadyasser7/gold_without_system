<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * مساحة «وزن»: ضريبة كل سطر ذهب بالوزن تُحدَّد تلقائيًا من العيار — 24 بدون ضريبة، وغيره شامل الضريبة —
 * بغض النظر عن وضع الضريبة المُرسَل. الفواتير بمساحات القطع تبقى على اختيار المستخدم.
 */
class WeightSalesLineTaxTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private ProductCategory $k18;

    private ProductCategory $k24;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'wt-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function setUpCategories(bool $weightWorkspace): void
    {
        if ($weightWorkspace) {
            Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
            CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        }

        $this->warehouse = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory']);
        $this->k18 = ProductCategory::create(['name' => 'ذهب 18', 'code_prefix' => 'G18', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18]);
        $this->k24 = ProductCategory::create(['name' => 'ذهب 24', 'code_prefix' => 'G24', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 24]);
    }

    private function line(ProductCategory $category, float $weight, float $pricePerGram): array
    {
        return ['line_type' => 'weight_pool', 'product_category_id' => $category->id, 'warehouse_id' => $this->warehouse->id,
            'weight_g' => $weight, 'gold_price_per_gram' => $pricePerGram, 'manufacturing_fee' => 0];
    }

    private function save(array $lines, string $taxMode = 'exclusive'): SalesInvoice
    {
        $this->actingAs($this->admin())->post(route('sales-invoices.store'), [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'cash_account_id' => \App\Models\CashAccount::firstOrCreate(['name' => 'صندوق الاختبار'], ['type' => 'cash', 'opening_balance' => 0, 'is_active' => true])->id, 'walk_in_name' => 'عميل', 'tax_mode' => $taxMode, 'lines' => $lines,
        ])->assertSessionHasNoErrors();

        return SalesInvoice::with('lines')->firstOrFail();
    }

    public function test_18k_is_inclusive_and_24k_is_without_tax_whatever_mode_is_sent(): void
    {
        $this->setUpCategories(true);

        // عيار 18: 10 جم × 300 = 3000 شامل الضريبة => ضريبة 391.30 وصافي 2608.70؛ عيار 24: 5 × 400 = 2000 بلا ضريبة
        $invoice = $this->save([$this->line($this->k18, 10, 300), $this->line($this->k24, 5, 400)], 'exclusive');

        $l18 = $invoice->lines->firstWhere('product_category_id', $this->k18->id);
        $l24 = $invoice->lines->firstWhere('product_category_id', $this->k24->id);

        $this->assertSame('inclusive', $l18->tax_mode);
        $this->assertEqualsWithDelta(391.30, (float) $l18->line_tax, 0.01);
        $this->assertEqualsWithDelta(2608.70, $l18->netAmount(), 0.01);
        $this->assertSame('none', $l24->tax_mode);
        $this->assertEqualsWithDelta(0, (float) $l24->line_tax, 0.001);

        $this->assertSame('mixed', $invoice->tax_mode);
        $this->assertEqualsWithDelta(391.30, (float) $invoice->tax, 0.01);
        $this->assertEqualsWithDelta(5000, (float) $invoice->total, 0.01);
        $this->assertEqualsWithDelta(4608.70, (float) $invoice->subtotal, 0.01);
    }

    public function test_a_single_karat_invoice_takes_that_mode_as_its_own(): void
    {
        $this->setUpCategories(true);
        $this->assertSame('none', $this->save([$this->line($this->k24, 5, 400)], 'inclusive')->tax_mode);
    }

    public function test_pieces_workspaces_keep_the_users_choice(): void
    {
        $this->setUpCategories(false);

        $invoice = $this->save([$this->line($this->k18, 10, 300)], 'exclusive');

        $this->assertNull($invoice->lines->first()->tax_mode);
        $this->assertSame('exclusive', $invoice->tax_mode);
        $this->assertEqualsWithDelta(450, (float) $invoice->tax, 0.01);
        $this->assertEqualsWithDelta(3450, (float) $invoice->total, 0.01);
    }

    public function test_old_lines_without_a_line_mode_follow_the_invoice_mode(): void
    {
        $this->setUpCategories(true);
        $invoice = $this->save([$this->line($this->k18, 10, 300)]);
        $line = $invoice->lines->first();

        $line->tax_mode = null;
        $invoice->tax_mode = 'none';
        $this->assertEqualsWithDelta(3000, $line->netAmount('none'), 0.001);

        $line->tax_mode = null;
        $this->assertEqualsWithDelta(3000, $line->netAmount('exclusive'), 0.001, 'exclusive: السطر المخزَّن صافٍ');
        $this->assertEqualsWithDelta(2608.70, $line->netAmount('inclusive'), 0.01, 'inclusive: يُطرح منه line_tax');
    }

    public function test_the_page_explains_the_automatic_mode_and_hides_the_choice(): void
    {
        $this->setUpCategories(true);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('sales-invoices.create'))->assertOk()
            ->assertSee('summary-auto-tax-note', false)
            ->assertSee('الضريبة تلقائية حسب العيار')
            ->assertSee('data-auto-tax="1"', false);

        $invoice = $this->save([$this->line($this->k18, 10, 300), $this->line($this->k24, 5, 400)]);
        $this->actingAs($admin)->get(route('sales-invoices.show', $invoice))->assertOk()
            ->assertSee('حسب عيار كل سطر')->assertSee('شامل الضريبة')->assertSee('بدون ضريبة');
    }
}
