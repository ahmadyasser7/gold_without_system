<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('is_active');
        });

        // الموظفون الحاليون (قبل هذي الميجريشن) يبقون غير مقيّدين — ما ينكسر وصولهم فجأة.
        DB::table('employees')->update(['is_admin' => true]);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
