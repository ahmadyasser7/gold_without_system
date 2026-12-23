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
        Schema::table('opening_entry_lines', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->after('supplier_id')
                ->constrained('employees')->cascadeOnDelete();
        });

        // enum('customer','supplier') و enum('customers','suppliers') فعليًا VARCHAR بدون قيد
        // بـSQLite (بيئة التطوير)، لكن MySQL (الإنتاج) ينفّذها ENUM حقيقي بقيد صارم على القيم —
        // لازم تعديل صريح هناك وإلا يفشل أي إدخال بقيمة 'employee'/'employees'.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE opening_entry_lines MODIFY party_type ENUM('customer','supplier','employee') NOT NULL");
            DB::statement("ALTER TABLE opening_entries MODIFY entry_type ENUM('customers','suppliers','employees') NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE opening_entries MODIFY entry_type ENUM('customers','suppliers') NOT NULL");
            DB::statement("ALTER TABLE opening_entry_lines MODIFY party_type ENUM('customer','supplier') NOT NULL");
        }

        Schema::table('opening_entry_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
        });
    }
};
