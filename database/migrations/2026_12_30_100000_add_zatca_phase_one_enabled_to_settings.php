<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تشغيل المرحلة الأولى من زاتكا (رمز QR بترميز الهيئة على فواتير البيع ومرتجعاتها) منفصل عن المرحلة الثانية (الربط والإرسال).
 * الافتراضي مفعّل = نفس السلوك السابق لكل المساحات الحالية.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('zatca_phase_one_enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('zatca_phase_one_enabled');
        });
    }
};
