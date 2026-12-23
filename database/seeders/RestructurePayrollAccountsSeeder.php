<?php

namespace Database\Seeders;

use App\Models\AccountingAccount;
use Illuminate\Database\Seeder;

/**
 * إعادة هيكلة بطلب صريح من المستخدم: مجموعة "مصروفات عمومية وإدارية" جديدة تحت
 * "6 المصروفات التشغيلية"، فيها 4 حسابات (رواتب وأجور، مياه وكهرباء، قطع غيار
 * ومهمات، مواد تعبئة وتغليف) + حساب التزام جديد للتأمينات الاجتماعية المستحقة.
 *
 * سيدر (مو Migration) عمدًا — نفس نمط AzizChartOfAccountsSeeder: يعتمد على وجود
 * الحسابات المصدر فعليًا بقاعدة البيانات وقت التشغيل، وMigration عادي يشتغل ضمن
 * تسلسل migrate العام قد يسبق أي seed على تثبيت جديد. كل خطوة محروسة ومتكررة الأمان
 * (idempotent) — تشغيله أكثر من مرة بالغلط ما يكرر ولا يخرب شي.
 */
class RestructurePayrollAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $operating = AccountingAccount::where('code', '6')->first();
        if (! $operating) {
            $this->command?->error('حساب "6 المصروفات التشغيلية" غير موجود — تخطّي إعادة الهيكلة.');

            return;
        }

        $gaGroup = AccountingAccount::where('code', '60')->first();
        if (! $gaGroup) {
            $gaGroup = AccountingAccount::create([
                'parent_id' => $operating->id,
                'code' => '60',
                'name_ar' => 'مصروفات عمومية وإدارية',
                'account_type' => 'expense',
                'normal_balance' => 'debit',
                'is_group' => true,
                'is_system' => false,
                'allow_manual_entries' => false,
                'level' => $operating->level + 1,
                'sort_order' => 0,
                'is_active' => true,
            ]);
        }

        // إعادة تفريع الحسابات الموجودة (نقل، مو نسخ) — القيود المحاسبية الموجودة تشير
        // لمعرّف الحساب مباشرة، فما تتأثر؛ بس تقارير التجميع الهرمي (ميزان المراجعة،
        // قائمة الدخل) بتعكس الآن التجميع الصحيح تحت المجموعة الجديدة.
        AccountingAccount::whereIn('code', ['6101', '6116'])
            ->where('parent_id', '!=', $gaGroup->id)
            ->get()
            ->each(fn ($account) => $account->update(['parent_id' => $gaGroup->id, 'level' => $gaGroup->level + 1]));

        // حساب مدمج جديد بدل 6301+6302 المنفصلين (بطلب المستخدم) — القديمان يُعطَّلان
        // لا يُحذَفان، حفاظًا على أي حركة تاريخية مرتبطة فيهم.
        if (! AccountingAccount::where('code', '6001')->exists()) {
            AccountingAccount::create([
                'parent_id' => $gaGroup->id,
                'code' => '6001',
                'name_ar' => 'مصاريف المياه والكهرباء',
                'account_type' => 'expense',
                'normal_balance' => 'debit',
                'is_group' => false,
                'is_system' => false,
                'allow_manual_entries' => true,
                'level' => $gaGroup->level + 1,
                'sort_order' => 0,
                'is_active' => true,
            ]);
        }
        AccountingAccount::whereIn('code', ['6301', '6302'])->update(['is_active' => false]);

        if (! AccountingAccount::where('code', '6002')->exists()) {
            AccountingAccount::create([
                'parent_id' => $gaGroup->id,
                'code' => '6002',
                'name_ar' => 'قطع غيار ومهمات',
                'account_type' => 'expense',
                'normal_balance' => 'debit',
                'is_group' => false,
                'is_system' => false,
                'allow_manual_entries' => true,
                'level' => $gaGroup->level + 1,
                'sort_order' => 0,
                'is_active' => true,
            ]);
        }

        $payrollLiabilities = AccountingAccount::where('code', '2104')->first();
        if ($payrollLiabilities && ! AccountingAccount::where('code', '210403')->exists()) {
            AccountingAccount::create([
                'parent_id' => $payrollLiabilities->id,
                'code' => '210403',
                'name_ar' => 'تأمينات اجتماعية مستحقة',
                'account_type' => 'liability',
                'normal_balance' => 'credit',
                'is_group' => false,
                'is_system' => false,
                'allow_manual_entries' => true,
                'level' => $payrollLiabilities->level + 1,
                'sort_order' => 0,
                'is_active' => true,
            ]);
        }

        $this->command?->info('تمت إعادة هيكلة حسابات الرواتب والمصاريف العمومية والإدارية.');
    }
}
