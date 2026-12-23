<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exhibition_sale_id')->constrained('exhibition_sales')->cascadeOnDelete();
            $table->foreignId('exhibition_product_id')->constrained('exhibition_products')->restrictOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_sale_items');
    }
};
