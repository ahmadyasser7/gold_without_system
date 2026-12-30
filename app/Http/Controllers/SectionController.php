<?php

namespace App\Http\Controllers;

use App\Models\AccountingJournalEntry;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Exhibition;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\PaymentVoucher;
use App\Models\PayrollRun;
use App\Models\PriceQuote;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseVoucher;
use App\Models\ReceiptVoucher;
use App\Models\Role;
use App\Models\SalesInvoice;
use App\Models\StoreReservation;
use App\Models\Stocktake;
use App\Models\Supplier;
use App\Services\EmployeeScopeService;
use App\Support\NoStockWorkspace;
use App\Support\V2DashboardData;
use Illuminate\Support\Facades\Route;

/** صفحة القسم في التصميم الجديد (V2): قائمة صفحات القسم + ملخص «اليوم» وآخر النشاط. */
class SectionController extends Controller
{
    /** وصف قصير لكل صفحة (بحسب اسم الراوت) — يظهر تحت اسم الصفحة */
    private const DESC = [
        // المبيعات
        'sales-invoices.index' => 'إصدار فواتير البيع ومتابعة السداد والترحيل',
        'sales-returns.index' => 'إرجاع بضاعة مباعة ورد قيمتها للعميل',
        'price-quotes.index' => 'عروض أسعار للعملاء وتحويلها إلى فاتورة',
        'price-quote-returns.index' => 'مرتجعات عروض الأسعار',
        'customer-reservations.index' => 'حجوزات العملاء والعربون',
        'quotations.index' => 'تسليم بضاعة أمانة للعميل دون بيع نهائي',
        'quotation-returns.index' => 'استلام بضاعة الأمانة المرتجعة من العملاء',
        // المشتريات
        'purchase-invoices.index' => 'فواتير شراء الذهب والقطع من الموردين',
        'purchase-returns.index' => 'إرجاع مشتريات إلى الموردين',
        'purchase-vouchers.index' => 'سندات الشراء وتسجيل المشتريات',
        'offer-vouchers.index' => 'سندات العروض الواردة من الموردين',
        'offer-returns.index' => 'مرتجعات سندات العروض',
        'unpaid-items.index' => 'قطع تم استلامها ولم يُسدَّد ثمنها بعد',
        'customer-payouts.index' => 'سندات صرف مستحقات العملاء عن قطعهم',
        'variant-prices.index' => 'أسعار المتغيرات المعتمدة عند الشراء',
        // المخزون
        'items.index' => 'قطع المخزون وحالتها وأسعارها',
        'categories.index' => 'تصنيفات الذهب والقطع وأعيرتها',
        'warehouses.index' => 'المستودعات وحساب إيراداتها',
        'stocktakes.index' => 'جرد القطع ومطابقتها مع المخزون',
        'weight-stocktakes.index' => 'جرد الذهب بالوزن',
        'gold-balances.index' => 'أرصدة الذهب بالوزن لكل تصنيف',
        'gold-scraps.index' => 'تسجيل إتلاف الذهب وتسوية وزنه',
        'print-cards.index' => 'طباعة بطاقات الباركود للقطع',
        'variant-definitions.index' => 'تعريف متغيرات القطع كالمقاس واللون',
        'ai-images.index' => 'سجل الصور المولّدة بالذكاء الاصطناعي',
        // العملاء والموردون
        'customers.index' => 'بيانات العملاء وأرصدتهم وكشوفهم',
        'suppliers.index' => 'بيانات الموردين وأرصدتهم وكشوفهم',
        'opening-balances.index' => 'الأرصدة الافتتاحية للعملاء والموردين',
        'customer-statement' => 'كشف حركة حساب عميل وأرصدته',
        'supplier-statement' => 'كشف حركة حساب مورد وأرصدته',
        // الحسابات
        'accounting.accounts.index' => 'شجرة الحسابات ودليلها',
        'accounting.journal-entries.index' => 'القيود اليومية المرحّلة والمسودات',
        'accounting.cash-accounts.index' => 'الصناديق والحسابات النقدية وأرصدتها',
        'accounting.receipt-vouchers.index' => 'سندات قبض المبالغ من العملاء وغيرهم',
        'accounting.payment-vouchers.index' => 'سندات صرف المبالغ للموردين وغيرهم',
        'accounting.cash-transfers.index' => 'نقل الأموال بين الصناديق',
        'accounting.expenses.index' => 'مصروفات المحل من الصندوق مع ضريبة المدخلات',
        'accounting.reports.trial-balance' => 'ميزان المراجعة بالأرصدة والحركات',
        'accounting.reports.balance-sheet' => 'قائمة المركز المالي',
        'accounting.reports.income-statement' => 'الإيرادات والمصروفات وصافي الربح',
        'accounting.reports.cash-flow' => 'التدفقات النقدية الداخلة والخارجة',
        'accounting.reports.general-ledger' => 'حركة كل حساب على حدة',
        'accounting.reports.party-balances' => 'أرصدة العملاء والموردين',
        'accounting.reports.control-report' => 'مراقبة سلامة الحسابات',
        // التقارير
        'reports.consignment' => 'متابعة بضاعة الأمانة لدى العملاء',
        'reports.purchases' => 'ملخص وتفاصيل المشتريات بحسب الفترة',
        'reports.sales-profit' => 'المبيعات وهوامش الربح بحسب الفترة',
        'reports.inventory' => 'جرد المخزون الحالي وقيمته',
        'reports.offer-vouchers' => 'متابعة سندات العروض وحالاتها',
        'reports.stock-balances' => 'أرصدة المخزون بحسب التصنيف والمستودع',
        'reports.item-movements' => 'سجل حركة القطع دخولًا وخروجًا',
        'reports.stock-turnover' => 'سرعة دوران المخزون وركوده',
        'reports.daily-closing.index' => 'إقفال الفترات الشهرية وأرصدة الصناديق',
        'reports.aging' => 'أعمار ذمم العملاء والموردين',
        'reports.exhibitions' => 'نتائج المعارض ومبيعاتها',
        'reports.commissions' => 'عمولات المبيعات لكل موظف',
        'reports.weight-balances' => 'أرصدة الذهب بالوزن وحركتها',
        'reports.weight-purchases' => 'المشتريات بالوزن بحسب الفترة',
        'reports.weight-sales' => 'المبيعات والأرباح بالوزن',
        'reports.weight-offers' => 'سندات العروض بالوزن',
        'reports.gold-weight' => 'حركة الأوزان الداخلة والخارجة',
        'reports.vat' => 'إقرار ضريبة القيمة المضافة للفترة',
        'reports.vat-sales-detail' => 'تفاصيل ضريبة المبيعات فاتورة بفاتورة',
        'reports.vat-purchases-detail' => 'تفاصيل ضريبة المشتريات فاتورة بفاتورة',
        'reports.gold-sales' => 'مبيعات الصفرية والمشغول وطرق الدفع',
        'reports.scrap' => 'الذهب المستعمل المشترى من العملاء',
        'reports.vat-return' => 'إقرار ضريبة القيمة المضافة بخانات زاتكا',
        'reports.daily-activity' => 'كل ما تم في يوم واحد',
        'reports.daily-position' => 'الموقف اليومي للصناديق والمخزون',
        'reports.walk-in-patterns' => 'رصد العملاء النقديين المتكررين',
        // الموظفون
        'employees.reports' => 'تقارير أداء الموظفين وأنشطتهم',
        'payroll-runs.index' => 'احتساب الرواتب الشهرية وترحيلها',
        'employees.index' => 'بيانات الموظفين وصلاحياتهم',
        'roles.index' => 'أدوار ثابتة تمنح الصلاحيات للموظفين',
        'employees.advances' => 'سلف الموظفين وسدادها',
        'employee-statement' => 'كشف حساب موظف بسلفه ومستحقاته',
        'settings.payroll-accounts' => 'ربط الرواتب بحسابات الشجرة',
        // المعارض والمتجر
        'exhibitions.index' => 'إدارة المعارض ومبيعاتها وبضاعتها',
        'ecommerce.index' => 'حجوزات المتجر الإلكتروني ومزامنته',
        // الإعدادات
        'settings.general' => 'بيانات الشركة والخيارات الأساسية',
        'settings.navigation' => 'إظهار وترتيب أقسام شريط التنقل',
        'settings.numbering' => 'بادئات وتسلسل أرقام المستندات',
        'settings.sales-defaults' => 'القيم الافتراضية للبيع وطرق الدفع',
        'settings.printing' => 'قوالب الطباعة وتخصيصها',
        'settings.card-types.index' => 'أنواع بطاقات القطع',
        'settings.card-designs.index' => 'تصاميم كروت القطع والباركود',
        'settings.printers.index' => 'الطابعات المعتمدة للطباعة',
        'settings.activity-log' => 'سجل عمليات المستخدمين في النظام',
        'settings.ai-image-generation' => 'إعدادات توليد صور القطع بالذكاء الاصطناعي',
        'settings.features' => 'تفعيل أو إيقاف مميزات النظام',
        'settings.backups' => 'نسخ احتياطية للبيانات واستعادتها',
        'workspaces.choose' => 'التبديل بين مساحات العمل وإدارتها',
        // أخرى
        'dashboard' => 'ملخص اليوم والاختصارات',
        'releases' => 'ما الجديد في كل إصدار',
    ];

