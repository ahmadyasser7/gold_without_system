@extends('layouts.app')

@section('title', 'مرتجع جملة '.$bulkReturn->return_no)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-bulk-return-show-hero", "title": "رأس المرتجع", "description": "رقم مرتجع الجملة، والمورد الذي أُرجعت له القطع، وتاريخ المرتجع."},
    {"id": "exhibition-bulk-return-show-lines", "title": "القطع المُرجعة", "description": "قائمة كل القطع التي شملها المرتجع بكودها واسمها وصنفها."}
]
</script>
@endpush
<div class="mx-auto max-w-[1100px] space-y-5">
    <section data-onboarding-id="exhibition-bulk-return-show-hero" class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('exhibitions.bulk-returns.index', $exhibition) }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                إرجاع الفائض جملة
            </a>

            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                <span class="text-[#D7DCE2]">#</span>{{ $bulkReturn->return_no }}
            </h1>

            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                <span class="flex items-center gap-1.5"><i data-lucide="truck" class="h-3.5 w-3.5"></i> {{ $bulkReturn->exhibitionSupplier->name }}</span>
                <span class="flex items-center gap-1.5"><i data-lucide="calendar-days" class="h-3.5 w-3.5"></i> {{ $bulkReturn->return_date->format('Y/m/d') }}</span>
            </div>
        </div>
    </section>

    <section data-onboarding-id="exhibition-bulk-return-show-lines" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="package" class="h-4 w-4"></i></span>
            <h2 class="text-sm font-bold text-slate-800">القطع المُرجعة ({{ $bulkReturn->lines->count() }})</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach ($bulkReturn->lines as $line)
                <div class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                    <span class="font-mono text-xs font-bold text-[#7F1D2D]">{{ $line->exhibitionProduct->item_code }}</span>
                    <span class="flex-1 px-4 font-bold text-slate-700">{{ $line->exhibitionProduct->name }}</span>
                    <span class="text-xs text-slate-500">{{ $line->exhibitionProduct->category->name }}</span>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
