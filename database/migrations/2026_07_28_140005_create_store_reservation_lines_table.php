<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_reservation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_reservation_id')->constrained('store_reservations')->cascadeOnDelete();
            $table->foreignId('jewelry_item_id')->constrained('jewelry_items')->restrictOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->dateTime('released_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_reservation_lines');
    }
};
