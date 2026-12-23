<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سندات الشراء — مستند توثيق (بدون أثر مالي أو مخزني بذاته): بيانات العميل (مسجل أو نقدي)،
 * قطع بنفس حقول سطر فاتورة الشراء + صورها، وصور هوية العميل. الصور بالقرص الخاص (local) لا public.
 * share_token يفتح رابط مشاركة عام بلا انتهاء، وshare_pin (مشفّر) يكشف صور الهوية المموّهة فيه.
 * purchase_invoice_id: فاتورة الشراء المُنشأة من السند (تربطه وتقفله عند حفظها).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_vouchers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('voucher_no', 40);
            $table->date('voucher_date');
            $table->string('customer_type', 20);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name', 150)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_id_number', 30)->nullable();
            $table->text('notes')->nullable();
            $table->string('share_token', 64)->unique();
            $table->text('share_pin');
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('purchase_invoice_id')->nullable()->constrained('purchase_invoices')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('workspace_id');
            $table->unique(['workspace_id', 'voucher_no']);
        });

        Schema::create('purchase_voucher_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('purchase_voucher_id')->constrained('purchase_vouchers')->cascadeOnDelete();
            // مرآة لأعمدة purchase_invoice_lines — nullOnDelete حتى لا يمنع السند حذف صنف/مستودع
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name', 150)->nullable();
            $table->string('extra_number', 50)->nullable();
            $table->string('model_number', 50)->nullable();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('karat', 20)->nullable();
            $table->string('purity', 50)->nullable();
            $table->string('color', 50)->nullable();
            $table->decimal('weight_g', 10, 3)->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->decimal('additional_cost', 12, 2)->default(0);
            $table->decimal('sell_price', 12, 2)->default(0);
            $table->decimal('card_price', 12, 2)->nullable();
            $table->string('condition', 10)->default('new');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('workspace_id');
        });

        Schema::create('purchase_voucher_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('purchase_voucher_id')->constrained('purchase_vouchers')->cascadeOnDelete();
            $table->foreignId('purchase_voucher_item_id')->nullable()->constrained('purchase_voucher_items')->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('path');
            $table->string('blurred_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('workspace_id');
            $table->index(['purchase_voucher_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_voucher_images');
        Schema::dropIfExists('purchase_voucher_items');
        Schema::dropIfExists('purchase_vouchers');
    }
};