    /** الزر الأساسي لكل قسم: [العنوان، الراوت] */
    private const PRIMARY = [
        'sales' => ['فاتورة بيع جديدة', 'sales-invoices.create'],
        'purchases' => ['فاتورة شراء جديدة', 'purchase-invoices.create'],
        'inventory' => ['جرد جديد', 'stocktakes.create'],
        'parties' => ['عميل جديد', 'customers.create'],
        'accounting_tree' => ['قيد يومي جديد', 'accounting.journal-entries.create'],
        'exhibitions' => ['معرض جديد', 'exhibitions.create'],
        'employees' => ['موظف جديد', 'employees.create'],
    ];

    public function show(string $section)
    {
        if (! ui_v2()) {
            return redirect()->route('dashboard');
        }

        $data = V2DashboardData::section($section);
        abort_if($data === null, 404);

        [$today, $recent, $counters] = match ($section) {
            'sales' => $this->sales(),
            'purchases' => $this->purchases(),
            'inventory' => $this->inventory(),
            'parties' => $this->parties(),
            'accounting_tree' => $this->accountingTree(),
            'cash' => $this->cash(),
            'exhibitions' => $this->exhibitions(),
            'employees' => $this->employees(),
            'ecommerce' => $this->ecommerce(),
            default => [[], [], []],
        };

        $pages = array_map(fn ($p) => $p + ['desc' => self::DESC[$p['route'] ?? ''] ?? ''], $data['pages']);

        $primary = self::PRIMARY[$section] ?? null;
        $primaryBtn = $primary && $this->ok($primary[1]) ? ['label' => $primary[0], 'url' => route($primary[1])] : null;

        return view('sections.show', ['section' => $data, 'pages' => $pages, 'today' => $today, 'recent' => $recent, 'primary' => $primaryBtn, 'counters' => $counters]);
    }

