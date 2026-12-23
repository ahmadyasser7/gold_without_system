<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_types', function (Blueprint $table) {
            $table->decimal('fee_fixed', 10, 2)->default(0)->after('fee_percentage');
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->string('card_label', 50)->nullable()->after('card_type_id');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('card_fees_enabled')->default(false);
            $table->foreignId('default_cash_account_id')->nullable()->constrained('cash_accounts')->nullOnDelete();
            $table->foreignId('default_transfer_account_id')->nullable()->constrained('cash_accounts')->nullOnDelete();
            $table->foreignId('default_card_account_id')->nullable()->constrained('cash_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_card_account_id');
            $table->dropConstrainedForeignId('default_transfer_account_id');
            $table->dropConstrainedForeignId('default_cash_account_id');
            $table->dropColumn('card_fees_enabled');
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropColumn('card_label');
        });

        Schema::table('card_types', function (Blueprint $table) {
            $table->dropColumn('fee_fixed');
        });
    }
};
