<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use Tests\TestCase;

class PrintSalesInvoiceTemplateTest extends TestCase
{
    public function test_sales_invoice_defaults_to_preprinted_a5_landscape_layout(): void
    {
        $config = PrintTemplateController::defaultConfigFor('sales_invoice');

        $this->assertSame('A5_landscape', $config['page_size']);
        $this->assertSame(210, $config['page_width']);
        $this->assertSame(148, $config['page_height']);
        $this->assertFalse($config['show_logo']);
        $this->assertTrue($config['show_qr_code']);
        $this->assertSame(3, $config['sales_customer_table_gap']);
        $this->assertSame('فاتورة بيع مبسطة', $config['document_title']);
        $this->assertSame(15, $config['qr_size']);   // مقاس الباركود الموحّد (قسم الجديد طيبة)
    }

    public function test_sales_invoice_reference_layout_renders_required_sections(): void
    {
        $controller = app(PrintTemplateController::class);
        $document = $controller->sampleSalesInvoice();
        $config = PrintTemplateController::defaultConfigFor('sales_invoice');
        $setting = new Setting([
            'company_name' => config('app.name'),
            'tax_number' => '300036008700003',
            'currency' => 'ر.س',
        ]);

        $html = view('print.sales-invoice', [
            'document' => $document,
            'config' => $config,
            'setting' => $setting,
            'qrDataUri' => null,
        ])->render();

        $this->assertStringContainsString('مساحة الشعار والعنوان المطبوعين مسبقًا', $html);
        $this->assertStringContainsString('فاتورة بيع مبسطة', $html);
        // الوزن والعيار والمتغيرات أعمدة مستقلة بدل عمود "مواصفات القطعة"
        $this->assertStringNotContainsString('مواصفات القطعة', $html);
        foreach (['<th>الوزن</th>', '<th>العيار</th>', 'variant-head">الماس', '6.50</td>', '21</td>', '0.52</td>'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringContainsString('إجمالي الضريبة', $html);
        $this->assertStringContainsString('بواسطة:', $html);
        $this->assertStringContainsString('grid-template-columns: 15mm minmax(0, 1fr) 52mm', $html);
        $this->assertStringContainsString('html, body { width: auto; min-height: 0;', $html);
        $this->assertStringContainsString('.print-sheet { width: 100%; min-height: 0;', $html);
    }

    public function test_sales_invoice_uses_the_custom_print_title(): void
    {
        $config = PrintTemplateController::defaultConfigFor('sales_invoice');
        $config['document_title'] = 'فاتورة مبيعات خاصة';

        $html = view('print.sales-invoice', [
            'document' => app(PrintTemplateController::class)->sampleSalesInvoice(),
            'config' => $config,
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => null,
        ])->render();

        $this->assertStringContainsString('<h1 class="invoice-title">فاتورة مبيعات خاصة</h1>', $html);
        $this->assertStringNotContainsString('<h1 class="invoice-title">فاتورة بيع مبسطة</h1>', $html);
    }

    public function test_sales_invoice_prints_used_item_margin_and_its_tax_as_exhibition_commission(): void
    {
        $document = app(PrintTemplateController::class)->sampleSalesInvoice();
        $usedLine = $document->lines->first();
        $usedLine->item_condition = 'used';
        $usedLine->line_tax = 30;
        $usedLine->jewelryItem->cost = 2800;

        $html = view('print.sales-invoice', [
            'document' => $document,
            'config' => PrintTemplateController::defaultConfigFor('sales_invoice'),
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => null,
        ])->render();

        $this->assertMatchesRegularExpression('/عمولة المعرض<\/strong>\s*<span[^>]*>200\.00/', $html);
        $this->assertMatchesRegularExpression('/ضريبة العمولة<\/strong>\s*<span[^>]*>30\.00/', $html);
    }

    public function test_sales_invoice_of_new_items_prints_sale_value_as_commission_and_full_tax(): void
    {
        $document = app(PrintTemplateController::class)->sampleSalesInvoice();
        $document->lines->each(fn ($line) => $line->item_condition = 'new');
        $document->subtotal = 1304.35;
        $document->tax = 195.65;
        $document->total = 1500.00;

        $html = view('print.sales-invoice', [
            'document' => $document,
            'config' => PrintTemplateController::defaultConfigFor('sales_invoice'),
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => null,
        ])->render();

        $this->assertMatchesRegularExpression('/عمولة المعرض<\/strong>\s*<span[^>]*>1,304\.35/', $html);
        $this->assertMatchesRegularExpression('/ضريبة العمولة<\/strong>\s*<span[^>]*>195\.65/', $html);
        $this->assertMatchesRegularExpression('/إجمالي الضريبة<\/strong>\s*<span[^>]*>195\.65/', $html);
    }

    public function test_sales_invoice_prints_draft_badge_only_for_a_draft(): void
    {
        $document = app(PrintTemplateController::class)->sampleSalesInvoice();
        $config = PrintTemplateController::defaultConfigFor('sales_invoice');
        $setting = new Setting(['currency' => 'ر.س']);

        $document->status = 'draft';
        $draftHtml = view('print.sales-invoice', compact('document', 'config', 'setting') + ['qrDataUri' => null])->render();
        $this->assertStringContainsString('<span class="draft-badge">مسودة</span>', $draftHtml);

        $document->status = 'posted';
        $postedHtml = view('print.sales-invoice', compact('document', 'config', 'setting') + ['qrDataUri' => null])->render();
        $this->assertStringNotContainsString('<span class="draft-badge">مسودة</span>', $postedHtml);
    }

    public function test_each_mixed_payment_allocation_is_printed_even_when_methods_match(): void
    {
        $document = app(PrintTemplateController::class)->sampleSalesInvoice();
        $document->payment_allocations = [
            ['method' => 'cash', 'cash_account_id' => 1, 'amount' => 5000],
            ['method' => 'cash', 'cash_account_id' => 2, 'amount' => 1900],
        ];
        $document->total = 6900;

        $html = view('print.sales-invoice', [
            'document' => $document,
            'config' => PrintTemplateController::defaultConfigFor('sales_invoice'),
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => null,
        ])->render();

        $this->assertStringContainsString('طريقة الدفع: مختلط', $html);
        $this->assertMatchesRegularExpression('/كاش<\/span><span class="payment-amount">5,000\.00/', $html);
        $this->assertMatchesRegularExpression('/كاش<\/span><span class="payment-amount">1,900\.00/', $html);
    }

    public function test_mixed_payment_rows_require_an_explicit_payment_method(): void
    {
        $html = file_get_contents(resource_path('views/sales-invoices/_header-fields.blade.php'));

        $this->assertStringContainsString('data-split-method required', $html);
        $this->assertStringContainsString('— اختر طريقة الدفع —', $html);
    }
}