    /** الراوت موجود ومسموح للموظف وغير محجوب لنوع مساحة العمل. */
    private function ok(string $route): bool
    {
        return Route::has($route) && current_employee_can_route($route) && ! NoStockWorkspace::blocks($route);
    }

    private function money(float $v): string
    {
        return number_format($v, 2).' ر.س';
    }

    /** @return array{0:array,1:array,2:array} */
    private function sales(): array
    {
        $today = $recent = $counters = [];
        if (! current_employee_can_route('sales-invoices.index')) {
            return [$today, $recent, $counters];
        }
        $day = SalesInvoice::whereDate('created_at', today())->where('status', '!=', 'canceled');
        $today = [
            ['فواتير اليوم', number_format((clone $day)->count()), ''],
            ['مبيعات اليوم', $this->money((float) (clone $day)->sum('total')), 'lg'],
            ['فواتير غير مرحّلة', number_format($drafts = SalesInvoice::where('status', 'draft')->count()), 'warn'],
        ];
        if (current_employee_can_route('price-quotes.index')) {
            $today[] = ['عروض أسعار مفتوحة', number_format($openQ = PriceQuote::where('status', 'open')->count()), ''];
            $counters['price-quotes.index'] = ['n' => $openQ, 'l' => 'مفتوح'];
        }
        $counters['sales-invoices.index'] = ['n' => $drafts, 'l' => 'غير مرحّلة'];
        $recent = SalesInvoice::with('customer:id,name')->where('status', '!=', 'canceled')->latest('id')->limit(6)->get()
            ->map(fn ($i) => [
                'title' => 'فاتورة بيع '.$i->invoice_no,
                'sub' => $i->customer?->name ?: ($i->walk_in_name ?: 'عميل نقدي'),
                'value' => number_format((float) $i->total, 2),
                'date' => $i->created_at?->format('m-d'),
                'url' => route('sales-invoices.show', $i),
                'draft' => $i->status === 'draft',
            ])->all();

        return [$today, $recent, $counters];
    }

