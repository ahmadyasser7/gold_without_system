<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * صفحة عرض مرتجع عرض السعر (V2): سجل المستند يذكر «من ألغى ومتى». المرتجع لا يُرحَّل (يُحفظ نشطًا مباشرة)
 * فلا حقل ترحيل. المرتجعات الملغاة سابقًا تبقى بلا قيمة (تُعرض «—»)؛ لا تعبئة رجعية لأن الفاعل الأصلي غير معروف.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('price_quote_returns', function (Blueprint $table) {
            $table->foreignId('canceled_by_employee_id')->nullable()->after('created_by_employee_id')->constrained('employees')->nullOnDelete();
            $table->dateTime('canceled_at')->nullable()->after('canceled_by_employee_id');
        });
    }

    public function down(): void
    {
        Schema::table('price_quote_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('canceled_by_employee_id');
            $table->dropColumn('canceled_at');
        });
    }
};
