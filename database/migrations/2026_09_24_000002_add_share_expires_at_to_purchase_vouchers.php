<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_vouchers', function (Blueprint $table) {
            $table->timestamp('share_expires_at')->nullable()->index();
        });

        DB::table('purchase_vouchers')
            ->whereNull('share_expires_at')
            ->update(['share_expires_at' => now()->addDays(30)]);
    }

    public function down(): void
    {
        Schema::table('purchase_vouchers', function (Blueprint $table) {
            $table->dropColumn('share_expires_at');
        });
    }
};
