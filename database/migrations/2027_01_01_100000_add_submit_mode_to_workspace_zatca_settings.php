<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * وضع إرسال الفواتير لزاتكا: auto (الافتراضي = السلوك السابق: إرسال فوري بعد الترحيل) أو manual
 * (لا إرسال تلقائي عند الترحيل؛ زر «إرسال للهيئة» بالمستند، وتُرسل الجدولة ما لم يُرسل قبل انقضاء 24 ساعة بساعة).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspace_zatca_settings', function (Blueprint $table) {
            $table->string('submit_mode', 10)->default('auto');
        });
    }

    public function down(): void
    {
        Schema::table('workspace_zatca_settings', function (Blueprint $table) {
            $table->dropColumn('submit_mode');
        });
    }
};
