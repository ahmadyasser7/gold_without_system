{{-- V2 · إتلاف الذهب — القائمة. المتغيرات: $scraps --}}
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
.gk-root .gb-neg{color:#c4293a}.gk-root .gb-pos{color:#1b7a43}
</style>
@endpush

@section('title', 'إتلاف الذهب')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('gold-scraps.index') }}" class="cmp-bar__page" aria-current="page">إتلاف الذهب</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">إتلاف الذهب</span> <span class="lst-count"><b class="mono">{{ $scraps->count() }}</b>عملية</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <a class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen" href="#" aria-disabled="true">فتح <kbd class="dv-k" dir="ltr">Enter</kbd></a>
          @if (current_employee_can_route('gold-scraps.create'))<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('gold-scraps.create') }}"><i data-ic="plus" data-s="18" data-w="2"></i>إتلاف جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="wh-card">
    <table class="ui-table lst-grid">
      <thead><tr><th>الرقم</th><th>التاريخ</th><th class="w">المستودع</th><th>من عيار</th><th class="is-end">الوزن المُتلَف (جم)</th><th class="is-end">الناتج عيار 24 (جم)</th><th class="is-end">فرق العيار (جم)</th><th class="is-end">المصنعية</th><th>بواسطة</th></tr></thead>
      <tbody id="tb">
      @forelse ($scraps as $s)
        <tr data-url="{{ route('gold-scraps.show', $s) }}">
          <td><b class="mono">{{ $s->scrap_no }}</b></td>
          <td class="mono" dir="ltr">{{ $s->scrap_date->format('Y-m-d') }}</td>
          <td class="w">{{ $s->warehouse->name ?? '—' }}</td>
          <td class="mono">{{ $s->source_karat }}</td>
          <td class="is-end mono">{{ number_format((float) $s->source_weight_g, 3) }}</td>
          <td class="is-end mono gb-pos">{{ number_format((float) $s->target_weight_g, 3) }}</td>
          <td class="is-end mono gb-neg">{{ number_format((float) $s->karat_diff_g, 3) }}</td>
          <td class="is-end mono">{{ (float) $s->manufacturing_fee > 0 ? number_format((float) $s->manufacturing_fee, 2) : '—' }}</td>
          <td>{{ $s->createdByEmployee->name ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="9" style="text-align:center;padding:40px" class="lst-dim">لا توجد عمليات إتلاف بعد.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="wh-foot"><span>{{ $scraps->count() }} عملية (آخر 100)</span><span class="sp"></span><span>الوزن المُتلَف <b class="mono">{{ number_format($scraps->sum(fn ($s) => (float) $s->source_weight_g), 3) }}</b></span><span>الناتج عيار 24 <b class="mono">{{ number_format($scraps->sum(fn ($s) => (float) $s->target_weight_g), 3) }}</b></span></div>
</div></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span>
  <span><kbd dir="ltr">Enter</kbd> فتح</span>
  @if (current_employee_can_route('gold-scraps.create'))<span><kbd dir="ltr">Ins</kbd> إتلاف جديد</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @endif
  var rows = [].slice.call(document.querySelectorAll('#tb tr[data-url]')), cur = null, o = document.getElementById('bOpen');
  function select(r) { rows.forEach(function (x) { x.classList.remove('cur'); }); cur = r; if (!r) return; r.classList.add('cur'); r.scrollIntoView({ block: 'nearest' }); o.href = r.dataset.url; o.classList.remove('lst-dis'); o.removeAttribute('aria-disabled'); }
  rows.forEach(function (r) { r.addEventListener('click', function () { select(r); }); r.addEventListener('dblclick', function () { location.href = r.dataset.url; }); });
  document.addEventListener('keydown', function (e) {
    if (GkUi.dialogOpen()) return; var t = e.target; if (t && t.matches && t.matches('input,textarea,select')) return; var i = rows.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(rows[Math.min(rows.length - 1, i + 1)]); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); select(rows[Math.max(0, i - 1)]); }
    else if (e.key === 'Enter' && cur) { location.href = cur.dataset.url; }
    else if (e.key === 'Insert' && document.getElementById('bNew')) { e.preventDefault(); location.href = document.getElementById('bNew').href; }
  });
});
</script>
@endpush
