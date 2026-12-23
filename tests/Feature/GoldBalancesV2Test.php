<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CategoryWeightBalance;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** أرصدة الذهب بالوزن بواجهة V2 (قراءة فقط): القائمة والإجماليات وسجل حركة الرصيد. */
class GoldBalancesV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(): static
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'gb-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function balance(): CategoryWeightBalance
    {
        $cat = ProductCategory::create(['name' => 'ذهب كسر 21', 'code_prefix' => 'GW', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        $wh = Warehouse::create(['name' => 'مستودع الوزن', 'code' => 'GWH', 'type' => 'inventory']);

        return CategoryWeightBalance::receive($cat->id, $wh->id, CurrentWorkspace::id(), 12.5, 3000, ['movement_type' => 'opening_in', 'moved_at' => now(), 'ref_no' => 'OP-1']);
    }

    public function test_index_lists_balances_with_totals(): void
    {
        $b = $this->balance();
        $this->v2()->get(route('gold-balances.index'))->assertOk()
            ->assertSee('class="wh"', false)->assertSee('data-url="'.route('gold-balances.show', $b).'"', false)->assertSee('12.500')->assertSee('3,000.00')->assertSee('ذهب كسر 21');
    }

    public function test_index_empty_state(): void
    {
        $this->v2()->get(route('gold-balances.index'))->assertOk()->assertSee('لا توجد أرصدة ذهب بالوزن بعد');
    }

    public function test_show_lists_movements(): void
    {
        $b = $this->balance();
        $this->v2()->get(route('gold-balances.show', $b))->assertOk()->assertSee('OP-1')->assertSee('+12.500')->assertSee('wh-chip in', false);
    }
}
