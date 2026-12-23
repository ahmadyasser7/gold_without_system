@php
    $partyName = $partyLedger['party']->name;
    $partyKind = $partyLedger['type'] === 'customer' ? 'العميل' : 'المورد';
    $balanceNote = $partyLedger['type'] === 'customer' ? 'الرصيد الجاري = مدين − دائن' : 'الرصيد الجاري = دائن − مدين';
@endphp
<section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:border print:shadow-none" data-testid="party-ledger">
    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D] print:hidden"><i data-lucide="users-round" class="h-4 w-4"></i></span>
        <div>
            <h2 class="font-bold text-slate-800">حركة {{ $partyKind }}: #{{ $partyLedger['party']->number }} — {{ $partyName }}</h2>
            <p class="mt-0.5 text-xs text-slate-400">{{ $partyLedger['rows']->count() }} حركة في كل الحسابات — {{ $balanceNote }}</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">التاريخ</th>
                    <th class="px-5 py-3.5">رقم القيد</th>
                    <th class="px-5 py-3.5">النوع</th>
                    <th class="px-5 py-3.5">الحساب</th>
                    <th class="px-5 py-3.5">البيان</th>
                    <th class="px-5 py-3.5">مدين</th>
                    <th class="px-5 py-3.5">دائن</th>
                    <th class="px-5 py-3.5">الرصيد</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @if ($from)
                    <tr class="bg-slate-50/60">
                        <td colspan="7" class="px-5 py-3 text-slate-500">رصيد مُرحّل من فترة سابقة</td>
                        <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($partyLedger['opening'], 2) }}</td>
                    </tr>
                @endif
                @forelse ($partyLedger['rows'] as $row)
                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]" data-testid="party-ledger-row">
                        <td class="px-5 py-3 text-slate-600">{{ $row['date'] }}</td>
                        <td class="px-5 py-3 font-mono text-xs font-bold text-slate-600">{{ $row['ref_no'] }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $row['type'] }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $row['account'] ?? '—' }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $row['note'] }}</td>
                        <td class="px-5 py-3 text-slate-700">{{ $row['debit'] > 0 ? number_format($row['debit'], 2) : '—' }}</td>
                        <td class="px-5 py-3 text-slate-700">{{ $row['credit'] > 0 ? number_format($row['credit'], 2) : '—' }}</td>
                        <td class="px-5 py-3 font-extrabold text-slate-800">{{ number_format($row['running_balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-6 py-12 text-center text-slate-400">لا توجد حركات لهذا الطرف ضمن الفترة.</td></tr>
                @endforelse
            </tbody>
            @if ($partyLedger['rows']->isNotEmpty())
                <tfoot>
                    <tr class="border-t-2 border-slate-100 bg-slate-50/60 font-extrabold text-slate-900">
                        <td class="px-5 py-3.5" colspan="5">الإجمالي / الرصيد الختامي</td>
                        <td class="px-5 py-3.5">{{ number_format($partyLedger['debit'], 2) }}</td>
                        <td class="px-5 py-3.5">{{ number_format($partyLedger['credit'], 2) }}</td>
                        <td class="px-5 py-3.5" data-testid="party-ledger-closing">{{ number_format($partyLedger['closing'], 2) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</section>
