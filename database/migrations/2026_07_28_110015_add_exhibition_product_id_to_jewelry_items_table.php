<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->foreignId('exhibition_product_id')->nullable()->after('offer_voucher_line_id')->constrained('exhibition_products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exhibition_product_id');
        });
    }
};
