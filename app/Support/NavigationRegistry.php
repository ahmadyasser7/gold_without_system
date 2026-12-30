<?php

namespace App\Support;

class NavigationRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function catalog(): array
    {
        return [
            'dashboard' => self::group('الرئيسية', 'layout-grid', 'dashboard', ['dashboard']),
            'parties' => self::group('العملاء والموردين', 'contact', null, [], [
                self::item('customers', 'العملاء', 'user', 'customers.index', ['customers.*']),
                self::item('suppliers', 'الموردون', 'truck', 'suppliers.index', ['suppliers.*']),
                self::item('opening_balances', 'الرصيد الافتتاحي', 'wallet', 'opening-balances.index', ['opening-balances.*']),
                self::item('customer_statement', 'كشف حساب عميل', 'receipt', 'customer-statement', ['customer-statement']),
                self::item('supplier_statement', 'كشف حساب مورد', 'receipt', 'supplier-statement', ['supplier-statement']),
            ]),
            'inventory' => self::group('المخزون', 'boxes', null, [], [
                self::item('items', 'القطع', 'gem', 'items.index', ['items.*']),
                self::item('stocktakes', 'الجرد', 'clipboard-check', 'stocktakes.index', ['stocktakes.*']),
                self::item('weight_stocktakes', 'جرد الذهب بالوزن', 'scale', 'weight-stocktakes.index', ['weight-stocktakes.*']),
                self::item('gold_balances', 'أرصدة الذهب بالوزن', 'coins', 'gold-balances.index', ['gold-balances.*']),
                self::item('gold_scraps', 'إتلاف الذهب', 'flame', 'gold-scraps.index', ['gold-scraps.*'], [], 'weight'),
                self::item('print_cards', 'طباعة باركود', 'printer', 'print-cards.index', ['print-cards.*']),
                self::item('categories', 'التصنيفات', 'tag', 'categories.index', ['categories.*']),
                self::item('warehouses', 'المستودعات', 'warehouse', 'warehouses.index', ['warehouses.*']),
                self::item('variant_definitions', 'تعريفات المتغيرات', 'sliders-horizontal', 'variant-definitions.index', ['variant-definitions.*']),
                self::item('ai_images', 'سجل توليد الصور بالذكاء الاصطناعي', 'sparkles', 'ai-images.index', ['ai-images.*']),
            ]),
            'purchases' => self::group('المشتريات', 'shopping-cart', null, [], [
                self::item('purchase_invoices', 'فواتير الشراء', 'shopping-cart', 'purchase-invoices.index', ['purchase-invoices.*']),
                self::item('purchase_returns', 'مرتجعات الشراء', 'undo-2', 'purchase-returns.index', ['purchase-returns.*']),
                self::item('purchase_vouchers', 'سندات الشراء', 'file-signature', 'purchase-vouchers.index', ['purchase-vouchers.*']),
                self::item('offer_vouchers', 'سندات العرض', 'gift', 'offer-vouchers.index', ['offer-vouchers.*']),
                self::item('offer_returns', 'مرتجعات سندات العرض', 'undo-2', 'offer-returns.index', ['offer-returns.*']),
                self::item('unpaid_items', 'قطع مستحقة الدفع', 'hand-coins', 'unpaid-items.index', ['unpaid-items.*']),
                self::item('customer_payouts', 'سندات صرف العملاء', 'banknote', 'customer-payouts.index', ['customer-payouts.*']),
                self::item('variant_prices', 'أسعار المتغيرات', 'coins', 'variant-prices.index', ['variant-prices.*']),
            ]),
            'sales' => self::group('المبيعات', 'receipt', null, [], [
                self::item('sales_invoices', 'فواتير البيع', 'receipt', 'sales-invoices.index', ['sales-invoices.*']),
                self::item('sales_returns', 'مرتجعات البيع', 'undo-2', 'sales-returns.index', ['sales-returns.*']),
                self::item('price_quotes', 'عروض الأسعار', 'tags', 'price-quotes.index', ['price-quotes.*']),
                self::item('price_quote_returns', 'مرتجع عروض الأسعار', 'undo-2', 'price-quote-returns.index', ['price-quote-returns.*']),
                self::item('customer_reservations', 'حجوزات العربون', 'calendar-days', 'customer-reservations.index', ['customer-reservations.*']),
                self::item('quotations', 'سندات الأمانة', 'shield-check', 'quotations.index', ['quotations.*']),
                self::item('quotation_returns', 'مرتجعات سند الأمانة', 'undo-2', 'quotation-returns.index', ['quotation-returns.*']),
            ]),
            'accounting_tree' => self::group('شجرة ودفتر المحاسبة', 'list-tree', null, [], [
                self::item('accounting_accounts', 'شجرة الحسابات', 'list-tree', 'accounting.accounts.index', ['accounting.accounts.*']),
                self::item('journal_entries', 'القيود اليومية', 'book-text', 'accounting.journal-entries.index', ['accounting.journal-entries.*']),
                self::item('trial_balance', 'ميزان المراجعة', 'scale', 'accounting.reports.trial-balance', ['accounting.reports.trial-balance']),
                self::item('balance_sheet', 'الميزانية العمومية', 'landmark', 'accounting.reports.balance-sheet', ['accounting.reports.balance-sheet']),
                self::item('income_statement', 'قائمة الدخل', 'trending-up', 'accounting.reports.income-statement', ['accounting.reports.income-statement']),
                self::item('cash_flow', 'قائمة التدفقات النقدية', 'wallet', 'accounting.reports.cash-flow', ['accounting.reports.cash-flow']),
                self::item('general_ledger', 'دفتر الأستاذ', 'book-open', 'accounting.reports.general-ledger', ['accounting.reports.general-ledger']),
                self::item('party_balances', 'أرصدة الأطراف', 'users-round', 'accounting.reports.party-balances', ['accounting.reports.party-balances']),
                self::item('control_report', 'تقرير مراقبة الحسابات', 'shield-check', 'accounting.reports.control-report', ['accounting.reports.control-report']),
            ]),
            'cash' => self::group('الحسابات', 'landmark', null, [], [
                self::item('cash_accounts', 'الصناديق', 'wallet', 'accounting.cash-accounts.index', ['accounting.cash-accounts.*']),
                self::item('receipt_vouchers', 'سندات القبض', 'arrow-down-to-line', 'accounting.receipt-vouchers.index', ['accounting.receipt-vouchers.*']),
                self::item('payment_vouchers', 'سندات الصرف', 'arrow-up-from-line', 'accounting.payment-vouchers.index', ['accounting.payment-vouchers.*']),
                self::item('cash_transfers', 'التحويل بين الصناديق', 'arrow-left-right', 'accounting.cash-transfers.index', ['accounting.cash-transfers.*']),
                self::item('expenses', 'المصروفات', 'receipt', 'accounting.expenses.index', ['accounting.expenses.*']),
            ]),
            'reports' => self::group('التقارير', 'bar-chart-3', null, [], [
                self::item('consignment_report', 'تقرير سندات الأمانة', 'clipboard-list', 'reports.consignment', ['reports.consignment'], [], 'pieces'),
                self::item('purchases_report', 'تقرير المشتريات', 'shopping-cart', 'reports.purchases', ['reports.purchases'], [], 'pieces'),
                self::item('sales_profit_report', 'تقرير المبيعات والأرباح', 'trending-up', 'reports.sales-profit', ['reports.sales-profit'], [], 'pieces'),
                self::item('inventory_report', 'تقرير المخزون', 'boxes', 'reports.inventory', ['reports.inventory'], [], 'pieces'),
                self::item('offer_vouchers_report', 'تقرير سندات العرض', 'gift', 'reports.offer-vouchers', ['reports.offer-vouchers'], [], 'pieces'),
                self::item('stock_balances_report', 'أرصدة المخزون', 'boxes', 'reports.stock-balances', ['reports.stock-balances'], [], 'pieces'),
                self::item('item_movements_report', 'حركة القطع', 'history', 'reports.item-movements', ['reports.item-movements'], [], 'pieces'),
                self::item('stock_turnover_report', 'دوران المخزون', 'trending-up', 'reports.stock-turnover', ['reports.stock-turnover'], [], 'pieces'),
                self::item('daily_closing', 'الإقفال الشهري', 'lock', 'reports.daily-closing.index', ['reports.daily-closing.*']),
                self::item('aging_report', 'تقرير أعمار الديون', 'hourglass', 'reports.aging', ['reports.aging']),
                self::item('exhibitions_report', 'تقرير المعارض', 'building-2', 'reports.exhibitions', ['reports.exhibitions']),
                self::item('commissions_report', 'تقرير عمولات المبيعات', 'badge-percent', 'reports.commissions', ['reports.commissions']),
                self::item('weight_balances_report', 'رصيد الأوزان', 'scale', 'reports.weight-balances', ['reports.weight-balances*'], [], 'weight'),
                self::item('weight_purchases_report', 'المشتريات بالوزن', 'shopping-cart', 'reports.weight-purchases', ['reports.weight-purchases*'], [], 'weight'),
                self::item('weight_sales_report', 'المبيعات والأرباح بالوزن', 'trending-up', 'reports.weight-sales', ['reports.weight-sales*'], [], 'weight'),
                self::item('weight_offers_report', 'سندات العرض بالوزن', 'gift', 'reports.weight-offers', ['reports.weight-offers*'], [], 'weight'),
                self::item('gold_weight_report', 'تقرير حركة الوزن', 'scale', 'reports.gold-weight', ['reports.gold-weight']),
                self::item('vat_report', 'تقرير ضريبة القيمة المضافة', 'percent', 'reports.vat', ['reports.vat']),
                self::item('vat_sales_detail_report', 'كشف ضريبة المبيعات التفصيلي', 'receipt', 'reports.vat-sales-detail', ['reports.vat-sales-detail']),
                self::item('vat_purchases_detail_report', 'كشف ضريبة المشتريات التفصيلي', 'shopping-cart', 'reports.vat-purchases-detail', ['reports.vat-purchases-detail']),
                self::item('gold_sales_report', 'تقارير المبيعات', 'bar-chart-3', 'reports.gold-sales', ['reports.gold-sales*']),
                self::item('scrap_report', 'تقرير الكسر', 'scale', 'reports.scrap', ['reports.scrap*']),
                self::item('vat_return', 'الإقرار الضريبي', 'landmark', 'reports.vat-return', ['reports.vat-return*']),
                self::item('daily_activity', 'تقرير اليوم', 'calendar-days', 'reports.daily-activity', ['reports.daily-activity*']),
                self::item('daily_position', 'تقرير الموقف اليومي', 'chart-no-axes-combined', 'reports.daily-position', ['reports.daily-position']),
                self::item('walk_in_patterns_report', 'أنماط الزبائن النقديين المتكررة', 'history', 'reports.walk-in-patterns', ['reports.walk-in-patterns']),
            ], 'w-[34rem] grid grid-cols-2 content-start gap-x-1'),
            'employees' => self::group('الموظفون', 'users', null, [], [
                self::item('employee_reports', 'تقارير الموظفين', 'users-round', 'employees.reports', ['employees.reports']),
                self::item('payroll_runs', 'مسيرات الرواتب', 'wallet', 'payroll-runs.index', ['payroll-runs.*']),
                self::item('employees', 'الموظفون', 'users', 'employees.index', ['employees.*'], ['employees.advances', 'employees.reports']),
                self::item('roles', 'الأدوار والصلاحيات', 'shield-check', 'roles.index', ['roles.*']),
                self::item('advances', 'السلف', 'hand-coins', 'employees.advances', ['employees.advances']),
                self::item('employee_statement', 'كشف حساب الموظف', 'receipt', 'employee-statement', ['employee-statement*']),
                self::item('payroll_accounts', 'حسابات الرواتب', 'wallet', 'settings.payroll-accounts', ['settings.payroll-accounts']),
            ]),
            'more' => self::group('المزيد', 'grid-2x2', null, [], [
                self::item('more_exhibitions', 'المعارض', 'building-2', 'exhibitions.index', ['exhibitions.*', 'exhibition-sales.*', 'exhibition-returns.*', 'exhibition-suppliers.*']),
                self::item('more_ecommerce', 'المتجر الإلكتروني', 'store', 'ecommerce.index', ['ecommerce.*']),
                self::item('more_assets', 'الأصول', 'briefcase', 'assets.index', ['assets.*']),
            ]),
        ];
    }

    /** @return array{groups: array<int, array{key:string, visible:bool, items:array<int, array{key:string, visible:bool}>}>} */
    public static function normalize(?array $saved): array
    {
        $catalog = self::catalog();
        $savedGroups = collect($saved['groups'] ?? [])->keyBy('key');
        $orderedKeys = collect($saved['groups'] ?? [])->pluck('key')->filter(fn ($key) => isset($catalog[$key]))->unique();
        $orderedKeys = $orderedKeys->concat(array_diff(array_keys($catalog), $orderedKeys->all()));

        return ['groups' => $orderedKeys->map(function (string $groupKey) use ($catalog, $savedGroups) {
            $group = $catalog[$groupKey];
            $savedGroup = $savedGroups->get($groupKey, []);
            $savedItems = collect($savedGroup['items'] ?? [])->keyBy('key');
            $catalogItems = collect($group['items'])->keyBy('key');
            $itemKeys = collect($savedGroup['items'] ?? [])->pluck('key')->filter(fn ($key) => $catalogItems->has($key))->unique();
            $itemKeys = $itemKeys->concat($catalogItems->keys()->diff($itemKeys));

            return [
                'key' => $groupKey,
                'visible' => array_key_exists('visible', $savedGroup) ? (bool) $savedGroup['visible'] : true,
                'items' => $itemKeys->map(fn (string $itemKey) => [
                    'key' => $itemKey,
                    'visible' => array_key_exists('visible', $savedItems->get($itemKey, []))
                        ? (bool) $savedItems[$itemKey]['visible']
                        : true,
                ])->values()->all(),
            ];
        })->values()->all()];
    }

    /** @return array<int, array<string, mixed>> */
    public static function resolved(?array $saved): array
    {
        $catalog = self::catalog();

        return collect(self::normalize($saved)['groups'])->map(function (array $savedGroup) use ($catalog) {
            $group = $catalog[$savedGroup['key']];
            $savedItems = collect($savedGroup['items'])->keyBy('key');
            $items = collect($savedGroup['items'])->map(function (array $savedItem) use ($group) {
                $item = collect($group['items'])->firstWhere('key', $savedItem['key']);

                return $item + ['visible' => $savedItem['visible']];
            })->all();

            return array_merge($group, [
                'key' => $savedGroup['key'],
                'visible' => $savedGroup['visible'],
                'items' => $items,
                'effective_visible' => $savedGroup['visible'] && ($group['route'] || collect($items)->contains('visible', true)),
            ]);
        })->all();
    }

    /**
     * يُخفي من التنقل كل ما لا يملك الموظف الدخول إليه، بنفس قرار middleware الصلاحيات
     * (PagePermissionService::canAccessRoute) حتى لا تُظهر القائمة بابًا يرد 403. المدير يرى الكل.
     *
     * @param  array<int, array<string, mixed>>  $groups  ناتج resolved()
     * @return array<int, array<string, mixed>>
     */
    public static function filterForEmployee(array $groups, ?\App\Models\Employee $employee): array
    {
        $permissions = app(\App\Services\PagePermissionService::class);

        return collect($groups)->map(function (array $group) use ($permissions, $employee) {
            $items = collect($group['items'])->map(function (array $item) use ($permissions, $employee) {
                if ($item['visible'] && ! $permissions->canAccessRoute($employee, $item['route'])) {
                    $item['visible'] = false;
                }

                // نوع المساحة الفرعية: تقارير القطع تختفي في مساحة «وزن»، وتقارير الأوزان تظهر فيها فقط.
                $scope = $item['scope'] ?? null;
                if ($scope !== null && $scope !== (current_workspace_is_weight() ? 'weight' : 'pieces')) {
                    $item['visible'] = false;
                }

                if (NoStockWorkspace::blocks($item['route'])) {
                    $item['visible'] = false;
                }

                // صفحات لا نسخة قديمة لها (تُعرض بعروض V2 فقط): تُخفى من تنقّل مساحات التصميم القديم.
                if (in_array($item['key'], ['stock_balances_report', 'item_movements_report', 'stock_turnover_report'], true) && ! ui_v2()) {
                    $item['visible'] = false;
                }

                return $item;
            })->all();

            $routeAllowed = ! $group['route']
                || ($permissions->canAccessRoute($employee, $group['route']) && ! NoStockWorkspace::blocks($group['route']));
            $group['items'] = $items;
            $group['effective_visible'] = $group['visible'] && $routeAllowed
                && ($group['route'] || collect($items)->contains('visible', true));

            return $group;
        })->all();
    }

    private static function group(string $label, string $icon, ?string $route, array $active, array $items = [], string $menuWidth = 'w-64'): array
    {
        return compact('label', 'icon', 'route', 'active', 'items', 'menuWidth');
    }

    /**
     * @param  ?string  $scope  'pieces' = تقرير/صفحة قطع مفردة تختفي في مساحة «وزن»؛ 'weight' = خاص بمساحة «وزن» فقط؛ null = للنوعين.
     */
    private static function item(string $key, string $label, string $icon, string $route, array $active, array $activeExclude = [], ?string $scope = null): array
    {
        return compact('key', 'label', 'icon', 'route', 'active', 'activeExclude', 'scope');
    }
}
