@extends('layouts.app')

@section('title', 'الرئيسية')

@section('content')
@php
    $actionStyles = [
        'created' => ['label' => 'إنشاء', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'updated' => ['label' => 'تعديل', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'deleted' => ['label' => 'حذف', 'class' => 'bg-red-50 text-red-700 ring-red-100', 'dot' => 'bg-red-400'],
        'login' => ['label' => 'تسجيل دخول', 'class' => 'bg-sky-50 text-sky-700 ring-sky-100', 'dot' => 'bg-sky-500'],
        'logout' => ['label' => 'تسجيل خروج', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
        'excel_import' => ['label' => 'استيراد إكسل', 'class' => 'bg-purple-50 text-purple-700 ring-purple-100', 'dot' => 'bg-purple-500'],
    ];

    // الأقسام تُبنى حسب صلاحيات الموظف — لا رابط لقسم يرد 403 عند فتحه.
    $quickAccess = collect([
        ['allowed' => $can['items'], 'label' => 'المخزون', 'desc' => 'القطع والتصنيفات والمستودعات والجرد', 'icon' => 'boxes', 'route' => 'items.index', 'color' => 'bg-sky-50 text-sky-700'],
        ['allowed' => $can['sales'], 'label' => 'المبيعات', 'desc' => 'فواتير البيع وسندات الأمانة ومرتجعاتها', 'icon' => 'receipt', 'route' => 'sales-invoices.index', 'color' => 'bg-emerald-50 text-[#16856B]'],
        ['allowed' => $can['purchases'], 'label' => 'المشتريات', 'desc' => 'فواتير الشراء وسندات العرض ومرتجعاتها', 'icon' => 'shopping-cart', 'route' => 'purchase-invoices.index', 'color' => 'bg-amber-50 text-amber-700'],
        ['allowed' => $can['accounting'], 'label' => 'الحسابات', 'desc' => 'شجرة الحسابات والقيود والصناديق والتقارير المالية', 'icon' => 'landmark', 'route' => 'accounting.accounts.index', 'color' => 'bg-[#7F1D2D]/5 text-[#7F1D2D]'],
        ['allowed' => $can['parties'], 'label' => 'العملاء والموردون', 'desc' => 'إدارة الأطراف وكشوفات الحساب والأرصدة الافتتاحية', 'icon' => 'contact', 'route' => 'customers.index', 'color' => 'bg-purple-50 text-purple-700'],
        ['allowed' => $can['exhibitions'], 'label' => 'المعارض', 'desc' => 'إدارة المعارض ومبيعاتها ومصاريفها وإقفالها', 'icon' => 'building-2', 'route' => 'exhibitions.index', 'color' => 'bg-rose-50 text-rose-700'],
        ['allowed' => $can['ecommerce'], 'label' => 'المتجر الإلكتروني', 'desc' => 'الربط مع المتجر والحجوزات وعملاء الأونلاين', 'icon' => 'store', 'route' => 'ecommerce.index', 'color' => 'bg-teal-50 text-teal-700'],
        ['allowed' => $can['reports'], 'label' => 'التقارير', 'desc' => current_workspace_is_weight() ? 'تقارير الأوزان: الرصيد والمشتريات والمبيعات وسندات العرض' : 'تقارير سندات الأمانة والمبيعات والأرباح والمخزون', 'icon' => 'bar-chart-3', 'route' => current_workspace_is_weight() ? 'reports.weight-balances' : 'reports.inventory', 'color' => 'bg-indigo-50 text-indigo-700'],
        ['allowed' => $can['employees'], 'label' => 'الموظفون', 'desc' => 'إدارة حسابات الموظفين وصلاحيات الدخول', 'icon' => 'users', 'route' => 'employees.index', 'color' => 'bg-slate-100 text-slate-600'],
    ]);

    // «وزن بدون مخزون»: لا مخزون ولا مشتريات؛ المخزون = التصنيفات، والتقارير = المبيعات بالوزن.
    if (current_workspace_is_no_stock()) {
        $overrides = [
            'items.index' => ['route' => 'categories.index', 'label' => 'التصنيفات', 'desc' => 'تصنيفات الذهب وعياراتها'],
            'sales-invoices.index' => ['desc' => 'فواتير البيع ومرتجعاتها'],
            'reports.weight-balances' => ['route' => 'reports.weight-sales', 'desc' => 'المبيعات بالوزن والضريبة'],
        ];
        $quickAccess = $quickAccess->map(fn ($m) => array_merge($m, $overrides[$m['route']] ?? []))
            ->reject(fn ($m) => \App\Support\NoStockWorkspace::blocks($m['route']));
        $inventory = $activeQuotations = $activeExhibitions = $activeReservations = null;
        // اختصارات الأعمال اليومية (للبائع وصاحب عروض الأسعار): تتقدّم القائمة، وكل مربع يظهر لمن يملك صلاحية صفحته فقط.
        $quickAccess = collect([
            ['allowed' => current_employee_can_route('sales-invoices.create'), 'label' => 'فاتورة بيع جديدة', 'desc' => 'إنشاء فاتورة بيع بالوزن', 'icon' => 'receipt-text', 'route' => 'sales-invoices.create', 'color' => 'bg-emerald-50 text-[#16856B]'],
            ['allowed' => current_employee_can_route('price-quotes.create'), 'label' => 'عرض سعر جديد', 'desc' => 'إنشاء عرض سعر للعميل', 'icon' => 'file-plus-2', 'route' => 'price-quotes.create', 'color' => 'bg-amber-50 text-amber-700'],
            ['allowed' => current_employee_can_route('price-quotes.index'), 'label' => 'عروض الأسعار', 'desc' => 'عروض الأسعار وتحويلها لفواتير', 'icon' => 'file-text', 'route' => 'price-quotes.index', 'color' => 'bg-indigo-50 text-indigo-700'],
        ])->merge($quickAccess);
    }

    $quickAccess = $quickAccess->where('allowed', true)->map(fn ($module) => $module + ['url' => route($module['route'])])->values();
@endphp

<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="gem" class="h-4 w-4"></i>
                    لوحة التحكم
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ greeting_text() }}</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">نظرة سريعة على حالة المخزون والمبيعات والحسابات اليوم، {{ now()->format('Y/m/d') }}.</p>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @if ($inventory)
            <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500">قطع بالمخزون</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($inventory['in_stock_count']) }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700"><i data-lucide="boxes" class="h-4 w-4"></i></span>
            </div>
            <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500">قيمة المخزون (بالتكلفة)</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($inventory['in_stock_value'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#A8B0BB]/10 text-[#7B8491]"><i data-lucide="gem" class="h-4 w-4"></i></span>
            </div>
        @endif
        @if ($sales)
            <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500">مبيعات اليوم</p>
                    <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($sales['today_total'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B]"><i data-lucide="receipt" class="h-4 w-4"></i></span>
            </div>
            <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500">مبيعات الشهر</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($sales['month_total'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
            </div>
        @endif
        @if ($cashBalance !== null)
            <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500">رصيد الصناديق</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($cashBalance, 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="wallet" class="h-4 w-4"></i></span>
            </div>
        @endif
        @if ($parties)
            <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500">العملاء والموردون</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($parties['customers']) }} <span class="text-xs font-semibold text-slate-400">/ {{ number_format($parties['suppliers']) }}</span></p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-700"><i data-lucide="contact" class="h-4 w-4"></i></span>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @if ($activeQuotations !== null)
            <a href="{{ route('quotations.index') }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:shadow-md">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i data-lucide="shield-check" class="h-5 w-5"></i></span>
                <div>
                    <p class="text-xs font-medium text-slate-500">سندات أمانة نشطة</p>
                    <p class="mt-0.5 text-base font-extrabold text-slate-800">{{ number_format($activeQuotations) }}</p>
                </div>
            </a>
        @endif
        @if ($activeExhibitions !== null)
            <a href="{{ route('exhibitions.index') }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:shadow-md">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-700"><i data-lucide="building-2" class="h-5 w-5"></i></span>
                <div>
                    <p class="text-xs font-medium text-slate-500">معارض نشطة حاليًا</p>
                    <p class="mt-0.5 text-base font-extrabold text-slate-800">{{ number_format($activeExhibitions) }}</p>
                </div>
            </a>
        @endif
        @if ($activeReservations !== null)
            <a href="{{ route('ecommerce.index') }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:shadow-md">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700"><i data-lucide="store" class="h-5 w-5"></i></span>
                <div>
                    <p class="text-xs font-medium text-slate-500">حجوزات متجر إلكتروني نشطة</p>
                    <p class="mt-0.5 text-base font-extrabold text-slate-800">{{ number_format($activeReservations) }}</p>
                </div>
            </a>
        @endif
    </div>

    @if ($alerts->isNotEmpty())
        <section class="rounded-2xl border border-amber-200 bg-amber-50/40 p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex items-center gap-2 text-sm font-bold text-amber-800">
                <i data-lucide="triangle-alert" class="h-4 w-4"></i>
                يحتاج انتباه
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($alerts as $alert)
                    <a href="{{ $alert['url'] }}" class="flex items-center gap-3 rounded-xl border border-amber-200/70 bg-white px-3.5 py-3 transition hover:shadow-sm">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><i data-lucide="{{ $alert['icon'] }}" class="h-4 w-4"></i></span>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-800">{{ number_format($alert['count']) }}</p>
                            <p class="truncate text-[11px] font-semibold text-slate-500">{{ $alert['label'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <section class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-sm">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-[#16856B]"><i data-lucide="circle-check-big" class="h-4 w-4"></i></span>
            <p class="text-sm font-bold text-emerald-800">لا توجد عناصر تحتاج انتباهك حاليًا — كل شي على ما يرام.</p>
        </section>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="lg:col-span-2">
            <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-700">
                <i data-lucide="layout-grid" class="h-4 w-4 text-slate-400"></i>
                الوصول السريع للأقسام
            </h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($quickAccess as $module)
                    <a href="{{ $module['url'] }}" class="flex items-start gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $module['color'] }}"><i data-lucide="{{ $module['icon'] }}" class="h-5 w-5"></i></span>
                        <div class="min-w-0">
                            <p class="font-bold text-slate-800">{{ $module['label'] }}</p>
                            <p class="mt-0.5 text-[11px] leading-5 text-slate-400">{{ $module['desc'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($can['activity'])
        <section>
            <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-700">
                <i data-lucide="history" class="h-4 w-4 text-slate-400"></i>
                آخر العمليات
            </h2>
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                @forelse ($recentActivity as $log)
                    @php $st = $actionStyles[$log->action] ?? ['label' => $log->actionLabel(), 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400']; @endphp
                    <div class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 last:border-b-0">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full {{ $st['dot'] }}"></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-slate-700">{{ $log->description }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-400">{{ optional($log->employee)->name ?? 'النظام' }} · {{ $log->created_at->format('Y/m/d h:i A') }}</p>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-10 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="history" class="h-6 w-6"></i></span>
                        <p class="mt-3 text-xs font-semibold text-slate-400">لا توجد عمليات مسجّلة بعد</p>
                    </div>
                @endforelse
                @if ($recentActivity->isNotEmpty())
                    <a href="{{ route('settings.activity-log') }}" class="flex items-center justify-center gap-1.5 border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                        عرض سجل العمليات كاملًا
                        <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            </div>
        </section>
        @endif
    </div>
</div>
@endsection
