<?php

namespace App\Support;

use App\Models\AccountingAccount;
use App\Models\Warehouse;

/**
 * مساحة «وزن بدون مخزون»: بيع ذهب بالوزن فقط، بلا مشتريات ولا رصيد ولا تكلفة.
 * الاستثناء: «سندات الشراء» (مستند توثيق فقط، بلا قيد ولا مخزون) متاحة فيها.
 * كل ما يعتمد على المخزون مخفي ومحجوب، ولها مستودع ثابت واحد تُربط به حسابات الإيراد.
 */
class NoStockWorkspace
{
    public const WAREHOUSE_CODE = 'WSALE';

    public const WAREHOUSE_NAME = 'مستودع مبيعات الوزن';

    /** بادئات أسماء المسارات المحجوبة في هذا النوع. */
    private const BLOCKED_ROUTES = [
        'items.', 'stocktakes.', 'weight-stocktakes.', 'gold-balances.', 'gold-scraps.', 'print-cards.',
        'variant-definitions.', 'variant-prices.', 'ai-images.',
        'purchase-invoices.', 'purchase-returns.',
        'offer-vouchers.', 'offer-returns.', 'unpaid-items.', 'customer-payouts.',
        'quotations.', 'quotation-returns.', 'customer-reservations.',
        'exhibitions.', 'exhibition-', 'ecommerce.',
        'reports.consignment', 'reports.purchases', 'reports.sales-profit', 'reports.inventory',
        'reports.stock-balances', 'reports.item-movements', 'reports.stock-turnover',
        'reports.offer-vouchers', 'reports.exhibitions', 'reports.gold-weight',
        'reports.weight-balances', 'reports.weight-purchases', 'reports.weight-offers',
    ];

    /** عكس القائمة أعلاه: صفحات لا توجد إلا في هذا النوع. */
    private const EXCLUSIVE_ROUTES = ['price-quotes.', 'price-quote-returns.'];

    public static function blocks(?string $routeName): bool
    {
        if ($routeName === null) {
            return false;
        }

        return current_workspace_is_no_stock()
            ? str($routeName)->startsWith(self::BLOCKED_ROUTES)
            : str($routeName)->startsWith(self::EXCLUSIVE_ROUTES);
    }

    /** هل المسار من المحجوبة في هذا النوع (بصرف النظر عن المساحة الحالية). */
    public static function isBlockedRoute(?string $routeName): bool
    {
        return $routeName !== null && str($routeName)->startsWith(self::BLOCKED_ROUTES);
    }

    public static function warehouse(): ?Warehouse
    {
        return Warehouse::where('code', self::WAREHOUSE_CODE)->first();
    }

    /**
     * المستودع الثابت للمساحة الحالية. يُنشأ مرة واحدة عند إنشاء المساحة؛ وما بعدها يُرجَع كما هو
     * بلا أي كتابة (الإنشاء هنا احتياط فقط لو غاب).
     */
    public static function ensureWarehouse(): Warehouse
    {
        if (DryRun::active()) {
            // محاكاة بحتة: لا يُنشأ مستودع جديد. يُنشأ عادةً مع المساحة نفسها؛ غيابه يعني أن الإعداد لم يكتمل بعد.
            return self::warehouse() ?? throw \Illuminate\Validation\ValidationException::withMessages(['lines' => 'مستودع المساحة غير مُنشأ بعد — احفظ الفاتورة مرة لإنشائه ثم أعد المعاينة.']);
        }

        return self::warehouse() ?? self::linkAccounts(Warehouse::create([
            'code' => self::WAREHOUSE_CODE, 'name' => self::WAREHOUSE_NAME, 'type' => 'inventory',
        ]));
    }

    /**
     * يربط حسابي المبيعات وإيراد المصنعية من شجرة المساحة. إن لم تجد الشجرة حساب مبيعات صالحًا
     * يبقى الرابط فارغًا، وترفض عملية الترحيل برسالة تطلب ربطه من صفحة المستودعات.
     */
    public static function linkAccounts(Warehouse $warehouse): Warehouse
    {
        $sales = self::salesAccount();

        $warehouse->update([
            'revenue_account_id' => $sales?->id,
            'manufacturing_revenue_account_id' => $sales ? self::manufacturingAccount($sales)->id : null,
        ]);

        return $warehouse;
    }

    private static function salesAccount(): ?AccountingAccount
    {
        $usable = fn (?AccountingAccount $a) => $a && $a->canAcceptPostings()
            && $a->account_type === 'revenue' && $a->normal_balance === 'credit'
            && ! str($a->name_ar)->contains(['مردود', 'خصم']);

        $byCode = AccountingAccount::where('code', '41010001')->first();

        if ($usable($byCode)) {
            return $byCode;
        }

        // الأشجار تختلف: «المبيعات» أو «مبيعات الذهب»… ولا يُقبل حساب المردودات أو الخصم.
        return AccountingAccount::where('account_type', 'revenue')->where('normal_balance', 'credit')
            ->where('name_ar', 'like', '%مبيعات%')->where('name_ar', 'not like', '%مردود%')->where('name_ar', 'not like', '%خصم%')
            ->orderBy('code')->get()->filter($usable)
            ->sortByDesc(fn (AccountingAccount $a) => (str_contains($a->name_ar, 'ذهب') ? 2 : 0) + ($a->name_ar === 'المبيعات' ? 1 : 0))
            ->first();
    }

    private static function manufacturingAccount(AccountingAccount $sales): AccountingAccount
    {
        // يُستعمل حساب المصنعية الموجود بأي صيغة («ايراد مصنعية»…) قبل إنشاء حساب جديد.
        $existing = AccountingAccount::where('name_ar', 'like', '%مصنعي%')->where('account_type', 'revenue')
            ->where('normal_balance', 'credit')->orderBy('code')->get()
            ->first(fn (AccountingAccount $a) => $a->canAcceptPostings());
        if ($existing) {
            return $existing;
        }

        $code = (int) AccountingAccount::where('parent_id', $sales->parent_id)->max('code');
        do {
            $code++;
        } while (AccountingAccount::where('code', (string) $code)->exists());

        $account = $sales->replicate();
        $account->fill(['code' => (string) $code, 'name_ar' => 'إيرادات المصنعية', 'sort_order' => $sales->sort_order + 100]);
        $account->name_en = null;
        $account->save();

        return $account;
    }
}
