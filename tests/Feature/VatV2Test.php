<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** تقارير ضريبة القيمة المضافة بواجهة V2. */
class VatV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_vat_pages_render_in_v2(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'vt-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        foreach (['reports.vat' => 'تقرير ضريبة القيمة المضافة', 'reports.vat-sales-detail' => 'كشف ضريبة المبيعات التفصيلي', 'reports.vat-purchases-detail' => 'كشف ضريبة المشتريات التفصيلي'] as $route => $title) {
            $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2')->get(route($route, ['date_from' => '2026-01-01']))
                ->assertOk()->assertSee('gk-root', false)->assertSee($title);
        }
    }
}
