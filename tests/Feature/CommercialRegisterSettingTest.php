<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\PriceQuote;
use App\Models\Setting;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** خانة «السجل التجاري» في الإعدادات العامة وظهورها في المطبوعات. */
class CommercialRegisterSettingTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Account::create(['name' => 'مدير', 'email' => 'co-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
    }

    public function test_commercial_register_is_saved_from_general_settings_and_shown_in_the_form(): void
    {
        $this->actingAs($this->admin)->put(route('settings.general.update'), ['company_name' => 'شركة', 'commercial_register' => '7002654726'])->assertSessionHasNoErrors();

        $this->assertSame('7002654726', Setting::current()->commercial_register);
        $html = $this->actingAs($this->admin)->get(route('settings.general'))->assertOk()->getContent();
        $this->assertTrue(str_contains($html, 'name="commercial_register"') && str_contains($html, 'value="7002654726"'));
    }

    public function test_price_quote_print_header_shows_the_commercial_register(): void
    {
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع س.ت', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع س.ت')->firstOrFail());
        Setting::current()->update(['company_name' => 'شركة', 'commercial_register' => '7002654726']);
        $quote = PriceQuote::forceCreate(['quote_no' => 'PQ-0001', 'quote_date' => now()->toDateString(), 'walk_in_name' => 'عميل', 'subtotal' => 100, 'tax' => 15, 'total' => 115]);

        $html = $this->actingAs($this->admin)->get(route('price-quotes.print', $quote))->assertOk()->getContent();

        $this->assertTrue(str_contains($html, 'company-header') && str_contains($html, 'السجل التجاري') && str_contains($html, '7002654726'));
    }
}
