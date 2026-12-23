<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('type', 20)->default('inventory')->after('code');
            $table->foreignId('offer_holding_account_id')->nullable()->after('cost_of_sales_account_id')
                ->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('offer_cost_account_id')->nullable()->after('offer_holding_account_id')
                ->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('offer_revenue_account_id')->nullable()->after('offer_cost_account_id')
                ->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('offer_liability_customer_account_id')->nullable()->after('offer_revenue_account_id')
                ->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('offer_liability_supplier_account_id')->nullable()->after('offer_liability_customer_account_id')
                ->constrained('accounting_accounts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('offer_liability_supplier_account_id');
            $table->dropConstrainedForeignId('offer_liability_customer_account_id');
            $table->dropConstrainedForeignId('offer_revenue_account_id');
            $table->dropConstrainedForeignId('offer_cost_account_id');
            $table->dropConstrainedForeignId('offer_holding_account_id');
            $table->dropColumn('type');
        });
    }
};
