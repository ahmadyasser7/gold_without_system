@extends('layouts.app')

@section('title', 'قطع مستحقة الدفع')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "unpaid-items-hero", "title": "قطع مستحقة الدفع", "description": "قطع دخلت المخزون عبر سند عرض مؤجل وبيعت فعلًا، ولسا عليها مبلغ مستحق لصاحبها الأصلي (عميل أو مورد). اضغط \"سندات الصرف السابقة\" لمراجعة سندات الصرف المُصدرة سابقًا."},
    {"id": "unpaid-items-stats", "title": "ملخص المستحقات", "description": "عدد الأطراف (عملاء/موردين) الذين لهم مستحقات قائمة، عدد القطع المستحقة، وإجمالي المبلغ المستحق لهم جميعًا."},
    {"id": "unpaid-items-groups", "title": "المستحقات حسب الطرف", "description": "القطع مجمّعة هنا لكل طرف على حدة، مع نصيب الربح المحتسب للقطعة إن كانت التسوية مفعّلة عليها. اضغط \"إصدار سند صرف\" لتسديد كل مستحقات الطرف دفعة واحدة، أو \"صرف هذه القطعة\" لتسوية قطعة واحدة، ويمكن الدفع كاملًا أو على دفعات جزئية."}
]
</script>
@endpush
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="unpaid-items-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="hand-coins" class="h-4 w-4"></i>
                    إدارة المشتريات
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">قطع مستحقة الدفع</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">قطع دخلت عبر سند عرض وبيعت فعلًا ولسا عليها مستحق لصاحبها. اختر القطع التي تريد تسويتها وادفع كامل المبلغ أو جزءًا منه.</p>
            </div>

            <a href="{{ route('customer-payouts.index') }}"
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10">
                    <i data-lucide="banknote" class="h-4 w-4"></i>
                </span>
                سندات الصرف السابقة
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-onboarding-id="unpaid-items-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="users-round" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الأطراف</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($summary['parties']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="gem" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد القطع المستحقة</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($summary['items']) }}@if ($hasFilters)<span class="mr-1 text-xs font-semibold text-slate-400">من {{ number_format($summary['all_items']) }}</span>@endif</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D]">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">{{ $hasFilters ? 'إجمالي المستحق (حسب التصفية)' : 'إجمالي المبلغ المستحق' }}</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['total'], 2) }} <span class="text-[10px] font-semibold">ر.س</span>@if ($hasFilters)<span class="mr-1 text-xs font-semibold text-slate-400">من {{ number_format($summary['all_total'], 2) }}</span>@endif</p>
            </div>
        </div>
    </section>

    @if (session('error'))
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @php
        $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
        $label = 'mb-1.5 block text-xs font-semibold text-slate-600';
    @endphp

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="unpaid-items-filters">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i></span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">بحث وتصفية</h2>
                <p class="text-[11px] text-slate-400">ابحث بأي جزء من اسم الطرف أو كود القطعة أو رقم السند أو الفاتورة، أو بالمبلغ: <span class="font-mono" dir="ltr">&gt;5000</span> أعلى من 5000، <span class="font-mono" dir="ltr">&lt;2000</span> أقل من 2000</p>
            </div>
        </div>

        <form id="unpaidFilters" method="GET" action="{{ route('unpaid-items.index') }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-4">
                <label for="q" class="{{ $label }}">بحث ذكي</label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="q" type="search" name="q" value="{{ $f['q'] }}" autocomplete="off" placeholder="مثال: خالد خاتم، CWW000762، OV-2026-000012، &gt;5000 …"
                        class="{{ $field }} pe-10 ps-3.5">
                </div>
            </div>

            <div>
                <label for="party_type" class="{{ $label }}">نوع الطرف</label>
                <select id="party_type" name="party_type" data-autosubmit class="{{ $field }}">
                    <option value="all" @selected($f['partyType'] === 'all')>الكل</option>
                    <option value="customer" @selected($f['partyType'] === 'customer')>عملاء</option>
                    <option value="supplier" @selected($f['partyType'] === 'supplier')>موردون</option>
                </select>
            </div>
            <div>
                <label for="party" class="{{ $label }}">الطرف</label>
                <select id="party" name="party" data-autosubmit class="{{ $field }}">
                    <option value="">كل الأطراف</option>
                    @foreach ($partyOptions as $opt)
                        <option value="{{ $opt['value'] }}" @selected($f['party'] === $opt['value'])>{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="category_id" class="{{ $label }}">الصنف</label>
                <select id="category_id" name="category_id" data-autosubmit class="{{ $field }}">
                    <option value="">كل الأصناف</option>
                    @foreach ($categoryOptions as $opt)
                        <option value="{{ $opt['value'] }}" @selected((int) $f['categoryId'] === (int) $opt['value'])>{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="payout_status" class="{{ $label }}">حالة السداد</label>
                <select id="payout_status" name="payout_status" data-autosubmit class="{{ $field }}">
                    <option value="all" @selected($f['payoutStatus'] === 'all')>الكل</option>
                    <option value="unpaid" @selected($f['payoutStatus'] === 'unpaid')>غير مسدد</option>
                    <option value="partial" @selected($f['payoutStatus'] === 'partial')>مسدد جزئيًا</option>
                </select>
            </div>

            <div>
                <label for="from" class="{{ $label }}">بيعت من تاريخ</label>
                <input id="from" type="date" name="from" value="{{ $f['from'] }}" class="{{ $field }}">
            </div>
            <div>
                <label for="to" class="{{ $label }}">إلى تاريخ</label>
                <input id="to" type="date" name="to" value="{{ $f['to'] }}" class="{{ $field }}">
            </div>
            <div>
                <label for="min" class="{{ $label }}">المستحق من (ر.س)</label>
                <input id="min" type="number" step="0.01" min="0" name="min" value="{{ $f['min'] }}" dir="ltr" class="{{ $field }} text-left" placeholder="0.00">
            </div>
            <div>
                <label for="max" class="{{ $label }}">المستحق إلى (ر.س)</label>
                <input id="max" type="number" step="0.01" min="0" name="max" value="{{ $f['max'] }}" dir="ltr" class="{{ $field }} text-left" placeholder="0.00">
            </div>

            <div>
                <label for="sort" class="{{ $label }}">الترتيب</label>
                <select id="sort" name="sort" data-autosubmit class="{{ $field }}">
                    @foreach ($sorts as $key => $text)
                        <option value="{{ $key }}" @selected($f['sort'] === $key)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="per_page" class="{{ $label }}">عدد الصفوف</label>
                <select id="per_page" name="per_page" data-autosubmit class="{{ $field }}">
                    @foreach ([25, 50, 100, 200] as $size)
                        <option value="{{ $size }}" @selected($f['perPage'] === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-2">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                    <i data-lucide="filter" class="h-4 w-4"></i> تطبيق
                </button>
                @if ($hasFilters)
                    <a href="{{ route('unpaid-items.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i> إعادة تعيين
                    </a>
                @endif
            </div>
        </form>
    </section>

    @if ($summary['all_items'] === 0)
        <section class="rounded-2xl border border-slate-200/80 bg-white p-16 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <i data-lucide="hand-coins" class="h-7 w-7"></i>
            </span>
            <h3 class="mt-4 font-bold text-slate-700">لا توجد قطع مستحقة الدفع حاليًا</h3>
            <p class="mt-1 text-xs text-slate-400">هذي القائمة تُعبّى تلقائيًا لما تُباع قطعة دخلت عبر سند عرض مؤجل.</p>
        </section>
    @elseif ($rows->isEmpty())
        <section class="rounded-2xl border border-slate-200/80 bg-white p-14 text-center shadow-sm">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="search-x" class="h-6 w-6"></i></span>
            <h3 class="mt-4 font-bold text-slate-700">لا توجد قطع مطابقة لهذه التصفية</h3>
            <p class="mt-1 text-xs text-slate-400">غيّر كلمات البحث أو الفلاتر، أو أعد التعيين.</p>
        </section>
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="unpaid-items-groups">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] text-sm" id="unpaidTable">
                    <thead class="bg-slate-50 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-4 py-3">الطرف</th>
                            <th class="px-4 py-3">كود القطعة</th>
                            <th class="px-4 py-3">القطعة</th>
                            <th class="px-4 py-3">سند العرض</th>
                            <th class="px-4 py-3">البيع</th>
                            <th class="px-4 py-3">المبلغ المستحق</th>
                            <th class="px-4 py-3">السداد</th>
                            <th class="px-4 py-3 text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @php $previousParty = null; @endphp
                        @foreach ($rows as $row)
                            @php
                                $item = $row['item'];
                                $partyKey = $row['party_type'].'-'.$row['party_id'];
                                $newParty = $f['sort'] === 'party' && $previousParty !== null && $previousParty !== $partyKey;
                                $previousParty = $partyKey;
                                $partyUrl = route('customer-payouts.create', ['party_type' => $row['party_type'], 'party_id' => $row['party_id']]);
                            @endphp
                            <tr class="transition hover:bg-slate-50/60 {{ $newParty ? 'border-t-2 border-slate-200' : '' }}" data-row-party="{{ $partyKey }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#082F1A] text-xs font-extrabold text-[#D1D6DD]">{{ mb_substr($row['party_name'], 0, 1) }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-bold text-slate-800">{{ $row['party_name'] }}</p>
                                            <p class="text-[11px] text-slate-400">{{ $row['party_type'] === 'customer' ? 'عميل' : 'مورد' }} · إجمالي مستحقاته {{ number_format($partyTotals[$partyKey] ?? 0, 2) }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs font-bold text-slate-700">{{ $item->item_code }}</td>
                                <td class="px-4 py-3">
                                    <p class="text-slate-700">{{ $item->name ?: ($row['category'] ?? '—') }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $row['category'] }}@if ($item->karat) · عيار {{ $item->karat }}@endif</p>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($row['voucher'])
                                        <a href="{{ route('offer-vouchers.show', $row['voucher']) }}" class="font-mono text-xs font-bold text-[#7F1D2D] hover:underline">{{ $row['voucher']->voucher_no }}</a>
                                        <p class="text-[11px] text-slate-400">{{ $row['voucher']->voucher_date?->format('Y-m-d') }}</p>
                                        @if ($row['payout'])<a href="{{ route('customer-payouts.show', $row['payout']) }}" class="font-mono text-[11px] text-slate-400 hover:underline" data-testid="partial-payout-link">{{ $row['payout']->payout_no }}</a>@endif
                                    @else
                                        <p class="text-[11px] font-bold text-slate-500">قطعة قديمة</p>
                                        <a href="{{ route('customer-payouts.show', $row['payout']) }}" class="font-mono text-[11px] text-slate-400 hover:underline" data-testid="legacy-payout-link">{{ $row['payout']->payout_no }}</a>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-slate-700">{{ $row['sold_at'] ?? '—' }}</p>
                                    @if ($row['sale_no'])<p class="font-mono text-[11px] text-slate-400">{{ $row['sale_no'] }}</p>@endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold tabular-nums text-slate-800">{{ number_format($row['due'], 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></p>
                                    @if ($row['share'] > 0)<p class="mt-0.5 text-[11px] font-semibold text-[#16856B]">منها نصيب ربح {{ number_format($row['share'], 2) }}</p>@endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-lg px-2 py-1 text-[11px] font-bold {{ $row['payout_status'] === 'partial' ? 'bg-violet-50 text-violet-700' : 'bg-red-50 text-red-700' }}">{{ $item->payoutStatusLabel() }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if ($row['payout'])
                                        <a href="{{ route('customer-payouts.show', $row['payout']) }}" title="فتح سند الصرف لإضافة دفعة"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-extrabold text-white transition hover:bg-[#681825]">
                                            <i data-lucide="banknote" class="h-3.5 w-3.5"></i> سند الصرف
                                        </a>
                                        @else
                                        <a href="{{ route('customer-payouts.create', ['party_type' => $row['party_type'], 'party_id' => $row['party_id'], 'item_id' => $item->id]) }}" title="إصدار سند صرف لهذه القطعة"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-extrabold text-white transition hover:bg-[#681825]">
                                            <i data-lucide="banknote" class="h-3.5 w-3.5"></i> صرف القطعة
                                        </a>
                                        <a href="{{ $partyUrl }}" title="إصدار سند صرف لكل قطع هذا الطرف"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                                            <i data-lucide="users-round" class="h-3.5 w-3.5"></i> صرف الطرف
                                        </a>
                                        @endif
                                        <a href="{{ route('items.show', $item) }}" title="عرض القطعة"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50/80 text-xs font-bold text-slate-600">
                        <tr>
                            <td class="px-4 py-3" colspan="5">إجمالي {{ $hasFilters ? 'نتائج التصفية' : 'المستحقات' }} ({{ number_format($summary['items']) }} قطعة · {{ number_format($summary['parties']) }} طرف)</td>
                            <td class="px-4 py-3 tabular-nums text-[#7F1D2D]" colspan="3">{{ number_format($summary['total'], 2) }} ر.س</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @if ($rows->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">{{ $rows->onEachSide(1)->links() }}</div>
            @endif
        </section>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('unpaidFilters');
        if (!form) return;
        form.querySelectorAll('[data-autosubmit]').forEach(function (el) {
            el.addEventListener('change', function () { form.requestSubmit(); });
        });
    });
</script>
@endsection
