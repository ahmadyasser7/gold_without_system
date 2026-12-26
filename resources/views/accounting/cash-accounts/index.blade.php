@extends('layouts.app')

@section('title', 'الصناديق')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "cash-accounts-hero", "title": "الصناديق والحسابات البنكية", "description": "إدارة الصناديق النقدية والحسابات البنكية، وربطها بحساب بشجرة الحسابات. اضغط \"إضافة صندوق\" لإنشاء واحد جديد."},
    {"id": "cash-accounts-stats", "title": "ملخص الصناديق", "description": "عدد الصناديق الكلي، إجمالي الأرصدة التشغيلية، وعدد الصناديق اللي تحتاج مراجعة (فرق بين الرصيد التشغيلي ورصيد دفتر الأستاذ، أو غير مربوطة بحساب محاسبي)."},
    {"id": "cash-accounts-list", "title": "قائمة الصناديق", "description": "بطاقة لكل صندوق أو حساب بنكي تعرض رصيده الحالي ونوعه (نقدي/بنكي)، مع تنبيه لو فيه فرق أو عدم ربط. اضغط \"تعديل\" لتحديث بياناته."}
]
</script>
@endpush
<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="cash-accounts-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">الصناديق والحسابات البنكية</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">إدارة الصناديق النقدية والحسابات البنكية وربطها بشجرة الحسابات ومراقبة أرصدتها.</p>
            </div>
            <a href="{{ route('accounting.cash-accounts.create') }}"
                class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة صندوق
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-onboarding-id="cash-accounts-stats">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الصناديق</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="wallet" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الأرصدة التشغيلية</p>
                <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['total_balance'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B]"><i data-lucide="landmark" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $summary['issues'] > 0 ? 'border-red-200 bg-red-50/40' : 'border-slate-200/80 bg-white' }} p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium {{ $summary['issues'] > 0 ? 'text-red-700' : 'text-slate-500' }}">صناديق تحتاج مراجعة</p>
                <p class="mt-1 text-lg font-extrabold {{ $summary['issues'] > 0 ? 'text-red-700' : 'text-slate-800' }}">{{ number_format($summary['issues']) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $summary['issues'] > 0 ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-500' }}"><i data-lucide="triangle-alert" class="h-4 w-4"></i></span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-onboarding-id="cash-accounts-list">
        @forelse ($accounts as $account)
            @php
                $hasIssue = is_null($account->ledger_balance) || ($account->balances_distinct && abs($account->operational_balance - $account->ledger_balance) > 0.01);
            @endphp
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition hover:shadow-md">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $account->type === 'cash' ? 'bg-emerald-50 text-[#16856B]' : 'bg-sky-50 text-sky-700' }}">
                        <i data-lucide="{{ $account->type === 'cash' ? 'wallet' : 'landmark' }}" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold text-slate-800">{{ $account->name }}</p>
                        <p class="text-[11px] font-semibold text-slate-400">{{ $account->type === 'cash' ? 'صندوق نقدي' : 'حساب بنكي' }}</p>
                    </div>
                    @foreach ($defaultLabels[$account->id] ?? [] as $defaultLabel)
                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-[#16856B]">{{ $defaultLabel }}</span>
                    @endforeach
                    @if (! $account->is_active)
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-500">معطّل</span>
                    @endif
                </div>

                <div class="space-y-2 px-5 py-4">
                    @if ($account->balances_distinct)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">الرصيد التشغيلي</span>
                            <span class="font-extrabold text-slate-800">{{ number_format($account->operational_balance, 2) }}</span>
                        </div>
                        @if (! is_null($account->ledger_balance))
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-500">رصيد دفتر الأستاذ</span>
                                <span class="font-extrabold text-slate-800">{{ number_format($account->ledger_balance, 2) }}</span>
                            </div>
                        @endif
                    @else
                        {{-- صندوق عادي مربوط بحساب محاسبي: رصيده الفعلي هو رصيد دفتر الأستاذ (كل حركاته تُرحَّل إليه). --}}
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">رصيد الصندوق (دفتر الأستاذ)</span>
                            <span class="font-extrabold text-slate-800">{{ number_format($account->ledger_balance, 2) }}</span>
                        </div>
                    @endif

                    @if ($hasIssue)
                        <div class="mt-2 flex items-center gap-1.5 rounded-lg bg-red-50 px-2.5 py-1.5 text-[11px] font-bold text-red-700">
                            <i data-lucide="triangle-alert" class="h-3.5 w-3.5"></i>
                            {{ is_null($account->ledger_balance) ? 'غير مربوط بحساب محاسبي' : 'فرق بين الرصيدين' }}
                        </div>
                    @endif
                </div>

                <div class="border-t border-slate-100 px-5 py-3">
                    <a href="{{ route('accounting.cash-accounts.edit', $account) }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                        تعديل
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <div class="rounded-2xl border border-slate-200/80 bg-white px-6 py-16 text-center shadow-sm">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="wallet" class="h-7 w-7"></i>
                    </span>
                    <h3 class="mt-4 font-bold text-slate-700">لا توجد صناديق بعد</h3>
                    <p class="mt-1 text-xs text-slate-400">ابدأ بإضافة أول صندوق نقدي أو حساب بنكي.</p>
                    <a href="{{ route('accounting.cash-accounts.create') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        إضافة صندوق
                    </a>
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
