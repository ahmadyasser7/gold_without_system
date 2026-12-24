<?php

namespace App\Support;

/**
 * كل جدول تشغيلي معزول بـworkspace_id — مرجع مشترك بين migrations تحويل مساحات
 * العمل لقاعدة بيانات مشتركة (راجع lessons-learned.md). يستثني central (accounts,
 * workspaces, account_workspace, central sessions/cache/jobs) وجداول الإطار العامة
 * (cache, jobs, sessions, personal_access_tokens بجذر database/migrations).
 */
class TenantTables
{
    public const ALL = [
        'employees', 'suppliers', 'customers', 'roles', 'role_page_permissions',
        'employee_page_permissions', 'employee_warehouse', 'employee_cash_account',
        'jewelry_items', 'jewelry_item_images', 'product_categories', 'product_variant_definitions',
        'item_variant_values', 'variant_prices', 'warehouses', 'stocktakes', 'stocktake_lines',
        'item_movements', 'category_weight_balances', 'category_weight_movements',
        'weight_stocktakes', 'weight_stocktake_lines', 'gold_scraps',
        'card_types', 'card_designs', 'assets', 'asset_depreciations', 'asset_movements',
        'accounting_accounts', 'accounting_fiscal_years', 'accounting_periods',
        'accounting_journal_entries', 'accounting_journal_entry_lines', 'accounting_cost_centers',
        'cash_accounts', 'receipt_vouchers', 'payment_vouchers', 'cash_transfers',
        'opening_entries', 'opening_entry_lines', 'daily_closings', 'daily_closing_cash_snapshots',
        'purchase_invoices', 'purchase_invoice_lines', 'purchase_returns', 'purchase_return_lines',
        'sales_invoices', 'sales_invoice_lines', 'sales_returns', 'sales_return_lines',
        'price_quotes', 'price_quote_lines', 'price_quote_returns', 'price_quote_return_lines',
        'quotations', 'quotation_lines', 'quotation_returns', 'quotation_return_lines',
        'offer_vouchers', 'offer_voucher_lines', 'offer_returns', 'offer_return_lines',
        'customer_payouts', 'customer_payout_lines', 'customer_payout_payments',
        'customer_payout_payment_allocations', 'line_variant_values', 'line_images',
        'exhibitions', 'exhibition_suppliers', 'exhibition_customers', 'exhibition_products', 'exhibition_sales',
        'exhibition_sale_items', 'exhibition_returns', 'exhibition_return_items',
        'exhibition_product_return_groups', 'exhibition_product_return_group_items',
        'exhibition_transfer_vouchers', 'exhibition_transfer_voucher_items',
        'exhibition_expenses', 'exhibition_expense_payments', 'exhibition_closing_reports', 'exhibition_letters',
        'exhibition_product_price_logs', 'exhibition_print_snapshots',
        'payroll_runs', 'payroll_run_lines', 'employee_commission_settings',
        'employee_commission_variant_rates', 'commission_entries',
        'store_reservations', 'store_reservation_lines', 'store_reservation_returns', 'store_sync_logs',
        'customer_reservations', 'customer_reservation_refunds', 'customer_reservation_payments',
        'purchase_vouchers', 'purchase_voucher_items', 'purchase_voucher_images',
        'settings', 'print_templates', 'printers', 'activity_logs', 'ai_image_generations',
        'sanctions_screening_results', 'workspace_zatca_settings',
    ];
}
