@extends('layouts.app')

@section('title', 'إنشاء تصميم طباعة')

@section('content')
<div class="mx-auto max-w-[1200px] space-y-6">
    <section class="rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-6 py-7 text-white shadow-lg">
        <div class="flex items-start justify-between gap-5">
            <div>
                <p class="mb-2 text-xs font-bold text-white/60">تخصيص الطباعة</p>
                <h1 class="text-2xl font-extrabold">اختر نوع التصميم</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-white/65">ابدأ من المجموعة ثم اختر المستند. سيفتح المحرر بالأدوات والحقول الخاصة بهذا النوع فقط.</p>
            </div>
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10"><i data-lucide="layout-template" class="h-6 w-6"></i></span>
        </div>
    </section>

    @foreach ($documentGroups as $family => $group)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="{{ $group['icon'] }}" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="font-extrabold text-slate-800">{{ $group['label'] }}</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $group['description'] }}</p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($group['types'] as $type => $meta)
                    <a href="{{ route('print-templates.create', ['type' => $type]) }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 transition hover:border-[#7F1D2D]/40 hover:bg-slate-50">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition group-hover:bg-[#7F1D2D] group-hover:text-white"><i data-lucide="{{ $meta['icon'] }}" class="h-4 w-4"></i></span>
                        <span class="min-w-0 flex-1 text-sm font-bold text-slate-700">{{ $meta['label'] }}</span>
                        <i data-lucide="arrow-left" class="h-4 w-4 text-slate-300 transition group-hover:-translate-x-1 group-hover:text-[#7F1D2D]"></i>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection
