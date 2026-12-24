<div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D] print:hidden"><i data-lucide="book-open" class="h-4 w-4"></i></span>
    <div>
        <h2 class="font-bold text-slate-800">{{ $ledger['account']->code }} — {{ $ledger['account']->name_ar }}</h2>
        <p class="mt-0.5 text-xs text-slate-400">{{ $ledger['rows']->count() }} حركة خلال الفترة</p>
    </div>
</div>
<div class="overflow-x-auto">
    <table class="w-full min-w-[780px] text-sm">
        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
            <tr>
                <th class="px-5 py-3.5">التاريخ</th>
                <th class="px-5 py-3.5">رقم القيد</th>
                <th class="px-5 py-3.5">الوصف</th>
                <th class="px-5 py-3.5">مدين</th>
                <th class="px-5 py-3.5">دائن</th>
                <th class="px-5 py-3.5">الرصيد</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @if ($from)
                <tr class="bg-slate-50/60">
                    <td colspan="5" class="px-5 py-3 text-slate-500">رصيد افتتاحي</td>
                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($ledger['opening_balance'], 2) }}</td>
                </tr>
            @endif
            @forelse ($ledger['rows'] as $row)
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                    <td class="px-5 py-3 text-slate-600">{{ $row['date'] }}</td>
                    <td class="px-5 py-3 font-mono text-xs font-bold text-slate-600">{{ $row['entry_no'] }}</td>
                    <td class="px-5 py-3 text-slate-600">{{ $row['description'] }}</td>
                    <td class="px-5 py-3 text-slate-700">{{ $row['debit'] > 0 ? number_format($row['debit'], 2) : '—' }}</td>
                    <td class="px-5 py-3 text-slate-700">{{ $row['credit'] > 0 ? number_format($row['credit'], 2) : '—' }}</td>
                    <td class="px-5 py-3 font-extrabold text-slate-800">{{ number_format($row['running_balance'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <i data-lucide="book-open" class="h-7 w-7"></i>
                        </span>
                        <h3 class="mt-4 font-bold text-slate-700">لا توجد حركات بهذي الفترة</h3>
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($ledger['rows']->isNotEmpty())
            <tfoot>
                <tr class="border-t-2 border-slate-100 bg-slate-50/60 font-extrabold text-slate-900" data-testid="gl-account-totals">
                    <td class="px-5 py-3.5" colspan="3">الإجمالي / الرصيد الختامي</td>
                    <td class="px-5 py-3.5" data-testid="gl-total-debit">{{ number_format($ledger['total_debit'], 2) }}</td>
                    <td class="px-5 py-3.5" data-testid="gl-total-credit">{{ number_format($ledger['total_credit'], 2) }}</td>
                    <td class="px-5 py-3.5" data-testid="gl-closing">{{ number_format($ledger['closing_balance'], 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
