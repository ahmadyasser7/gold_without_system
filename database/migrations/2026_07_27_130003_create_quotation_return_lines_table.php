<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_return_id')->constrained('quotation_returns')->cascadeOnDelete();
            $table->foreignId('quotation_line_id')->constrained('quotation_lines')->restrictOnDelete();
            $table->foreignId('jewelry_item_id')->constrained('jewelry_items')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_return_lines');
    }
};
