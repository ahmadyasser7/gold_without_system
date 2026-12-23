<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * حقول نموذج العميل/المورد في واجهة V2: حد الائتمان (تنبيه فقط — لا يمنع شيئًا) وأيام الائتمان والعميل الرئيسي،
 * وشروط سداد المورد، والعنوان الوطني المفصّل. كلها اختيارية ولا تغيّر أي حساب أو قيد.
 */
return new class extends Migration
{
    private array $address = ['building_no' => 20, 'street' => 120, 'district' => 120, 'city' => 100, 'postal_code' => 20, 'additional_no' => 20, 'short_address' => 20, 'country' => 100];

    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('credit_limit', 14, 2)->nullable()->after('notes');
            $table->unsignedSmallInteger('credit_days')->nullable()->after('credit_limit');
            $table->unsignedBigInteger('parent_customer_id')->nullable()->after('credit_days');
            foreach ($this->address as $col => $len) {
                $table->string($col, $len)->nullable();
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->unsignedSmallInteger('payment_days')->nullable()->after('notes');
            $table->string('preferred_payment_method', 20)->nullable()->after('payment_days');
            $table->string('iban', 40)->nullable()->after('preferred_payment_method');
            foreach ($this->address as $col => $len) {
                $table->string($col, $len)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(array_merge(['credit_limit', 'credit_days', 'parent_customer_id'], array_keys($this->address)));
        });
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(array_merge(['payment_days', 'preferred_payment_method', 'iban'], array_keys($this->address)));
        });
    }
};