    private function purchases(): array
    {
        $today = $recent = $counters = [];
        if ($this->ok('purchase-invoices.index')) {
            $day = PurchaseInvoice::whereDate('created_at', today())->where('status', '!=', 'canceled');
            $today[] = ['فواتير شراء اليوم', number_format((clone $day)->count()), ''];
            $today[] = ['مشتريات اليوم', $this->money((float) (clone $day)->sum('total')), 'lg'];
            $today[] = ['فواتير غير مرحّلة', number_format($drafts = PurchaseInvoice::where('status', 'draft')->count()), 'warn'];
            $counters['purchase-invoices.index'] = ['n' => $drafts, 'l' => 'غير مرحّلة'];
            $recent = PurchaseInvoice::with(['customer:id,name', 'supplier:id,name'])->where('status', '!=', 'canceled')->latest('id')->limit(6)->get()
                ->map(fn ($i) => [
                    'title' => 'فاتورة شراء '.$i->invoice_no,
                    'sub' => $i->supplier?->name ?: ($i->customer?->name ?: ($i->walk_in_name ?: 'مورد نقدي')),
                    'value' => number_format((float) $i->total, 2),
                    'date' => $i->created_at?->format('m-d'),
                    'url' => route('purchase-invoices.show', $i),
                    'draft' => $i->status === 'draft',
                ])->all();
        }
        if ($this->ok('purchase-vouchers.index')) {
            $today[] = ['سندات شراء اليوم', number_format(PurchaseVoucher::whereDate('voucher_date', today())->count()), ''];
            if (! $recent) {
                $recent = PurchaseVoucher::with(['customer:id,name', 'supplier:id,name'])->latest('id')->limit(6)->get()
                    ->map(fn ($v) => [
                        'title' => 'سند شراء '.$v->voucher_no,
                        'sub' => $v->supplier?->name ?: ($v->customer?->name ?: ($v->customer_name ?: 'عميل نقدي')),
                        'value' => '',
                        'date' => $v->created_at?->format('m-d'),
                        'url' => route('purchase-vouchers.show', $v),
                        'draft' => false,
                    ])->all();
            }
        }
        if ($this->ok('offer-vouchers.index')) {
            $today[] = ['سندات عرض غير مرحّلة', number_format($n = OfferVoucher::where('status', 'draft')->count()), 'warn'];
            $counters['offer-vouchers.index'] = ['n' => $n, 'l' => 'غير مرحّلة'];
        }

        return [$today, $recent, $counters];
    }

    private function inventory(): array
    {
        $today = $recent = $counters = [];
        if ($this->ok('items.index')) {
            $today[] = ['قطع متوفرة بالمخزون', number_format(JewelryItem::where('status', 'in_stock')->count()), 'lg'];
            $today[] = ['قطع محجوزة', number_format(JewelryItem::where('status', 'reserved')->count()), ''];
            $recent = JewelryItem::latest('id')->limit(6)->get()
                ->map(fn ($i) => [
                    'title' => $i->name ?: 'قطعة '.$i->item_code,
                    'sub' => $i->item_code.' · '.(JewelryItem::STATUS_LABELS[$i->status] ?? $i->status),
                    'value' => '',
                    'date' => $i->created_at?->format('m-d'),
                    'url' => route('items.show', $i),
                    'draft' => false,
                ])->all();
        }
        if ($this->ok('stocktakes.index')) {
            $today[] = ['جرد مفتوح', number_format($n = Stocktake::where('status', 'draft')->count()), 'warn'];
            $counters['stocktakes.index'] = ['n' => $n, 'l' => 'مفتوح'];
        }

        return [$today, $recent, $counters];
    }

