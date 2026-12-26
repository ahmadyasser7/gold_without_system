@extends('layouts.app')

@section('title', 'تقرير الموقف اليومي')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-daily-position-hero", "title": "تقرير الموقف اليومي", "description": "لمحة تشغيلية سريعة على أرصدة المدينين والدائنين الرئيسية (حسابات معينة بشجرة الحسابات) كما بتاريخ محدد."},
    {"id": "report-daily-position-filters", "title": "الفلاتر والتصدير", "description": "اختر تاريخ الاحتساب، مع إمكانية الطباعة أو تصدير النتيجة Excel مباشرة."},
    {"id": "report-daily-position-tabs", "title": "مدينون ودائنون", "description": "تبويب مدينون وتبويب دائنون، كل واحد يعرض أرصدة الحسابات المصنّفة ضمنه بشكل شجري قابل للطي."}
]
</script>
@endpush
<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="report-daily-position-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="chart-no-axes-combined" class="h-4 w-4"></i>
                التقارير
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تقرير الموقف اليومي</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">نظرة تشغيلية سريعة على أرصدة المدينين والدائنين الرئيسية كما بتاريخ محدد.</p>
        </div>
    </section>

    @if ($missing->isNotEmpty())
        <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/60 px-5 py-4 text-sm text-amber-800">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><i data-lucide="triangle-alert" class="h-4 w-4"></i></span>
            <div>
                <p class="font-bold">بعض الأقسام ما ظهرت بالتقرير</p>
                <p class="mt-0.5 text-xs leading-5">ما لقيت حسابًا بشجرة الحسابات بهذا الاسم بالضبط: {{ $missing->implode('، ') }}. تأكد إن الحساب موجود وما تغيّر اسمه.</p>
            </div>
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="report-daily-position-filters">
        <form method="GET" action="{{ route('reports.daily-position') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[180px]">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">كما بتاريخ</label>
                <input type="date" name="as_of" value="{{ $asOf }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تحديث
                </button>
                <button type="submit" formaction="{{ route('reports.daily-position.print') }}" formtarget="_blank" title="طباعة"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    <span class="hidden sm:inline">طباعة</span>
                </button>
                <button type="submit" formaction="{{ route('reports.daily-position.export') }}" title="تنزيل النتيجة Excel"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm font-bold text-[#16856B] transition hover:bg-emerald-100">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                    <span class="hidden sm:inline">Excel</span>
                </button>
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي مدينون</p>
                <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($totalDebtors, 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700"><i data-lucide="arrow-down-to-line" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي دائنون</p>
                <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($totalCreditors, 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="arrow-up-from-line" class="h-4 w-4"></i></span>
        </div>
    </div>

    {{-- تابين على جنب (مدينون/دائنون) بدل جدولين متجاورين دفعة وحدة — نفس نمط
         data-report-tabs/data-report-tab/data-report-panel المستخدم بدفتر الأستاذ متعدد
         الحسابات (bindReportTabs بـ app.js يتكفّل بالتفاعل، بدون أي جافاسكربت جديد هنا). --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[240px_minmax(0,1fr)] print:block" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm" data-onboarding-id="report-daily-position-tabs">
                <button type="button" data-report-tab="debtors"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700"><i data-lucide="arrow-down-to-line" class="h-3.5 w-3.5"></i></span>
                    <span class="flex-1 truncate text-right">مدينون</span>
                    <span class="shrink-0 text-[11px] font-mono font-bold text-slate-400">{{ number_format($totalDebtors, 0) }}</span>
                </button>
                <button type="button" data-report-tab="creditors"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="arrow-up-from-line" class="h-3.5 w-3.5"></i></span>
                    <span class="flex-1 truncate text-right">دائنون</span>
                    <span class="shrink-0 text-[11px] font-mono font-bold text-slate-400">{{ number_format($totalCreditors, 0) }}</span>
                </button>
            </nav>
        </aside>

        <div>
            <section data-report-panel="debtors" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mb-4 print:block print:border print:shadow-none">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700"><i data-lucide="arrow-down-to-line" class="h-4 w-4"></i></span>
                    <h2 class="font-bold text-slate-800">مدينون</h2>
                </div>
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 text-xs font-bold text-slate-500">
                    <span>الحساب</span>
                    <div class="flex items-center gap-6">
                        <span class="w-28 text-left">مدين</span>
                        <span class="w-28 text-left">دائن</span>
                        <span class="w-32 text-left">الرصيد</span>
                    </div>
                </div>
                @if ($debtorAccounts->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-slate-400">ما فيه أقسام مدينين متوفرة حاليًا.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($debtorAccounts as $account)
                            @include('accounting.reports._trial-balance-node', ['account' => $account, 'childrenByParent' => $childrenByParent, 'balances' => $balances, 'hasActivity' => $hasBalance, 'baseLevel' => $account->level])
                        @endforeach
                    </div>
                @endif
            </section>

            <section data-report-panel="creditors" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mb-4 print:block print:border print:shadow-none">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="arrow-up-from-line" class="h-4 w-4"></i></span>
                    <h2 class="font-bold text-slate-800">دائنون</h2>
                </div>
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 text-xs font-bold text-slate-500">
                    <span>الحساب</span>
                    <div class="flex items-center gap-6">
                        <span class="w-28 text-left">مدين</span>
                        <span class="w-28 text-left">دائن</span>
                        <span class="w-32 text-left">الرصيد</span>
                    </div>
                </div>
                @if ($creditorAccounts->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-slate-400">ما فيه أقسام دائنين متوفرة حاليًا.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($creditorAccounts as $account)
                            @include('accounting.reports._trial-balance-node', ['account' => $account, 'childrenByParent' => $childrenByParent, 'balances' => $balances, 'hasActivity' => $hasBalance, 'baseLevel' => $account->level])
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('[data-branch-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var children = button.closest('[data-node]')?.querySelector(':scope > [data-children]');
            if (!children) return;
            var collapsed = children.classList.toggle('hidden');
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            button.classList.toggle('rotate-[-90deg]', collapsed);
        });
    });
})();
</script>
@endsection
