<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoice_lines', function (Blueprint $table) {
            $table->string('purity', 50)->nullable()->after('karat');
            $table->string('color', 50)->nullable()->after('purity');
        });

        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->string('purity', 50)->nullable()->after('karat');
            $table->string('color', 50)->nullable()->after('purity');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_invoice_lines', function (Blueprint $table) {
            $table->dropColumn(['purity', 'color']);
        });

        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->dropColumn(['purity', 'color']);
        });
    }
};
