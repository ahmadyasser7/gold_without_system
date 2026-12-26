@extends('layouts.app')

@section('title', 'إقفال الشهر')

@section('content')
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="lock" class="h-4 w-4"></i>
                الإقفال الشهري
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">إقفال شهر {{ $periodStart->translatedFormat('F Y') }}</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">راجع حركة وأرصدة الصناديق من {{ $periodStart->format('Y-m-d') }} إلى {{ $periodEnd->format('Y-m-d') }}، ثم أدخل الرصيد الفعلي المعدود (اختياري).</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="GET" action="{{ route('reports.daily-closing.create') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">شهر الإقفال</label>
            <input type="month" name="month" value="{{ $month }}" max="{{ now()->format('Y-m') }}"
                class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
        </div>
        <button type="submit" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">عرض أرصدة الشهر</button>
    </form>

    <form method="POST" action="{{ route('reports.daily-closing.store') }}" data-confirm="تأكيد إقفال الشهر؟ لن يمكن إضافة أو تعديل حركة نقدية ضمن الشهر أو ما قبله إلا بعد فتح آخر إقفال.">
        @csrf
        <input type="hidden" name="closing_month" value="{{ $month }}">

        @if ($existingClosing?->isReopened())
            <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
                هذا الشهر مفتوح حاليًا. عند التأكيد سيتم إقفاله مرة أخرى وتحديث أرصدة الإقفال بأحدث الحركات.
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">أرصدة الصناديق</h2>
                <p class="mt-0.5 text-xs text-slate-400">الرصيد المتوقع محسوب تلقائيًا من الحركات المُرحّلة — الرصيد الفعلي المعدود اختياري.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">الصندوق</th>
                            <th class="px-5 py-3.5">الرصيد الافتتاحي</th>
                            <th class="px-5 py-3.5">إجمالي القبض</th>
                            <th class="px-5 py-3.5">إجمالي الصرف</th>
                            <th class="px-5 py-3.5">الرصيد المتوقع</th>
                            <th class="px-5 py-3.5">الرصيد الفعلي المعدود (اختياري)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($cashAccounts as $account)
                            @php $preview = $previews[$account->id]; @endphp
                            <tr>
                                <td class="px-5 py-4 font-bold text-slate-800">{{ $account->name }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ number_format($preview['opening_balance'], 2) }}</td>
                                <td class="px-5 py-4 text-[#16856B]">{{ number_format($preview['total_in'], 2) }}</td>
                                <td class="px-5 py-4 text-red-600">{{ number_format($preview['total_out'], 2) }}</td>
                                <td class="px-5 py-4 font-bold text-slate-800">{{ number_format($preview['expected_closing_balance'], 2) }}</td>
                                <td class="px-5 py-4">
                                    <input type="number" step="0.01" name="counted_balances[{{ $account->id }}]"
                                        placeholder="{{ number_format($preview['expected_closing_balance'], 2) }}"
                                        class="w-36 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">ما فيه صناديق نشطة حاليًا.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 p-5">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات (اختياري)</label>
                <textarea name="notes" rows="2" placeholder="أي ملاحظات عن إقفال الشهر..."
                    class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes', $existingClosing?->notes) }}</textarea>
            </div>
        </section>

        <div class="mt-5 flex items-center gap-2">
            <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                <i data-lucide="lock" class="h-4 w-4"></i>
                {{ $existingClosing?->isReopened() ? 'إقفال الشهر مرة أخرى' : 'تأكيد إقفال الشهر' }}
            </button>
            <a href="{{ route('reports.daily-closing.index') }}"
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </a>
        </div>
    </form>
</div>
@endsection
