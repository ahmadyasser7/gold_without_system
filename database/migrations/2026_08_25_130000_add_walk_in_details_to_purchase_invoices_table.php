<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->string('walk_in_name')->nullable()->after('supplier_id');
            $table->string('walk_in_phone', 30)->nullable()->after('walk_in_name');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropColumn(['walk_in_name', 'walk_in_phone']);
        });
    }
};
