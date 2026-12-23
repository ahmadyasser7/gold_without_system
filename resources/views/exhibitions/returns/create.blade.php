@extends('layouts.app')

@section('title', 'مرتجع بمعرض — '.$sale->sale_no)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-return-create-lines", "title": "القطع المرتجعة", "description": "إلزامي: علّم قطعة واحدة على الأقل من قطع الفاتورة. عند تعليم القطعة يُفعَّل حقلا الكمية (لا تزيد عن المتاح للإرجاع) والوجهة، وكلاهما إلزامي لكل قطعة معلّمة: تبقى بالمعرض، أو ترجع للمخزون الرئيسي (لقطع المخزون فقط)، أو تالفة، أو مُستبعدة نهائيًا."},
    {"id": "exhibition-return-create-refund", "title": "طريقة الاسترجاع", "description": "طريقة الاسترجاع إلزامية (نقدي، شبكة، تحويل، مختلط، رصيد بالمتجر، آخر). الملاحظات اختيارية."},
    {"id": "exhibition-return-create-actions", "title": "حفظ المرتجع", "description": "المرتجع نهائي بمجرد الحفظ ولا يمكن التراجع عنه، فراجع القطع والكميات والوجهات قبل الضغط على \"حفظ المرتجع\"."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[1200px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibition-sales.show', $sale),
        'title' => 'مرتجع لفاتورة '.$sale->sale_no,
    ])

    @if ($errors->any() || session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            @if (session('error'))
                {{ session('error') }}
            @else
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('exhibition-returns.store', $sale) }}">
        @csrf
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-1">
                <section data-onboarding-id="exhibition-return-create-refund" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div>
                        <x-search-select name="refund_method" label="طريقة الاسترجاع *" :required="true"
                            :selected="old('refund_method', 'cash')"
                            :options="[
                                ['id' => 'cash', 'label' => 'نقدي'],
                                ['id' => 'card', 'label' => 'شبكة'],
                                ['id' => 'transfer', 'label' => 'تحويل'],
                                ['id' => 'mixed', 'label' => 'مختلط'],
                                ['id' => 'store_credit', 'label' => 'رصيد بالمتجر'],
                                ['id' => 'other', 'label' => 'آخر'],
                            ]"
                            placeholder="اختر..." searchPlaceholder="ابحث..." />
                    </div>
                    <div class="mt-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                        <textarea name="notes" rows="3" class="{{ $field }}"></textarea>
                    </div>
                </section>

                <section data-onboarding-id="exhibition-return-create-actions" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-extrabold text-white shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:bg-[#681825]">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        حفظ المرتجع
                    </button>
                    <p class="mt-2.5 flex items-start gap-1.5 text-[11px] leading-5 text-slate-400">
                        <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                        المرتجع نهائي بمجرد الحفظ ولا يمكن التراجع عنه.
                    </p>
                </section>
            </div>

            <section data-onboarding-id="exhibition-return-create-lines" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    <h2 class="text-sm font-bold text-slate-800">قطع الفاتورة</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="w-10 px-4 py-3"></th>
                                <th class="px-3 py-3">القطعة</th>
                                <th class="px-3 py-3">المتاح للإرجاع</th>
                                <th class="px-3 py-3">الكمية</th>
                                <th class="px-3 py-3">الوجهة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sale->lines as $line)
                                @php $availableQty = $line->qty - $line->returnedQty(); @endphp
                                @if ($availableQty > 0)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <input type="checkbox" data-line-toggle data-line-id="{{ $line->id }}" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-bold text-slate-800">{{ $line->exhibitionProduct->name }}</p>
                                            <p class="font-mono text-[11px] text-slate-400">{{ $line->exhibitionProduct->item_code }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-xs text-slate-600">{{ $availableQty }}</td>
                                        <td class="px-3 py-3">
                                            <input type="number" min="1" max="{{ $availableQty }}" value="{{ $availableQty }}" disabled
                                                data-qty-input data-name="lines[{{ $line->id }}][qty]"
                                                class="w-20 rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] disabled:bg-slate-100">
                                        </td>
                                        <td class="px-3 py-3">
                                            <x-search-select name="" label="الوجهة" :hideLabel="true" :disabled="true"
                                                :inputAttributes="['data-return-to-input' => true, 'data-name' => 'lines['.$line->id.'][return_to]']"
                                                :selected="'exhibition_stock'"
                                                :options="collect([['id' => 'exhibition_stock', 'label' => 'تبقى بالمعرض']])
                                                    ->when($line->exhibitionProduct->source_type === 'inventory', fn ($c) => $c->push(['id' => 'main_inventory', 'label' => 'ترجع للمخزون الرئيسي']))
                                                    ->concat([['id' => 'damaged', 'label' => 'تالفة'], ['id' => 'excluded', 'label' => 'مُستبعدة نهائيًا']])"
                                                placeholder="اختر..." searchPlaceholder="ابحث..." />
                                            <input type="hidden" data-line-id-input value="{{ $line->id }}">
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </form>
</div>

<script>
(function () {
    var form = document.querySelector('form');
    var hiddenInputsContainer = document.createElement('div');
    form.appendChild(hiddenInputsContainer);

    document.querySelectorAll('[data-line-toggle]').forEach(function (checkbox) {
        var row = checkbox.closest('tr');
        var qtyInput = row.querySelector('[data-qty-input]');
        var returnToInput = row.querySelector('[data-return-to-input]');
        // return_to صار حقل ذكي — returnToInput هو حقل الـhidden جوّاه (يحمل القيمة الفعلية)،
        // وتعطيل الحقل بصريًا لازم يُطبَّق على زر الفتح (data-ss-toggle) مو على الـhidden نفسه.
        var returnToWrap = returnToInput.closest('[data-search-select]');
        var returnToToggle = returnToWrap ? returnToWrap.querySelector('[data-ss-toggle]') : null;

        checkbox.addEventListener('change', function () {
            qtyInput.disabled = !checkbox.checked;
            returnToInput.disabled = !checkbox.checked;
            if (returnToToggle) returnToToggle.disabled = !checkbox.checked;
            qtyInput.name = checkbox.checked ? qtyInput.dataset.name : '';
            returnToInput.name = checkbox.checked ? returnToInput.dataset.name : '';

            var lineIdInput = row.querySelector('[data-line-id-input]');
            var existingIdField = row.querySelector('[data-line-id-field]');
            if (checkbox.checked && !existingIdField) {
                var idField = document.createElement('input');
                idField.type = 'hidden';
                idField.setAttribute('data-line-id-field', '1');
                idField.name = 'lines[' + lineIdInput.value + '][exhibition_sale_item_id]';
                idField.value = lineIdInput.value;
                row.appendChild(idField);
            } else if (!checkbox.checked && existingIdField) {
                existingIdField.remove();
            }
        });
    });

    form.addEventListener('submit', function (e) {
        if (!document.querySelector('[data-line-toggle]:checked')) {
            e.preventDefault();
            alert('اختر قطعة واحدة على الأقل للإرجاع.');
        }
    });
})();
</script>
@endsection
