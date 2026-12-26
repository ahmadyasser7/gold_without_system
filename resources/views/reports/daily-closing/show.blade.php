@extends('layouts.app')

@section('title', 'إقفال شهر '.$dailyClosing->closing_date->format('Y-m'))

@section('content')
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="lock" class="h-4 w-4"></i>
                    الإقفال الشهري
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">إقفال شهر {{ $dailyClosing->closing_date->translatedFormat('F Y') }}</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">
                    أُقفل بواسطة {{ $dailyClosing->closedBy->name ?? '—' }} — {{ $dailyClosing->closed_at->format('Y-m-d H:i') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($dailyClosing->isReopened())
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-amber-400/15 px-4 py-2.5 text-sm font-bold text-amber-200">
                        <i data-lucide="lock-open" class="h-4 w-4"></i>
                        فُتح مجددًا بواسطة {{ $dailyClosing->reopenedBy->name ?? '—' }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-bold text-white/90">
                        <i data-lucide="lock" class="h-4 w-4"></i>
                        مُقفل حاليًا
                    </span>
                @endif
                <a href="{{ route('reports.daily-closing.print', $dailyClosing) }}" target="_blank"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    طباعة
                </a>
            </div>
        </div>
    </section>

    @if (session('error'))
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-[#16856B]">{{ session('status') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">أرصدة الصناديق خلال الشهر ووقت الإقفال</h2>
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
                        <th class="px-5 py-3.5">الرصيد المعدود</th>
                        <th class="px-5 py-3.5">الفرق</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dailyClosing->snapshots as $snapshot)
                        <tr>
                            <td class="px-5 py-4 font-bold text-slate-800">{{ $snapshot->cashAccount->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format($snapshot->opening_balance, 2) }}</td>
                            <td class="px-5 py-4 text-[#16856B]">{{ number_format($snapshot->total_in, 2) }}</td>
                            <td class="px-5 py-4 text-red-600">{{ number_format($snapshot->total_out, 2) }}</td>
                            <td class="px-5 py-4 font-bold text-slate-800">{{ number_format($snapshot->expected_closing_balance, 2) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $snapshot->counted_balance !== null ? number_format($snapshot->counted_balance, 2) : '—' }}</td>
                            <td class="px-5 py-4">
                                @if ($snapshot->variance === null)
                                    <span class="text-slate-400">—</span>
                                @elseif (abs($snapshot->variance) < 0.01)
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-xs font-bold text-[#16856B]">مطابق</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-red-50 px-2 py-1 text-xs font-bold text-red-700">{{ number_format($snapshot->variance, 2) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">ما فيه صناديق مسجّلة بهذا الإقفال.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($dailyClosing->notes)
            <div class="border-t border-slate-100 px-5 py-4">
                <p class="text-xs font-semibold text-slate-500">ملاحظات:</p>
                <p class="mt-1 text-sm text-slate-700">{{ $dailyClosing->notes }}</p>
            </div>
        @endif
    </section>

    <div class="flex items-center gap-2">
        <a href="{{ route('reports.daily-closing.index') }}"
            class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
            رجوع للسجل
        </a>

        @if ($dailyClosing->isReopened())
            <a href="{{ route('reports.daily-closing.create', ['month' => $dailyClosing->closing_date->format('Y-m')]) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="lock" class="h-4 w-4"></i>
                إقفال الشهر مرة أخرى
            </a>
        @elseif (current_employee()?->is_admin)
            <form method="POST" action="{{ route('reports.daily-closing.reopen', $dailyClosing) }}"
                data-confirm="تأكيد فتح هذا الشهر؟ سيسمح بإضافة وتعديل الحركات النقدية فيه، ويمكن إقفاله مرة أخرى بعد الانتهاء.">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-5 py-2.5 text-sm font-bold text-amber-700 transition hover:bg-amber-100">
                    <i data-lucide="lock-open" class="h-4 w-4"></i>
                    فتح الشهر مجددًا
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
