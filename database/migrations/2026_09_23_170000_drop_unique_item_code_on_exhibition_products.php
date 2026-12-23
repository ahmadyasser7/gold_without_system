<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->dropUnique(['workspace_id', 'item_code']);
            $table->index(['workspace_id', 'item_code']);
        });
    }

    public function down(): void
    {
        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->dropIndex(['workspace_id', 'item_code']);
            $table->unique(['workspace_id', 'item_code']);
        });
    }
};
