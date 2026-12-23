<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_closing_cash_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_closing_id')->constrained('daily_closings')->cascadeOnDelete();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->decimal('opening_balance', 12, 2);
            $table->decimal('total_in', 12, 2);
            $table->decimal('total_out', 12, 2);
            $table->decimal('expected_closing_balance', 12, 2);
            $table->decimal('counted_balance', 12, 2)->nullable();
            $table->decimal('variance', 12, 2)->nullable();
            $table->timestamps();

            $table->unique(['daily_closing_id', 'cash_account_id'], 'daily_closing_cash_snapshots_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_closing_cash_snapshots');
    }
};
