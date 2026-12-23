<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * جدول تصنيف مخاطر الدول — بيانات مرجعية مشتركة بين كل الشركات (بدون
     * workspace_id عمدًا). راجع app/Support/TenantTables.php ومذكرة
     * customer_risk_record_design_approved.md لتفاصيل القرار.
     */
    public function up(): void
    {
        Schema::create('country_risk_ratings', function (Blueprint $table) {
            $table->id();
            $table->string('country_code', 2)->unique();
            $table->string('country_name_ar');
            $table->string('country_name_en');
            $table->enum('risk_level', ['low', 'medium', 'high'])->default('low');
            $table->string('source')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('country_risk_ratings');
    }
};
