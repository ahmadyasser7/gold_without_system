<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_transfers', function (Blueprint $table) {
            $table->date('transfer_date')->nullable()->after('to_cash_account_id');
        });

        DB::statement("UPDATE cash_transfers SET transfer_date = date(created_at) WHERE transfer_date IS NULL");
    }

    public function down(): void
    {
        Schema::table('cash_transfers', function (Blueprint $table) {
            $table->dropColumn('transfer_date');
        });
    }
};
