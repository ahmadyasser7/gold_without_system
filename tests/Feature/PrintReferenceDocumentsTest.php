<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use Carbon\Carbon;
use Tests\TestCase;

class PrintReferenceDocumentsTest extends TestCase
{
    public function test_purchase_offer_and_quotation_documents_use_the_a5_reference_layout(): void
    {
        $cases = [
            'purchase_invoice' => ['print.purchase-invoice', 'فاتورة شراء'],
            'purchase_return' => ['print.purchase-return', 'مرتجع فاتورة شراء'],
            'offer_voucher' => ['print.offer-voucher', 'سند عرض'],
            'offer_return' => ['print.offer-return', 'مرتجع سند عرض'],
            'quotation' => ['print.quotation', 'سند أمانة'],
            'quotation_return' => ['print.quotation-return', 'مرتجع سند أمانة'],
        ];

        $item = (object) [
            'item_code' => 'P-R000001',
            'name' => 'خاتم ألماس',
            'category' => null,
            'weight_g' => 6.5,
            'karat' => 21,
            'variantValues' => collect([
                (object) [
                    'value' => '0.52',
                    'definition' => (object) ['name' => 'ألماس', 'unit' => 'قيراط', 'sort_order' => 1],
                ],
            ]),
        ];
        $summary = new PrintSummary(
            docNo: 'DOC-0001',
            docDate: Carbon::parse('2026-08-26'),
            status: 'draft',
            partyName: 'عميل تجريبي',
            subtotal: 900,
            tax: 135,
            total: 1035,
            partyPhone: '0500000000',
            partyCode: '1210',
        );
        $lines = collect([new PrintableLine($item, 900, 900)]);
        $setting = new Setting(['currency' => 'ر.س']);

        foreach ($cases as $type => [$view, $heading]) {
            $config = PrintTemplateController::defaultConfigFor($type);
            // المقاس الافتراضي قرار معتمد لكل نوع (مرتجع الشراء ومرتجع سند الأمانة A4 والبقية A5 أفقي)؛
            // التصميم المرجعي (مساحة المطبوع المسبق) يبقى كما هو.
            $this->assertSame(\App\Support\PrintDocumentTypes::defaultPageSize($type), $config['page_size']);

            $displayHeading = $heading;
            if ($type === 'offer_voucher') {
                $config['document_title'] = 'سند عرض';
                $displayHeading = 'سند عرض';
            }

            $html = view($view, compact('summary', 'lines', 'config', 'setting') + [
                'qrDataUri' => null,
                'title' => $heading,
            ])->render();

            $this->assertStringContainsString($displayHeading, $html);
            if ($type === 'offer_voucher') {
                $this->assertStringNotContainsString('<h1 class="document-title">فاتورة عرض</h1>', $html);
            }
            $this->assertStringContainsString('مساحة الشعار والعنوان المطبوعين مسبقًا', $html);
            if ($type === 'offer_voucher') {
                // سند العرض: أعمدة الوزن والرقم الإضافي والموديل بدل المواصفات، ورمز الطرف بدل الجوال
                $this->assertStringNotContainsString('مواصفات القطعة', $html);
                $this->assertStringNotContainsString('0500000000', $html);
                $this->assertStringContainsString('<th>الوزن</th><th>الرقم الإضافي</th><th>الموديل</th>', $html);
                $this->assertStringContainsString('6.50', $html);
            } elseif ($type === 'purchase_invoice') {
                // فاتورة الشراء: عمود «مواصفات القطعة» صار «الوزن» بوزن الصنف، والبيان يحمل الملاحظات
                $this->assertStringNotContainsString('مواصفات القطعة', $html);
                $this->assertStringContainsString('<th>البيان</th><th>الوزن</th>', $html);
                $this->assertStringContainsString('6.50', $html);
            } else {
                $this->assertStringContainsString('الوزن 6.50 G، العيار 21، ألماس 0.52 cts', $html);
            }
            $this->assertStringContainsString('1210', $html);
            $this->assertStringContainsString('إجمالي الوزن', $html);
            $this->assertStringContainsString('الإجمالي بعد الضريبة', $html);
            $this->assertStringContainsString('html, body { width: auto; min-height: 0;', $html);
            $this->assertStringContainsString('.print-sheet { width: 100%; min-height: 0;', $html);
        }
    }
}
