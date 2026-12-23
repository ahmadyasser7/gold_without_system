<?php

use App\Support\TenantTables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الخطوة 1/3 من تحويل مساحات العمل لقاعدة بيانات مشتركة (راجع lessons-learned.md
 * و decisions.md): يضيف عمود workspace_id (nullable مبدئيًا) لكل جدول تشغيلي. بدون
 * FK حقيقي لـworkspaces لأنها بقاعدة اتصال central منفصلة فعليًا. الخطوة 2 تعبّئ
 * القيم، والخطوة 3 تثبّت NOT NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (TenantTables::ALL as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'workspace_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('workspace_id')->nullable();
                $t->index('workspace_id');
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
                $t->dropIndex([$t->getTable().'_workspace_id_index']);
                $t->dropColumn('workspace_id');
            });
        }
    }
};
