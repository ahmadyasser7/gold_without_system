<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 7 (الجرد العام) من ميزة "الذهب بالوزن": سجل تدقيقي بسيط لجلسات عدّ رصيد
 * الوزن المجمّع (تصنيف×مستودع) — بدون أي حالة "posted" وبدون أي قيد محاسبي (أداة
 * مقارنة/عرض فقط، نفس فلسفة Stocktake/StocktakeLine الحالية للقطعة المفردة، لكن
 * جدول منفصل تمامًا لأنه لا يرتبط بـjewelry_items إطلاقًا).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_stocktakes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('weight_stocktake_no');
            $table->date('stocktake_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'stocktake_date'], 'wst_workspace_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_stocktakes');
    }
};
