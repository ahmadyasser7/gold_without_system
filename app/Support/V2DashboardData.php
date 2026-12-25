<?php

namespace App\Support;

use App\Models\AccountingJournalEntry;
use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;

/**
 * بيانات لوحة التحكم V2 (resources/views/v2/dashboard.blade.php): ناقل الحركة، الدخول السريع، وأقسام اللوحة.
 * الأرقام الحيّة تأتي من نفس متغيرات DashboardController (مقيّدة أصلًا بالصلاحيات)؛ ما لا يملك الموظف صلاحيته
 * لا يظهر رقمه، والصفحات المعروضة تُفلتر بـ NavigationRegistry::filterForEmployee (صلاحيات + إعدادات ترتيب الشريط).
 */
class V2DashboardData
{
    private const SVG = [
        'home' => '<path d="M3 11 12 3l9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'sales' => '<rect x="3" y="4" width="18" height="12" rx="1"/><path d="M8 20h8M12 16v4"/>',
        'purchases' => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.7 11.4a2 2 0 0 0 2 1.6h8.1a2 2 0 0 0 2-1.5L21 7H6"/>',
        'inventory' => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
        'parties' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        'accounting_tree' => '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',
        'cash' => '<path d="M3 10 12 4l9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18"/>',
        'exhibitions' => '<path d="M3 9 5 4h14l2 5M3 9v1a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0V9M5 13v7h14v-7"/>',
        'reports' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'employees' => '<rect x="3" y="5" width="18" height="14" rx="1.5"/><circle cx="9" cy="11" r="2.2"/><path d="M5.5 16a3.5 3.5 0 0 1 7 0M15 10h4M15 14h4"/>',
        'ecommerce' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
    ];

    /** ألوان وأيقونات أقسام لوحة غيارك (مطابقة C-1-control-frame.html): key => [لون القسم، path للأيقونة] */
    public const GK = ['home' => ['#155eef','M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z'],
        'sales' => ['#0b7285','M3 4h18v11H3z M8 20h8 M12 15v5 M7 9h6'],
        'purchases' => ['#b45309','M3 4h2l2.4 11h11l2-8H6.3 M9 20.5h.01 M18 20.5h.01'],
        'inventory' => ['#7c3aed','M21 8l-9-5-9 5 9 5 9-5z M3 8v8l9 5 9-5V8 M12 13v8'],
        'parties' => ['#155eef','M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M2 21a7 7 0 0 1 14 0 M16 3.5a4 4 0 0 1 0 7.5 M22 21a7 7 0 0 0-4-6.3'],
        'cash' => ['#0b7285','M3 10l9-6 9 6 M5 10v8 M9.5 10v8 M14.5 10v8 M19 10v8 M3 21h18'],
        'accounting_tree' => ['#0f766e','M4 4h6v5H4z M14 10h6v5h-6z M14 17h6v4h-6z M7 9v9.5h7 M7 12.5h7'],
        'exhibitions' => ['#be185d','M4 9l1.5-5h13L20 9 M4 9v11h16V9 M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0 M10 20v-5h4v5'],
        'employees' => ['#475569','M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M2 21a7 7 0 0 1 14 0 M16 3.5a4 4 0 0 1 0 7.5 M22 21a7 7 0 0 0-4-6.3'],
        'reports' => ['#be123c','M6 3h9l4 4v14H6z M14 3v5h5 M9 13h7 M9 17h5'],
        'ecommerce' => ['#0f766e','M4 9l1.5-5h13L20 9 M4 9v11h16V9 M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0 M10 20v-5h4v5'],
        'settings' => ['#475569','M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z']];

