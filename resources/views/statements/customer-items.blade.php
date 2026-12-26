@extends('layouts.app')

@section('title', 'كشف قطع العميل')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $docTypes = ['all' => 'كل المستندات', 'purchase' => 'فواتير الشراء', 'offer' => 'سندات العرض', 'sales' => 'فواتير المبيعات'];
    $itemStatuses = ['all' => 'كل الحالات (عدا المُرجعة)', 'available' => 'متوفرة', 'reserved' => 'محجوزة', 'sold' => 'مباعة', 'returned' => 'مُرجعة'];
    $paymentStatuses = ['all' => 'الكل', 'unpaid' => 'مباعة غير مسددة', 'paid' => 'مسددة (صرف عميل)'];
    $hasFilters = $pickedCustomers->isNotEmpty() || $all || $from || $to || $docType !== 'all' || $itemStatus !== 'all' || $paymentStatus !== 'all';
    $money = fn ($v) => number_format((float) $v, 2);
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="receipt" class="h-4 w-4"></i>
                تقارير الحسابات
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">كشف قطع العميل</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">القطع المسجّلة تحت اسم كل عميل (شراء منه، سند عرض، مبيعات له) مع حالتها الحالية وصرف مستحقاتها. اختر «كل العملاء» مع «مباعة غير مسددة» لترى من لديهم مستحقات فقط.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('customer-statement') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold text-white/85 transition hover:bg-white/15">
                    <i data-lucide="receipt" class="h-3.5 w-3.5"></i> الحركات المالية
                </a>
                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-[#7F1D2D]">
                    <i data-lucide="gem" class="h-3.5 w-3.5"></i> القطع المسجلة
                </span>
                @if ($pickedCustomers->isNotEmpty() || $all)
                    <a href="{{ route('customer-statement.items.print', request()->query()) }}" target="_blank" data-testid="items-statement-print"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i> طباعة
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i></span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">بحث وتصفية</h2>
                <p class="text-[11px] text-slate-400">اختر العميل ثم صفِّ القطع حسب المستند والحالة والفترة</p>
            </div>
        </div>

        <form id="statementFiltersForm" method="GET" action="{{ route('customer-statement.items') }}" class="grid grid-cols-1 items-end gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                @include('statements._customer-picker')
            </div>
            <div>
                <label for="doc_type" class="mb-1.5 block text-xs font-semibold text-slate-600">نوع المستند</label>
                <select id="doc_type" name="doc_type" class="{{ $field }}">
                    @foreach ($docTypes as $key => $label)
                        <option value="{{ $key }}" @selected($docType === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="item_status_filter" class="mb-1.5 block text-xs font-semibold text-slate-600">حالة القطعة</label>
                <select id="item_status_filter" name="item_status_filter" class="{{ $field }}">
                    @foreach ($itemStatuses as $key => $label)
                        <option value="{{ $key }}" @selected($itemStatus === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="payment_status_filter" class="mb-1.5 block text-xs font-semibold text-slate-600">السداد</label>
                <select id="payment_status_filter" name="payment_status_filter" class="{{ $field }}">
                    @foreach ($paymentStatuses as $key => $label)
                        <option value="{{ $key }}" @selected($paymentStatus === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="from" class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input id="from" type="date" name="from" value="{{ $from }}" class="{{ $field }}">
            </div>
            <div>
                <label for="to" class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input id="to" type="date" name="to" value="{{ $to }}" class="{{ $field }}">
            </div>
            <div>
                <label for="per_page" class="mb-1.5 block text-xs font-semibold text-slate-600">قطعة لكل صفحة</label>
                <select id="per_page" name="per_page" class="{{ $field }}">
                    @foreach ([25, 50, 100, 200] as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 md:col-span-4">
                <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600">
                    <input type="checkbox" name="hide_empty" value="1" @checked($hideEmpty)
                        class="h-3.5 w-3.5 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                    إخفاء العملاء بدون قطع مطابقة
                    <span class="font-normal text-slate-400">(يُفعَّل تلقائيًا مع «كل العملاء» وأي تصفية على الحالة أو السداد)</span>
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                        <i data-lucide="filter" class="h-4 w-4"></i> عرض القطع
                    </button>
                    @if ($hasFilters)
                        <a href="{{ route('customer-statement.items') }}" title="إعادة تعيين الفلاتر"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    @if ($all)
        <div class="flex items-center gap-2 rounded-2xl border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.04] px-4 py-3 text-xs font-bold text-[#7F1D2D]">
            <i data-lucide="users-round" class="h-4 w-4"></i>
            {{ $hideEmpty ? 'العملاء الذين لديهم قطع مطابقة للتصفية: ' : 'كل العملاء: ' }}{{ $statements->count() }}
        </div>
    @endif

    @forelse ($statements as $statement)
        @php
            $customer = $statement['customer'];
            $summary = $statement['summary'];
            $rows = $statement['rows'];
        @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-customer-items="{{ $customer->id }}">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-sm font-extrabold text-[#D1D6DD] shadow-sm">{{ mb_substr($customer->name, 0, 1) }}</span>
                    <div>
                        <h2 class="font-bold text-slate-800">{{ $customer->name }}</h2>
                        <p class="mt-0.5 text-xs text-slate-400">رقم العميل: {{ $customer->number }}@if ($customer->phone) — {{ $customer->phone }}@endif</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600">المتوفرة {{ $summary['count_available'] }} قطعة · {{ $money($summary['cost_available']) }}</span>
                    <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-amber-700">المحجوزة {{ $summary['count_reserved'] }}</span>
                    <span class="rounded-lg bg-violet-50 px-2.5 py-1 text-violet-700">المُرجعة {{ $summary['count_returned'] }} · {{ $money($summary['cost_returned']) }}</span>
                    <span class="rounded-lg bg-sky-50 px-2.5 py-1 text-sky-700">المباعة {{ $summary['count_sold'] }} · {{ $money($summary['cost_sold']) }}</span>
                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[#16856B]">صرف عميل {{ $summary['count_paid_out'] }} · {{ $money($summary['cost_paid_out']) }}</span>
                    <span class="rounded-lg bg-red-50 px-2.5 py-1 text-red-700">مباعة غير مسددة {{ $summary['count_sold_unpaid'] }} · {{ $money($summary['cost_sold_unpaid']) }}</span>
                </div>
            </div>

            @if ($rows->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-400">لا توجد قطع مسجّلة مطابقة لهذه التصفية.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-right">التاريخ</th>
                                <th class="px-4 py-3 text-right">المستند</th>
                                <th class="px-4 py-3 text-right">كود القطعة</th>
                                <th class="px-4 py-3 text-right">الاسم</th>
                                <th class="px-4 py-3 text-right">العيار</th>
                                <th class="px-4 py-3 text-right">الوزن (جم)</th>
                                <th class="px-4 py-3 text-right">التكلفة</th>
                                <th class="px-4 py-3 text-right">حالة القطعة</th>
                                <th class="px-4 py-3 text-right">السداد</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="px-4 py-3 text-slate-600">{{ $row['date'] ?? '—' }}</td>
                                    <td class="px-4 py-3"><span class="text-xs font-bold text-slate-500">{{ $row['doc_type'] }}</span><span class="block font-mono text-xs text-slate-700">{{ $row['doc_no'] }}</span></td>
                                    <td class="px-4 py-3 font-mono text-xs font-bold text-[#7F1D2D]">{{ $row['item_code'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $row['item_name'] ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $row['karat'] ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $row['weight_g'] > 0 ? number_format($row['weight_g'], 3) : '—' }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $money($row['cost']) }}</td>
                                    <td class="px-4 py-3"><span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $row['status_label'] }}</span></td>
                                    <td class="px-4 py-3 text-xs font-bold">
                                        @if (! $row['is_origin'])
                                            <span class="text-slate-400">—</span>
                                        @elseif ($row['payout_status'] === 'paid')
                                            <span class="text-[#16856B]">مسدد</span>
                                        @elseif ($row['current_status'] === 'sold')
                                            <span class="text-red-600">غير مسدد</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($rows->hasPages())
                    <div class="border-t border-slate-100 px-5 py-3">{{ $rows->onEachSide(1)->links() }}</div>
                @endif
            @endif
        </section>
    @empty
        <section class="rounded-2xl border border-slate-200/80 bg-white px-6 py-16 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="gem" class="h-7 w-7"></i></span>
            @if ($all)
                <h3 class="mt-4 font-bold text-slate-700">لا يوجد عملاء لديهم قطع مطابقة لهذه التصفية</h3>
                <p class="mt-1 text-xs text-slate-400">غيّر الحالة أو السداد أو الفترة وأعد المحاولة.</p>
            @else
                <h3 class="mt-4 font-bold text-slate-700">اختر عميلًا واحدًا أو أكثر لعرض قطعهم المسجّلة</h3>
                <p class="mt-1 text-xs text-slate-400">استخدم مربع البحث أعلاه، أو فعّل «كشف كامل لجميع العملاء».</p>
            @endif
        </section>
    @endforelse
</div>

@include('statements._customer-picker-script')
@endsection
