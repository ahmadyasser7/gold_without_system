<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfferVoucherCreateDefaultsTest extends TestCase
{
    use RefreshDatabase;

    private function page(): string
    {
        return $this->withViewErrors([])->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->get(route('offer-vouchers.create'))
            ->assertOk()
            ->getContent();
    }

    /** قيمة الحقل المخفي الذي يرسله مكوّن search-select للسطر الأول. */
    private function firstLineValue(string $html, string $field): ?string
    {
        preg_match('#<input[^>]*name="lines\[0\]\['.$field.'\]"[^>]*>#', $html, $m);

        return $m && preg_match('#value="([^"]*)"#', $m[0], $v) ? $v[1] : null;
    }

    public function test_new_line_defaults_to_used_condition_and_the_single_offer_warehouse(): void
    {
        ProductCategory::create(['name' => 'ساعة', 'code_prefix' => 'W', 'is_active' => true]);
        Warehouse::create(['name' => 'مخزن عادي', 'code' => '01', 'type' => 'inventory']);
        $offer = Warehouse::create(['name' => 'سجل أمانات', 'code' => 'CW', 'type' => 'offer']);

        $html = $this->page();

        $this->assertSame('used', $this->firstLineValue($html, 'condition'));
        $this->assertSame((string) $offer->id, $this->firstLineValue($html, 'warehouse_id'));
    }

    public function test_warehouse_is_not_guessed_when_there_are_several_offer_warehouses(): void
    {
        ProductCategory::create(['name' => 'ساعة', 'code_prefix' => 'W', 'is_active' => true]);
        Warehouse::create(['name' => 'عرض 1', 'code' => 'A1', 'type' => 'offer']);
        Warehouse::create(['name' => 'عرض 2', 'code' => 'A2', 'type' => 'offer']);

        $html = $this->page();

        $this->assertSame('used', $this->firstLineValue($html, 'condition'));
        $this->assertContains($this->firstLineValue($html, 'warehouse_id'), ['', null]);
    }
}
