<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_vouchers', function (Blueprint $table) {
            $table->date('voucher_date')->nullable()->after('cash_account_id');
        });

        DB::statement("UPDATE payment_vouchers SET voucher_date = date(created_at) WHERE voucher_date IS NULL");
    }

    public function down(): void
    {
        Schema::table('payment_vouchers', function (Blueprint $table) {
            $table->dropColumn('voucher_date');
        });
    }
};
