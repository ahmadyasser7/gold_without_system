<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «تقرير اليوم» صار له مفتاح صلاحية مستقل (reports_daily_activity) بدل مشاركة صفحة «التقارير» العامة،
 * ليُمنح وحده دون بقية التقارير. لئلا يفقده أحد: كل دور أو موظف عنده «عرض» على صفحة «التقارير»
 * يحصل على نفس الإجراءات على المفتاح الجديد.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['role_page_permissions' => 'role_id', 'employee_page_permissions' => 'employee_id'] as $table => $owner) {
            DB::table($table)->where('page_key', 'reports')->orderBy('id')->each(function ($row) use ($table, $owner) {
                $actions = json_decode((string) $row->actions, true) ?: [];

                if (! in_array('view', $actions, true)) {
                    return;
                }

                $exists = DB::table($table)
                    ->where($owner, $row->{$owner})
                    ->where('page_key', 'reports_daily_activity')
                    ->exists();

                if ($exists) {
                    return;
                }

                DB::table($table)->insert([
                    $owner => $row->{$owner},
                    'page_key' => 'reports_daily_activity',
                    'actions' => json_encode(array_values($actions)),
                    'workspace_id' => $row->workspace_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        }
    }

    public function down(): void
    {
        DB::table('role_page_permissions')->where('page_key', 'reports_daily_activity')->delete();
        DB::table('employee_page_permissions')->where('page_key', 'reports_daily_activity')->delete();
    }
};
