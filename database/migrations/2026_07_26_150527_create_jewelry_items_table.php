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
        Schema::create('jewelry_items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code')->unique();
            $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('name')->nullable();
            $table->string('extra_number')->nullable();
            $table->string('model_number')->nullable();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->string('karat')->nullable();
            $table->decimal('weight_g', 10, 3)->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->decimal('additional_cost', 12, 2)->default(0);
            $table->decimal('sell_price', 12, 2)->default(0);
            $table->decimal('card_price', 12, 2)->nullable();
            $table->enum('status', ['in_stock', 'reserved', 'in_exhibition', 'sold', 'returned', 'purchase_return', 'damaged', 'missing'])->default('in_stock');
            $table->enum('condition', ['new', 'used'])->default('new');
            $table->enum('payout_status', ['unpaid', 'paid'])->nullable();
            $table->boolean('show_in_store')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_private')->default(false);
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jewelry_items');
    }
};
