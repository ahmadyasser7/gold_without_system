<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_return_id')->constrained('offer_returns')->cascadeOnDelete();
            $table->foreignId('offer_voucher_line_id')->constrained('offer_voucher_lines')->restrictOnDelete();
            $table->foreignId('jewelry_item_id')->constrained('jewelry_items')->restrictOnDelete();
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_return_lines');
    }
};
