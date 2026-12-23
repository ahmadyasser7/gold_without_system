<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CategoryWeightBalance;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Models\WeightStocktake;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** جرد الذهب بالوزن بواجهة V2: جدول العدّ والحفظ والجلسات السابقة والعرض (بلا تعديل للأرصدة). */
class WeightStocktakesV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(): static
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'wk-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function balance(): CategoryWeightBalance
    {
        $cat = ProductCategory::create(['name' => 'ذهب كسر 21', 'code_prefix' => 'GW', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        $wh = Warehouse::create(['name' => 'مستودع الوزن', 'code' => 'GWH', 'type' => 'inventory']);

        return CategoryWeightBalance::receive($cat->id, $wh->id, CurrentWorkspace::id(), 50, 12000, ['movement_type' => 'opening_in', 'moved_at' => now()]);
    }

    public function test_index_renders_count_table_and_history_tab(): void
    {
        $b = $this->balance();
        $this->v2()->get(route('weight-stocktakes.index'))->assertOk()
            ->assertSee('data-weight-stocktake-form', false)->assertSee('lines['.$b->id.'][actual_weight_grams]', false)->assertSee('50.000')->assertSee('id="p-hist"', false);
    }

    public function test_index_empty_state(): void
    {
        $this->v2()->get(route('weight-stocktakes.index'))->assertOk()->assertSee('لا يوجد أي رصيد وزن مسجّل بعد');
    }

    public function test_store_saves_only_entered_lines_without_touching_balance_then_show_renders(): void
    {
        $b = $this->balance();
        $this->v2()->post(route('weight-stocktakes.store'), ['stocktake_date' => now()->toDateString(), 'lines' => [$b->id => ['balance_id' => $b->id, 'actual_weight_grams' => '48.5']]])->assertRedirect();
        $s = WeightStocktake::firstOrFail();
        $this->assertEquals(50.0, (float) $b->refresh()->weight_grams);
        $this->v2()->get(route('weight-stocktakes.show', $s))->assertOk()->assertSee('gb-sum', false)->assertSee('-1.500')->assertSee('48.500');
        $this->v2()->get(route('weight-stocktakes.index'))->assertOk()->assertSee($s->weight_stocktake_no);
    }

    public function test_store_requires_at_least_one_entered_weight(): void
    {
        $b = $this->balance();
        $this->v2()->post(route('weight-stocktakes.store'), ['stocktake_date' => now()->toDateString(), 'lines' => [$b->id => ['balance_id' => $b->id, 'actual_weight_grams' => '']]])->assertStatus(422);
    }
}
