<?php

namespace Tests\Unit;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use App\Support\PrintDocumentTypes;
use Tests\TestCase;

class CustomerStatementPrintLayoutTest extends TestCase
{
    public function test_customer_statement_uses_dense_bilingual_a4_layout(): void
    {
        $setting = new Setting([
            'company_name' => 'شركة الاختبار',
            'company_name_en' => 'Test Company',
            'company_address' => 'الرياض',
            'company_address_en' => 'Riyadh',
            'tax_number' => '300000000000003',
        ]);

        $config = PrintTemplateController::defaultConfigFor('customer_statement');

        $html = view('print.report', [
            'title' => 'كشف حساب عميل',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [['label' => 'الفترة', 'value' => '2026-01-01 → 2026-12-31']],
            'columns' => [
                ['key' => 'date', 'label' => 'التاريخ'],
                ['key' => 'balance', 'label' => 'الرصيد'],
            ],
            'groups' => [[
                'title' => 'عميل تجريبي (1001)',
                'rows' => [['date' => '2026-08-26', 'balance' => '1,500.00']],
                'subtotal' => ['date' => 'الإجمالي / Total', 'balance' => '1,500.00'],
            ]],
            'totals' => [['label' => 'إجمالي الرصيد', 'value' => '1,500.00']],
            'notes' => null,
            'config' => $config,
            'setting' => $setting,
        ])->render();

        $this->assertStringContainsString('dense-report', $html);
        $this->assertStringContainsString('report-letterhead', $html);
        $this->assertStringContainsString('شركة الاختبار', $html);
        $this->assertStringContainsString('Test Company', $html);
        $this->assertStringContainsString('Customer Statement', $html);
        $this->assertStringContainsString('monochrome-table', $html);
        $this->assertStringContainsString('report-summary-row', $html);
        $this->assertStringContainsString('report-totals-row', $html);
        $this->assertStringContainsString('الإجمالي / Total', $html);
        $this->assertStringContainsString('background: #000 !important', $html);
        $this->assertStringContainsString('font-size: 7px', $html);
        $this->assertStringContainsString('size: A4;', $html);
        $this->assertTrue($config['report_bilingual_header']);
        $this->assertTrue($config['report_monochrome_table']);
        $this->assertSame(7, $config['table_font_size']);
    }

    public function test_every_report_type_uses_the_dense_bilingual_a4_layout_by_default(): void
    {
        foreach (array_keys(PrintDocumentTypes::ALL) as $type) {
            if (! PrintDocumentTypes::isReport($type)) {
                continue;
            }

            $config = PrintTemplateController::defaultConfigFor($type);

            $this->assertTrue($config['report_bilingual_header'], $type);
            $this->assertTrue($config['report_show_title_above_table'], $type);
            $this->assertTrue($config['report_monochrome_table'], $type);
            $this->assertNotSame('', $config['report_title_en'], $type);
            $this->assertSame('A4', $config['page_size'], $type);
            $this->assertSame(7, $config['table_font_size'], $type);
            $this->assertSame(7, $config['totals_font_size'], $type);
        }
    }

    public function test_legacy_report_templates_are_upgraded_to_the_new_layout(): void
    {
        $config = PrintTemplateController::mergeConfigFor('supplier_statement', [
            'report_monochrome_table' => false,
            'page_size' => 'Letter',
            'table_font_size' => 13,
        ]);

        $this->assertTrue($config['report_monochrome_table']);
        $this->assertSame('A4', $config['page_size']);
        $this->assertSame(7, $config['table_font_size']);
        $this->assertSame(1, $config['report_layout_version']);
    }
}
