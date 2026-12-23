<?php

namespace App\Services;

use App\Models\Workspace;
use App\Support\NoStockWorkspace;
use App\Support\TenantTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class WorkspaceChartCloneService
{
    private const RESET_PRESERVED_TABLES = [
        'employees',
        'roles',
        'role_page_permissions',
        'employee_page_permissions',
        'accounting_accounts',
    ];

    /**
     * يستبدل شجرة مساحة هدف فارغة بنسخة طبق الأصل من شجرة مساحة المصدر:
     * كل الحسابات (بما فيها حسابات العملاء والموردين الفردية) بنفس الأكواد والأسماء والترتيب.
     */
    public function clone(Workspace $source, Workspace $target): int
    {
        if ($source->id === $target->id) {
            throw ValidationException::withMessages([
                'target_workspace_id' => 'اختر مساحة هدف مختلفة عن مساحة المصدر.',
            ]);
        }

        $this->ensureTargetCanBeReplaced((int) $target->id);

        $sourceAccounts = DB::table('accounting_accounts')
            ->where('workspace_id', $source->id)
            ->orderBy('level')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($sourceAccounts->isEmpty()) {
            throw ValidationException::withMessages([
                'source_workspace_id' => 'مساحة المصدر لا تحتوي شجرة حسابات قابلة للاستنساخ.',
            ]);
        }

        return DB::transaction(function () use ($sourceAccounts, $target) {
            $this->ensureTargetCanBeReplaced((int) $target->id);

            // المستودع التلقائي (فارغ) يشير لحسابات ستُستبدل؛ يُحذف ويُعاد إنشاؤه مربوطًا بالشجرة الجديدة.
            DB::table('warehouses')->where('workspace_id', $target->id)->where('code', NoStockWorkspace::WAREHOUSE_CODE)->delete();

            // فكّ الروابط الهرمية أولًا حتى لا يعيق قيد الأب الحذف مهما كان ترتيب level.
            DB::table('accounting_accounts')->where('workspace_id', $target->id)->update(['parent_id' => null]);
            DB::table('accounting_accounts')->where('workspace_id', $target->id)->delete();

            $newIdsBySourceId = [];
            $now = now();

            // الإدخال بترتيب الأب قبل الابن (وليس بترتيب level فقط) حتى لا يسقط حساب بصمت
            // إن كان level مصدره غير متسق مع أبيه.
            $pending = $sourceAccounts->values();

            do {
                $progress = false;

                foreach ($pending as $key => $account) {
                    $parentId = $account->parent_id ? ($newIdsBySourceId[$account->parent_id] ?? null) : null;

                    if ($account->parent_id && ! $parentId) {
                        continue;
                    }

                    $newIdsBySourceId[$account->id] = $this->insertAccount($account, $target->id, $parentId, $now);
                    $pending->forget($key);
                    $progress = true;
                }
            } while ($progress && $pending->isNotEmpty());

            // النسخ طبق الأصل: أي نقص يُلغي العملية كاملة بدل أن يمر بصمت.
            if ($pending->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'source_workspace_id' => 'تعذر نسخ '.$pending->count().' حسابًا لأن الحساب الأب غير موجود بالمصدر: '
                        .$pending->pluck('code')->take(10)->implode('، '),
                ]);
            }

            return count($newIdsBySourceId);
        });
    }

    private function insertAccount(object $account, int $workspaceId, ?int $parentId, $now): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $workspaceId,
            'parent_id' => $parentId,
            'code' => $account->code,
            'name_ar' => $account->name_ar,
            'name_en' => $account->name_en,
            'account_type' => $account->account_type,
            'normal_balance' => $account->normal_balance,
            'is_group' => $account->is_group,
            'is_system' => $account->is_system,
            'allow_manual_entries' => $account->allow_manual_entries,
            'level' => $account->level,
            'sort_order' => $account->sort_order,
            'is_active' => $account->is_active,
            'notes' => $account->notes,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Remove all target business data while preserving employee access, then clone the full chart.
     *
     * @return array{deleted_rows:int, copied_accounts:int, preserved_employees:int}
     */
    public function resetTargetAndClone(Workspace $source, Workspace $target): array
    {
        if ($source->id === $target->id) {
            throw ValidationException::withMessages([
                'target_workspace_id' => 'اختر مساحة هدف مختلفة عن مساحة المصدر.',
            ]);
        }

        $sourceAccountCount = DB::table('accounting_accounts')->where('workspace_id', $source->id)->count();
        $preservedEmployees = Schema::hasTable('employees')
            ? DB::table('employees')->where('workspace_id', $target->id)->count()
            : 0;
        $deletedRows = 0;
        $copiedAccounts = 0;

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($source, $target, $sourceAccountCount, &$deletedRows, &$copiedAccounts) {
                foreach (array_reverse(TenantTables::ALL) as $table) {
                    if (in_array($table, self::RESET_PRESERVED_TABLES, true)
                        || ! Schema::hasTable($table)
                        || ! Schema::hasColumn($table, 'workspace_id')) {
                        continue;
                    }

                    $deletedRows += DB::table($table)->where('workspace_id', $target->id)->delete();
                }

                $copiedAccounts = $this->clone($source, $target);

                if (DB::table('accounting_accounts')->where('workspace_id', $source->id)->count() !== $sourceAccountCount) {
                    throw new \RuntimeException('تغير عدد حسابات مساحة المصدر أثناء العملية؛ أوقفت عملية التحقق.');
                }

                if (DB::table('accounting_accounts')->where('workspace_id', $target->id)->count() !== $copiedAccounts) {
                    throw new \RuntimeException('عدد الحسابات المنسوخة إلى مساحة الهدف غير مطابق لنتيجة العملية.');
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return [
            'deleted_rows' => $deletedRows,
            'copied_accounts' => $copiedAccounts,
            'preserved_employees' => $preservedEmployees,
        ];
    }

    /** @return array{total:int} */
    public function sourceChartSummary(Workspace $source): array
    {
        return ['total' => DB::table('accounting_accounts')->where('workspace_id', $source->id)->count()];
    }

    /** @return array<string, int> */
    public function targetDataCounts(Workspace $target): array
    {
        return collect(TenantTables::ALL)
            ->filter(fn (string $table) => Schema::hasTable($table) && Schema::hasColumn($table, 'workspace_id'))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->where('workspace_id', $target->id)->count()])
            ->filter()
            ->all();
    }

    /**
     * فحص عام (مو خاص باستنساخ الشجرة فقط) — هل مساحة العمل فارغة من أي بيانات تشغيلية؟
     * يُستخدم أيضًا قبل ترقية مساحة فرعية لرئيسية (app:promote-workspace-to-main).
     */
    public function ensureTargetCanBeReplaced(int $workspaceId): void
    {
        $allowedInitializationTables = [
            'employees', 'roles', 'role_page_permissions', 'employee_page_permissions',
            'accounting_accounts', 'activity_logs', 'settings',
        ];

        $businessTables = collect(TenantTables::ALL)
            ->diff($allowedInitializationTables)
            ->filter(fn (string $table) => Schema::hasTable($table)
                && Schema::hasColumn($table, 'workspace_id')
                && DB::table($table)->where('workspace_id', $workspaceId)
                    // المستودع الثابت لمساحة «وزن بدون مخزون» يُنشأ تلقائيًا وليس بيانات تشغيلية.
                    ->when($table === 'warehouses', fn ($q) => $q->where('code', '!=', NoStockWorkspace::WAREHOUSE_CODE))
                    ->exists());

        $settingsUseAccounts = Schema::hasTable('settings')
            && collect([
                'payroll_expense_account_id',
                'payroll_payable_account_id',
                'gosi_payable_account_id',
                'gosi_company_expense_account_id',
                'employee_advances_account_id',
                'late_penalties_account_id',
                'other_deductions_account_id',
            ])->filter(fn (string $column) => Schema::hasColumn('settings', $column))
                ->contains(fn (string $column) => DB::table('settings')
                    ->where('workspace_id', $workspaceId)
                    ->whereNotNull($column)
                    ->exists());

        if ($businessTables->isNotEmpty() || $settingsUseAccounts) {
            throw ValidationException::withMessages([
                'target_workspace_id' => 'لا يمكن استبدال الشجرة: مساحة الهدف تحتوي بيانات تشغيلية. استخدم مساحة جديدة أو فارغة.',
            ]);
        }
    }

}
