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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('company_logo')->nullable();
            $table->string('company_address')->nullable();
            $table->string('tax_number')->nullable();
            $table->decimal('gold_price_per_gram', 10, 2)->nullable();
            $table->decimal('tax_rate', 5, 2)->default(15);
            $table->string('currency')->default('ر.س');
            $table->boolean('print_show_logo')->default(true);
            $table->boolean('print_show_company_address')->default(true);
            $table->boolean('print_show_tax_number')->default(true);
            $table->text('print_footer_text')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
