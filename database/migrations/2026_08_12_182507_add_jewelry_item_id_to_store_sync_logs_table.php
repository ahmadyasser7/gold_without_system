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
        Schema::table('store_sync_logs', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable()->after('id')->constrained('jewelry_items')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_sync_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jewelry_item_id');
        });
    }
};
