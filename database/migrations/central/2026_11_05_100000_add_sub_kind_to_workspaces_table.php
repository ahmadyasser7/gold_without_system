<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نوع المساحة الفرعية: 'pieces' (قطع مفردة — الافتراضي لكل المساحات الحالية) أو 'weight'
 * (تُفتح سندات العرض والمشتريات والبيع على اختيار الأوزان افتراضيًا، والقطع المفردة تبقى
 * متاحة). يُحدَّد عند إنشاء المساحة ولا يتغير بعدها. لا معنى له للمساحة الرئيسية (main).
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->enum('sub_kind', ['pieces', 'weight'])->default('pieces')->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn('sub_kind');
        });
    }
};
