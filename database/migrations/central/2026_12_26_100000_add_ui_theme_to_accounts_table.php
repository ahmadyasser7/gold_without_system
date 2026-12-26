<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ثيم واجهة كل مستخدم (اختيار شخصي يتبعه في كل مساحة عمل):
 * null/modern = «العصري» (التصميم القديم، الافتراضي) · classic = «الكلاسيكي» (التصميم الجديد V2).
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        if (Schema::connection('central')->hasColumn('accounts', 'ui_theme')) {
            return;
        }

        Schema::connection('central')->table('accounts', function (Blueprint $table) {
            $table->string('ui_theme', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('accounts', function (Blueprint $table) {
            $table->dropColumn('ui_theme');
        });
    }
};
