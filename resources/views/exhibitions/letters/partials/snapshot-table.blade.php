@php $s = $letter->snapshot; $currency = $letter->data['currency_label'] ?? ''; @endphp
<section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4">
        <h2 class="text-sm font-bold text-slate-800">جدول القطع (مجمّد وقت الإنشاء)</h2>
    </div>

    @if ($letter->stage === 'departure')
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">العيار</th>
                        <th class="px-4 py-2.5">العدد</th>
                        <th class="px-4 py-2.5">ذهب (جم)</th>
                        <th class="px-4 py-2.5">ذهب الصافي (جم)</th>
                        <th class="px-4 py-2.5">الألماس (جم)</th>
                        <th class="px-4 py-2.5">الحجر الملون (جم)</th>
                        <th class="px-4 py-2.5">القيمة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($s['rows'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-2.5">{{ $row['karat'] }}</td>
                            <td class="px-4 py-2.5">{{ $row['count'] }}</td>
                            <td class="px-4 py-2.5">{{ number_format($row['gold_weight'], 2) }}</td>
                            <td class="px-4 py-2.5">{{ number_format($row['net_gold_weight'], 2) }}</td>
                            <td class="px-4 py-2.5">{{ number_format($row['diamond_weight'], 2) }}</td>
                            <td class="px-4 py-2.5">{{ number_format($row['colored_stone_weight'], 2) }}</td>
                            <td class="px-4 py-2.5 font-bold">{{ number_format($row['value'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-slate-200 bg-slate-50/60 text-xs font-bold text-slate-700">
                    <tr>
                        <td class="px-4 py-2.5">الإجمالي</td>
                        <td class="px-4 py-2.5">{{ $s['total_count'] ?? 0 }}</td>
                        <td class="px-4 py-2.5">{{ number_format($s['total_gold_weight'] ?? 0, 2) }}</td>
                        <td colspan="3"></td>
                        <td class="px-4 py-2.5">{{ number_format($s['total_value'] ?? 0, 2) }} {{ $currency }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @else
        <div class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-x-reverse sm:divide-y-0">
            <div class="px-5 py-4 text-center">
                <p class="text-xs text-slate-400">الإجمالي المصدَّر</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $s['total_count'] ?? 0 }} <span class="text-xs font-normal text-slate-400">قطعة</span></p>
                <p class="text-xs text-slate-500">{{ number_format($s['total_gold_weight'] ?? 0, 2) }} جم ذهب — {{ number_format($s['total_value'] ?? 0, 2) }} {{ $currency }}</p>
            </div>
            <div class="px-5 py-4 text-center">
                <p class="text-xs text-slate-400">رجعت للمملكة</p>
                <p class="mt-1 text-lg font-extrabold text-emerald-700">{{ $s['remaining_count'] ?? 0 }} <span class="text-xs font-normal text-slate-400">قطعة</span></p>
                <p class="text-xs text-slate-500">{{ number_format($s['remaining_gold_weight'] ?? 0, 2) }} جم ذهب — {{ number_format($s['remaining_value'] ?? 0, 2) }} {{ $currency }}</p>
            </div>
            <div class="px-5 py-4 text-center">
                <p class="text-xs text-slate-400">بيعت بالخارج</p>
                <p class="mt-1 text-lg font-extrabold text-amber-700">{{ $s['sold_count'] ?? 0 }} <span class="text-xs font-normal text-slate-400">قطعة</span></p>
                <p class="text-xs text-slate-500">{{ number_format($s['sold_gold_weight'] ?? 0, 2) }} جم ذهب — {{ number_format($s['sold_value'] ?? 0, 2) }} {{ $currency }}</p>
            </div>
        </div>
    @endif
</section>
