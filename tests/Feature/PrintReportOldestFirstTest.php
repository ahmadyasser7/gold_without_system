<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * طباعة ومعاينة كل التقارير: الصفوف من الأقدم إلى الأحدث مهما كان ترتيب المصدر.
 */
class PrintReportOldestFirstTest extends TestCase
{
    use RefreshDatabase;

    private function render(array $columns, array $rows): string
    {
        return view('print.report', [
            'title' => 'تقرير اختبار',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [],
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('weight_report_test', []),
            'setting' => Setting::current(),
        ])->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
    }

    public function test_rows_print_from_oldest_to_newest_for_iso_and_day_first_dates(): void
    {
        $columns = [['key' => 'no', 'label' => 'الرقم'], ['key' => 'date', 'label' => 'التاريخ']];

        $html = $this->render($columns, [
            ['no' => 'NEWEST-C', 'date' => '2026-10-27'],
            ['no' => 'MIDDLE-B', 'date' => '2026-09-05'],
            ['no' => 'OLDEST-A', 'date' => '2026-01-02'],
        ]);
        $this->assertLessThan(strpos($html, 'MIDDLE-B'), strpos($html, 'OLDEST-A'));
        $this->assertLessThan(strpos($html, 'NEWEST-C'), strpos($html, 'MIDDLE-B'));

        $html = $this->render($columns, [
            ['no' => 'NEWEST-C', 'date' => '27/10/2026'],
            ['no' => 'OLDEST-A', 'date' => '02/01/2026'],
            ['no' => 'MIDDLE-B', 'date' => '05/09/2026'],
        ]);
        $this->assertLessThan(strpos($html, 'MIDDLE-B'), strpos($html, 'OLDEST-A'));
        $this->assertLessThan(strpos($html, 'NEWEST-C'), strpos($html, 'MIDDLE-B'));
    }

    public function test_same_day_rows_keep_their_original_order_and_undated_groups_are_untouched(): void
    {
        $columns = [['key' => 'no', 'label' => 'الرقم'], ['key' => 'date', 'label' => 'التاريخ']];

        $html = $this->render($columns, [
            ['no' => 'SECOND-ONE', 'date' => '2026-05-01'],
            ['no' => 'FIRST-ONE', 'date' => '2026-04-01'],
            ['no' => 'SAME-DAY-X', 'date' => '2026-05-01'],
        ]);
        $this->assertLessThan(strpos($html, 'SECOND-ONE'), strpos($html, 'FIRST-ONE'));
        $this->assertLessThan(strpos($html, 'SAME-DAY-X'), strpos($html, 'SECOND-ONE'));

        $html = $this->render([['key' => 'no', 'label' => 'الرقم']], [['no' => 'ZZZ-LAST'], ['no' => 'AAA-FIRST']]);
        $this->assertLessThan(strpos($html, 'AAA-FIRST'), strpos($html, 'ZZZ-LAST'));
    }
}
