<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->enum('status', [
                'in_stock', 'reserved', 'in_exhibition', 'sold', 'returned',
                'purchase_return', 'damaged', 'missing', 'store_reserved',
            ])->default('in_stock')->change();
        });
    }

    public function down(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->enum('status', [
                'in_stock', 'reserved', 'in_exhibition', 'sold', 'returned',
                'purchase_return', 'damaged', 'missing',
            ])->default('in_stock')->change();
        });
    }
};
