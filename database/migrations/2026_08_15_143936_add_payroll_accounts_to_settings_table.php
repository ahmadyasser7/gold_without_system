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
        Schema::table('settings', function (Blueprint $table) {
            $table->foreignId('payroll_expense_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('payroll_payable_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('gosi_payable_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('gosi_company_expense_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
            $table->foreignId('employee_advances_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payroll_expense_account_id');
            $table->dropConstrainedForeignId('payroll_payable_account_id');
            $table->dropConstrainedForeignId('gosi_payable_account_id');
            $table->dropConstrainedForeignId('gosi_company_expense_account_id');
            $table->dropConstrainedForeignId('employee_advances_account_id');
        });
    }
};
