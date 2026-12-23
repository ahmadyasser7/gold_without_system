<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->date('movement_date');
            $table->string('movement_type', 40);
            $table->decimal('amount', 12, 2)->default(0);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('journal_entry_ids')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->index('workspace_id');
            $table->index(['asset_id', 'movement_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
    }
};
