@extends('layouts.app')

@section('title', 'أرصدة الأطراف')

@section('content')
@php
    $customersCount = $rows->where('party_type', 'customer')->count();
    $suppliersCount = $rows->where('party_type', 'supplier')->count();
    $customersBalance = $rows->where('party_type', 'customer')->sum('balance');
    $suppliersBalance = $rows->where('party_type', 'supplier')->sum('balance');
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="users-round" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">أرصدة الأطراف</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">أرصدة العملاء والموردين المسجّلة عبر القيود المحاسبية.</p>
            </div>
            <a href="{{ route('accounting.reports.party-balances.print') }}" target="_blank"
                class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15 print:hidden">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 print:grid-cols-2">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">أرصدة العملاء ({{ number_format($customersCount) }})</p>
                <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($customersBalance, 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 print:hidden"><i data-lucide="user" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">أرصدة الموردين ({{ number_format($suppliersCount) }})</p>
                <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($suppliersBalance, 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700 print:hidden"><i data-lucide="truck" class="h-4 w-4"></i></span>
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:border print:shadow-none">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 print:hidden">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="users-round" class="h-4 w-4"></i></span>
            <h2 class="font-bold text-slate-800">قائمة الأرصدة</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">النوع</th>
                        <th class="px-5 py-3.5">الاسم</th>
                        <th class="px-5 py-3.5">الرصيد</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $row['party_type'] === 'customer' ? 'bg-blue-50 text-blue-700 ring-blue-100' : 'bg-amber-50 text-amber-700 ring-amber-100' }}">
                                    <i data-lucide="{{ $row['party_type'] === 'customer' ? 'user' : 'truck' }}" class="h-3 w-3"></i>
                                    {{ $row['party_type'] === 'customer' ? 'عميل' : 'مورد' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-slate-700">{{ $row['name'] }}</td>
                            <td class="px-5 py-3.5 font-extrabold text-slate-800">{{ number_format($row['balance'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="users-round" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد أرصدة مسجّلة بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">ستظهر هنا أرصدة العملاء والموردين المسجّلة بالقيود.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
