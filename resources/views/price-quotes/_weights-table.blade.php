{{-- أسطر العرض مع حقل وزن لكل سطر بقي منه شيء: للتحويل لفاتورة وللمرتجع. --}}
<div data-weights-table>
    <div class="overflow-x-auto">
        <table class="w-full text-sm sm:min-w-[800px]">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="px-2 py-3 sm:px-4">التصنيف / البيان</th><th class="hidden px-2 py-3 sm:px-3 sm:table-cell">الوزن المعروض</th><th class="hidden px-2 py-3 sm:px-3 sm:table-cell">السعر (ر.س)</th>
                    <th class="px-2 py-3 sm:px-3">لدى العميل</th><th class="px-2 py-3 sm:px-3">{{ $inputLabel }}</th><th class="px-2 py-3 sm:px-3">القيمة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($quote->lines as $line)
                    @php $remaining = $progress['lines'][$line->id]['remaining']; @endphp
                    <tr data-weight-row data-weight="{{ (float) $line->weight_g }}" data-price="{{ (float) $line->price }}">
                        <td class="px-2 py-3 sm:px-4 text-xs font-bold text-slate-700">{{ $line->category?->name }}@if ($line->description) <span class="font-normal text-slate-400">— {{ $line->description }}</span>@endif</td>
                        <td class="hidden px-2 py-3 sm:px-3 tabular-nums text-slate-600 sm:table-cell">{{ number_format((float) $line->weight_g, 3) }}</td>
                        <td class="hidden px-2 py-3 sm:px-3 tabular-nums text-slate-600 sm:table-cell">{{ number_format((float) $line->price, 2) }}</td>
                        <td class="px-2 py-3 sm:px-3 tabular-nums text-slate-600">{{ number_format($remaining, 3) }}</td>
                        <td class="px-2 py-3 sm:px-3">
                            @if ($remaining > 0)
                                <input type="number" name="weights[{{ $line->id }}]" value="{{ old('weights.'.$line->id) }}" step="0.001" min="0" max="{{ number_format($remaining, 3, '.', '') }}" lang="en" dir="ltr" data-weight-input
                                    class="w-20 rounded-lg sm:w-32 border border-slate-200 bg-slate-50/70 px-3 py-2 text-left text-sm tabular-nums">
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-2 py-3 sm:px-3 font-bold tabular-nums text-[#14532D]" data-weight-value>0.00</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
        <button type="button" data-weights-fill class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">اختيار كل الباقي</button>
        <p class="text-sm font-bold text-slate-700">الإجمالي: <span data-weights-total class="tabular-nums">0.00</span> ر.س</p>
    </div>
</div>
<script>
(function () {
    document.querySelectorAll('[data-weights-table]').forEach(function (root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';
        function recalc() {
            var total = 0;
            root.querySelectorAll('[data-weight-row]').forEach(function (row) {
                var input = row.querySelector('[data-weight-input]');
                var w = input ? (parseFloat(input.value) || 0) : 0;
                var value = Math.round((parseFloat(row.dataset.price) * w / parseFloat(row.dataset.weight) + Number.EPSILON) * 100) / 100;
                total += value;
                row.querySelector('[data-weight-value]').textContent = value.toFixed(2);
            });
            root.querySelector('[data-weights-total]').textContent = total.toFixed(2);
        }
        root.addEventListener('input', recalc);
        root.querySelector('[data-weights-fill]').addEventListener('click', function () {
            root.querySelectorAll('[data-weight-input]').forEach(function (input) { input.value = input.max; });
            recalc();
        });
        recalc();
    });
})();
</script>
