<?php

namespace Tests\Unit;

use App\Http\Controllers\PrintTemplateController;
use App\Support\PrintDocumentTypes;
use PHPUnit\Framework\TestCase;

/** مقاس الورق الافتراضي لكل مستند: A5 (أفقي) للقائمة المعتمدة وA4 للبقية. */
class PrintDefaultPageSizeTest extends TestCase
{
    public function test_a5_documents_default_to_landscape_a5(): void
    {
        foreach (['sales_invoice', 'sales_return', 'purchase_invoice', 'quotation', 'offer_voucher', 'offer_return', 'customer_reservation'] as $type) {
            $config = PrintTemplateController::defaultConfigFor($type);
            $this->assertSame('A5_landscape', $config['page_size'], $type);
            $this->assertSame([210, 148], [$config['page_width'], $config['page_height']], $type);
        }
    }

    public function test_every_other_document_defaults_to_a4(): void
    {
        foreach (PrintDocumentTypes::ALL as $type => $meta) {
            if (in_array($type, PrintDocumentTypes::A5_TYPES, true) || PrintDocumentTypes::family($type) === 'vouchers') {
                continue;
            }
            $config = PrintTemplateController::defaultConfigFor($type);
            $this->assertSame('A4', $config['page_size'], $type);
            $this->assertSame([210, 297], [$config['page_width'], $config['page_height']], $type);
        }
    }

    public function test_a4_documents_that_were_preprinted_get_regular_margins(): void
    {
        $config = PrintTemplateController::defaultConfigFor('purchase_return');

        $this->assertSame('A4', $config['page_size']);
        $this->assertSame(14, $config['margin_top']);
    }

    public function test_document_type_decides_the_paper_even_when_the_saved_template_says_otherwise(): void
    {
        $saved = ['page_size' => 'A4', 'page_width' => 210, 'page_height' => 297, 'document_preprinted_top_space' => 24];
        $a5 = PrintTemplateController::mergeConfigFor('purchase_invoice', $saved);
        $this->assertSame([210, 148], [$a5['page_width'], $a5['page_height']]);

        $a4 = PrintTemplateController::mergeConfigFor('exhibition_sale_invoice', ['page_width' => 210, 'page_height' => 148, 'document_preprinted_top_space' => 24]);
        $this->assertSame([210, 297], [$a4['page_width'], $a4['page_height']]);

        $voucher = PrintTemplateController::mergeConfigFor('receipt_voucher', ['voucher_page_width' => 210, 'voucher_page_height' => 297]);
        $this->assertSame([210, 148], [$voucher['voucher_page_width'], $voucher['voucher_page_height']]);
    }

    public function test_reports_are_a4_portrait_unless_a4_landscape_was_saved_on_purpose(): void
    {
        $landscape = PrintTemplateController::mergeConfigFor('vat_report', ['report_layout_version' => 1, 'page_size' => 'A4', 'page_width' => 297, 'page_height' => 210]);
        $this->assertSame([297, 210], [$landscape['page_width'], $landscape['page_height']]);

        // قالب تقرير محفوظ بمقاس A5 (مثل ما ظهر في الميزانية العمومية) يُعاد إلى A4
        $a5 = PrintTemplateController::mergeConfigFor('balance_sheet_report', ['report_layout_version' => 1, 'page_size' => 'A5_landscape', 'page_width' => 210, 'page_height' => 148]);
        $this->assertSame([210, 297], [$a5['page_width'], $a5['page_height']]);
    }

    public function test_css_page_size_uses_standard_paper_names(): void
    {
        $this->assertSame('A4', PrintDocumentTypes::cssPageSize(210, 297));
        $this->assertSame('A4 landscape', PrintDocumentTypes::cssPageSize(297, 210));
        $this->assertSame('A5 landscape', PrintDocumentTypes::cssPageSize(210, 148));
        $this->assertSame('A5', PrintDocumentTypes::cssPageSize(148, 210));
        $this->assertSame('100mm 50mm', PrintDocumentTypes::cssPageSize(100, 50));
    }
}
