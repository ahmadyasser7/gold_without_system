<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exhibition_id')->constrained('exhibitions')->cascadeOnDelete();
            $table->enum('source_type', ['inventory', 'external']);
            $table->foreignId('jewelry_item_id')->nullable()->constrained('jewelry_items')->restrictOnDelete();
            $table->foreignId('exhibition_supplier_id')->nullable()->constrained('exhibition_suppliers')->restrictOnDelete();
            $table->string('item_code')->unique();
            $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('extra_number')->nullable();
            $table->string('model_number')->nullable();
            $table->string('karat')->nullable();
            $table->decimal('weight_g', 10, 3)->nullable();
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('exhibition_price', 12, 2)->default(0);
            $table->decimal('declared_value', 12, 2)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('sold_quantity')->default(0);
            $table->unsignedInteger('returned_quantity')->default(0);
            $table->unsignedInteger('remaining_quantity')->default(1);
            $table->enum('status', ['available', 'reserved', 'sold_out', 'returned', 'damaged', 'lost', 'archived'])->default('available');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->index(['exhibition_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_products');
    }
};
