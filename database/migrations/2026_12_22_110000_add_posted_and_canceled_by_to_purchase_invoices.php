<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * صفحة عرض فاتورة الشراء (V2): سجل المستند يذكر «من رحّل» و«من ألغى ومتى». الفواتير القديمة تبقى بلا قيمة
 * في الحقول الثلاثة (تُعرض «—»)؛ لا تعبئة رجعية لأن الفاعل الأصلي غير معروف.
 * (لم تُشغَّل بعد على أي قاعدة؛ تُشغَّل فقط على نسخة محلية معزولة بعد عرضها على المالك.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->foreignId('posted_by_employee_id')->nullable()->after('posted_at')->constrained('employees')->nullOnDelete();
            $table->foreignId('canceled_by_employee_id')->nullable()->after('posted_by_employee_id')->constrained('employees')->nullOnDelete();
            $table->dateTime('canceled_at')->nullable()->after('canceled_by_employee_id');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('posted_by_employee_id');
            $table->dropConstrainedForeignId('canceled_by_employee_id');
            $table->dropColumn('canceled_at');
        });
    }
};
