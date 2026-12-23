@extends('layouts.app')

@section('title', 'مسيرات الرواتب')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "payroll-runs-hero", "title": "مسيرات الرواتب", "description": "توليد واعتماد رواتب الموظفين الشهرية — راتب أساسي، بدلات، عمولات، تأمينات، وسلف مخصومة. اضغط \"مسيّر جديد\" واختر فترة الراتب لتوليد سطر تلقائي لكل موظف نشط."},
    {"id": "payroll-runs-table", "title": "قائمة المسيرات", "description": "كل مسيّر رواتب مع فترته وعدد موظفيه وحالته (مسودة أو مُرحّل). اضغط \"عرض\" لمراجعة السطور وترحيل المسيّر."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
    ];
@endphp

<div class="mx-auto max-w-[1200px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="payroll-runs-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                    الموظفون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">مسيرات الرواتب</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">توليد واعتماد رواتب الموظفين الشهرية — راتب أساسي، بدلات، عمولات، تأمينات، وسلف مخصومة.</p>
            </div>

            <button type="button" data-open-payroll-run-modal
                class="group inline-flex items-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                مسيّر جديد
            </button>
        </div>
    </section>

    @if (session('error'))
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="payroll-runs-table">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="list" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="font-bold text-slate-800">قائمة مسيرات الرواتب</h2>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الفترة</th>
                        <th class="px-5 py-3.5">عدد الموظفين</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">أُنشئ بواسطة</th>
                        <th class="px-5 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($runs as $run)
                        @php $st = $statusStyles[$run->status]; @endphp
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $run->period_start->format('Y-m-d') }} — {{ $run->period_end->format('Y-m-d') }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $run->lines_count }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                    {{ $st['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $run->createdBy->name ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('payroll-runs.show', $run) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                                        عرض
                                        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                                    </a>
                                    <a href="{{ route('payroll-runs.print', $run) }}" target="_blank" title="طباعة المسيّر" class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-[#7F1D2D]">
                                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                                        طباعة
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="wallet" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">ما فيه مسيرات رواتب بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">أنشئ أول مسيّر بزر "مسيّر جديد" أعلاه.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($runs->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                {{ $runs->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>

<dialog id="payrollRunCreateModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <form method="POST" action="{{ route('payroll-runs.store') }}" class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf
        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">مسيّر رواتب جديد</h2>
                    <p class="mt-0.5 text-xs text-slate-400">يتولّد سطر تلقائي لكل موظف نشط بناءً على راتبه وبدلاته</p>
                </div>
            </div>
            <button type="button" data-close-payroll-run-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="period_start" required value="{{ old('period_start', now()->startOfMonth()->toDateString()) }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('period_start')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="period_end" required value="{{ old('period_end', now()->endOfMonth()->toDateString()) }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('period_end')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-payroll-run-modal
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)] focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/20">
                <i data-lucide="check" class="h-4 w-4"></i>
                توليد المسيّر
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('payrollRunCreateModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }
        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-payroll-run-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });
        document.querySelectorAll('[data-close-payroll-run-modal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        modal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });

        @if ($errors->any())
            openModal();
        @endif
    });
</script>
@endsection
