<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gold_scraps', function (Blueprint $table) {
            $table->decimal('manufacturing_fee', 12, 2)->default(0)->after('cost_amount');
        });
    }

    public function down(): void
    {
        Schema::table('gold_scraps', function (Blueprint $table) {
            $table->dropColumn('manufacturing_fee');
        });
    }
};
