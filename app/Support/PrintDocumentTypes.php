<?php

namespace App\Support;

class PrintDocumentTypes
{
    public const MAIN_WORKSPACE_TYPES = [
        'employee_reports_report',
        'main_accounting_chart_report',
        'main_branch_reports_report',
        'main_financial_statement_report',
        'main_balance_sheet_report',
        'main_income_statement_report',
        'main_trial_balance_report',
    ];

    /**
     * المستندات التي تُطبع افتراضيًا على A5 (أفقي)، وكل ما عداها A4. هذا هو المصدر الوحيد لقرار
     * مقاس الورق الافتراضي — قالب جديد أو غير مخصَّص يبدأ من هنا، ومن حفظ مقاسًا بنفسه يُحترم.
     */
    public const A5_TYPES = [
        'receipt_voucher',
        'payment_voucher',
        'sales_invoice',
        'price_quote',
        'sales_return',
        'purchase_invoice',
        'quotation',
        'offer_voucher',
        'offer_return',
        'customer_reservation',
    ];

    /**
     * قيمة خاصية CSS size لـ@page: اسم الورق المعياري (A4 / A5 landscape) بدل الأرقام عند التطابق، لأن
     * المتصفح يطابق اسم الورق مع ورق الطابعة أدق من مطابقة الملّيمترات (قد تختلف الطابعة بكسور المليمتر).
     */
    public static function cssPageSize(float $widthMm, float $heightMm): string
    {
        $w = (int) round($widthMm);
        $h = (int) round($heightMm);

        return match (true) {
            [$w, $h] === [210, 297] => 'A4',
            [$w, $h] === [297, 210] => 'A4 landscape',
            [$w, $h] === [148, 210] => 'A5',
            [$w, $h] === [210, 148] => 'A5 landscape',
            default => $widthMm.'mm '.$heightMm.'mm',
        };
    }

    /** أنواع تُطبع بقالب فاتورة البيع (print.sales-invoice) وتتشارك مفاتيح إعداداته «sales_*». */
    public static function usesSalesLayout(string $type): bool
    {
        return in_array($type, ['sales_invoice', 'price_quote'], true);
    }

    public static function defaultPageSize(string $type): string
    {
        return in_array($type, self::A5_TYPES, true) ? 'A5_landscape' : 'A4';
    }

    /** @return array{page_size: string, page_width: int, page_height: int} */
    public static function pageDimensions(string $pageSize): array
    {
        return match ($pageSize) {
            'A5_landscape' => ['page_size' => 'A5_landscape', 'page_width' => 210, 'page_height' => 148],
            'A5' => ['page_size' => 'A5', 'page_width' => 148, 'page_height' => 210],
            default => ['page_size' => 'A4', 'page_width' => 210, 'page_height' => 297],
        };
    }

    public const FAMILIES = [
        'invoices' => ['label' => 'الفواتير ومستندات القطع', 'icon' => 'receipt-text', 'description' => 'فواتير البيع والشراء والمرتجعات وسندات العرض والأمانة.'],
        'vouchers' => ['label' => 'السندات المالية', 'icon' => 'landmark', 'description' => 'سندات القبض والصرف وصرف مستحقات العملاء.'],
        'financial' => ['label' => 'التقارير المالية والحسابات', 'icon' => 'chart-no-axes-combined', 'description' => 'القوائم المالية والقيود وكشوف الحساب والأرصدة.'],
        'inventory' => ['label' => 'تقارير المخزون', 'icon' => 'boxes', 'description' => 'حركة المخزون وحالات القطع والتسعير ومصادرها.'],
        'operations' => ['label' => 'التقارير التشغيلية', 'icon' => 'chart-column', 'description' => 'المبيعات والمشتريات والضريبة والمعارض والعمولات والإقفالات.'],
    ];

