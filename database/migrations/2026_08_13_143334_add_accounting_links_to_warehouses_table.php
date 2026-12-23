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
            $table->foreignId('inventory_account_id')->nullable()->after('name')->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('revenue_account_id')->nullable()->after('inventory_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('cost_of_sales_account_id')->nullable()->after('revenue_account_id')->constrained('accounting_accounts')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_account_id');
            $table->dropConstrainedForeignId('revenue_account_id');
            $table->dropConstrainedForeignId('cost_of_sales_account_id');
        });
    }
};
