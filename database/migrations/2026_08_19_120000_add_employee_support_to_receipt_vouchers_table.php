<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->after('supplier_id')
                ->constrained('employees')->nullOnDelete();
        });

        // enum('customer','supplier','other') فعليًا VARCHAR بدون قيد بـSQLite (بيئة التطوير)، لكن
        // MySQL (الإنتاج) ينفّذها ENUM حقيقي بقيد صارم على القيم — لازم تعديل صريح هناك وإلا يفشل
        // أي إدخال بقيمة 'employee'.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE receipt_vouchers MODIFY payer_type ENUM('customer','supplier','employee','other') NOT NULL DEFAULT 'customer'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE receipt_vouchers MODIFY payer_type ENUM('customer','supplier','other') NOT NULL DEFAULT 'customer'");
        }

        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
        });
    }
};
