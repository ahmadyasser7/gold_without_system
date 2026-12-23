<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->boolean('walk_in_has_tax_number')->default(false)->after('walk_in_phone');
            $table->string('walk_in_national_address', 500)->nullable()->after('walk_in_has_tax_number');
            $table->string('walk_in_tax_number', 50)->nullable()->after('walk_in_national_address');
            $table->string('walk_in_commercial_register', 50)->nullable()->after('walk_in_tax_number');
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropColumn([
                'walk_in_has_tax_number',
                'walk_in_national_address',
                'walk_in_tax_number',
                'walk_in_commercial_register',
            ]);
        });
    }
};
