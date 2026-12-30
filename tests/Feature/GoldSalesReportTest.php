<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Services\GoldSalesReportService;
use App\Support\CurrentWorkspace;
use App\Support\WorkspaceModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** وحدة «تقارير المبيعات»: خاصة بـ«وزن بدون مخزون»، مطفأة افتراضيًا، وحساباتها (الصفرية/المشغول/طرق الدفع). */
class GoldSalesReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $subKind): void
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'gs-'.str()->uuid().'@example.test', 'password' => 'password']);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a);
        $ws = current_workspace();
        $ws->forceFill(['type' => 'sub', 'sub_kind' => $subKind])->save();
        CurrentWorkspace::set($ws->fresh());
    }

    public function test_not_offered_at_all_for_pieces_or_weight_workspaces_even_if_forced_on(): void
    {
        foreach (['pieces', 'weight'] as $kind) {
            $this->admin($kind);
            $ws = current_workspace();
            $ws->forceFill(['enabled_modules' => ['sales_reports' => true]])->save();
            CurrentWorkspace::set($ws->fresh());

            $this->assertFalse(WorkspaceModules::enabled('sales_reports'), $kind);
            $this->get(route('reports.gold-sales'))->assertNotFound();
            $this->get(route('settings.modules'))->assertOk()->assertDontSee('تقارير المبيعات');
            $this->post(route('settings.modules.toggle', 'sales_reports'), ['on' => 1])->assertSessionHasErrors('module');
            $this->assertTrue(WorkspaceModules::printHidden('gold_sales_report'));
        }
    }

    public function test_no_stock_workspace_starts_off_and_admin_turns_it_on(): void
    {
        $this->admin('weight_no_stock');

        $this->get(route('reports.gold-sales'))->assertNotFound();
        $this->get(route('settings.modules'))->assertOk()->assertSee('تقارير المبيعات');

        $this->post(route('settings.modules.toggle', 'sales_reports'), ['on' => 1])->assertSessionHasNoErrors();
        CurrentWorkspace::set(current_workspace()->fresh());

        $this->get(route('reports.gold-sales'))->assertOk()->assertSee('مبيعات الصفرية');
        $this->assertStringContainsString(route('reports.gold-sales'), $this->get(route('settings.general'))->getContent()); // رابط بقائمة التقارير
        $this->get(route('reports.gold-sales.export'))->assertOk();
        $this->get(route('reports.gold-sales.print', ['tab' => 'payments']))->assertOk()->assertSee('نقد وشبكة وتحويل');

        // الثيم الكلاسيكي: نفس التقرير بالإطار الموحّد بثلاثة تبويبات
        config(['ui.test_force_v2' => true]);
        $html = $this->get(route('reports.gold-sales'))->assertOk()->getContent();
        foreach (['مبيعات الصفرية', 'مبيعات المشغول', 'نقد وشبكة وتحويل'] as $tab) {
            $this->assertStringContainsString($tab, $html);
        }
    }

    public function test_zero_rated_worked_and_payment_figures(): void
    {
        $this->admin('weight_no_stock');
        $g24 = ProductCategory::create(['name' => 'سبائك 24', 'code_prefix' => 'G24', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 24]);
        $g21 = ProductCategory::create(['name' => 'عيار 21', 'code_prefix' => 'G21', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        $day = '2026-12-20 10:00:00';
        $line = fn (SalesInvoice $i, ProductCategory $c, float $w, float $total, float $tax) => SalesInvoiceLine::forceCreate([
            'sales_invoice_id' => $i->id, 'line_type' => 'weight_pool', 'product_category_id' => $c->id, 'qty' => 1, 'weight_g' => $w,
            'unit_price' => $total, 'line_total' => $total, 'line_tax' => $tax, 'tax_mode' => $tax > 0 ? 'inclusive' : 'none',
        ]);

        // فاتورة مختلطة نقدًا: 24 (2جم، 800 بلا ضريبة) + 21 (3جم، 1150 شاملة 150)
        $i1 = SalesInvoice::forceCreate(['invoice_no' => 'SI-1', 'walk_in_name' => 'أ', 'status' => 'posted', 'tax_mode' => 'mixed', 'subtotal' => 1800, 'tax' => 150, 'total' => 1950, 'payment_method' => 'cash', 'posted_at' => $day]);
        $line($i1, $g24, 2, 800, 0);
        $mixed21 = $line($i1, $g21, 3, 1150, 150);
        // مشغول بدفع مقسّم شبكة + تحويل
        $i2 = SalesInvoice::forceCreate(['invoice_no' => 'SI-2', 'walk_in_name' => 'ب', 'status' => 'posted', 'tax_mode' => 'inclusive', 'subtotal' => 500, 'tax' => 75, 'total' => 575, 'payment_method' => 'card', 'posted_at' => $day,
            'payment_allocations' => [['method' => 'card', 'amount' => 300], ['method' => 'transfer', 'amount' => 275]]]);
        $line($i2, $g21, 1, 575, 75);
        // صفري آجل بعربون 100
        $i3 = SalesInvoice::forceCreate(['invoice_no' => 'SI-3', 'walk_in_name' => 'ج', 'status' => 'posted', 'tax_mode' => 'none', 'subtotal' => 400, 'tax' => 0, 'total' => 400, 'deposit_applied' => 100, 'posted_at' => $day]);
        $line($i3, $g24, 1, 400, 0);
        // ملغاة: لا تُحتسب
        $i4 = SalesInvoice::forceCreate(['invoice_no' => 'SI-4', 'walk_in_name' => 'د', 'status' => 'canceled', 'tax_mode' => 'none', 'subtotal' => 9999, 'tax' => 0, 'total' => 9999, 'payment_method' => 'cash', 'posted_at' => $day]);
        $line($i4, $g24, 9, 9999, 0);
        // مرتجع مرحّل 1جم من سطر 21 في الفاتورة المختلطة (ثلث السطر)
        $ret = SalesReturn::forceCreate(['return_no' => 'SR-1', 'sales_invoice_id' => $i1->id, 'return_date' => '2026-12-21', 'status' => 'posted', 'posted_at' => '2026-12-21 10:00:00']);
        SalesReturnLine::forceCreate(['sales_return_id' => $ret->id, 'sales_invoice_line_id' => $mixed21->id, 'line_type' => 'weight_pool', 'weight_g_returned' => 1]);

        $data = app(GoldSalesReportService::class)->build([]);

        $zero = $data['zero']['summary'];
        $this->assertSame(['SI-1', 'SI-3'], $data['zero']['rows']->pluck('invoice_no')->all());
        $this->assertSame(3.0, $zero['weight_g']);
        $this->assertSame(1200.0, $zero['sales_value']);
        $this->assertSame(0.0, $zero['vat']);
        $this->assertSame(0.0, $zero['returned_value']); // المرتجع من سطر 21 لا يمسّ الصفرية

        $worked = $data['worked']['summary'];
        $this->assertSame(['SI-1', 'SI-2'], $data['worked']['rows']->pluck('invoice_no')->all());
        $this->assertSame(4.0, $worked['weight_g']);
        $this->assertSame(1500.0, $worked['sales_value']);
        $this->assertSame(225.0, $worked['vat']);
        $this->assertSame(333.33, $worked['returned_value']);
        $this->assertSame(50.0, $worked['returned_vat']);
        $this->assertSame(1166.67, $worked['net_sales']);
        $this->assertSame(175.0, $worked['net_vat']);
        $this->assertSame([21 => ['weight_g' => 4.0, 'value' => 1500.0]], $worked['by_karat']);

        $pay = $data['payments']['summary'];
        $this->assertSame(3, $pay['invoices_count']);
        $this->assertSame(1950.0, $pay['cash']);
        $this->assertSame(300.0, $pay['card']);
        $this->assertSame(275.0, $pay['transfer']);
        $this->assertSame(300.0, $pay['credit']);
        $this->assertSame(100.0, $pay['deposit']);
        $this->assertSame(['نقدًا', 'مختلط', 'آجل'], $data['payments']['rows']->pluck('method')->all());
    }
}
