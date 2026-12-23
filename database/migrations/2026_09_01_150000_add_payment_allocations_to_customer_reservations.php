<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_reservations', function (Blueprint $table) {
            $table->json('payment_allocations')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('customer_reservations', function (Blueprint $table) {
            $table->dropColumn('payment_allocations');
        });
    }
};
