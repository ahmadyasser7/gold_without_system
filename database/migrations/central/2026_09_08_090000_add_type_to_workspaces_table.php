<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نوع مساحة العمل: 'sub' (شركة/فرع تشغيلي عادي، الافتراضي لأي مساحة جديدة) أو 'main'
 * (مساحة تجميعية واحدة فقط بالنظام كامل، بدون بيانات تشغيلية خاصة بها — تعرض إحصائيات
 * وتقرير مقارنة لكل الفروع). راجع decisions.md.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->enum('type', ['main', 'sub'])->default('sub')->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
