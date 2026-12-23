{{--
    جدول عرض حركات كشف حساب عميل — مشترك بين صفحة "كشف حساب عميل"
    (resources/views/statements/customer.blade.php) وصفحة "تفاصيل العميل"
    الموحّدة (resources/views/customers/show.blade.php)، لتفادي تكرار الـMarkup.

    المتغيرات المتوقعة:
    - $entries: Collection حركات العميل (من PartyLedgerService::customerEntries)
    - $openingBalance: float رصيد مُرحّل من فترة سابقة (0 لو بدون فلترة تاريخ من)
    - $from: ?string تاريخ بداية الفلترة (null لو بدون فلترة)
--}}
@php
    $totalDebit = $entries->sum('debit');
    $totalCredit = $entries->sum('credit');
    $closingBalance = $openingBalance + $totalDebit - $totalCredit;
    $running = $openingBalance;
@endphp
<div class="overflow-x-auto">
    <table class="w-full min-w-[720px] text-sm">
        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
            <tr>
                <th class="px-5 py-3.5">التاريخ</th>
                <th class="px-5 py-3.5">المرجع</th>
                <th class="px-5 py-3.5">النوع</th>
                <th class="px-5 py-3.5">مدين (-)</th>
                <th class="px-5 py-3.5">دائن (+)</th>
                <th class="px-5 py-3.5">الرصيد</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @if ($from)
                <tr class="bg-slate-50/60">
                    <td class="px-5 py-3 text-slate-500" colspan="5">رصيد مُرحّل من فترة سابقة</td>
                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($openingBalance, 2) }}</td>
                </tr>
            @endif
            @forelse ($entries as $row)
                @php $running += $row['debit'] - $row['credit']; @endphp
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                    <td class="px-5 py-3.5 text-slate-600">{{ $row['date'] }}</td>
                    <td class="px-5 py-3.5 text-slate-600">{{ $row['ref_no'] }}</td>
                    <td class="px-5 py-3.5 text-slate-600">
                        <span class="block">{{ $row['type'] }}</span>
                        @if (! empty($row['note']))
                            <span class="mt-0.5 block text-[11px] font-semibold text-slate-400">{{ $row['note'] }}</span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 font-semibold text-[#7F1D2D]">{{ $row['debit'] > 0 ? number_format($row['debit'], 2) : '—' }}</td>
                    <td class="px-5 py-3.5 font-semibold text-[#16856B]">{{ $row['credit'] > 0 ? number_format($row['credit'], 2) : '—' }}</td>
                    <td class="px-5 py-3.5 font-bold text-slate-800">{{ number_format($running, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <i data-lucide="file-text" class="h-7 w-7"></i>
                        </span>
                        <h3 class="mt-4 font-bold text-slate-700">لا توجد حركات مالية بهذي الفترة</h3>
                        <p class="mt-1 text-xs text-slate-400">جرّب توسيع الفترة الزمنية أو إزالة الفلاتر.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($entries->isNotEmpty())
            <tfoot>
                <tr class="border-t-2 border-slate-100 bg-slate-50/60">
                    <td class="px-5 py-3.5 font-bold text-slate-700" colspan="3">الإجمالي / الرصيد الختامي</td>
                    <td class="px-5 py-3.5 font-bold text-[#7F1D2D]">{{ number_format($totalDebit, 2) }}</td>
                    <td class="px-5 py-3.5 font-bold text-[#16856B]">{{ number_format($totalCredit, 2) }}</td>
                    <td class="px-5 py-3.5 font-extrabold text-slate-900">{{ number_format($closingBalance, 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
