<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * بطاقات الرئيسية (قيمة المخزون، مبيعات اليوم، أرصدة الصناديق) لا تظهر إلا لمن يملك عرض صفحتها.
 */
class DashboardTilePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_employee_without_grants_sees_no_financial_tiles(): void
    {
        $this->actingAsEmployee(isAdmin: false)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('قيمة المخزون (بالتكلفة)')
            ->assertDontSee('مبيعات اليوم')
            ->assertDontSee('رصيد الصناديق');
    }

    public function test_an_admin_sees_the_tiles(): void
    {
        $this->actingAsEmployee(isAdmin: true)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('قيمة المخزون (بالتكلفة)')
            ->assertSee('مبيعات اليوم')
            ->assertSee('رصيد الصناديق');
    }

    private function actingAsEmployee(bool $isAdmin): self
    {
        $account = Account::create([
            'name' => 'مستخدم', 'email' => 'dash-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => $isAdmin,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => $isAdmin]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $isAdmin]);

        return $this->actingAs($account);
    }
}
