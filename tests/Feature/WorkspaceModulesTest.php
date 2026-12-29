<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use App\Support\WorkspaceModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** الوحدات: «وزن بدون مخزون» تبدأ بلا مشتريات/عروض/مخزون/معارض ويفعّلها مدير المساحة من الإعدادات › الوحدات. */
class WorkspaceModulesTest extends TestCase
{
    use RefreshDatabase;

    private function noStockAdmin(): Workspace
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'mod-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        $this->actingAs($account);
        config(['ui.test_force_v2' => true, 'workspaces.max_active_branches' => 10]); // مشاريع بحد مساحة واحدة
        $this->post(route('workspaces.store'), ['name' => 'فرع وزن', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        $ws = Workspace::where('name', 'فرع وزن')->firstOrFail();
        CurrentWorkspace::set($ws);

        return $ws;
    }

    public function test_defaults_keep_the_no_stock_hidden_set_and_price_quotes_native(): void
    {
        $this->noStockAdmin();

        $this->get(route('purchase-invoices.index'))->assertNotFound();
        $this->get(route('offer-vouchers.index'))->assertNotFound();
        $this->get(route('items.index'))->assertNotFound();
        $this->get(route('price-quotes.index'))->assertOk();
        $this->assertTrue(WorkspaceModules::enabled('price_quotes'));
        $this->assertFalse(WorkspaceModules::enabled('purchases'));
    }

    public function test_modules_page_works_in_the_modern_theme_without_switching_to_classic(): void
    {
        $ws = $this->noStockAdmin();
        config(['ui.test_force_v2' => false]);

        $html = $this->get(route('settings.modules'))->assertOk()->assertSee('المشتريات')->assertSee('تفعيل')->assertSee('أساسية')->getContent();
        $this->assertStringContainsString('data-testid="modules-list"', $html); // صفحة الثيم العصري لا الكلاسيكي
        $this->assertStringNotContainsString('gk-root', $html);
        $this->assertStringContainsString(route('settings.modules'), $this->get(route('settings.general'))->getContent()); // رابطها في قائمة الإعدادات

        $this->post(route('settings.modules.toggle', 'purchases'), ['on' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($ws->refresh()->enabled_modules['purchases']);
        $this->assertFalse(ui_v2());
    }

    public function test_enabling_purchases_enables_inventory_and_reveals_pages_numbering_print_and_features(): void
    {
        $ws = $this->noStockAdmin();

        $this->get(route('settings.modules'))->assertOk()->assertSee('المشتريات')->assertSee('تفعيل')->assertSee('أساسية');
        $this->post(route('settings.modules.toggle', 'purchases'), ['on' => 1])->assertSessionHasNoErrors();

        $ws->refresh();
        $this->assertTrue($ws->enabled_modules['purchases']);
        $this->assertTrue($ws->enabled_modules['inventory']);
        $this->get(route('purchase-invoices.index'))->assertOk();
        $this->get(route('items.index'))->assertOk();
        $this->get(route('offer-vouchers.index'))->assertNotFound();

        $numbering = $this->get(route('settings.numbering'))->assertOk()->getContent();
        $this->assertStringContainsString('فاتورة شراء', $numbering);
        $this->assertStringNotContainsString('سند عرض', $numbering);
        $this->assertFalse(\App\Support\PrintDocumentTypes::isNoStockIrrelevant('purchase_invoice'));
        $this->assertTrue(\App\Support\PrintDocumentTypes::isNoStockIrrelevant('offer_voucher'));
        $this->assertFalse(WorkspaceModules::featureHidden('purchase_posted_edit'));
        $this->assertTrue(WorkspaceModules::featureHidden('offer_posted_edit'));
    }

    public function test_cannot_disable_a_required_module_first_and_disabling_hides_pages_again(): void
    {
        $ws = $this->noStockAdmin();
        $this->post(route('settings.modules.toggle', 'purchases'), ['on' => 1]);

        $this->post(route('settings.modules.toggle', 'inventory'), ['on' => 0])->assertSessionHasErrors('module');
        $this->assertTrue($ws->refresh()->enabled_modules['inventory']);

        $this->post(route('settings.modules.toggle', 'purchases'), ['on' => 0])->assertSessionHasNoErrors();
        $this->post(route('settings.modules.toggle', 'inventory'), ['on' => 0])->assertSessionHasNoErrors();
        $this->get(route('purchase-invoices.index'))->assertNotFound();
        $this->get(route('items.index'))->assertNotFound();
    }

    public function test_native_module_cannot_be_toggled_and_regular_employees_are_forbidden(): void
    {
        $this->noStockAdmin();
        $this->post(route('settings.modules.toggle', 'price_quotes'), ['on' => 0])->assertSessionHasErrors('module');
        $this->get(route('price-quotes.index'))->assertOk();
    }

    public function test_non_admin_is_forbidden(): void
    {
        $ws = $this->noStockAdmin();
        $member = Account::create(['name' => 'موظف', 'email' => 'emp-'.str()->uuid().'@example.test', 'password' => 'password']);
        $member->workspaces()->attach($ws->id, ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $member->id, 'is_admin' => false]);
        $this->actingAs($member);
        $this->get(route('settings.modules'))->assertForbidden();
        $this->post(route('settings.modules.toggle', 'purchases'), ['on' => 1])->assertForbidden();
    }

    public function test_enabling_is_refused_when_the_chart_lacks_required_accounts(): void
    {
        $ws = $this->noStockAdmin();
        AccountingAccount::query()->where('code', '2201')->delete();

        $this->post(route('settings.modules.toggle', 'purchases'), ['on' => 1])->assertSessionHasErrors('module');
        $this->assertEmpty((array) $ws->refresh()->enabled_modules);
        $this->get(route('purchase-invoices.index'))->assertNotFound();
    }

    public function test_price_quotes_can_be_added_to_a_pieces_workspace(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'mod-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        $this->actingAs($account);
        config(['ui.test_force_v2' => true, 'workspaces.max_active_branches' => 10]);
        $this->post(route('workspaces.store'), ['name' => 'فرع قطع', 'sub_kind' => 'pieces', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع قطع')->firstOrFail());

        $this->get(route('price-quotes.index'))->assertNotFound();
        $this->get(route('purchase-invoices.index'))->assertOk();
        $this->post(route('settings.modules.toggle', 'price_quotes'), ['on' => 1])->assertSessionHasNoErrors();
        $this->get(route('price-quotes.index'))->assertOk();
        $this->assertFalse(\App\Support\PrintDocumentTypes::isNoStockIrrelevant('price_quote'));
    }

    public function test_every_module_can_be_enabled_on_a_default_chart_and_reveals_its_pages(): void
    {
        $ws = $this->noStockAdmin();
        foreach (['purchases', 'offers', 'reservations', 'exhibitions', 'ecommerce'] as $key) {
            $this->post(route('settings.modules.toggle', $key), ['on' => 1])->assertSessionHasNoErrors();
        }
        foreach (['purchase-invoices.index', 'offer-vouchers.index', 'quotations.index', 'customer-reservations.index', 'exhibitions.index', 'items.index', 'stocktakes.index'] as $route) {
            $this->assertFalse(\App\Support\NoStockWorkspace::blocks($route), $route);
        }
        $this->assertFalse(\App\Support\NoStockWorkspace::blocks('reports.exhibitions'));
        $this->assertSame(['inventory', 'purchases', 'offers', 'reservations', 'exhibitions', 'ecommerce'], array_keys(array_filter($ws->refresh()->enabled_modules)));

        // الصلاحيات: صفحات الوحدات المفعّلة تظهر بكتالوج صلاحيات الموظفين
        $pages = app(\App\Services\PagePermissionService::class)->pages($ws);
        $this->assertArrayHasKey('price_quotes', $pages);
    }
}