    private function parties(): array
    {
        $today = $recent = $counters = [];
        $rows = collect();
        $month = now()->startOfMonth();
        if ($this->ok('customers.index')) {
            $today[] = ['العملاء', number_format(Customer::count()), 'lg'];
            $today[] = ['عملاء جدد هذا الشهر', number_format(Customer::where('created_at', '>=', $month)->count()), ''];
            $rows = $rows->concat(Customer::latest('id')->limit(4)->get()->map(fn ($c) => [
                'at' => $c->created_at, 'title' => $c->name, 'sub' => 'عميل', 'url' => route('customers.show', $c),
            ]));
        }
        if ($this->ok('suppliers.index')) {
            $today[] = ['الموردون', number_format(Supplier::count()), 'lg'];
            $today[] = ['موردون جدد هذا الشهر', number_format(Supplier::where('created_at', '>=', $month)->count()), ''];
            $rows = $rows->concat(Supplier::latest('id')->limit(4)->get()->map(fn ($s) => [
                'at' => $s->created_at, 'title' => $s->name, 'sub' => 'مورد', 'url' => route('suppliers.show', $s),
            ]));
        }
        $recent = $rows->sortByDesc('at')->take(6)->map(fn ($r) => [
            'title' => $r['title'], 'sub' => $r['sub'], 'value' => '', 'date' => $r['at']?->format('m-d'), 'url' => $r['url'], 'draft' => false,
        ])->values()->all();

        return [$today, $recent, $counters];
    }

    private function accountingTree(): array
    {
        $today = $recent = $counters = [];
        if (! current_employee_can_route('accounting.journal-entries.index')) {
            return [$today, $recent, $counters];
        }
        $today[] = ['قيود اليوم', number_format(AccountingJournalEntry::whereDate('entry_date', today())->where('status', '!=', 'canceled')->count()), ''];
        $today[] = ['قيود مرحّلة هذا الشهر', number_format(AccountingJournalEntry::where('status', 'posted')->where('entry_date', '>=', now()->startOfMonth())->count()), 'lg'];
        $today[] = ['قيود مسودة', number_format($drafts = AccountingJournalEntry::where('status', 'draft')->count()), 'warn'];
        $counters['accounting.journal-entries.index'] = ['n' => $drafts, 'l' => 'مسودة'];
        $recent = AccountingJournalEntry::withSum('lines', 'debit')->where('status', '!=', 'canceled')->latest('id')->limit(6)->get()
            ->map(fn ($e) => [
                'title' => 'قيد '.$e->entry_no,
                'sub' => \Illuminate\Support\Str::limit((string) $e->description, 40) ?: 'قيد يومي',
                'value' => number_format((float) $e->lines_sum_debit, 2),
                'date' => $e->entry_date?->format('m-d'),
                'url' => route('accounting.journal-entries.show', $e),
                'draft' => $e->status === 'draft',
            ])->all();

        return [$today, $recent, $counters];
    }

    private function cash(): array
    {
        $today = $recent = $counters = [];
        $ids = app(EmployeeScopeService::class)->cashAccounts()->pluck('id');
        $rows = collect();
        if (current_employee_can_route('accounting.receipt-vouchers.index')) {
            $rc = ReceiptVoucher::whereIn('cash_account_id', $ids);
            $day = (clone $rc)->whereDate('voucher_date', today())->where('status', '!=', 'canceled');
            $today[] = ['سندات قبض اليوم', number_format((clone $day)->count()), ''];
            $today[] = ['مقبوضات اليوم', $this->money((float) (clone $day)->sum('amount')), 'lg'];
            $drafts = (clone $rc)->where('status', 'draft')->count();
            $counters['accounting.receipt-vouchers.index'] = ['n' => $drafts, 'l' => 'غير مرحّلة'];
            $rows = $rows->concat((clone $rc)->where('status', '!=', 'canceled')->latest('id')->limit(5)->get()->map(fn ($v) => [
                'at' => $v->created_at, 'title' => 'سند قبض '.$v->voucher_no, 'sub' => $v->payer_name ?: 'مقبوضات',
                'value' => number_format((float) $v->amount, 2), 'url' => route('accounting.receipt-vouchers.show', $v), 'draft' => $v->status === 'draft',
            ]));
        }
        if (current_employee_can_route('accounting.payment-vouchers.index')) {
            $pv = PaymentVoucher::whereIn('cash_account_id', $ids);
            $day = (clone $pv)->whereDate('voucher_date', today())->where('status', '!=', 'canceled');
            $today[] = ['سندات صرف اليوم', number_format((clone $day)->count()), ''];
            $today[] = ['مصروفات اليوم', $this->money((float) (clone $day)->sum('amount')), 'lg'];
            $drafts = (clone $pv)->where('status', 'draft')->count();
            $counters['accounting.payment-vouchers.index'] = ['n' => $drafts, 'l' => 'غير مرحّلة'];
            $rows = $rows->concat((clone $pv)->where('status', '!=', 'canceled')->latest('id')->limit(5)->get()->map(fn ($v) => [
                'at' => $v->created_at, 'title' => 'سند صرف '.$v->voucher_no, 'sub' => $v->payee_name ?: 'مصروفات',
                'value' => number_format((float) $v->amount, 2), 'url' => route('accounting.payment-vouchers.show', $v), 'draft' => $v->status === 'draft',
            ]));
        }
        $recent = $rows->sortByDesc('at')->take(6)->map(fn ($r) => [
            'title' => $r['title'], 'sub' => $r['sub'], 'value' => $r['value'], 'date' => $r['at']?->format('m-d'), 'url' => $r['url'], 'draft' => $r['draft'],
        ])->values()->all();

        return [$today, $recent, $counters];
    }

