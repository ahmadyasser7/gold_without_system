<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exhibition_sale_id')->constrained('exhibition_sales')->restrictOnDelete();
            $table->string('return_no')->unique();
            $table->enum('refund_method', ['cash', 'card', 'transfer', 'mixed', 'store_credit', 'other']);
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_returns');
    }
};
