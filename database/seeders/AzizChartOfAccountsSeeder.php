<?php

namespace Database\Seeders;

use App\Models\AccountingAccount;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * سيدر مبني من تصدير شجرة حسابات حقيقية (عميل Jewellery System — aziz-accounts.txt)،
 * بتسلسل هرمي مُستنتج من المسافات البادئة بالملف المصدر مباشرة. تُستخدم كمرجع محلي
 * غني بتفاصيل حسابات السلف والمصاريف العمومية (رواتب وأجور وبدلات وغيرها) — مو بديل
 * لـ AccountingAccountSeeder الافتراضي، ولا مربوطة بأي منطق ترحيل بالتطبيق.
 *
 * إجمالي الحسابات بالمصدر: 235.
 */
class AzizChartOfAccountsSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (AccountingAccount::query()->exists()) {
            $this->command?->error('شجرة الحسابات معبأة بالفعل — هذا السيدر مخصص لقاعدة بيانات فاضية بس.');
            return;
        }

        foreach ($this->template() as $node) {
            $this->createNode($node, null, 1);
        }
    }

    private function createNode(array $node, ?int $parentId, int $level): void
    {
        $children = $node['children'] ?? [];
        unset($node['children']);

        $account = AccountingAccount::create([
            'parent_id' => $parentId,
            'code' => $node['code'],
            'name_ar' => $node['name_ar'],
            'name_en' => null,
            'account_type' => $node['account_type'],
            'normal_balance' => $node['normal_balance'],
            'is_group' => $node['is_group'],
            'is_system' => $node['is_system'],
            'allow_manual_entries' => ! $node['is_group'],
            'level' => $level,
            'sort_order' => 0,
            'is_active' => $node['is_active'],
        ]);

        foreach ($children as $child) {
            $this->createNode($child, $account->id, $level + 1);
        }
    }

    private function template(): array
    {
        return [
            $this->node('1', 'الأصول', 'asset', 'debit', true, true, true, [
                $this->node('11', 'الأصول المتداولة', 'asset', 'debit', true, true, true, [
                    $this->node('11007', '.', 'asset', 'debit', false, false, true),
                    $this->node('1101', 'النقدية', 'asset', 'debit', true, true, true, [
                        $this->node('110101', 'الصندوق الرئيسي', 'asset', 'debit', false, false, true),
                        $this->node('110102', 'صندوق الامانات', 'asset', 'debit', false, false, true),
                        $this->node('110103', 'صندوق الساعات', 'asset', 'debit', false, false, true),
                        $this->node('110104', 'صندوق الجديد', 'asset', 'debit', false, false, true),
                        $this->node('110105', 'صندوق المستعمل', 'asset', 'debit', false, false, true),
                        $this->node('110106', 'صندوق مبيعات المعرض', 'asset', 'debit', false, false, true),
                        $this->node('110107', 'الصندوق المساعد', 'asset', 'debit', false, false, true),
                    ]),
                    $this->node('1102', 'البنوك', 'asset', 'debit', true, true, true, [
                        $this->node('110201', 'البنك الاهلى 100', 'asset', 'debit', false, false, true),
                        $this->node('110202', 'االبنك لاهلى 108', 'asset', 'debit', false, false, true),
                        $this->node('110203', 'البنك الاهلى 208', 'asset', 'debit', false, false, true),
                        $this->node('110204', 'البنك الاهلى 103', 'asset', 'debit', false, false, true),
                        $this->node('110205', 'البنك الاهلى 101', 'asset', 'debit', false, false, true),
                        $this->node('110206', 'البنك الاهلى 210', 'asset', 'debit', false, false, true),
                        $this->node('110207', 'البنك الاهلى 206', 'asset', 'debit', false, false, true),
                        $this->node('110208', 'البنك الاهلى 201', 'asset', 'debit', false, false, true),
                        $this->node('110209', 'بنك الانماء', 'asset', 'debit', false, false, true),
                    ]),
                    $this->node('1103', 'الذمم المدينة', 'asset', 'debit', true, true, true, [
                        $this->node('110301', 'حساب رقابة العملاء', 'asset', 'debit', false, true, true),
                        $this->node('110302', 'سلف العاملين', 'asset', 'debit', false, false, true),
                    ]),
                    $this->node('1104', 'المخزون', 'asset', 'debit', true, true, true, [
                        $this->node('110401', 'مخزون الذهب والمجوهرات', 'asset', 'debit', false, true, true),
                        $this->node('110402', 'مخزون الألماس', 'asset', 'debit', false, true, true),
                        $this->node('110403', 'مخزون الأحجار الكريمة', 'asset', 'debit', false, true, true),
                        $this->node('110404', 'مخزون مواد التغليف', 'asset', 'debit', false, false, true),
                        $this->node('110405', 'بضاعة بالطريق', 'asset', 'debit', false, false, true),
                        $this->node('110406', 'مستودع الساعات', 'asset', 'debit', false, false, true),
                        $this->node('110407', 'مستودع الجديد', 'asset', 'debit', false, false, true),
                        $this->node('110408', 'مستودع المستعمل', 'asset', 'debit', false, false, true),
                        $this->node('110409', 'مستودع الامانات', 'asset', 'debit', false, false, true),
                    ]),
                    $this->node('1105', 'دفعات ومصروفات مقدمة', 'asset', 'debit', true, true, true, [
                        $this->node('110501', 'دفعات مقدمة للموردين', 'asset', 'debit', false, false, true),
                        $this->node('110502', 'إيجارات مدفوعة مقدماً', 'asset', 'debit', false, false, true),
                        $this->node('110503', 'سلف وعهد الموظفين', 'asset', 'debit', false, false, true),
                        $this->node('110504', 'الايجارات المدفوعة مقدما', 'asset', 'debit', false, false, true),
                        $this->node('110505', 'مصروفات اخرى مدفوعة مقدما', 'asset', 'debit', false, false, true),
                    ]),
                    $this->node('1106', 'الضرائب المدينة', 'asset', 'debit', true, true, true, [
                        $this->node('110601', 'ضريبة القيمة المضافة - مدخلات', 'asset', 'debit', false, true, true),
                    ]),
                    $this->node('1107', 'الدفع الالكترونى', 'asset', 'debit', false, false, true),
                    $this->node('1108', 'شبكات تحت التحصيل', 'asset', 'debit', false, false, false),
                    $this->node('1109', 'حسابات مدينة متوعة الشبكات غير المحصلة', 'asset', 'debit', true, false, true, [
                        $this->node('110901', 'شبكات غير محصلة الاهلى 101', 'asset', 'debit', false, false, true),
                        $this->node('110902', 'شبكات غير محصلة الاهلى 108', 'asset', 'debit', false, false, true),
                        $this->node('110903', 'شبكات غير محصلة الانماء', 'asset', 'debit', false, false, true),
                        $this->node('110904', 'شبكات غير محصلة الاهلى استقطاع', 'asset', 'debit', false, false, true),
                        $this->node('110905', 'صندوق مراقبة الشبكات السعودية', 'asset', 'debit', false, false, true),
                    ]),
                    $this->node('1110', 'المدينون المتنوعون', 'asset', 'debit', true, false, true, [
                        $this->node('11101', 'عهدة الرواتب', 'asset', 'debit', false, false, true),
                        $this->node('111017', 'سالم عوض الهلعى', 'asset', 'debit', false, false, true),
                        $this->node('11102', 'على لروس تامين طبى', 'asset', 'debit', false, false, true),
                        $this->node('11103', 'احمد الحيك تامين طبى', 'asset', 'debit', false, false, true),
                        $this->node('11104', 'توفيق كريك تامين طبى', 'asset', 'debit', false, false, true),
                        $this->node('11105', 'مبارك على حسين المصرى تامين طبى', 'asset', 'debit', false, false, true),
                        $this->node('11106', 'ابراهيم على تامين طبى', 'asset', 'debit', false, false, true),
                        $this->node('11108', 'احمد سالم ابوشهاب', 'asset', 'debit', false, false, true),
                        $this->node('11109', 'سالم صالح مبارك الحارثى', 'asset', 'debit', false, false, true),
                    ]),
                    $this->node('11111', '.', 'asset', 'debit', true, false, true),
                    $this->node('1112', '0', 'asset', 'debit', true, false, true),
                    $this->node('1113', '0', 'asset', 'debit', false, false, false),
                ]),
                $this->node('12', 'الأصول غير المتداولة', 'asset', 'debit', true, true, true, [
                    $this->node('1201', 'الأثاث والتجهيزات', 'asset', 'debit', false, false, true),
                    $this->node('1202', 'اجهزة كهربائية والكترونيات وحاسبات', 'asset', 'debit', false, false, true),
                    $this->node('1203', 'الأنظمة والبرامج', 'asset', 'debit', false, false, true),
                    $this->node('1204', 'اجهزة التكييف', 'asset', 'debit', false, false, true),
                    $this->node('1205', 'السيارات', 'asset', 'debit', false, false, true),
                    $this->node('1206', 'المبانى', 'asset', 'debit', false, false, true),
                    $this->node('1207', 'الاراضى', 'asset', 'debit', false, false, true),
                    $this->node('1291', 'مجمع الإهلاك', 'asset', 'credit', false, false, true),
                ]),
            ]),
            $this->node('2', 'الالتزامات', 'liability', 'credit', true, true, true, [
                $this->node('21', 'الالتزامات المتداولة', 'liability', 'credit', true, true, true, [
                    $this->node('2101', 'الذمم الدائنة', 'liability', 'credit', true, true, true, [
                        $this->node('210101', 'حساب رقابة الموردين', 'liability', 'credit', false, true, true),
                        $this->node('210102', 'عارضى المجوهرات', 'liability', 'credit', false, false, true),
                        $this->node('210103', 'عارضى شراء المستعمل', 'liability', 'credit', false, false, true),
                        $this->node('21014', 'عارضى مجوهرات شركات', 'liability', 'credit', false, false, true),
                    ]),
                    $this->node('2102', 'دفعات مقدمة من العملاء', 'liability', 'credit', false, false, true),
                    $this->node('2103', 'الضرائب الدائنة', 'liability', 'credit', true, true, true, [
                        $this->node('210301', 'ضريبة القيمة المضافة - مخرجات', 'liability', 'credit', false, true, true),
                        $this->node('210302', 'ضريبة القيمة المضافة المستحقة', 'liability', 'credit', false, true, true),
                    ]),
                    $this->node('2104', 'الرواتب والمستحقات', 'liability', 'credit', true, true, true, [
                        $this->node('210401', 'رواتب مستحقة', 'liability', 'credit', false, false, true),
                        $this->node('210402', 'عمولات مستحقة', 'liability', 'credit', false, false, true),
                    ]),
                    $this->node('2105', 'أمانات الغير', 'liability', 'credit', true, true, true, [
                        $this->node('210501', 'مستحقات موردي الأمانات', 'liability', 'credit', false, true, true),
                    ]),
                    // مُصحَّح: كان بالمصدر حساب فاضي معطّل ("." | OFF) — التطبيق يفترض وجود
                    // هذا الكود بالذات فعّالًا كحساب التزام مصاريف المعارض غير المدفوعة
                    // (ExhibitionExpenseService::PAYABLE_ACCOUNT_CODE)، فتم استبدال محتواه
                    // بدل تركه كما هو، عكس بقية الشجرة المنقولة حرفيًا.
                    $this->node('2106', 'التزام مستحق - مصاريف المعارض', 'liability', 'credit', false, true, true),
                    $this->node('2107', 'مصروفات مستحقة', 'liability', 'credit', true, false, true),
                    $this->node('2108', 'المخصصات', 'liability', 'credit', true, false, true),
                ]),
                $this->node('22', 'الالتزامات طويلة الأجل', 'liability', 'credit', true, true, true, [
                    $this->node('2201', 'قرض البنك الاهلى', 'liability', 'credit', false, false, true),
                ]),
            ]),
            $this->node('3', 'حقوق الملكية', 'equity', 'credit', true, true, true, [
                $this->node('3101', 'رأس المال', 'equity', 'credit', false, false, true),
                $this->node('3102', 'جاري الشريك', 'equity', 'credit', false, false, true),
                $this->node('3103', 'الأرباح المحتجزة', 'equity', 'credit', false, true, true),
                $this->node('3104', 'نتيجة السنة الحالية', 'equity', 'credit', false, true, true),
                $this->node('3105', 'مقابل الأرصدة الافتتاحية', 'equity', 'credit', false, true, true),
            ]),
            $this->node('4', 'الإيرادات', 'revenue', 'credit', true, true, true, [
                $this->node('4101', 'مبيعات الذهب والمجوهرات', 'revenue', 'credit', false, true, true),
                $this->node('4102', 'مبيعات الألماس', 'revenue', 'credit', false, false, true),
                $this->node('4103', 'مبيعات الأحجار الكريمة', 'revenue', 'credit', false, false, true),
                $this->node('4104', 'إيرادات المصنعية', 'revenue', 'credit', false, false, true),
                $this->node('4105', 'مبيعات العرض', 'revenue', 'credit', false, false, true),
                $this->node('4106', 'مبيعات الأمانات', 'revenue', 'credit', false, false, true),
                $this->node('4107', 'مبيعات المستعمل', 'revenue', 'credit', false, false, true),
                $this->node('4108', 'مبيعات الجديد', 'revenue', 'credit', false, false, true),
                $this->node('4109', 'ايرادات الصيانة والاصلاح', 'revenue', 'credit', false, false, true),
                $this->node('4110', 'مبيعات الساعات', 'revenue', 'credit', false, false, true),
                $this->node('4191', 'مردودات ومسموحات المبيعات', 'revenue', 'debit', false, true, true),
                $this->node('4192', 'خصومات المبيعات', 'revenue', 'debit', false, false, true),
            ]),
            $this->node('5', 'تكلفة المبيعات', 'cost_of_sales', 'debit', true, true, true, [
                $this->node('5101', 'تكلفة الذهب والمجوهرات المباعة', 'cost_of_sales', 'debit', false, true, true),
                $this->node('5102', 'تكلفة الألماس المباع', 'cost_of_sales', 'debit', false, false, true),
                $this->node('5103', 'تكلفة الأحجار المباعة', 'cost_of_sales', 'debit', false, false, true),
                $this->node('5104', 'تكلفة المصنعية المباشرة', 'cost_of_sales', 'debit', false, false, true),
                $this->node('5105', 'تكلفة مبيعات الامانات', 'cost_of_sales', 'debit', false, false, true),
                $this->node('5106', 'تكلفة مبيعات المستعمل', 'cost_of_sales', 'debit', false, false, true),
                $this->node('5107', 'تكلفة مبيعات الجديد', 'cost_of_sales', 'debit', false, false, true),
                $this->node('5108', 'اصول مدينة اخرى', 'asset', 'debit', false, false, true),
                $this->node('5109', 'تكلفة مبيعات الساعات', 'cost_of_sales', 'debit', false, false, true),
                $this->node('5191', 'فروقات ونقص المخزون', 'cost_of_sales', 'debit', false, true, true),
            ]),
            $this->node('6', 'المصروفات التشغيلية', 'expense', 'debit', true, true, true, [
                $this->node('61', 'مصروفات متنوعة', 'expense', 'debit', true, false, true),
                $this->node('6101', 'الرواتب والأجور', 'expense', 'debit', false, true, true),
                $this->node('61011', '---', 'expense', 'debit', false, false, false),
                $this->node('61012', '.', 'asset', 'debit', false, false, false, [
                    $this->node('6102', 'سفريات داخلية وخارجية', 'expense', 'debit', false, false, true),
                    $this->node('6103', 'مصاريف عمومية متنوعة', 'expense', 'debit', false, false, true),
                    $this->node('6104', 'مصاريف الصيانة والاصلاح', 'expense', 'debit', false, false, true),
                ]),
                $this->node('6105', 'التسويق والإعلانات', 'expense', 'debit', false, false, false),
                $this->node('6106', 'رسوم بوابات الدفع والبنوك', 'expense', 'debit', false, true, true),
                $this->node('6107', 'مصاريف المعارض', 'expense', 'debit', false, true, true),
                $this->node('6108', 'النقل والشحن', 'expense', 'debit', false, false, false),
                $this->node('6109', 'الصيانة', 'expense', 'debit', false, false, false, [
                    $this->node('6110', 'التأمين', 'expense', 'debit', false, false, true),
                ]),
                $this->node('6111', 'الإهلاك', 'expense', 'debit', false, false, false),
                $this->node('6112', 'غرامات ومخالفات', 'expense', 'debit', false, false, false, [
                    $this->node('6113', 'ادوات كتابية ومكتبية', 'expense', 'debit', false, false, true),
                ]),
                $this->node('6114', 'ضيافة وننظافة', 'expense', 'debit', false, false, false),
                $this->node('6115', 'مواد تعببئة وتغليف', 'expense', 'debit', false, false, false, [
                    $this->node('6116', 'مواد تعبئة وتغليف', 'expense', 'debit', false, false, true),
                    $this->node('6117', 'اكراميات', 'expense', 'debit', false, false, true),
                    $this->node('6118', 'مصروفات سنوات سابقة', 'expense', 'debit', false, false, true),
                    $this->node('6119', 'مخصص الاميرة سلوى', 'expense', 'debit', false, false, true),
                    $this->node('6120', 'غرامات ومخالفات', 'expense', 'debit', false, false, true),
                ]),
                $this->node('6199', 'مصروفات متنوعة', 'expense', 'debit', false, false, false),
                $this->node('62', 'الرواتب والاجور', 'expense', 'debit', true, false, true, [
                    $this->node('6201', 'الراتب الاساسى', 'expense', 'debit', false, false, true),
                    $this->node('6202', 'بدل سكن', 'expense', 'debit', false, false, true),
                    $this->node('6203', 'بدل انتقال', 'expense', 'debit', false, false, true),
                    $this->node('6204', 'بدل اضافى', 'expense', 'debit', false, false, true),
                    $this->node('6205', 'بدل وجبة', 'expense', 'debit', false, false, true),
                    $this->node('6206', 'مكافاة', 'expense', 'debit', false, false, true),
                    $this->node('6207', 'بدل اجازة', 'expense', 'debit', false, false, true),
                    $this->node('6208', 'بدل اجازة', 'asset', 'debit', false, false, false),
                    $this->node('6209', 'تزاكر السفر', 'expense', 'debit', false, false, true),
                    $this->node('6210', 'تامين طبى', 'expense', 'debit', false, false, true),
                    $this->node('6211', 'اشتراك تامينات اجتماعية', 'expense', 'debit', false, false, true),
                    $this->node('6212', 'بدل الهاتف', 'expense', 'debit', false, false, true),
                    $this->node('6213', 'مكافاءة ترك الخدمة', 'expense', 'debit', false, false, true),
                    $this->node('6214', 'حوافز مبيعات المجوهرات', 'expense', 'debit', false, false, true),
                    $this->node('6215', 'حوافز مبيعات الساعات', 'expense', 'debit', false, false, true),
                ]),
                $this->node('63', 'الخدمات العامة', 'expense', 'debit', true, false, true, [
                    $this->node('6301', 'مصروف المياه', 'expense', 'debit', false, false, true),
                    $this->node('6302', 'مصروف الكهرباء', 'expense', 'debit', false, false, true),
                    $this->node('6303', 'مصروفات الهاتف والانترنيت', 'expense', 'debit', false, false, true),
                ]),
                $this->node('64', 'اخرى', 'expense', 'debit', false, false, false),
                $this->node('65', 'صيانة المجوهرات والمراكز', 'expense', 'debit', true, false, true, [
                    $this->node('6501', 'صيانة المجوهرات', 'expense', 'debit', false, false, true),
                    $this->node('6502', 'صيانة الساعات', 'expense', 'debit', false, false, true),
                    $this->node('6503', 'صيانة ديكورات واجهزة المكتب', 'expense', 'debit', false, false, true),
                    $this->node('6504', 'مركز صيانة المجوهرات', 'expense', 'debit', false, false, true),
                    $this->node('6505', 'مركز صيانة الساعات', 'expense', 'debit', false, false, true),
                ]),
                $this->node('66', 'النشر والدعاية', 'expense', 'debit', true, false, true, [
                    $this->node('6601', 'مصروفات نشر', 'expense', 'debit', false, false, true),
                    $this->node('6602', 'دعاية واعلان', 'expense', 'debit', false, false, true),
                    $this->node('6603', 'هدايا وعينات', 'expense', 'debit', false, false, true),
                ]),
                $this->node('67', '.', 'asset', 'debit', false, false, false),
                $this->node('68', 'مصاريف انتقال وبريد', 'expense', 'debit', true, false, true, [
                    $this->node('6801', 'نقل وانتقالات عامة', 'expense', 'debit', false, false, true),
                    $this->node('6802', 'ليموزين', 'expense', 'debit', false, false, true),
                    $this->node('6803', 'بريد وبرق', 'expense', 'debit', false, false, true),
                ]),
                $this->node('69', 'تكاليف الخدمات والاستشارات', 'expense', 'debit', true, false, true, [
                    $this->node('6901', 'تخليص جمركى', 'expense', 'debit', false, false, true),
                    $this->node('6902', 'تدقيق حسابات', 'expense', 'debit', false, false, true),
                    $this->node('6903', 'مصروفات سعى للغير', 'expense', 'debit', false, false, true),
                    $this->node('6904', 'تعقيب', 'expense', 'debit', false, false, true),
                    $this->node('6905', 'تصديقات الغرفة التجارية', 'expense', 'debit', false, false, true),
                    $this->node('6906', 'اتعاب المحاماه', 'expense', 'debit', false, false, true),
                ]),
                // مُضاف: مو موجود بشجرة المصدر أصلاً (Jewellery System تدير مصاريف المعارض
                // بجدول ربط مختلف ما عند هذا التطبيق) — 13 حساب فئة مصاريف المعارض بنفس
                // الأكواد اللي يتوقعها ExhibitionExpense::CATEGORY_ACCOUNT_CODES بالكود حرفيًا،
                // وإلا أي إنشاء مصروف معرض يفشل فورًا (ModelNotFoundException).
                $this->node('6121', 'مصاريف المعارض', 'expense', 'debit', true, true, true, [
                    $this->node('612001', 'فندق وإقامة', 'expense', 'debit', false, true, true),
                    $this->node('612002', 'تذاكر طيران', 'expense', 'debit', false, true, true),
                    $this->node('612003', 'مخلص جمركي', 'expense', 'debit', false, true, true),
                    $this->node('612004', 'رسوم جناح', 'expense', 'debit', false, true, true),
                    $this->node('612005', 'رسوم مشاركة', 'expense', 'debit', false, true, true),
                    $this->node('612006', 'نقل وشحن', 'expense', 'debit', false, true, true),
                    $this->node('612007', 'ديكور وتجهيزات', 'expense', 'debit', false, true, true),
                    $this->node('612008', 'عمالة مؤقتة', 'expense', 'debit', false, true, true),
                    $this->node('612009', 'تسويق وإعلانات', 'expense', 'debit', false, true, true),
                    $this->node('612010', 'ضيافة', 'expense', 'debit', false, true, true),
                    $this->node('612011', 'تغليف', 'expense', 'debit', false, true, true),
                    $this->node('612012', 'رسوم حكومية', 'expense', 'debit', false, true, true),
                    $this->node('612013', 'أخرى', 'expense', 'debit', false, true, true),
                ]),
            ]),
            $this->node('7', 'الإيرادات الأخرى', 'other_income', 'credit', true, true, true, [
                $this->node('70', 'رسوم ورخص الاشتراكات', 'expense', 'debit', true, false, true, [
                    $this->node('7001', 'رسوم تجديد الاقامة', 'expense', 'debit', false, false, true),
                    $this->node('7002', 'رسوم مكتب العمل', 'expense', 'debit', false, false, true),
                    $this->node('7003', 'رسوم تراخيص النشاط', 'expense', 'debit', false, false, true),
                    $this->node('7004', 'رسوم نقل كفالة', 'expense', 'debit', false, false, true),
                    $this->node('7005', 'رسوم الخدمة البنكية', 'expense', 'debit', false, false, true),
                    $this->node('7006', 'رسوم استراك البرامج الحكومية', 'expense', 'debit', false, false, true),
                    $this->node('7007', 'رسوم اشتراك ادارة السوق', 'expense', 'debit', false, false, true),
                    $this->node('7008', 'رسوم تغيير المهنة', 'expense', 'debit', false, false, true),
                    $this->node('7009', 'رسوم اشتراك الغرفة التجارية', 'expense', 'debit', false, false, true),
                    $this->node('7010', 'رسوم تاشيرة خروج وعودة', 'expense', 'debit', false, false, true),
                    $this->node('7011', 'المقابل المالى للمرافقين', 'expense', 'debit', false, false, true),
                ]),
                $this->node('71', 'مصاريف الادارة العامة', 'expense', 'debit', true, false, true, [
                    $this->node('71001', 'مصاريف الادارة الخارجية', 'expense', 'debit', false, false, true),
                    $this->node('71002', '.', 'expense', 'debit', false, false, true),
                    $this->node('71003', 'مصاريف الادارة الرياض', 'expense', 'debit', false, false, true),
                ]),
                $this->node('7101', 'أرباح فروق العملة', 'other_income', 'credit', false, false, true),
                $this->node('7102', 'أرباح بيع أصل', 'other_income', 'credit', false, false, true),
                $this->node('72', 'المفقودات', 'expense', 'debit', true, false, true, [
                    $this->node('7201', 'مفقودات بضاعة العملاء', 'expense', 'debit', false, false, true),
                    $this->node('7202', 'مفقودات بضاعة '.config('app.short_name'), 'expense', 'debit', false, false, true),
                ]),
                $this->node('73', '0', 'expense', 'debit', false, false, false, [
                    $this->node('7304', 'اهلاك الاجهزة الكهربائية والالكترونية والحاسبات', 'expense', 'debit', false, false, true),
                ]),
                $this->node('74', 'الاهلاكات', 'expense', 'debit', true, false, true, [
                    $this->node('7401', 'اهلاك السيارات', 'expense', 'debit', false, false, true),
                    $this->node('7402', 'اهلاك المبانى', 'expense', 'debit', false, false, true),
                    $this->node('7403', 'اهلاك الاثاث', 'expense', 'debit', false, false, true),
                    $this->node('7406', 'اهلاك الالات والمعدات', 'expense', 'debit', false, false, true),
                ]),
                $this->node('75', 'الايجارات', 'expense', 'debit', true, false, true, [
                    $this->node('7501', 'ايجار المعرض', 'expense', 'debit', false, false, true),
                    $this->node('7502', 'ايجار المصنع', 'expense', 'debit', false, false, true),
                    $this->node('7503', 'ايجار المعرض خاص 2020', 'expense', 'debit', false, false, true),
                ]),
                $this->node('76', 'الزكاة', 'expense', 'debit', true, false, true, [
                    $this->node('7601', 'زكاة الفروع', 'expense', 'debit', false, false, true),
                    $this->node('7602', 'الهيئة العامة للضريبة والزكاة', 'expense', 'debit', false, false, true),
                ]),
                $this->node('77', 'ضيافة ونظافة', 'expense', 'debit', true, false, true, [
                    $this->node('7701', 'ضيافة', 'expense', 'debit', false, false, true),
                    $this->node('7702', 'نظافة', 'expense', 'debit', false, false, true),
                ]),
            ]),
            $this->node('8', 'المصروفات الأخرى', 'other_expense', 'debit', true, true, true, [
                $this->node('8101', 'خسائر فروق العملة', 'other_expense', 'debit', false, false, true),
                $this->node('8102', 'خسائر بيع أصل', 'other_expense', 'debit', false, false, true),
                $this->node('8103', 'فائدة قرض الاهلى', 'other_expense', 'debit', false, false, true, [
                    $this->node('9', '0', 'asset', 'debit', true, false, false),
                ]),
            ]),
        ];
    }

    private function node(string $code, string $nameAr, string $type, string $normalBalance, bool $isGroup, bool $isSystem, bool $isActive, array $children = []): array
    {
        return [
            'code' => $code,
            'name_ar' => $nameAr,
            'account_type' => $type,
            'normal_balance' => $normalBalance,
            'is_group' => $isGroup,
            'is_system' => $isSystem,
            'is_active' => $isActive,
            'children' => $children,
        ];
    }
}
