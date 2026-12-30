<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class PrintColumnRegistry
{
    /**
     * الأعمدة المسموح للمستخدم باختيارها لكل تقرير. لا تُقبل مفاتيح من تقرير آخر عند الحفظ.
     * العرض والمحاذاة قيم ابتدائية ويمكن تعديلها من مصمم الطباعة.
     */
    private const COLUMNS = [
        // فاتورة البيع: العنصر الخامس = ظاهر افتراضيًا (الأعمدة الإضافية مخفية حتى يفعّلها المستخدم). 'variants' يتوسع لعمود لكل متغير.
        'sales_invoice' => [
            ['item_code', 'الصنف', 'right', 13], ['description', 'البيان', 'right', 43], ['weight', 'الوزن', 'right', 8], ['karat', 'العيار', 'right', 6],
            ['variants', 'المتغيرات', 'center', 7], ['stones_weight', 'وزن الفصوص', 'right', 9, false], ['customer_code', 'رمز العميل', 'center', 9], ['total', 'القيمة', 'left', 11],
            ['category', 'التصنيف', 'right', 12, false], ['qty', 'الكمية', 'center', 6, false], ['unit_price', 'سعر الوحدة', 'left', 10, false],
            ['gold_price', 'سعر الجرام', 'left', 9, false], ['making_fee', 'المصنعية', 'left', 9, false], ['line_tax', 'الضريبة', 'left', 9, false],
        ],
        'main_accounting_chart_report' => [['branch', 'الفرع', 'right', 16], ['code', 'الكود', 'center', 12], ['name', 'الحساب', 'right', 30], ['type', 'النوع', 'right', 12], ['debit', 'مدين', 'left', 10], ['credit', 'دائن', 'left', 10], ['closing_balance', 'الصافي', 'left', 10]],
        'main_branch_reports_report' => [['branch', 'الفرع', 'right', 18], ['sales_total', 'المبيعات', 'left', 12], ['returned_value', 'المرتجعات', 'left', 12], ['purchases_total', 'المشتريات', 'left', 12], ['cash_balance', 'الصناديق', 'left', 12], ['inventory_cost', 'المخزون', 'left', 12], ['net_profit', 'صافي الربح', 'left', 12]],
        'main_financial_statement_report' => [['code', 'الكود', 'center', 16], ['name', 'البند', 'right', 60], ['balance', 'الرصيد', 'left', 24]],
        'main_balance_sheet_report' => [['code', 'الكود', 'center', 16], ['name', 'البند', 'right', 60], ['balance', 'الرصيد', 'left', 24]],
        'main_income_statement_report' => [['code', 'الكود', 'center', 16], ['name', 'البند', 'right', 60], ['balance', 'المبلغ', 'left', 24]],
        'main_trial_balance_report' => [['code', 'الكود', 'center', 14], ['name', 'البند', 'right', 42], ['debit', 'مدين', 'left', 14], ['credit', 'دائن', 'left', 14], ['balance', 'الرصيد', 'left', 16]],
        'journal_entry' => [['line_no', '#', 'center', 6], ['account', 'الحساب', 'right', 34], ['description', 'البيان', 'right', 28], ['debit', 'مدين', 'left', 16], ['credit', 'دائن', 'left', 16]],
        'trial_balance_report' => [['code', 'الكود', 'center', 14], ['name', 'الحساب', 'right', 30], ['debit', 'مدين', 'left', 14], ['credit', 'دائن', 'left', 14], ['closing_debit', 'الختامي مدين', 'left', 14], ['closing_credit', 'الختامي دائن', 'left', 14]],
        'balance_sheet_report' => [['name', 'الحساب', 'right', 70], ['balance', 'الرصيد', 'left', 30]],
        'income_statement_report' => [['label', 'البند', 'right', 70], ['amount', 'المبلغ', 'left', 30]],
        'cash_flow_report' => [['label', 'البند', 'right', 70], ['amount', 'المبلغ', 'left', 30]],
        'general_ledger_report' => [['date', 'التاريخ', 'center', 13], ['entry_no', 'رقم القيد', 'center', 16], ['description', 'البيان', 'right', 27], ['debit', 'مدين', 'left', 14], ['credit', 'دائن', 'left', 14], ['balance', 'الرصيد', 'left', 16]],
        'party_balances_report' => [['name', 'الطرف', 'right', 70], ['balance', 'الرصيد', 'left', 30]],
        'daily_position_report' => [['name', 'الحساب', 'right', 70], ['balance', 'الرصيد', 'left', 30]],
        'customer_statement' => [['date', 'التاريخ', 'center', 14], ['ref_no', 'المرجع', 'center', 18], ['type', 'النوع', 'right', 22], ['description', 'البيان', 'right', 24], ['debit', 'مدين', 'left', 12], ['credit', 'دائن', 'left', 12], ['balance', 'الرصيد', 'left', 14]],
        'supplier_statement' => [['date', 'التاريخ', 'center', 14], ['ref_no', 'المرجع', 'center', 18], ['type', 'النوع', 'right', 22], ['description', 'البيان', 'right', 24], ['debit', 'مدين', 'left', 12], ['credit', 'دائن', 'left', 12], ['balance', 'الرصيد', 'left', 14]],
        'employee_statement' => [['date', 'التاريخ', 'center', 14], ['ref_no', 'المرجع', 'center', 18], ['type', 'النوع', 'right', 22], ['description', 'البيان', 'right', 24], ['debit', 'مدين', 'left', 12], ['credit', 'دائن', 'left', 12], ['balance', 'الرصيد', 'left', 14]],
        'payroll_run' => [['employee', 'الموظف', 'right', 20], ['base_salary', 'الأساسي', 'left', 8], ['allowances', 'البدلات', 'left', 8], ['commission', 'العمولة', 'left', 8], ['gross', 'الإجمالي', 'left', 9], ['gosi', 'التأمينات', 'left', 8], ['advance', 'السلفة', 'left', 8], ['late', 'غرامات التأخير', 'left', 9], ['other', 'خصومات أخرى', 'left', 9], ['net', 'الصافي', 'left', 9]],
        'aging_report' => [['name', 'الطرف', 'right', 34], ['balance', 'الرصيد', 'left', 18], ['last_activity', 'آخر حركة', 'center', 18], ['days_since', 'عدد الأيام', 'center', 14], ['bucket', 'الفئة العمرية', 'center', 16]],
        'daily_closing_report' => [['cash_account', 'الحساب النقدي', 'right', 24], ['opening_balance', 'الافتتاحي', 'left', 13], ['total_in', 'الداخل', 'left', 12], ['total_out', 'الخارج', 'left', 12], ['expected_closing_balance', 'الإقفال المتوقع', 'left', 14], ['counted_balance', 'المعدود', 'left', 12], ['variance', 'الفرق', 'left', 13]],
        'daily_closing_range_report' => [['date', 'الشهر', 'center', 12], ['cash_accounts_count', 'الحسابات', 'center', 10], ['total_in', 'الداخل', 'left', 11], ['total_out', 'الخارج', 'left', 11], ['expected_total', 'المتوقع', 'left', 12], ['counted_total', 'المعدود', 'left', 12], ['variance_total', 'الفرق', 'left', 11], ['closed_by', 'أغلق بواسطة', 'right', 13], ['status', 'الحالة', 'center', 10]],

        'inventory_report' => [['item_code', 'كود القطعة', 'center', 14], ['name', 'القطعة', 'right', 18], ['category', 'التصنيف', 'right', 13], ['status', 'الحالة', 'center', 11], ['warehouse', 'المستودع', 'right', 13], ['karat', 'العيار', 'center', 8], ['weight_g', 'الوزن', 'left', 10], ['cost', 'التكلفة', 'left', 11], ['sell_price', 'سعر البيع', 'left', 11], ['age_days', 'عمر المخزون', 'center', 10], ['variants', 'المتغيرات', 'right', 18]],
        'inventory_report_overview' => [['label', 'البيان', 'right', 55], ['count', 'عدد القطع', 'center', 20], ['value', 'القيمة', 'left', 25]],
        'inventory_report_pricing_issues' => [['item_code', 'كود القطعة', 'center', 16], ['name', 'القطعة', 'right', 22], ['category', 'التصنيف', 'right', 16], ['warehouse', 'المستودع', 'right', 16], ['cost', 'التكلفة', 'left', 14], ['sell_price', 'سعر البيع', 'left', 14], ['variants', 'المتغيرات', 'right', 20]],
        'inventory_report_stagnant' => [['item_code', 'كود القطعة', 'center', 15], ['name', 'القطعة', 'right', 20], ['category', 'التصنيف', 'right', 14], ['warehouse', 'المستودع', 'right', 13], ['karat', 'العيار', 'center', 8], ['weight_g', 'الوزن', 'left', 10], ['cost', 'التكلفة', 'left', 11], ['sell_price', 'سعر البيع', 'left', 11], ['status', 'الحالة', 'center', 10], ['age_days', 'عمر المخزون', 'center', 11], ['variants', 'المتغيرات', 'right', 18]],
        'inventory_report_source' => [['item_code', 'كود القطعة', 'center', 14], ['name', 'القطعة', 'right', 18], ['category', 'التصنيف', 'right', 13], ['warehouse', 'المستودع', 'right', 13], ['cost', 'التكلفة', 'left', 11], ['sell_price', 'سعر البيع', 'left', 11], ['status', 'الحالة', 'center', 10], ['source_doc', 'مستند المصدر', 'center', 14], ['source_party', 'طرف المصدر', 'right', 16], ['variants', 'المتغيرات', 'right', 18]],
        'inventory_report_party' => [['item_code', 'كود القطعة', 'center', 14], ['name', 'القطعة', 'right', 18], ['category', 'التصنيف', 'right', 13], ['warehouse', 'المستودع', 'right', 13], ['cost', 'التكلفة', 'left', 11], ['sell_price', 'سعر البيع', 'left', 11], ['status', 'الحالة', 'center', 10], ['source', 'المصدر', 'right', 14], ['source_doc', 'مستند المصدر', 'center', 14], ['variants', 'المتغيرات', 'right', 18]],
        'gold_weight_report' => [['karat', 'العيار', 'center', 12], ['stock_weight', 'وزن المخزون', 'left', 18], ['stock_items', 'قطع المخزون', 'center', 16], ['purchased_weight', 'وزن المشتريات', 'left', 18], ['sold_weight', 'وزن المبيعات', 'left', 18], ['net_weight', 'صافي الوزن', 'left', 18]],

        'purchases_report' => [['invoice_no', 'رقم الفاتورة', 'center', 15], ['date', 'التاريخ', 'center', 12], ['party', 'المورد', 'right', 20], ['items_count', 'القطع', 'center', 8], ['weight_g', 'الوزن', 'left', 9], ['subtotal', 'قبل الضريبة', 'left', 11], ['tax', 'الضريبة', 'left', 10], ['total', 'الإجمالي', 'left', 11], ['returned_value', 'المرتجع', 'left', 10], ['net_total', 'الصافي', 'left', 11]],
        'vat_report' => [['date', 'التاريخ', 'center', 14], ['entry_no', 'رقم القيد', 'center', 18], ['description', 'المستند', 'right', 36], ['debit', 'مدين', 'left', 16], ['credit', 'دائن', 'left', 16]],
        'vat_sales_detail_report' => [['invoice_no', 'رقم الفاتورة', 'center', 9], ['date', 'التاريخ', 'center', 7], ['party', 'اسم العميل', 'right', 12], ['tax_number', 'رقم السجل (الضريبي)', 'center', 12], ['sale_type', 'النوعية', 'right', 7], ['qty', 'الكمية', 'center', 4], ['weight_g', 'الوزن', 'left', 5], ['sales_value', 'قيمة المبيعات', 'left', 7], ['profit', 'الربح', 'left', 6], ['vat', 'الضريبة', 'left', 6], ['returned_value', 'المرتجع', 'left', 6], ['returned_vat', 'ضريبة المرتجع', 'left', 6], ['net_sales', 'صافي المبيعات', 'left', 7], ['net_vat', 'صافي الضريبة', 'left', 6]],
        'gold_sales_report' => [['invoice_no', 'رقم الفاتورة', 'center', 10], ['date', 'التاريخ', 'center', 8], ['party', 'العميل', 'right', 13], ['karats', 'العيار', 'center', 6], ['weight_g', 'الوزن (جم)', 'left', 7], ['sales_value', 'قيمة المبيعات', 'left', 8], ['vat', 'الضريبة', 'left', 7], ['total', 'الإجمالي', 'left', 8], ['returned_value', 'قيمة المرتجع', 'left', 8], ['returned_vat', 'ضريبة المرتجع', 'left', 7], ['net_sales', 'صافي المبيعات', 'left', 9], ['net_vat', 'صافي الضريبة', 'left', 9]],
        'vat_return' => [['no', 'الخانة', 'center', 6], ['label', 'البيان', 'right', 50], ['amount', 'المبلغ (ر.س)', 'left', 14], ['adjust', 'التعديلات (ر.س)', 'left', 14], ['vat', 'ضريبة القيمة المضافة (ر.س)', 'left', 16]],
        'scrap_report' => [['voucher_no', 'رقم السند', 'center', 11], ['date', 'التاريخ', 'center', 9], ['party', 'البائع', 'right', 15], ['id_number', 'رقم الهوية', 'center', 11], ['item', 'الصنف', 'right', 12], ['karat', 'العيار', 'center', 6], ['weight_g', 'الوزن (جم)', 'left', 8], ['pure_g', 'مكافئ عيار 24', 'left', 9], ['amount', 'المبلغ', 'left', 10], ['price_per_g', 'سعر الجرام', 'left', 9]],
        'gold_sales_report_payments' => [['invoice_no', 'رقم الفاتورة', 'center', 11], ['date', 'التاريخ', 'center', 9], ['party', 'العميل', 'right', 15], ['method', 'طريقة الدفع', 'center', 11], ['total', 'إجمالي الفاتورة', 'left', 10], ['deposit', 'العربون', 'left', 8], ['cash', 'نقدًا', 'left', 9], ['card', 'شبكة', 'left', 9], ['transfer', 'تحويل بنكي', 'left', 9], ['credit', 'آجل', 'left', 9]],
        'vat_purchases_detail_report' => [['invoice_no', 'رقم الفاتورة', 'center', 10], ['date', 'التاريخ', 'center', 8], ['party', 'اسم المورد', 'right', 13], ['tax_number', 'رقم السجل (الضريبي)', 'center', 12], ['purchase_type', 'النوعية', 'right', 7], ['qty', 'الكمية', 'center', 5], ['weight_g', 'الوزن', 'left', 6], ['purchase_value', 'قيمة المشتريات', 'left', 8], ['vat', 'الضريبة', 'left', 7], ['returned_value', 'المرتجع', 'left', 7], ['returned_vat', 'ضريبة المرتجع', 'left', 7], ['net_purchases', 'صافي المشتريات', 'left', 8], ['net_vat', 'صافي الضريبة', 'left', 7]],
        'sales_profit_report' => [['invoice_no', 'رقم الفاتورة', 'center', 14], ['date', 'التاريخ', 'center', 11], ['party', 'العميل', 'right', 18], ['items_count', 'القطع', 'center', 8], ['cost', 'التكلفة', 'left', 11], ['subtotal', 'المبيعات', 'left', 11], ['tax', 'الضريبة', 'left', 10], ['total', 'الإجمالي', 'left', 11], ['gross_profit', 'مجمل الربح', 'left', 11], ['net_profit', 'صافي الربح', 'left', 11]],
        'sales_profit_report_overview' => [['date', 'التاريخ', 'center', 20], ['invoices_count', 'عدد الفواتير', 'center', 20], ['subtotal', 'المبيعات', 'left', 20], ['gross_profit', 'مجمل الربح', 'left', 20], ['net_profit', 'صافي الربح', 'left', 20]],
        'sales_profit_report_losses' => [['invoice_no', 'رقم الفاتورة', 'center', 16], ['date', 'التاريخ', 'center', 13], ['party', 'العميل', 'right', 22], ['cost', 'التكلفة', 'left', 14], ['subtotal', 'المبيعات', 'left', 14], ['returned_value', 'المرتجعات', 'left', 14], ['net_profit', 'صافي الخسارة', 'left', 15]],
        'consignment_report' => [['quotation_no', 'رقم السند', 'center', 13], ['customer', 'العميل', 'right', 16], ['item_code', 'كود القطعة', 'center', 13], ['item_name', 'القطعة', 'right', 16], ['unit_price', 'القيمة', 'left', 11], ['issued_at', 'تاريخ التسليم', 'center', 12], ['days_open', 'الأيام', 'center', 8], ['aging_bucket', 'الفئة', 'center', 11], ['variants', 'المتغيرات', 'right', 18]],
        'consignment_report_overdue' => [['quotation_no', 'رقم السند', 'center', 13], ['customer', 'العميل', 'right', 16], ['item_code', 'كود القطعة', 'center', 13], ['item_name', 'القطعة', 'right', 16], ['unit_price', 'القيمة', 'left', 11], ['issued_at', 'تاريخ التسليم', 'center', 12], ['days_open', 'الأيام', 'center', 8], ['aging_bucket', 'الفئة', 'center', 11], ['variants', 'المتغيرات', 'right', 18]],
        'consignment_report_overview' => [['label', 'البيان', 'right', 55], ['count', 'العدد', 'center', 20], ['value', 'القيمة', 'left', 25]],
        'consignment_report_all_vouchers' => [['quotation_no', 'رقم السند', 'center', 18], ['customer', 'العميل', 'right', 26], ['date', 'التاريخ', 'center', 16], ['items_count', 'عدد القطع', 'center', 12], ['total', 'الإجمالي', 'left', 16], ['status', 'الحالة', 'center', 12]],
        'offer_vouchers_report' => [['item_code', 'كود القطعة', 'center', 11], ['item_name', 'القطعة', 'right', 13], ['party', 'الطرف', 'right', 13], ['voucher_no', 'رقم السند', 'center', 12], ['cost', 'التكلفة', 'left', 9], ['total_due', 'المستحق', 'left', 9], ['paid_amount', 'المدفوع', 'left', 9], ['remaining_amount', 'المتبقي', 'left', 9], ['item_status', 'حالة القطعة', 'center', 10], ['payout_status_label', 'حالة السداد', 'center', 10], ['sale_invoice_no', 'فاتورة البيع', 'center', 11], ['days_open', 'الأيام', 'center', 7], ['variants', 'المتغيرات', 'right', 15]],
        'offer_vouchers_report_party' => [['item_code', 'كود القطعة', 'center', 11], ['item_name', 'القطعة', 'right', 13], ['party', 'الطرف', 'right', 13], ['voucher_no', 'رقم السند', 'center', 12], ['cost', 'التكلفة', 'left', 9], ['total_due', 'المستحق', 'left', 9], ['paid_amount', 'المدفوع', 'left', 9], ['remaining_amount', 'المتبقي', 'left', 9], ['item_status', 'حالة القطعة', 'center', 10], ['payout_status_label', 'حالة السداد', 'center', 10], ['sale_invoice_no', 'فاتورة البيع', 'center', 11], ['days_open', 'الأيام', 'center', 7], ['variants', 'المتغيرات', 'right', 15]],
        'offer_vouchers_report_unpaid' => [['voucher_no', 'رقم السند', 'center', 11], ['party', 'الطرف', 'right', 13], ['item_code', 'كود القطعة', 'center', 11], ['item_name', 'القطعة', 'right', 13], ['cost', 'التكلفة', 'left', 9], ['paid_amount', 'المدفوع', 'left', 9], ['remaining_amount', 'المتبقي', 'left', 9], ['payout_status_label', 'حالة السداد', 'center', 10], ['sale_invoice_no', 'فاتورة البيع', 'center', 11], ['sold_at', 'تاريخ البيع', 'center', 11], ['days_open', 'الأيام', 'center', 7], ['aging_bucket', 'الفئة', 'center', 10], ['variants', 'المتغيرات', 'right', 15]],
        'offer_vouchers_report_overview' => [['party', 'الطرف', 'right', 30], ['party_type', 'النوع', 'center', 15], ['count', 'العدد', 'center', 12], ['paid', 'المدفوع', 'left', 20], ['value', 'القيمة', 'left', 23]],
        'offer_vouchers_report_all_vouchers' => [['voucher_no', 'رقم السند', 'center', 18], ['party', 'الطرف', 'right', 24], ['date', 'التاريخ', 'center', 15], ['timing', 'توقيت السداد', 'center', 15], ['items_count', 'عدد القطع', 'center', 12], ['total', 'الإجمالي', 'left', 16], ['status', 'الحالة', 'center', 12]],
        'exhibitions_report' => [['code', 'الكود', 'center', 8], ['name', 'المعرض', 'right', 13], ['city', 'المدينة', 'right', 9], ['start_date', 'البداية', 'center', 9], ['end_date', 'النهاية', 'center', 9], ['status', 'الحالة', 'center', 8], ['items_sent', 'مرسل', 'center', 7], ['items_sold', 'مباع', 'center', 7], ['items_returned', 'مرتجع', 'center', 7], ['items_remaining', 'متبقي', 'center', 7], ['revenue', 'الإيراد', 'left', 9], ['cost_sold', 'التكلفة', 'left', 9], ['expenses', 'المصاريف', 'left', 9], ['profit', 'الربح', 'left', 9]],
        'employee_reports_report' => [['branch', 'الفرع', 'right', 16], ['code', 'الكود', 'center', 12], ['name', 'الموظف', 'right', 24], ['email', 'البريد', 'right', 22], ['role', 'الدور', 'center', 12], ['status', 'الحالة', 'center', 10], ['monthly_cost', 'التكلفة الشهرية', 'left', 14]],
        'commissions_report' => [['employee', 'الموظف', 'right', 22], ['invoice_no', 'رقم الفاتورة', 'center', 18], ['date', 'التاريخ', 'center', 15], ['method', 'طريقة الاحتساب', 'right', 17], ['invoice_total', 'إجمالي الفاتورة', 'left', 14], ['amount', 'العمولة', 'left', 14]],
    ];

    public static function for(string $type): array
    {
        // عرض السعر يطبع بتخطيط فاتورة البيع فيشاركها كتالوج الأعمدة.
        $type = $type === 'price_quote' ? 'sales_invoice' : $type;

        return collect(self::COLUMNS[$type] ?? [])->map(fn (array $column) => [
            'key' => $column[0],
            'label' => $column[1],
            'align' => $column[2] ?? 'right',
            'width' => $column[3] ?? null,
            'visible' => $column[4] ?? true,
        ])->all();
    }

    public static function normalize(string $type, mixed $submitted): array
    {
        $allowed = collect(self::for($type))->keyBy('key');
        if ($allowed->isEmpty()) {
            return [];
        }

        $normalized = collect(is_array($submitted) ? $submitted : [])
            ->map(function ($column) use ($allowed) {
                if (! is_array($column) || ! $allowed->has($column['key'] ?? null)) {
                    return null;
                }

                $default = $allowed->get($column['key']);
                $align = in_array($column['align'] ?? null, ['right', 'center', 'left'], true)
                    ? $column['align']
                    : $default['align'];
                $width = is_numeric($column['width'] ?? null)
                    ? min(100, max(3, (float) $column['width']))
                    : $default['width'];

                return [
                    'key' => $default['key'],
                    'label' => mb_substr(trim((string) ($column['label'] ?? $default['label'])), 0, 80) ?: $default['label'],
                    'visible' => filter_var($column['visible'] ?? false, FILTER_VALIDATE_BOOL),
                    'align' => $align,
                    'width' => $width,
                ];
            })
            ->filter()
            ->unique('key')
            ->values();

        foreach ($allowed as $key => $default) {
            if (! $normalized->contains('key', $key)) {
                $normalized->push($default);
            }
        }

        if (! $normalized->contains('visible', true) && $normalized->isNotEmpty()) {
            $normalized[0] = array_merge($normalized[0], ['visible' => true]);
        }

        return $normalized->all();
    }

    public static function apply(string $type, array|Collection $columns, mixed $saved): array
    {
        $columns = collect($columns)->keyBy('key');
        $configured = self::normalize($type, $saved);
        if ($configured === []) {
            return $columns->values()->all();
        }

        $result = collect($configured)
            ->filter(fn (array $column) => $column['visible'] && $columns->has($column['key']))
            ->map(function (array $column) use ($columns) {
                $runtime = $columns->get($column['key']);

                return array_merge($runtime, Arr::only($column, ['label', 'align', 'width']));
            })
            ->values();

        return ($result->isEmpty() ? $columns->values() : $result)->all();
    }

    /**
     * أعمدة جدول فاتورة البيع للطباعة: من إعداد القالب إن وُجد، وإلا الافتراضي (الوزن والعيار من مفتاحي show_weight وshow_karat
     * القديمين). «المتغيرات» يتوسع لعمود لكل متغير، والعرض يُطبَّع إلى 100%.
     *
     * @param  Collection  $variantDefinitions  تعريفات المتغيرات الموجودة بقطع الفاتورة
     * @return array<int, array{key: string, label: string, align: string, width: float, definition: mixed}>
     */
    public static function salesLayoutColumns(array $config, Collection $variantDefinitions, bool $anyItemHasKarat): array
    {
        $customized = ! empty($config['_columns_customized']) && is_array($config['report_columns'] ?? null);
        $columns = $customized
            ? self::normalize('sales_invoice', $config['report_columns'])
            : self::salesInvoiceDefaults($config);

        $result = [];
        foreach ($columns as $column) {
            if (! $column['visible']) {
                continue;
            }
            if ($column['key'] === 'karat' && ! $customized && ! $anyItemHasKarat) {
                continue;
            }
            if ($column['key'] === 'variants') {
                $each = max(4.5, round(((float) $column['width']) / max($variantDefinitions->count(), 1), 2));
                foreach ($variantDefinitions as $definition) {
                    $result[] = ['key' => 'variant', 'label' => $definition->name, 'align' => $column['align'], 'width' => $each, 'definition' => $definition];
                }

                continue;
            }
            $result[] = ['key' => $column['key'], 'label' => $column['label'], 'align' => $column['align'], 'width' => (float) $column['width'], 'definition' => null];
        }

        if ($result === []) {
            $result = collect(self::salesInvoiceDefaults($config))->where('visible', true)->map(fn ($c) => $c + ['definition' => null])->values()->all();
        }

        if (! $customized) {
            // الاحتفاظ بمخرجات القالب غير المخصَّص كما كانت: المتغيرات ضيقة (4.5–7%) والبيان يأخذ الباقي.
            $variantCount = count(array_filter($result, fn ($c) => $c['key'] === 'variant'));
            $fixed = array_sum(array_map(fn ($c) => in_array($c['key'], ['description', 'variant'], true) ? 0 : $c['width'], $result));
            $variantWidth = $variantCount === 0 ? 0 : max(4.5, min(7, round((100 - $fixed - 20) / $variantCount, 2)));
            foreach ($result as &$c) {
                if ($c['key'] === 'variant') {
                    $c['width'] = $variantWidth;
                } elseif ($c['key'] === 'description') {
                    $c['width'] = round(100 - $fixed - $variantWidth * $variantCount, 2);
                }
            }
            unset($c);
        }

        $sum = max(array_sum(array_column($result, 'width')), 1);

        return array_map(fn ($c) => ['width' => round($c['width'] * 100 / $sum, 2)] + $c, $result);
    }

    /** الأعمدة الافتراضية لفاتورة البيع قبل تخصيصها: الوزن والعيار حسب المفتاحين القديمين. */
    public static function salesInvoiceDefaults(array $config): array
    {
        return collect(self::for('sales_invoice'))->map(function (array $column) use ($config) {
            if ($column['key'] === 'weight') {
                $column['visible'] = (bool) ($config['show_weight'] ?? true);
            }
            if ($column['key'] === 'karat') {
                $column['visible'] = (bool) ($config['show_karat'] ?? true);
            }
            // «وزن بدون مخزون» لا متغيرات فيه: عمود «وزن الفصوص» الثابت يحل محلها.
            if (function_exists('current_workspace_is_no_stock') && current_workspace_is_no_stock()) {
                if ($column['key'] === 'variants') {
                    $column['visible'] = false;
                }
                if ($column['key'] === 'stones_weight') {
                    $column['visible'] = true;
                }
            }

            return $column;
        })->all();
    }
}
