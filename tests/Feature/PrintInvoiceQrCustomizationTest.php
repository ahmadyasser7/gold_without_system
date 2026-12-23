<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use ReflectionMethod;
use Tests\TestCase;

class PrintInvoiceQrCustomizationTest extends TestCase
{
    public function test_all_invoice_types_receive_qr_size_and_position_defaults(): void
    {
        foreach (['sales_invoice', 'sales_return', 'purchase_invoice', 'purchase_return', 'offer_voucher', 'offer_return', 'quotation', 'quotation_return'] as $type) {
            $config = PrintTemplateController::defaultConfigFor($type);

            // فاتورة البيع بمقاس الباركود الموحّد (15 مم)، وبقية المستندات 28.
            $this->assertSame($type === 'sales_invoice' ? 15 : 28, $config['qr_size'], $type);
            $this->assertSame('left', $config['qr_position'], $type);
        }
    }

    public function test_sales_invoice_applies_custom_qr_size_and_right_position(): void
    {
        $config = PrintTemplateController::defaultConfigFor('sales_invoice');
        $config['qr_size'] = 18;
        $config['qr_position'] = 'right';

        $html = view('print.sales-invoice', [
            'document' => app(PrintTemplateController::class)->sampleSalesInvoice(),
            'config' => $config,
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => 'data:image/svg+xml;base64,dGVzdA==',
        ])->render();

        $this->assertStringContainsString('grid-template-columns: 52mm minmax(0, 1fr) 18mm', $html);
        $this->assertStringContainsString('.qr-panel { grid-column: 3;', $html);
        $this->assertStringContainsString('width: 18mm; height: 18mm;', $html);
    }

    public function test_reference_invoice_applies_custom_qr_size_and_center_position(): void
    {
        $controller = app(PrintTemplateController::class);
        $sampleGeneric = new ReflectionMethod($controller, 'sampleGeneric');
        [$summary, $lines] = $sampleGeneric->invoke($controller, 'purchase_invoice');
        $config = PrintTemplateController::defaultConfigFor('purchase_invoice');
        $config['qr_size'] = 16;
        $config['qr_position'] = 'center';

        $html = view('print.purchase-invoice', [
            'summary' => $summary,
            'lines' => $lines,
            'config' => $config,
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => 'data:image/svg+xml;base64,dGVzdA==',
            'title' => 'فاتورة شراء',
        ])->render();

        $this->assertStringContainsString('grid-template-columns: 75mm 16mm minmax(0, 1fr)', $html);
        $this->assertStringContainsString('.qr-panel { grid-column: 2;', $html);
        $this->assertStringContainsString('width: 16mm; height: 16mm;', $html);
    }

    public function test_sales_return_applies_custom_qr_size_and_left_position(): void
    {
        $controller = app(PrintTemplateController::class);
        $sampleGeneric = new ReflectionMethod($controller, 'sampleGeneric');
        [$summary, $lines] = $sampleGeneric->invoke($controller, 'sales_return');
        $config = PrintTemplateController::defaultConfigFor('sales_return');
        $config['show_qr_code'] = true;
        $config['qr_size'] = 14;
        $config['qr_position'] = 'left';

        $html = view('print.sales-return', [
            'summary' => $summary,
            'lines' => $lines,
            'config' => $config,
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => 'data:image/svg+xml;base64,dGVzdA==',
            'title' => 'مرتجع البيع',
        ])->render();

        $this->assertStringContainsString('flex-row-reverse', $html);
        $this->assertStringContainsString('width: 14mm; height: 14mm;', $html);
    }
}
