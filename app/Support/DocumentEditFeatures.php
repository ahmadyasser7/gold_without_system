<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * سياسة «مميزات» مستندات الشراء والعرض لمساحة العمل — المصدر الوحيد لكل حارس تعديل ولكل مفتاح إظهار/إخفاء.
 *
 * العائلات: purchase = فاتورة شراء + مرتجعها، offer = سند عرض + مرتجعه. الحالات: draft / posted. الملغى لا يُعدَّل أبدًا.
 * المفتاح = «السماح بالتعديل في هذه الحالة». الافتراضي يحفظ السلوك القائم قبل الميزة: كل شيء مفتوح كما كان، وما كان
 * مخفيًا يبقى مخفيًا (اسم القطعة = رقمها، إخفاء القطع السابقة).
 *
 * تعديل تكلفة القطعة والتكلفة الإضافية والمتغيرات المثبّتة بلا أي قيد محاسبي (قرار المستخدم 2026-10-31): المفتاح يتحكم
 * بالسماح فقط ولا يُنشئ قيود تسوية.
 */
class DocumentEditFeatures
{
    public const FAMILY_PURCHASE = 'purchase';
    public const FAMILY_OFFER = 'offer';
    /** مفاتيح عرض (إظهار/إخفاء حقول أو سماح بتعديل حقل) وليست صلاحيات تعديل مستند. */
    public const FAMILY_DISPLAY = 'display';
    /** مفاتيح سلوك الصناديق (مثل السماح بالرصيد السالب). */
    public const FAMILY_CASH = 'cash';
    /** «تخطي المسودة»: الحفظ يرحّل المستند مباشرة (لكل نوع مفتاحه؛ كلها معطّلة افتراضيًا = السلوك القائم). الحالة = نوع المستند. */
    public const FAMILY_POSTING = 'posting';

    /** نوع المستند => راوت ترحيله (صلاحية الموظف عليه مطلوبة، وإلا يبقى الحفظ مسودة كالمعتاد). */
    public const SKIP_DRAFT_POST_ROUTES = [
        'sales_invoice' => 'sales-invoices.post', 'sales_return' => 'sales-returns.post',
        'price_quote' => 'price-quotes.post', 'quotation_return' => 'quotation-returns.post',
        'purchase_invoice' => 'purchase-invoices.post', 'purchase_return' => 'purchase-returns.post',
        'offer_voucher' => 'offer-vouchers.post', 'offer_return' => 'offer-returns.post',
    ];

