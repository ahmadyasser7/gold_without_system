@extends('layouts.app')

@section('title', 'سندات صرف العملاء')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "customer-payouts-hero", "title": "سندات صرف العملاء", "description": "تسديد المبالغ المستحقة لأصحاب القطع الداخلة عبر سندات العرض بعد بيعها فعليًا. السند يُنشأ من صفحة \"القطع مستحقة الدفع\" وليس من هنا مباشرة — اضغط الزر للانتقال إليها."},
    {"id": "customer-payouts-stats", "title": "ملخص السندات", "description": "إجمالي عدد سندات الصرف، كم منها لسه مسودة، وإجمالي المبلغ المصروف فعليًا للسندات المُرحّلة."},
    {"id": "customer-payouts-filters", "title": "البحث والفلترة", "description": "ابحث برقم السند أو اسم/رقم الطرف أو كود قطعة معينة، وضيّق النتائج بحالة السداد أو نوع الطرف أو الصندوق أو الفترة الزمنية أو نطاق المبلغ."},
    {"id": "customer-payouts-table", "title": "قائمة السندات", "description": "كل سندات الصرف مع نسبة السداد المكتملة. لو السند مُرحّل وفيه مبلغ متبقٍ يظهر زر \"دفع مبلغ آخر\" لتسديد جزء إضافي منه."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'unpaid' => ['label' => 'غير مدفوع', 'class' => 'bg-slate-100 text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400'],
        'partial' => ['label' => 'مدفوع جزئيًا', 'class' => 'bg-sky-50 text-sky-700 ring-sky-100', 'dot' => 'bg-sky-500'],
        'paid' => ['label' => 'مكتمل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
    ];
    $hasActiveFilters = $status !== 'all' || collect($filters)->contains(fn ($value) => $value !== '');
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="customer-payouts-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="banknote" class="h-4 w-4"></i>
                    إدارة المشتريات
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">سندات صرف العملاء</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">تسديد المبالغ المستحقة لأصحاب القطع الداخلة عبر سندات العرض بعد بيعها.</p>
            </div>

            <a href="{{ route('unpaid-items.index') }}"
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10">
                    <i data-lucide="hand-coins" class="h-4 w-4"></i>
                </span>
                القطع مستحقة الدفع
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-onboarding-id="customer-payouts-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="banknote" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي السندات</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <i data-lucide="circle-alert" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">سندات مسودة</p>
                <p class="mt-0.5 text-xl font-extrabold text-amber-700">{{ number_format($summary['draft']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي المصروف (مُرحّل)</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['posted_value'], 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="customer-payouts-filters">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                    @if ($hasActiveFilters)
                        <span class="rounded-full bg-[#7F1D2D]/[0.08] px-2 py-0.5 text-[10px] font-extrabold text-[#7F1D2D]">فلاتر مفعّلة</span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-400">ابحث بالسند أو الطرف أو القطعة، وحدد الفترة والمبلغ والصندوق</p>
            </div>
        </div>

        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div class="xl:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم السند أو اسم/رقم الطرف</label>
                    <div class="relative">
                        <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="مثال: CP-2026 أو اسم العميل أو رقمه..." class="{{ $field }} ps-9">
                    </div>
                </div>
                <div class="xl:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">كود القطعة أو الرقم الإضافي</label>
                    <div class="relative">
                        <i data-lucide="gem" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="search" name="item_q" value="{{ $filters['item_q'] }}" placeholder="كود القطعة، الرقم الإضافي، الموديل أو الاسم..." class="{{ $field }} ps-9">
                    </div>
                </div>

                <x-search-select id="cp_status" name="status" label="حالة السداد"
                :selected="$status"
                :options="[
                    ['id' => 'all', 'label' => 'كل الحالات'],
                    ['id' => 'draft', 'label' => 'مسودة'],
                    ['id' => 'partial', 'label' => 'مدفوع جزئيًا'],
                    ['id' => 'paid', 'label' => 'مكتمل'],
                    ['id' => 'canceled', 'label' => 'ملغى'],
                ]"
                    placeholder="كل الحالات" searchPlaceholder="ابحث..." />

                <x-search-select id="cp_party_type" name="party_type" label="نوع الطرف"
                    :selected="$filters['party_type']"
                    :options="[
                        ['id' => '', 'label' => 'كل الأطراف'],
                        ['id' => 'customer', 'label' => 'عملاء'],
                        ['id' => 'supplier', 'label' => 'موردون'],
                    ]"
                    placeholder="كل الأطراف" searchPlaceholder="ابحث..." />

                <x-search-select id="cp_cash_account" name="cash_account_id" label="الصندوق"
                    :selected="$filters['cash_account_id']"
                    :options="$cashAccounts->map(fn ($account) => ['id' => $account->id, 'label' => $account->name])"
                    placeholder="كل الصناديق" searchPlaceholder="ابحث عن صندوق..." />

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $field }}">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 md:col-span-2 xl:col-span-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ من</label>
                        <input type="number" min="0" step="0.01" name="amount_min" value="{{ $filters['amount_min'] }}" placeholder="0.00" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ إلى</label>
                        <input type="number" min="0" step="0.01" name="amount_max" value="{{ $filters['amount_max'] }}" placeholder="0.00" class="{{ $field }}">
                    </div>
                </div>
            </div>

            <div class="flex flex-col justify-end gap-2 border-t border-slate-100 pt-4 sm:flex-row">
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('customer-payouts.index') }}" title="إعادة تعيين الفلاتر"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i> مسح الفلاتر
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="customer-payouts-table">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة سندات الصرف</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($payouts->total())
                    عرض {{ $payouts->firstItem() }}–{{ $payouts->lastItem() }} من أصل {{ $payouts->total() }} سند
                @else
                    لا توجد نتائج للعرض
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1150px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">رقم السند</th>
                        <th class="px-5 py-3.5">الطرف</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">المستحق</th>
                        <th class="px-5 py-3.5">المدفوع / المتبقي</th>
                        <th class="px-5 py-3.5">الاستكمال</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payouts as $p)
                        @php
                            $settlementStatus = $p->settlementStatus();
                            $st = $statusStyles[$settlementStatus];
                            $completion = $p->completionPercentage();
                        @endphp
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                        <i data-lucide="banknote" class="h-4 w-4"></i>
                                    </span>
                                    <span class="font-mono text-xs font-bold text-slate-700">{{ $p->payout_no }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ $p->partyName() }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $p->payout_date->format('Y/m/d') }}</td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($p->total_amount, 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-bold text-[#16856B]">{{ number_format($p->paidAmount(), 2) }} مدفوع</p>
                                <p class="mt-1 font-semibold text-slate-500">{{ number_format($p->remainingAmount(), 2) }} متبقي</p>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex min-w-28 items-center gap-2">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-l from-[#7F1D2D] to-[#A8B0BB]" style="width: {{ $completion }}%"></div></div>
                                    <span class="text-xs font-extrabold text-[#7F1D2D]">{{ number_format($completion, 0) }}%</span>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                    {{ $st['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($p->status === 'posted' && $p->remainingAmount() > 0)
                                    <a href="{{ route('customer-payouts.show', ['customerPayout' => $p, 'pay' => 1]) }}" title="دفع مبلغ آخر"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[#16856B] transition hover:bg-emerald-50 hover:text-[#16856B]">
                                        <i data-lucide="hand-coins" class="h-[17px] w-[17px]"></i>
                                    </a>
                                @endif
                                <a href="{{ route('customer-payouts.show', $p) }}" title="عرض التفاصيل"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                    <i data-lucide="file-text" class="h-[17px] w-[17px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="banknote" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد سندات صرف بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">سندات الصرف تُنشأ من صفحة "القطع مستحقة الدفع".</p>
                                <a href="{{ route('unpaid-items.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                    <i data-lucide="hand-coins" class="h-4 w-4"></i>
                                    الذهاب لقائمة القطع مستحقة الدفع
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payouts->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                {{ $payouts->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
