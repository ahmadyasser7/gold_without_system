<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('line_variant_values', function (Blueprint $table) {
            $table->id();
            $table->string('lineable_type');
            $table->unsignedBigInteger('lineable_id');
            $table->foreignId('variant_definition_id')->constrained('product_variant_definitions')->restrictOnDelete();
            $table->decimal('value', 10, 3);
            $table->timestamps();

            $table->index(['lineable_type', 'lineable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('line_variant_values');
    }
};