    /**
     * @param  array<string, bool>  $can
     * @return array{pills: array, quick: array, cards: array}
     */
    public static function build(array $can, ?array $inventory, ?array $sales, ?array $purchases, ?float $cashBalance, ?array $parties, ?int $activeExhibitions, ?int $activeReservations): array
    {
        $employee = current_employee();
        $groups = collect(NavigationRegistry::filterForEmployee(
            NavigationRegistry::resolved(Setting::current()->navigation_config),
            $employee
        ))->keyBy('key');

        $pagesOf = function (string $key, ?array $only = null) use ($groups): array {
            $group = $groups->get($key);
            if (! $group || ! ($group['effective_visible'] ?? false)) {
                return [];
            }

            return collect($group['items'])
                ->filter(fn ($i) => ($i['visible'] ?? false) && ($only === null || in_array($i['key'], $only, true)))
                ->map(fn ($i) => ['label' => $i['label'], 'url' => route($i['route']), 'route' => $i['route']])
                ->values()->all();
        };

        $num = fn ($v) => number_format((float) $v);

        $cards = [];
        $add = function (string $key, string $label, string $color, array $pages, ?array $live) use (&$cards) {
            if ($pages === []) {
                return;
            }
            $cards[] = [
                'key' => $key, 'label' => $label, 'color' => self::GK[$key][0] ?? $color, 'd' => self::GK[$key][1] ?? self::GK['settings'][1], 'svg' => self::SVG[$key] ?? self::SVG['settings'],
                'count' => count($pages), 'url' => $key === 'home' ? $pages[0]['url'] : route('sections.show', $key), 'first_url' => $pages[0]['url'],
                'chips' => array_slice($pages, 0, 3), 'more' => max(0, count($pages) - 3),
                'live' => $live,
            ];
        };

        $homePages = [['label' => 'لوحة التحكم', 'url' => route('dashboard')]];
        if (Route::has('releases')) {
            $homePages[] = ['label' => 'سجل الإصدارات', 'url' => route('releases')];
        }
        $add('home', 'الرئيسية', '#1f5fd6', $homePages, $sales
            ? ['value' => $num($sales['today_total']), 'text' => 'ر.س مبيعات اليوم', 'tone' => '']
            : ['value' => now()->format('Y/m/d'), 'text' => 'تاريخ اليوم', 'tone' => 'tx']);

        $add('sales', 'المبيعات', '#0b8a8f', $pagesOf('sales'), $sales
            ? ['value' => $num($sales['draft_count']), 'text' => 'فواتير بيع مسودة بانتظار الترحيل', 'tone' => $sales['draft_count'] > 0 ? 'a' : '']
            : null);

        $add('purchases', 'المشتريات', '#c25a0a', $pagesOf('purchases'), $purchases
            ? ['value' => $num($purchases['draft_count']), 'text' => 'فواتير شراء مسودة', 'tone' => $purchases['draft_count'] > 0 ? 'w' : '']
            : null);

        $add('inventory', 'المخزون', '#7b3fc4', $pagesOf('inventory'), $inventory
            ? ['value' => $num($inventory['in_stock_count']), 'text' => 'قطعة بالمخزون', 'tone' => '']
            : null);

        $add('parties', 'العملاء والموردون', '#8a6d12', $pagesOf('parties'), $parties
            ? ['value' => $num($parties['customers'] + $parties['suppliers']), 'text' => 'عميل ومورد', 'tone' => '']
            : null);

        $journalToday = $can['accounting'] ? AccountingJournalEntry::whereDate('entry_date', today())->count() : null;
        $add('accounting_tree', 'شجرة ودفتر المحاسبة', '#12806a', $pagesOf('accounting_tree'), $journalToday !== null
            ? ['value' => $num($journalToday), 'text' => 'قيود يومية اليوم', 'tone' => '']
            : null);

        $add('cash', 'الحسابات', '#2f6f4f', $pagesOf('cash'), $cashBalance !== null
            ? ['value' => $num($cashBalance), 'text' => 'ر.س رصيد الصناديق', 'tone' => '']
            : null);

        $add('exhibitions', 'المعارض', '#a03a74', $pagesOf('more', ['more_exhibitions']), $activeExhibitions !== null
            ? ['value' => $num($activeExhibitions), 'text' => 'معارض نشطة حاليًا', 'tone' => '']
            : null);

        $reportPages = $pagesOf('reports');
        $add('reports', 'التقارير', '#c04a2b', $reportPages, $reportPages
            ? ['value' => $num(count($reportPages)), 'text' => 'تقريرًا متاحًا', 'tone' => '']
            : null);

        $employeePages = $pagesOf('employees');
        $add('employees', 'الموظفون', '#4a5568', $employeePages, $can['employees']
            ? ['value' => $num(Employee::where('is_active', true)->count()), 'text' => 'موظفين على رأس العمل', 'tone' => '']
            : null);

        $add('ecommerce', 'المتجر الإلكتروني', '#4f54b8', $pagesOf('more', ['more_ecommerce']), $activeReservations !== null
            ? ['value' => $num($activeReservations), 'text' => 'حجوزات نشطة', 'tone' => $activeReservations > 0 ? 'a' : '']
            : null);

        $settingsPages = array_map(fn ($r) => ['label' => $r['label'], 'url' => $r['url']], V2ShellData::settings(false));
        $add('settings', 'الإعدادات', '#3a4558', $settingsPages, $settingsPages
            ? ['value' => $num(count($settingsPages)), 'text' => 'إعدادًا متاحًا', 'tone' => '']
            : null);

        return [
            'pills' => self::actions([
                ['فاتورة بيع', 'sales-invoices.create', '#0b7285'],
                ['فاتورة شراء', 'purchase-invoices.create', '#b45309'],
                ['عرض سعر', 'price-quotes.create', '#0f766e'],
                ['سند أمانة', 'quotations.create', '#6d28d9'],
                ['جرد المخزون', 'stocktakes.create', '#2563eb'],
                ['تقرير اليوم', 'reports.daily-activity', '#be123c'],
            ], 6),
            'quick' => self::quick(),
            'cards' => $cards,
        ];
    }

