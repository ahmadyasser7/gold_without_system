<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Shop;
use App\Models\ShopBranch;
use App\Models\ShopLease;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * المحلات والأفرع المؤجَّرة في الإدارة العامة: مخطط، عقد، دفعات — تسجيل فقط ولمالك الحساب فقط.
 */
class ShopsRentalTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $main;

    private Account $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->main = Workspace::create(['name' => 'الفرع الرئيسي', 'slug' => 'main-'.uniqid(), 'type' => 'main', 'is_active' => true]);
        $this->owner = Account::create(['name' => 'مالك', 'email' => 'o-'.uniqid().'@example.test', 'password' => 'password']);
        $this->owner->workspaces()->attach($this->main->id, ['is_owner' => true]);
        CurrentWorkspace::set($this->main);
    }

    private function asOwner(): self
    {
        return $this->actingAs($this->owner)->withSession(['current_workspace_id' => $this->main->id]);
    }

    private function shopWithBranches(): Shop
    {
        $shop = Shop::create(['name' => 'محل التجربة']);
        $shop->branches()->create(['name' => 'فرع 1', 'type' => 'owned', 'x' => 0, 'y' => 0, 'w' => 100, 'h' => 100]);
        $shop->branches()->create(['name' => 'فرع 2', 'type' => 'rented', 'x' => 100, 'y' => 0, 'w' => 100, 'h' => 100]);

        return $shop;
    }

    public function test_owner_can_create_a_shop_and_see_the_list(): void
    {
        $this->asOwner()->post(route('main.shops.store'), ['name' => 'محل الرياض', 'city' => 'الرياض'])
            ->assertRedirect();

        $shop = Shop::firstOrFail();
        $this->assertSame($this->main->id, (int) $shop->workspace_id);

        $this->asOwner()->get(route('main.shops.index'))->assertOk()->assertSee('محل الرياض');
        $this->asOwner()->get(route('main.shops.show', $shop))->assertOk();
    }

    public function test_plan_save_creates_updates_and_removes_branches_and_links_workspace_only_for_owned(): void
    {
        $shop = $this->shopWithBranches();
        [$one, $two] = $shop->branches()->get()->all();
        $sub = Workspace::create(['name' => 'قسم الجديد', 'slug' => 's-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $this->owner->workspaces()->attach($sub->id, ['is_owner' => true]);

        $this->asOwner()->putJson(route('main.shops.plan.update', $shop), ['branches' => [
            ['id' => $one->id, 'name' => 'الأول', 'type' => 'owned', 'x' => 0, 'y' => 0, 'w' => 120, 'h' => 100, 'linked_workspace_id' => $sub->id],
            ['id' => null, 'name' => 'الجديد', 'type' => 'rented', 'x' => 200, 'y' => 0, 'w' => 80, 'h' => 80, 'linked_workspace_id' => $sub->id],
        ]])->assertOk();

        $this->assertSame(2, $shop->branches()->count());
        $this->assertSame($sub->id, (int) $one->fresh()->linked_workspace_id);
        $this->assertSame('الأول', $one->fresh()->name);
        $this->assertNull(ShopBranch::where('name', 'الجديد')->first()->linked_workspace_id, 'rented branches are never linked');
        $this->assertNull(ShopBranch::find($two->id), 'removed from the drawing = deleted');
    }

    public function test_plan_save_rejects_a_workspace_the_account_does_not_own(): void
    {
        $shop = $this->shopWithBranches();
        $foreign = Workspace::create(['name' => 'غريبة', 'slug' => 'f-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $one = $shop->branches()->first();

        $this->asOwner()->putJson(route('main.shops.plan.update', $shop), ['branches' => [
            ['id' => $one->id, 'name' => 'x', 'type' => 'owned', 'x' => 0, 'y' => 0, 'w' => 50, 'h' => 50, 'linked_workspace_id' => $foreign->id],
        ]])->assertStatus(422);
    }

    public function test_lease_generates_a_monthly_schedule_and_payments_can_be_recorded_without_any_accounting(): void
    {
        $shop = $this->shopWithBranches();
        $rented = $shop->branches()->where('type', 'rented')->first();
        $entriesBefore = \App\Models\AccountingJournalEntry::count();

        $this->asOwner()->put(route('main.shops.branches.lease.update', [$shop, $rented]), [
            'tenant_name' => 'المستأجر', 'monthly_rent' => 5000, 'start_date' => '2026-01-01', 'end_date' => '2026-06-30', 'due_day' => 5,
        ])->assertRedirect();

        $lease = ShopLease::firstOrFail();
        $this->assertSame(6, $lease->payments()->count());
        $this->assertSame('2026-01-05', $lease->payments()->first()->due_date->toDateString());

        $payment = $lease->payments()->first();
        $this->asOwner()->patch(route('main.shops.payments.pay', [$shop, $rented, $payment]), ['paid_at' => '2026-01-06'])->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->status());

        // تعديل المدة: المسددة تبقى، وغير المسددة خارج المدة تُحذف
        $this->asOwner()->put(route('main.shops.branches.lease.update', [$shop, $rented]), [
            'tenant_name' => 'المستأجر', 'monthly_rent' => 6000, 'start_date' => '2026-01-01', 'end_date' => '2026-03-31', 'due_day' => 5,
        ])->assertRedirect();
        $this->assertSame(3, $lease->payments()->count());
        $this->assertSame('5000.00', $payment->fresh()->amount, 'paid payment keeps its amount');
        $this->assertSame('6000.00', $lease->payments()->reorder('due_date', 'desc')->first()->amount);

        $this->assertSame($entriesBefore, \App\Models\AccountingJournalEntry::count(), 'rent is recorded only, no journal entries');
    }

    public function test_lease_can_not_be_saved_for_an_owned_branch(): void
    {
        $shop = $this->shopWithBranches();
        $owned = $shop->branches()->where('type', 'owned')->first();

        $this->asOwner()->put(route('main.shops.branches.lease.update', [$shop, $owned]), [
            'tenant_name' => 'x', 'monthly_rent' => 100, 'start_date' => '2026-01-01', 'end_date' => '2026-02-01', 'due_day' => 1,
        ])->assertNotFound();
    }

    public function test_a_non_owner_member_of_main_is_refused(): void
    {
        $member = Account::create(['name' => 'عضو', 'email' => 'm-'.uniqid().'@example.test', 'password' => 'password']);
        $member->workspaces()->attach($this->main->id, ['is_owner' => false]);

        $this->actingAs($member)->withSession(['current_workspace_id' => $this->main->id])
            ->get(route('main.shops.index'))
            ->assertRedirect(route('workspaces.choose'));
    }

    public function test_shops_are_not_available_inside_a_sub_workspace(): void
    {
        $sub = Workspace::create(['name' => 'قسم', 'slug' => 'sb-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $this->owner->workspaces()->attach($sub->id, ['is_owner' => true]);
        \App\Models\Employee::factory()->create(['account_id' => $this->owner->id, 'is_admin' => true, 'workspace_id' => $sub->id]);

        $this->actingAs($this->owner)->withSession(['current_workspace_id' => $sub->id])
            ->get(route('main.shops.index'))
            ->assertNotFound();
    }
}
