@extends('layouts.app')

@section('title', 'حجوزات العربون')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "customer-reservations-hero", "title": "حجوزات العربون", "description": "احجز قطعة لعميل مقابل مبلغ عربون لمدة محددة، ثم اربط الحجز بفاتورة بيع عند إتمام الشراء أو استرد العربون. اضغط \"حجز عربون جديد\" للبدء."},
    {"id": "customer-reservations-stats", "title": "ملخص الحجوزات", "description": "عدد الحجوزات النشطة حاليًا، إجمالي رصيد العربون المحتفظ به، وعدد الحجوزات التي تجاوزت مدتها المحددة دون تسوية."},
    {"id": "customer-reservations-filters", "title": "البحث والفلترة", "description": "ابحث برقم الحجز أو اسم العميل أو كود القطعة، وضيّق النتائج بحالة الحجز (نشط، مسترد جزئيًا، تم الشراء، مسترد بالكامل)."},
    {"id": "customer-reservations-table", "title": "قائمة الحجوزات", "description": "كل الحجوزات مع القطعة المحجوزة والعربون المتبقي وشريط يوضح نسبة المدة المنقضية من مهلة الحجز. اضغط على أي حجز لعرض تفاصيله."}
]
</script>
@endpush
@php
    $statusStyles = [
        'active' => ['label' => 'نشط', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'partially_refunded' => ['label' => 'مسترد جزئيًا', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'purchased' => ['label' => 'تم الشراء', 'class' => 'bg-sky-50 text-sky-700 ring-sky-100', 'dot' => 'bg-sky-500'],
        'refunded' => ['label' => 'مسترد بالكامل', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-red-50 text-red-700 ring-red-100', 'dot' => 'bg-red-500'],
    ];
    $hasActiveFilters = $search !== '' || $status !== 'all';
@endphp

<div class="mx-auto max-w-[1600px]">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <aside class="space-y-5 lg:col-span-1">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]" data-onboarding-id="customer-reservations-hero">
                <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
                <div class="pointer-events-none absolute bottom-0 left-10 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

                <div class="relative">
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="calendar-check" class="h-4 w-4"></i>
                        إدارة المبيعات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">حجوزات العربون</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">احجز قطعة للعميل لمدة محددة، ثم اربط العربون بفاتورة البيع أو استرده.</p>

                    <a href="{{ route('customer-reservations.create') }}"
                        class="group mt-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                        </span>
                        حجز عربون جديد
                    </a>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="customer-reservations-stats">
                <div class="group flex items-center gap-3 p-4 transition hover:bg-emerald-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B] transition group-hover:scale-105">
                        <i data-lucide="calendar-check-2" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1"><p class="text-xs font-medium text-slate-500">الحجوزات النشطة</p></div>
                    <p class="shrink-0 text-xl font-extrabold text-slate-800">{{ number_format($summary['active']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-[#7F1D2D]/[0.03]">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D] transition group-hover:scale-105">
                        <i data-lucide="hand-coins" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1"><p class="text-xs font-medium text-slate-500">رصيد العربون المحتفظ به</p></div>
                    <p class="shrink-0 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['deposits'], 2) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-amber-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 transition group-hover:scale-105">
                        <i data-lucide="clock-alert" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1"><p class="text-xs font-medium text-slate-500">تجاوزت مدة الحجز</p></div>
                    <p class="shrink-0 text-xl font-extrabold text-amber-700">{{ number_format($summary['expired']) }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="customer-reservations-filters">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                        <p class="text-[11px] text-slate-400">ابحث برقم الحجز أو العميل أو كود القطعة</p>
                    </div>
                </div>

                <form method="GET" class="space-y-3">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الحجز أو العميل</span>
                        <span class="relative block">
                            <i data-lucide="search" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input name="search" value="{{ $search }}" placeholder="اكتب رقم الحجز أو اسم العميل..."
                                class="w-full rounded-xl border border-slate-200 py-2.5 pe-3 ps-10 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#7F1D2D] focus:ring-2 focus:ring-[#7F1D2D]/10">
                        </span>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">الحالة</span>
                        <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none transition focus:border-[#7F1D2D] focus:ring-2 focus:ring-[#7F1D2D]/10">
                            <option value="all">كل الحالات</option>
                            @foreach (['active', 'partially_refunded', 'purchased', 'refunded'] as $statusKey)
                                <option value="{{ $statusKey }}" @selected($status === $statusKey)>{{ $statusStyles[$statusKey]['label'] }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="flex gap-2 pt-1">
                        <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="filter" class="h-4 w-4"></i>تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('customer-reservations.index') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </aside>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2" data-onboarding-id="customer-reservations-table">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="list" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة حجوزات العربون</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($reservations->total())
                            عرض {{ $reservations->firstItem() }}–{{ $reservations->lastItem() }} من أصل {{ $reservations->total() }} حجز
                        @else
                            لا توجد نتائج للعرض
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[940px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">رقم الحجز</th>
                            <th class="px-5 py-3.5">العميل</th>
                            <th class="px-5 py-3.5">القطعة</th>
                            <th class="px-5 py-3.5">العربون المتبقي</th>
                            <th class="px-5 py-3.5">مدة الحجز</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($reservations as $reservation)
                            @php
                                $reservationStatus = $statusStyles[$reservation->status] ?? [
                                    'label' => $reservation->status,
                                    'class' => 'bg-slate-100 text-slate-500 ring-slate-200',
                                    'dot' => 'bg-slate-400',
                                ];
                                $isExpired = $reservation->expires_at->isPast()
                                    && in_array($reservation->status, ['active', 'partially_refunded'], true);
                                $reservationStart = $reservation->created_at->timestamp;
                                $reservationEnd = $reservation->expires_at->timestamp;
                                $reservationDuration = max(1, $reservationEnd - $reservationStart);
                                $elapsedDuration = max(0, min($reservationDuration, now()->timestamp - $reservationStart));
                                $reservationProgress = (int) round(($elapsedDuration / $reservationDuration) * 100);
                            @endphp
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="calendar-check" class="h-4 w-4"></i></span>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $reservation->reservation_no }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-xs font-extrabold text-[#D1D6DD]">{{ mb_substr($reservation->partyName(), 0, 1) }}</span>
                                        <div><p class="font-bold text-slate-700">{{ $reservation->partyName() }}</p><p class="text-[11px] text-slate-400">{{ $reservation->customer ? 'عميل مسجل' : 'عميل نقدي' }}</p></div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600"><i data-lucide="gem" class="h-3 w-3"></i>{{ $reservation->jewelryItem->item_code }}</span>
                                </td>
                                <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($reservation->remainingDeposit(), 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></td>
                                <td class="px-5 py-4">
                                    <div class="mb-2 flex items-center gap-1.5 {{ $isExpired ? 'font-bold text-red-700' : 'text-xs text-slate-500' }}">
                                        <i data-lucide="{{ $isExpired ? 'clock-alert' : 'clock-3' }}" class="h-3.5 w-3.5"></i>
                                        <span class="tabular-nums">{{ $reservation->expires_at->format('Y/m/d H:i') }}</span>
                                    </div>
                                    <div class="flex min-w-32 items-center gap-2">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full {{ $isExpired ? 'bg-red-500' : 'bg-gradient-to-l from-[#7F1D2D] to-[#A8B0BB]' }}" style="width: {{ $reservationProgress }}%"></div>
                                        </div>
                                        <span class="text-xs font-extrabold {{ $isExpired ? 'text-red-700' : 'text-[#7F1D2D]' }}">{{ number_format($reservationProgress, 0) }}%</span>
                                    </div>
                                    @if ($isExpired)<p class="mt-1.5 text-[10px] font-bold text-red-600">انتهت مدة الحجز</p>@endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $reservationStatus['class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $reservationStatus['dot'] }}"></span>{{ $reservationStatus['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('customer-reservations.show', $reservation) }}" title="عرض التفاصيل" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                        <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'calendar-check' }}" class="h-7 w-7"></i></span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد حجوزات عربون بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول حجز عربون.' }}</p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('customer-reservations.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline"><i data-lucide="rotate-ccw" class="h-4 w-4"></i>إعادة تعيين الفلاتر</a>
                                    @else
                                        <a href="{{ route('customer-reservations.create') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline"><i data-lucide="plus" class="h-4 w-4"></i>إنشاء حجز عربون جديد</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($reservations->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">{{ $reservations->onEachSide(1)->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