    /** المفتاح => [عائلة، حالة، الافتراضي، العنوان]. */
    public const FEATURES = [
        'purchase_posted_edit' => [self::FAMILY_PURCHASE, 'posted', true, 'تعديل فواتير الشراء ومرتجعاتها المُرحَّلة'],
        'purchase_draft_edit' => [self::FAMILY_PURCHASE, 'draft', true, 'تعديل فواتير الشراء ومرتجعاتها إذا كانت مسودة'],
        'offer_posted_edit' => [self::FAMILY_OFFER, 'posted', true, 'تعديل سندات العرض ومرتجعاتها المُرحَّلة'],
        'offer_draft_edit' => [self::FAMILY_OFFER, 'draft', true, 'تعديل سندات العرض ومرتجعاتها إذا كانت مسودة'],
        'show_additional_cost' => [self::FAMILY_DISPLAY, 'additional_cost', true, 'إظهار حقل «تكلفة إضافية» في فاتورة الشراء وسند العرض وشاشتي تعديل القطعة وتفاصيلها'],
        'item_cost_editable' => [self::FAMILY_DISPLAY, 'item_cost_editable', true, 'السماح بتعديل «التكلفة» من شاشة تعديل القطعة (بدون قيد محاسبي)'],
        'name_equals_code' => [self::FAMILY_DISPLAY, 'name_equals_code', false, 'اسم القطعة = رقمها: إخفاء حقل «اسم القطعة» واعتماد رقم القطعة اسمًا لها'],
        'hide_existing_lines_on_edit' => [self::FAMILY_DISPLAY, 'hide_existing_lines', false, 'تعديل سند العرض/فاتورة الشراء: إخفاء القطع المسجّلة سابقًا وإظهار مربع قطعة جديدة فقط (القطع السابقة تبقى محفوظة في السند)'],
        'allow_negative_cash' => [self::FAMILY_CASH, 'allow_negative_cash', false, 'السماح بأن يصير رصيد الصندوق سالبًا: ترحيل سندات الصرف والمرتجعات والتحويلات بدون التحقق من كفاية رصيد الصندوق'],
        'skip_draft_sales_invoice' => [self::FAMILY_POSTING, 'sales_invoice', false, 'فواتير البيع: تخطي المسودة — «حفظ» يرحّل الفاتورة مباشرة'],
        'skip_draft_sales_return' => [self::FAMILY_POSTING, 'sales_return', false, 'مرتجعات البيع: تخطي المسودة — «حفظ» يرحّل المرتجع مباشرة'],
        'skip_draft_price_quote' => [self::FAMILY_POSTING, 'price_quote', false, 'عروض الأسعار: تخطي المسودة — «حفظ» يرحّل العرض مباشرة'],
        'skip_draft_quotation_return' => [self::FAMILY_POSTING, 'quotation_return', false, 'مرتجعات سندات الأمانة: تخطي المسودة — «حفظ» يرحّل المرتجع مباشرة'],
        'skip_draft_purchase_invoice' => [self::FAMILY_POSTING, 'purchase_invoice', false, 'فواتير الشراء: تخطي المسودة — «حفظ» يرحّل الفاتورة مباشرة'],
        'skip_draft_purchase_return' => [self::FAMILY_POSTING, 'purchase_return', false, 'مرتجعات الشراء: تخطي المسودة — «حفظ» يرحّل المرتجع مباشرة'],
        'skip_draft_offer_voucher' => [self::FAMILY_POSTING, 'offer_voucher', false, 'سندات العرض: تخطي المسودة — «حفظ» يرحّل السند مباشرة'],
        'skip_draft_offer_return' => [self::FAMILY_POSTING, 'offer_return', false, 'مرتجعات سندات العرض: تخطي المسودة — «حفظ» يرحّل المرتجع مباشرة'],
        'hide_manufacturing_fee' => [self::FAMILY_DISPLAY, 'hide_manufacturing_fee', false, 'إخفاء حقل «المصنعية» في فاتورة البيع بالتصميم الجديد (يُخفى افتراضيًا في مساحة «وزن بدون مخزون»)'],
    ];

    /**
     * مفاتيح لا علاقة لها بمساحة «وزن بدون مخزون» (فواتير الشراء وسندات العرض والقطع المفردة غير موجودة فيها) فتُخفى من صفحة المميزات هناك.
     * «تكلفة إضافية» مخفية أصلًا في سند الشراء V2 بهذه المساحة (لا يقرأ المفتاح)؛ ويبقى hide_manufacturing_fee الخاص بفاتورة البيع.
     */
    public const NO_STOCK_IRRELEVANT = [
        'purchase_posted_edit', 'purchase_draft_edit', 'offer_posted_edit', 'offer_draft_edit',
        'show_additional_cost', 'item_cost_editable', 'name_equals_code', 'hide_existing_lines_on_edit',
    ];

