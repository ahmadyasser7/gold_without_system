<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * مفاتيح «مميزات» لكل مساحة عمل (تعديل مستندات الشراء والعرض، إظهار/إخفاء حقول، تعديل التكلفة...) — JSON اختياري.
 * إضافة بحتة وقابلة للقيمة الفارغة: الفراغ = القيم الافتراضية = السلوك القائم قبل الميزة، فلا يتغير شيء بعد النشر.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('settings', 'document_edit_features')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->json('document_edit_features')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('settings', 'document_edit_features')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('document_edit_features');
        });
    }
};
