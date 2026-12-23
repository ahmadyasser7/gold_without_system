@extends('layouts.app')

@section('title', 'سند صرف عميل جديد')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $selectedIds = collect(old('item_ids', request('item_id') ? [request('item_id')] : []))->map(fn ($id) => (int) $id);
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="relative">
            <a href="{{ route('unpaid-items.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i> القطع مستحقة الدفع
            </a>
            <h1 class="text-2xl font-extrabold tracking-tight">سند صرف لـ {{ $party->name }}</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">اختر القطع التي تريد تسويتها وحدد مبلغ الدفعة الحالية. يمكن إكمال المتبقي لاحقًا من تفاصيل السند.</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('customer-payouts.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="party_type" value="{{ $partyType }}">
        <input type="hidden" name="party_id" value="{{ $party->id }}">

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">اختيار القطع</h2>
                    <p class="mt-0.5 text-[11px] text-slate-400">لن تدخل القطعة في سند آخر بعد إنشاء هذه التسوية.</p>
                </div>
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-600">
                    <input type="checkbox" id="select-all-items" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"> تحديد الكل
                </label>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr><th class="w-12 px-5 py-3.5"></th><th class="px-5 py-3.5">كود القطعة</th><th class="px-5 py-3.5">القطعة</th><th class="px-5 py-3.5">تفصيل المستحق</th><th class="px-5 py-3.5">إجمالي المستحق</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            @php $share = $breakdowns->get($item->id); @endphp
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5"><input type="checkbox" name="item_ids[]" value="{{ $item->id }}" data-payout-item data-due="{{ number_format($share['total_due'], 2, '.', '') }}" @checked($selectedIds->contains($item->id)) class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"></td>
                                <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#7F1D2D]">{{ $item->item_code }}</td>
                                <td class="px-5 py-3.5 font-bold text-slate-700">{{ $item->name ?: ($item->category->name ?? '—') }}</td>
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold {{ $share['cost'] > 0 ? 'text-slate-700' : 'text-slate-400' }}">{{ $share['cost'] > 0 ? 'التكلفة: '.number_format($share['cost'], 2) : 'التكلفة مسددة مسبقًا' }}</p>
                                    @if ($share['percent'] !== null)<p class="mt-1 text-xs font-semibold text-[#16856B]">نصيب الربح ({{ number_format($share['percent'], 2) }}%): {{ number_format($share['share'], 2) }}</p>@endif
                                </td>
                                <td class="px-5 py-3.5 font-extrabold text-[#7F1D2D]">{{ number_format($share['total_due'], 2) }} ر.س</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-2">
                <div class="mb-4 flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="wallet" class="h-4 w-4"></i></span><h2 class="text-sm font-bold text-slate-800">بيانات الدفعة الأولى</h2></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الدفعة</label><input type="date" name="payout_date" value="{{ old('payout_date', now()->format('Y-m-d')) }}" required class="{{ $field }}"></div>
                    <div><x-search-select name="cash_account_id" label="الصندوق" :required="true" :selected="old('cash_account_id')" :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])" placeholder="اختر صندوق..." searchPlaceholder="ابحث..." /></div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ الدفعة الحالية</label>
                        <div class="relative"><input type="number" name="payment_amount" id="payment-amount" value="{{ old('payment_amount') }}" min="0.01" step="0.01" required class="{{ $field }} pe-14" placeholder="0.00"><span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-[11px] font-bold text-slate-400">ر.س</span></div>
                        <p class="mt-1 text-[11px] text-slate-400">الحد الأعلى هو إجمالي القطع المحددة.</p>
                    </div>
                </div>
                <div class="mt-4"><label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات الدفعة</label><textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes') }}</textarea></div>
            </section>

            <aside class="rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.035] p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">ملخص السند</p>
                <div class="mt-4 space-y-3">
                    <div class="flex items-center justify-between text-sm"><span class="text-slate-500">القطع المحددة</span><span id="selected-items-count" class="font-extrabold text-slate-800">0</span></div>
                    <div class="flex items-center justify-between border-t border-[#7F1D2D]/10 pt-3"><span class="text-sm font-bold text-slate-600">إجمالي المستحق</span><span class="text-lg font-extrabold text-[#7F1D2D]"><span id="selected-items-total">0.00</span> <small class="text-[10px]">ر.س</small></span></div>
                </div>
                <button type="submit" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-extrabold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15"><i data-lucide="check-circle" class="h-4 w-4"></i> حفظ وترحيل الدفعة</button>
                <a href="{{ route('unpaid-items.index') }}" class="mt-2 inline-flex w-full items-center justify-center rounded-xl px-4 py-2 text-xs font-bold text-slate-500 hover:bg-white">إلغاء</a>
            </aside>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var itemInputs = Array.from(document.querySelectorAll('[data-payout-item]'));
    var selectAll = document.getElementById('select-all-items');
    var amountInput = document.getElementById('payment-amount');
    var countOutput = document.getElementById('selected-items-count');
    var totalOutput = document.getElementById('selected-items-total');
    function updateSummary() {
        var selected = itemInputs.filter(function (input) { return input.checked; });
        var total = Math.round(selected.reduce(function (sum, input) { return sum + (parseFloat(input.dataset.due) || 0); }, 0) * 100) / 100;
        countOutput.textContent = selected.length;
        totalOutput.textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        amountInput.max = total.toFixed(2);
        selectAll.checked = selected.length === itemInputs.length && itemInputs.length > 0;
        selectAll.indeterminate = selected.length > 0 && selected.length < itemInputs.length;
    }
    itemInputs.forEach(function (input) { input.addEventListener('change', updateSummary); });
    selectAll.addEventListener('change', function () { itemInputs.forEach(function (input) { input.checked = selectAll.checked; }); updateSummary(); });
    updateSummary();
});
</script>
@endsection
