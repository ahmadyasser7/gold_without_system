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
        Schema::create('item_variant_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jewelry_item_id')->constrained('jewelry_items')->cascadeOnDelete();
            $table->foreignId('variant_definition_id')->constrained('product_variant_definitions')->restrictOnDelete();
            $table->string('value');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_variant_values');
    }
};
