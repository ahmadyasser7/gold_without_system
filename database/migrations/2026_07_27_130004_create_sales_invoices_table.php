<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('walk_in_name')->nullable();
            $table->string('walk_in_phone')->nullable();

            // من وين جات الفاتورة (مصدر القناة) — مستقل تمامًا عن source_type أدناه
            $table->enum('channel', ['system', 'storefront'])->default('system');

            $table->foreignId('seller_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('seller_name')->nullable();
            $table->string('seller_phone')->nullable();

            // كيف تكوّنت بيانات الفاتورة داخليًا: بيع مباشر أو تحويل من سند أمانة
            $table->enum('source_type', ['direct', 'quotation'])->default('direct');
            $table->unsignedBigInteger('source_id')->nullable();

            $table->enum('status', ['draft', 'posted', 'canceled'])->default('draft');
            $table->enum('tax_mode', ['none', 'exclusive', 'inclusive'])->default('exclusive');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->enum('payment_method', ['cash', 'transfer', 'card'])->nullable();
            $table->string('payment_type')->nullable();
            $table->decimal('payment_gateway_fee', 10, 2)->nullable();
            $table->decimal('payment_net_amount', 12, 2)->nullable();
            $table->foreignId('cash_account_id')->nullable()->constrained('cash_accounts')->restrictOnDelete();
            $table->json('payment_allocations')->nullable();

            // حقول الفوترة الإلكترونية ZATCA — مخزّنة كأعمدة بسيطة الآن، التكامل الفعلي مؤجّل لقسم التكاملات
            $table->string('zatca_uuid')->nullable();
            $table->unsignedBigInteger('zatca_icv')->nullable();
            $table->string('zatca_status')->nullable();
            $table->text('zatca_qr')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('accounting_journal_entries')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_invoices');
    }
};
