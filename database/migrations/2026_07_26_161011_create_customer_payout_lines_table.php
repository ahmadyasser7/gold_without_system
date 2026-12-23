<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_payout_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_payout_id')->constrained('customer_payouts')->cascadeOnDelete();
            $table->foreignId('jewelry_item_id')->constrained('jewelry_items')->restrictOnDelete();
            $table->foreignId('offer_voucher_line_id')->nullable()->constrained('offer_voucher_lines')->nullOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payout_lines');
    }
};
