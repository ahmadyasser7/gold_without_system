<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * صفحة عرض مرتجع سند الأمانة (V2): سجل المستند يذكر «من رحّل» و«من ألغى ومتى». المرتجعات القديمة تبقى بلا قيمة
 * (تُعرض «—»)؛ لا تعبئة رجعية. (لم تُشغَّل بعد على أي قاعدة؛ تُشغَّل على نسخة محلية معزولة فقط بعد عرضها على المالك.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotation_returns', function (Blueprint $table) {
            $table->foreignId('posted_by_employee_id')->nullable()->after('posted_at')->constrained('employees')->nullOnDelete();
            $table->foreignId('canceled_by_employee_id')->nullable()->after('posted_by_employee_id')->constrained('employees')->nullOnDelete();
            $table->dateTime('canceled_at')->nullable()->after('canceled_by_employee_id');
        });
    }

    public function down(): void
    {
        Schema::table('quotation_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('posted_by_employee_id');
            $table->dropConstrainedForeignId('canceled_by_employee_id');
            $table->dropColumn('canceled_at');
        });
    }
};
