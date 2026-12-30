<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Setting;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalkInTaxSalesInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_walk_in_tax_details_are_saved_and_printed(): void
    {
        $item = $this->item();
        $payload = $this->payload($item->id) + [
            'walk_in_has_tax_number' => '1',
            'walk_in_national_address' => 'الرياض، حي العليا، شارع الملك فهد، 1234',
            'walk_in_tax_number' => '٣١٠٠٠٠٠٠٠٠٠٠٠٠٣',
            'walk_in_commercial_register' => '١٠١٠٠٠٠٠٠٠',
        ];

        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('sales-invoices.store'), $payload);

        $invoice = SalesInvoice::latest('id')->firstOrFail();
        $response->assertRedirect(route('sales-invoices.show', $invoice));
        $this->assertTrue($invoice->walk_in_has_tax_number);
        $this->assertSame('الرياض، حي العليا، شارع الملك فهد، 1234', $invoice->walk_in_national_address);
        $this->assertSame('310000000000003', $invoice->walk_in_tax_number);
        $this->assertSame('1010000000', $invoice->walk_in_commercial_register);

        $invoice->load([
            'customer', 'seller', 'createdBy', 'commissionEntries',
            'lines.jewelryItem.category', 'lines.jewelryItem.variantValues.definition',
        ]);
        $html = view('print.sales-invoice', [
            'document' => $invoice,
            'config' => PrintTemplateController::defaultConfigFor('sales_invoice'),
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => null,
        ])->render();

        $this->assertStringContainsString('الرقم الضريبي', $html);
        $this->assertStringContainsString('310000000000003', $html);
        $this->assertStringContainsString('السجل التجاري', $html);
        $this->assertStringContainsString('1010000000', $html);
        $this->assertStringContainsString('العنوان الوطني', $html);
        $this->assertStringContainsString('الرياض، حي العليا، شارع الملك فهد، 1234', $html);
    }

    public function test_tax_details_are_required_when_walk_in_checkbox_is_selected(): void
    {
        $payload = $this->payload($this->item()->id) + ['walk_in_has_tax_number' => '1'];

        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->from(route('sales-invoices.create'))
            ->post(route('sales-invoices.store'), $payload);

        $response->assertRedirect(route('sales-invoices.create'));
        $response->assertSessionHasErrors([
            'walk_in_national_address',
            'walk_in_tax_number',
            'walk_in_commercial_register',
        ]);
        $this->assertDatabaseCount('sales_invoices', 0);
    }

    public function test_tax_details_are_discarded_when_checkbox_is_not_selected(): void
    {
        $payload = $this->payload($this->item()->id) + [
            'walk_in_national_address' => 'عنوان يجب تجاهله',
            'walk_in_tax_number' => '310000000000003',
            'walk_in_commercial_register' => '1010000000',
        ];

        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('sales-invoices.store'), $payload)
            ->assertRedirect();

        $invoice = SalesInvoice::latest('id')->firstOrFail();
        $this->assertFalse($invoice->walk_in_has_tax_number);
        $this->assertNull($invoice->walk_in_national_address);
        $this->assertNull($invoice->walk_in_tax_number);
        $this->assertNull($invoice->walk_in_commercial_register);
    }

    private function item(): JewelryItem
    {
        $category = ProductCategory::create([
            'name' => 'ذهب',
            'code_prefix' => 'G',
            'is_active' => true,
        ]);
        $warehouse = Warehouse::create([
            'name' => 'المخزن الرئيسي',
            'code' => '01',
            'type' => 'inventory',
        ]);

        return JewelryItem::create([
            'item_code' => 'ITEM-'.uniqid(),
            'category_id' => $category->id,
            'warehouse_id' => $warehouse->id,
            'name' => 'قطعة اختبار',
            'cost' => 100,
            'sell_price' => 150,
            'status' => 'in_stock',
            'condition' => 'new',
        ]);
    }

    private function payload(int $itemId): array
    {
        return [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'cash_account_id' => \App\Models\CashAccount::firstOrCreate(['name' => 'صندوق الاختبار'], ['type' => 'cash', 'opening_balance' => 0, 'is_active' => true])->id,
            'party_id' => null,
            'walk_in_name' => 'مؤسسة العميل النقدي',
            'walk_in_phone' => '0501234567',
            'tax_mode' => 'exclusive',
            'payment_mode' => 'single',
            'lines' => [[
                'jewelry_item_id' => $itemId,
                'unit_price' => 150,
            ]],
        ];
    }
}
