<?php

use App\Support\TenantTables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * الخطوة 2/3: يعبّئ workspace_id بكل الصفوف الحالية بأول/الوحيدة مساحة عمل موجودة
 * (اتصال central) — بيئة الإنتاج والتطوير المحليّة فيها مساحة عمل واحدة فقط حاليًا،
 * فكل البيانات القائمة تخصّها.
 */
return new class extends Migration
{
    public function up(): void
    {
        $workspaceId = DB::connection('central')->table('workspaces')->orderBy('id')->value('id');

        if (! $workspaceId) {
            return;
        }

        foreach (TenantTables::ALL as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'workspace_id')) {
                continue;
            }

            DB::table($table)->whereNull('workspace_id')->update(['workspace_id' => $workspaceId]);
        }
    }

    public function down(): void
    {
        // لا رجوع — التعبئة غير مدمرة (لا تفقد بيانات)، تُترك كما هي عند التراجع.
    }
};
