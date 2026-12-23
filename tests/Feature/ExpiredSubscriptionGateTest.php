<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpiredSubscriptionGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_expired_subscription_redirects_every_page_to_the_expired_screen(): void
    {
        config(['subscription.expires_at' => now()->subDay()->toDateString(), 'subscription.contact_phone' => '0500000000']);

        $this->actingAsAdmin()->get(route('items.index'))->assertRedirect(route('subscription.expired'));

        $this->get(route('subscription.expired'))
            ->assertOk()
            ->assertSee('0500000000');
    }

    public function test_an_active_or_unset_subscription_is_not_blocked(): void
    {
        config(['subscription.expires_at' => null]);
        $this->actingAsAdmin()->get(route('items.index'))->assertOk();

        config(['subscription.expires_at' => now()->addMonth()->toDateString()]);
        $this->get(route('items.index'))->assertOk();

        // الشاشة بحد ذاتها ترجع للرئيسية إذا الاشتراك غير منتهٍ
        $this->get(route('subscription.expired'))->assertRedirect(route('dashboard'));
    }

    private function actingAsAdmin(): self
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'sub-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account);
    }
}
