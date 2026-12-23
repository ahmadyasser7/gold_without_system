<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * يحوّل قيود unique على أعمدة "تعريف تجاري" (أرقام مستندات، أكواد، بريد الموظف)
 * من قيد عالمي لقيد مركّب مع workspace_id — حتى تقدر مساحتا عمل مختلفتان تستخدمان
 * نفس رقم الفاتورة/الكود بدون تعارض. لا يشمل أعمدة unique المرجعية لصف فريد أصلًا
 * (journal_entry_id وما شابه) لأنها آمنة كما هي.
 */
return new class extends Migration
{
    public static array $pairs = [
        ['employees', 'email'],
        ['customers', 'number'],
        ['suppliers', 'number'],
        ['opening_entries', 'entry_no'],
        ['product_categories', 'code_prefix'],
        ['jewelry_items', 'item_code'],
        ['stocktakes', 'stocktake_no'],
        ['accounting_accounts', 'code'],
        ['accounting_journal_entries', 'entry_no'],
        ['payment_vouchers', 'voucher_no'],
        ['receipt_vouchers', 'voucher_no'],
        ['cash_transfers', 'transfer_no'],
        ['purchase_invoices', 'invoice_no'],
        ['purchase_returns', 'return_no'],
        ['offer_vouchers', 'voucher_no'],
        ['offer_returns', 'return_no'],
        ['customer_payouts', 'payout_no'],
        ['quotations', 'quotation_no'],
        ['quotation_returns', 'return_no'],
        ['sales_invoices', 'invoice_no'],
        ['sales_returns', 'return_no'],
        ['exhibitions', 'code'],
        ['exhibition_products', 'item_code'],
        ['exhibition_sales', 'sale_no'],
        ['exhibition_returns', 'return_no'],
        ['exhibition_product_return_groups', 'return_no'],
        ['accounting_cost_centers', 'code'],
        ['store_reservations', 'reservation_no'],
        ['store_reservation_returns', 'return_no'],
        ['warehouses', 'code'],
        ['daily_closings', 'closing_date'],
        ['customer_payout_payments', 'payment_no'],
    ];

    public function up(): void
    {
        foreach (self::$pairs as [$table, $column]) {
            Schema::table($table, function (Blueprint $t) use ($column) {
                $t->dropUnique([$column]);
                $t->unique(['workspace_id', $column]);
            });
        }

        Schema::table('settings', function (Blueprint $t) {
            $t->unique('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $t) {
            $t->dropUnique(['workspace_id']);
        });

        foreach (self::$pairs as [$table, $column]) {
            Schema::table($table, function (Blueprint $t) use ($column) {
                $t->dropUnique(['workspace_id', $column]);
                $t->unique($column);
            });
        }
    }
};
