<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->decimal('diamond_weight', 10, 3)->nullable()->after('weight_g');
            $table->decimal('colored_stone_weight', 10, 3)->nullable()->after('diamond_weight');
            $table->decimal('large_stone_weight', 10, 3)->nullable()->after('colored_stone_weight');
        });

        Schema::create('exhibition_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('exhibition_id')->constrained('exhibitions')->restrictOnDelete();
            $table->string('letter_no', 60);
            $table->enum('stage', ['departure', 'return']);
            $table->enum('letter_type', ['customs', 'investigations']);
            $table->string('port_name', 150);
            $table->enum('status', ['draft', 'issued'])->default('draft');
            $table->json('data');
            $table->json('snapshot');
            $table->longText('content');
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'letter_no']);
            $table->index(['workspace_id', 'exhibition_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_letters');

        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->dropColumn(['diamond_weight', 'colored_stone_weight', 'large_stone_weight']);
        });
    }
};
