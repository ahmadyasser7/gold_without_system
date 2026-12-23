<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «عروض الأسعار» ومرتجعاتها (مساحة «وزن بدون مخزون»): ذهب يأخذه العميل بسعر معروض بلا قيد محاسبي ولا مخزون.
 * المباع والمرتجع لا يُخزَّنان على العرض، بل يُحسبان من أسطر الفواتير المرتبطة وأسطر المرتجعات.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_quotes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('quote_no');
            $table->date('quote_date');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('walk_in_name', 150)->nullable();
            $table->string('walk_in_phone', 30)->nullable();
            $table->boolean('walk_in_has_tax_number')->default(false);
            $table->string('walk_in_national_address', 500)->nullable();
            $table->string('walk_in_tax_number', 50)->nullable();
            $table->string('walk_in_commercial_register', 50)->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->text('notes')->nullable();
            // يُزاد داخل كل عملية تستهلك من العرض، فيقفل صفّه حتى نهاية المعاملة (MySQL وSQLite معًا).
            $table->unsignedInteger('lock_version')->default(0);
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'quote_no']);
        });

        Schema::create('price_quote_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->foreignId('price_quote_id')->constrained('price_quotes')->cascadeOnDelete();
            $table->foreignId('product_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('description', 255)->nullable();
            $table->decimal('weight_g', 12, 3);
            $table->decimal('gold_price_per_gram', 14, 2);
            $table->decimal('manufacturing_fee', 14, 2)->default(0);
            $table->decimal('price', 14, 2);
            $table->decimal('line_tax', 14, 2)->default(0);
            $table->string('tax_mode', 20);
            $table->timestamps();
        });

        Schema::create('price_quote_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('return_no');
            $table->foreignId('price_quote_id')->constrained('price_quotes')->restrictOnDelete();
            $table->date('return_date');
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'return_no']);
        });

        Schema::create('price_quote_return_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->foreignId('price_quote_return_id')->constrained('price_quote_returns')->cascadeOnDelete();
            $table->foreignId('price_quote_line_id')->constrained('price_quote_lines')->restrictOnDelete();
            $table->decimal('weight_g', 12, 3);
            $table->timestamps();
        });

        // بلا FK: إضافة قيد أجنبي لجدول قائم على SQLite تعيد بناءه، وأسطر العرض لا تُحذف أصلًا.
        if (! Schema::hasColumn('sales_invoice_lines', 'price_quote_line_id')) {
            Schema::table('sales_invoice_lines', function (Blueprint $table) {
                $table->unsignedBigInteger('price_quote_line_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales_invoice_lines', 'price_quote_line_id')) {
            Schema::table('sales_invoice_lines', function (Blueprint $table) {
                $table->dropIndex(['price_quote_line_id']);
                $table->dropColumn('price_quote_line_id');
            });
        }
        Schema::dropIfExists('price_quote_return_lines');
        Schema::dropIfExists('price_quote_returns');
        Schema::dropIfExists('price_quote_lines');
        Schema::dropIfExists('price_quotes');
    }
};