    private function exhibitions(): array
    {
        $today = $recent = $counters = [];
        if (! $this->ok('exhibitions.index')) {
            return [$today, $recent, $counters];
        }
        $today[] = ['معارض نشطة', number_format($active = Exhibition::where('status', 'active')->count()), 'lg'];
        $today[] = ['معارض قيد الإعداد', number_format(Exhibition::where('status', 'draft')->count()), ''];
        $today[] = ['معارض مُقفلة', number_format(Exhibition::where('status', 'closed')->count()), ''];
        $counters['exhibitions.index'] = ['n' => $active, 'l' => 'نشط'];
        $recent = Exhibition::latest('id')->limit(6)->get()->map(fn ($e) => [
            'title' => $e->name,
            'sub' => trim(($e->city ?: '').' · '.$e->statusLabel(), ' ·'),
            'value' => '',
            'date' => $e->start_date?->format('m-d'),
            'url' => route('exhibitions.show', $e),
            'draft' => $e->status === 'draft',
        ])->all();

        return [$today, $recent, $counters];
    }

    private function employees(): array
    {
        $today = $recent = $counters = [];
        if (! current_employee_can_route('employees.index')) {
            return [$today, $recent, $counters];
        }
        $today[] = ['موظفون على رأس العمل', number_format(Employee::where('is_active', true)->count()), 'lg'];
        $today[] = ['موظفون موقوفون', number_format(Employee::where('is_active', false)->count()), ''];
        if (current_employee_can_route('roles.index')) {
            $today[] = ['الأدوار', number_format(Role::count()), ''];
        }
        if (current_employee_can_route('payroll-runs.index')) {
            $drafts = PayrollRun::where('status', 'draft')->count();
            $counters['payroll-runs.index'] = ['n' => $drafts, 'l' => 'مسودة'];
            $recent = PayrollRun::latest('id')->limit(6)->get()->map(fn ($r) => [
                'title' => 'مسير رواتب '.$r->period_start?->format('Y-m'),
                'sub' => $r->status === 'draft' ? 'مسودة' : 'مرحّل',
                'value' => '',
                'date' => $r->created_at?->format('m-d'),
                'url' => route('payroll-runs.show', $r),
                'draft' => $r->status === 'draft',
            ])->all();
        }

        return [$today, $recent, $counters];
    }

    private function ecommerce(): array
    {
        $today = $recent = $counters = [];
        if (! $this->ok('ecommerce.index')) {
            return [$today, $recent, $counters];
        }
        $today[] = ['حجوزات نشطة', number_format($n = StoreReservation::where('status', 'active')->count()), 'lg'];
        $today[] = ['حجوزات اليوم', number_format(StoreReservation::whereDate('created_at', today())->count()), ''];
        $counters['ecommerce.index'] = ['n' => $n, 'l' => 'نشطة'];
        $recent = StoreReservation::with('customer:id,name')->latest('id')->limit(6)->get()->map(fn ($r) => [
            'title' => 'حجز '.$r->reservation_no,
            'sub' => $r->customer?->name ?: 'عميل المتجر',
            'value' => number_format((float) $r->total, 2),
            'date' => $r->created_at?->format('m-d'),
            'url' => route('ecommerce.index'),
            'draft' => false,
        ])->all();

        return [$today, $recent, $counters];
    }
}
