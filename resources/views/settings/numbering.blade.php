@extends('layouts.app')

@section('title', 'ترقيم المستندات')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $prefixes = $setting->document_number_prefixes ?? [];
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="hash" class="h-4 w-4"></i>
                إعدادات النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">ترقيم المستندات</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">بادئة كل مستند بالنظام (مثال: SI-2026-000001) — عدّلها كما تحب بأي وقت.</p>
        </div>
    </section>

    <form method="POST" action="{{ route('settings.numbering.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            @foreach (\App\Support\DocumentNumberingKeys::GROUPS as $groupName => $keys)
                @php
                    // ترقيم عروض الأسعار لمساحة «وزن بدون مخزون» فقط.
                    if (! current_workspace_is_no_stock()) {
                        unset($keys['price_quote'], $keys['price_quote_return']);
                    }
                @endphp
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="tag" class="h-4 w-4"></i></span>
                        {{ $groupName }}
                    </h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($keys as $key => [$label, $default])
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $label }}</label>
                                <input type="text" name="{{ $key }}" maxlength="20"
                                    value="{{ old($key, $prefixes[$key] ?? $default) }}"
                                    class="{{ $field }}">
                                @error($key)
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ الإعدادات
            </button>
        </div>
    </form>
</div>
@endsection
