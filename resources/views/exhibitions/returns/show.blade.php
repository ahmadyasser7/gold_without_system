@extends('layouts.app')

@section('title', 'مرتجع معرض '.$exhibitionReturn->return_no)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-return-show-hero", "title": "رأس المرتجع", "description": "رقم المرتجع وحالته (نهائي)، مع رابط الرجوع لفاتورة البيع الأصلية وزر الطباعة. أسفله العميل وطريقة الاسترجاع والتاريخ والملاحظات."},
    {"id": "exhibition-return-show-lines", "title": "القطع المرتجعة", "description": "كل قطعة أُرجعت مع كودها وكميتها ووجهتها: بقيت بالمعرض، أو رجعت للمخزون الرئيسي، أو تالفة، أو مُستبعدة."}
]
</script>
@endpush
<div class="mx-auto max-w-[1200px] space-y-5">
    <section data-onboarding-id="exhibition-return-show-hero" class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('exhibition-sales.show', $exhibitionReturn->exhibitionSale) }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                فاتورة {{ $exhibitionReturn->exhibitionSale->sale_no }}
            </a>

            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                        <span class="text-[#D7DCE2]">#</span>{{ $exhibitionReturn->return_no }}
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-400/15 px-2.5 py-1 text-xs font-bold text-emerald-100 ring-1 ring-emerald-300/25">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                        نهائي
                    </span>
                </div>
                <a href="{{ route('exhibition-returns.print', $exhibitionReturn) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                    طباعة
                </a>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                <span class="flex items-center gap-1.5"><i data-lucide="user" class="h-3.5 w-3.5"></i> {{ $exhibitionReturn->exhibitionSale->partyName() }}</span>
                <span class="flex items-center gap-1.5"><i data-lucide="credit-card" class="h-3.5 w-3.5"></i> {{ $exhibitionReturn->refundMethodLabel() }}</span>
                <span class="flex items-center gap-1.5"><i data-lucide="calendar-days" class="h-3.5 w-3.5"></i> {{ $exhibitionReturn->created_at->format('Y/m/d h:i A') }}</span>
                @if ($exhibitionReturn->notes)
                    <span class="flex items-center gap-1.5"><i data-lucide="message-square" class="h-3.5 w-3.5"></i> {{ \Illuminate\Support\Str::limit($exhibitionReturn->notes, 60) }}</span>
                @endif
            </div>
        </div>
    </section>

    <section data-onboarding-id="exhibition-return-show-lines" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="package" class="h-4 w-4"></i></span>
            <h2 class="text-sm font-bold text-slate-800">القطع المرتجعة</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">كود القطعة</th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">الكمية</th>
                        <th class="px-5 py-3.5">الوجهة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($exhibitionReturn->lines as $line)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5"><span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D]">{{ $line->exhibitionProduct->item_code }}</span></td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-800">{{ $line->exhibitionProduct->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $line->exhibitionProduct->category->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $line->qty }}</td>
                            <td class="px-5 py-3.5"><span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $line->returnToLabel() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
