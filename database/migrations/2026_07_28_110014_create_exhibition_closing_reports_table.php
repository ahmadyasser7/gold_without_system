<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_closing_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exhibition_id')->unique()->constrained('exhibitions')->restrictOnDelete();
            $table->decimal('net_sales', 14, 2)->default(0);
            $table->decimal('cogs', 14, 2)->default(0);
            $table->decimal('gross_profit', 14, 2)->default(0);
            $table->decimal('total_expenses', 14, 2)->default(0);
            $table->decimal('net_profit', 14, 2)->default(0);
            $table->json('snapshot');
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_closing_reports');
    }
};
