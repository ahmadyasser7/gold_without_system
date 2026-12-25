<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * أعمدة مخصّصة بمسيّر الرواتب: كل عمود إما «إضافة» للراتب (مدين على حسابها) أو «خصم» منه (دائن على حسابها).
 * المبالغ لكل موظف بجدول وسيط. الأعمدة والمبالغ مرتبطة بالمسيّر المسودة وتُحذف بحذفه.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_run_columns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('kind', 12); // addition | deduction
            $table->foreignId('accounting_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index('workspace_id');
        });

        Schema::create('payroll_run_line_amounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('payroll_run_line_id')->constrained('payroll_run_lines')->cascadeOnDelete();
            $table->foreignId('payroll_run_column_id')->constrained('payroll_run_columns')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['payroll_run_line_id', 'payroll_run_column_id'], 'prla_line_col_unique');
            $table->index('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_run_line_amounts');
        Schema::dropIfExists('payroll_run_columns');
    }
};
