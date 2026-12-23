@php
    $assetSections = [
        ['title' => 'الموجودات المتداولة', 'rows' => $currentAssets, 'total' => 'إجمالي الموجودات المتداولة'],
        ['title' => 'الموجودات غير المتداولة', 'rows' => $nonCurrentAssets, 'total' => 'إجمالي الموجودات غير المتداولة'],
    ];

    $liabilitySections = [
        ['title' => 'المطلوبات المتداولة', 'rows' => $currentLiabilities, 'total' => 'إجمالي المطلوبات المتداولة'],
        ['title' => 'المطلوبات غير المتداولة', 'rows' => $nonCurrentLiabilities, 'total' => 'إجمالي المطلوبات غير المتداولة'],
        ['title' => 'حقوق الملكية', 'rows' => $equityRows, 'total' => 'إجمالي حقوق الملكية'],
    ];
@endphp

<div class="space-y-6 p-5">
    <section>
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">الموجودات</h3>
            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-extrabold text-[#7F1D2D]">
                {{ number_format($assetRows->sum('balance'), 2) }}
            </span>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($assetSections as $section)
                @continue($section['rows']->isEmpty())
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                        <h4 class="text-sm font-extrabold text-slate-800">{{ $section['title'] }}</h4>
                    </div>
                    <table class="w-full min-w-[520px] text-right">
                        <thead>
                            <tr class="bg-white text-xs font-bold text-slate-500">
                                <th class="px-4 py-3">الكود</th>
                                <th class="px-4 py-3">البند</th>
                                <th class="px-4 py-3 text-left">الرصيد</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($section['rows'] as $row)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-bold text-slate-700">{{ $row['code'] }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ $row['name_ar'] }}</td>
                                    <td class="px-4 py-3 text-left text-sm font-extrabold">{{ number_format($row['balance'], 2) }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-emerald-50/60">
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-sm font-extrabold text-slate-900">{{ $section['total'] }}</td>
                                <td class="px-4 py-3 text-left text-sm font-extrabold text-[#7F1D2D]">{{ number_format($section['rows']->sum('balance'), 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
        <div class="mt-4 rounded-xl bg-[#7F1D2D] px-4 py-3 text-white">
            <div class="flex items-center justify-between gap-4 text-sm font-extrabold">
                <span>إجمالي الموجودات</span>
                <span>{{ number_format($assetRows->sum('balance'), 2) }}</span>
            </div>
        </div>
    </section>

    <section>
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">المطلوبات وحقوق الملكية</h3>
            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-extrabold text-[#7F1D2D]">
                {{ number_format($liabilityEquityTotal, 2) }}
            </span>
        </div>
        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($liabilitySections as $section)
                @continue($section['rows']->isEmpty())
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                        <h4 class="text-sm font-extrabold text-slate-800">{{ $section['title'] }}</h4>
                    </div>
                    <table class="w-full min-w-[420px] text-right">
                        <thead>
                            <tr class="bg-white text-xs font-bold text-slate-500">
                                <th class="px-4 py-3">الكود</th>
                                <th class="px-4 py-3">البند</th>
                                <th class="px-4 py-3 text-left">الرصيد</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($section['rows'] as $row)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-bold text-slate-700">{{ $row['code'] }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ $row['name_ar'] }}</td>
                                    <td class="px-4 py-3 text-left text-sm font-extrabold">{{ number_format($row['balance'], 2) }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-emerald-50/60">
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-sm font-extrabold text-slate-900">{{ $section['total'] }}</td>
                                <td class="px-4 py-3 text-left text-sm font-extrabold text-[#7F1D2D]">{{ number_format($section['rows']->sum('balance'), 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
        <div class="mt-4 rounded-xl bg-[#7F1D2D] px-4 py-3 text-white">
            <div class="flex items-center justify-between gap-4 text-sm font-extrabold">
                <span>إجمالي المطلوبات وحقوق الملكية</span>
                <span>{{ number_format($liabilityEquityTotal, 2) }}</span>
            </div>
        </div>
        @if (abs($balanceDifference) > 0.01)
            <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                <div class="flex items-center justify-between gap-4 text-sm font-extrabold text-amber-800">
                    <span>فرق يحتاج مراجعة</span>
                    <span>{{ number_format($balanceDifference, 2) }}</span>
                </div>
            </div>
        @endif
    </section>

    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4 text-center">
        <p class="text-xs font-bold text-slate-500">المبلغ الفارق</p>
        <p class="mt-1 text-lg font-extrabold {{ abs($balanceDifference) > 0.01 ? 'text-amber-700' : 'text-[#7F1D2D]' }}">
            {{ number_format($balanceDifference, 2) }}
        </p>
    </div>
</div>
