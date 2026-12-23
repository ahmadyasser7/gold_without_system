<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * صلاحية «إلغاء» صارت مستقلة عن «ترحيل/تأكيد». لئلا يفقد أحد القدرة الحالية عند النشر:
 * كل دور أو موظف عنده «post» على صفحة يحصل على «cancel» بنفس الصفحة؛ والمالك يسحبها بعدها ممن يريد.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['role_page_permissions', 'employee_page_permissions'] as $table) {
            DB::table($table)->orderBy('id')->each(function ($row) use ($table) {
                $actions = json_decode((string) $row->actions, true) ?: [];

                if (in_array('post', $actions, true) && ! in_array('cancel', $actions, true)) {
                    $actions[] = 'cancel';
                    DB::table($table)->where('id', $row->id)->update(['actions' => json_encode(array_values($actions))]);
                }
            });
        }
    }

    public function down(): void
    {
        // لا رجوع: لا نعرف من كان عنده «cancel» قبل الهجرة ومن أُضيفت له.
    }
};
