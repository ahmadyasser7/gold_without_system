<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** تحية الرئيسية عامة في كل المساحات: لا اسم موظف ولا اسم منشأة. */
class DashboardGreetingTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_is_greeted_generically_without_name(): void
    {
        $this->actingAsEmployee('رياض صالح المصري', isAdmin: false)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('أهلًا بك في النظام')
            ->assertDontSee('رياض صالح المصري')
            ->assertDontSee('أهلًا،');
    }

    public function test_admin_is_greeted_generically_too(): void
    {
        $this->actingAsEmployee('مدير المساحة', isAdmin: true)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('أهلًا بك في النظام')
            ->assertDontSee('أهلًا،');
    }

    private function actingAsEmployee(string $name, bool $isAdmin): self
    {
        $account = Account::create([
            'name' => $name, 'email' => 'greet-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => $isAdmin,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => $isAdmin]);
        Employee::factory()->create(['account_id' => $account->id, 'name' => $name, 'is_admin' => $isAdmin]);

        return $this->actingAs($account);
    }
}
