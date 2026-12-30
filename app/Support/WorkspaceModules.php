<?php

namespace App\Support;

use App\Models\AccountingAccount;
use App\Models\Workspace;

/**
 * وحدات مساحة العمل. كل وحدة = مجموعة صفحات/مستندات/تقارير تُفعَّل أو تُخفى معًا.
 *
 * - «أصلية» (native) للنوع: متاحة دائمًا ولا تُطفأ (مثل المشتريات في مساحة قطع/وزن، وعروض الأسعار في «وزن بدون مخزون»).
 * - غير الأصلية: مخفية افتراضيًا، ويفعّلها مدير المساحة من الإعدادات › الوحدات. التفعيل يخزَّن في
 *   workspaces.enabled_modules كتجاوزات {وحدة: true|false}؛ إطفاؤها لاحقًا يخفي الصفحات فقط ولا يحذف أي بيانات.
 *
 * هذا الصنف هو المصدر الوحيد لقرار الحجب: NoStockWorkspace::blocks() وقوائم الترقيم والطباعة والمميزات تقرأ منه.
 */
final class WorkspaceModules
{
    /**
     * native: 'stock' = أصلية لمساحات القطع/الوزن/الرئيسية، 'no_stock' = أصلية لـ«وزن بدون مخزون»،
     *         'none' = إضافة اختيارية: مطفأة افتراضيًا في كل الأنواع ولا تظهر إلا إذا فعّلها مدير المساحة.
     * kinds (اختياري): أنواع المساحات التي تُعرض فيها الوحدة أصلًا: 'pieces' | 'weight' | 'weight_no_stock' | 'main'.
     *        غيابه = كل الأنواع. لإتاحة وحدة لنوع آخر لاحقًا يكفي إضافة اسم النوع هنا (لا شيء آخر يتغير).
     *        نوع غير مذكور: الوحدة لا تظهر في «الوحدات» ولا تُفعَّل، وصفحاتها وقوائمها وطباعتها مخفية تمامًا.
     * routes: بادئات أسماء الراوتات. numbering/print/features: مفاتيح ترقيم المستندات وبادئات أنواع الطباعة ومفاتيح المميزات المرتبطة.
     * requires: وحدات لازمة (تُفعَّل معها). accounts: أكواد حسابات لازمة في شجرة المساحة قبل التفعيل.
     */
    public const MODULES = [
        'inventory' => [
            'label' => 'المخزون والقطع', 'icon' => 'boxes', 'native' => 'stock', 'requires' => [],
            'desc' => 'كتالوج القطع وبطاقاتها، الجرد، أرصدة المخزون وحركة القطع، وتقارير المخزون والأرباح بالتكلفة.',
            'note' => 'فواتير البيع في «وزن بدون مخزون» لا تخصم من المخزون؛ الأرصدة هنا تعكس ما تُدخله المشتريات وسندات العرض فقط.',
            'accounts' => ['1201'],
            'routes' => [
                'items.', 'stocktakes.', 'weight-stocktakes.', 'gold-balances.', 'gold-scraps.', 'print-cards.',
                'variant-definitions.', 'variant-prices.', 'ai-images.', 'settings.card-designs', 'settings.ai-image-generation',
                'reports.inventory', 'reports.stock-balances', 'reports.item-movements', 'reports.stock-turnover',
                'reports.sales-profit', 'reports.gold-weight', 'reports.weight-balances',
            ],
            'numbering' => ['stocktake'],
            'print' => ['inventory_report', 'sales_profit_report', 'gold_weight_report', 'weight_balances_report', 'stocktake'],
            'features' => ['show_additional_cost', 'item_cost_editable', 'name_equals_code', 'hide_existing_lines_on_edit'],
        ],
        'purchases' => [
            'label' => 'المشتريات', 'icon' => 'shopping-cart', 'native' => 'stock', 'requires' => ['inventory'],
            'desc' => 'فواتير الشراء ومرتجعاتها، وتقرير المشتريات والمشتريات بالوزن وكشف ضريبة المشتريات التفصيلي.',
            'note' => 'فاتورة الشراء تُدخل القطع للمخزون وتحتاج مستودعًا.',
            'accounts' => ['2201', '12110001'],
            'routes' => ['purchase-invoices.', 'purchase-returns.', 'reports.purchases', 'reports.weight-purchases', 'reports.vat-purchases-detail'],
            'numbering' => ['purchase_invoice', 'purchase_return'],
            'print' => ['purchase_invoice', 'purchase_return', 'purchases_report', 'vat_purchases_detail_report', 'weight_purchases_report'],
            'features' => ['purchase_posted_edit', 'purchase_draft_edit', 'skip_draft_purchase_invoice', 'skip_draft_purchase_return'],
        ],
        'offers' => [
            'label' => 'سندات العرض والأمانة', 'icon' => 'gift', 'native' => 'stock', 'requires' => ['inventory'],
            'desc' => 'سندات العرض ومرتجعاتها، سندات الأمانة، القطع مستحقة الدفع، وسندات صرف العملاء، مع تقاريرها.',
            'note' => 'تُدخل القطع المعروضة والأمانة للمخزون، ولها دفعات مؤجلة على أصحابها.',
            'accounts' => ['2203'],
            'routes' => [
                'offer-vouchers.', 'offer-returns.', 'unpaid-items.', 'customer-payouts.', 'quotations.', 'quotation-returns.',
                'reports.consignment', 'reports.offer-vouchers', 'reports.weight-offers',
            ],
            'numbering' => ['offer_voucher', 'offer_return', 'customer_payout', 'quotation', 'quotation_return'],
            'print' => ['offer_voucher', 'offer_return', 'customer_payout', 'quotation', 'consignment_report', 'offer_vouchers_report', 'weight_offers_report'],
            'features' => ['offer_posted_edit', 'offer_draft_edit', 'skip_draft_offer_voucher', 'skip_draft_offer_return', 'skip_draft_quotation_return'],
        ],
        'reservations' => [
            'label' => 'حجوزات العربون', 'icon' => 'calendar-days', 'native' => 'stock', 'requires' => ['inventory'],
            'desc' => 'حجز القطع للعملاء بعربون، واستلام الباقي أو إرجاع العربون.',
            'note' => '',
            'accounts' => [],
            'routes' => ['customer-reservations.'],
            'numbering' => ['store_reservation', 'store_reservation_return'],
            'print' => ['customer_reservation'],
            'features' => [],
        ],
        'exhibitions' => [
            'label' => 'المعارض', 'icon' => 'building-2', 'native' => 'stock', 'requires' => ['inventory'],
            'desc' => 'تجهيز المعارض وتحويل القطع إليها، مبيعات ومرتجعات المعرض، وتقاريرها.',
            'note' => 'للمعارض صناديق ومستودعات خاصة بها.',
            'accounts' => ['22050016'],
            'routes' => ['exhibitions.', 'exhibition-', 'reports.exhibitions'],
            'numbering' => ['exhibition', 'exhibition_sale', 'exhibition_return', 'exhibition_bulk_return', 'exhibition_external_product', 'exhibition_transfer_voucher', 'exhibition_return_voucher', 'exhibition_stocktake_voucher'],
            'print' => ['exhibition_', 'exhibitions_report'],
            'features' => [],
        ],
        'ecommerce' => [
            'label' => 'المتجر الإلكتروني', 'icon' => 'store', 'native' => 'stock', 'requires' => ['inventory'],
            'desc' => 'ربط القطع بمتجر إلكتروني وإدارة طلباته.',
            'note' => '',
            'accounts' => [],
            'routes' => ['ecommerce.'],
            'numbering' => [],
            'print' => [],
            'features' => [],
        ],
        'sales_reports' => [
            'label' => 'تقارير المبيعات', 'icon' => 'bar-chart-3', 'native' => 'none', 'kinds' => ['weight_no_stock'], 'requires' => [],
            'desc' => 'مبيعات الصفرية (عيار 24 بلا ضريبة) ومبيعات المشغول (الخاضعة للضريبة) والمبيعات حسب طريقة الدفع: نقدًا وشبكة وتحويل وآجل.',
            'note' => 'تقرير قراءة فقط: لا ينشئ قيودًا ولا يغيّر أي رصيد.',
            'accounts' => [],
            'routes' => ['reports.gold-sales'],
            'numbering' => [],
            'print' => ['gold_sales_report'],
            'features' => [],
        ],
        'scrap_report' => [
            'label' => 'تقرير الكسر', 'icon' => 'scale', 'native' => 'none', 'kinds' => ['weight_no_stock'], 'requires' => [],
            'desc' => 'الذهب المستعمل المشترى من العملاء عبر سندات الشراء: البائع وهويته والعيار والوزن والمبلغ وسعر الجرام، مع إجمالي كل عيار ومكافئ عيار 24.',
            'note' => 'تقرير قراءة فقط من سندات الشراء: لا ينشئ قيودًا ولا يغيّر أي رصيد.',
            'accounts' => [],
            'routes' => ['reports.scrap'],
            'numbering' => [],
            'print' => ['scrap_report'],
            'features' => [],
        ],
        'vat_return' => [
            'label' => 'الإقرار الضريبي', 'icon' => 'landmark', 'native' => 'none', 'kinds' => ['weight_no_stock'], 'requires' => [],
            'desc' => 'إقرار ضريبة القيمة المضافة بخانات نموذج زاتكا: المبيعات الأساسية والصفرية ومرتجعاتها، والمشتريات والمصروفات بضريبتها، وصافي الضريبة المستحقة، مع مطابقة حسابات الضريبة.',
            'note' => 'تقرير قراءة فقط: لا ينشئ قيودًا. يُراجَع قبل التقديم في بوابة زاتكا.',
            'accounts' => [],
            'routes' => ['reports.vat-return'],
            'numbering' => [],
            'print' => ['vat_return'],
            'features' => [],
        ],
        'expenses' => [
            'label' => 'المصروفات', 'icon' => 'receipt', 'native' => 'none', 'kinds' => ['weight_no_stock'], 'requires' => [],
            'desc' => 'تسجيل مصروفات المحل (إيجار، كهرباء، رواتب يومية…) من الصندوق على حساب مصروفات، مع ضريبة المدخلات إن وُجدت. تظهر في قسم «الحسابات».',
            'note' => 'كل مصروف مُرحّل ينشئ قيدًا: مدين المصروف والضريبة / دائن الصندوق. الإلغاء بعد الترحيل بقيد عكسي.',
            'accounts' => ['12110001'],
            'routes' => ['accounting.expenses.'],
            'numbering' => ['expense'],
            'print' => [],
            'features' => [],
        ],
        'price_quotes' => [
            'label' => 'عروض الأسعار', 'icon' => 'tags', 'native' => 'no_stock', 'requires' => [],
            'desc' => 'عروض أسعار بالوزن تتحول لاحقًا إلى فاتورة بيع، ومرتجعاتها.',
            'note' => 'مستند تسعير فقط: لا يمسّ المخزون.',
            'accounts' => [],
            'routes' => ['price-quotes.', 'price-quote-returns.'],
            'numbering' => ['price_quote', 'price_quote_return'],
            'print' => ['price_quote'],
            'features' => ['skip_draft_price_quote'],
        ],
    ];

