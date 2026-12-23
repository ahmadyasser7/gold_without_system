<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * المرحلة 3 من ميزة "سجل مخاطر العميل" (راجع customer_risk_record_design_approved.md):
     * بيانات هوية إضافية على فاتورة البيع للزبون النقدي (walk-in) فقط عند تجاوز مبلغ
     * الفاتورة حد المعاملة النقدية المُعرَّف بالإعدادات — كلها nullable حتى لا تكسر أي
     * فاتورة حالية أو مستقبلية دون العميل النقدي فوق الحد.
     */
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->enum('walk_in_identity_type', ['national_id', 'iqama', 'passport'])->nullable()->after('walk_in_commercial_register');
            $table->string('walk_in_identity_number', 50)->nullable()->after('walk_in_identity_type');
            $table->foreignId('walk_in_nationality_country_id')->nullable()->after('walk_in_identity_number')
                ->constrained('country_risk_ratings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('walk_in_nationality_country_id');
            $table->dropColumn([
                'walk_in_identity_type',
                'walk_in_identity_number',
            ]);
        });
    }
};
