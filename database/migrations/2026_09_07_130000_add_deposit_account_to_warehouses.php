<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->foreignId('deposit_account_id')->nullable()->after('cost_of_sales_account_id')
                ->constrained('accounting_accounts')->nullOnDelete();
        });

        // لقطة الحساب المستخدم فعليًا وقت الحجز — عشان الاسترداد وتطبيق العربون بالفاتورة
        // يرجعان على نفس الحساب حتى لو تغيّر إعداد المستودع لاحقًا.
        Schema::table('customer_reservations', function (Blueprint $table) {
            $table->foreignId('deposit_account_id')->nullable()->after('deposit_refunded')
                ->constrained('accounting_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deposit_account_id');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deposit_account_id');
        });
    }
};