    public static function all(): array
    {
        return self::MODULES;
    }

    /** الوحدات المعروضة لنوع المساحة (صفحة الإعدادات › الوحدات). */
    public static function offeredFor(?Workspace $workspace = null): array
    {
        $workspace ??= current_workspace();

        return array_filter(self::MODULES, fn (array $def, string $key) => self::offered($key, $workspace), ARRAY_FILTER_USE_BOTH);
    }

    /** هل الوحدة متاحة أصلًا لهذا النوع من المساحات؟ (وحدة خاصة بنوع آخر لا تُعرض ولا تُفعَّل). */
    public static function offered(string $key, ?Workspace $workspace = null): bool
    {
        $kinds = self::MODULES[$key]['kinds'] ?? null;
        if ($kinds === null) {
            return true;
        }
        $workspace ??= current_workspace();

        return in_array(self::kindOf($workspace), $kinds, true);
    }

    /** نوع المساحة كما تقرؤه «kinds»: main أو نوعها الفرعي (pieces | weight | weight_no_stock). */
    public static function kindOf(?Workspace $workspace): ?string
    {
        if (! $workspace) {
            return null;
        }

        return $workspace->isMain() ? 'main' : ((string) $workspace->sub_kind ?: 'pieces');
    }

    public static function exists(string $key): bool
    {
        return isset(self::MODULES[$key]);
    }

