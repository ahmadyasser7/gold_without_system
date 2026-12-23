<?php

namespace Tests\Unit;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use App\Support\PrintColumnRegistry;
use App\Support\PrintDocumentTypes;
use Illuminate\Http\Request;
use Tests\TestCase;

class PrintCustomizationCatalogTest extends TestCase
{
    public function test_document_types_are_grouped_by_design_family(): void
    {
        $groups = PrintDocumentTypes::grouped();

        $this->assertArrayHasKey('invoices', $groups);
        $this->assertArrayHasKey('vouchers', $groups);
        $this->assertArrayHasKey('financial', $groups);
        $this->assertArrayHasKey('inventory', $groups);
        $this->assertArrayHasKey('operations', $groups);
        $this->assertArrayHasKey('sales_invoice', $groups['invoices']['types']);
        $this->assertArrayHasKey('receipt_voucher', $groups['vouchers']['types']);
        $this->assertArrayHasKey('balance_sheet_report', $groups['financial']['types']);
        $this->assertArrayHasKey('inventory_report', $groups['inventory']['types']);
        $this->assertArrayHasKey('vat_report', $groups['operations']['types']);
    }

    public function test_create_screen_starts_with_family_and_document_type_selection(): void
    {
        $view = app(PrintTemplateController::class)->create(Request::create('/settings/printing/templates/create'));

        $this->assertSame('print-templates.choose-type', $view->name());
        $this->assertArrayHasKey('invoices', $view->getData()['documentGroups']);
        $this->assertArrayHasKey('financial', $view->getData()['documentGroups']);
        $this->assertArrayHasKey('inventory', $view->getData()['documentGroups']);
    }

    public function test_every_active_report_has_its_own_column_catalog(): void
    {
        foreach (PrintDocumentTypes::ALL as $type => $meta) {
            if (($meta['active'] ?? false) && PrintDocumentTypes::isReport($type)) {
                $this->assertNotEmpty(PrintColumnRegistry::for($type), $type);
            }
        }
    }

    public function test_report_columns_reject_foreign_keys_and_apply_saved_order(): void
    {
        $saved = PrintColumnRegistry::normalize('balance_sheet_report', [
            ['key' => 'balance', 'label' => 'المبلغ النهائي', 'visible' => true, 'align' => 'left', 'width' => 35],
            ['key' => 'item_code', 'label' => 'عمود دخيل', 'visible' => true],
            ['key' => 'name', 'label' => 'الحساب', 'visible' => false, 'align' => 'right', 'width' => 65],
        ]);

        $this->assertSame(['balance', 'name'], array_column($saved, 'key'));
        $this->assertNotContains('item_code', array_column($saved, 'key'));

        $columns = PrintColumnRegistry::apply('balance_sheet_report', [
            ['key' => 'name', 'label' => 'الحساب'],
            ['key' => 'balance', 'label' => 'الرصيد'],
        ], $saved);

        $this->assertCount(1, $columns);
        $this->assertSame('balance', $columns[0]['key']);
        $this->assertSame('المبلغ النهائي', $columns[0]['label']);
        $this->assertSame('left', $columns[0]['align']);
        $this->assertSame(35.0, $columns[0]['width']);
    }

    public function test_sales_invoice_prints_mixed_payment_breakdown(): void
    {
        $html = view('print.sales-invoice', [
            'document' => app(PrintTemplateController::class)->sampleSalesInvoice(),
            'config' => PrintTemplateController::defaultConfigFor('sales_invoice'),
            'setting' => new Setting(['currency' => 'ر.س']),
            'qrDataUri' => null,
        ])->render();

        $this->assertStringContainsString('طريقة الدفع: مختلط', $html);
        $this->assertMatchesRegularExpression('/كاش<\/span><span class="payment-amount">3,000\.00/', $html);
        $this->assertMatchesRegularExpression('/شبكة<\/span><span class="payment-amount">2,175\.00/', $html);
        $this->assertMatchesRegularExpression('/المدفوع<\/span><span class="payment-amount">5,175\.00/', $html);
    }
}
