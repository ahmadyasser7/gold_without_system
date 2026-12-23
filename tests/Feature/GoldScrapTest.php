<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CategoryWeightBalance;
use App\Models\CategoryWeightMovement;
use App\Models\Employee;
use App\Models\GoldScrap;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * إتلاف الذهب (مساحة «وزن»): تحويل من عيار أقل إلى 24 بحساب فرق العيار تلقائيًا، خصمًا من المصدر
 * وإضافة لرصيد 24 بالمستودع نفسه مع انتقال التكلفة كاملة.
 */
class GoldScrapTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private ProductCategory $k18;

    private ProductCategory $k24;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warehouse = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory']);
        $this->k18 = ProductCategory::create(['name' => 'ذهب 18', 'code_prefix' => 'G18', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18]);
        $this->k24 = ProductCategory::create(['name' => 'ذهب 24', 'code_prefix' => 'G24', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 24]);
    }

    private function admin(): Account
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'gs-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function makeWeightKind(): void
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
    }

    private function stock(ProductCategory $category, float $grams, float $cost): CategoryWeightBalance
    {
        return CategoryWeightBalance::receive($category->id, $this->warehouse->id, CurrentWorkspace::id(), $grams, $cost, [
            'movement_type' => 'opening_in', 'moved_at' => now(),
        ]);
    }

    public function test_scrapping_18k_converts_to_24k_with_karat_difference_and_moves_cost(): void
    {
        $this->makeWeightKind();
        $source = $this->stock($this->k18, 100, 6000);

        $this->actingAs($this->admin())->post(route('gold-scraps.store'), [
            'scrap_date' => now()->toDateString(),
            'balance_id' => $source->id,
            'target_category_id' => $this->k24->id,
            'weight_g' => 40,
        ])->assertSessionHasNoErrors()->assertRedirect();

        // 40 جم عيار 18 = 30 جم عيار 24، والفرق 10 جم
        $scrap = GoldScrap::firstOrFail();
        $this->assertEqualsWithDelta(30, (float) $scrap->target_weight_g, 0.001);
        $this->assertEqualsWithDelta(10, (float) $scrap->karat_diff_g, 0.001);
        $this->assertEqualsWithDelta(2400, (float) $scrap->cost_amount, 0.01);

        $src = CategoryWeightBalance::where('product_category_id', $this->k18->id)->firstOrFail();
        $this->assertEqualsWithDelta(60, (float) $src->weight_grams, 0.001);
        $this->assertEqualsWithDelta(3600, (float) $src->total_cost, 0.01);

        $dst = CategoryWeightBalance::where('product_category_id', $this->k24->id)->firstOrFail();
        $this->assertEqualsWithDelta(30, (float) $dst->weight_grams, 0.001);
        $this->assertEqualsWithDelta(2400, (float) $dst->total_cost, 0.01);

        $this->assertSame(1, CategoryWeightMovement::where('movement_type', 'scrap_out')->count());
        $this->assertSame(1, CategoryWeightMovement::where('movement_type', 'scrap_in')->count());
    }

    public function test_negative_manufacturing_fee_is_rejected(): void
    {
        $this->makeWeightKind();
        $source = $this->stock($this->k18, 100, 6000);

        $this->actingAs($this->admin())->post(route('gold-scraps.store'), [
            'scrap_date' => now()->toDateString(), 'balance_id' => $source->id,
            'target_category_id' => $this->k24->id, 'weight_g' => 10, 'manufacturing_fee' => -5,
        ])->assertSessionHasErrors('manufacturing_fee');

        $this->assertSame(0, GoldScrap::count());
    }

    public function test_21k_uses_its_own_factor(): void
    {
        $this->assertEqualsWithDelta(87.5, GoldScrap::pureWeight(100, 21), 0.0001);
        $this->assertEqualsWithDelta(91.667, GoldScrap::pureWeight(100, 22), 0.0001);
    }

    public function test_cannot_scrap_more_than_the_available_balance(): void
    {
        $this->makeWeightKind();
        $source = $this->stock($this->k18, 10, 600);

        $this->actingAs($this->admin())->post(route('gold-scraps.store'), [
            'scrap_date' => now()->toDateString(),
            'balance_id' => $source->id,
            'target_category_id' => $this->k24->id,
            'weight_g' => 25,
        ])->assertSessionHasErrors();

        $this->assertSame(0, GoldScrap::count());
        $this->assertEqualsWithDelta(10, (float) CategoryWeightBalance::findOrFail($source->id)->weight_grams, 0.001);
    }

    public function test_24k_cannot_be_the_source_and_target_must_be_24k(): void
    {
        $this->makeWeightKind();
        $source = $this->stock($this->k24, 50, 4000);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('gold-scraps.store'), [
            'scrap_date' => now()->toDateString(), 'balance_id' => $source->id,
            'target_category_id' => $this->k24->id, 'weight_g' => 5,
        ])->assertSessionHasErrors('balance_id');

        $k18Balance = $this->stock($this->k18, 50, 3000);
        $this->actingAs($admin)->post(route('gold-scraps.store'), [
            'scrap_date' => now()->toDateString(), 'balance_id' => $k18Balance->id,
            'target_category_id' => $this->k18->id, 'weight_g' => 5,
        ])->assertSessionHasErrors('target_category_id');

        $this->assertSame(0, GoldScrap::count());
    }

    public function test_page_is_available_only_in_weight_workspaces(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('gold-scraps.index'))->assertNotFound();

        $this->makeWeightKind();
        $this->actingAs($admin)->get(route('gold-scraps.index'))->assertOk()->assertSee('إتلاف الذهب');
        $this->actingAs($admin)->get(route('gold-scraps.create'))->assertOk();
    }
}
