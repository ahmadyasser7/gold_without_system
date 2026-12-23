<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * نوع السطر والتصنيف يتطابقان في الاتجاهين: سطر الوزن بتصنيف وزني، والقطعة المفردة بتصنيف غير وزني.
 */
class WeightPoolCategoryMatchTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\UsesNationality;

    public function test_a_serialized_line_in_a_weight_pool_category_is_rejected(): void
    {
        [$weightCategory, , $warehouse, $cash] = $this->setUpCatalog();

        $this->postInvoice($this->payload('serialized', $weightCategory->id, $warehouse->id, $cash->id))
            ->assertSessionHasErrors('lines.0.category_id');

        $this->assertDatabaseCount('purchase_invoices', 0);
    }

    public function test_a_weight_line_in_a_regular_category_is_rejected(): void
    {
        [, $regularCategory, $warehouse, $cash] = $this->setUpCatalog();

        $this->postInvoice($this->payload('weight_pool', $regularCategory->id, $warehouse->id, $cash->id))
            ->assertSessionHasErrors('lines.0.category_id');

        $this->assertDatabaseCount('purchase_invoices', 0);
    }

    public function test_matching_types_are_accepted(): void
    {
        [$weightCategory, $regularCategory, $warehouse, $cash] = $this->setUpCatalog();

        $this->postInvoice($this->payload('weight_pool', $weightCategory->id, $warehouse->id, $cash->id))
            ->assertSessionHasNoErrors();
        $this->postInvoice($this->payload('serialized', $regularCategory->id, $warehouse->id, $cash->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('purchase_invoices', 2);
    }

    private function postInvoice(array $payload)
    {
        return $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->from(route('purchase-invoices.create'))
            ->post(route('purchase-invoices.store'), $payload);
    }

    private function setUpCatalog(): array
    {
        $weight = ProductCategory::create(['name' => 'ذهب عيار 21', 'code_prefix' => 'WG', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        $regular = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'RG', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المخزن', 'code' => '01', 'type' => 'inventory']);
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 1000, 'is_active' => true]);

        return [$weight, $regular, $warehouse, $cash];
    }

    private function payload(string $lineType, int $categoryId, int $warehouseId, int $cashId): array
    {
        return [
            'party_type' => 'cash_customer', 'party_id' => null, 'walk_in_name' => 'مورد نقدي', 'walk_in_phone' => '0501234567', 'walk_in_identity_number' => '1012345678', 'walk_in_nationality_country_id' => $this->nationalityId(),
            'invoice_date' => now()->toDateString(), 'payment_timing' => 'immediate', 'cash_account_id' => $cashId, 'tax_mode' => 'no_tax',
            'lines' => [[
                'line_type' => $lineType, 'category_id' => $categoryId, 'name' => 'سطر', 'warehouse_id' => $warehouseId,
                'weight_g' => 10, 'cost' => 100, 'condition' => 'new',
            ]],
        ];
    }
}
