<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exhibition_return_id')->constrained('exhibition_returns')->cascadeOnDelete();
            $table->foreignId('exhibition_sale_item_id')->constrained('exhibition_sale_items')->restrictOnDelete();
            $table->foreignId('exhibition_product_id')->constrained('exhibition_products')->restrictOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->enum('return_to', ['exhibition_stock', 'main_inventory', 'damaged', 'excluded']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_return_items');
    }
};
