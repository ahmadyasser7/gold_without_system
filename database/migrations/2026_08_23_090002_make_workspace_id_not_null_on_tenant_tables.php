<?php

use App\Support\TenantTables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الخطوة 3/3: بعد ما الخطوة 2 عبّت كل الصفوف، نثبّت العمود NOT NULL بكل جدول.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (TenantTables::ALL as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'workspace_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('workspace_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (TenantTables::ALL as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'workspace_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('workspace_id')->nullable()->change();
            });
        }
    }
};
