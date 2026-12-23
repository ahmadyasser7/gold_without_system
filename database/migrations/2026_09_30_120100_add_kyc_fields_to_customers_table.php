<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * حقول KYC ومؤشرات المخاطر الأولية على العميل المسجّل — طبقة حذر داخلية
     * لمكافحة غسيل الأموال، ليست التزامًا رسميًا (راجع مذكرة
     * customer_risk_record_design_approved.md). كل الحقول nullable حتى لا
     * تكسر إنشاء/تعديل العميل الحالي.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->enum('identity_type', ['national_id', 'iqama', 'passport'])->nullable()->after('tax_number');
            $table->string('identity_number')->nullable()->after('identity_type');
            $table->date('identity_expiry_date')->nullable()->after('identity_number');
            $table->foreignId('nationality_country_id')->nullable()->after('identity_expiry_date')
                ->constrained('country_risk_ratings')->nullOnDelete();
            $table->foreignId('residence_country_id')->nullable()->after('nationality_country_id')
                ->constrained('country_risk_ratings')->nullOnDelete();
            $table->string('profession')->nullable()->after('residence_country_id');
            $table->boolean('is_pep')->default(false)->after('profession');
            $table->text('risk_note')->nullable()->after('is_pep');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nationality_country_id');
            $table->dropConstrainedForeignId('residence_country_id');
            $table->dropColumn([
                'identity_type',
                'identity_number',
                'identity_expiry_date',
                'profession',
                'is_pep',
                'risk_note',
            ]);
        });
    }
};
