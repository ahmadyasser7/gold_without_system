<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\PrintTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PrintTemplateResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_saved_template_is_used_when_no_template_is_marked_as_default(): void
    {
        $template = PrintTemplate::create([
            'document_type' => 'purchase_invoice',
            'name' => 'تصميم فاتورة الشراء',
            'is_default' => false,
            'config' => array_merge(PrintTemplateController::defaultConfigFor('purchase_invoice'), [
                'document_title' => 'عنوان شراء مخصص',
            ]),
        ]);

        $resolved = PrintTemplate::resolveForType('purchase_invoice');

        $this->assertNotNull($resolved);
        $this->assertTrue($resolved->is($template));
        $this->assertSame('عنوان شراء مخصص', $resolved->config['document_title']);
    }

    public function test_the_explicit_default_is_preferred_when_multiple_templates_exist(): void
    {
        $default = PrintTemplate::create([
            'document_type' => 'offer_voucher',
            'name' => 'التصميم المعتمد',
            'is_default' => true,
            'config' => PrintTemplateController::defaultConfigFor('offer_voucher'),
        ]);

        PrintTemplate::create([
            'document_type' => 'offer_voucher',
            'name' => 'تصميم أحدث غير افتراضي',
            'is_default' => false,
            'config' => PrintTemplateController::defaultConfigFor('offer_voucher'),
        ]);

        $this->assertTrue(PrintTemplate::resolveForType('offer_voucher')->is($default));
    }

    public function test_the_first_saved_template_for_a_document_type_becomes_default_automatically(): void
    {
        $response = $this->withoutMiddleware()->post(route('print-templates.store'), [
            'type' => 'receipt_voucher',
            'name' => 'أول تصميم لسند القبض',
            'is_default' => 0,
            'config' => PrintTemplateController::defaultConfigFor('receipt_voucher'),
        ]);

        $response->assertRedirect(route('settings.printing'));
        $this->assertTrue(PrintTemplate::forType('receipt_voucher')->firstOrFail()->is_default);
    }

    public function test_sales_invoice_template_edits_are_persisted_and_shown_after_save(): void
    {
        $template = PrintTemplate::create([
            'document_type' => 'sales_invoice',
            'name' => 'فاتورة البيع',
            'is_default' => true,
            'config' => PrintTemplateController::defaultConfigFor('sales_invoice'),
        ]);
        $config = PrintTemplateController::defaultConfigFor('sales_invoice');
        $config['show_customer_tax_number'] = '1';
        $config['show_customer_address'] = '1';
        $config['sales_preprinted_top_space'] = '31.5';
        $config['sales_customer_table_gap'] = '6.5';
        $config['sales_table_body_height'] = '35';

        $response = app(PrintTemplateController::class)->update(Request::create(route('print-templates.update', $template), 'PUT', [
            'type' => 'sales_invoice',
            'name' => 'فاتورة البيع المعدلة',
            'is_default' => '1',
            'config' => $config,
        ]), $template);

        $this->assertSame(route('print-templates.edit', $template), $response->getTargetUrl());
        $template->refresh();
        $this->assertSame('فاتورة البيع المعدلة', $template->name);
        $this->assertSame('1', $template->config['show_customer_tax_number']);
        $this->assertSame('31.5', $template->config['sales_preprinted_top_space']);
        $this->assertSame('6.5', $template->config['sales_customer_table_gap']);

        $editView = app(PrintTemplateController::class)->edit($template);
        $this->assertSame('6.5', $editView->getData()['config']['sales_customer_table_gap']);
        $this->assertSame('31.5', $editView->getData()['config']['sales_preprinted_top_space']);
    }
}
