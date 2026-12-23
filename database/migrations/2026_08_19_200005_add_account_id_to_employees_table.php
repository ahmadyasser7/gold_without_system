<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * يربط صف الموظف داخل قاعدة هذي الشركة بحساب الدخول المركزي المطابق (جدول accounts
 * باتصال 'central' منفصل فيزيائيًا) — بدون قيد foreign key حقيقي، الربط عبر قاعدتين
 * مختلفتين. راجع warm-honking-pelican.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id')->nullable()->after('id');
            $table->index('account_id');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['account_id']);
            $table->dropColumn('account_id');
        });
    }
};
