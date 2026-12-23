<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * دفعات عربون إضافية على نفس الحجز: كل دفعة سند قبض مستقل مرتبط بالحجز.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_reservation_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('customer_reservation_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->enum('method', ['cash', 'transfer', 'card'])->default('cash');
            $table->string('notes', 500)->nullable();
            $table->foreignId('receipt_voucher_id')->unique()->constrained('receipt_vouchers')->restrictOnDelete();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->index('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_reservation_payments');
    }
};
