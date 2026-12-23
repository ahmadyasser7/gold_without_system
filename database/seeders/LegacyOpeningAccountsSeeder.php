<?php

namespace Database\Seeders;

use App\Models\AccountingAccount;
use Illuminate\Database\Seeder;

/**
 * حسابات مستوردة من كشف حساب نظام محاسبي سابق (كشوفات.xlsx) — صفحتا "المدينون
 * المتنوعون" (9 حسابات) و"جارى الفروع" (19 حساب) — عشان يقدر المستخدم يدخل أرصدتها
 * الافتتاحية لاحقًا عبر قيد يدوي (مو ضمن الرصيد الافتتاحي للعملاء/الموردين/الموظفين،
 * لأنها حسابات دليل عادية مو أطراف). لا تحتوي الأرصدة نفسها — بس تنشئ الحسابات؛
 * إدخال الأرصدة يصير بقيد يدوي منفصل بعد التأكد من التصنيف المحاسبي الصحيح.
 *
 * يطابق الحسابات الأب بالاسم (name_ar) لا بالكود — دليل الحسابات الفعلي بالإنتاج له
 * ترقيمه وتصنيفه الخاص، مختلف عن أي افتراض محلي. "جارى الفروع" تحديدًا لا تُنشأ كمجموعة
 * وسيطة منفصلة — فروع الشركة أبناء مباشرون لـ"الأطراف ذات العلاقة" (راجع درس #29
 * بـlessons-learned.md عن تصحيح سابق لهذا بالذات كان يُنشئ مجموعة مكررة).
 *
 * سيدر (مو Migration) — نفس نمط RestructurePayrollAccountsSeeder: يعتمد على وجود
 * شجرة الحسابات الأساسية فعليًا وقت التشغيل. كل خطوة idempotent (تشغيله أكثر من مرة
 * بالغلط ما يكرر الحسابات ولا يخرب شي).
 */
class LegacyOpeningAccountsSeeder extends Seeder
{
    private const MISC_DEBTORS = [
        'عهدة الرواتب (عزيز) - 2017',
        'علي لروس تأمين طبي',
        'احمد الحيك تأمين طبي',
        'توفيق كريك تأمين طبي',
        'مبارك علي حسين المصري تأمين طبي',
        'ابراهيم علي النسي تأمين طبي',
        'سالم عوض العلهي',
        'احمد سالم ابو شهاب',
        'سالم صالح مبارك الحارثي',
    ];

    private const BRANCHES = [
        'جارى فرع 1',
        'جارى فرع 2',
        'جارى فرع 3',
        'جاري فرع 4',
        'جاري فرع 5',
        'جاري فرع 6',
        'جاري فرع 7',
        'تحويلات الضريبة المضافة للفروع',
        'راتب فرع ( 1 )',
        'راتب فرع ( 3 )',
        'راتب فرع ( 4 )',
        'راتب فرع ( 5 )',
        'جاري بنك الانماء 2019 ( لاغي )',
        'راتب فرع ( 6 )',
        'جاري بنك سامبا 2019 ( لاغي )',
        'جاري مجوهرات مستعمل 2019 ( لاغي )',
        'صندوق مساعد الساعات',
        'صندوق مساعد جديد',
        'صندوق مساعد مستعمل',
    ];

    public function run(): void
    {
        $this->seedMiscDebtors();
        $this->seedBranches();
        $this->seedOpeningBalanceOffset();
    }

    private function seedMiscDebtors(): void
    {
        $group = AccountingAccount::where('name_ar', 'المدينون المتنوعون')->where('is_group', true)->first();

        if (! $group) {
            $receivables = AccountingAccount::where('name_ar', 'الذمم المدينة')->where('is_group', true)->first();
            if (! $receivables) {
                $this->command?->error('ما لقيت حساب "المدينون المتنوعون" ولا "الذمم المدينة" — تخطّي إنشاء حسابات المدينون المتنوعون.');

                return;
            }

            $group = AccountingAccount::create([
                'parent_id' => $receivables->id,
                'code' => $this->nextChildCode($receivables),
                'name_ar' => 'المدينون المتنوعون',
                'account_type' => $receivables->account_type,
                'normal_balance' => 'debit',
                'is_group' => true,
                'is_system' => false,
                'allow_manual_entries' => false,
                'level' => $receivables->level + 1,
                'sort_order' => 0,
                'is_active' => true,
            ]);
        }

        foreach (self::MISC_DEBTORS as $name) {
            if (AccountingAccount::where('parent_id', $group->id)->where('name_ar', $name)->exists()) {
                continue;
            }

            AccountingAccount::create([
                'parent_id' => $group->id,
                'code' => $this->nextChildCode($group),
                'name_ar' => $name,
                'account_type' => $group->account_type,
                'normal_balance' => 'debit',
                'is_group' => false,
                'is_system' => false,
                'allow_manual_entries' => true,
                'level' => $group->level + 1,
                'sort_order' => 0,
                'is_active' => true,
            ]);
        }

        $this->command?->info('تم التأكد من حسابات المدينون المتنوعون تحت "'.$group->name_ar.'" (كود '.$group->code.').');
    }

