<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibitions', function (Blueprint $table) {
            $table->foreignId('revenue_account_id')->nullable()->after('closed_at')->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('cost_of_sales_account_id')->nullable()->after('revenue_account_id')->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('external_supplier_payable_account_id')->nullable()->after('cost_of_sales_account_id')->constrained('accounting_accounts')->nullOnDelete();
        });

        Schema::table('exhibition_sales', function (Blueprint $table) {
            $table->foreignId('cash_account_id')->nullable()->after('walk_in_phone')->constrained('cash_accounts')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->after('total')->constrained('accounting_journal_entries')->nullOnDelete();
            $table->timestamp('posted_at')->nullable()->after('journal_entry_id');
        });

        Schema::table('exhibition_returns', function (Blueprint $table) {
            $table->foreignId('journal_entry_id')->nullable()->after('refund_method')->constrained('accounting_journal_entries')->nullOnDelete();
            $table->timestamp('posted_at')->nullable()->after('journal_entry_id');
        });

        Schema::table('exhibition_closing_reports', function (Blueprint $table) {
            $table->boolean('accounting_posted')->default(false)->after('net_profit');
        });
    }

    public function down(): void
    {
        Schema::table('exhibitions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('revenue_account_id');
            $table->dropConstrainedForeignId('cost_of_sales_account_id');
            $table->dropConstrainedForeignId('external_supplier_payable_account_id');
        });

        Schema::table('exhibition_sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_account_id');
            $table->dropConstrainedForeignId('journal_entry_id');
            $table->dropColumn('posted_at');
        });

        Schema::table('exhibition_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('journal_entry_id');
            $table->dropColumn('posted_at');
        });

        Schema::table('exhibition_closing_reports', function (Blueprint $table) {
            $table->dropColumn('accounting_posted');
        });
    }
};