    /** هل الوحدة أصلية لنوع المساحة (متاحة دائمًا ولا تُطفأ)؟ */
    public static function isNative(string $key, ?Workspace $workspace = null): bool
    {
        $def = self::MODULES[$key] ?? null;
        if (! $def) {
            return true;
        }
        if ($def['native'] === 'none') {
            return false;
        }
        $workspace ??= current_workspace();
        $noStock = $workspace?->isNoStockKind() ?? false;

        return $def['native'] === 'no_stock' ? $noStock : ! $noStock;
    }

    public static function enabled(string $key, ?Workspace $workspace = null): bool
    {
        if (! self::exists($key)) {
            return true;
        }
        $workspace ??= current_workspace();
        if (! self::offered($key, $workspace)) {
            return false;
        }
        if (self::isNative($key, $workspace)) {
            return true;
        }
        $overrides = (array) ($workspace?->enabled_modules ?? []);

        return (bool) ($overrides[$key] ?? false);
    }

    /** الوحدة المالكة لاسم راوت، أو null إن لم يتبع أي وحدة. */
    public static function moduleOfRoute(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }
        foreach (self::MODULES as $key => $def) {
            if (str($routeName)->startsWith($def['routes'])) {
                return $key;
            }
        }

        return null;
    }

    /** هل الراوت محجوب في مساحة العمل الحالية لأن وحدته غير مفعّلة؟ */
    public static function blocksRoute(?string $routeName, ?Workspace $workspace = null): bool
    {
        $module = self::moduleOfRoute($routeName);

        return $module !== null && ! self::enabled($module, $workspace);
    }

    /** هل مفتاح ترقيم المستند (أو نوع الطباعة/المميزة) تابع لوحدة غير مفعّلة؟ */
    public static function numberingHidden(string $key): bool
    {
        return self::hiddenBy('numbering', $key, true);
    }

    public static function printHidden(string $type): bool
    {
        return self::hiddenBy('print', $type, false);
    }

    public static function featureHidden(string $key): bool
    {
        return self::hiddenBy('features', $key, true);
    }

    private static function hiddenBy(string $field, string $value, bool $exact): bool
    {
        foreach (self::MODULES as $moduleKey => $def) {
            foreach ($def[$field] as $needle) {
                $hit = $exact ? $value === $needle : str_starts_with($value, $needle);
                if ($hit && ! self::enabled($moduleKey)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** وحدات أخرى مفعّلة تعتمد على هذه الوحدة (تمنع إطفاءها). */
    public static function enabledDependents(string $key, ?Workspace $workspace = null): array
    {
        $out = [];
        foreach (self::MODULES as $other => $def) {
            if (in_array($key, $def['requires'], true) && self::enabled($other, $workspace) && ! self::isNative($other, $workspace)) {
                $out[] = $other;
            }
        }

        return $out;
    }

    /** الوحدة وما تحتاجه (مرتّبة: المتطلبات أولًا). */
    public static function withRequirements(string $key): array
    {
        $list = [];
        foreach (self::MODULES[$key]['requires'] ?? [] as $req) {
            foreach (self::withRequirements($req) as $k) {
                $list[$k] = true;
            }
        }
        $list[$key] = true;

        return array_keys($list);
    }

    /** أكواد حسابات لازمة لوحدات مطلوب تفعيلها وغير موجودة بشجرة المساحة الحالية. */
    public static function missingAccounts(array $moduleKeys): array
    {
        $codes = [];
        foreach ($moduleKeys as $key) {
            foreach (self::MODULES[$key]['accounts'] ?? [] as $code) {
                $codes[$code] = true;
            }
        }
        $missing = [];
        foreach (array_keys($codes) as $code) {
            if (! AccountingAccount::query()->where('code', (string) $code)->exists()) {
                $missing[] = (string) $code;
            }
        }

        return $missing;
    }

    /**
     * يفعّل/يُطفئ وحدة على المساحة ويحفظ. يرجع رسالة خطأ أو null عند النجاح.
     */
    public static function toggle(Workspace $workspace, string $key, bool $on): ?string
    {
        $def = self::MODULES[$key] ?? null;
        if (! $def) {
            return 'وحدة غير معروفة.';
        }
        if (! self::offered($key, $workspace)) {
            return 'هذه الوحدة غير متاحة لنوع مساحة العمل هذه.';
        }
        if (self::isNative($key, $workspace)) {
            return 'هذه الوحدة أساسية لنوع المساحة ولا يمكن إطفاؤها.';
        }

        $overrides = (array) ($workspace->enabled_modules ?? []);

        if ($on) {
            $chain = array_values(array_filter(self::withRequirements($key), fn (string $k) => ! self::isNative($k, $workspace)));
            $missing = self::missingAccounts($chain);
            if ($missing) {
                return 'لا يمكن التفعيل: شجرة حسابات المساحة تنقصها حسابات لازمة (الأكواد: '.implode('، ', $missing).').';
            }
            foreach ($chain as $k) {
                $overrides[$k] = true;
            }
        } else {
            $dependents = array_values(array_filter(self::enabledDependents($key, $workspace), fn (string $d) => ($overrides[$d] ?? false)));
            if ($dependents) {
                return 'أطفئ أولًا الوحدات التي تعتمد عليها: '.implode('، ', array_map(fn (string $d) => self::MODULES[$d]['label'], $dependents)).'.';
            }
            $overrides[$key] = false;
        }

        $workspace->update(['enabled_modules' => $overrides]);

        return null;
    }
}
