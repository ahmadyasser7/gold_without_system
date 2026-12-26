@extends('layouts.app')

@section('title', 'أنماط الزبائن النقديين المتكررة')

@section('content')
<div class="mx-auto max-w-[1200px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="history" class="h-4 w-4"></i>
                تقارير النظام
            </div>
            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">أنماط الزبائن النقديين المتكررة</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">
                كشف "تجزئة المعاملات" — طبقة حذر داخلية إضافية فقط، وليست التزامًا رسميًا بأي جهة رقابية.
                يعرض كل رقم هاتف أو رقم هوية تكرر على {{ $threshold }} فواتير نقدية فأكثر خلال آخر {{ $windowDays }} يوم،
                وهو نمط قد يشير لتفادي تسجيل عميل رسمي أو تجاوز حد المعاملة النقدية دفعة واحدة.
            </p>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">الأنماط المكتشفة حاليًا</p>
                <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($patterns->count()) }}</p>
                <p class="mt-0.5 text-[11px] font-semibold text-slate-400">خلال آخر {{ $windowDays }} يوم من الآن</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="triangle-alert" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">عتبة التكرار</p>
                <p class="mt-1 text-lg font-extrabold text-slate-700">{{ $threshold }} فواتير فأكثر</p>
                <p class="mt-0.5 text-[11px] font-semibold text-slate-400">بنفس الهاتف أو نفس رقم الهوية</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><i data-lucide="hash" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الفواتير المتأثرة</p>
                <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($patterns->sum('count')) }}</p>
                <p class="mt-0.5 text-[11px] font-semibold text-slate-400">عبر كل الأنماط المكتشفة</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700"><i data-lucide="receipt" class="h-4 w-4"></i></span>
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="history" class="h-4 w-4"></i>
            </span>
            <h2 class="font-bold text-slate-800">الأنماط المكتشفة — {{ $patterns->count() }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3">نوع المطابقة</th>
                        <th class="px-5 py-3">القيمة</th>
                        <th class="px-5 py-3">عدد الفواتير</th>
                        <th class="px-5 py-3">الفواتير</th>
                        <th class="px-5 py-3">آخر فاتورة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($patterns as $pattern)
                        <tr>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-bold {{ $pattern['type'] === 'phone' ? 'bg-sky-50 text-sky-700' : 'bg-purple-50 text-purple-700' }}">
                                    <i data-lucide="{{ $pattern['type'] === 'phone' ? 'phone' : 'badge' }}" class="h-3.5 w-3.5"></i>
                                    {{ $pattern['type'] === 'phone' ? 'رقم الهاتف' : 'رقم الهوية' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-mono font-semibold text-slate-700" dir="ltr">{{ $pattern['value'] }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center justify-center rounded-lg bg-red-50 px-2 py-1 text-xs font-extrabold text-red-700">{{ $pattern['count'] }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($pattern['invoices'] as $inv)
                                        <a href="{{ route('sales-invoices.show', $inv['id']) }}" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-700 transition hover:bg-slate-200" title="{{ $inv['date']->format('Y-m-d H:i') }}">
                                            {{ $inv['invoice_no'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-500">{{ $pattern['last_date']->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400">لا توجد أنماط تكرار مكتشفة حاليًا.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
