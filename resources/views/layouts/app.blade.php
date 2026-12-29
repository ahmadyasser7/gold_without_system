<!DOCTYPE html>
@php
    // حدود السنة المالية لاختصار «السنة المالية» بمنتقي التواريخ (resources/js/date-picker.js)
    $dpFiscal = \App\Support\DatePickerContext::fiscalRange();
@endphp
<html lang="ar" dir="rtl" @if($dpFiscal) data-dp-fiscal="{{ $dpFiscal }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'لوحة التحكم') — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F8FA] pt-[66px] font-sans text-[#1F2937] antialiased xl:pt-[120px] print:bg-white print:pt-0">

    {{-- شريط تقدّم التنقّل بين الصفحات — يبدأ فورًا عند النقر على أي رابط/إرسال فورم داخلي، ويكتمل
        وقت انتهاء تحميل الصفحة الجديدة. تفاصيل السلوك والمنطق بـ resources/js/app.js (bindPageProgress). --}}
    <div id="page-progress" class="fixed inset-x-0 top-0 z-[1000] h-[3px] origin-right scale-x-0 bg-gradient-to-l from-[#A8B0BB] to-[#E8EBEF] opacity-0 print:hidden"></div>

    {{-- جولة التعريف بالميزات — زر عائم واحد + overlay/spotlight، يظهر فقط لو الصفحة الحالية
        سجّلت خطوات onboarding عبر @push('onboarding-steps'). التفاصيل بـ
        resources/views/components/onboarding-tour.blade.php و resources/js/onboarding.js. --}}
    <x-onboarding-tour />

    <header class="fixed inset-x-0 top-0 z-[900] border-b border-slate-200 bg-white shadow-[0_2px_10px_rgba(0,0,0,.03)] print:hidden">
        {{-- الصف الأول: الشعار + البحث + الإجراءات --}}
        <div class="flex h-[66px] items-center gap-4 border-b border-slate-100 px-4 md:px-7">
            <button type="button" data-mobile-nav-toggle aria-label="فتح قائمة التنقّل" aria-expanded="false"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 xl:hidden">
                <i data-lucide="menu" class="h-[18px] w-[18px]"></i>
            </button>

            <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2.5">
                <span class="flex h-[38px] w-[38px] items-center justify-center rounded-[11px]"
                    style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
                    <i data-lucide="gem" class="h-[18px] w-[18px] text-[#A8B0BB]"></i>
                </span>
                <span class="hidden text-[0.95rem] font-extrabold text-[#7F1D2D] sm:inline">{{ config('app.name') }}</span>
            </a>

            @if ($workspaceList->isNotEmpty())
                <div class="tb-dropdown relative hidden shrink-0 sm:block">
                    <button type="button" data-dd-toggle
                        class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-100">
                        <i data-lucide="{{ $workspaceList->firstWhere('id', $currentWorkspaceId)?->isMain() ? 'layout-dashboard' : 'layout-grid' }}" class="h-4 w-4 text-slate-400"></i>
                        <span class="max-w-[140px] truncate">{{ $workspaceList->firstWhere('id', $currentWorkspaceId)?->name ?? 'مساحة العمل' }}</span>
                        <i data-lucide="chevron-down" class="tb-nav-arrow h-3.5 w-3.5 text-slate-400"></i>
                    </button>

                    <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                        <div class="border-b border-slate-100 px-3 py-2 text-xs font-bold text-slate-500">مساحات العمل</div>
                        @foreach ($workspaceList as $workspace)
                            <form method="POST" action="{{ route('workspaces.switch') }}">
                                @csrf
                                <input type="hidden" name="workspace_id" value="{{ $workspace->id }}">
                                <button type="submit" class="tb-dd-link flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm {{ $workspace->id === $currentWorkspaceId ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                                    <i data-lucide="{{ $workspace->isMain() ? 'layout-dashboard' : 'layout-grid' }}" class="h-4 w-4 {{ $workspace->isMain() ? 'text-[#14213D]' : '' }}"></i>
                                    <span class="truncate">{{ $workspace->name }}</span>
                                    @if ($workspace->isMain())
                                        <span class="shrink-0 rounded-full bg-[#14213D]/10 px-1.5 py-0.5 text-[10px] font-bold text-[#14213D]">رئيسية</span>
                                    @endif
                                    @if ($workspace->id === $currentWorkspaceId)
                                        <i data-lucide="check" class="mr-auto h-3.5 w-3.5"></i>
                                    @endif
                                </button>
                            </form>
                        @endforeach
                        @if (can_create_workspaces())
                        <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                            <a href="{{ route('workspaces.choose') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                                <i data-lucide="plus" class="h-4 w-4"></i>
                                إنشاء مساحة عمل جديدة
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <a href="{{ route('releases') }}" title="سجل الإصدارات"
                class="hidden shrink-0 items-center rounded-md border border-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-400 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D] sm:inline-flex">
                v{{ \App\Support\ReleaseNotes::current() }}
            </a>

            <div class="hidden flex-1 md:block">
                <button type="button" data-open-quick-search
                    class="relative mx-auto flex w-full max-w-md items-center rounded-xl border-none bg-slate-100 py-2 pe-9 ps-9 text-right text-sm text-slate-500 transition hover:bg-slate-200/70">
                    <i data-lucide="search" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <span class="flex-1 truncate">بحث سريع...</span>
                    <kbd class="pointer-events-none rounded-md border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-400">/</kbd>
                </button>
            </div>

            <div class="mr-auto flex items-center gap-2">
                <div class="tb-dropdown relative">
                    <button type="button" data-dd-toggle title="الإشعارات"
                        class="relative flex h-10 w-10 items-center justify-center rounded-[10px] border {{ $headerAlerts->isNotEmpty() ? 'border-[#A8B0BB] bg-[#A8B0BB]/10 text-[#7F1D2D]' : 'border-slate-200 bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
                        <i data-lucide="bell" class="h-[18px] w-[18px]"></i>
                        @if ($headerAlerts->isNotEmpty())
                            <span class="absolute -left-1 -top-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $headerAlerts->sum('count') }}</span>
                        @endif
                    </button>

                    <div class="tb-dd-menu w-80 origin-top-left rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                        <div class="border-b border-slate-100 px-3 py-2 text-xs font-bold text-slate-500">التنبيهات</div>
                        @forelse ($headerAlerts as $alert)
                            <a href="{{ $alert['url'] }}" class="tb-dd-link flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                    <i data-lucide="{{ $alert['icon'] }}" class="h-4 w-4"></i>
                                </span>
                                <span class="min-w-0 flex-1 truncate text-xs font-semibold text-slate-700">{{ $alert['label'] }}</span>
                                <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700">{{ $alert['count'] }}</span>
                            </a>
                        @empty
                            <div class="px-3 py-6 text-center text-xs text-slate-400">لا توجد تنبيهات حاليًا</div>
                        @endforelse
                    </div>
                </div>

                @php
                    $currentWorkspace = $workspaceList->firstWhere('id', $currentWorkspaceId);
                    $isMainWorkspace = $currentWorkspace?->isMain();
                    $settingsActive = $isMainWorkspace
                        ? request()->routeIs('dashboard', 'main.*', 'workspaces.choose', 'settings.printing', 'print-templates.*')
                        : request()->routeIs('settings.*') && ! request()->routeIs('settings.payroll-accounts');
                @endphp
                @php $gearVisible = (bool) current_employee()?->is_admin || collect(['dashboard', 'main.accounting.chart', 'main.employees.reports', 'main.reports.index', 'main.shops.index', 'settings.activity-log', 'settings.ai-image-generation', 'settings.backups', 'settings.card-designs.index', 'settings.card-types.index', 'settings.features', 'settings.general', 'settings.navigation', 'settings.numbering', 'settings.printers.index', 'settings.printing', 'settings.sales-defaults', 'settings.zatca', 'workspaces.choose'])->contains(fn ($r) => current_employee_can_route($r) && ! in_array($r, ['dashboard']));  @endphp
                @if ($gearVisible)
                <div class="tb-dropdown relative">
                    <button type="button" data-dd-toggle title="{{ $isMainWorkspace ? 'إعدادات الإدارة العامة' : 'الإعدادات' }}"
                        class="flex h-10 w-10 items-center justify-center rounded-[10px] border {{ $settingsActive ? 'border-[#A8B0BB] bg-[#A8B0BB]/10 text-[#7F1D2D]' : 'border-slate-200 bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
                        <i data-lucide="settings" class="h-[18px] w-[18px]"></i>
                    </button>

                    <div class="tb-dd-menu w-60 origin-top-left rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                        @if ($isMainWorkspace)
                            <div class="border-b border-slate-100 px-3 py-2 text-xs font-bold text-slate-500">إعدادات الإدارة العامة</div>
                            <a href="{{ route('dashboard') }}" class="tb-dd-link mt-1 flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('dashboard') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="layout-dashboard" class="h-4 w-4"></i> لوحة الإدارة العامة</a>
                            @if (current_employee_can_route('main.accounting.chart'))
                            <a href="{{ route('main.accounting.chart') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('main.accounting.chart') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="list-tree" class="h-4 w-4"></i> شجرة الحسابات المجمعة</a>
                            @endif
                            @if (current_employee_can_route('main.reports.index'))
                            <a href="{{ route('main.reports.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('main.reports.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="git-branch" class="h-4 w-4"></i> تقارير الفروع</a>
                            @endif
                            @if (current_employee_can_route('main.shops.index'))
                            <a href="{{ route('main.shops.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('main.shops.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="store" class="h-4 w-4"></i> المحلات والأفرع</a>
                            @endif
                            @if (current_employee_can_route('main.employees.reports'))
                            <a href="{{ route('main.employees.reports') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('main.employees.reports', 'main.employees.reports.print') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="users-round" class="h-4 w-4"></i> تقارير الموظفين</a>
                            @endif
                            <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                            @if (current_employee_can_route('settings.printing'))
                            <a href="{{ route('settings.printing') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.printing', 'print-templates.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="printer" class="h-4 w-4"></i> تخصيص الطباعة</a>
                            @endif
                            <a href="{{ route('workspaces.choose') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('workspaces.choose') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="building-2" class="h-4 w-4"></i> إدارة مساحات العمل</a>
                        @else
                            @if (current_employee_can_route('settings.general'))
                            <a href="{{ route('settings.general') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.general') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="building-2" class="h-4 w-4"></i> الإعدادات العامة</a>
                            @endif
                            @if (current_employee_can_route('settings.navigation'))
                            <a href="{{ route('settings.navigation') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.navigation') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="list" class="h-4 w-4"></i> ترتيب شريط التنقل</a>
                            @endif
                            @if (current_employee_can_route('settings.numbering'))
                            <a href="{{ route('settings.numbering') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.numbering') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="hash" class="h-4 w-4"></i> ترقيم المستندات</a>
                            @endif
                            @if (current_employee_can_route('settings.sales-defaults'))
                            <a href="{{ route('settings.sales-defaults') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.sales-defaults*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet-cards" class="h-4 w-4"></i> افتراضيات البيع والدفع</a>
                            @endif
                            @if (current_employee_can_route('settings.printing'))
                            <a href="{{ route('settings.printing') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.printing') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="printer" class="h-4 w-4"></i> تخصيص الطباعة</a>
                            @endif
                            @if (zatca_settings_allowed() && current_employee()?->is_admin && current_employee_can_route('settings.zatca'))
                            <a href="{{ route('settings.zatca') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.zatca*', 'reports.zatca*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> الربط مع زاتكا</a>
                            @endif
                            @if (current_employee_can_route('settings.card-types.index'))
                            <a href="{{ route('settings.card-types.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.card-types.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="credit-card" class="h-4 w-4"></i> أنواع البطاقات</a>
                            @endif
                            @if (current_employee_can_route('settings.card-designs.index'))
                            <a href="{{ route('settings.card-designs.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.card-designs.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="layout-template" class="h-4 w-4"></i> تصميم كروت القطع</a>
                            @endif
                            @if (current_employee_can_route('settings.printers.index'))
                            <a href="{{ route('settings.printers.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.printers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="printer" class="h-4 w-4"></i> الطابعات</a>
                            @endif
                            <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                            @if (current_employee_can_route('settings.activity-log'))
                            <a href="{{ route('settings.activity-log') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.activity-log') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="history" class="h-4 w-4"></i> سجل العمليات</a>
                            @endif
                            <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                            @if (current_employee_can_route('settings.ai-image-generation'))
                            <a href="{{ route('settings.ai-image-generation') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.ai-image-generation') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="sparkles" class="h-4 w-4"></i> توليد الصور بالذكاء الاصطناعي</a>
                            @endif
                            @if (current_employee()?->is_admin)
                                <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                                @if (current_employee_can_route('settings.features'))
                                <a href="{{ route('settings.features') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.features*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i> المميزات</a>
                                @endif
                                @if (current_workspace())
                                <a href="{{ route('settings.modules') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.modules*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="layers" class="h-4 w-4"></i> الوحدات</a>
                                @endif
                                @if (current_employee_can_route('settings.backups'))
                                <a href="{{ route('settings.backups') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.backups*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="database" class="h-4 w-4"></i> النسخ الاحتياطي</a>
                                @endif
                            @endif
                        @endif
                    </div>
                </div>
                @endif

                <div class="tb-dropdown relative">
                    <button type="button" data-dd-toggle
                        class="flex items-center gap-2 rounded-[10px] px-2 py-1.5 hover:bg-slate-50">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 text-xs font-bold text-[#7F1D2D]"
                            style="border-color:#A8B0BB; background:#f1f5f9;">
                            {{ mb_substr(current_workspace()?->name ?? current_employee()?->name ?? auth()->user()->name, 0, 1) }}
                        </span>
                        <span class="hidden text-right sm:block">
                            <span class="block text-sm font-bold text-[#7F1D2D]">{{ workspace_display_name() }}</span>
                            <span class="block text-xs text-slate-500">{{ current_employee()?->email ?? auth()->user()->email }}</span>
                        </span>
                        <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4 text-slate-400"></i>
                    </button>

                    <div class="tb-dd-menu w-56 origin-top-left rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                        <div class="border-b border-slate-100 px-3 py-2 text-xs text-slate-400">مسجّل دخول كـ {{ auth()->user()->email }}</div>
                        <a href="{{ route('subscription.index') }}" class="tb-dd-link mt-1 flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('subscription.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> الاشتراك</a>
                        <form method="POST" action="{{ route('logout') }}" class="mt-1">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                <i data-lucide="log-out" class="h-4 w-4"></i> تسجيل الخروج
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- الصف الثاني: قوائم التنقل — مخفي تحت xl (1280px)، القائمة البديلة أسفل هذا الملف --}}
        @if ($workspaceList->firstWhere('id', $currentWorkspaceId)?->isMain())
            <nav id="mainNav" class="hidden h-[54px] items-center gap-1 overflow-x-auto px-4 md:px-7 xl:flex">
                <a href="{{ route('dashboard') }}"
                    class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="layout-dashboard" class="h-[17px] w-[17px]"></i>
                    <span>الإدارة العامة</span>
                </a>
                <a href="{{ route('main.accounting.chart') }}"
                    class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('main.accounting.chart') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="list-tree" class="h-[17px] w-[17px]"></i>
                    <span>شجرة الحسابات المجمعة</span>
                </a>
                <a href="{{ route('main.reports.index') }}"
                    class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('main.reports.*') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="git-branch" class="h-[17px] w-[17px]"></i>
                    <span>تقارير الفروع</span>
                </a>
                <a href="{{ route('main.shops.index') }}"
                    class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('main.shops.*') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="store" class="h-[17px] w-[17px]"></i>
                    <span>المحلات والأفرع</span>
                </a>
                <a href="{{ route('main.employees.reports') }}"
                    class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('main.employees.reports', 'main.employees.reports.print') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="users-round" class="h-[17px] w-[17px]"></i>
                    <span>تقارير الموظفين</span>
                </a>
            </nav>

            <div id="mobileNavPanel" class="mobile-nav-panel absolute inset-x-0 top-full z-[890] max-h-[calc(100vh-66px)] overflow-y-auto border-b border-slate-200 bg-white p-3 shadow-[0_18px_44px_rgba(0,0,0,.14)]">
                <a href="{{ route('dashboard') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('dashboard') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                    الإدارة العامة
                </a>
                <a href="{{ route('main.accounting.chart') }}"
                    class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('main.accounting.chart') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i data-lucide="list-tree" class="h-4 w-4"></i>
                    شجرة الحسابات المجمعة
                </a>
                <a href="{{ route('main.reports.index') }}"
                    class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('main.reports.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i data-lucide="git-branch" class="h-4 w-4"></i>
                    تقارير الفروع
                </a>
                <a href="{{ route('main.shops.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('main.shops.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i data-lucide="store" class="h-4 w-4"></i>
                    المحلات والأفرع
                </a>
                <a href="{{ route('main.employees.reports') }}"
                    class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('main.employees.reports', 'main.employees.reports.print') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i data-lucide="users-round" class="h-4 w-4"></i>
                    تقارير الموظفين
                </a>
            </div>
        @else
            @include('layouts.partials.custom-navigation', ['navigationGroups' => $navigationGroups])
        @endif

        @if (false)
        <nav id="legacyMainNav" class="hidden h-[54px] items-center gap-1 overflow-x-auto px-4 md:px-7 xl:flex">
            <a href="{{ route('dashboard') }}" title="الرئيسية"
                class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                <i data-lucide="layout-grid" class="h-[17px] w-[17px]"></i>
                <span>الرئيسية</span>
            </a>

            @php
                $partiesActive = request()->routeIs('customers.*', 'suppliers.*', 'opening-balances.*', 'customer-statement', 'customer-statement.items', 'supplier-statement', 'supplier-statement.items');
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="العملاء والموردون"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $partiesActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="contact" class="h-[17px] w-[17px]"></i>
                    <span>العملاء والموردون</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('customers.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('customers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="user" class="h-4 w-4"></i> العملاء</a>
                    <a href="{{ route('suppliers.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('suppliers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="truck" class="h-4 w-4"></i> الموردون</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('opening-balances.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('opening-balances.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> الرصيد الافتتاحي</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('customer-statement') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('customer-statement') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف حساب عميل</a>
                    <a href="{{ route('supplier-statement') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('supplier-statement', 'supplier-statement.items') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف حساب مورد</a>
                </div>
            </div>

            @php
                $inventoryActive = request()->routeIs('categories.*', 'warehouses.*', 'variant-definitions.*', 'items.*', 'stocktakes.*');
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="المخزون"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $inventoryActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="boxes" class="h-[17px] w-[17px]"></i>
                    <span>المخزون</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('items.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('items.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="gem" class="h-4 w-4"></i> القطع</a>
                    <a href="{{ route('stocktakes.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('stocktakes.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="clipboard-check" class="h-4 w-4"></i> الجرد</a>
                    <a href="{{ route('print-cards.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('print-cards.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="printer" class="h-4 w-4"></i> طباعة باركود</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('categories.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('categories.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="tag" class="h-4 w-4"></i> التصنيفات</a>
                    <a href="{{ route('warehouses.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('warehouses.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="warehouse" class="h-4 w-4"></i> المستودعات</a>
                    <a href="{{ route('variant-definitions.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('variant-definitions.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i> تعريفات المتغيرات</a>
                    <a href="{{ route('ai-images.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('ai-images.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="sparkles" class="h-4 w-4"></i> سجل توليد الصور بالذكاء الاصطناعي</a>
                </div>
            </div>

            @php
                $purchasesActive = request()->routeIs('purchase-invoices.*', 'purchase-returns.*', 'offer-vouchers.*', 'offer-returns.*', 'unpaid-items.*', 'customer-payouts.*', 'variant-prices.*');
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="المشتريات"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $purchasesActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="shopping-cart" class="h-[17px] w-[17px]"></i>
                    <span>المشتريات</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('purchase-invoices.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('purchase-invoices.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shopping-cart" class="h-4 w-4"></i> فواتير الشراء</a>
                    <a href="{{ route('purchase-returns.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('purchase-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات الشراء</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('offer-vouchers.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('offer-vouchers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="gift" class="h-4 w-4"></i> سندات العرض</a>
                    <a href="{{ route('offer-returns.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('offer-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات سندات العرض</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('unpaid-items.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('unpaid-items.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="hand-coins" class="h-4 w-4"></i> قطع مستحقة الدفع</a>
                    <a href="{{ route('customer-payouts.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('customer-payouts.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="banknote" class="h-4 w-4"></i> سندات صرف العملاء</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('variant-prices.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('variant-prices.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="coins" class="h-4 w-4"></i> أسعار المتغيرات</a>
                </div>
            </div>

            @php
                $salesActive = request()->routeIs('quotations.*', 'quotation-returns.*', 'customer-reservations.*', 'sales-invoices.*', 'sales-returns.*');
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="المبيعات"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $salesActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="receipt" class="h-[17px] w-[17px]"></i>
                    <span>المبيعات</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('sales-invoices.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('sales-invoices.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> فواتير البيع</a>
                    <a href="{{ route('sales-returns.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('sales-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات البيع</a>
                    <a href="{{ route('customer-reservations.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('customer-reservations.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="calendar-days" class="h-4 w-4"></i> حجوزات العربون</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('quotations.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('quotations.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> سندات الأمانة</a>
                    <a href="{{ route('quotation-returns.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('quotation-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات سند الأمانة</a>
                </div>
            </div>

            <a href="{{ route('exhibitions.index') }}" title="المعارض"
                class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('exhibitions.*', 'exhibition-sales.*', 'exhibition-returns.*', 'exhibition-suppliers.*') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                <i data-lucide="building-2" class="h-[17px] w-[17px]"></i>
                <span>المعارض</span>
            </a>

            <a href="{{ route('ecommerce.index') }}" title="المتجر الإلكتروني"
                class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('ecommerce.*') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                <i data-lucide="store" class="h-[17px] w-[17px]"></i>
                <span>المتجر الإلكتروني</span>
            </a>

            @php
                $accountingTreeRoutes = ['accounting.accounts.*', 'accounting.journal-entries.*', 'accounting.reports.trial-balance', 'accounting.reports.balance-sheet', 'accounting.reports.income-statement', 'accounting.reports.general-ledger', 'accounting.reports.party-balances', 'accounting.reports.control-report'];
                $accountingTreeActive = request()->routeIs(...$accountingTreeRoutes);
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="شجرة ودفتر المحاسبة"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $accountingTreeActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="list-tree" class="h-[17px] w-[17px]"></i>
                    <span>شجرة ودفتر المحاسبة</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('accounting.accounts.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.accounts.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="list-tree" class="h-4 w-4"></i> شجرة الحسابات</a>
                    <a href="{{ route('accounting.journal-entries.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.journal-entries.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="book-text" class="h-4 w-4"></i> القيود اليومية</a>
                    <a href="{{ route('accounting.reports.trial-balance') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.reports.trial-balance') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="scale" class="h-4 w-4"></i> ميزان المراجعة</a>
                    <a href="{{ route('accounting.reports.balance-sheet') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.reports.balance-sheet') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="landmark" class="h-4 w-4"></i> الميزانية العمومية</a>
                    <a href="{{ route('accounting.reports.income-statement') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.reports.income-statement') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="trending-up" class="h-4 w-4"></i> قائمة الدخل</a>
                    <a href="{{ route('accounting.reports.general-ledger') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.reports.general-ledger') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="book-open" class="h-4 w-4"></i> دفتر الأستاذ</a>
                    <a href="{{ route('accounting.reports.party-balances') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.reports.party-balances') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="users-round" class="h-4 w-4"></i> أرصدة الأطراف</a>
                    <a href="{{ route('accounting.reports.control-report') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.reports.control-report') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> تقرير مراقبة الحسابات</a>
                </div>
            </div>

            @php
                $accountingActive = request()->routeIs('accounting.cash-accounts.*', 'accounting.receipt-vouchers.*', 'accounting.payment-vouchers.*', 'accounting.cash-transfers.*');
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="الحسابات"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $accountingActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="landmark" class="h-[17px] w-[17px]"></i>
                    <span>الحسابات</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('accounting.cash-accounts.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.cash-accounts.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> الصناديق</a>
                    <a href="{{ route('accounting.receipt-vouchers.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.receipt-vouchers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="arrow-down-to-line" class="h-4 w-4"></i> سندات القبض</a>
                    <a href="{{ route('accounting.payment-vouchers.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.payment-vouchers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="arrow-up-from-line" class="h-4 w-4"></i> سندات الصرف</a>
                    <a href="{{ route('accounting.cash-transfers.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('accounting.cash-transfers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="arrow-left-right" class="h-4 w-4"></i> التحويل بين الصناديق</a>
                </div>
            </div>

            <a href="{{ route('assets.index') }}" title="الأصول"
                class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('assets.*') ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                <i data-lucide="briefcase" class="h-[17px] w-[17px]"></i>
                <span>الأصول</span>
            </a>

            @php
                $reportsActive = request()->routeIs('reports.*');
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="التقارير"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $reportsActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="bar-chart-3" class="h-[17px] w-[17px]"></i>
                    <span>التقارير</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('reports.consignment') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.consignment') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="clipboard-list" class="h-4 w-4"></i> تقرير سندات الأمانة</a>
                    <a href="{{ route('reports.purchases') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.purchases') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shopping-cart" class="h-4 w-4"></i> تقرير المشتريات</a>
                    <a href="{{ route('reports.sales-profit') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.sales-profit') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="trending-up" class="h-4 w-4"></i> تقرير المبيعات والأرباح</a>
                    <a href="{{ route('reports.inventory') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.inventory') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="boxes" class="h-4 w-4"></i> تقرير المخزون</a>
                    <a href="{{ route('reports.offer-vouchers') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.offer-vouchers') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="gift" class="h-4 w-4"></i> تقرير سندات العرض</a>
                    <a href="{{ route('reports.daily-closing.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.daily-closing.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="lock" class="h-4 w-4"></i> الإقفال الشهري</a>
                    <a href="{{ route('reports.aging') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.aging') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="hourglass" class="h-4 w-4"></i> تقرير أعمار الديون</a>
                    <a href="{{ route('reports.exhibitions') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.exhibitions') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="building-2" class="h-4 w-4"></i> تقرير المعارض</a>
                    <a href="{{ route('reports.commissions') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.commissions') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="badge-percent" class="h-4 w-4"></i> تقرير عمولات المبيعات</a>
                    <a href="{{ route('reports.gold-weight') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.gold-weight') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="scale" class="h-4 w-4"></i> تقرير حركة الوزن</a>
                    <a href="{{ route('reports.vat') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.vat') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="percent" class="h-4 w-4"></i> تقرير ضريبة القيمة المضافة</a>
                    <a href="{{ route('reports.vat-sales-detail') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.vat-sales-detail') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف ضريبة المبيعات التفصيلي</a>
                    <a href="{{ route('reports.vat-purchases-detail') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.vat-purchases-detail') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shopping-cart" class="h-4 w-4"></i> كشف ضريبة المشتريات التفصيلي</a>
                    <a href="{{ route('reports.daily-activity') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.daily-activity') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="calendar-days" class="h-4 w-4"></i> تقرير اليوم</a>
                    <a href="{{ route('reports.daily-position') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('reports.daily-position') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="chart-no-axes-combined" class="h-4 w-4"></i> تقرير الموقف اليومي</a>
                </div>
            </div>

            @php
                $employeesActive = request()->routeIs('employees.*') || request()->routeIs('employee-statement*') || request()->routeIs('payroll-runs.*') || request()->routeIs('settings.payroll-accounts') || request()->routeIs('roles.*') || request()->routeIs('employees.reports');
            @endphp
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="الموظفون"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $employeesActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]' }}">
                    <i data-lucide="users" class="h-[17px] w-[17px]"></i>
                    <span>الموظفون</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4"></i>
                </button>

                <div class="tb-dd-menu w-64 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    <a href="{{ route('employees.reports') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('employees.reports') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="users-round" class="h-4 w-4"></i> تقارير الموظفين</a>
                    <a href="{{ route('payroll-runs.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('payroll-runs.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> مسيرات الرواتب</a>
                    <a href="{{ route('employees.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('employees.*') && ! request()->routeIs('employees.advances', 'employees.reports') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="users" class="h-4 w-4"></i> الموظفون</a>
                    <a href="{{ route('roles.index') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('roles.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> الأدوار والصلاحيات</a>
                    <a href="{{ route('employees.advances') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('employees.advances') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="hand-coins" class="h-4 w-4"></i> السلف</a>
                    <a href="{{ route('employee-statement') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('employee-statement*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف حساب الموظف</a>
                    <div class="tb-dd-sep my-1 border-t border-slate-100"></div>
                    <a href="{{ route('settings.payroll-accounts') }}" class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ request()->routeIs('settings.payroll-accounts') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> حسابات الرواتب</a>
                </div>
            </div>
        </nav>

        {{-- لوحة تنقّل الجوال/التابلت — تظهر بديلة للصف الثاني تحت xl (1280px)، قائمة مسطّحة بدون طي متداخل --}}
        @php
            $mn = 'tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm';
            $mnHead = 'px-2 pb-1.5 pt-4 text-[11px] font-bold uppercase tracking-wide text-slate-400';
        @endphp
        <div id="legacyMobileNavPanel" class="mobile-nav-panel absolute inset-x-0 top-full z-[890] max-h-[calc(100vh-66px)] overflow-y-auto border-b border-slate-200 bg-white p-3 shadow-[0_18px_44px_rgba(0,0,0,.14)]">
            <a href="{{ route('dashboard') }}" class="{{ $mn }} {{ request()->routeIs('dashboard') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="layout-grid" class="h-4 w-4"></i> الرئيسية</a>

            <p class="{{ $mnHead }}">العملاء والموردون</p>
            <a href="{{ route('customers.index') }}" class="{{ $mn }} {{ request()->routeIs('customers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="user" class="h-4 w-4"></i> العملاء</a>
            <a href="{{ route('suppliers.index') }}" class="{{ $mn }} {{ request()->routeIs('suppliers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="truck" class="h-4 w-4"></i> الموردون</a>
            <a href="{{ route('opening-balances.index') }}" class="{{ $mn }} {{ request()->routeIs('opening-balances.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> الرصيد الافتتاحي</a>
            <a href="{{ route('customer-statement') }}" class="{{ $mn }} {{ request()->routeIs('customer-statement') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف حساب عميل</a>
            <a href="{{ route('supplier-statement') }}" class="{{ $mn }} {{ request()->routeIs('supplier-statement', 'supplier-statement.items') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف حساب مورد</a>

            <p class="{{ $mnHead }}">المخزون</p>
            <a href="{{ route('items.index') }}" class="{{ $mn }} {{ request()->routeIs('items.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="gem" class="h-4 w-4"></i> القطع</a>
            <a href="{{ route('stocktakes.index') }}" class="{{ $mn }} {{ request()->routeIs('stocktakes.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="clipboard-check" class="h-4 w-4"></i> الجرد</a>
            <a href="{{ route('categories.index') }}" class="{{ $mn }} {{ request()->routeIs('categories.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="tag" class="h-4 w-4"></i> التصنيفات</a>
            <a href="{{ route('warehouses.index') }}" class="{{ $mn }} {{ request()->routeIs('warehouses.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="warehouse" class="h-4 w-4"></i> المستودعات</a>
            <a href="{{ route('variant-definitions.index') }}" class="{{ $mn }} {{ request()->routeIs('variant-definitions.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i> تعريفات المتغيرات</a>
            <a href="{{ route('ai-images.index') }}" class="{{ $mn }} {{ request()->routeIs('ai-images.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="sparkles" class="h-4 w-4"></i> سجل توليد الصور بالذكاء الاصطناعي</a>

            <p class="{{ $mnHead }}">المشتريات</p>
            <a href="{{ route('purchase-invoices.index') }}" class="{{ $mn }} {{ request()->routeIs('purchase-invoices.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shopping-cart" class="h-4 w-4"></i> فواتير الشراء</a>
            <a href="{{ route('purchase-returns.index') }}" class="{{ $mn }} {{ request()->routeIs('purchase-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات الشراء</a>
            <a href="{{ route('offer-vouchers.index') }}" class="{{ $mn }} {{ request()->routeIs('offer-vouchers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="gift" class="h-4 w-4"></i> سندات العرض</a>
            <a href="{{ route('offer-returns.index') }}" class="{{ $mn }} {{ request()->routeIs('offer-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات سندات العرض</a>
            <a href="{{ route('unpaid-items.index') }}" class="{{ $mn }} {{ request()->routeIs('unpaid-items.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="hand-coins" class="h-4 w-4"></i> قطع مستحقة الدفع</a>
            <a href="{{ route('customer-payouts.index') }}" class="{{ $mn }} {{ request()->routeIs('customer-payouts.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="banknote" class="h-4 w-4"></i> سندات صرف العملاء</a>
            <a href="{{ route('variant-prices.index') }}" class="{{ $mn }} {{ request()->routeIs('variant-prices.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="coins" class="h-4 w-4"></i> أسعار المتغيرات</a>

            <p class="{{ $mnHead }}">المبيعات</p>
            <a href="{{ route('sales-invoices.index') }}" class="{{ $mn }} {{ request()->routeIs('sales-invoices.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> فواتير البيع</a>
            <a href="{{ route('sales-returns.index') }}" class="{{ $mn }} {{ request()->routeIs('sales-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات البيع</a>
            <a href="{{ route('customer-reservations.index') }}" class="{{ $mn }} {{ request()->routeIs('customer-reservations.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="calendar-days" class="h-4 w-4"></i> حجوزات العربون</a>
            <a href="{{ route('quotations.index') }}" class="{{ $mn }} {{ request()->routeIs('quotations.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> سندات الأمانة</a>
            <a href="{{ route('quotation-returns.index') }}" class="{{ $mn }} {{ request()->routeIs('quotation-returns.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجعات سند الأمانة</a>

            <p class="{{ $mnHead }}">أخرى</p>
            <a href="{{ route('exhibitions.index') }}" class="{{ $mn }} {{ request()->routeIs('exhibitions.*', 'exhibition-sales.*', 'exhibition-returns.*', 'exhibition-suppliers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="building-2" class="h-4 w-4"></i> المعارض</a>
            <a href="{{ route('ecommerce.index') }}" class="{{ $mn }} {{ request()->routeIs('ecommerce.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="store" class="h-4 w-4"></i> المتجر الإلكتروني</a>

            <p class="{{ $mnHead }}">شجرة ودفتر المحاسبة</p>
            <a href="{{ route('accounting.accounts.index') }}" class="{{ $mn }} {{ request()->routeIs('accounting.accounts.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="list-tree" class="h-4 w-4"></i> شجرة الحسابات</a>
            <a href="{{ route('accounting.journal-entries.index') }}" class="{{ $mn }} {{ request()->routeIs('accounting.journal-entries.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="book-text" class="h-4 w-4"></i> القيود اليومية</a>
            <a href="{{ route('accounting.reports.trial-balance') }}" class="{{ $mn }} {{ request()->routeIs('accounting.reports.trial-balance') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="scale" class="h-4 w-4"></i> ميزان المراجعة</a>
            <a href="{{ route('accounting.reports.balance-sheet') }}" class="{{ $mn }} {{ request()->routeIs('accounting.reports.balance-sheet') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="landmark" class="h-4 w-4"></i> الميزانية العمومية</a>
            <a href="{{ route('accounting.reports.income-statement') }}" class="{{ $mn }} {{ request()->routeIs('accounting.reports.income-statement') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="trending-up" class="h-4 w-4"></i> قائمة الدخل</a>
            <a href="{{ route('accounting.reports.general-ledger') }}" class="{{ $mn }} {{ request()->routeIs('accounting.reports.general-ledger') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="book-open" class="h-4 w-4"></i> دفتر الأستاذ</a>
            <a href="{{ route('accounting.reports.party-balances') }}" class="{{ $mn }} {{ request()->routeIs('accounting.reports.party-balances') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="users-round" class="h-4 w-4"></i> أرصدة الأطراف</a>
            <a href="{{ route('accounting.reports.control-report') }}" class="{{ $mn }} {{ request()->routeIs('accounting.reports.control-report') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> تقرير مراقبة الحسابات</a>

            <p class="{{ $mnHead }}">الحسابات</p>
            <a href="{{ route('assets.index') }}" class="{{ $mn }} {{ request()->routeIs('assets.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="briefcase" class="h-4 w-4"></i> الأصول الثابتة</a>
            <a href="{{ route('accounting.cash-accounts.index') }}" class="{{ $mn }} {{ request()->routeIs('accounting.cash-accounts.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> الصناديق</a>
            <a href="{{ route('accounting.receipt-vouchers.index') }}" class="{{ $mn }} {{ request()->routeIs('accounting.receipt-vouchers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="arrow-down-to-line" class="h-4 w-4"></i> سندات القبض</a>
            <a href="{{ route('accounting.payment-vouchers.index') }}" class="{{ $mn }} {{ request()->routeIs('accounting.payment-vouchers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="arrow-up-from-line" class="h-4 w-4"></i> سندات الصرف</a>
            <a href="{{ route('accounting.cash-transfers.index') }}" class="{{ $mn }} {{ request()->routeIs('accounting.cash-transfers.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="arrow-left-right" class="h-4 w-4"></i> التحويل بين الصناديق</a>

            <p class="{{ $mnHead }}">التقارير</p>
            <a href="{{ route('reports.consignment') }}" class="{{ $mn }} {{ request()->routeIs('reports.consignment') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="clipboard-list" class="h-4 w-4"></i> تقرير سندات الأمانة</a>
            <a href="{{ route('reports.purchases') }}" class="{{ $mn }} {{ request()->routeIs('reports.purchases') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shopping-cart" class="h-4 w-4"></i> تقرير المشتريات</a>
            <a href="{{ route('reports.sales-profit') }}" class="{{ $mn }} {{ request()->routeIs('reports.sales-profit') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="trending-up" class="h-4 w-4"></i> تقرير المبيعات والأرباح</a>
            <a href="{{ route('reports.inventory') }}" class="{{ $mn }} {{ request()->routeIs('reports.inventory') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="boxes" class="h-4 w-4"></i> تقرير المخزون</a>
            <a href="{{ route('reports.offer-vouchers') }}" class="{{ $mn }} {{ request()->routeIs('reports.offer-vouchers') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="gift" class="h-4 w-4"></i> تقرير سندات العرض</a>
            <a href="{{ route('reports.daily-closing.index') }}" class="{{ $mn }} {{ request()->routeIs('reports.daily-closing.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="lock" class="h-4 w-4"></i> الإقفال الشهري</a>
            <a href="{{ route('reports.aging') }}" class="{{ $mn }} {{ request()->routeIs('reports.aging') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="hourglass" class="h-4 w-4"></i> تقرير أعمار الديون</a>
            <a href="{{ route('reports.exhibitions') }}" class="{{ $mn }} {{ request()->routeIs('reports.exhibitions') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="building-2" class="h-4 w-4"></i> تقرير المعارض</a>
            <a href="{{ route('reports.commissions') }}" class="{{ $mn }} {{ request()->routeIs('reports.commissions') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="badge-percent" class="h-4 w-4"></i> تقرير عمولات المبيعات</a>
            <a href="{{ route('reports.gold-weight') }}" class="{{ $mn }} {{ request()->routeIs('reports.gold-weight') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="scale" class="h-4 w-4"></i> تقرير حركة الوزن</a>
            <a href="{{ route('reports.vat') }}" class="{{ $mn }} {{ request()->routeIs('reports.vat') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="percent" class="h-4 w-4"></i> تقرير ضريبة القيمة المضافة</a>
            <a href="{{ route('reports.vat-sales-detail') }}" class="{{ $mn }} {{ request()->routeIs('reports.vat-sales-detail') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف ضريبة المبيعات التفصيلي</a>
            <a href="{{ route('reports.vat-purchases-detail') }}" class="{{ $mn }} {{ request()->routeIs('reports.vat-purchases-detail') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shopping-cart" class="h-4 w-4"></i> كشف ضريبة المشتريات التفصيلي</a>
            <a href="{{ route('reports.daily-activity') }}" class="{{ $mn }} {{ request()->routeIs('reports.daily-activity') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="calendar-days" class="h-4 w-4"></i> تقرير اليوم</a>
            <a href="{{ route('reports.daily-position') }}" class="{{ $mn }} {{ request()->routeIs('reports.daily-position') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="chart-no-axes-combined" class="h-4 w-4"></i> تقرير الموقف اليومي</a>

            <p class="{{ $mnHead }}">الموظفون</p>
            <a href="{{ route('employees.reports') }}" class="{{ $mn }} {{ request()->routeIs('employees.reports') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="users-round" class="h-4 w-4"></i> تقارير الموظفين</a>
            <a href="{{ route('payroll-runs.index') }}" class="{{ $mn }} {{ request()->routeIs('payroll-runs.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> مسيرات الرواتب</a>
            <a href="{{ route('employees.index') }}" class="{{ $mn }} {{ request()->routeIs('employees.*') && ! request()->routeIs('employees.advances', 'employees.reports') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="users" class="h-4 w-4"></i> الموظفون</a>
            <a href="{{ route('roles.index') }}" class="{{ $mn }} {{ request()->routeIs('roles.*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="shield-check" class="h-4 w-4"></i> الأدوار والصلاحيات</a>
            <a href="{{ route('employees.advances') }}" class="{{ $mn }} {{ request()->routeIs('employees.advances') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="hand-coins" class="h-4 w-4"></i> السلف</a>
            <a href="{{ route('employee-statement') }}" class="{{ $mn }} {{ request()->routeIs('employee-statement*') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="receipt" class="h-4 w-4"></i> كشف حساب الموظف</a>
            <a href="{{ route('settings.payroll-accounts') }}" class="{{ $mn }} {{ request()->routeIs('settings.payroll-accounts') ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}"><i data-lucide="wallet" class="h-4 w-4"></i> حسابات الرواتب</a>
        </div>
        @endif
    </header>

    <x-toast />
    <x-quick-item-search />
    <x-confirm-dialog />

    <main class="p-4 md:p-6 print:p-0">
        @yield('content')
    </main>

    {{-- قفل الإرسال المزدوج: بعد أول إرسال صالح للنموذج يُعطَّل زر الإرسال ويُمنع أي إرسال ثانٍ لنفس النموذج
         حتى ينتقل المتصفح (أو يمر 10 ثوانٍ لتنزيل ملف مثلًا). يغطي كل النماذج بما فيها form.submit() البرمجي
         (مودال التأكيد data-confirm). النماذج GET أو target=_blank أو data-allow-resubmit مستثناة.
         inline عمدًا حتى لا يتطلب npm run build عند النشر. الحماية الأساسية بالخادم: PreventDuplicateSubmit. --}}
    <script>
    (function () {
        if (window.__dsGuard) return;
        window.__dsGuard = true;
        var UNLOCK_MS = 10000;

        function controls(form) {
            var list = Array.prototype.slice.call(form.querySelectorAll('button, input[type="submit"], input[type="image"]'));
            if (form.id) list = list.concat(Array.prototype.slice.call(document.querySelectorAll('[form="' + form.id + '"]')));
            return list.filter(function (el) {
                var type = (el.getAttribute('type') || (el.tagName === 'BUTTON' ? 'submit' : '')).toLowerCase();
                return type === 'submit' || type === 'image';
            });
        }

        function eligible(form, submitter) {
            if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-allow-resubmit')) return false;
            var method = ((submitter && submitter.getAttribute && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'get' || method === 'dialog') return false;
            var target = (submitter && submitter.getAttribute && submitter.getAttribute('formtarget')) || form.getAttribute('target') || '';
            return !target || target === '_self';
        }

        function unlock(form) {
            delete form.dataset.submitting;
            delete form.dataset.dsPending;
            controls(form).forEach(function (el) {
                if (el.dataset.dsLocked !== '1') return;
                el.disabled = false;
                el.style.opacity = '';
                el.style.cursor = '';
                delete el.dataset.dsLocked;
            });
        }

        function lock(form) {
            if (form.dataset.submitting === '1') return;
            form.dataset.submitting = '1';
            controls(form).forEach(function (el) {
                if (el.disabled) return;
                el.dataset.dsLocked = '1';
                el.disabled = true;
                el.style.opacity = '0.6';
                el.style.cursor = 'wait';
            });
            window.setTimeout(function () { unlock(form); }, UNLOCK_MS);
        }

        // يمنع الإرسال الثاني قبل أي مستمع آخر (مرحلة capture)، ويقفل بعد انتهاء بقية المستمعين لو لم يُلغَ الإرسال
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!eligible(form, e.submitter)) return;
            if (form.dataset.submitting === '1' || form.dataset.dsPending === '1') {
                e.preventDefault();
                e.stopImmediatePropagation();
                return;
            }
            // علامة فورية: ضغطات متلاحقة بنفس اللحظة تُمنع حتى يُحسم هذا الإرسال بنهاية الدورة
            form.dataset.dsPending = '1';
            window.setTimeout(function () {
                delete form.dataset.dsPending;
                if (!e.defaultPrevented) lock(form);
            }, 0);
        }, true);

        // form.submit() البرمجي (مودال التأكيد وغيره) لا يطلق حدث submit — نقفل قبل الإرسال الأصلي
        var nativeSubmit = HTMLFormElement.prototype.submit;
        HTMLFormElement.prototype.submit = function () {
            if (eligible(this, null)) {
                if (this.dataset.submitting === '1' || this.dataset.dsPending === '1') return;
                lock(this);
            }
            return nativeSubmit.apply(this, arguments);
        };

        // رجوع للصفحة من ذاكرة المتصفح (bfcache): نفتح كل النماذج المقفلة
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;
            document.querySelectorAll('form[data-submitting]').forEach(unlock);
        });
    })();
    </script>
</body>
</html>
