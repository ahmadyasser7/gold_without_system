<?php

namespace Tests\Unit;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Setting;
use App\Support\PrintDocumentTypes;
use Tests\TestCase;

class PrintVoucherTemplateTest extends TestCase
{
    public function test_receipt_and_payment_are_independent_voucher_document_types(): void
    {
        $this->assertTrue(PrintDocumentTypes::isVoucher('receipt_voucher'));
        $this->assertTrue(PrintDocumentTypes::isVoucher('payment_voucher'));
        $this->assertTrue(PrintDocumentTypes::isVoucher('customer_payout'));
        $this->assertFalse(PrintDocumentTypes::isReport('receipt_voucher'));
        $this->assertFalse(PrintDocumentTypes::isReport('payment_voucher'));
    }

    public function test_financial_voucher_view_renders_its_core_structure(): void
    {
        $config = array_merge(PrintTemplateController::defaultConfig(), [
            'voucher_layout' => 'preprinted',
        ]);
        $setting = new Setting([
            'company_name' => 'شركة الاختبار',
            'company_address' => 'الرياض',
            'tax_number' => '300000000000003',
            'currency' => 'ر.س',
        ]);

        $html = view('print.voucher', [
            'voucherType' => 'receipt',
            'title' => 'سند القبض',
            'docNo' => 'RV-100',
            'docDate' => now(),
            'partyLabel' => 'استلمنا من',
            'partyName' => 'العميل التجريبي',
            'cashAccount' => 'الصندوق الرئيسي',
            'counterAccount' => '1203 - حسابات العملاء',
            'purpose' => 'تحصيل من عميل',
            'method' => 'نقدًا',
            'reference' => 'REF-1',
            'status' => 'مسودة',
            'amount' => 1500,
            'amountInWords' => 'فقط ألف وخمسمائة ريال سعودي',
            'notes' => 'ملاحظات السند',
            'config' => $config,
            'setting' => $setting,
        ])->render();

        $this->assertStringContainsString('layout-preprinted', $html);
        $this->assertStringContainsString('reference-paper-layout', $html);
        $this->assertStringContainsString('width: 210mm', $html);
        $this->assertStringContainsString('size: A5 landscape;', $html);
        $this->assertStringContainsString('سند قبض نقدي', $html);
        $this->assertStringContainsString('voucher-title no-underline', $html);
        $this->assertStringContainsString('date-line no-underline', $html);
        $this->assertStringContainsString('date-pair-ar', $html);
        $this->assertStringContainsString('date-pair-en', $html);
        $this->assertStringContainsString('Date:', $html);
        $this->assertStringContainsString('To Account:', $html);
        $this->assertStringContainsString('Cash Account:', $html);
        $this->assertStringContainsString('Received From:', $html);
        $this->assertStringContainsString('Amount in Words:', $html);
        $this->assertStringContainsString('For:', $html);
        $this->assertStringContainsString('Payment Method:', $html);
        $this->assertStringContainsString('Reference:', $html);
        $this->assertStringContainsString('has-draft-status', $html);
        $this->assertStringContainsString('<div class="small-line draft-status-line">', $html);
        $this->assertStringContainsString('Status:', $html);
        $this->assertStringContainsString('حالة السند:', $html);
        $this->assertStringContainsString('text-align: center', $html);
        $this->assertStringContainsString("font-family: 'Tajawal', 'Tajawal', Tahoma, sans-serif", $html);
        $this->assertStringNotContainsString('font-family: Arial, sans-serif', $html);
        $this->assertStringContainsString('مساحة محجوزة للشعار والعنوان وباركود التواصل', $html);
        $this->assertStringContainsString('العميل التجريبي', $html);
        $this->assertStringContainsString('1203 - حسابات العملاء', $html);
        $this->assertStringContainsString('الصندوق الرئيسي', $html);
        $this->assertStringContainsString('<div class="amount-value">1,500.00</div>', $html);
        $this->assertStringNotContainsString('#1,500.00#', $html);
        $this->assertStringContainsString('فقط ألف وخمسمائة ريال سعودي', $html);
        $this->assertStringContainsString('المستلم', $html);
        $this->assertStringContainsString('المحاسب', $html);
        $this->assertStringContainsString('أمين الصندوق', $html);
        $this->assertStringContainsString('المدير', $html);
        $this->assertStringContainsString('ملاحظات السند', $html);
        $this->assertStringNotContainsString('تحصيل من عميل', $html);
    }

    public function test_financial_voucher_uses_the_custom_print_title(): void
    {
        $config = PrintTemplateController::defaultConfigFor('receipt_voucher');
        $config['document_title'] = 'إيصال استلام نقدي';

        $html = view('print.voucher', [
            'voucherType' => 'receipt',
            'title' => 'سند القبض',
            'docNo' => 'RV-101',
            'docDate' => now(),
            'partyLabel' => 'استلمنا من',
            'partyName' => 'عميل تجريبي',
            'cashAccount' => 'الصندوق الرئيسي',
            'counterAccount' => 'حساب العملاء',
            'purpose' => 'تحصيل',
            'method' => 'نقدًا',
            'reference' => null,
            'status' => 'مسودة',
            'amount' => 100,
            'amountInWords' => 'مائة ريال سعودي',
            'notes' => null,
            'config' => $config,
            'setting' => new Setting(['currency' => 'ر.س']),
        ])->render();

        $this->assertStringContainsString('<h1 class="voucher-title no-underline">إيصال استلام نقدي</h1>', $html);
        $this->assertStringNotContainsString('<h1 class="voucher-title no-underline">سند قبض نقدي</h1>', $html);
    }

    public function test_each_voucher_type_has_its_own_default_print_title(): void
    {
        $this->assertSame('سند قبض نقدي', PrintTemplateController::defaultConfigFor('receipt_voucher')['document_title']);
        $this->assertSame('سند صرف نقدي', PrintTemplateController::defaultConfigFor('payment_voucher')['document_title']);
        $this->assertSame('سند صرف العميل', PrintTemplateController::defaultConfigFor('customer_payout')['document_title']);
    }

    public function test_long_voucher_notes_are_limited_wrapped_and_shrunk_for_the_fixed_area(): void
    {
        $config = PrintTemplateController::defaultConfigFor('receipt_voucher');
        $config['voucher_notes_max_chars'] = 100;
        $longNotes = str_repeat('ملاحظة طويلة لاختبار التفاف النص داخل السطر. ', 5);

        $html = view('print.voucher', [
            'voucherType' => 'receipt',
            'title' => 'سند القبض',
            'docNo' => 'RV-102',
            'docDate' => now(),
            'partyLabel' => 'استلمنا من',
            'partyName' => 'عميل تجريبي',
            'cashAccount' => 'الصندوق الرئيسي',
            'counterAccount' => '1203 - حسابات العملاء',
            'purpose' => 'لا يجب عرض هذا الغرض',
            'method' => 'نقدًا',
            'reference' => null,
            'status' => 'مُرحّل',
            'amount' => 100,
            'amountInWords' => 'مائة ريال سعودي',
            'notes' => $longNotes,
            'config' => $config,
            'setting' => new Setting(['currency' => 'ر.س']),
        ])->render();

        $expected = mb_substr(trim($longNotes), 0, 99).'…';
        $this->assertStringContainsString('purpose-line', $html);
        $this->assertStringContainsString('-webkit-line-clamp: 2', $html);
        $this->assertStringContainsString('font-size: 8.5px', $html);
        $this->assertStringContainsString($expected, $html);
        $this->assertStringNotContainsString('لا يجب عرض هذا الغرض', $html);
    }
}
