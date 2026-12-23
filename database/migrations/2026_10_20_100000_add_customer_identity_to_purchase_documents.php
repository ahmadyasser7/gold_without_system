<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * بيانات هوية العميل النقدي في فاتورة الشراء (رقم الهوية، الجنسية، تاريخ الميلاد) وجنسية/تاريخ ميلاد
 * عميل سند الشراء (رقم الهوية موجود أصلًا بالسند). كلها nullable كي لا تتأثر السجلات القائمة؛
 * الإلزام يُطبَّق بالتحقق (validation) على السجلات الجديدة فقط.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->string('walk_in_identity_number', 50)->nullable()->after('walk_in_phone');
            $table->foreignId('walk_in_nationality_country_id')->nullable()->after('walk_in_identity_number')
                ->constrained('country_risk_ratings')->nullOnDelete();
            $table->date('walk_in_birth_date')->nullable()->after('walk_in_nationality_country_id');
        });

        Schema::table('purchase_vouchers', function (Blueprint $table) {
            $table->foreignId('customer_nationality_country_id')->nullable()->after('customer_id_number')
                ->constrained('country_risk_ratings')->nullOnDelete();
            $table->date('customer_birth_date')->nullable()->after('customer_nationality_country_id');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_vouchers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_nationality_country_id');
            $table->dropColumn('customer_birth_date');
        });

        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('walk_in_nationality_country_id');
            $table->dropColumn(['walk_in_identity_number', 'walk_in_birth_date']);
        });
    }
};
