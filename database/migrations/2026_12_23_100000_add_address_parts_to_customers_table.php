<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** عنوان العميل مفصّل: الدولة، المدينة، الحي، الشارع، رقم المبنى، الرقم الإضافي، الرمز البريدي (حقل address القديم يُركَّب منها). */
return new class extends Migration
{
    private const COLUMNS = [
        'address_country' => 100, 'address_city' => 100, 'address_district' => 100, 'address_street' => 150,
        'address_building_no' => 20, 'address_additional_no' => 20, 'address_postal_code' => 20,
    ];

    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            foreach (self::COLUMNS as $column => $length) {
                $table->string($column, $length)->nullable()->after('address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(array_keys(self::COLUMNS));
        });
    }
};
