<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ربط زاتكا (المرحلة الثانية) لكل مساحة عمل: كل مساحة = جهاز EGS مستقل بشهادته ومفاتيحه وعدّاد ICV وسلسلة PIH الخاصة.
 * الأسرار (المفتاح الخاص وأسرار CSID) تُخزَّن مشفّرة من طبقة الموديل؛ OTP لا يُخزَّن أبدًا.
 * المساحة غير المفعّلة لا صف لها (أو صفّها is_active=false) فلا يتغيّر سلوكها إطلاقًا.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workspace_zatca_settings')) {
            return;
        }

        Schema::create('workspace_zatca_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->boolean('is_active')->default(false);
            $table->string('environment', 20)->default('sandbox'); // sandbox | simulation | production
            $table->string('vat_number', 50)->nullable();
            $table->string('serial_number', 100)->nullable();

            // بيانات المنشأة والعنوان الوطني (تدخل في الـCSR وفي حقل البائع)
            $table->string('org_name_ar', 200)->nullable();
            $table->string('org_name_en', 200)->nullable();
            $table->string('commercial_register', 50)->nullable();
            $table->string('address_street', 200)->nullable();
            $table->string('address_building_no', 10)->nullable();
            $table->string('address_district', 120)->nullable();
            $table->string('address_city', 120)->nullable();
            $table->string('address_postal_code', 10)->nullable();

            $table->text('csr')->nullable();
            $table->text('private_key')->nullable();   // مشفّر
            $table->text('public_key')->nullable();
            $table->string('compliance_request_id')->nullable();
            $table->text('compliance_csid')->nullable();
            $table->text('compliance_secret')->nullable();   // مشفّر
            $table->text('production_csid')->nullable();
            $table->text('production_secret')->nullable();   // مشفّر
            $table->timestamp('last_compliance_test_at')->nullable();
            $table->timestamp('compliance_checks_passed_at')->nullable();
            $table->json('compliance_check_results')->nullable();
            $table->json('last_onboarding_steps')->nullable(); // نتيجة آخر ربط سريع (بلا أسرار)
            $table->timestamp('onboarded_at')->nullable();

            $table->unsignedBigInteger('icv_counter')->default(0);
            $table->string('pih', 100)->nullable();
            $table->timestamp('submit_from')->nullable(); // مستندات بتاريخ أقدم لا تُرسل (منقولة)
            $table->timestamps();

            $table->unique('workspace_id');
            $table->unique('serial_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_zatca_settings');
    }
};
