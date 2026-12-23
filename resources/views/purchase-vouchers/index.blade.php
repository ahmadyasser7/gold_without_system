@extends('layouts.app')

@section('title', 'سندات الشراء')

@section('content')
@php
    $hasActiveFilters = $search !== '' || $type !== 'all' || $status !== 'all' || $sort !== 'newest';
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<div class="mx-auto max-w-[1600px]">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        {{-- العمود الأيمن: البنر + الإحصائيات + الفلترة --}}
        <aside class="space-y-5 lg:col-span-1">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]">
                <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
                <div class="pointer-events-none absolute bottom-0 left-10 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

                <div class="relative">
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="file-signature" class="h-4 w-4"></i>
                        إدارة المشتريات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">سندات الشراء</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">وثّق شراء القطع من العملاء بصور القطع وهوية العميل، وشارك السند معه برابط خاص.</p>

                    <a href="{{ route('purchase-vouchers.create') }}"
                        class="group mt-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                        </span>
                        سند شراء جديد
                    </a>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="group flex items-center gap-3 p-4 transition hover:bg-slate-50/70">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:scale-105">
                        <i data-lucide="file-signature" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">إجمالي السندات</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-slate-50/70">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B] transition group-hover:scale-105">
                        <i data-lucide="calendar-days" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">سندات هذا الشهر</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-[#16856B]">{{ number_format($summary['this_month']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-slate-50/70">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:scale-105">
                        <i data-lucide="lock" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">سندات مقفلة</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-slate-800">{{ number_format($summary['locked']) }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                        <p class="text-[11px] text-slate-400">ابحث برقم السند أو اسم العميل أو جواله أو هويته</p>
                    </div>
                </div>

                <form method="GET" class="space-y-3">
                    <div>
                        <label for="pv_search" class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                        <div class="relative">
                            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="pv_search" name="search" value="{{ $search }}" placeholder="رقم السند، العميل، الجوال..." class="{{ $field }} ps-9">
                        </div>
                    </div>

                    <x-search-select id="pv_type" name="type" label="نوع العميل"
                        :selected="$type"
                        :options="[
                            ['id' => 'all', 'label' => 'كل الأنواع'],
                            ['id' => 'registered', 'label' => 'عميل مسجل'],
                            ['id' => 'cash', 'label' => 'عميل نقدي'],
                        ]"
                        placeholder="كل الأنواع" searchPlaceholder="ابحث..." />

                    <x-search-select id="pv_status" name="status" label="الحالة"
                        :selected="$status"
                        :options="[
                            ['id' => 'all', 'label' => 'كل الحالات'],
                            ['id' => 'open', 'label' => 'مفتوح'],
                            ['id' => 'locked', 'label' => 'مقفل'],
                        ]"
                        placeholder="كل الحالات" searchPlaceholder="ابحث..." />

                    <x-search-select id="pv_sort" name="sort" label="ترتيب حسب"
                        :selected="$sort"
                        :options="[
                            ['id' => 'newest', 'label' => 'الأحدث أولًا'],
                            ['id' => 'oldest', 'label' => 'الأقدم أولًا'],
                        ]"
                        placeholder="الأحدث أولًا" searchPlaceholder="ابحث..." />

                    <div class="flex gap-2 pt-1">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="filter" class="h-4 w-4"></i>
                            تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('purchase-vouchers.index') }}" title="إعادة تعيين الفلاتر"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </aside>

        {{-- العمود الأيسر: جدول السندات --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="list" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة سندات الشراء</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($vouchers->total())
                            عرض {{ $vouchers->firstItem() }}–{{ $vouchers->lastItem() }} من أصل {{ $vouchers->total() }} سند
                        @else
                            لا توجد نتائج للعرض
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">رقم السند</th>
                            <th class="px-5 py-3.5">العميل</th>
                            <th class="px-5 py-3.5">النوع</th>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">القطع</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($vouchers as $v)
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <a href="{{ route('purchase-vouchers.show', $v) }}" class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                            <i data-lucide="file-signature" class="h-4 w-4"></i>
                                        </span>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $v->voucher_no }}</span>
                                    </a>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#082F1A] text-xs font-extrabold text-[#D1D6DD]">
                                            {{ mb_substr($v->partyName() ?: '؟', 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-bold text-slate-700">{{ $v->partyName() ?: '—' }}</p>
                                            @if ($v->partyPhone())
                                                <p dir="ltr" class="text-right text-[11px] tabular-nums text-slate-400">{{ $v->partyPhone() }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600">{{ $v->isCash() ? 'نقدي' : 'مسجل' }}</span>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-500">{{ $v->voucher_date->format('Y/m/d') }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $v->items_count }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($v->isLocked())
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600 ring-1 ring-slate-200">
                                            <i data-lucide="lock" class="h-3 w-3"></i>
                                            مقفل
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#16856B] ring-1 ring-emerald-100">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            مفتوح
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('purchase-vouchers.show', $v) }}" title="معاينة"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                            <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                        </a>
                                        @unless ($v->isLocked())
                                            @if (current_employee_can_route('purchase-vouchers.edit'))
                                            <a href="{{ route('purchase-vouchers.edit', $v) }}" title="تعديل"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                                <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                            </a>
                                            @endif
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'file-signature' }}" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد سندات شراء بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول سند شراء.' }}</p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('purchase-vouchers.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                            إعادة تعيين الفلاتر
                                        </a>
                                    @else
                                        <a href="{{ route('purchase-vouchers.create') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            إنشاء سند شراء جديد
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($vouchers->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                    {{ $vouchers->onEachSide(1)->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
