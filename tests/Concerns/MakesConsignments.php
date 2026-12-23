<?php

namespace Tests\Concerns;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;

/** أدوات مشتركة لاختبارات سندات الأمانة ومرتجعاتها (V2): موظف بصلاحيات محدّدة + سند أمانة بقطع محجوزة. */
trait MakesConsignments
{
    private function staff(array $qActions = ['view', 'create', 'post', 'cancel', 'print'], array $rActions = ['view', 'create', 'edit', 'post', 'cancel', 'print'], bool $admin = false): array
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'cs-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'quotations', 'actions' => $qActions]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'quotation_returns', 'actions' => $rActions]);

        return [$account, $employee];
    }

    private function customer(string $name = 'عميل أمانة'): Customer
    {
        return Customer::create(['name' => $name, 'phone' => '05'.random_int(10000000, 99999999)]);
    }

    private function stockItem(string $code, array $extra = []): JewelryItem
    {
        $category = ProductCategory::firstOrCreate(['code_prefix' => 'GD'], ['name' => 'ذهب', 'is_active' => true]);
        $warehouse = Warehouse::firstOrCreate(['code' => '90'], ['name' => 'المستودع', 'type' => 'inventory']);

        return JewelryItem::create($extra + [
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'name' => 'قطعة '.$code,
            'cost' => 600, 'sell_price' => 1000, 'status' => 'in_stock', 'condition' => 'new', 'karat' => '21', 'weight_g' => 5.5,
        ]);
    }

    /** سند أمانة بقطع محجوزة (الحالة الطبيعية بعد الإنشاء: القطعة reserved). */
    private function quotation(string $no, string $status = 'sent', ?Customer $customer = null, int $lines = 1, array $extra = []): Quotation
    {
        $customer ??= $this->customer();
        $q = Quotation::forceCreate($extra + [
            'quotation_no' => $no, 'customer_id' => $customer->id, 'status' => $status, 'valid_until' => now()->addDays(7)->toDateString(),
            'tax_mode' => 'none', 'subtotal' => 1000 * $lines, 'tax' => 0, 'total' => 1000 * $lines,
        ]);
        for ($i = 1; $i <= $lines; $i++) {
            $item = $this->stockItem($no.'-I'.$i, ['status' => in_array($status, ['sent', 'approved'], true) ? 'reserved' : 'in_stock']);
            QuotationLine::forceCreate(['quotation_id' => $q->id, 'jewelry_item_id' => $item->id, 'qty' => 1, 'unit_price' => 1000, 'line_total' => 1000]);
        }

        return $q->load('lines.jewelryItem');
    }
}
