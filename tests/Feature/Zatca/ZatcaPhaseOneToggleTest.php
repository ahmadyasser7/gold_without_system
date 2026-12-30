<?php

namespace Tests\Feature\Zatca;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Setting;
use App\Support\CurrentWorkspace;
use App\Support\DocumentPhaseOneQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحة زاتكا: المرحلة الأولى (رمز QR) والمرحلة الثانية (الربط) تبويبان منفصلان، ولكل واحدة تشغيلها المستقل. */
class ZatcaPhaseOneToggleTest extends TestCase
{
    use RefreshDatabase;

    private Account $dev;

    protected function setUp(): void
    {
        parent::setUp();

        $ws = CurrentWorkspace::get();
        $this->dev = Account::create(['name' => 'مطوّر', 'email' => 'zp1-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->dev->id, 'is_admin' => true]);
        $this->dev->workspaces()->attach($ws->id, ['is_owner' => true]);
        config(['zatca.settings_emails' => [strtolower($this->dev->email)]]);

        Setting::current()->update(['company_name' => 'شركة الأفق للذهب', 'tax_number' => '399999999900003']);
    }

    public function test_phase_one_is_on_by_default_and_prints_the_tlv_payload(): void
    {
        $this->assertTrue(Setting::current()->zatcaPhaseOneEnabled());
        $this->assertNotNull(DocumentPhaseOneQr::payload(CurrentWorkspace::id(), now(), 115, 15));
    }

    public function test_page_shows_two_separate_phase_tabs_with_independent_content(): void
    {
        $this->actingAs($this->dev);

        $one = $this->get(route('settings.zatca'))->assertOk()->getContent();
        $this->assertStringContainsString('data-testid="zatca-phase-tabs"', $one);
        $this->assertStringContainsString('data-testid="zatca-phase-one"', $one);
        $this->assertStringNotContainsString('id="zatca-onboard-form"', $one);

        $two = $this->get(route('settings.zatca', ['phase' => 2]))->assertOk()->getContent();
        $this->assertStringContainsString('id="zatca-onboard-form"', $two);
        $this->assertStringNotContainsString('data-testid="zatca-phase-one"', $two);
    }

    public function test_toggling_phase_one_off_stops_the_tlv_qr_without_touching_phase_two(): void
    {
        $this->actingAs($this->dev);

        $this->post(route('settings.zatca.phase-one.toggle'))->assertRedirect(route('settings.zatca', ['phase' => 1]));
        $this->assertFalse(Setting::current()->fresh()->zatcaPhaseOneEnabled());
        $this->assertNull(DocumentPhaseOneQr::payload(CurrentWorkspace::id(), now(), 115, 15));
        $this->assertDatabaseCount('workspace_zatca_settings', 0); // المرحلة الثانية لم تُمس

        $this->get(route('settings.zatca'))->assertSee('موقوفة — اضغط للتشغيل');

        $this->post(route('settings.zatca.phase-one.toggle'));
        $this->assertTrue(Setting::current()->fresh()->zatcaPhaseOneEnabled());
    }

    public function test_only_the_developer_account_can_toggle_phase_one(): void
    {
        $other = Account::create(['name' => 'مدير', 'email' => 'zp1o-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $other->id, 'is_admin' => true]);
        $other->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $this->actingAs($other)->post(route('settings.zatca.phase-one.toggle'))->assertForbidden();
        $this->assertTrue(Setting::current()->fresh()->zatcaPhaseOneEnabled());
    }
}
