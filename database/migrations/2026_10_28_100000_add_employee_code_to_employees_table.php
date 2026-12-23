<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * رمز الموظف (3 أرقام يدخلها المدير يدويًا) — يُستخدم للدخول بدل البريد وللتمييز بمسيّرات
 * الرواتب والتقارير. فريد على مستوى كل الشركات/الفروع (مو داخل الشركة فقط) لأن الدخول
 * يحصل قبل اختيار الشركة، فالرمز لازم يحدد حسابًا واحدًا. NULL مسموح متعدد (موظفون بلا رمز).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employee_code', 3)->nullable()->unique()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['employee_code']);
            $table->dropColumn('employee_code');
        });
    }
};
