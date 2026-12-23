<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_vouchers', function (Blueprint $table) {
            // تمويه صورة الهوية برابط المشاركة — الافتراضي مموّه، ويقرره صاحب السند لكل سند.
            $table->boolean('share_blur_id')->default(true)->after('share_pin');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_vouchers', function (Blueprint $table) {
            $table->dropColumn('share_blur_id');
        });
    }
};
