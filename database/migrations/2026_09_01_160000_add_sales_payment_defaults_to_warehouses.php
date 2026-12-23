<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->foreignId('default_cash_account_id')->nullable()->after('cost_of_sales_account_id')->constrained('cash_accounts')->nullOnDelete();
            $table->foreignId('default_transfer_account_id')->nullable()->after('default_cash_account_id')->constrained('cash_accounts')->nullOnDelete();
            $table->foreignId('default_card_account_id')->nullable()->after('default_transfer_account_id')->constrained('cash_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_card_account_id');
            $table->dropConstrainedForeignId('default_transfer_account_id');
            $table->dropConstrainedForeignId('default_cash_account_id');
        });
    }
};
