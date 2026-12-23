<?php

namespace Tests\Feature;

use App\Http\Controllers\SalesInvoiceController;
use App\Models\Employee;
use App\Models\ItemVariantValue;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesInvoicePrintVariantColumnsTest extends TestCase
{
    use RefreshDatabase;

    private function invoice(array $items): SalesInvoice
    {
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-TEST-1', 'channel' => 'system', 'source_type' => 'direct', 'walk_in_name' => 'عميل تجريبي',
            'tax_mode' => 'none', 'subtotal' => 100 * count($items), 'tax' => 0, 'total' => 100 * count($items), 'status' => 'posted',
        ]);
        foreach ($items as $item) {
            $invoice->lines()->create([
                'jewelry_item_id' => $item->id, 'item_condition' => 'new', 'qty' => 1, 'unit_price' => 100, 'line_total' => 100, 'line_tax' => 0,
            ]);
        }

        return $invoice;
    }

    /** يستدعي الكنترولر مباشرة: withoutMiddleware يعطّل ربط الموديل بالراوت فيصل كنترولر الطباعة موديلًا فارغًا. */
    private function renderPrint(SalesInvoice $invoice): string
    {
        $this->actingAs(Employee::factory()->create());

        return app(SalesInvoiceController::class)->print($invoice)->render();
    }

    private function item(string $code, array $attributes = []): JewelryItem
    {
        $category = ProductCategory::firstOrCreate(['name' => 'ذهب'], ['code_prefix' => 'G', 'is_active' => true]);
        $warehouse = Warehouse::firstOrCreate(['code' => '01'], ['name' => 'المخزن', 'type' => 'inventory']);

        return JewelryItem::create($attributes + [
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'خاتم '.$code, 'cost' => 50, 'sell_price' => 100, 'status' => 'sold',
        ]);
    }

    private function variant(string $name, int $order): ProductVariantDefinition
    {
        return ProductVariantDefinition::create(['name' => $name, 'unit' => 'قيراط', 'value_type' => 'number', 'sort_order' => $order, 'is_active' => true]);
    }

    public function test_each_variant_has_its_own_column_instead_of_the_specifications_column(): void
    {
        $diamond = $this->variant('الماس', 1);
        $stone = $this->variant('حجر ملون', 2);

        $a = $this->item('A1', ['weight_g' => 6.5, 'karat' => '21']);
        $b = $this->item('B2', ['weight_g' => 4.2]);
        ItemVariantValue::create(['jewelry_item_id' => $a->id, 'variant_definition_id' => $diamond->id, 'value' => '0.52']);
        ItemVariantValue::create(['jewelry_item_id' => $b->id, 'variant_definition_id' => $stone->id, 'value' => '1.25']);

        $html = $this->renderPrint($this->invoice([$a, $b]));

        $this->assertStringNotContainsString('مواصفات القطعة', $html);
        foreach (['<th>الوزن</th>', '<th>العيار</th>', 'variant-head">الماس', 'variant-head">حجر ملون', '<th>رمز العميل</th>', '<th>القيمة</th>'] as $header) {
            $this->assertStringContainsString($header, $html);
        }
        $this->assertStringContainsString('(cts)', $html);
        // الصف الأول: وزن 6.50 وعيار 21 وماس 0.52 وبلا حجر ملون
        $this->assertMatchesRegularExpression('#A1</td>.*?6\.50</td>.*?21</td>.*?0\.52</td>.*?—</td>#su', $html);
        // الصف الثاني: وزن 4.20 وبلا عيار وبلا ماس وحجر ملون 1.25
        $this->assertMatchesRegularExpression('#B2</td>.*?4\.20</td>.*?—</td>.*?—</td>.*?1\.25</td>#su', $html);
    }

    public function test_variant_and_karat_columns_are_omitted_when_no_line_uses_them(): void
    {
        $this->variant('الماس', 1);
        $a = $this->item('A1', ['weight_g' => 3]);

        $html = $this->renderPrint($this->invoice([$a]));

        $this->assertStringContainsString('<th>الوزن</th>', $html);
        $this->assertStringNotContainsString('<th>العيار</th>', $html);
        $this->assertStringNotContainsString('<th class="variant-head">', $html);
        $this->assertStringNotContainsString('مواصفات القطعة', $html);
    }

    public function test_customer_code_is_the_customer_account_number_and_variant_columns_are_narrow(): void
    {
        $diamond = $this->variant('الماس', 1);
        $a = $this->item('A1', ['weight_g' => 3]);
        ItemVariantValue::create(['jewelry_item_id' => $a->id, 'variant_definition_id' => $diamond->id, 'value' => '0.40']);

        $account = \App\Models\AccountingAccount::create([
            'code' => '12030077', 'name_ar' => 'عميل اختبار', 'account_type' => 'asset', 'normal_balance' => 'debit',
            'is_group' => false, 'is_active' => true,
        ]);
        $customer = \App\Models\Customer::create(['name' => 'عميل اختبار', 'number' => 5, 'accounting_account_id' => $account->id]);
        $invoice = $this->invoice([$a]);
        $invoice->update(['customer_id' => $customer->id, 'walk_in_name' => null]);

        $html = $this->renderPrint($invoice->fresh());

        $this->assertStringContainsString('12030077</td>', $html);
        $this->assertStringNotContainsString('>5</td>', $html);
        // عمود الماس ضيق (≤ 7%) وعمود البيان أعرض منه بكثير
        preg_match_all('#<col style="width: ([\d.]+)%">#', $html, $m);
        $widths = array_map('floatval', $m[1]);
        $this->assertSame(7.0, $widths[3]);
        $this->assertGreaterThan(30, $widths[1]);
    }
}
