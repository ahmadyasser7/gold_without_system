<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * تقارير القائمة العلوية: كلها تفتح لموظف يملك صلاحية «التقارير»، وتُمنع عمن لا يملكها،
 * وتقرير سندات العرض له صلاحية مستقلة.
 */
class ReportsEmployeeAccessTest extends TestCase
{
    use RefreshDatabase;

    /** كل تقارير قائمة «التقارير» في التنقل ما عدا أنماط الزبائن النقديين (صلاحية مستقلة). */
    private const MENU_REPORTS = [
        'reports.consignment',
        'reports.purchases',
        'reports.sales-profit',
        'reports.inventory',
        'reports.offer-vouchers',
        'reports.daily-closing.index',
        'reports.aging',
        'reports.exhibitions',
        'reports.commissions',
        'reports.gold-weight',
        'reports.vat',
        'reports.vat-sales-detail',
        'reports.vat-purchases-detail',
        'reports.daily-position',
    ];

    public function test_every_menu_report_opens_for_an_employee_with_the_reports_permission(): void
    {
        $this->actingAsEmployee(['reports' => ['view'], 'reports_offer_vouchers' => ['view']]);

        foreach (self::MENU_REPORTS as $route) {
            $status = $this->get(route($route))->getStatusCode();
            $this->assertSame(200, $status, "{$route} should open (got {$status})");
        }
    }

    public function test_every_menu_report_is_denied_without_any_permission(): void
    {
        $this->actingAsEmployee([]);

        foreach (self::MENU_REPORTS as $route) {
            $status = $this->get(route($route))->getStatusCode();
            $this->assertSame(403, $status, "{$route} should be denied (got {$status})");
        }
    }

    public function test_the_offer_vouchers_report_needs_its_own_permission(): void
    {
        $this->actingAsEmployee(['reports' => ['view']]);

        $this->assertSame(403, $this->get(route('reports.offer-vouchers'))->getStatusCode());
        $this->assertSame(200, $this->get(route('reports.purchases'))->getStatusCode());
    }

    public function test_the_nav_lists_only_the_reports_the_employee_can_open(): void
    {
        $html = $this->actingAsEmployee(['reports' => ['view']])->get(route('dashboard'))->getContent();

        $this->assertTrue(str_contains($html, 'href="'.route('reports.purchases').'"'));
        $this->assertFalse(str_contains($html, 'href="'.route('reports.offer-vouchers').'"'), 'offer vouchers report must be hidden');
        $this->assertFalse(str_contains($html, 'href="'.route('reports.walk-in-patterns').'"'), 'walk-in report must be hidden');
    }

    /**
     * @param  array<string, list<string>>  $grants  page_key => actions
     */
    private function actingAsEmployee(array $grants): self
    {
        $account = Account::create([
            'name' => 'موظف', 'email' => 'rep-'.str()->uuid().'@example.test', 'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);

        foreach ($grants as $pageKey => $actions) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => $pageKey, 'actions' => $actions]);
        }

        return $this->actingAs($account);
    }
}
