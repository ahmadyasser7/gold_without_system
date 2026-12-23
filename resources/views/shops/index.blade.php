@extends('layouts.app')

@section('title', 'المحلات والأفرع')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]"><i data-lucide="store" class="h-4 w-4"></i> الإدارة العامة</div>
                <h1 class="text-2xl font-extrabold tracking-tight">المحلات والأفرع</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">أنشئ محلًا، ارسم مخططه، وحدّد أفرعه بين مملوك ومؤجَّر مع عقودها ودفعاتها.</p>
            </div>
            <a href="{{ route('main.shops.create') }}" class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] hover:bg-[#C3C9D1] sm:self-auto">
                <i data-lucide="plus" class="h-4 w-4"></i> إنشاء محل جديد
            </a>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-medium text-slate-500">عدد المحلات</p><p class="mt-1 text-2xl font-extrabold text-slate-800">{{ number_format($shops->count()) }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-medium text-slate-500">أفرع مملوكة</p><p class="mt-1 text-2xl font-extrabold text-[#7F1D2D]">{{ number_format($owned) }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-medium text-slate-500">أفرع مؤجَّرة</p><p class="mt-1 text-2xl font-extrabold text-amber-700">{{ number_format($rented) }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-medium text-slate-500">إيجار شهري (عقود سارية)</p><p class="mt-1 text-2xl font-extrabold text-slate-800">{{ number_format($monthlyRent, 2) }} ر.س</p>
            @if ($dueCount)<p class="mt-1 text-xs font-bold text-amber-700">{{ $dueCount }} دفعة مستحقة غير مسددة</p>@endif
        </div>
    </section>

    @if ($shops->isEmpty())
        <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">
            <p class="font-bold">لا توجد محلات بعد</p>
            <a href="{{ route('main.shops.create') }}" class="mt-3 inline-flex rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-bold text-white">+ إنشاء أول محل</a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($shops as $shop)
                @php
                    $ownedCount = $shop->branches->where('type', 'owned')->count();
                    $rentedCount = $shop->branches->where('type', 'rented')->count();
                    $maxX = max(1, $shop->branches->max(fn ($b) => $b->x + $b->w));
                    $maxY = max(1, $shop->branches->max(fn ($b) => $b->y + $b->h));
                @endphp
                <a href="{{ route('main.shops.show', $shop) }}" class="group block rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="text-lg font-extrabold text-slate-800">{{ $shop->name }}</h2>
                        <span class="text-xs text-slate-500">{{ $shop->city }}</span>
                    </div>
                    <svg viewBox="-10 -10 {{ $maxX + 20 }} {{ $maxY + 20 }}" class="mt-3 h-36 w-full rounded-xl border border-slate-200 bg-slate-50" role="img" aria-label="مخطط {{ $shop->name }}">
                        <defs><pattern id="hatch{{ $shop->id }}" width="10" height="10" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="10" height="10" fill="#FFE2BF"/><line x1="0" y1="0" x2="0" y2="10" stroke="#E8B27A" stroke-width="3"/></pattern></defs>
                        @foreach ($shop->branches as $b)
                            <rect x="{{ $b->x }}" y="{{ $b->y }}" width="{{ $b->w }}" height="{{ $b->h }}" fill="{{ $b->isRented() ? 'url(#hatch'.$shop->id.')' : '#CFE6D6' }}" stroke="#1B2420" stroke-width="{{ max(2, round($maxX / 120)) }}"/>
                        @endforeach
                    </svg>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-900">{{ $ownedCount }} مملوك</span>
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-900">{{ $rentedCount }} مؤجَّر</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
