<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnLine;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Models\Warehouse;
use App\Services\VatPurchasesDetailReportService;
use App\Services\VatSalesDetailReportService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** كشفا ضريبة المبيعات والمشتريات التفصيليان: القيم، المرتجع، الرقم الضريبي الفارغ. */
class VatDetailReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_statement_computes_profit_vat_returns_and_blank_tax_number(): void
    {
        [$category, $warehouse, $cash] = $this->dependencies();
        $item = $this->item($category, $warehouse, 'VS-1', 600);
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-VAT-1', 'walk_in_name' => 'عميل', 'walk_in_tax_number' => '300123456700003',
            'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 1000, 'tax' => 150, 'total' => 1150,
            'payment_method' => 'cash', 'cash_account_id' => $cash->id, 'posted_at' => now(),
        ]);
        $line = SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id, 'jewelry_item_id' => $item->id, 'item_condition' => 'used',
            'unit_price' => 1000, 'line_total' => 1000, 'line_tax' => 150,
        ]);
        $return = SalesReturn::create(['return_no' => 'SR-VAT-1', 'sales_invoice_id' => $invoice->id, 'return_date' => now(), 'status' => 'posted']);
        SalesReturnLine::create(['sales_return_id' => $return->id, 'sales_invoice_line_id' => $line->id, 'jewelry_item_id' => $item->id]);

        $noTax = SalesInvoice::create([
            'invoice_no' => 'SI-VAT-2', 'walk_in_name' => 'بدون رقم', 'status' => 'posted', 'tax_mode' => 'none',
            'subtotal' => 500, 'total' => 500, 'payment_method' => 'cash', 'cash_account_id' => $cash->id, 'posted_at' => now(),
        ]);
        SalesInvoiceLine::create([
            'sales_invoice_id' => $noTax->id, 'jewelry_item_id' => $this->item($category, $warehouse, 'VS-2', 300)->id,
            'unit_price' => 500, 'line_total' => 500, 'line_tax' => 0,
        ]);

        $data = app(VatSalesDetailReportService::class)->build([]);
        $rows = $data['rows']->keyBy('invoice_no');

        $this->assertSame('300123456700003', $rows['SI-VAT-1']['tax_number']);
        $this->assertSame('مستعمل', $rows['SI-VAT-1']['sale_type']);
        $this->assertSame(1000.0, $rows['SI-VAT-1']['sales_value']);
        $this->assertSame(400.0, $rows['SI-VAT-1']['profit']);
        $this->assertSame(150.0, $rows['SI-VAT-1']['vat']);
        $this->assertSame(1000.0, $rows['SI-VAT-1']['returned_value']);
        $this->assertSame(150.0, $rows['SI-VAT-1']['returned_vat']);
        $this->assertSame(0.0, $rows['SI-VAT-1']['net_vat']);
        $this->assertSame('', $rows['SI-VAT-2']['tax_number']);
        $this->assertSame('جديد', $rows['SI-VAT-2']['sale_type']);
        $this->assertSame(1500.0, $data['summary']['sales_value']);
        $this->assertSame(150.0, $data['summary']['vat']);
        $this->assertSame(2, $data['summary']['qty']);

        // «النوعية» لا تعرض إلا الأنواع الموجودة فعليًا في المساحة (هنا جديد ومستعمل، بلا ذهب بالوزن)
        $this->assertSame(['new', 'used'], array_keys(app(VatSalesDetailReportService::class)->availableTypes()));
    }

    public function test_purchases_statement_computes_vat_and_return_vat(): void
    {
        [$category, $warehouse, $cash] = $this->dependencies();
        $item = $this->item($category, $warehouse, 'VP-1', 1000);
        $invoice = PurchaseInvoice::create([
            'invoice_no' => 'PI-VAT-1', 'party_type' => 'customer', 'walk_in_name' => 'بائع', 'invoice_date' => now()->toDateString(),
            'payment_timing' => 'immediate', 'cash_account_id' => $cash->id, 'tax_mode' => 'vat_15',
            'subtotal' => 1000, 'tax_amount' => 150, 'total' => 1150, 'status' => 'posted', 'posted_at' => now(),
        ]);
        $line = PurchaseInvoiceLine::create([
            'purchase_invoice_id' => $invoice->id, 'jewelry_item_id' => $item->id, 'category_id' => $category->id,
            'warehouse_id' => $warehouse->id, 'name' => 'خاتم', 'cost' => 1000, 'weight_g' => 5,
        ]);
        $return = PurchaseReturn::create(['return_no' => 'PR-VAT-1', 'purchase_invoice_id' => $invoice->id, 'return_date' => now(), 'status' => 'posted']);
        PurchaseReturnLine::create(['purchase_return_id' => $return->id, 'purchase_invoice_line_id' => $line->id, 'jewelry_item_id' => $item->id]);

        $data = app(VatPurchasesDetailReportService::class)->build([]);
        $row = $data['rows']->first();

        $this->assertSame(1000.0, $row['purchase_value']);
        $this->assertSame(150.0, $row['vat']);
        $this->assertSame(1000.0, $row['returned_value']);
        $this->assertSame(150.0, $row['returned_vat']);
        $this->assertSame(0.0, $row['net_vat']);
        $this->assertSame('', $row['tax_number']);
        $this->assertSame(5.0, $row['weight_g']);
        $this->assertSame(['new'], array_keys(app(VatPurchasesDetailReportService::class)->availableTypes()));
    }

    public function test_pages_print_and_export_open(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'vat-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        $this->actingAs($account);

        foreach (['reports.vat-sales-detail', 'reports.vat-purchases-detail'] as $name) {
            foreach (['', '.print', '.export'] as $suffix) {
                $this->get(route($name.$suffix))->assertOk();
            }
        }
    }

    private function dependencies(): array
    {
        $s = str()->lower(str()->random(8));

        return [
            ProductCategory::create(['name' => 'ذهب '.$s, 'code_prefix' => 'G'.$s, 'is_active' => true]),
            Warehouse::create(['name' => 'مخزن '.$s, 'code' => 'W'.$s, 'type' => 'inventory']),
            CashAccount::create(['name' => 'صندوق '.$s, 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]),
        ];
    }

    private function item(ProductCategory $category, Warehouse $warehouse, string $code, float $cost): JewelryItem
    {
        return JewelryItem::create([
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة', 'cost' => $cost, 'sell_price' => $cost * 2, 'status' => 'sold',
        ]);
    }
}
