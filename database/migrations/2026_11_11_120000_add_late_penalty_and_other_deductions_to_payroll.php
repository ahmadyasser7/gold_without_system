<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payroll_run_lines', 'late_penalty_deduction')) {
            Schema::table('payroll_run_lines', function (Blueprint $table) {
                $table->decimal('late_penalty_deduction', 12, 2)->default(0)->after('advance_deduction');
                $table->decimal('other_deduction', 12, 2)->default(0)->after('late_penalty_deduction');
            });
        }

        if (! Schema::hasColumn('settings', 'late_penalties_account_id')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->foreignId('late_penalties_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
                $table->foreignId('other_deductions_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('late_penalties_account_id');
            $table->dropConstrainedForeignId('other_deductions_account_id');
        });

        Schema::table('payroll_run_lines', function (Blueprint $table) {
            $table->dropColumn(['late_penalty_deduction', 'other_deduction']);
        });
    }
};
