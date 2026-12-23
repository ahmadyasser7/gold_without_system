<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * دفعات فواتير الشراء الآجلة: جدول وسيط يربط الفاتورة بسند صرف مُرحّل (قيد الدفعة هو قيد السند نفسه).
 * الإلغاء = سند قبض عكسي (reversal_receipt_voucher_id) + canceled_at، لا حذف. الفواتير القديمة بلا صفوف هنا (لا ترحيل رجعي).
 * idempotency_key: يمنع تكرار الدفعة عند ضغط الزر مرتين / إعادة إرسال الطلب.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('purchase_invoice_id')->constrained('purchase_invoices')->restrictOnDelete();
            $table->foreignId('payment_voucher_id')->constrained('payment_vouchers')->restrictOnDelete();
            $table->foreignId('reversal_receipt_voucher_id')->nullable()->constrained('receipt_vouchers')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->string('idempotency_key', 100)->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('canceled_at')->nullable();
            $table->foreignId('canceled_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique('payment_voucher_id');
            $table->unique(['workspace_id', 'idempotency_key']);
            $table->index('workspace_id');
            $table->index(['purchase_invoice_id', 'canceled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_invoice_payments');
    }
};