    /**
     * صفحة القسم (v2.sections.show): الصفحات المتاحة للموظف في القسم + ألوانه وأيقونته، أو null إن لم يوجد/لا صلاحية.
     *
     * @return array{key:string,label:string,color:string,d:string,pages:array<int,array{label:string,url:string,route:?string}>}|null
     */
    public static function section(string $key): ?array
    {
        $groups = collect(NavigationRegistry::filterForEmployee(
            NavigationRegistry::resolved(Setting::current()->navigation_config),
            current_employee()
        ))->keyBy('key');

        $items = function (string $gk, ?array $only = null) use ($groups): array {
            $g = $groups->get($gk);
            if (! $g || ! ($g['effective_visible'] ?? false)) {
                return [];
            }

            return collect($g['items'])->filter(fn ($i) => ($i['visible'] ?? false) && ($only === null || in_array($i['key'], $only, true)))
                ->map(fn ($i) => ['label' => $i['label'], 'url' => route($i['route']), 'route' => $i['route']])->values()->all();
        };

        $labels = ['sales' => 'المبيعات', 'purchases' => 'المشتريات', 'inventory' => 'المخزون', 'parties' => 'العملاء والموردون', 'accounting_tree' => 'شجرة ودفتر المحاسبة',
            'cash' => 'الحسابات', 'exhibitions' => 'المعارض', 'reports' => 'التقارير', 'employees' => 'الموظفون', 'ecommerce' => 'المتجر الإلكتروني', 'settings' => 'الإعدادات'];
        if (! isset($labels[$key])) {
            return null;
        }

        $pages = match ($key) {
            'exhibitions' => $items('more', ['more_exhibitions']),
            'ecommerce' => $items('more', ['more_ecommerce']),
            'settings' => array_map(fn ($r) => ['label' => $r['label'], 'url' => $r['url'], 'route' => $r['route']], V2ShellData::settings(false)),
            default => $items($key),
        };
        if ($pages === []) {
            return null;
        }

        return ['key' => $key, 'label' => $labels[$key], 'color' => self::GK[$key][0] ?? '#475569', 'd' => self::GK[$key][1] ?? self::GK['settings'][1], 'pages' => $pages];
    }

    /** @param array<int, array{0:string,1:string,2:string}> $defs */
    private static function actions(array $defs, int $limit): array
    {
        $out = [];
        foreach ($defs as [$label, $route, $color]) {
            if (count($out) >= $limit) {
                break;
            }
            if (Route::has($route) && current_employee_can_route($route) && ! NoStockWorkspace::blocks($route)) {
                $out[] = ['label' => $label, 'url' => route($route), 'color' => $color];
            }
        }

        return $out;
    }

    private static function quick(): array
    {
        $defs = [
            ['العملاء', 'فتح', 'customers.index', '#155eef'],
            ['القطع', 'فتح', 'items.index', '#7c3aed'],
            ['الموردون', 'فتح', 'suppliers.index', '#155eef'],
            ['سندات القبض', 'فتح', 'accounting.receipt-vouchers.index', '#0b7285'],
            ['سندات الصرف', 'فتح', 'accounting.payment-vouchers.index', '#b45309'],
            ['الصناديق', 'فتح', 'accounting.cash-accounts.index', '#0b7285'],
            ['الموقف اليومي', 'عرض', 'reports.daily-position', '#be123c'],
        ];
        $out = [];
        foreach ($defs as [$label, $verb, $route, $color]) {
            if (Route::has($route) && current_employee_can_route($route) && ! NoStockWorkspace::blocks($route)) {
                $out[] = ['label' => $label, 'verb' => $verb, 'url' => route($route), 'color' => $color];
            }
        }

        return $out;
    }
}
