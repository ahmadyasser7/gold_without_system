<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // «ترحيل» عرض السعر حالة فقط (مسودة ⇄ مُرحَّل): لا قيد ولا أثر محاسبي ولا قيود على التعديل.
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->timestamp('posted_at')->nullable()->after('payment_method');
            $table->unsignedBigInteger('posted_by_employee_id')->nullable()->after('posted_at');
        });
    }

    public function down(): void
    {
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->dropColumn(['posted_at', 'posted_by_employee_id']);
        });
    }
};
