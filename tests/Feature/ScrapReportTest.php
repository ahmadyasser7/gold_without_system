<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\PurchaseVoucher;
use App\Models\PurchaseVoucherItem;
use App\Services\ScrapReportService;
use App\Support\CurrentWorkspace;
use App\Support\WorkspaceModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** وحدة «تقرير الكسر»: خاصة بـ«وزن بدون مخزون»، مطفأة افتراضيًا، وأرقامها من سندات الشراء. */
class ScrapReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $subKind): void
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'sc-'.str()->uuid().'@example.test', 'password' => 'password']);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a);
        $ws = current_workspace();
        $ws->forceFill(['type' => 'sub', 'sub_kind' => $subKind])->save();
        CurrentWorkspace::set($ws->fresh());
    }

    private function voucher(string $no, string $date, string $name, array $items): PurchaseVoucher
    {
        $v = PurchaseVoucher::forceCreate(['voucher_no' => $no, 'voucher_date' => $date, 'customer_type' => PurchaseVoucher::TYPE_CASH, 'customer_name' => $name, 'customer_id_number' => '10'.$no, 'share_token' => str()->random(32), 'share_pin' => '1234']);
        foreach ($items as $i => [$karat, $weight, $cost]) {
            PurchaseVoucherItem::forceCreate(['purchase_voucher_id' => $v->id, 'name' => 'كسر', 'karat' => $karat, 'weight_g' => $weight, 'cost' => $cost, 'sort_order' => $i]);
        }

        return $v;
    }

    public function test_not_offered_for_pieces_or_weight_workspaces_even_if_forced_on(): void
    {
        foreach (['pieces', 'weight'] as $kind) {
            $this->admin($kind);
            $ws = current_workspace();
            $ws->forceFill(['enabled_modules' => ['scrap_report' => true]])->save();
            CurrentWorkspace::set($ws->fresh());

            $this->assertFalse(WorkspaceModules::enabled('scrap_report'), $kind);
            $this->get(route('reports.scrap'))->assertNotFound();
            $this->get(route('settings.modules'))->assertOk()->assertDontSee('تقرير الكسر');
            $this->post(route('settings.modules.toggle', 'scrap_report'), ['on' => 1])->assertSessionHasErrors('module');
            $this->assertTrue(WorkspaceModules::printHidden('scrap_report'));
        }
    }

    public function test_no_stock_workspace_starts_off_and_admin_turns_it_on(): void
    {
        $this->admin('weight_no_stock');

        $this->get(route('reports.scrap'))->assertNotFound();
        $this->get(route('settings.modules'))->assertOk()->assertSee('تقرير الكسر');

        $this->post(route('settings.modules.toggle', 'scrap_report'), ['on' => 1])->assertSessionHasNoErrors();
        CurrentWorkspace::set(current_workspace()->fresh());
        $this->voucher('PV-1', '2026-12-20', 'بائع', [[21, 5, 1100]]);

        $this->get(route('reports.scrap'))->assertOk()->assertSee('PV-1')->assertSee('بائع');
        $this->assertStringContainsString(route('reports.scrap'), $this->get(route('settings.general'))->getContent());
        $this->get(route('reports.scrap.export'))->assertOk();
        $this->get(route('reports.scrap.print'))->assertOk()->assertSee('تقرير الكسر')->assertSee('PV-1');

        config(['ui.test_force_v2' => true]);
        $html = $this->get(route('reports.scrap'))->assertOk()->getContent();
        foreach (['الأصناف', 'حسب العيار', 'PV-1'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_scrap_figures_by_karat_and_filters(): void
    {
        $this->admin('weight_no_stock');
        $this->voucher('PV-1', '2026-12-20', 'أحمد', [[21, 10, 2100], [18, 4, 720]]);
        $this->voucher('PV-2', '2026-12-22', 'خالد', [[21, 5, 1100]]);
        $this->voucher('PV-3', '2026-12-25', 'سالم', [[24, 2, 600]])->delete(); // محذوف: لا يُحتسب

        $service = app(ScrapReportService::class);
        $data = $service->build([]);
        $s = $data['summary'];

        $this->assertSame(['PV-1', 'PV-1', 'PV-2'], $data['rows']->pluck('voucher_no')->all());
        $this->assertSame(2, $s['vouchers_count']);
        $this->assertSame(3, $s['items_count']);
        $this->assertSame(19.0, $s['weight_g']);
        $this->assertSame(16.125, $s['pure_g']); // 10×21/24 + 4×18/24 + 5×21/24 = 8.75 + 3 + 4.375
        $this->assertSame(3920.0, $s['amount']);
        $this->assertSame(206.32, $s['price_per_g']);
        $this->assertSame([
            21 => ['weight_g' => 15.0, 'amount' => 3200.0, 'price_per_g' => 213.33],
            18 => ['weight_g' => 4.0, 'amount' => 720.0, 'price_per_g' => 180.0],
        ], $s['by_karat']);
        $this->assertSame(210.0, $data['rows'][0]['price_per_g']);

        $this->assertSame(['PV-2'], $service->build(['date_from' => '2026-12-21'])['rows']->pluck('voucher_no')->all());
        $this->assertSame(4.0, $service->build(['karat' => 18])['summary']['weight_g']);
        $this->assertSame(['PV-2'], $service->build(['search' => 'خالد'])['rows']->pluck('voucher_no')->all());
        $this->assertSame([21, 18], $service->karats());
    }
}
