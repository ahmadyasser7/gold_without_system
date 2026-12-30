<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Services\GoldPriceService;
use App\Support\CurrentWorkspace;
use App\Support\DocumentEditFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * نموذج أسطر الذهب بالوزن بفاتورة البيع: مساحة «وزن» تُدخل «سعر البيع» فقط ويحسب النظام قيمة الذهب والمصنعية، وبقية المساحات سعر الجرام والمصنعية كما كانا.
 * (ضريبة الأسطر تلقائية بالعيار — راجع WeightSalesLineTaxTest).
 */
class WeightSaleLineFormTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'pf-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'settings_general', 'actions' => ['view', 'edit']]);

        return $account;
    }

    private function weightWorkspace(): array
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));

        $warehouse = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory']);
        $category = ProductCategory::create(['name' => '18', 'code_prefix' => 'G18', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18]);

        return [$warehouse, $category];
    }

    private function fakeGoldPrice(float $perGram18): void
    {
        $this->app->bind(GoldPriceService::class, fn () => new class($perGram18) extends GoldPriceService
        {
            public function __construct(private float $p) {}

            public function current(bool $force = false): array
            {
                return ['ounce_usd' => 1.0, 'exchange_rate' => 3.75, 'prices' => [18 => $this->p], 'fetched_at' => now()->toIso8601String(), 'stale' => false];
            }
        });
    }

    private function payload(Warehouse $w, ProductCategory $c, array $line = []): array
    {
        return [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'cash_account_id' => \App\Models\CashAccount::firstOrCreate(['name' => 'صندوق الاختبار'], ['type' => 'cash', 'opening_balance' => 0, 'is_active' => true])->id, 'walk_in_name' => 'عميل', 'tax_mode' => 'none',
            'lines' => [array_replace(['line_type' => 'weight_pool', 'product_category_id' => $c->id, 'warehouse_id' => $w->id,
                'weight_g' => 10, 'gold_price_per_gram' => 300, 'manufacturing_fee' => 999], $line)],
        ];
    }

    public function test_the_manufacturing_fee_and_rate_sent_with_a_pieces_style_line_are_kept(): void
    {
        [$w, $c] = $this->weightWorkspace();

        $this->actingAs($this->admin())->post(route('sales-invoices.store'), $this->payload($w, $c))->assertSessionHasNoErrors();

        $line = SalesInvoiceLine::firstOrFail();
        $this->assertEquals(999.0, (float) $line->manufacturing_fee);
    }

    public function test_the_weight_line_description_field_is_saved_shown_in_the_form_and_printed(): void
    {
        [$w, $c] = $this->weightWorkspace();
        $admin = $this->admin();

        $form = $this->actingAs($admin)->get(route('sales-invoices.create'))->assertOk()->getContent();
        $this->assertStringContainsString('data-wp-desc', $form);
        // قلم تعديل السطر المضاف (بدل حذفه وإعادة إدخاله) وزر إلغاء التعديل
        $this->assertStringContainsString('data-wp-edit', $form);
        $this->assertStringContainsString('data-wp-cancel-edit', $form);
        $this->assertStringContainsString('حفظ التعديل', $form);
        $this->assertStringContainsString('مثال: خاتم ذهب', $form);

        $this->actingAs($admin)->post(route('sales-invoices.store'), $this->payload($w, $c, ['description' => '  خاتم ذهب  ']))->assertSessionHasNoErrors();
        $line = SalesInvoiceLine::firstOrFail();
        $this->assertSame('خاتم ذهب', $line->description);

        // الفاتورة المطبوعة تعرض البيان بدل اسم التصنيف
        $invoice = SalesInvoice::firstOrFail();
        $this->actingAs($admin)->get(route('sales-invoices.print', $invoice))->assertOk()->assertSee('خاتم ذهب');
        $this->actingAs($admin)->get(route('sales-invoices.show', $invoice))->assertOk()->assertSee('خاتم ذهب');

        // البيان اختياري: بدونه يبقى اسم التصنيف
        $this->actingAs($admin)->post(route('sales-invoices.store'), $this->payload($w, $c, ['description' => '']))->assertSessionHasNoErrors();
        $this->assertNull(SalesInvoiceLine::latest('id')->first()->description);

        // الحد الأقصى 255
        $this->actingAs($admin)->post(route('sales-invoices.store'), $this->payload($w, $c, ['description' => str_repeat('ب', 256)]))
            ->assertSessionHasErrors('lines.0.description');
    }

    public function test_a_draft_invoice_with_a_weight_line_can_be_opened_and_saved_again(): void
    {
        [$w, $c] = $this->weightWorkspace();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sales-invoices.store'), $this->payload($w, $c, ['description' => 'خاتم ذهب']))->assertSessionHasNoErrors();
        $invoice = SalesInvoice::firstOrFail();

        // كانت تنهار بـ500: «Attempt to read property images on null» لأن سطر الوزن بلا قطعة مفردة
        $page = $this->actingAs($admin)->get(route('sales-invoices.edit', $invoice))->assertOk();
        $page->assertSee('خاتم ذهب');

        $payload = $this->payload($w, $c, ['description' => 'سوار ذهب', 'weight_g' => 12]);
        $this->actingAs($admin)->put(route('sales-invoices.update', $invoice), $payload)->assertSessionHasNoErrors()
            ->assertRedirect(route('sales-invoices.show', $invoice));

        $line = $invoice->fresh()->lines()->firstOrFail();
        $this->assertSame('سوار ذهب', $line->description);
        $this->assertEquals(12.0, (float) $line->weight_g);
    }

    public function test_the_weight_workspace_form_asks_only_for_the_sale_price(): void
    {
        $this->weightWorkspace();
        $admin = $this->admin();

        $html = $this->actingAs($admin)->get(route('sales-invoices.create'))->assertOk()->getContent();
        $this->assertStringContainsString('data-simple="1"', $html);
        $this->assertStringContainsString('data-wp-sale', $html);
        $this->assertStringNotContainsString('data-wp-fee ', $html);
        $this->assertStringNotContainsString('data-wp-price ', $html);
        $this->assertStringNotContainsString('تثبيت المصنعية', $html);

        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'pieces']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        $html = $this->actingAs($admin)->get(route('sales-invoices.create'))->assertOk()->getContent();
        $this->assertStringContainsString('data-simple="0"', $html);
        $this->assertStringContainsString('data-wp-fee ', $html);
    }

    public function test_the_sale_price_drives_gold_value_and_fee_automatically(): void
    {
        [$w, $c] = $this->weightWorkspace();
        $this->fakeGoldPrice(250.0);

        // 10 جم عيار 18 بسعر جرام اليوم 250 = قيمة ذهب 2500، سعر البيع 3000 => مصنعية 500 (50 للجرام)
        $this->actingAs($this->admin())->post(route('sales-invoices.store'), $this->payload($w, $c, [
            'gold_price_per_gram' => 0, 'manufacturing_fee' => 0, 'sale_price' => 3000,
        ]))->assertSessionHasNoErrors();

        $line = SalesInvoiceLine::where('line_type', 'weight_pool')->firstOrFail();
        $this->assertEquals(250.0, (float) $line->gold_price_per_gram);
        $this->assertEquals(500.0, (float) $line->manufacturing_fee);
        $this->assertEquals(3000.0, (float) $line->line_total);
        $this->assertSame('inclusive', $line->tax_mode, 'عيار 18 شامل الضريبة تلقائيًا');
        $this->assertEquals(3000.0, (float) SalesInvoice::firstOrFail()->total);
    }

    public function test_a_sale_price_below_the_gold_value_is_accepted_with_zero_fee(): void
    {
        [$w, $c] = $this->weightWorkspace();
        $this->fakeGoldPrice(250.0);

        $this->actingAs($this->admin())->post(route('sales-invoices.store'), $this->payload($w, $c, [
            'gold_price_per_gram' => 0, 'manufacturing_fee' => 0, 'sale_price' => 2000,
        ]))->assertSessionHasNoErrors();

        $line = SalesInvoiceLine::where('line_type', 'weight_pool')->firstOrFail();
        $this->assertEquals(0.0, (float) $line->manufacturing_fee);
        $this->assertEquals(2000.0, (float) $line->line_total, 'السعر المُدخل هو الإجمالي حتى لو أقل من قيمة الذهب');
    }

    public function test_without_a_daily_price_the_manual_rate_is_required_and_used(): void
    {
        [$w, $c] = $this->weightWorkspace();
        $admin = $this->admin();
        $this->fakeGoldPrice(0.0);

        $this->actingAs($admin)->post(route('sales-invoices.store'), $this->payload($w, $c, [
            'gold_price_per_gram' => 0, 'manufacturing_fee' => 0, 'sale_price' => 3000,
        ]))->assertSessionHasErrors('lines.0.gold_price_per_gram');
        $this->assertSame(0, SalesInvoiceLine::count());

        $this->actingAs($admin)->post(route('sales-invoices.store'), $this->payload($w, $c, [
            'gold_price_per_gram' => 260, 'manufacturing_fee' => 0, 'sale_price' => 3000,
        ]))->assertSessionHasNoErrors();
        $this->assertEquals(400.0, (float) SalesInvoiceLine::firstOrFail()->manufacturing_fee, '3000 − (10 × 260)');
    }

    public function test_pieces_workspaces_ignore_the_sale_price_and_keep_rate_plus_fee(): void
    {
        [$w, $c] = $this->weightWorkspace();
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'pieces']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));

        $this->actingAs($this->admin())->post(route('sales-invoices.store'), $this->payload($w, $c, ['sale_price' => 1]))->assertSessionHasNoErrors();

        $line = SalesInvoiceLine::where('line_type', 'weight_pool')->firstOrFail();
        $this->assertEquals(999.0, (float) $line->manufacturing_fee);
        $this->assertEquals(3999.0, (float) $line->line_total);
    }
}
