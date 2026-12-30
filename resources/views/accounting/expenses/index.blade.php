@extends('layouts.app')

@section('title', 'المصروفات')

@section('content')
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
    ];
    $hasActiveFilters = $search !== '' || $status !== 'all' || $filters['account'] || $filters['date_from'] || $filters['date_to'];
    $canNew = current_employee_can_route('accounting.expenses.store');
    $canPost = current_employee_can_route('accounting.expenses.post');
    $canCancel = current_employee_can_route('accounting.expenses.cancel');
    $inputCls = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $accountOptions = $expenseAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->code.' — '.$a->name_ar]);
@endphp

<div class="mx-auto max-w-[1600px]">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <aside class="space-y-5 lg:col-span-1">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]">
                <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
                <div class="relative">
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="landmark" class="h-4 w-4"></i>
                        الحسابات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">المصروفات</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">مصروفات المحل المدفوعة من الصندوق (إيجار، كهرباء، صيانة…) مع ضريبة المدخلات إن وُجدت.</p>
                    @if ($canNew)
                        <button type="button" data-open-expense-modal
                            class="group mt-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                                <i data-lucide="plus" class="h-4 w-4"></i>
                            </span>
                            مصروف جديد
                        </button>
                    @endif
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-testid="expenses-summary">
                @foreach ([
                    ['receipt', 'bg-slate-100 text-slate-600', 'عدد المصروفات', number_format($summary['total']), 'text-slate-800'],
                    ['circle-alert', 'bg-amber-50 text-amber-600', 'مسودات', number_format($summary['draft']), 'text-amber-700'],
                    ['wallet', 'bg-emerald-50 text-[#16856B]', 'المُرحّل (قبل الضريبة)', number_format($summary['posted_amount'], 2), 'text-[#16856B]'],
                    ['percent', 'bg-blue-50 text-blue-600', 'ضريبة المدخلات', number_format($summary['posted_vat'], 2), 'text-blue-700'],
                    ['banknote', 'bg-slate-100 text-slate-600', 'المدفوع من الصناديق', number_format($summary['posted_total'], 2), 'text-slate-800'],
                ] as $i => [$icon, $iconCls, $label, $value, $tone])
                    @if ($i)<div class="border-t border-slate-100"></div>@endif
                    <div class="flex items-center gap-3 p-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $iconCls }}"><i data-lucide="{{ $icon }}" class="h-5 w-5"></i></span>
                        <p class="min-w-0 flex-1 text-xs font-medium text-slate-500">{{ $label }}</p>
                        <p class="shrink-0 text-lg font-extrabold tabular-nums {{ $tone }}">{{ $value }}</p>
                    </div>
                @endforeach
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <form method="GET" class="space-y-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="الرقم أو البيان أو المورد..." class="{{ $inputCls }}">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $inputCls }}">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $inputCls }}">
                        </div>
                    </div>
                    <x-search-select id="ex_account" name="account" label="حساب المصروف" :selected="$filters['account']"
                        :options="collect([['id' => '', 'label' => 'كل الحسابات']])->merge($accountOptions)->all()" placeholder="كل الحسابات" searchPlaceholder="ابحث..." />
                    <x-search-select id="ex_status" name="status" label="الحالة" :selected="$status"
                        :options="[['id' => 'all', 'label' => 'كل الحالات'], ['id' => 'draft', 'label' => 'مسودة'], ['id' => 'posted', 'label' => 'مُرحّل'], ['id' => 'canceled', 'label' => 'ملغى']]"
                        placeholder="كل الحالات" searchPlaceholder="ابحث..." />
                    <div class="flex gap-2 pt-1">
                        <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                            <i data-lucide="filter" class="h-4 w-4"></i> تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('accounting.expenses.index') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </aside>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="list" class="h-4 w-4"></i></span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة المصروفات</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($expenses->total()) عرض {{ $expenses->firstItem() }}–{{ $expenses->lastItem() }} من أصل {{ $expenses->total() }} مصروف @else لا توجد نتائج للعرض @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-sm" data-testid="expenses-table">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-4 py-3.5">الرقم</th>
                            <th class="px-4 py-3.5">التاريخ</th>
                            <th class="px-4 py-3.5">البيان</th>
                            <th class="px-4 py-3.5">حساب المصروف</th>
                            <th class="px-4 py-3.5">الصندوق</th>
                            <th class="px-4 py-3.5 text-left">الصافي</th>
                            <th class="px-4 py-3.5 text-left">الضريبة</th>
                            <th class="px-4 py-3.5 text-left">الإجمالي</th>
                            <th class="px-4 py-3.5">الحالة</th>
                            <th class="px-4 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($expenses as $e)
                            @php $st = $statusStyles[$e->status] ?? $statusStyles['draft']; @endphp
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-700">{{ $e->expense_no }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ $e->expense_date?->format('Y/m/d') }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $e->description }}
                                    @if ($e->vendor_name)<span class="block text-[11px] text-slate-400">{{ $e->vendor_name }}@if ($e->vendor_vat_number) · {{ $e->vendor_vat_number }}@endif</span>@endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $e->expenseAccount?->name_ar }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $e->cashAccount?->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums text-slate-700">{{ number_format($e->amount, 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums {{ (float) $e->vat_amount > 0 ? 'text-blue-700' : 'text-slate-300' }}">{{ number_format($e->vat_amount, 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-left font-bold tabular-nums text-slate-800">{{ number_format($e->total, 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}"><span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>{{ $st['label'] }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        @if ($e->status === 'draft' && $canPost)
                                            <form method="POST" action="{{ route('accounting.expenses.post', $e) }}" data-confirm="ترحيل المصروف {{ $e->expense_no }}؟">
                                                @csrf @method('PATCH')
                                                <button type="submit" title="ترحيل" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-emerald-50 hover:text-[#16856B]"><i data-lucide="check-circle" class="h-[17px] w-[17px]"></i></button>
                                            </form>
                                        @endif
                                        @if ($e->status !== 'canceled' && $canCancel)
                                            <form method="POST" action="{{ route('accounting.expenses.cancel', $e) }}" data-confirm="{{ $e->status === 'posted' ? 'إلغاء المصروف المُرحّل بقيد عكسي بنفس تاريخه؟' : 'إلغاء هذه المسودة؟' }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" title="إلغاء" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-red-50 hover:text-red-700"><i data-lucide="x-circle" class="h-[17px] w-[17px]"></i></button>
                                            </form>
                                        @endif
                                        @if ($e->status === 'canceled')<span class="text-slate-300">—</span>@endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'receipt' }}" class="h-7 w-7"></i></span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد مصروفات بعد' }}</h3>
                                    @if (! $hasActiveFilters && $canNew)
                                        <button type="button" data-open-expense-modal class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline"><i data-lucide="plus" class="h-4 w-4"></i> تسجيل أول مصروف</button>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($expenses->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">{{ $expenses->onEachSide(1)->links() }}</div>
            @endif
        </section>
    </div>
</div>

@if ($canNew)
<dialog id="expenseCreateModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl"
    @if ($errors->any() && old('_form') === 'expense') data-open-on-load @endif>
    <form method="POST" action="{{ route('accounting.expenses.store') }}" class="flex max-h-[calc(100vh-3rem)] flex-col" data-testid="expense-form">
        @csrf
        <input type="hidden" name="_form" value="expense">
        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm"><i data-lucide="receipt" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">مصروف جديد</h2>
                    <p class="mt-0.5 text-xs text-slate-400">يُدفع من الصندوق ويُقيَّد على حساب المصروف</p>
                </div>
            </div>
            <button type="button" data-close-expense-modal aria-label="إغلاق" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
            @if ($errors->any() && old('_form') === 'expense')
                <div class="rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">{{ $errors->first() }}</div>
            @endif
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">البيان <b class="text-red-600">*</b></label>
                <input type="text" name="description" value="{{ old('description') }}" maxlength="255" required placeholder="مثال: إيجار المحل لشهر ديسمبر" class="{{ $inputCls }}">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-search-select name="expense_account_id" label="حساب المصروف" placeholder="اختر الحساب..." searchPlaceholder="ابحث بالاسم أو الرقم..."
                    :selected="old('expense_account_id')" :options="$accountOptions" />
                <x-search-select name="cash_account_id" label="الصندوق" placeholder="اختر الصندوق..." searchPlaceholder="ابحث باسم الصندوق..."
                    :selected="old('cash_account_id', $cashAccounts->count() === 1 ? $cashAccounts->first()->id : null)" :options="$cashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])" />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">التاريخ <b class="text-red-600">*</b></label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d')) }}" required class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ <b class="text-red-600">*</b></label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="ex_amount" value="{{ old('amount') }}" required inputmode="decimal" placeholder="0.00" class="{{ $inputCls }} font-bold">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الضريبة</label>
                    <select name="tax_mode" id="ex_tax" class="{{ $inputCls }}">
                        @foreach (\App\Models\Expense::TAX_MODES as $k => $l)
                            <option value="{{ $k }}" @selected(old('tax_mode', 'none') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 rounded-xl bg-slate-50 px-4 py-3 text-center text-xs" id="ex_preview">
                <div><p class="text-slate-400">الصافي</p><p class="mt-0.5 font-extrabold tabular-nums text-slate-700" data-v="net">0.00</p></div>
                <div><p class="text-slate-400">الضريبة</p><p class="mt-0.5 font-extrabold tabular-nums text-blue-700" data-v="vat">0.00</p></div>
                <div><p class="text-slate-400">من الصندوق</p><p class="mt-0.5 font-extrabold tabular-nums text-[#7F1D2D]" data-v="total">0.00</p></div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المورد (اختياري)</label>
                    <input type="text" name="vendor_name" value="{{ old('vendor_name') }}" maxlength="150" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الرقم الضريبي للمورد</label>
                    <input type="text" name="vendor_vat_number" value="{{ old('vendor_vat_number') }}" maxlength="20" dir="ltr" class="{{ $inputCls }} text-left">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الفاتورة / المرجع</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" maxlength="100" class="{{ $inputCls }}">
                </div>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                <textarea name="notes" rows="2" maxlength="1000" class="{{ $inputCls }} resize-none">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-expense-modal class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</button>
            <button type="submit" class="rounded-xl border border-[#7F1D2D]/20 bg-white px-5 py-2.5 text-sm font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/5">حفظ كمسودة</button>
            @if ($canPost)
                <button type="submit" name="post_now" value="1" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                    <i data-lucide="check" class="h-4 w-4"></i> حفظ وترحيل
                </button>
            @endif
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('expenseCreateModal');
        if (!modal) return;
        function openModal() { if (!modal.open) modal.showModal(); document.body.classList.add('overflow-hidden'); }
        function closeModal() { modal.close(); document.body.classList.remove('overflow-hidden'); }
        document.querySelectorAll('[data-open-expense-modal]').forEach(function (b) { b.addEventListener('click', openModal); });
        document.querySelectorAll('[data-close-expense-modal]').forEach(function (b) { b.addEventListener('click', closeModal); });
        modal.addEventListener('cancel', function () { document.body.classList.remove('overflow-hidden'); });
        modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
        if (modal.hasAttribute('data-open-on-load')) openModal();

        // معاينة الصافي/الضريبة/الإجمالي (نفس حساب Expense::split بالخادم)
        var amount = document.getElementById('ex_amount'), tax = document.getElementById('ex_tax'), box = document.getElementById('ex_preview');
        function r2(n) { return Math.round(n * 100) / 100; }
        function preview() {
            var a = r2(parseFloat(amount.value) || 0), net = a, vat = 0, total = a;
            if (tax.value === 'inclusive') { vat = r2(a * 0.15 / 1.15); net = r2(a - vat); }
            else if (tax.value === 'exclusive') { vat = r2(a * 0.15); total = r2(a + vat); }
            [['net', net], ['vat', vat], ['total', total]].forEach(function (p) { box.querySelector('[data-v="' + p[0] + '"]').textContent = p[1].toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); });
        }
        amount.addEventListener('input', preview); tax.addEventListener('change', preview); preview();
    });
</script>
@endif
@endsection