    /**
     * المستودع الافتراضي لأسطر «الذهب بالوزن» في فاتورة البيع وسند العرض وفاتورة الشراء (يُختار مسبقًا ويمكن تغييره).
     * يعيد null إن لم يُحدَّد أو لم يعد المستودع موجودًا/مخزنيًا في مساحة العمل الحالية.
     */
    public static function defaultWeightWarehouseId(): ?int
    {
        $id = (int) (self::stored()['default_weight_warehouse_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }

        try {
            return \App\Models\Warehouse::where('type', 'inventory')->whereKey($id)->exists() ? $id : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function key(string $family, string $status): ?string
    {
        foreach (self::FEATURES as $key => [$f, $s]) {
            if ($f === $family && $s === $status) {
                return $key;
            }
        }

        return null;
    }

    /** هل يظهر حقل «تكلفة إضافية» (وإجماليها بالملخص)؟ */
    public static function showAdditionalCost(): bool
    {
        return (bool) (self::all()['show_additional_cost'] ?? true);
    }

    /** هل تُعدَّل «التكلفة» من شاشة تعديل القطعة؟ */
    public static function itemCostEditable(): bool
    {
        return (bool) (self::all()['item_cost_editable'] ?? true);
    }

    /** هل اسم القطعة هو رقمها (يُخفى حقل الاسم ويُعتمد الرقم)؟ */
    public static function nameIsItemCode(): bool
    {
        return (bool) (self::all()['name_equals_code'] ?? false);
    }

    /** هل تُخفى القطع المسجّلة سابقًا في شاشة تعديل السند ويظهر مربع قطعة جديدة فقط؟ */
    /** يُسمح للصندوق بالنزول تحت الصفر؟ (افتراضيًا لا: يُرفض الصرف إن لم يكفِ الرصيد) */
    public static function allowNegativeCash(): bool
    {
        return (bool) (self::all()['allow_negative_cash'] ?? false);
    }

    /**
     * «تخطي المسودة» لهذا النوع: المفتاح مفعّل والموظف يملك صلاحية الترحيل. بدون الصلاحية يبقى الحفظ مسودة كالمعتاد.
     * إن تعذّر الترحيل (رصيد صندوق، حساب ناقص...) يبقى المستند مسودة ويظهر السبب — لا تضيع البيانات.
     */
    /**
     * «تخطي المسودة» بعد حفظ مستند: إن كانت مفعّلة للنوع (ومع صلاحية الترحيل) يُشغَّل الترحيل.
     * يرجع null إن لم تُفعَّل؛ وإلا ['posted' => bool, 'error' => ?string]. فشل الترحيل يُبقي المستند مسودة.
     */
    public static function postIfSkipping(string $type, callable $post, ?callable $explainMissing = null): ?array
    {
        if (! self::skipDraft($type)) {
            return null;
        }
        try {
            $post();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ['posted' => false, 'error' => (string) collect($e->errors())->flatten()->first()];
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ['posted' => false, 'error' => $explainMissing ? $explainMissing($e) : 'تعذّر الترحيل: سجل مطلوب غير موجود.'];
        }

        return ['posted' => true, 'error' => null];
    }

    public static function skipDraft(string $type): bool
    {
        $route = self::SKIP_DRAFT_POST_ROUTES[$type] ?? null;
        if ($route === null || ! (self::all()['skip_draft_'.$type] ?? false)) {
            return false;
        }

        return (bool) current_employee()?->is_admin
            || app(\App\Services\PagePermissionService::class)->canAccessRoute(current_employee(), $route);
    }

    public static function hideExistingLinesOnEdit(): bool
    {
        return (bool) (self::all()['hide_existing_lines_on_edit'] ?? false);
    }

    /**
     * معرّفات المتغيرات الديناميكية «المثبّتة»: تظهر صفوفها تلقائيًا في كل بند جديد من فاتورة الشراء وسند العرض.
     * تُخزَّن في نفس JSON تحت المفتاح pinned_variant_ids.
     *
     * @return array<int, int>
     */
    public static function pinnedVariantIds(): array
    {
        $ids = self::stored()['pinned_variant_ids'] ?? [];

        return is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : [];
    }

    /** القيم الفعلية (المخزَّن فوق الافتراضي). تتحمل غياب العمود أو الصف أو JSON تالف. */
    public static function all(): array
    {
        $result = array_map(fn (array $def) => $def[2], self::FEATURES);
        // الافتراضي حسب نوع المساحة: «وزن بدون مخزون» تُخفي المصنعية افتراضيًا.
        $result['hide_manufacturing_fee'] = function_exists('current_workspace_is_no_stock') && current_workspace_is_no_stock();

        foreach (self::stored() as $key => $value) {
            if (array_key_exists($key, $result)) {
                $result[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $result;
    }

    public static function allowed(string $family, string $status): bool
    {
        $key = self::key($family, $status);

        // الملغى (أو أي حالة غير معروفة) لا يُعدَّل أبدًا.
        return $key !== null && (self::all()[$key] ?? false);
    }

    /** رسالة الرفض الموحدة (عربية، بلا تفاصيل داخلية). */
    public static function denyMessage(string $family, string $status): string
    {
        $label = $family === self::FAMILY_OFFER ? 'سندات العرض ومرتجعاتها' : 'فواتير الشراء ومرتجعاتها';

        return match ($status) {
            'draft' => "تعديل {$label} وهي مسودة غير مفعّل لمساحة العمل هذه. فعّله من الإعدادات ← مميزات.",
            'posted' => "تعديل {$label} المُرحَّلة غير مفعّل لمساحة العمل هذه. فعّله من الإعدادات ← مميزات.",
            default => 'المستند الملغى لا يمكن تعديله.',
        };
    }

    /** رسالة الرفض إن كان التعديل غير مسموح لهذه العائلة والحالة، وإلا null. */
    public static function editDenial(string $family, string $status): ?string
    {
        return self::allowed($family, $status) ? null : self::denyMessage($family, $status);
    }

    /** للـupdate: يوقف الطلب 422 برسالة عربية واضحة. */
    public static function abortUnlessEditable(string $family, string $status): void
    {
        $denial = self::editDenial($family, $status);
        abort_if($denial !== null, 422, (string) $denial);
    }

    /** يحفظ مفاتيح مساحة العمل؛ الغائب منها يحتفظ بقيمته الحالية (أو الافتراضية). يعيد false إن لم يوجد العمود بعد. */
    public static function save(array $values): bool
    {
        if (! self::columnExists()) {
            return false;
        }

        $current = self::all();
        $payload = [];
        foreach (self::FEATURES as $key => $def) {
            $payload[$key] = array_key_exists($key, $values) ? (bool) $values[$key] : $current[$key];
        }
        $pinned = array_key_exists('pinned_variant_ids', $values)
            ? array_values(array_unique(array_filter(array_map('intval', (array) $values['pinned_variant_ids']))))
            : self::pinnedVariantIds();

        // المستودع الافتراضي: المفتاح الحاضر بقيمة فارغة يمسحه، والغائب يُبقيه.
        $defaultWarehouse = array_key_exists('default_weight_warehouse_id', $values)
            ? ((int) $values['default_weight_warehouse_id'] ?: null)
            : (self::stored()['default_weight_warehouse_id'] ?? null);

        Setting::current()->update(['document_edit_features' => $payload + [
            'pinned_variant_ids' => $pinned,
            'default_weight_warehouse_id' => $defaultWarehouse,
        ]]);
        self::forget();

        return true;
    }

    /** يمسح نسخة القراءة المخزَّنة داخل الطلب الحالي (بعد الحفظ أو في الاختبارات). */
    public static function forget(): void
    {
        if (app()->bound('request')) {
            request()->attributes->remove(self::cacheKey());
        }
    }

    private static function cacheKey(): string
    {
        return 'document_edit_features:'.(current_workspace()?->id ?? 0);
    }

    private static function columnExists(): bool
    {
        static $exists = null;
        if ($exists === null) {
            try {
                $exists = Schema::hasTable('settings') && Schema::hasColumn('settings', 'document_edit_features');
            } catch (\Throwable) {
                $exists = false;
            }
        }

        return $exists;
    }

    /** المخزَّن للمساحة الحالية، مع نسخة داخل الطلب كي لا يتكرر الاستعلام لكل سطر بطاقة. */
    private static function stored(): array
    {
        if (! self::columnExists()) {
            return [];
        }

        $request = app()->bound('request') ? request() : null;
        $key = self::cacheKey();
        if ($request && $request->attributes->has($key)) {
            return $request->attributes->get($key);
        }

        $raw = Setting::current()->document_edit_features;
        $stored = is_array($raw) ? $raw : [];
        $request?->attributes->set($key, $stored);

        return $stored;
    }
}