    /**
     * فروع الشركة تنحط كأبناء مباشرين لـ"الأطراف ذات العلاقة" — بدون مجموعة وسيطة باسم
     * "جارى الفروع" (تشغيلة أولى أنشأت مجموعة كهذي بالغلط ظنًا إنها لازم تكون موجودة،
     * فصار عندنا تصنيف مكرر لحد ما صُحِّح يدويًا بالإنتاج — راجع درس #29 بـlessons-learned.md).
     * كود الأبناء بصيغة "1212" + 4 أرقام تسلسلية (12120001...)، مطابقة لنمط دليل حسابات
     * الإنتاج الفعلي لهذي المجموعة بالذات (مختلف عن نمط الرقمين المستخدم بمجموعات أخرى).
     */
    private function seedBranches(): void
    {
        $relatedParties = AccountingAccount::where('name_ar', 'الأطراف ذات العلاقة')->where('is_group', true)->first();
        if (! $relatedParties) {
            $this->command?->error('ما لقيت حساب "الأطراف ذات العلاقة" — تخطّي إنشاء حسابات جارى الفروع.');

            return;
        }

        $newLevel = $relatedParties->level + 1;

        foreach (self::BRANCHES as $name) {
            if (AccountingAccount::where('parent_id', $relatedParties->id)->where('name_ar', $name)->exists()) {
                continue;
            }

            $maxSuffix = AccountingAccount::where('parent_id', $relatedParties->id)
                ->get(['code'])
                ->map(function ($child) use ($relatedParties) {
                    if (! str_starts_with($child->code, $relatedParties->code)) {
                        return null;
                    }
                    $tail = substr($child->code, strlen($relatedParties->code));

                    return ctype_digit($tail) ? (int) $tail : null;
                })
                ->filter(fn ($n) => $n !== null)
                ->max() ?? 0;

            AccountingAccount::create([
                'parent_id' => $relatedParties->id,
                'code' => $relatedParties->code.str_pad((string) ($maxSuffix + 1), 4, '0', STR_PAD_LEFT),
                'name_ar' => $name,
                'account_type' => $relatedParties->account_type,
                'normal_balance' => 'debit',
                'is_group' => false,
                'is_system' => false,
                'allow_manual_entries' => true,
                'level' => $newLevel,
                'sort_order' => 0,
                'is_active' => true,
            ]);
        }

        $this->command?->info('تم التأكد من حسابات جارى الفروع تحت "'.$relatedParties->name_ar.'" (كود '.$relatedParties->code.').');
    }

    /**
     * حساب "مقابل الأرصدة الافتتاحية" — سطر الموازنة المستخدم بالقيد اليدوي اللي يحمل
     * أرصدة جارى الفروع والمدينون المتنوعون (القيد لازم مدين=دائن، وهذا الحساب يوازن
     * صافي الفرق). لو موجود أصلًا نستخدمه، وإلا ننشئه تحت "حقوق الملكية" — قد يتكرر
     * اسم "حقوق الملكية" على أكثر من مستوى (مجموعة رئيسية + مجموعة فرعية)، فنختار
     * الأعمق (level الأكبر) لأن الحسابات الطرفية دايمًا تنحط بالمجموعة الفرعية الأخص.
     */
    private function seedOpeningBalanceOffset(): void
    {
        $existing = AccountingAccount::where('name_ar', 'مقابل الأرصدة الافتتاحية')->first();
        if ($existing) {
            if (! $existing->allow_manual_entries) {
                $existing->update(['allow_manual_entries' => true]);
                $this->command?->warn('فعّلت "يسمح بالقيد اليدوي" لحساب "مقابل الأرصدة الافتتاحية" (كود '.$existing->code.') — كان معطّل.');
            } else {
                $this->command?->info('حساب "مقابل الأرصدة الافتتاحية" موجود أصلًا (كود '.$existing->code.').');
            }

            return;
        }

        $equity = AccountingAccount::where('name_ar', 'حقوق الملكية')->where('is_group', true)
            ->orderByDesc('level')->first();
        if (! $equity) {
            $this->command?->error('ما لقيت حساب "حقوق الملكية" — تخطّي إنشاء حساب مقابل الأرصدة الافتتاحية. أنشئه يدويًا.');

            return;
        }

        $offset = AccountingAccount::create([
            'parent_id' => $equity->id,
            'code' => $this->nextChildCode($equity),
            'name_ar' => 'مقابل الأرصدة الافتتاحية',
            'account_type' => $equity->account_type,
            'normal_balance' => 'credit',
            'is_group' => false,
            'is_system' => false,
            'allow_manual_entries' => true,
            'level' => $equity->level + 1,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->command?->info('أنشأت حساب "مقابل الأرصدة الافتتاحية" تحت "'.$equity->name_ar.'" (كود '.$offset->code.').');
    }

    /**
     * كود تسلسلي جديد لابن مباشر تحت $parent: يمدّد كود الأب برقمين، ويحسب التالي
     * من أعلى لاحقة مستخدمة فعليًا بين الأبناء الحاليين (مو عدّاد بسيط) — يبقى صحيح
     * حتى لو انحذف بعض الأبناء أو كان الترقيم فيه فجوات.
     */
    private function nextChildCode(AccountingAccount $parent): string
    {
        $prefix = $parent->code;
        $maxSuffix = AccountingAccount::where('parent_id', $parent->id)
            ->get(['code'])
            ->map(function ($child) use ($prefix) {
                if (! str_starts_with($child->code, $prefix)) {
                    return null;
                }
                $tail = substr($child->code, strlen($prefix));

                return ctype_digit($tail) ? (int) $tail : null;
            })
            ->filter(fn ($n) => $n !== null)
            ->max() ?? 0;

        return $prefix.str_pad((string) ($maxSuffix + 1), 2, '0', STR_PAD_LEFT);
    }
}
