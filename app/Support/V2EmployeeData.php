<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\CommissionEntry;
use App\Models\Employee;
use App\Models\EmployeeCommissionSetting;
use App\Models\PaymentVoucher;
use App\Models\Role;
use App\Models\Warehouse;
use App\Services\PagePermissionService;
use App\Services\PartyLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * بيانات صفحات الموظفين والصلاحيات في V2 (resources/views/v2/employees/** و v2/settings/activity-log).
 * قراءة فقط: لا يغيّر شيئًا في منطق الحفظ ولا في middleware الصلاحيات — يعرض نفس الحالة المخزّنة
 * (employees.is_admin + employee_page_permissions + role_page_permissions) بواجهة المستويات.
 */
class V2EmployeeData
{
    /** مسارات أيقونات التصميم المعتمد (docs/design-proposals/employees/_common.cjs). */
    private const P = [
        'user' => 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21a8 8 0 0 1 16 0',
        'users' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M2 21a7 7 0 0 1 14 0 M17 11a3 3 0 1 0 0-6 M22 21a6 6 0 0 0-4-5.6',
        'shield' => 'M12 3 4 6v6c0 4.5 3.4 8.2 8 9 4.6-.8 8-4.5 8-9V6z',
        'key' => 'M15 7a4 4 0 1 1-3.5 5.9L4 20.4V22h2v-1.5h1.5V19H9l2.2-2.2A4 4 0 0 1 15 7z M16 9h.01',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
        'edit' => 'M4 20h4L19 9l-4-4L4 16z M13 6l4 4',
        'doc' => 'M6 3h9l4 4v14H6z M14 3v5h5 M9 13h6 M9 17h6',
        'plus' => 'M12 5v14M5 12h14', 'x' => 'M6 6l12 12M18 6 6 18', 'check' => 'M5 12l5 5 9-10',
        'back' => 'm15 6-6 6 6 6', 'down' => 'm6 9 6 6 6-6', 'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm9 3-4.3-4.3',
        'info' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 8h.01M11 12h1v5h1',
        'box' => 'M21 8 12 3 3 8v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8',
        'wallet' => 'M3 7h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H3z M3 7V6a2 2 0 0 1 2-2h12 M17 13h.01',
        'print' => 'M7 9V3h10v6M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2 M7 14h10v7H7z',
        'filter' => 'M4 5h16l-6 8v6l-4-2v-4z', 'copy' => 'M9 9h11v11H9z M5 15V4h11',
        'history' => 'M3 12a9 9 0 1 0 3-6.7L3 8 M3 3v5h5 M12 7v5l3 2',
        'star' => 'M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z',
        'cal' => 'M4 6h16v14H4z M4 10h16 M8 3v4 M16 3v4',
        'plusc' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 8v8 M8 12h8',
        'ban' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M5.6 5.6l12.8 12.8',
        'list' => 'M9 5h10M9 12h10M9 19h10M4 5h.01M4 12h.01M4 19h.01',
        'idcard' => 'M4 5h16v14H4z M9 11a2 2 0 1 0 0-.01 M5.8 16.5a3.4 3.4 0 0 1 6.4 0 M14 10h4 M14 14h4',
        'gear' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z M19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 0 0 5 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z',
    ];

    /** تبويبات مجالات الصلاحيات (6) ← مجموعات config/page_permissions.php (مطابقة للتصميم). */
    public const TABS = [
        'sales' => ['المبيعات والعملاء', ['sales', 'parties']],
        'purchases' => ['المشتريات', ['purchases']],
        'inventory' => ['المخزون', ['inventory']],
        'acc' => ['المحاسبة والموظفون', ['accounting', 'employees']],
        'misc' => ['المعارض والمتجر والتقارير', ['exhibitions', 'ecommerce', 'reports']],
        'settings' => ['الإعدادات', ['settings']],
    ];

    /** أيقونة SVG بنفس بنية ui-icon بالتصميم. */
    public static function ic(string $k, int $s = 14, float $w = 1.8): string
    {
        return '<svg class="ui-icon" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" stroke-width="'.$w.'" aria-hidden="true" focusable="false"><path d="'.(self::P[$k] ?? '').'"></path></svg>';
    }

    public static function fmt($n): string
    {
        return number_format((float) $n, 2);
    }

    public static function date($d): string
    {
        return $d ? str_replace('-', '/', substr((string) $d, 0, 10)) : '—';
    }

    // ───────────────────────── الصلاحيات (قراءة) ─────────────────────────

    /**
     * حالة صلاحيات موظف كما يقرأها النظام فعليًا: مدير → admin؛ وجود أي منح (للموظف أو لدوره) → restricted؛
     * وإلا none (الخادم يمنعه من الصفحات المفهرسة — راجع CheckPagePermission/PagePermissionService::canAccessRoute).
     * pages = عدد الصفحات التي له فيها إجراء واحد على الأقل (منحه أو دوره).
     */
    public static function permState(Employee $e): array
    {
        $own = $e->pagePermissions->mapWithKeys(fn ($r) => [$r->page_key => (array) $r->actions]);
        $role = $e->role ? $e->role->pagePermissions->mapWithKeys(fn ($r) => [$r->page_key => (array) $r->actions]) : collect();
        $configured = $e->pagePermissions->isNotEmpty() || $role->isNotEmpty();
        $keys = array_keys(app(PagePermissionService::class)->pages());
        $n = collect($keys)->filter(fn ($k) => count($own[$k] ?? []) || count($role[$k] ?? []))->count();

        return [
            'mode' => $e->is_admin ? 'admin' : ($configured ? 'restricted' : 'none'),
            'pages' => $n,
            'configured' => $configured,
            'own' => $own,
            'role' => $role,
        ];
    }

    /** [مفتاح الصفحة ⇒ الإجراءات التي تنطبق عليها] مشتقة من الراوتات الفعلية عبر PagePermissionService::resolve. */
    public static function applicableActions(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $svc = app(PagePermissionService::class);
        $order = array_keys($svc->actions());
        $found = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name) {
                continue;
            }
            $res = $svc->resolve($name);
            if ($res) {
                $found[$res['page_key']][$res['action']] = true;
            }
        }

        $cache = [];
        foreach ($svc->pages() as $key => $page) {
            $have = array_keys($found[$key] ?? []);
            $acts = $have ? array_values(array_filter($order, fn ($a) => in_array($a, $have, true))) : $order;
            $cache[$key] = $acts;
        }

        return $cache;
    }

    // ───────────────────────── قائمة الموظفين ─────────────────────────

    public static function list(): array
    {
        $employees = Employee::with(['role.pagePermissions', 'pagePermissions', 'commissionSetting'])->orderBy('name')->get();
        $ledger = app(PartyLedgerService::class);
        $rows = $employees->map(function (Employee $e) use ($ledger) {
            $perm = self::permState($e);
            $total = (float) $e->base_salary + (float) $e->housing_allowance + (float) $e->transport_allowance + (float) $e->meal_allowance + (float) $e->phone_allowance;
            $bal = $ledger->employeeBalance($e->id);

            return [
                'e' => $e,
                'code' => $e->employee_code ?: '',
                'email' => $e->displayEmail(),
                'role' => $e->role?->name ?? '',
                'mode' => $perm['mode'],
                'pages' => $perm['pages'],
                'base' => (float) $e->base_salary,
                'total' => $total,
                'adv' => max($bal, 0.0),
                'active' => (bool) $e->is_active,
            ];
        });

        return [
            'rows' => $rows,
            'roles' => Role::orderBy('name')->pluck('name')->all(),
        ];
    }

    // ───────────────────────── نموذج الموظف ─────────────────────────

    /** حقل → قسم النموذج (لشارة الأخطاء على القسم). */
    public const FIELD_SECTION = [
        'name' => 'data', 'employee_code' => 'data', 'email' => 'data', 'password' => 'data', 'password_confirmation' => 'data', 'role_id' => 'data', 'is_active' => 'data',
        'base_salary' => 'hr', 'housing_allowance' => 'hr', 'transport_allowance' => 'hr', 'meal_allowance' => 'hr', 'phone_allowance' => 'hr',
        'gosi_enabled' => 'hr', 'gosi_employee_percent' => 'hr', 'gosi_company_percent' => 'hr', 'medical_insurance_enabled' => 'hr', 'medical_insurance_monthly_cost' => 'hr',
        'commission_enabled' => 'comm', 'commission_method' => 'comm', 'commission_invoice_percent' => 'comm', 'commission_profit_percent' => 'comm', 'commission_fixed_per_invoice' => 'comm', 'commission_gold_rate' => 'comm', 'commission_variant_rates' => 'comm',
    ];

    public static function sectionOfError(string $field): string
    {
        if (str_starts_with($field, 'workspace_access')) {
            return 'ws';
        }
        $root = explode('.', $field)[0];

        return self::FIELD_SECTION[$root] ?? 'data';
    }

    // ───────────────────────── ملف الموظف ─────────────────────────

    public static function profile(Employee $e, Request $r): array
    {
        $e->loadMissing(['role.pagePermissions', 'pagePermissions', 'commissionSetting.variantRates', 'allowedWarehouses', 'allowedCashAccounts']);
        $ledger = app(PartyLedgerService::class);
        $from = self::dateParam($r->query('from'));
        $to = self::dateParam($r->query('to'));

        $opening = $from ? $ledger->employeeBalance($e->id, null, \Carbon\Carbon::parse($from)->subDay()->toDateString()) : 0.0;
        $run = $opening;
        $debit = 0.0;
        $credit = 0.0;
        $stmt = $ledger->employeeEntries($e->id, $from, $to)->map(function ($x) use (&$run, &$debit, &$credit) {
            $run += (float) $x['debit'] - (float) $x['credit'];
            $debit += (float) $x['debit'];
            $credit += (float) $x['credit'];

            return $x + ['running' => round($run, 2)];
        });
        $balance = $ledger->employeeBalance($e->id);

        $advances = PaymentVoucher::with('cashAccount')
            ->where('payee_type', 'employee')->where('employee_payment_type', 'advance')->where('employee_id', $e->id)
            ->orderByDesc('voucher_date')->orderByDesc('id')->get();

        $commissions = CommissionEntry::with('salesInvoice:id,invoice_no,total,posted_at')->where('employee_id', $e->id)->latest('id')->get();

        $logs = ActivityLog::where('employee_id', $e->id)->latest('id');
        $recent = (clone $logs)->limit(6)->get();
        $lastLogin = ActivityLog::where('employee_id', $e->id)->where('action', 'login')->latest('id')->first();

        $perm = self::permState($e);
        $pages = app(PagePermissionService::class)->pages();
        $perTab = [];
        foreach (self::TABS as $tk => [$tl, $groups]) {
            $in = collect($pages)->filter(fn ($p) => in_array($p['group'], $groups, true));
            $perTab[$tk] = [
                'label' => $tl,
                'total' => $in->count(),
                'allowed' => $in->keys()->filter(fn ($k) => count($perm['own'][$k] ?? []) || count($perm['role'][$k] ?? []))->count(),
            ];
        }

        return compact('e', 'from', 'to', 'opening', 'stmt', 'debit', 'credit', 'balance', 'advances', 'commissions', 'recent', 'lastLogin', 'perm', 'perTab') + [
            'total' => (float) $e->base_salary + (float) $e->housing_allowance + (float) $e->transport_allowance + (float) $e->meal_allowance + (float) $e->phone_allowance,
            'commissionTotal' => round((float) $commissions->sum(fn ($c) => $c->netAmount()), 2),
            'logCount' => (clone $logs)->count(),
            'methods' => EmployeeCommissionSetting::METHODS,
            'pagesTotal' => count($pages),
        ];
    }

    private static function dateParam($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $v = str_replace('/', '-', $v);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    // ───────────────────────── مصفوفة الصلاحيات ─────────────────────────

    public static function perm(Employee $e): array
    {
        $e->loadMissing(['role.pagePermissions', 'pagePermissions', 'allowedWarehouses', 'allowedCashAccounts']);
        $svc = app(PagePermissionService::class);
        $applicable = self::applicableActions();
        $tabOf = [];
        foreach (self::TABS as $tk => [, $groups]) {
            foreach ($groups as $g) {
                $tabOf[$g] = $tk;
            }
        }
        $pages = [];
        foreach ($svc->pages() as $key => $p) {
            $pages[] = ['key' => $key, 'label' => $p['label'], 'tab' => $tabOf[$p['group']] ?? 'misc', 'acts' => $applicable[$key] ?? array_keys($svc->actions())];
        }

        $state = self::permState($e);
        // نفس منطق EmployeeAccessController::edit: الاختيار الابتدائي = صفوف الموظف نفسه فقط إن كان التقييد مفعّلًا
        $restrict = $state['configured'];
        $sel = $restrict ? $e->pagePermissions->mapWithKeys(fn ($r) => [$r->page_key => array_values((array) $r->actions)])->filter(fn ($a) => count($a))->all() : [];

        $roles = Role::with('pagePermissions')->orderBy('name')->get()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'perms' => $r->pagePermissions->mapWithKeys(fn ($x) => [$x->page_key => array_values((array) $x->actions)])->filter(fn ($a) => count($a))->all(),
        ])->values()->all();
        $others = Employee::with('pagePermissions')->where('id', '!=', $e->id)->orderBy('name')->get()->map(fn ($x) => [
            'id' => $x->id,
            'name' => $x->name,
            'perms' => $x->pagePermissions->mapWithKeys(fn ($r) => [$r->page_key => array_values((array) $r->actions)])->filter(fn ($a) => count($a))->all(),
        ])->filter(fn ($x) => count($x['perms']))->values()->all();

        return [
            'pages' => $pages,
            'tabs' => collect(self::TABS)->map(fn ($t, $k) => [$k, $t[0]])->values()->all(),
            'actions' => $svc->actions(),
            'sel' => (object) $sel,
            'restrict' => $restrict,
            'roles' => $roles,
            'others' => $others,
            'state' => $state,
            'warehouses' => Warehouse::orderBy('name')->get(),
            'cashAccounts' => CashAccount::where('is_active', true)->orderBy('name')->get(),
            'whIds' => $e->allowedWarehouses->pluck('id')->all(),
            'cbIds' => $e->allowedCashAccounts->pluck('id')->all(),
        ];
    }

    // ───────────────────────── سجل النشاط ─────────────────────────

    /** أقسام سجل النشاط ← أنواع السجلات (subject_type). */
    public static function sectionSubjects(): array
    {
        $m = fn (array $c) => array_values(array_map(fn ($x) => 'App\\Models\\'.$x, $c));

        return [
            'docs' => $m(['SalesInvoice', 'SalesReturn', 'PurchaseInvoice', 'PurchaseReturn', 'OfferVoucher', 'OfferReturn', 'Quotation', 'QuotationReturn', 'PriceQuote', 'PriceQuoteReturn', 'ReceiptVoucher', 'PaymentVoucher', 'CustomerPayout', 'CustomerPayoutPayment', 'Customer', 'Supplier']),
            'inv' => $m(['JewelryItem', 'ProductCategory', 'Warehouse', 'Stocktake', 'ProductVariantDefinition', 'VariantPrice']),
            'acl' => $m(['Employee']),
        ];
    }

    public static function activity(Request $r): array
    {
        $perPage = in_array((int) $r->query('per_page'), [20, 50, 75, 100, 150, 200], true) ? (int) $r->query('per_page') : 50;
        $filters = [
            'employee_id' => (int) $r->query('employee_id') ?: null,
            'action' => $r->query('action') ?: null,
            'subject_type' => $r->query('subject_type') ?: null,
            'section' => in_array($r->query('section'), ['docs', 'inv', 'acl', 'auth'], true) ? $r->query('section') : '',
            'date_from' => self::dateParam($r->query('date_from')),
            'date_to' => self::dateParam($r->query('date_to')),
            'search' => trim((string) $r->query('search', '')),
        ];
        $subjects = self::sectionSubjects();

        $q = ActivityLog::with('employee')
            ->when($filters['employee_id'], fn ($x) => $x->where('employee_id', $filters['employee_id']))
            ->when($filters['action'], fn ($x) => $x->where('action', $filters['action']))
            ->when($filters['subject_type'], fn ($x) => $x->where('subject_type', $filters['subject_type']))
            ->when($filters['date_from'], fn ($x) => $x->whereDate('created_at', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn ($x) => $x->whereDate('created_at', '<=', $filters['date_to']))
            ->when($filters['search'] !== '', fn ($x) => $x->where('description', 'like', '%'.$filters['search'].'%'));
        if ($filters['section'] === 'auth') {
            $q->whereIn('action', ['login', 'logout']);
        } elseif ($filters['section']) {
            $q->whereIn('subject_type', $subjects[$filters['section']]);
        }
        $logs = $q->orderByDesc('id')->paginate($perPage)->withQueryString();

        $stats = ActivityLog::query()
            ->selectRaw('employee_id, count(*) as total, sum(case when action = ? then 1 else 0 end) as logins, max(created_at) as last_at', ['login'])
            ->groupBy('employee_id')->get()->keyBy('employee_id');
        $lastLogin = ActivityLog::where('action', 'login')->selectRaw('employee_id, max(created_at) as at')->groupBy('employee_id')->pluck('at', 'employee_id');
        $employees = Employee::with('role')->orderBy('name')->get();
        $users = $employees->map(fn (Employee $e) => [
            'e' => $e,
            'total' => (int) ($stats[$e->id]->total ?? 0),
            'logins' => (int) ($stats[$e->id]->logins ?? 0),
            'last_login' => $lastLogin[$e->id] ?? null,
            'last_at' => $stats[$e->id]->last_at ?? null,
        ]);
        $all = ['total' => (int) $stats->sum('total'), 'logins' => (int) $stats->sum('logins'), 'last_at' => $stats->max('last_at')];
        $sel = $filters['employee_id'] ? $users->firstWhere('e.id', $filters['employee_id']) : null;

        return compact('logs', 'filters', 'users', 'all', 'sel', 'perPage');
    }

    /** ملخص قصير لـ properties («ما الذي تغيّر»). */
    public static function summarize($props): string
    {
        if (! is_array($props) || ! $props) {
            return '';
        }
        $s = fn ($v) => is_scalar($v) || $v === null ? (string) ($v === true ? 'نعم' : ($v === false ? 'لا' : $v)) : json_encode($v, JSON_UNESCAPED_UNICODE);
        $out = [];
        if (isset($props['old'], $props['new']) && is_array($props['old']) && is_array($props['new'])) {
            foreach ($props['new'] as $k => $v) {
                $out[] = $k.': '.$s($props['old'][$k] ?? '—').' ← '.$s($v);
            }
        } else {
            foreach ($props as $k => $v) {
                $out[] = (is_int($k) ? '' : $k.': ').$s($v);
            }
        }

        return \Illuminate\Support\Str::limit(implode(' · ', $out), 160);
    }
}
