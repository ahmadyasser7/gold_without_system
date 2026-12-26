@extends('layouts.app')

@section('title', 'مصمم: '.$cardDesign->name)

@section('content')
@php
    $pxPerMm = 6;
    $canvasWidthPx = round($cardDesign->width_mm * $pxPerMm, 1);
    $canvasHeightPx = round($cardDesign->height_mm * $pxPerMm, 1);
@endphp
<div class="mx-auto max-w-[1500px] space-y-4" id="cardBuilder"
    data-px-per-mm="{{ $pxPerMm }}"
    data-design-id="{{ $cardDesign->id }}"
    data-width-mm="{{ $cardDesign->width_mm }}"
    data-height-mm="{{ $cardDesign->height_mm }}"
    data-save-url="{{ route('settings.card-designs.layout', $cardDesign) }}"
    data-preview-url="{{ route('settings.card-designs.preview-item', $cardDesign) }}"
    data-fields='@json($fields)'
    data-identifier-fields='@json($identifierFields)'
    data-initial-elements='@json($cardDesign->elements())'>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-5 py-3.5 shadow-sm">
        <div class="flex items-center gap-3">
            <a href="{{ route('settings.card-designs.index') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
            <div>
                <h1 class="text-sm font-extrabold text-slate-800">{{ $cardDesign->name }}</h1>
                <p class="text-[11px] text-slate-400">{{ rtrim(rtrim(number_format($cardDesign->width_mm, 2), '0'), '.') }} × {{ rtrim(rtrim(number_format($cardDesign->height_mm, 2), '0'), '.') }} مم</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <select id="previewItemSelect" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-600 outline-none focus:border-[#A8B0BB]">
                <option value="">— معاينة ببيانات وهمية —</option>
            </select>
            <span id="builderSaveStatus" class="text-xs font-semibold text-[#16856B] opacity-0 transition-opacity"></span>
            <button type="button" id="saveLayoutBtn" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#681825]">
                <i data-lucide="save" class="h-3.5 w-3.5"></i> حفظ التصميم
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[200px_minmax(0,1fr)_260px]">
        {{-- لوحة العناصر --}}
        <div class="space-y-2 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-sm lg:order-1">
            <p class="px-1 text-[11px] font-bold text-slate-500">إضافة عنصر</p>
            <button type="button" data-add-element="text" class="flex w-full items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/5">
                <i data-lucide="type" class="h-4 w-4"></i> نص ثابت
            </button>
            <button type="button" data-add-element="dynamic_text" class="flex w-full items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/5">
                <i data-lucide="database" class="h-4 w-4"></i> نص من بيانات القطعة
            </button>
            <button type="button" data-add-element="rectangle" class="flex w-full items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/5">
                <i data-lucide="square" class="h-4 w-4"></i> مستطيل
            </button>
            <button type="button" data-add-element="line" class="flex w-full items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/5">
                <i data-lucide="minus" class="h-4 w-4"></i> خط
            </button>
            <button type="button" data-add-element="barcode" class="flex w-full items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/5">
                <i data-lucide="barcode" class="h-4 w-4"></i> باركود
            </button>
            <button type="button" data-add-element="qr_code" class="flex w-full items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/5">
                <i data-lucide="qr-code" class="h-4 w-4"></i> QR
            </button>

            <p class="mt-3 px-1 text-[11px] font-bold text-slate-500">الطبقات</p>
            <div id="layersList" class="space-y-1"></div>
        </div>

        {{-- الكانفاس --}}
        <div class="flex items-center justify-center rounded-2xl border border-slate-200/80 bg-slate-100 p-8 shadow-sm lg:order-2">
            <div id="cardCanvas"
                style="position:relative;width:{{ $canvasWidthPx }}px;height:{{ $canvasHeightPx }}px;background:{{ $cardDesign->background_color ?: '#ffffff' }};box-shadow:0 4px 18px rgba(0,0,0,.15);overflow:hidden;background-image:linear-gradient(#e2e8f0 1px,transparent 1px),linear-gradient(90deg,#e2e8f0 1px,transparent 1px);background-size:{{ $pxPerMm }}px {{ $pxPerMm }}px;">
            </div>
        </div>

        {{-- لوحة الخصائص --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-3 shadow-sm lg:order-3">
            <p class="mb-2 px-1 text-[11px] font-bold text-slate-500">الخصائص</p>
            <div id="propertiesPanel" class="space-y-3 text-xs">
                <p class="px-1 py-6 text-center text-slate-400">اختر عنصرًا من الكانفاس أو الطبقات لتعديل خصائصه</p>
            </div>
        </div>
    </div>
</div>

<style>
    .cb-element { position: absolute; cursor: move; box-sizing: border-box; }
    .cb-element.is-selected { outline: 1.5px dashed #7F1D2D; outline-offset: 1px; }
    .cb-resize-handle { position: absolute; width: 9px; height: 9px; background: #7F1D2D; border: 1.5px solid #fff; border-radius: 3px; bottom: -5px; left: -5px; cursor: nwse-resize; z-index: 50; }
    .cb-layer-row { display: flex; align-items: center; gap: 6px; border-radius: 8px; padding: 6px 8px; font-size: 11px; font-weight: 700; color: #475569; cursor: pointer; }
    .cb-layer-row:hover { background: #f8fafc; }
    .cb-layer-row.is-selected { background: rgba(168,176,187,.12); color: #7F1D2D; }
    .cb-prop-label { display: block; margin-bottom: 4px; font-weight: 700; color: #64748b; }
    .cb-prop-input { width: 100%; border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 8px; padding: 6px 8px; font-size: 11px; outline: none; }
    .cb-prop-input:focus { border-color: #A8B0BB; background: #fff; }
    .cb-prop-row { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
</style>

@include('settings.card-designs._builder-script')
@endsection
