<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Setting;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * حد المعاملة النقدية (AML): معطّل تلقائيًا إذا ما حُدِّد، وعند تجاوزه تُلزَم بيانات هوية الزبون النقدي.
 */
class WalkInCashThresholdTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_a_threshold_a_walk_in_sale_needs_no_identity(): void
    {
        Setting::current()->update(['cash_transaction_threshold' => null]);

        $this->postInvoice($this->payload($this->item()->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('sales_invoices', 1);
    }

    public function test_above_the_threshold_identity_details_are_required(): void
    {
        Setting::current()->update(['cash_transaction_threshold' => 100]);

        $this->postInvoice($this->payload($this->item()->id))
            ->assertSessionHasErrors(['walk_in_identity_type', 'walk_in_identity_number', 'walk_in_nationality_country_id']);

        $this->assertDatabaseCount('sales_invoices', 0);
    }

    public function test_above_the_threshold_the_identity_is_saved_with_the_invoice(): void
    {
        Setting::current()->update(['cash_transaction_threshold' => 100]);
        $countryId = DB::table('country_risk_ratings')->insertGetId([
            'country_code' => 'SA', 'country_name_ar' => 'السعودية', 'country_name_en' => 'Saudi Arabia',
            'risk_level' => 'low', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->postInvoice($this->payload($this->item()->id) + [
            'walk_in_identity_type' => 'national_id',
            'walk_in_identity_number' => '١٠٢٣٤٥٦٧٨٩',
            'walk_in_nationality_country_id' => $countryId,
        ])->assertSessionHasNoErrors();

        $invoice = SalesInvoice::firstOrFail();
        $this->assertSame('national_id', $invoice->walk_in_identity_type);
        $this->assertSame('1023456789', $invoice->walk_in_identity_number);
        $this->assertSame($countryId, (int) $invoice->walk_in_nationality_country_id);
    }

    public function test_other_workspaces_keep_the_original_identity_fields(): void
    {
        $this->assertFalse(current_workspace_is_no_stock());
        $this->assertSame(['national_id', 'iqama', 'passport'], array_keys(\App\Support\IdentityTypes::labels()));
        $this->assertSame('هوية مقيم', \App\Support\IdentityTypes::labels()['iqama']);
    }

    private function postInvoice(array $payload)
    {
        return $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->from(route('sales-invoices.create'))
            ->post(route('sales-invoices.store'), $payload);
    }

    private function item(): JewelryItem
    {
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory']);

        return JewelryItem::create([
            'item_code' => 'ITEM-'.uniqid(), 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة اختبار', 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock', 'condition' => 'new',
        ]);
    }

    private function payload(int $itemId): array
    {
        return [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'cash_account_id' => \App\Models\CashAccount::firstOrCreate(['name' => 'صندوق الاختبار'], ['type' => 'cash', 'opening_balance' => 0, 'is_active' => true])->id,
            'party_id' => null,
            'walk_in_name' => 'زبون نقدي',
            'walk_in_phone' => '0501234567',
            'tax_mode' => 'exclusive',
            'payment_mode' => 'single',
            'lines' => [['jewelry_item_id' => $itemId, 'unit_price' => 150]],
        ];
    }
}
