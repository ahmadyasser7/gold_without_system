<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\ProductCategory;
use App\Models\Workspace;
use App\Services\PagePermissionService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/** موظف «بائع» بصلاحيات محدودة في مساحة «وزن بدون مخزون»: كل رابط يظهر له يجب أن يكون مسموحًا له. */
class SellerHiddenLinksTest extends TestCase
{
    use RefreshDatabase;

    private Employee $seller;

    private Account $sellerAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Account::create(['name' => 'مدير', 'email' => 'co-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $admin->id, 'is_admin' => true]);
        $admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($admin)
            ->post(route('workspaces.store'), ['name' => 'فرع البائع', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع البائع')->firstOrFail());
        ProductCategory::create(['name' => 'عيار 21', 'code_prefix' => 'SL', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);

        $this->sellerAccount = Account::create(['name' => 'البائع', 'email' => 'seller-'.str()->uuid().'@example.test', 'password' => 'password']);
        $this->sellerAccount->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $this->seller = Employee::factory()->create(['account_id' => $this->sellerAccount->id, 'is_admin' => false]);
        foreach (['sales_invoices' => ['view', 'create'], 'sales_returns' => ['view', 'create'], 'reports_daily_activity' => ['view']] as $key => $actions) {
            EmployeePagePermission::create(['employee_id' => $this->seller->id, 'page_key' => $key, 'actions' => $actions]);
        }
    }

    /** @return list<string> أسماء الراوتات لكل رابط GET داخلي في الصفحة لا يملكه الموظف. */
    private function forbiddenLinks(string $html): array
    {
        $permissions = app(PagePermissionService::class);
        preg_match_all('/<a\b[^>]*\shref="([^"#][^"]*)"/i', $html, $m);
        $bad = [];

        foreach (array_unique($m[1]) as $href) {
            $path = parse_url(html_entity_decode($href), PHP_URL_PATH);
            if (! $path || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
                continue;
            }
            if (str_contains($href, '://') && ! str_starts_with($href, 'http://localhost')) {
                continue;
            }
            try {
                $name = app('router')->getRoutes()->match(Request::create($path, 'GET'))->getName();
            } catch (\Throwable) {
                continue;
            }
            if ($name && ! $permissions->canAccessRoute($this->seller, $name)) {
                $bad[] = $name;
            }
        }

        return array_values(array_unique($bad));
    }

    public function test_pages_show_the_seller_no_link_to_a_page_he_cannot_open(): void
    {
        $this->actingAs($this->sellerAccount);

        foreach (['dashboard', 'sales-invoices.index', 'sales-invoices.create', 'sales-returns.index', 'sales-returns.create', 'reports.daily-activity'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $this->assertSame([], $this->forbiddenLinks($html), 'forbidden links on '.$route);
        }
    }
}
