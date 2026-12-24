<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\ItemVariantValue;
use App\Models\JewelryItem;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\Setting;
use App\Support\NumberToArabicWords;
use App\Support\PriceQuoteTemplate;
use App\Support\PrintableLine;
use App\Support\PrintColumnRegistry;
use App\Support\PrintDocumentTypes;
use App\Support\PrintSummary;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PrintTemplateController extends Controller
{
    public static function defaultConfig(): array
    {
        return PriceQuoteTemplate::defaults() + \App\Support\PrintLabels::emptyDefaults() + [
            // الرأس والذيل — تحكم عام
            'repeat_header_footer' => false,

            // الرأس والذيل — الرأس
            'show_logo' => true,
            'logo_position' => 'right',
            'logo_size' => 56,
            'show_company_name' => true,
            'show_company_address' => true,
            'show_tax_number' => true,
            'header_layout' => 'classic',
            'show_header_background' => false,
            'header_background_color' => '#14532D',
            'title_alignment' => 'left',
            'document_title' => '',
            'document_number_label' => '',

            // الرأس والذيل — الإجماليات
            'show_items_count' => false,
            'show_total_weight' => false,
            'show_dynamic_weights_total' => false,
            'show_subtotal_row' => true,
            'show_tax_row' => true,
            'show_amount_in_words' => false,
            'totals_font_size' => 13,
            'totals_position' => 'after_table',
            'notes_position' => 'after_table',

            // الرأس والذيل — الذيل
            'show_footer_text' => false,
            'footer_text' => '',
            'show_terms_text' => false,
            'terms_text' => '',
            'show_signature_line' => false,
            'show_company_stamp' => false,
            'show_page_numbers' => false,

            // بيانات الفاتورة
            'show_customer_info' => true,
            'customer_name_font_size' => 0,
            'show_customer_address' => false,
            'show_customer_tax_number' => false,
            'show_customer_commercial_register' => false,
            'show_seller_name' => true,
            'show_payment_method' => true,
            'show_payment_breakdown' => true,
            'show_payment_total' => true,
            'show_payment_remaining' => true,
            'hide_zero_payment_methods' => true,
            'show_tax_mode_label' => true,
            'show_commission_rows' => true,
            'show_notes' => true,
            'show_qr_code' => false,
            'show_company_header' => true,
            'qr_size' => 28,
            'qr_position' => 'left',
            'show_status_badge' => false,

            // فاتورة البيع — محاذاة الطباعة فوق ورق A5 مطبوع مسبقًا
            'sales_preprinted_top_space' => 24,
            'sales_qr_size' => 28,
            'sales_customer_table_gap' => 3,
            'sales_table_body_height' => 40,
            'sales_signature_height' => 10,
            'sales_content_font_size' => 9,

            // مستندات الشراء والعرض والأمانة ومرتجعاتها — نفس هوية ورق A5 المطبوع
            'document_preprinted_top_space' => 24,
            'document_qr_size' => 28,
            'document_table_body_height' => 40,
            'document_signature_height' => 10,
            'document_content_font_size' => 9,

            // قالب سند القبض/الصرف — بنية مستقلة عن التقارير والفواتير
            'voucher_preprinted_mode' => true,
            'voucher_layout' => 'preprinted',
            'voucher_preprinted_top_space' => 42,
            'voucher_amount_position' => 'hero',
            'voucher_font_family' => 'Tajawal',
            'voucher_show_party' => true,
            'voucher_show_cash_account' => true,
            'voucher_show_counter_account' => true,
            'voucher_show_purpose' => true,
            'voucher_show_method' => true,
            'voucher_show_reference' => true,
            'voucher_show_status' => true,
            'voucher_show_acknowledgement' => true,
            'voucher_show_amount_in_words' => true,
            'voucher_show_notes' => false,
            'voucher_notes_max_chars' => 100,

            // التقارير — تُفعّل لكل نوع من شاشة تخصيص الطباعة
            'report_bilingual_header' => false,
            'report_show_title_above_table' => false,
            'report_monochrome_table' => false,
            'report_title_en' => '',
            'report_layout_version' => 0,

            // جدول القطع
            'display_mode' => 'table',
            'cards_per_row' => 3,
            'show_item_code' => true,
            'show_karat' => true,
            'show_weight' => true,
            'show_category' => true,
            'show_variants' => false,
            'show_thumbnail' => false,
            'show_extra_number' => false,
            'show_model_number' => false,
            'show_line_number' => false,
            'group_by_category' => false,
            'weight_unit' => 'grams',
            'show_total_weight_row' => false,
            'table_row_height' => 40,
            'table_font_size' => 13,
            'table_border_style' => 'divider',
            'zebra_striping' => false,
            // سندات نقل/إرجاع المعرض — أعمدة الجدول/البطاقات
            'tv_show_price' => true,
            'tv_show_declared_value' => true,
            'tv_show_cost' => false,
            'tv_show_source' => true,
            'tv_show_stones' => false,
            'tv_show_quantity' => true,
            'tv_show_exhibition' => true,

            // أعمدة ميزان المراجعة — مستقلة لكل نوع طباعة (كل المستويات، فردية، زوجية،
            // أربع أرقام، تفصيلية). راجع FinancialReportController::trialBalancePrint().
            'tb_columns_all_code' => true,
            'tb_columns_all_name' => true,
            'tb_columns_all_debit' => true,
            'tb_columns_all_credit' => true,
            'tb_columns_all_closing_balance' => true,
            'tb_columns_l1_code' => true,
            'tb_columns_l1_name' => true,
            'tb_columns_l1_debit' => true,
            'tb_columns_l1_credit' => true,
            'tb_columns_l1_closing_balance' => true,
            'tb_columns_l2_code' => true,
            'tb_columns_l2_name' => true,
            'tb_columns_l2_debit' => true,
            'tb_columns_l2_credit' => true,
            'tb_columns_l2_closing_balance' => true,
            'tb_columns_l3_code' => true,
            'tb_columns_l3_name' => true,
            'tb_columns_l3_debit' => true,
            'tb_columns_l3_credit' => true,
            'tb_columns_l3_closing_balance' => true,
            'tb_columns_l4_code' => true,
            'tb_columns_l4_name' => true,
            'tb_columns_l4_debit' => true,
            'tb_columns_l4_credit' => true,
            'tb_columns_l4_closing_balance' => true,

            // المظهر
            'primary_color' => '#14532D',
            'secondary_color' => '#A8B0BB',
            'text_color' => '#1F2937',
            'font_family' => 'Cairo',
            'base_font_size' => 13,
            'heading_weight' => 'bold',
            'line_height' => 1.5,
            'border_radius' => 8,
            'show_watermark' => false,
            'watermark_text' => '',

            // مقاس الصفحة
            'page_size' => 'A4',
            'page_width' => 210,
            'page_height' => 297,
            'margin_top' => 14,
            'margin_right' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
        ];
    }

    public static function defaultConfigFor(string $type): array
    {
        $config = self::baseDefaultConfigFor($type);

        // التقارير تبقى على مقاسها الخاص، والسندات المالية تقرأ voucher_page_* من قالبها.
        if (PrintDocumentTypes::isReport($type) || PrintDocumentTypes::family($type) === 'vouchers') {
            return $config;
        }

        $wanted = PrintDocumentTypes::defaultPageSize($type);
        if (($config['page_size'] ?? null) === $wanted) {
            return $config;
        }

        $config = array_merge($config, PrintDocumentTypes::pageDimensions($wanted));
        if ($wanted === 'A4') {
            // هوامش A5 المضغوطة (المطبوع المسبق) لا تناسب A4 — نعود لهوامشه العامة.
            $defaults = self::defaultConfig();
            foreach (['margin_top', 'margin_right', 'margin_bottom', 'margin_left'] as $key) {
                $config[$key] = $defaults[$key];
            }
        } else {
            $config = array_merge($config, ['margin_top' => 4, 'margin_right' => 6, 'margin_bottom' => 4, 'margin_left' => 6]);
        }

        return $config;
    }

    private static function baseDefaultConfigFor(string $type): array
    {
        $config = array_merge(self::defaultConfig(), [
            'document_title' => PrintDocumentTypes::defaultPrintTitle($type),
        ]);

        // فاتورة البيع: الباركود بمقاس قسم «الجديد طيبة» (15 مم) في كل مساحات العمل.
        if (PrintDocumentTypes::usesSalesLayout($type)) {
            $config['qr_size'] = 15;
            $config['sales_qr_size'] = 15;
        }

        if (PrintDocumentTypes::isReport($type)) {
            return array_merge($config, [
                'report_bilingual_header' => true,
                'report_show_title_above_table' => true,
                'report_monochrome_table' => true,
                'report_title_en' => PrintDocumentTypes::labelEnglish($type),
                'report_layout_version' => 1,
                'font_family' => 'Tajawal',
                'base_font_size' => 8,
                'line_height' => 1.2,
                'table_font_size' => 7,
                'table_row_height' => 17,
                'totals_font_size' => 7,
                'table_border_style' => 'full',
                'zebra_striping' => false,
                'page_size' => 'A4',
                'page_width' => 210,
                'page_height' => 297,
                'margin_top' => 8,
                'margin_right' => 8,
                'margin_bottom' => 8,
                'margin_left' => 8,
            ]);
        }

        if (in_array($type, ['exhibition_transfer_voucher', 'exhibition_transfer_voucher_illustrated'], true)) {
            $illustrated = $type === 'exhibition_transfer_voucher_illustrated';

            return array_merge($config, [
                'show_logo' => true,
                'show_company_name' => true,
                'show_company_address' => true,
                'show_tax_number' => true,
                'show_signature_line' => true,
                'show_company_stamp' => true,
                'show_page_numbers' => true,
                'show_notes' => true,
                'show_line_number' => true,
                'show_thumbnail' => $illustrated,
                'display_mode' => $illustrated ? 'photo_cards' : 'table',
                'cards_per_row' => 3,
                'page_size' => 'A4',
                'page_width' => 210,
                'page_height' => 297,
                'margin_top' => 12,
                'margin_right' => 12,
                'margin_bottom' => 12,
                'margin_left' => 12,
                'base_font_size' => 12,
                'table_font_size' => 11,
                'table_row_height' => 30,
            ]);
        }

        $preprintedTypes = [
            'sales_invoice',
            'price_quote',
            'purchase_invoice',
            'purchase_return',
            'offer_voucher',
            'offer_return',
            'quotation',
            'quotation_return',
            'customer_reservation',
            'exhibition_sale_invoice',
            'exhibition_sale_return',
        ];

        // عرض السعر ومرتجعه: قالب A4 مستقل (print.price-quote-layout) برأسه المطبوع معه.
        if (PriceQuoteTemplate::appliesTo($type)) {
            return array_merge($config, PrintDocumentTypes::pageDimensions('A4'), [
                'pq_layout_version' => 1,
                // فاتورة البيع: العنوان الفارغ = «فاتورة ضريبية (مبسطة)» بحسب المشتري.
                'document_title' => $type === 'sales_invoice' ? '' : $config['document_title'],
                'show_logo' => false,
                'show_qr_code' => true,
                'qr_size' => 33,
                'qr_position' => 'right',
                'margin_top' => 13,
                'margin_right' => 9,
                'margin_bottom' => 5,
                'margin_left' => 9,
            ]);
        }

        if (! in_array($type, $preprintedTypes, true)) {
            return $config;
        }

        return array_merge($config, [
            'show_logo' => false,
            'show_company_name' => false,
            'show_company_address' => false,
            'show_tax_number' => true,
            'show_customer_info' => true,
            'customer_name_font_size' => 0,
            'show_qr_code' => true,
            'show_amount_in_words' => true,
            'show_signature_line' => true,
            'show_seller_name' => true,
            'page_size' => 'A5_landscape',
            'page_width' => 210,
            'page_height' => 148,
            'margin_top' => 4,
            'margin_right' => 6,
            'margin_bottom' => 4,
            'margin_left' => 6,
            'base_font_size' => 10,
            'table_font_size' => 9,
            'table_row_height' => 24,
        ]);
    }

    public static function mergeConfigFor(string $type, array $storedConfig = []): array
    {
        if (PrintDocumentTypes::isReport($type) && (int) ($storedConfig['report_layout_version'] ?? 0) < 1) {
            foreach (['report_bilingual_header', 'report_show_title_above_table', 'report_monochrome_table', 'report_title_en', 'report_layout_version', 'font_family', 'base_font_size', 'line_height', 'table_font_size', 'table_row_height', 'totals_font_size', 'table_border_style', 'zebra_striping', 'page_size', 'page_width', 'page_height', 'margin_top', 'margin_right', 'margin_bottom', 'margin_left'] as $key) {
                unset($storedConfig[$key]);
            }
        }

        if ($type === 'sales_invoice' && PriceQuoteTemplate::appliesTo($type) && (int) ($storedConfig['pq_layout_version'] ?? 0) < 1) {
            $storedConfig = array_diff_key($storedConfig, array_flip(PriceQuoteTemplate::LEGACY_KEYS));
        }

        $preprintedKey = PrintDocumentTypes::usesSalesLayout($type)
            ? 'sales_preprinted_top_space'
            : 'document_preprinted_top_space';

        // Keep saved invoice designs compatible with the former per-layout QR size fields.
        if (PrintDocumentTypes::family($type) === 'invoices' && ! array_key_exists('qr_size', $storedConfig)) {
            $legacyQrSizeKey = PrintDocumentTypes::usesSalesLayout($type) ? 'sales_qr_size' : 'document_qr_size';
            if (array_key_exists($legacyQrSizeKey, $storedConfig)) {
                $storedConfig['qr_size'] = $storedConfig[$legacyQrSizeKey];
            }
        }

        if (in_array($type, ['sales_invoice', 'purchase_invoice', 'purchase_return', 'offer_voucher', 'offer_return', 'quotation', 'quotation_return', 'price_quote', 'price_quote_return', 'customer_reservation', 'exhibition_sale_invoice', 'exhibition_sale_return'], true)
            && ! array_key_exists($preprintedKey, $storedConfig)) {
            // القوالب القديمة كانت تحفظ مقاس A4 العام. أول فتح للتصميم المرجعي يبدأ
            // من A5 أفقي، وبعد الحفظ تُحترم أي أبعاد يحددها المستخدم.
            foreach (['page_size', 'page_width', 'page_height', 'margin_top', 'margin_right', 'margin_bottom', 'margin_left'] as $key) {
                unset($storedConfig[$key]);
            }
        }

        // التصاميم القديمة حفظت خيارًا واحدًا للعيار والوزن معًا
        if (array_key_exists('show_karat_weight', $storedConfig)) {
            $storedConfig += ['show_karat' => (bool) $storedConfig['show_karat_weight'], 'show_weight' => (bool) $storedConfig['show_karat_weight']];
            unset($storedConfig['show_karat_weight']);
        }

        $config = array_merge(self::defaultConfigFor($type), $storedConfig);
        if (PrintDocumentTypes::isReport($type) && PrintColumnRegistry::for($type) !== []) {
            $config['report_columns'] = PrintColumnRegistry::normalize($type, $config['report_columns'] ?? []);
        }
        // فاتورة البيع: أعمدة الجدول قابلة للتخصيص؛ القالب غير المخصَّص يبدأ بالافتراضي (الوزن والعيار من المفتاحين القديمين).
        if (in_array($type, ['sales_invoice', 'price_quote'], true)) {
            $config['_columns_customized'] = ! empty($storedConfig['report_columns']);
            $config['report_columns'] = $config['_columns_customized']
                ? PrintColumnRegistry::normalize($type, $config['report_columns'])
                : PrintColumnRegistry::salesInvoiceDefaults($config);
        }

        // قيمة تشغيلية فقط حتى يعرف قالب التقرير نوعه ويطبّق سجل الأعمدة الصحيح.
        $config['_document_type'] = $type;

        // مقاس الورق يُحدَّد بنوع المستند لا بما حُفظ في القالب (فتضبط صفحة الطباعة إعداد الورق بنفسها).
        return array_merge($config, self::pageSizeFor($type, $config));
    }

    /**
     * مقاس الورق المفروض لنوع المستند (PrintDocumentTypes::A5_TYPES → A5 أفقي، وغيرها A4).
     * التقارير والكشوف A4 عمودي، ويُبقى A4 الأفقي (297×210) فقط إن حُفظ عمدًا للتقارير العريضة.
     * سند صرف العميل لا يُمسّ (له مقاسه الخاص).
     *
     * @param  array<string, mixed>  $config  الإعداد المدموج (لقراءة الاتجاه المحفوظ للتقارير)
     * @return array<string, mixed>
     */
    public static function pageSizeFor(string $type, array $config = []): array
    {
        if (! isset(PrintDocumentTypes::ALL[$type]) || $type === 'customer_payout') {
            return [];
        }

        if (PrintDocumentTypes::isReport($type)) {
            // كشفا الضريبة التفصيليان (14 عمودًا) لا يتّسعان لـA4 عمودي → A4 أفقي دائمًا.
            if (in_array($type, ['vat_sales_detail_report', 'vat_purchases_detail_report'], true)) {
                return ['page_size' => 'A4_landscape', 'page_width' => 297, 'page_height' => 210];
            }

            $isA4Landscape = (int) ($config['page_width'] ?? 0) === 297 && (int) ($config['page_height'] ?? 0) === 210;

            return $isA4Landscape ? [] : PrintDocumentTypes::pageDimensions('A4');
        }

        $size = PrintDocumentTypes::pageDimensions(PrintDocumentTypes::defaultPageSize($type));

        // السندات المالية تقرأ مفاتيح مقاس خاصة بها
        if (PrintDocumentTypes::family($type) === 'vouchers') {
            return ['voucher_page_width' => $size['page_width'], 'voucher_page_height' => $size['page_height']] + $size;
        }

        return $size;
    }

    public static function fallbackTypesFor(string $type): array
    {
        return match ($type) {
            'main_trial_balance_report',
            'main_income_statement_report' => ['main_financial_statement_report'],
            default => [],
        };
    }

    public const FONT_FAMILIES = [
        'Cairo' => 'Cairo:wght@400;500;600;700;800',
        'Tajawal' => 'Tajawal:wght@400;500;700;800',
        'Almarai' => 'Almarai:wght@400;700;800',
        'IBM Plex Sans Arabic' => 'IBM+Plex+Sans+Arabic:wght@400;500;600;700',
        'Noto Kufi Arabic' => 'Noto+Kufi+Arabic:wght@400;500;600;700',
    ];

    public function create(Request $request)
    {
        $type = $request->query('type');
        if (! $type) {
            $documentGroups = PrintDocumentTypes::grouped(true, $this->allowedTypesForCurrentWorkspace());

            return view('print-templates.choose-type', compact('documentGroups'));
        }

        abort_unless(PrintDocumentTypes::isValid($type) && PrintDocumentTypes::isActive($type), 404);
        $this->ensureTypeAllowedInCurrentWorkspace($type);

        $printTemplate = null;
        $config = self::mergeConfigFor($type);
        $availableColumns = PrintColumnRegistry::for($type);

        return view('print-templates.edit', compact('printTemplate', 'type', 'config', 'availableColumns'));
    }

    public function edit(PrintTemplate $printTemplate)
    {
        $type = $printTemplate->document_type;
        $this->ensureTypeAllowedInCurrentWorkspace($type);
        $config = self::mergeConfigFor($type, $printTemplate->config ?? []);
        $availableColumns = PrintColumnRegistry::for($type);

        return view('print-templates.edit', compact('printTemplate', 'type', 'config', 'availableColumns'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateTemplate($request);

        $this->persist(new PrintTemplate, $validated);

        return redirect()->route('settings.printing')->with('status', 'تم حفظ تصميم الطباعة.');
    }

    public function update(Request $request, PrintTemplate $printTemplate)
    {
        $this->ensureTypeAllowedInCurrentWorkspace($printTemplate->document_type);
        $validated = $this->validateTemplate($request);

        $this->persist($printTemplate, $validated);

        return redirect()->route('print-templates.edit', $printTemplate)->with('status', 'تم حفظ التصميم وتحديث المعاينة بالقيم المحفوظة.');
    }

    public function destroy(PrintTemplate $printTemplate)
    {
        $this->ensureTypeAllowedInCurrentWorkspace($printTemplate->document_type);
        $printTemplate->delete();

        return back()->with('status', 'تم حذف تصميم الطباعة.');
    }

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in($this->activeTypesForCurrentWorkspace())],
            'config' => ['nullable', 'array'],
        ]);

        abort_unless(PrintDocumentTypes::isValid($validated['type']), 404);

        $config = self::mergeConfigFor($validated['type'], $validated['config'] ?? []);
        $setting = Setting::current();

        if (PrintDocumentTypes::isVoucher($validated['type'])) {
            return response()->view('print.voucher', array_merge(
                $this->sampleVoucher($validated['type']),
                compact('config', 'setting')
            ));
        }

        if (PrintDocumentTypes::isReport($validated['type'])) {
            $report = $this->sampleReport($validated['type']);

            return response()->view('print.report', array_merge($report, compact('config', 'setting')));
        }

        if (PrintDocumentTypes::usesSalesLayout($validated['type'])) {
            $isQuote = $validated['type'] === 'price_quote';
            $document = $this->sampleSalesInvoice();
            $qrDataUri = $config['show_qr_code']
                ? self::generateQrDataUri($document->invoice_no, $document->partyName(), (float) $document->total)
                : null;

            return response()->view('print.sales-invoice', compact('document', 'config', 'setting', 'qrDataUri', 'isQuote'));
        }

        if (in_array($validated['type'], ['exhibition_transfer_voucher', 'exhibition_transfer_voucher_illustrated'], true)) {
            $title = trim((string) ($config['document_title'] ?? '')) ?: PrintDocumentTypes::defaultPrintTitle($validated['type']);
            $view = $validated['type'] === 'exhibition_transfer_voucher_illustrated'
                ? 'print.exhibition-transfer-voucher-illustrated'
                : 'print.exhibition-transfer-voucher';

            return response()->view($view, array_merge($this->sampleTransferVoucher(), compact('config', 'setting', 'title')));
        }

        [$summary, $lines] = in_array($validated['type'], PriceQuoteTemplate::TYPES, true)
            ? $this->samplePriceQuote()
            : $this->sampleGeneric($validated['type']);
        $title = PrintDocumentTypes::label($validated['type']);
        $qrDataUri = $config['show_qr_code']
            ? self::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total)
            : null;

        $viewMap = [
            'purchase_invoice' => 'print.purchase-invoice',
            'purchase_return' => 'print.purchase-return',
            'offer_voucher' => 'print.offer-voucher',
            'offer_return' => 'print.offer-return',
            'price_quote' => 'print.price-quote',
            'price_quote_return' => 'print.price-quote-return',
            'quotation' => 'print.quotation',
            'quotation_return' => 'print.quotation-return',
            'customer_reservation' => 'print.customer-reservation',
            'sales_return' => 'print.sales-return',
            'customer_payout' => 'print.customer-payout',
            'exhibition_sale_invoice' => 'print.exhibition-sale',
            'exhibition_sale_return' => 'print.exhibition-sale-return',
        ];

        $view = $viewMap[$validated['type']] ?? 'print.document';

        return response()->view($view, compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    /**
     * بيانات تجريبية عامة لمعاينة قوالب "التقرير الجدولي" (print.report) — تغطي كل أنواع
     * التقارير وكشوفات الحساب بنفس الشكل (أعمدة + صفوف)، بغض النظر عن هيكل بياناتها الفعلي.
     */
    private function sampleReport(string $type): array
    {
        if ($type === 'journal_entry') {
            return [
                'title' => 'قيد يومي',
                'docNo' => 'JE-2026-000123',
                'docDate' => now(),
                'meta' => [
                    ['label' => 'المصدر', 'value' => 'قيد يدوي'],
                    ['label' => 'الحالة', 'value' => 'مُرحّل'],
                    ['label' => 'الفترة المحاسبية', 'value' => 'أغسطس 2026'],
                ],
                'columns' => [
                    ['key' => 'line_no', 'label' => '#'],
                    ['key' => 'account', 'label' => 'الحساب'],
                    ['key' => 'description', 'label' => 'البيان'],
                    ['key' => 'debit', 'label' => 'مدين'],
                    ['key' => 'credit', 'label' => 'دائن'],
                ],
                'groups' => [[
                    'title' => 'قيد تجريبي لمعاينة تصميم الطباعة',
                    'rows' => [
                        ['line_no' => 1, 'account' => '12010001 — الصندوق الرئيسي', 'description' => 'تحصيل نقدي', 'debit' => '1,500.00', 'credit' => '—'],
                        ['line_no' => 2, 'account' => '41010001 — إيرادات المبيعات', 'description' => 'إثبات الإيراد', 'debit' => '—', 'credit' => '1,500.00'],
                    ],
                    'subtotal' => ['line_no' => '', 'account' => 'الإجمالي', 'description' => '', 'debit' => '1,500.00', 'credit' => '1,500.00'],
                ]],
                'totals' => [
                    ['label' => 'إجمالي مدين', 'value' => '1,500.00'],
                    ['label' => 'إجمالي دائن', 'value' => '1,500.00'],
                    ['label' => 'الفرق', 'value' => '0.00'],
                ],
                'notes' => null,
            ];
        }

        if ($type === 'customer_statement') {
            return [
                'title' => PrintDocumentTypes::label($type),
                'docNo' => null,
                'docDate' => now(),
                'meta' => [['label' => 'الفترة', 'value' => '2026-08-01 → 2026-08-16']],
                'columns' => [
                    ['key' => 'date', 'label' => 'التاريخ'],
                    ['key' => 'ref_no', 'label' => 'المرجع'],
                    ['key' => 'type', 'label' => 'النوع'],
                    ['key' => 'debit', 'label' => 'مدين'],
                    ['key' => 'credit', 'label' => 'دائن'],
                    ['key' => 'balance', 'label' => 'الرصيد'],
                ],
                'groups' => [[
                    'title' => 'عميل تجريبي (1001)',
                    'rows' => [
                        ['date' => '2026-08-01', 'ref_no' => 'SI-1001', 'type' => 'فاتورة مبيعات', 'debit' => '1,500.00', 'credit' => '', 'balance' => '1,500.00'],
                        ['date' => '2026-08-05', 'ref_no' => 'RV-1002', 'type' => 'سند قبض', 'debit' => '', 'credit' => '500.00', 'balance' => '1,000.00'],
                    ],
                    'subtotal' => [
                        'date' => '',
                        'ref_no' => '',
                        'type' => 'الإجمالي / Total',
                        'debit' => '1,500.00',
                        'credit' => '500.00',
                        'balance' => '1,000.00',
                    ],
                ]],
                'totals' => [],
                'notes' => 'هذا تقرير تجريبي لمعاينة تصميم الطباعة — '.PrintDocumentTypes::label($type).'.',
            ];
        }

        $columns = PrintColumnRegistry::for($type);
        if ($columns === []) {
            $columns = [
                ['key' => 'col1', 'label' => 'العمود الأول'],
                ['key' => 'col2', 'label' => 'العمود الثاني'],
                ['key' => 'col3', 'label' => 'العمود الثالث'],
                ['key' => 'col4', 'label' => 'المبلغ'],
            ];
        }

        $makeRow = static function (int $rowNumber) use ($columns): array {
            return collect($columns)->mapWithKeys(function (array $column, int $index) use ($rowNumber) {
                $key = $column['key'];
                $numeric = str_contains($key, 'amount') || str_contains($key, 'total') || str_contains($key, 'balance')
                    || in_array($key, ['debit', 'credit', 'cost', 'sell_price', 'subtotal', 'tax', 'value', 'weight_g', 'net_profit', 'gross_profit'], true);
                $value = $numeric
                    ? number_format($rowNumber === 1 ? 1500 : 2200, 2)
                    : ($index === 0 ? 'DEMO-00'.$rowNumber : $column['label'].' تجريبي');

                return [$key => $value];
            })->all();
        };

        $rows = [$makeRow(1), $makeRow(2)];
        $subtotal = collect($columns)->mapWithKeys(fn (array $column, int $index) => [
            $column['key'] => $index === 0 ? 'الإجمالي / Total' : ($index === count($columns) - 1 ? '3,700.00' : ''),
        ])->all();

        return [
            'title' => PrintDocumentTypes::label($type),
            'docNo' => null,
            'docDate' => now(),
            'meta' => [['label' => 'الفترة', 'value' => '2026-08-01 → 2026-08-16']],
            'columns' => $columns,
            'groups' => [[
                'title' => null,
                'rows' => $rows,
                'subtotal' => $subtotal,
            ]],
            'totals' => [],
            'notes' => 'هذا تقرير تجريبي لمعاينة تصميم الطباعة — '.PrintDocumentTypes::label($type).'.',
        ];
    }

    private function sampleVoucher(string $type): array
    {
        $isReceipt = $type === 'receipt_voucher';
        $isCustomerPayout = $type === 'customer_payout';
        $amount = 12500.00;
        $currencyName = 'ريال سعودي';

        return [
            'voucherType' => $isReceipt ? 'receipt' : 'payment',
            'title' => $isReceipt ? 'سند قبض' : ($isCustomerPayout ? 'سند صرف العميل' : 'سند صرف'),
            'docNo' => ($isReceipt ? 'RV' : ($isCustomerPayout ? 'CP' : 'PV')).'-2026-000123',
            'docDate' => now(),
            'partyLabel' => $isReceipt ? 'استلمنا من' : ($isCustomerPayout ? 'يصرف للعميل' : 'يصرف إلى'),
            'partyName' => $isReceipt ? 'عميل تجريبي' : ($isCustomerPayout ? 'عميل مستحق' : 'مستفيد تجريبي'),
            'cashAccount' => 'الصندوق الرئيسي',
            'counterAccount' => '1203 - حسابات العملاء',
            'purpose' => $isReceipt ? 'تحصيل من عميل' : ($isCustomerPayout ? 'صرف مستحقات العميل' : 'سداد مورد'),
            'method' => 'تحويل بنكي',
            'reference' => 'REF-45872',
            'status' => 'مُرحّل',
            'amount' => $amount,
            'amountInWords' => NumberToArabicWords::amountInWords($amount, $currencyName),
            'notes' => 'بيان تجريبي يوضح شكل الملاحظات في السند المالي.',
        ];
    }

    public static function generateQrDataUri(string $docNo, string $partyName, float $total): string
    {
        $data = $docNo."\n".$partyName."\n".number_format($total, 2);

        return self::generateQrPayloadDataUri($data);
    }

    public static function generateQrPayloadDataUri(string $data): string
    {

        $result = (new Builder(writer: new SvgWriter, data: $data, size: 160, margin: 4))->build();

        return $result->getDataUri();
    }

    private function validateTemplate(Request $request): array
    {
        $configRules = collect(self::defaultConfig())->mapWithKeys(function (mixed $default, string $key) {
            $rules = match (true) {
                is_bool($default) => ['nullable', 'boolean'],
                is_int($default), is_float($default) => ['nullable', 'numeric'],
                default => ['nullable', 'string'],
            };

            return ['config.'.$key => $rules];
        })->all();

        return $request->validate(array_merge($configRules, [
            'type' => ['required', 'string', Rule::in($this->activeTypesForCurrentWorkspace())],
            'name' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
            'config' => ['required', 'array'],
            'config.document_title' => ['nullable', 'string', 'max:150'],
            'config.document_number_label' => ['nullable', 'string', 'max:40'],
            ...collect(array_keys(\App\Support\PrintLabels::emptyDefaults()))
                ->mapWithKeys(fn (string $key) => ['config.'.$key => ['nullable', 'string', 'max:80']])
                ->all(),
            'config.report_columns' => ['nullable', 'array'],
            'config.report_columns.*.key' => ['required_with:config.report_columns', 'string', 'max:80'],
            'config.report_columns.*.label' => ['nullable', 'string', 'max:80'],
            'config.report_columns.*.visible' => ['nullable', 'boolean'],
            'config.report_columns.*.align' => ['nullable', 'in:right,center,left'],
            'config.report_columns.*.width' => ['nullable', 'numeric', 'min:3', 'max:100'],
            'config.voucher_notes_max_chars' => ['nullable', 'integer', 'min:20', 'max:100'],
            'config.sales_customer_table_gap' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'config.qr_size' => ['nullable', 'numeric', 'min:8', 'max:60'],
            'config.customer_name_font_size' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'config.qr_position' => ['nullable', Rule::in(['right', 'center', 'left'])],
        ]));
    }

    private function allowedTypesForCurrentWorkspace(): ?array
    {
        if (current_workspace()?->isMain()) {
            return PrintDocumentTypes::mainWorkspaceTypes();
        }

        return current_workspace_is_no_stock()
            ? null
            : array_values(array_diff(array_keys(PrintDocumentTypes::ALL), PrintDocumentTypes::NO_STOCK_TYPES));
    }

    private function activeTypesForCurrentWorkspace(): array
    {
        $allowedTypes = $this->allowedTypesForCurrentWorkspace();

        return collect(PrintDocumentTypes::ALL)
            ->filter(fn (array $meta, string $type) => ($meta['active'] ?? false) && ($allowedTypes === null || in_array($type, $allowedTypes, true)))
            ->keys()
            ->all();
    }

    private function ensureTypeAllowedInCurrentWorkspace(string $type): void
    {
        $allowedTypes = $this->allowedTypesForCurrentWorkspace();

        abort_if($allowedTypes !== null && ! in_array($type, $allowedTypes, true), 404);
    }

    private function persist(PrintTemplate $printTemplate, array $validated): void
    {
        DB::transaction(function () use ($printTemplate, $validated) {
            $hasAnotherDefault = PrintTemplate::forType($validated['type'])
                ->when($printTemplate->exists, fn ($query) => $query->whereKeyNot($printTemplate->getKey()))
                ->where('is_default', true)
                ->lockForUpdate()
                ->first(['id']) !== null;

            // لا نترك نوع مستند لديه تصاميم محفوظة من دون تصميم فعّال للطباعة.
            $isDefault = (bool) ($validated['is_default'] ?? false) || ! $hasAnotherDefault;

            if ($isDefault) {
                PrintTemplate::forType($validated['type'])
                    ->when($printTemplate->exists, fn ($q) => $q->where('id', '!=', $printTemplate->id))
                    ->lockForUpdate()
                    ->update(['is_default' => false]);
            }

            $storedConfig = $printTemplate->exists ? ($printTemplate->config ?? []) : [];
            $config = self::mergeConfigFor($validated['type'], array_merge($storedConfig, $validated['config']));
            unset($config['_document_type']);

            $printTemplate->fill([
                'document_type' => $validated['type'],
                'name' => $validated['name'],
                'is_default' => $isDefault,
                'config' => $config,
            ])->save();
        });
    }

    public function sampleSalesInvoice(): SalesInvoice
    {
        $invoice = new SalesInvoice([
            'invoice_no' => 'SI-2026-000123',
            'status' => 'posted',
            'tax_mode' => 'exclusive',
            'payment_method' => 'cash',
            'payment_allocations' => [
                ['method' => 'cash', 'cash_account_id' => 1, 'card_type_id' => null, 'amount' => 3000],
                ['method' => 'card', 'cash_account_id' => 2, 'card_type_id' => 1, 'amount' => 2175],
            ],
            'subtotal' => 4500,
            'tax' => 675,
            'total' => 5175,
            'notes' => 'هذه فاتورة تجريبية لمعاينة تصميم الطباعة.',
        ]);
        $invoice->setRelation('customer', new Customer([
            'name' => 'عميل تجريبي',
            'number' => 1042,
            'phone' => '0500000000',
            'address' => 'الرياض - حي العليا',
            'tax_number' => '300987654300003',
            'commercial_register' => '1010101010',
        ]));
        $invoice->setRelation('seller', new Employee(['name' => 'موظف المبيعات']));
        $invoice->setRelation('createdBy', new Employee(['name' => 'منشئ الفاتورة']));
        $invoice->setRelation('commissionEntries', collect());

        $ringsCategory = new ProductCategory(['name' => 'خواتم']);
        $braceletsCategory = new ProductCategory(['name' => 'أساور']);
        $diamondDef = new ProductVariantDefinition(['name' => 'الماس', 'unit' => 'قيراط', 'value_type' => 'number']);

        $itemOne = new JewelryItem([
            'item_code' => 'P-R000001', 'name' => 'خاتم كلاسيك', 'karat' => 21, 'weight_g' => 6.5,
            'extra_number' => 'EX-1201', 'model_number' => 'MD-450',
        ]);
        $itemOne->setRelation('category', $ringsCategory);
        $itemOne->setRelation('images', collect());
        $diamondOne = new ItemVariantValue(['value' => '0.52']);
        $diamondOne->setRelation('definition', $diamondDef);
        $itemOne->setRelation('variantValues', collect([$diamondOne]));
        $lineOne = new SalesInvoiceLine(['qty' => 1, 'unit_price' => 3000, 'line_total' => 3000]);
        $lineOne->setRelation('jewelryItem', $itemOne);

        $itemTwo = new JewelryItem([
            'item_code' => 'P-B000002', 'name' => 'سوار ذهبي', 'karat' => 18, 'weight_g' => 4.2,
            'extra_number' => 'EX-1305', 'model_number' => 'MD-812',
        ]);
        $itemTwo->setRelation('category', $braceletsCategory);
        $itemTwo->setRelation('images', collect());
        $diamondTwo = new ItemVariantValue(['value' => '0.30']);
        $diamondTwo->setRelation('definition', $diamondDef);
        $itemTwo->setRelation('variantValues', collect([$diamondTwo]));
        $lineTwo = new SalesInvoiceLine(['qty' => 1, 'unit_price' => 1500, 'line_total' => 1500]);
        $lineTwo->setRelation('jewelryItem', $itemTwo);

        $invoice->setRelation('lines', collect([$lineOne, $lineTwo]));

        return $invoice;
    }

    /**
     * بيانات تجريبية عامة لمعاينة قوالب الطباعة للأنواع الثمانية الأخرى (غير فاتورة البيع).
     *
     * @return array{0: PrintSummary, 1: Collection<int, PrintableLine>}
     */
    /**
     * بيانات تجريبية لمعاينة سند نقل المعرض (عادي/مصوّر) — كائنات غير محفوظة بالقاعدة.
     */
    private function sampleTransferVoucher(): array
    {
        $exhibition = new \App\Models\Exhibition(['name' => 'معرض تجريبي', 'code' => 'EXH-DEMO-0001']);
        $voucher = new \App\Models\ExhibitionTransferVoucher([
            'voucher_type' => 'transfer',
            'source_kind' => 'inventory',
            'voucher_no' => 'EXH-DEMO-0001-TV-0001',
            'notes' => 'سند تجريبي لمعاينة تصميم الطباعة.',
        ]);
        $voucher->voucher_date = now();
        $voucher->setRelation('createdBy', new \App\Models\Employee(['name' => 'مدير النظام']));

        $svg = fn (string $label) => 'data:image/svg+xml;utf8,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300"><rect width="300" height="300" fill="#e2e8f0"/><text x="150" y="160" font-size="28" text-anchor="middle" fill="#64748b">'.$label.'</text></svg>');

        $make = function (string $code, string $name, string $karat, float $weight, float $price, float $declared, bool $withImage) use ($svg) {
            $product = new \App\Models\ExhibitionProduct([
                'item_code' => $code, 'name' => $name, 'karat' => $karat, 'weight_g' => $weight,
                'diamond_weight' => 0.4, 'cost_price' => $price * 0.7, 'quantity' => 1, 'source_type' => $withImage ? 'inventory' : 'external',
            ]);
            $product->setRelation('category', new ProductCategory(['name' => 'خواتم']));
            $product->setRelation('variantValues', collect());
            $product->setRelation('exhibitionSupplier', $withImage ? null : new \App\Models\ExhibitionSupplier(['name' => 'مورد تجريبي']));
            $image = new \App\Models\LineImage(['path' => 'sample']);
            $image->setAttribute('preview_url', $svg($code));
            $product->setRelation('images', $withImage ? collect([$image]) : collect());

            $line = new \App\Models\ExhibitionTransferVoucherItem(['exhibition_price' => $price, 'declared_value' => $declared]);
            $line->setRelation('exhibitionProduct', $product);

            return $line;
        };

        $lines = collect([
            $make('DEMO-0001', 'خاتم تجريبي', '21', 8.2, 900, 600, true),
            $make('DEMO-0002', 'سوار تجريبي', '18', 12.5, 1500, 1000, true),
            $make('DEMO-0003', 'عقد تجريبي', '21', 20.0, 2100, 1400, true),
            $make('DEMO-0004', 'قطعة خارجية', '18', 5.0, 700, 450, false),
        ]);

        return compact('voucher', 'exhibition', 'lines');
    }

    private function samplePriceQuote(): array
    {
        $lines = collect([
            new PrintableLine((object) ['name' => 'عقد وسواره', 'karat' => 21, 'weight_g' => 29.9, 'pre_tax' => 13043.48], 13043.48, 13043.48),
            new PrintableLine((object) ['name' => 'خاتم', 'karat' => 18, 'weight_g' => 2.1, 'pre_tax' => 869.57], 869.57, 869.57),
        ]);

        return [new PrintSummary(
            docNo: 'PQ-2026-000001',
            docDate: now(),
            status: 'active',
            partyName: 'عميل تجريبي',
            subtotal: 13913.05,
            tax: 2086.95,
            total: 16000.00,
            partyPhone: '0500000000',
            partyDocument: 'هوية وطنية — 1000000000',
        ), $lines];
    }

    private function sampleGeneric(string $type): array
    {
        $category = new ProductCategory(['name' => 'خواتم']);
        $diamondDef = new ProductVariantDefinition(['name' => 'الماس', 'unit' => 'قيراط', 'value_type' => 'number']);

        $makeItem = function (string $code, string $name, float $weight) use ($category, $diamondDef) {
            $item = new JewelryItem(['item_code' => $code, 'name' => $name, 'karat' => 18, 'weight_g' => $weight, 'extra_number' => 'EX-1001', 'model_number' => 'MD-100']);
            $item->setRelation('category', $category);
            $item->setRelation('images', collect());
            $diamond = new ItemVariantValue(['value' => '0.40']);
            $diamond->setRelation('definition', $diamondDef);
            $item->setRelation('variantValues', collect([$diamond]));

            return $item;
        };

        $lines = collect([
            new PrintableLine($makeItem('DEMO-0001', 'خاتم تجريبي', 5.2), 1500.00, 1500.00),
            new PrintableLine($makeItem('DEMO-0002', 'قطعة تجريبية أخرى', 3.1), 2200.00, 2200.00),
        ]);

        $summary = new PrintSummary(
            docNo: 'DEMO-0001',
            docDate: now(),
            status: 'draft',
            partyName: 'طرف تجريبي',
            subtotal: 3700.00,
            tax: 0,
            total: 3700.00,
            notes: 'هذا مستند تجريبي لمعاينة تصميم الطباعة — '.PrintDocumentTypes::label($type).'.',
            taxMode: in_array($type, ['purchase_invoice', 'quotation'], true) ? 'exclusive' : null,
        );

        return [$summary, $lines];
    }
}
