@extends('layouts.app')

@section('title', 'إقفال معرض '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-closing-create-warning", "title": "إقفال المعرض إجراء نهائي", "description": "الإقفال يُنفَّذ مرة واحدة نهاية المعرض: يُنشأ تقرير تسوية نهائي مُجمّد، وتتغير حالة المعرض إلى \"مُقفل\" ولا يمكن التراجع. قبل الإقفال يجب تحديد وجهة كل قطعة متبقية."},
    {"id": "exhibition-closing-create-products", "title": "وجهة القطع المتبقية", "description": "إلزامي: اختر وجهة لكل قطعة متبقية وإلا يُرفض الإقفال. قطع المخزون: ترجع للمخزون الرئيسي. القطع الخارجية: تُستلم كمخزون جديد (يلزم اختيار المستودع) أو ترجع للمورد. ولكل القطع: تحويل لمعرض آخر (يلزم اختيار المعرض)، أو تالفة، أو مفقودة، أو أرشفة. حقل المستودع أو المعرض يظهر حسب الوجهة."},
    {"id": "exhibition-closing-create-accounting", "title": "الترحيل المحاسبي", "description": "اختيار إلزامي (المحدد افتراضيًا: الترحيل). \"رحّل القيود الآن\" يرحّل كل مصروف مسودة وكل فاتورة بيع ومرتجع لم يُرحَّل بتاريخه الأصلي، فتنعكس بشجرة الحسابات والتقارير المالية (حدّد حسابات المعرض من صفحة تعديل المعرض قبل الإقفال). \"إبقاؤه سجلًا داخليًا\" لا ينشئ أي قيد."},
    {"id": "exhibition-closing-create-submit", "title": "تأكيد الإقفال", "description": "عند التأكيد (بعد رسالة تأكيد إضافية) تُنفَّذ وجهات القطع، ويُرحَّل المحاسبي لو اخترته، ويُنشأ تقرير التسوية وتصبح حالة المعرض \"مُقفل\"، ثم تنتقل لصفحة التقرير."}
]
</script>
@endpush
@php $field = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs outline-none transition focus:border-[#A8B0BB]'; @endphp
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.show', $exhibition),
        'title' => 'إقفال معرض '.$exhibition->name,
        'badge' => ['label' => 'إجراء نهائي', 'class' => 'bg-red-50 text-red-700'],
    ])

    @if ($errors->any() || session('error'))
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') ?: 'يوجد أخطاء بالنموذج.' }}
        </div>
    @endif

    @if (($uncountedCount ?? 0) > 0)
        <div class="flex items-start gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800">
            <i data-lucide="clipboard-list" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <span>تنبيه: فيه <b>{{ $uncountedCount }}</b> قطعة «من السعودية» ما انباعت وما دخلت أي سند جرد بعد المعرض — ستُعتبر «غير موجودة» بالطباعة. تقدر تسوي سند جرد لها قبل الإقفال، أو تكمل الإقفال عادي.</span>
        </div>
    @endif

    <div data-onboarding-id="exhibition-closing-create-warning" class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <span>يجب تحديد وجهة لكل قطعة متبقية قبل السماح بالإقفال. بعد الإقفال يُنشأ تقرير تسوية نهائي مُجمّد ولا يمكن التراجع.</span>
    </div>

    <form method="POST" action="{{ route('exhibitions.closing.store', $exhibition) }}" id="closingForm"
        data-confirm="هذا إجراء نهائي ولا يمكن التراجع عنه. متابعة الإقفال؟" data-confirm-tone="danger">
        @csrf

        @if ($remainingProducts->isEmpty())
            <div class="rounded-2xl border border-slate-200/80 bg-white p-8 text-center shadow-sm">
                <p class="text-sm text-slate-500">لا توجد قطع متبقية بالمعرض — يمكن الإقفال مباشرة.</p>
            </div>
        @else
            <section data-onboarding-id="exhibition-closing-create-products" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    <h2 class="text-sm font-bold text-slate-800">القطع المتبقية ({{ $remainingProducts->count() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-4 py-3">القطعة</th>
                                <th class="px-4 py-3">المصدر</th>
                                <th class="px-4 py-3">المتبقي</th>
                                <th class="px-4 py-3">الوجهة</th>
                                <th class="px-4 py-3">تفاصيل إضافية</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($remainingProducts as $product)
                                <tr data-product-row data-source="{{ $product->source_type }}">
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-800">{{ $product->name }}</p>
                                        <p class="font-mono text-[11px] text-slate-400">{{ $product->item_code }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">{{ $product->source_type === 'inventory' ? 'من المخزون' : 'خارجية' }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ $product->remaining_quantity }}</td>
                                    <td class="px-4 py-3">
                                        <x-search-select name="destinations[{{ $product->id }}][action]" label="الوجهة" :hideLabel="true" :required="true"
                                            :inputAttributes="['data-action-select' => true]"
                                            :options="collect($product->source_type === 'inventory'
                                                    ? [['id' => 'return_to_stock', 'label' => 'رجوع للمخزون الرئيسي']]
                                                    : [['id' => 'receive_as_stock', 'label' => 'استلام كمخزون جديد'], ['id' => 'return_to_supplier', 'label' => 'رجوع للمورد']])
                                                ->concat([
                                                    ['id' => 'transfer_to_exhibition', 'label' => 'تحويل لمعرض آخر'],
                                                    ['id' => 'damaged', 'label' => 'تالفة'],
                                                    ['id' => 'missing', 'label' => 'مفقودة'],
                                                    ['id' => 'archive', 'label' => 'أرشفة'],
                                                ])"
                                            placeholder="اختر..." searchPlaceholder="ابحث..." />
                                    </td>
                                    <td class="px-4 py-3">
                                        <div data-warehouse-select class="{{ $product->source_type !== 'external' ? 'hidden' : '' }}">
                                            <x-search-select name="destinations[{{ $product->id }}][target_warehouse_id]" label="المستودع" :hideLabel="true"
                                                :options="$warehouses->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name])"
                                                placeholder="اختر مستودعًا..." searchPlaceholder="ابحث..." />
                                        </div>
                                        <div data-exhibition-select class="hidden">
                                            <x-search-select name="destinations[{{ $product->id }}][target_exhibition_id]" label="المعرض" :hideLabel="true"
                                                :options="$otherActiveExhibitions->map(fn ($other) => ['id' => $other->id, 'label' => $other->name.' ('.$other->code.')'])"
                                                placeholder="اختر معرضًا..." searchPlaceholder="ابحث..." />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section data-onboarding-id="exhibition-closing-create-accounting" class="mt-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="book-text" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">الترحيل المحاسبي</h2>
            </div>
            <div class="space-y-3 p-5">
                <p class="text-xs leading-6 text-slate-500">كل مصاريف ومبيعات المعرض ما ترحّلت محاسبيًا لحد الآن. اختر الآن إذا تبي ترحّلها (كل مصروف/بيع بتاريخه الأصلي) وقت الإقفال، أو تخليها سجل داخلي بالمعرض بدون أي أثر بشجرة الحسابات.</p>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-[#A8B0BB] has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-[#7F1D2D]/[0.04]">
                    <input type="radio" name="post_accounting" value="1" class="mt-0.5" {{ old('post_accounting', '1') === '1' ? 'checked' : '' }}>
                    <span>
                        <span class="block text-sm font-bold text-slate-800">رحّل القيود المحاسبية الآن</span>
                        <span class="block text-xs text-slate-500">يُنشأ قيد لكل مصروف وكل عملية بيع/مرتجع بتاريخها الأصلي، وتنعكس بشجرة الحسابات والتقارير المالية.</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-[#A8B0BB] has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-[#7F1D2D]/[0.04]">
                    <input type="radio" name="post_accounting" value="0" class="mt-0.5" {{ old('post_accounting') === '0' ? 'checked' : '' }}>
                    <span>
                        <span class="block text-sm font-bold text-slate-800">إبقاء المعرض سجل داخلي فقط</span>
                        <span class="block text-xs text-slate-500">بدون أي قيد محاسبي — يبقى تقرير الإقفال والربحية متاح داخل المعرض فقط.</span>
                    </span>
                </label>
            </div>
        </section>

        @if ($cashBox && $cashBox->is_active)
            <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="banknote" class="h-4 w-4"></i></span>
                    <h2 class="text-sm font-bold text-slate-800">تسوية صندوق نقدية المعرض</h2>
                </div>
                <div class="space-y-3 p-5">
                    <p class="text-xs leading-6 text-slate-500">
                        رصيد "{{ $cashBox->name }}" التشغيلي الحالي: <b class="text-slate-700">{{ number_format($cashBoxOperationalBalance, 2) }}</b> ر.س.
                        @if ($cashBoxOperationalBalance > 0.01)
                            لازم تحويله لصندوق شركة حقيقي قبل إقفال المعرض — يُنفَّذ تحويل مُرحّل فورًا، ويُعطَّل صندوق المعرض بعده مباشرة.
                        @else
                            ما فيه رصيد يستحق التسوية — سيُعطَّل صندوق المعرض تلقائيًا عند الإقفال.
                        @endif
                    </p>
                    @if ($cashBoxOperationalBalance > 0.01)
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-search-select name="settle_cash_account_id" label="صندوق الشركة المستلم" :required="true" placeholder="اختر صندوقًا..." searchPlaceholder="ابحث..."
                                :selected="old('settle_cash_account_id')"
                                :options="$settlementCashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])" />
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ المراد تسويته <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0.01" name="settle_amount" value="{{ old('settle_amount', number_format($cashBoxOperationalBalance, 2, '.', '')) }}" required inputmode="decimal"
                                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs outline-none transition focus:border-[#A8B0BB]">
                                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400">ر.س</span>
                                </div>
                                <p class="mt-1 text-[11px] text-slate-400">افتراضيًا الرصيد التشغيلي الحالي — عدّله لو فيه فرق فعلي بالعد.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        <div class="mt-5 flex justify-end" data-onboarding-id="exhibition-closing-create-submit">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-6 py-3 text-sm font-extrabold text-white shadow-[0_8px_20px_rgba(220,38,38,.2)] transition hover:-translate-y-0.5 hover:bg-red-700">
                <i data-lucide="lock" class="h-4 w-4"></i>
                تأكيد الإقفال النهائي
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    document.querySelectorAll('[data-product-row]').forEach(function (row) {
        // action-select صار حقل ذكي (x-search-select) — القيمة الفعلية بحقل hidden جوّاه
        // (data-action-select عليه)، والوجهتين (warehouse/exhibition) صارت wrapper divs
        // حوالين حقلين ذكيين، والتعطيل يُطبَّق على زر الفتح (data-ss-toggle) مو على الحقل نفسه.
        var actionField = row.querySelector('[data-action-select]');
        var warehouseWrap = row.querySelector('[data-warehouse-select]');
        var exhibitionWrap = row.querySelector('[data-exhibition-select]');
        var warehouseToggle = warehouseWrap.querySelector('[data-ss-toggle]');
        var exhibitionToggle = exhibitionWrap.querySelector('[data-ss-toggle]');

        function updateVisibility() {
            var action = actionField.value;
            warehouseWrap.classList.toggle('hidden', action !== 'receive_as_stock');
            exhibitionWrap.classList.toggle('hidden', action !== 'transfer_to_exhibition');
            if (warehouseToggle) warehouseToggle.disabled = action !== 'receive_as_stock';
            if (exhibitionToggle) exhibitionToggle.disabled = action !== 'transfer_to_exhibition';
        }

        actionField.addEventListener('change', updateVisibility);
        updateVisibility();
    });

})();
</script>
@endsection
