@extends('layouts.app')

@section('title', 'سجل الإصدارات')

@section('content')
<div class="mx-auto max-w-[900px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="sparkles" class="h-4 w-4"></i>
                عن النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">سجل الإصدارات</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">كل جديد يضاف للنظام، بترتيب زمني — الأحدث أولًا.</p>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)]" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm">
                @foreach ($releases as $release)
                    <button type="button" data-report-tab="v-{{ $loop->index }}"
                        class="flex w-full items-center justify-between gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                        <span class="flex items-center gap-2">
                            <i data-lucide="tag" class="h-4 w-4"></i>
                            {{ $release['version'] }}
                        </span>
                        @if ($loop->first)
                            <span class="rounded-full bg-[#A8B0BB]/15 px-2 py-0.5 text-[10px] font-extrabold text-[#66707D]">الأحدث</span>
                        @endif
                    </button>
                @endforeach
            </nav>
        </aside>

        <div>
            @foreach ($releases as $release)
                <section data-report-panel="v-{{ $loop->index }}" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                <i data-lucide="tag" class="h-4 w-4"></i>
                            </span>
                            <h2 class="font-bold text-slate-800">الإصدار {{ $release['version'] }}</h2>
                            @if ($loop->first)
                                <span class="inline-flex items-center rounded-full bg-[#A8B0BB]/15 px-2.5 py-1 text-[10px] font-extrabold text-[#66707D]">الأحدث</span>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-slate-400">{{ \Illuminate\Support\Carbon::parse($release['date'])->translatedFormat('d F Y') }}</span>
                    </div>
                    <ul class="space-y-2.5 px-5 py-4">
                        @foreach ($release['items'] as $item)
                            <li class="flex items-start gap-2.5 text-sm leading-6 text-slate-700">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#A8B0BB]"></span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection
