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
        Schema::create('role_page_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles', indexName: 'role_page_permissions_role_id_fk')->cascadeOnDelete();
            $table->string('page_key');
            $table->json('actions');
            $table->timestamps();

            $table->unique(['role_id', 'page_key'], 'role_page_permissions_role_page_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_page_permissions');
    }
};