    /**
     * 'kind' يفرّق بين نوعين من الريندرة: 'document' (مستند مفرد بأسطر قطع — print.document/
     * print.sales-invoice) و'report' (جدول عام متعدد الصفوف — print.report، يشمل التقارير
     * وكشوفات الحساب).
     */
    public const ALL = [
        'purchase_invoice' => ['label' => 'فاتورة الشراء', 'icon' => 'shopping-cart', 'active' => true, 'kind' => 'document'],
        'purchase_return' => ['label' => 'مرتجع الشراء', 'icon' => 'undo-2', 'active' => true, 'kind' => 'document'],
        'offer_voucher' => ['label' => 'سند العرض', 'icon' => 'gift', 'active' => true, 'kind' => 'document'],
        'offer_return' => ['label' => 'مرتجع سند العرض', 'icon' => 'undo-2', 'active' => true, 'kind' => 'document'],
        'customer_payout' => ['label' => 'سند صرف العميل', 'icon' => 'banknote', 'active' => true, 'kind' => 'voucher'],
        'price_quote' => ['label' => 'عرض السعر', 'icon' => 'tags', 'active' => true, 'kind' => 'document'],
        'price_quote_return' => ['label' => 'مرتجع عرض السعر', 'icon' => 'undo-2', 'active' => true, 'kind' => 'document'],
        'quotation' => ['label' => 'سند الأمانة', 'icon' => 'shield-check', 'active' => true, 'kind' => 'document'],
        'quotation_return' => ['label' => 'مرتجع سند الأمانة', 'icon' => 'undo-2', 'active' => true, 'kind' => 'document'],
        'customer_reservation' => ['label' => 'حجز العربون', 'icon' => 'calendar-heart', 'active' => true, 'kind' => 'document'],
        'sales_invoice' => ['label' => 'فاتورة البيع', 'icon' => 'receipt', 'active' => true, 'kind' => 'document'],
        'sales_return' => ['label' => 'مرتجع البيع', 'icon' => 'undo-2', 'active' => true, 'kind' => 'document'],
        'exhibition_sale_invoice' => ['label' => 'فاتورة بيع المعرض', 'icon' => 'receipt', 'active' => true, 'kind' => 'document'],
        'exhibition_sale_return' => ['label' => 'مرتجع بيع المعرض', 'icon' => 'undo-2', 'active' => true, 'kind' => 'document'],
        'exhibition_transfer_voucher' => ['label' => 'سند نقل معرض — عادي', 'icon' => 'arrow-left-right', 'active' => false, 'kind' => 'document'],
        'exhibition_transfer_voucher_illustrated' => ['label' => 'سند نقل معرض — مصوّر', 'icon' => 'image', 'active' => false, 'kind' => 'document'],
        'journal_entry' => ['label' => 'القيد اليومي', 'icon' => 'book-text', 'active' => true, 'kind' => 'report'],

        'inventory_report' => ['label' => 'تقرير المخزون', 'icon' => 'boxes', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'inventory_report_overview' => ['label' => 'تقرير المخزون — نظرة عامة', 'icon' => 'layout-grid', 'active' => true, 'kind' => 'report'],
        'inventory_report_pricing_issues' => ['label' => 'تقرير المخزون — مشاكل التسعير', 'icon' => 'triangle-alert', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'inventory_report_stagnant' => ['label' => 'تقرير المخزون — القطع الراكدة', 'icon' => 'clock', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'inventory_report_source' => ['label' => 'تقرير المخزون — حسب مصدر القطعة', 'icon' => 'layers', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'inventory_report_party' => ['label' => 'تقرير المخزون — قطع مورد أو عميل', 'icon' => 'users', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'purchases_report' => ['label' => 'تقرير المشتريات', 'icon' => 'shopping-cart', 'active' => true, 'kind' => 'report'],
        'vat_report' => ['label' => 'تقرير ضريبة القيمة المضافة', 'icon' => 'percent', 'active' => true, 'kind' => 'report'],
        'vat_sales_detail_report' => ['label' => 'كشف ضريبة المبيعات التفصيلي', 'icon' => 'receipt', 'active' => true, 'kind' => 'report'],
        'vat_purchases_detail_report' => ['label' => 'كشف ضريبة المشتريات التفصيلي', 'icon' => 'shopping-cart', 'active' => true, 'kind' => 'report'],
        'gold_sales_report' => ['label' => 'تقارير المبيعات — الصفرية والمشغول', 'icon' => 'bar-chart-3', 'active' => true, 'kind' => 'report'],
        'gold_sales_report_payments' => ['label' => 'تقارير المبيعات — نقد وشبكة وتحويل', 'icon' => 'wallet', 'active' => true, 'kind' => 'report'],
        'scrap_report' => ['label' => 'تقرير الكسر', 'icon' => 'scale', 'active' => true, 'kind' => 'report'],
        'vat_return' => ['label' => 'الإقرار الضريبي', 'icon' => 'landmark', 'active' => true, 'kind' => 'report'],
        'sales_profit_report' => ['label' => 'تقرير المبيعات والأرباح', 'icon' => 'trending-up', 'active' => true, 'kind' => 'report'],
        'sales_profit_report_overview' => ['label' => 'تقرير المبيعات — نظرة عامة', 'icon' => 'layout-grid', 'active' => true, 'kind' => 'report'],
        'sales_profit_report_losses' => ['label' => 'تقرير المبيعات — الفواتير الخاسرة', 'icon' => 'trending-down', 'active' => true, 'kind' => 'report'],

        'consignment_report' => ['label' => 'تقرير سندات الأمانة', 'icon' => 'clipboard-list', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'consignment_report_overview' => ['label' => 'تقرير سندات الأمانة — نظرة عامة', 'icon' => 'layout-grid', 'active' => true, 'kind' => 'report'],
        'consignment_report_overdue' => ['label' => 'تقرير سندات الأمانة — المتأخرة', 'icon' => 'clock', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'consignment_report_all_vouchers' => ['label' => 'تقرير سندات الأمانة — سجل كل السندات', 'icon' => 'file-text', 'active' => true, 'kind' => 'report'],

        'offer_vouchers_report' => ['label' => 'تقرير سندات العرض', 'icon' => 'gift', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'offer_vouchers_report_overview' => ['label' => 'تقرير سندات العرض — نظرة عامة', 'icon' => 'layout-grid', 'active' => true, 'kind' => 'report'],
        'offer_vouchers_report_unpaid' => ['label' => 'تقرير سندات العرض — المستحق غير المسدد', 'icon' => 'clock', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'offer_vouchers_report_party' => ['label' => 'تقرير سندات العرض — مورد أو عميل معيّن', 'icon' => 'users', 'active' => true, 'kind' => 'report', 'has_variants' => true],
        'offer_vouchers_report_all_vouchers' => ['label' => 'تقرير سندات العرض — سجل كل السندات', 'icon' => 'file-text', 'active' => true, 'kind' => 'report'],

        'daily_closing_report' => ['label' => 'تقرير الإقفال الشهري', 'icon' => 'lock', 'active' => true, 'kind' => 'report'],
        'daily_closing_range_report' => ['label' => 'كشف إقفالات لفترة', 'icon' => 'calendar-days', 'active' => true, 'kind' => 'report'],
        'customer_statement' => ['label' => 'كشف حساب عميل', 'icon' => 'receipt', 'active' => true, 'kind' => 'report'],
        'supplier_statement' => ['label' => 'كشف حساب مورد', 'icon' => 'receipt', 'active' => true, 'kind' => 'report'],
        'employee_statement' => ['label' => 'كشف حساب موظف', 'icon' => 'receipt', 'active' => true, 'kind' => 'report'],
        'payroll_run' => ['label' => 'مسيّر الرواتب', 'icon' => 'wallet', 'active' => true, 'kind' => 'report'],
        'aging_report' => ['label' => 'تقرير أعمار الديون', 'icon' => 'hourglass', 'active' => true, 'kind' => 'report'],
        'exhibitions_report' => ['label' => 'تقرير المعارض', 'icon' => 'building-2', 'active' => true, 'kind' => 'report'],
        'commissions_report' => ['label' => 'تقرير عمولات المبيعات', 'icon' => 'badge-percent', 'active' => true, 'kind' => 'report'],
        'gold_weight_report' => ['label' => 'تقرير حركة الوزن', 'icon' => 'scale', 'active' => true, 'kind' => 'report'],
        'daily_position_report' => ['label' => 'تقرير الموقف اليومي', 'icon' => 'chart-no-axes-combined', 'active' => true, 'kind' => 'report'],

        'payment_voucher' => ['label' => 'سند الصرف', 'icon' => 'arrow-up-from-line', 'active' => true, 'kind' => 'voucher'],
        'receipt_voucher' => ['label' => 'سند القبض', 'icon' => 'arrow-down-to-line', 'active' => true, 'kind' => 'voucher'],

        'trial_balance_report' => ['label' => 'ميزان المراجعة', 'icon' => 'scale', 'active' => true, 'kind' => 'report'],
        'balance_sheet_report' => ['label' => 'الميزانية العمومية', 'icon' => 'landmark', 'active' => true, 'kind' => 'report'],
        'income_statement_report' => ['label' => 'قائمة الدخل', 'icon' => 'trending-up', 'active' => true, 'kind' => 'report'],
        'cash_flow_report' => ['label' => 'قائمة التدفقات النقدية', 'icon' => 'wallet', 'active' => true, 'kind' => 'report'],
        'general_ledger_report' => ['label' => 'دفتر الأستاذ', 'icon' => 'book-open', 'active' => true, 'kind' => 'report'],
        'party_balances_report' => ['label' => 'أرصدة الأطراف', 'icon' => 'users-round', 'active' => true, 'kind' => 'report'],
        'main_accounting_chart_report' => ['label' => 'شجرة الحسابات المجمعة', 'icon' => 'list-tree', 'active' => true, 'kind' => 'report'],
        'main_branch_reports_report' => ['label' => 'تقارير الفروع', 'icon' => 'git-branch', 'active' => true, 'kind' => 'report'],
        'main_financial_statement_report' => ['label' => 'القوائم المالية المجمعة', 'icon' => 'landmark', 'active' => true, 'kind' => 'report'],
        'main_balance_sheet_report' => ['label' => 'الميزانية العمومية المجمعة', 'icon' => 'landmark', 'active' => true, 'kind' => 'report'],
        'main_income_statement_report' => ['label' => 'قائمة الدخل المجمعة', 'icon' => 'trending-up', 'active' => true, 'kind' => 'report'],
        'main_trial_balance_report' => ['label' => 'ميزان المراجعة المجمع', 'icon' => 'scale', 'active' => true, 'kind' => 'report'],
        'employee_reports_report' => ['label' => 'تقارير الموظفين', 'icon' => 'users-round', 'active' => true, 'kind' => 'report'],
    ];

    public static function label(string $type): string
    {
        return self::ALL[$type]['label'] ?? $type;
    }

    /**
     * العنوان الظاهر داخل الورقة عند إنشاء قالب جديد أو عند فتح قالب قديم
     * لم يحفظ عنوانًا مخصصًا بعد.
     */
    public static function defaultPrintTitle(string $type): string
    {
        return [
            'purchase_invoice' => 'فاتورة شراء',
            'purchase_return' => 'مرتجع فاتورة شراء',
            'offer_voucher' => 'سند عرض',
            'offer_return' => 'مرتجع سند عرض',
            'price_quote' => 'عرض سعر',
            'price_quote_return' => 'مرتجع عرض سعر',
            'quotation' => 'سند أمانة',
            'quotation_return' => 'مرتجع سند أمانة',
            'customer_reservation' => 'حجز عربون',
            'sales_invoice' => 'فاتورة بيع مبسطة',
            'sales_return' => 'مرتجع البيع',
            'exhibition_sale_invoice' => 'فاتورة بيع معرض',
            'exhibition_sale_return' => 'مرتجع بيع معرض',
            'exhibition_transfer_voucher' => 'سند نقل قطع للمعرض',
            'exhibition_transfer_voucher_illustrated' => 'سند نقل قطع للمعرض (مصوّر)',
            'receipt_voucher' => 'سند قبض نقدي',
            'payment_voucher' => 'سند صرف نقدي',
            'customer_payout' => 'سند صرف العميل',
        ][$type] ?? self::label($type);
    }

    public static function labelEnglish(string $type): string
    {
        return [
            'inventory_report' => 'Inventory Report',
            'inventory_report_overview' => 'Inventory Overview',
            'inventory_report_pricing_issues' => 'Inventory Pricing Issues',
            'inventory_report_stagnant' => 'Stagnant Inventory Report',
            'inventory_report_source' => 'Inventory by Source',
            'inventory_report_party' => 'Inventory by Party',
            'purchases_report' => 'Purchases Report',
            'vat_report' => 'VAT Report',
            'vat_sales_detail_report' => 'Detailed Sales VAT Statement',
            'vat_purchases_detail_report' => 'Detailed Purchases VAT Statement',
            'gold_sales_report' => 'Zero-rated and Worked Gold Sales',
            'gold_sales_report_payments' => 'Sales by Payment Method',
            'scrap_report' => 'Scrap Gold Purchases',
            'vat_return' => 'VAT Return',
            'sales_profit_report' => 'Sales and Profit Report',
            'sales_profit_report_overview' => 'Sales Overview',
            'sales_profit_report_losses' => 'Loss-Making Sales Report',
            'consignment_report' => 'Consignment Report',
            'consignment_report_overview' => 'Consignment Overview',
            'consignment_report_overdue' => 'Overdue Consignments Report',
            'consignment_report_all_vouchers' => 'All Consignment Vouchers',
            'offer_vouchers_report' => 'Offer Vouchers Report',
            'offer_vouchers_report_overview' => 'Offer Vouchers Overview',
            'offer_vouchers_report_unpaid' => 'Unpaid Offer Vouchers',
            'offer_vouchers_report_party' => 'Offer Vouchers by Party',
            'offer_vouchers_report_all_vouchers' => 'All Offer Vouchers',
            'daily_closing_report' => 'Monthly Closing Report',
            'daily_closing_range_report' => 'Closing Report by Period',
            'customer_statement' => 'Customer Statement',
            'supplier_statement' => 'Supplier Statement',
            'employee_statement' => 'Employee Statement',
            'payroll_run' => 'Payroll Run',
            'aging_report' => 'Aging Report',
            'exhibitions_report' => 'Exhibitions Report',
            'commissions_report' => 'Sales Commissions Report',
            'gold_weight_report' => 'Gold Weight Movement Report',
            'daily_position_report' => 'Daily Position Report',
            'trial_balance_report' => 'Trial Balance',
            'balance_sheet_report' => 'Balance Sheet',
            'income_statement_report' => 'Income Statement',
            'cash_flow_report' => 'Cash Flow Statement',
            'general_ledger_report' => 'General Ledger',
            'party_balances_report' => 'Party Balances',
            'main_accounting_chart_report' => 'Consolidated Chart of Accounts',
            'main_branch_reports_report' => 'Branch Reports',
            'main_financial_statement_report' => 'Consolidated Financial Statements',
            'main_balance_sheet_report' => 'Consolidated Balance Sheet',
            'main_income_statement_report' => 'Consolidated Income Statement',
            'main_trial_balance_report' => 'Consolidated Trial Balance',
            'employee_reports_report' => 'Employee Reports',
            'journal_entry' => 'Journal Entry',
            'exhibition_sale_invoice' => 'Exhibition Sale Invoice',
            'exhibition_sale_return' => 'Exhibition Sale Return',
            'exhibition_transfer_voucher' => 'Exhibition Transfer Voucher',
            'exhibition_transfer_voucher_illustrated' => 'Exhibition Transfer Voucher (Illustrated)',
        ][$type] ?? ucwords(str_replace('_', ' ', $type));
    }

    public static function isActive(string $type): bool
    {
        return self::ALL[$type]['active'] ?? false;
    }

    public static function isValid(string $type): bool
    {
        return array_key_exists($type, self::ALL);
    }

    public static function isReport(string $type): bool
    {
        return (self::ALL[$type]['kind'] ?? 'document') === 'report';
    }

    public static function isVoucher(string $type): bool
    {
        return (self::ALL[$type]['kind'] ?? null) === 'voucher';
    }

    public static function family(string $type): string
    {
        if (in_array($type, ['purchase_invoice', 'purchase_return', 'offer_voucher', 'offer_return', 'price_quote', 'price_quote_return', 'quotation', 'quotation_return', 'customer_reservation', 'sales_invoice', 'sales_return', 'exhibition_sale_invoice', 'exhibition_sale_return', 'exhibition_transfer_voucher', 'exhibition_transfer_voucher_illustrated'], true)) {
            return 'invoices';
        }

        if (in_array($type, ['customer_payout', 'payment_voucher', 'receipt_voucher'], true)) {
            return 'vouchers';
        }

        if (in_array($type, ['inventory_report', 'inventory_report_overview', 'inventory_report_pricing_issues', 'inventory_report_stagnant', 'inventory_report_source', 'inventory_report_party', 'gold_weight_report'], true)) {
            return 'inventory';
        }

        if (in_array($type, ['journal_entry', 'customer_statement', 'supplier_statement', 'employee_statement', 'aging_report', 'trial_balance_report', 'balance_sheet_report', 'income_statement_report', 'cash_flow_report', 'general_ledger_report', 'party_balances_report', 'main_accounting_chart_report', 'main_branch_reports_report', 'main_financial_statement_report', 'main_balance_sheet_report', 'main_income_statement_report', 'main_trial_balance_report', 'employee_reports_report'], true)) {
            return 'financial';
        }

        return 'operations';
    }

    /** أنواع مستندات مساحة «وزن بدون مخزون» وحدها. */
    public const NO_STOCK_TYPES = ['price_quote', 'price_quote_return'];

    /** أنواع (أو بادئات أنواع) مستندات وتقارير لا وجود لها في «وزن بدون مخزون» لأن صفحاتها محجوبة هناك (انظر NoStockWorkspace). */
    public const NO_STOCK_IRRELEVANT_PREFIXES = [
        'purchase_invoice', 'purchase_return', 'offer_voucher', 'offer_return', 'customer_payout',
        'quotation', 'customer_reservation', 'exhibition_',
        'inventory_report', 'purchases_report', 'sales_profit_report', 'consignment_report', 'offer_vouchers_report',
        'exhibitions_report', 'gold_weight_report', 'vat_purchases_detail_report',
        'weight_balances_report', 'weight_purchases_report', 'weight_offers_report',
    ];

    /** هل النوع مخفي في المساحة الحالية لأن وحدته غير مفعّلة (انظر WorkspaceModules)؟ */
    public static function isNoStockIrrelevant(string $type): bool
    {
        return WorkspaceModules::printHidden($type);
    }

    /** أنواع الطباعة المتاحة لمساحة (غير رئيسية) حسب وحداتها المفعّلة. */
    public static function allowedForCurrentWorkspace(): array
    {
        return array_values(array_filter(array_keys(self::ALL), fn (string $type) => ! self::isNoStockIrrelevant($type)));
    }

    public static function mainWorkspaceTypes(): array
    {
        return self::MAIN_WORKSPACE_TYPES;
    }

    public static function grouped(bool $activeOnly = true, ?array $onlyTypes = null): array
    {
        $groups = collect(self::FAMILIES)->map(fn (array $family) => $family + ['types' => []])->all();
        $onlyTypes = $onlyTypes !== null ? array_flip($onlyTypes) : null;

        foreach (self::ALL as $type => $meta) {
            if ($onlyTypes !== null && ! isset($onlyTypes[$type])) {
                continue;
            }

            if ($activeOnly && ! ($meta['active'] ?? false)) {
                continue;
            }

            $family = self::family($type);
            $groups[$family]['types'][$type] = $meta + ['family' => $family];
        }

        return array_filter($groups, fn (array $group) => $group['types'] !== []);
    }

    public static function capabilities(string $type): array
    {
        $family = self::family($type);

        return [
            'family' => $family,
            'items_table' => $family === 'invoices',
            'voucher_fields' => $family === 'vouchers',
            'report_columns' => self::isReport($type),
            'payment_method' => self::usesSalesLayout($type),
            'mixed_payment' => self::usesSalesLayout($type),
            'inventory_fields' => $family === 'inventory',
            'financial_fields' => $family === 'financial',
        ];
    }

    /**
     * التقارير الجدولية اللي صفوفها قطع مجوهرات فعليًا (عمود "المتغيرات" له معنى فيها)،
     * بخلاف تقارير زي الإقفال الشهري أو كشوفات الحساب اللي صفوفها مش قطع.
     */
    public static function hasVariantsColumn(string $type): bool
    {
        return (bool) (self::ALL[$type]['has_variants'] ?? false);
    }
}
