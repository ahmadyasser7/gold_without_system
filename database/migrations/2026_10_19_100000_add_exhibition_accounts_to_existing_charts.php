<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * حسابات المعارض (مصاريف المعارض، مستحقات المصاريف، مبيعات وتكلفة المعارض) أُضيفت للشجرة المقترحة
 * فتصل الشركات الجديدة فقط. هذي الـmigration تضيفها للشركات القائمة بلا مساس بأي حساب موجود:
 * تُضاف فقط لو الكود غير موجود وحسابه الأب موجود بنفس الشركة (إضافي بحت، لا حذف ولا تعديل).
 */
return new class extends Migration
{
    private const ACCOUNTS = [
        ['6120', '61', 'مصاريف المعارض', 'other_expense', 'debit', true, 3, 20],
        ['612001', '6120', 'فندق وإقامة', 'other_expense', 'debit', false, 4, 10],
        ['612002', '6120', 'تذاكر طيران', 'other_expense', 'debit', false, 4, 20],
        ['612003', '6120', 'مخلص جمركي', 'other_expense', 'debit', false, 4, 30],
        ['612004', '6120', 'رسوم جناح', 'other_expense', 'debit', false, 4, 40],
        ['612005', '6120', 'رسوم مشاركة', 'other_expense', 'debit', false, 4, 50],
        ['612006', '6120', 'نقل وشحن', 'other_expense', 'debit', false, 4, 60],
        ['612007', '6120', 'ديكور وتجهيزات', 'other_expense', 'debit', false, 4, 70],
        ['612008', '6120', 'عمالة مؤقتة', 'other_expense', 'debit', false, 4, 80],
        ['612009', '6120', 'تسويق وإعلانات', 'other_expense', 'debit', false, 4, 90],
        ['612010', '6120', 'ضيافة', 'other_expense', 'debit', false, 4, 100],
        ['612011', '6120', 'تغليف', 'other_expense', 'debit', false, 4, 110],
        ['612012', '6120', 'رسوم حكومية', 'other_expense', 'debit', false, 4, 120],
        ['612013', '6120', 'مصاريف معارض أخرى', 'other_expense', 'debit', false, 4, 130],
        ['22050016', '2205', 'مستحقات مصاريف المعارض', 'liability', 'credit', false, 4, 150],
        ['41010006', '4101', 'مبيعات المعارض', 'revenue', 'credit', false, 4, 50],
        ['41030002', '4103', 'تكلفة مبيعات المعارض', 'cost_of_sales', 'debit', false, 4, 20],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('accounting_accounts')) {
            return;
        }

        $workspaceIds = DB::table('accounting_accounts')->distinct()->pluck('workspace_id');

        foreach ($workspaceIds as $workspaceId) {
            foreach (self::ACCOUNTS as [$code, $parentCode, $name, $type, $balance, $isGroup, $level, $sort]) {
                $exists = DB::table('accounting_accounts')->where('workspace_id', $workspaceId)->where('code', $code)->exists();
                $parentId = DB::table('accounting_accounts')->where('workspace_id', $workspaceId)->where('code', $parentCode)->value('id');

                if ($exists || ! $parentId) {
                    continue;
                }

                DB::table('accounting_accounts')->insert([
                    'workspace_id' => $workspaceId,
                    'parent_id' => $parentId,
                    'code' => $code,
                    'name_ar' => $name,
                    'account_type' => $type,
                    'normal_balance' => $balance,
                    'is_group' => $isGroup,
                    'is_system' => false,
                    'allow_manual_entries' => ! $isGroup,
                    'level' => $level,
                    'sort_order' => $sort,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // إضافية فقط: قد تكون عليها قيود لاحقة، فلا تُحذف.
    }
};
