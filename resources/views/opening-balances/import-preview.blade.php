@extends('layouts.app')

@section('title', 'مراجعة استيراد الرصيد الافتتاحي')

@section('content')
@php
    $validCount = collect($rows)->filter(fn ($r) => empty($r['errors']))->count();
    $errorCount = count($rows) - $validCount;
    $typeLabel = match ($type) {
        'customers' => 'عملاء',
        'suppliers' => 'موردين',
        'employees' => 'موظفين',
    };
    $partyColumnLabel = match ($type) {
        'customers' => 'العميل',
        'suppliers' => 'المورد',
        'employees' => 'الموظف',
    };
@endphp
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('opening-balances.index'),
        'title' => 'مراجعة استيراد رصيد افتتاحي — '.$typeLabel,
        'badge' => ['label' => count($rows).' سطر بالملف', 'class' => 'bg-slate-100 text-slate-500'],
    ])

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-[#16856B]"><i data-lucide="check-circle" class="h-5 w-5"></i></span>
            <div>
                <p class="text-xs font-medium text-[#16856B]">صفوف صالحة للاستيراد</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#16856B]">{{ $validCount }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border {{ $errorCount > 0 ? 'border-red-200 bg-red-50/40' : 'border-slate-200 bg-white' }} p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $errorCount > 0 ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-500' }}"><i data-lucide="triangle-alert" class="h-5 w-5"></i></span>
            <div>
                <p class="text-xs font-medium {{ $errorCount > 0 ? 'text-red-700' : 'text-slate-500' }}">صفوف فيها أخطاء (لن تُستورد)</p>
                <p class="mt-0.5 text-lg font-extrabold {{ $errorCount > 0 ? 'text-red-700' : 'text-slate-500' }}">{{ $errorCount }}</p>
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('opening-balances.import.store') }}">
        @csrf

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-4 py-3"><input type="checkbox" data-select-all class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D]"></th>
                            <th class="px-4 py-3">{{ $partyColumnLabel }}</th>
                            <th class="px-4 py-3">اتجاه الرصيد</th>
                            <th class="px-4 py-3">المبلغ</th>
                            <th class="px-4 py-3">ملاحظة</th>
                            <th class="px-4 py-3">ملاحظات الاستيراد</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $i => $row)
                            <tr class="{{ ! empty($row['errors']) ? 'bg-red-50/40' : '' }}">
                                <td class="px-4 py-3">
                                    <input type="checkbox" name="rows[]" value="{{ $i }}" data-row-checkbox
                                        {{ empty($row['errors']) ? 'checked' : 'disabled' }}
                                        class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D]">
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $row['party_display'] ?? ($row['party_text'] ?: '—') }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    @if ($row['direction'] === 'debit')
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-sky-50 px-2 py-1 text-xs font-bold text-sky-700">مدين</span>
                                    @elseif ($row['direction'] === 'credit')
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-violet-50 px-2 py-1 text-xs font-bold text-violet-700">دائن</span>
                                    @else
                                        {{ $row['direction_text'] ?: '—' }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-800">{{ $row['amount'] !== null ? number_format($row['amount'], 2) : '—' }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $row['note'] ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if (! empty($row['errors']))
                                        <ul class="list-inside list-disc space-y-0.5 text-xs font-semibold text-red-600">
                                            @foreach ($row['errors'] as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#16856B]"><i data-lucide="check" class="h-3.5 w-3.5"></i> جاهز</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-5 flex items-center justify-end gap-3">
            <a href="{{ route('opening-balances.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                <i data-lucide="upload" class="h-4 w-4"></i>
                تأكيد استيراد {{ $validCount }} سطر بمستند واحد
            </button>
        </div>
    </form>
</div>

<script>
    var selectAll = document.querySelector('[data-select-all]');
    var checkboxes = document.querySelectorAll('[data-row-checkbox]:not(:disabled)');
    if (selectAll) {
        selectAll.checked = checkboxes.length > 0 && Array.from(checkboxes).every(function (cb) { return cb.checked; });
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(function (cb) { cb.checked = selectAll.checked; });
        });
    }
</script>
@endsection
