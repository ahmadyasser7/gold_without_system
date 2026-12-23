<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** عمولة المعرض وضريبتها في طباعة فاتورة البيع: مفتاح المصمم، وقاعدة مساحات «الوزن» (تظهر فقط مع قطعة مفردة مستعملة). */
class PrintSalesInvoiceCommissionTest extends TestCase
{
    use RefreshDatabase;

    private function html(array $config = [], bool $used = false): string
    {
        $document = app(PrintTemplateController::class)->sampleSalesInvoice();
        if ($used) {
            $line = $document->lines->first();
            $line->item_condition = 'used';
            $line->jewelryItem->cost = 100;
        }

        return view('print.sales-invoice', [
            'document' => $document,
            'config' => array_merge(PrintTemplateController::defaultConfigFor('sales_invoice'), $config),
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => null,
        ])->render();
    }

    private function weightWorkspace(): void
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
    }

    public function test_the_designer_switch_hides_commission_and_its_tax_and_keeps_the_totals(): void
    {
        $on = $this->html();
        $this->assertStringContainsString('عمولة المعرض', $on);
        $this->assertStringContainsString('ضريبة العمولة', $on);

        $off = $this->html(['show_commission_rows' => false]);
        $this->assertStringNotContainsString('عمولة المعرض', $off);
        $this->assertStringNotContainsString('ضريبة العمولة', $off);
        $this->assertStringContainsString('الإجمالي قبل الضريبة', $off);
        $this->assertStringContainsString('إجمالي الضريبة', $off);
        $this->assertStringContainsString('الإجمالي بعد الضريبة', $off);
        $this->assertStringContainsString('إجمالي الفاتورة: فقط', $off);
        $this->assertStringContainsString('no-commission', $off);
    }

    public function test_a_weight_workspace_hides_commission_for_new_pieces_and_shows_it_for_used_ones(): void
    {
        $this->weightWorkspace();

        $new = $this->html();
        $this->assertStringNotContainsString('عمولة المعرض', $new, 'قطعة جديدة: لا عمولة');
        $this->assertStringNotContainsString('ضريبة العمولة', $new);

        $used = $this->html([], true);
        $this->assertStringContainsString('عمولة المعرض', $used, 'قطعة مستعملة: تظهر العمولة');
        $this->assertStringContainsString('ضريبة العمولة', $used);

        // المفتاح يغلب: مستعملة لكن المصمم أخفاها
        $this->assertStringNotContainsString('عمولة المعرض', $this->html(['show_commission_rows' => false], true));
    }
}
