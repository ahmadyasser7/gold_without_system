<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CategoryWeightBalance;
use App\Models\Employee;
use App\Models\GoldScrap;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** إتلاف الذهب بواجهة V2: القائمة والإنشاء والعرض (الحساب والترحيل بالخادم كما هو). */
class GoldScrapsV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(): static
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'gs-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function setupBalances(): array
    {
        $wh = Warehouse::create(['name' => 'مستودع الوزن', 'code' => 'GWH', 'type' => 'inventory']);
        $c21 = ProductCategory::create(['name' => 'كسر 21', 'code_prefix' => 'G21', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        $c24 = ProductCategory::create(['name' => 'ذهب 24', 'code_prefix' => 'G24', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 24]);
        $b = CategoryWeightBalance::receive($c21->id, $wh->id, CurrentWorkspace::id(), 100, 24000, ['movement_type' => 'opening_in', 'moved_at' => now(), 'ref_no' => 'OP-1']);

        return [$b, $c24];
    }

    public function test_create_page_renders_balances_and_server_computes_on_store(): void
    {
        [$b, $c24] = $this->setupBalances();
        $this->v2()->get(route('gold-scraps.create'))->assertOk()->assertSee('data-scrap-form', false)->assertSee('كسر 21');

        $this->v2()->post(route('gold-scraps.store'), ['scrap_date' => now()->toDateString(), 'balance_id' => $b->id, 'target_category_id' => $c24->id, 'weight_g' => 24])->assertRedirect();
        $scrap = GoldScrap::firstOrFail();
        $this->assertEquals(21.0, (float) $scrap->target_weight_g);
        $this->assertEquals(3.0, (float) $scrap->karat_diff_g);
    }

    public function test_create_page_shows_message_without_target_category(): void
    {
        $this->v2()->get(route('gold-scraps.create'))->assertOk()->assertSee('لا يوجد تصنيف ذهب بالوزن بعيار 24');
    }

    public function test_index_and_show_render_results(): void
    {
        [$b, $c24] = $this->setupBalances();
        $this->v2()->post(route('gold-scraps.store'), ['scrap_date' => now()->toDateString(), 'balance_id' => $b->id, 'target_category_id' => $c24->id, 'weight_g' => 24]);
        $scrap = GoldScrap::firstOrFail();
        $this->v2()->get(route('gold-scraps.index'))->assertOk()->assertSee('data-url="'.route('gold-scraps.show', $scrap).'"', false)->assertSee($scrap->scrap_no)->assertSee('21.000');
        $this->v2()->get(route('gold-scraps.show', $scrap))->assertOk()->assertSee('gb-sum', false)->assertSee('3.000')->assertSee('21.000');
    }

    public function test_index_empty_state(): void
    {
        $this->v2()->get(route('gold-scraps.index'))->assertOk()->assertSee('لا توجد عمليات إتلاف بعد');
    }
}
