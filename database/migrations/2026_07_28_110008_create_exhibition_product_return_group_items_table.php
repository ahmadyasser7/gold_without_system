<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_product_return_group_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exhibition_product_return_group_id');
            $table->foreignId('exhibition_product_id');
            $table->timestamps();

            $table->foreign('exhibition_product_return_group_id', 'eprg_items_group_fk')
                ->references('id')
                ->on('exhibition_product_return_groups')
                ->cascadeOnDelete();

            $table->foreign('exhibition_product_id', 'eprg_items_product_fk')
                ->references('id')
                ->on('exhibition_products')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_product_return_group_items');
    }
};
