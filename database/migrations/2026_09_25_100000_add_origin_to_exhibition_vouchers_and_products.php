<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibition_transfer_vouchers', function (Blueprint $table) {
            $table->string('origin', 20)->default('saudi')->after('source_kind');
        });

        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->string('origin', 20)->default('saudi')->after('source_type');
        });

        // القطع الخارجية القائمة تُعتبر "استُلمت بالمعرض"، وقطع المخزون تبقى "من السعودية".
        DB::table('exhibition_products')->where('source_type', 'external')->update(['origin' => 'exhibition']);
        DB::table('exhibition_transfer_vouchers')->where('source_kind', 'external')->update(['origin' => 'exhibition']);
    }

    public function down(): void
    {
        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->dropColumn('origin');
        });

        Schema::table('exhibition_transfer_vouchers', function (Blueprint $table) {
            $table->dropColumn('origin');
        });
    }
};
