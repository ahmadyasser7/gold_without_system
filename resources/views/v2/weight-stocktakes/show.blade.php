{{-- V2 · جلسة جرد ذهب بالوزن (عرض فقط). المتغيرات: $weightStocktake --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.gk-root .wh{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .wh-card{min-height:240px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;overflow:auto}
.gk-root .wh-card table{width:100%;border-collapse:collapse}.gk-root .wh-card th,.gk-root .wh-card td{white-space:nowrap}.gk-root .wh-card td.w,.gk-root .wh-card th.w{width:100%;white-space:normal}
.gk-root .wh-card td{height:27px}.gk-root .wh-card tbody tr{cursor:default}.gk-root .wh-card tr.cur td{background:#d9e8ff!important}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#f1f3f6;color:#475569}.gk-root .wh-chip.in{background:#e7f6ee;color:#1b7a43}.gk-root .wh-chip.out{background:#fdecee;color:#c4293a}
.gk-root .wh-foot{display:flex;gap:18px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px 10px;font-size:12.5px}.gk-root .wh-foot .sp{flex:1}
.gk-root .gb-sum{display:flex;gap:0;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line)}.gk-root .gb-sum div{flex:1;padding:8px 14px;border-inline-start:1px solid var(--c-line)}.gk-root .gb-sum div:first-child{border-inline-start:0}.gk-root .gb-sum small{display:block;color:var(--c-muted);font-size:12px}.gk-root .gb-sum b{font-size:16px}
.gk-root a.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
.gk-root .gb-neg{color:#c4293a}.gk-root .gb-pos{color:#1b7a43}.gk-root .gb-note{margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #5b3fc4;padding:8px 12px;font-size:12.5px}
</style>
@endpush

@php
    $totalPositive = $weightStocktake->lines->sum(fn ($l) => (float) $l->difference_grams > 0 ? (float) $l->difference_grams : 0);
    $totalNegative = $weightStocktake->lines->sum(fn ($l) => (float) $l->difference_grams < 0 ? (float) $l->difference_grams : 0);
@endphp

@section('title', 'جلسة جرد وزن '.$weightStocktake->weight_stocktake_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('weight-stocktakes.index') }}" class="cmp-bar__page">جرد الذهب بالوزن</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ $weightStocktake->weight_stocktake_no }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">جلسة جرد وزن</span> <span class="lst-count"><span dir="ltr" class="mono">{{ $weightStocktake->stocktake_date->format('Y-m-d') }}</span>@if ($weightStocktake->createdByEmployee) · {{ $weightStocktake->createdByEmployee->name }}@endif</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts"><a class="ui-btn ui-btn--plain fsa-act lst-b" href="{{ route('weight-stocktakes.index') }}">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a></div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="gb-sum">
    <div><small>الأصناف المعدودة</small><b class="mono">{{ number_format($weightStocktake->lines->count()) }}</b></div>
    <div><small>إجمالي الزيادة (جم)</small><b class="mono gb-pos">{{ number_format($totalPositive, 3) }}</b></div>
    <div><small>إجمالي النقص (جم)</small><b class="mono gb-neg">{{ number_format($totalNegative, 3) }}</b></div>
  </div>
  @if ($weightStocktake->notes)<div class="gb-note"><b>ملاحظات:</b> {{ $weightStocktake->notes }}</div>@endif
  <div class="wh-card">
    <table class="ui-table lst-grid">
      <thead><tr><th class="w">التصنيف</th><th>المستودع</th><th class="is-end">الرصيد المتوقع وقتها (جم)</th><th class="is-end">الوزن الفعلي المعدود (جم)</th><th class="is-end">الفرق (جم)</th></tr></thead>
      <tbody>
      @foreach ($weightStocktake->lines as $l)
        @php $d = (float) $l->difference_grams; @endphp
        <tr>
          <td class="w"><b>{{ $l->category->name ?? '—' }}</b>@if ($l->category?->karat) <span class="lst-dim">· عيار {{ $l->category->karat }}</span>@endif</td>
          <td>{{ $l->warehouse->name ?? '—' }}</td>
          <td class="is-end mono">{{ number_format((float) $l->expected_weight_grams, 3) }}</td>
          <td class="is-end mono">{{ number_format((float) $l->actual_weight_grams, 3) }}</td>
          <td class="is-end mono {{ $d > 0 ? 'gb-pos' : ($d < 0 ? 'gb-neg' : '') }}">{{ ($d > 0 ? '+' : '').number_format($d, 3) }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <div class="wh-foot"><span>{{ $weightStocktake->lines->count() }} سطر</span><span class="sp"></span><span class="lst-dim">عرض ومقارنة فقط — لا يُعدِّل الأرصدة ولا يُرحَّل منه قيد</span></div>
</div></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Esc</kbd> رجوع للجلسات</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () { @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif });
document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !GkUi.dialogOpen()) location.href = @json(route('weight-stocktakes.index')); });
</script>
@endpush
