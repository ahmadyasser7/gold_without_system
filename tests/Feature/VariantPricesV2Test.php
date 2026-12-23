<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\ProductVariantDefinition;
use App\Models\VariantPrice;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** أسعار المتغيرات بواجهة V2: العرض والحفظ (الحقل الفارغ لا يمسح السعر الحالي). */
class VariantPricesV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(): static
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'vp-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_empty_state_and_rows(): void
    {
        $this->v2()->get(route('variant-prices.index'))->assertOk()->assertSee('لا توجد متغيرات معرّفة بعد');
        $d = ProductVariantDefinition::create(['name' => 'الماس 1', 'unit' => 'قيراط', 'value_type' => 'number', 'sort_order' => 0, 'is_active' => true]);
        $this->v2()->get(route('variant-prices.index'))->assertOk()->assertSee('name="prices['.$d->id.']"', false)->assertSee('غير محدّد');
    }

    public function test_update_saves_prices_and_blank_keeps_existing(): void
    {
        $a = ProductVariantDefinition::create(['name' => 'أ', 'value_type' => 'number', 'sort_order' => 0, 'is_active' => true]);
        $b = ProductVariantDefinition::create(['name' => 'ب', 'value_type' => 'number', 'sort_order' => 1, 'is_active' => true]);
        VariantPrice::create(['variant_definition_id' => $b->id, 'price' => 70]);

        $this->v2()->put(route('variant-prices.update'), ['prices' => [$a->id => '12.5', $b->id => '']])->assertRedirect();
        $this->assertEquals(12.5, (float) VariantPrice::where('variant_definition_id', $a->id)->value('price'));
        $this->assertEquals(70.0, (float) VariantPrice::where('variant_definition_id', $b->id)->value('price'));
        $this->v2()->get(route('variant-prices.index'))->assertOk()->assertSee('محدّد');
    }
}
