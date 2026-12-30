<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المصروفات (وحدة «المصروفات» — «وزن بدون مخزون» وتُفعَّل من الإعدادات › الوحدات):
 * مصروف يُدفع من صندوق على حساب مصروفات، مع ضريبة مدخلات اختيارية تدخل الإقرار الضريبي.
 * القيد عند الترحيل: مدين حساب المصروف (الصافي) + مدين ضريبة المشتريات (الضريبة) / دائن الصندوق (الإجمالي).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('expense_no');
            $table->date('expense_date');
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->foreignId('expense_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('accounting_journal_entries')->nullOnDelete();
            $table->foreignId('reversal_entry_id')->nullable()->constrained('accounting_journal_entries')->nullOnDelete(); // قيد عكس الإلغاء
            $table->string('description', 255);
            $table->string('vendor_name', 150)->nullable();
            $table->string('vendor_vat_number', 20)->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('tax_mode', 12)->default('none'); // none | inclusive | exclusive
            $table->decimal('amount', 12, 2);      // الصافي قبل الضريبة
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);       // المدفوع من الصندوق
            $table->string('status', 12)->default('draft'); // draft | posted | canceled
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->timestamps();
            $table->index('workspace_id');
            $table->unique(['workspace_id', 'expense_no']);
            $table->index(['workspace_id', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
