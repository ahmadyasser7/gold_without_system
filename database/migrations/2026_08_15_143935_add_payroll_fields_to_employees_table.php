<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('base_salary', 12, 2)->default(0)->after('is_admin');
            $table->decimal('housing_allowance', 12, 2)->default(0)->after('base_salary');
            $table->decimal('transport_allowance', 12, 2)->default(0)->after('housing_allowance');
            $table->decimal('meal_allowance', 12, 2)->default(0)->after('transport_allowance');
            $table->decimal('phone_allowance', 12, 2)->default(0)->after('meal_allowance');
            $table->boolean('gosi_enabled')->default(false)->after('phone_allowance');
            $table->decimal('gosi_employee_percent', 5, 2)->nullable()->after('gosi_enabled');
            $table->decimal('gosi_company_percent', 5, 2)->nullable()->after('gosi_employee_percent');
            $table->boolean('medical_insurance_enabled')->default(false)->after('gosi_company_percent');
            $table->decimal('medical_insurance_monthly_cost', 12, 2)->nullable()->after('medical_insurance_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'base_salary', 'housing_allowance', 'transport_allowance', 'meal_allowance', 'phone_allowance',
                'gosi_enabled', 'gosi_employee_percent', 'gosi_company_percent',
                'medical_insurance_enabled', 'medical_insurance_monthly_cost',
            ]);
        });
    }
};
