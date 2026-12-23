<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use App\Support\DatePickerContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * منتقي التواريخ: السيرفر يمرّر حدود السنة المالية الحالية على <html data-dp-fiscal> ليظهر اختصار
 * «السنة المالية» في نوافذ اختيار المدى؛ وغيابها (لا سنة مفتوحة) لا يكسر الصفحة.
 */
class DatePickerContextTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'dp-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function fiscalYear(string $status, string $from, string $to): void
    {
        DB::table('accounting_fiscal_years')->insert([
            'workspace_id' => CurrentWorkspace::id(), 'name' => substr($from, 0, 4), 'starts_on' => $from, 'ends_on' => $to,
            'status' => $status, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Cache::forget('dp-fiscal-'.CurrentWorkspace::id());
    }

    public function test_layout_exposes_the_open_fiscal_year_to_the_date_picker(): void
    {
        $this->fiscalYear('open', '2026-01-01', '2026-12-31');

        $this->assertSame('2026-01-01|2026-12-31', DatePickerContext::fiscalRange());

        $html = $this->actingAs($this->admin())->get(route('reports.sales-profit'))->assertOk()->getContent();
        $this->assertStringContainsString('data-dp-fiscal="2026-01-01|2026-12-31"', $html);
    }

    public function test_closed_or_missing_fiscal_year_adds_no_attribute(): void
    {
        $this->assertNull(DatePickerContext::fiscalRange());

        Cache::forget('dp-fiscal-'.CurrentWorkspace::id());
        $this->fiscalYear('closed', '2025-01-01', '2025-12-31');

        $this->assertNull(DatePickerContext::fiscalRange());
        $html = $this->actingAs($this->admin())->get(route('reports.sales-profit'))->assertOk()->getContent();
        $this->assertStringNotContainsString('data-dp-fiscal', $html);
    }

    public function test_latest_open_year_starting_by_today_wins_over_a_future_one(): void
    {
        $this->fiscalYear('open', '2026-01-01', '2026-12-31');
        $this->fiscalYear('open', now()->addYears(2)->format('Y').'-01-01', now()->addYears(2)->format('Y').'-12-31');

        $this->assertSame('2026-01-01|2026-12-31', DatePickerContext::fiscalRange());
    }

    public function test_pages_ship_the_date_picker_bundle_and_keep_native_date_inputs_for_the_server(): void
    {
        $html = $this->actingAs($this->admin())->get(route('reports.sales-profit'))->assertOk()->getContent();

        // الحقول تبقى input[type=date] بأسمائها (المنتقي يحسّنها بالمتصفح)؛ لا حقل بديل يحمل name
        $this->assertMatchesRegularExpression('/<input[^>]*type="date"[^>]*name="date_from"|<input[^>]*name="date_from"[^>]*type="date"/', $html);
        $this->assertStringNotContainsString('class="dp-text"', $html);
    }
}
