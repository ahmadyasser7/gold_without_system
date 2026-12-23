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
        Schema::create('payment_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->foreignId('counter_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('accounting_journal_entries')->nullOnDelete();
            $table->enum('payee_type', ['customer', 'supplier', 'employee', 'other'])->default('supplier');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->enum('employee_payment_type', ['salary', 'advance', 'custody', 'expense_reimbursement'])->nullable();
            $table->string('payee_name')->nullable();
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['cash', 'transfer', 'card'])->default('cash');
            $table->string('reference')->nullable();
            $table->enum('status', ['draft', 'posted', 'canceled'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_vouchers');
    }
};
