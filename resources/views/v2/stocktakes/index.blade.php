{{-- V2 · جرد المخزون — قائمة أوراق الجرد. تُقدَّم تلقائيًا لمستخدمي V2. المتغيرات: $stocktakes (مع warehouse و lines_count) --}}
@extends('v2.layouts.gk')

@php
    $canCreate = current_employee_can_route('stocktakes.create');
    $canCompare = current_employee_can_route('stocktakes.compare');
    $cnt = ['all' => $stocktakes->count(), 'draft' => $stocktakes->where('status', 'draft')->count(), 'posted' => $stocktakes->where('status', 'posted')->count(), 'canceled' => $stocktakes->where('status', 'canceled')->count()];
    $lbl = ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'];
@endphp

@push('head')
<style>
.gk-root .wh{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .wh-tabs{display:flex;gap:8px;align-items:center;padding:8px 10px 0}.gk-root .wh-tabs .sp{flex:1}
.gk-root .wh-seg{display:inline-flex}.gk-root .wh-seg button{border:1px solid var(--c-line);margin-inline-start:-1px;background:#fff;padding:3px 14px;font:inherit;font-size:12.5px;cursor:pointer;color:var(--c-muted)}.gk-root .wh-seg button.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}.gk-root .wh-seg b{margin-inline-start:6px;font-weight:600;opacity:.8}
.gk-root .wh-card{min-height:260px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;overflow:auto}
.gk-root .wh-card table{width:100%;border-collapse:collapse}.gk-root .wh-card th,.gk-root .wh-card td{white-space:nowrap}.gk-root .wh-card td.w,.gk-root .wh-card th.w{width:100%;white-space:normal}
.gk-root .wh-card td{height:27px}.gk-root .wh-card tbody tr{cursor:default}.gk-root .wh-card tr.cur td{background:#d9e8ff!important}
.gk-root .wh-code{font-family:'IBM Plex Mono',monospace;font-weight:700}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px}.gk-root .c-draft{background:#fff3e0;color:#b54708}.gk-root .c-posted{background:#e7f6ee;color:#1b7a43}.gk-root .c-canceled{background:#f1f3f6;color:#64748b}
.gk-root .wh-foot{display:flex;gap:14px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px 10px;font-size:12.5px}.gk-root .wh-foot .sp{flex:1}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', 'جرد المخزون')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('stocktakes.index') }}" class="cmp-bar__page" aria-current="page">جرد المخزون</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">جرد المخزون</span> <span class="lst-count"><b class="mono" id="cnt">{{ $cnt['all'] }}</b>ورقة جرد</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <a class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen" href="#" aria-disabled="true">فتح <kbd class="dv-k" dir="ltr">Enter</kbd></a>
          @if ($canCompare)<button type="submit" form="cf" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bCmp" title="مقارنة قطع الأوراق المحددة بالمخزون">جرد القطع (<span id="cmpN">0</span>)</button>@endif
          @if ($canCreate)<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('stocktakes.create') }}"><i data-ic="plus" data-s="18" data-w="2"></i>ورقة جرد جديدة <kbd class="dv-k" dir="ltr">Ins</kbd></a>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
@if ($stocktakes->isEmpty())
  <div class="wh-card" style="display:grid;place-items:center;text-align:center;padding:40px">
    <div><p><b>لا توجد أوراق جرد بعد</b><br><span class="lst-dim">افتح ورقة جرد لمستودع، سجّل القطع الموجودة، ثم رحّلها.</span></p>
    @if ($canCreate)<a class="ui-btn ui-btn--primary" href="{{ route('stocktakes.create') }}">ورقة جرد جديدة</a>@endif</div>
  </div>
@else
  <div class="wh-tabs">
    <span class="wh-seg" id="seg">
      <button type="button" data-t="all" class="on">الكل<b>{{ $cnt['all'] }}</b></button>
      <button type="button" data-t="draft">مسودة<b>{{ $cnt['draft'] }}</b></button>
      <button type="button" data-t="posted">مُرحّل<b>{{ $cnt['posted'] }}</b></button>
      <button type="button" data-t="canceled">ملغى<b>{{ $cnt['canceled'] }}</b></button>
    </span><span class="sp"></span>
  </div>
  <form id="cf" method="GET" action="{{ route('stocktakes.compare') }}" class="wh-card">
    <table class="ui-table lst-grid" id="t">
      <thead><tr><th style="width:30px"><input type="checkbox" id="all" aria-label="تحديد الكل"></th><th>رقم الجرد</th><th class="w">المستودع</th><th>التاريخ</th><th class="is-end">عدد القطع</th><th>الحالة</th></tr></thead>
      <tbody id="tb">
      @foreach ($stocktakes as $s)
        <tr data-id="{{ $s->id }}" data-st="{{ $s->status }}" data-url="{{ route('stocktakes.show', $s) }}">
          <td><input type="checkbox" name="ids[]" value="{{ $s->id }}" class="ck" data-wh="{{ $s->warehouse_id }}"></td>
          <td><span class="wh-code">{{ $s->stocktake_no }}</span></td>
          <td class="w">{{ $s->warehouse->name }}</td>
          <td class="mono">{{ $s->stocktake_date->format('Y-m-d') }}</td>
          <td class="is-end mono">{{ number_format($s->lines_count) }}</td>
          <td><span class="wh-chip c-{{ $s->status }}">{{ $lbl[$s->status] ?? $s->status }}</span></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </form>
  <div class="wh-foot"><span id="fc">{{ $cnt['all'] }} ورقة</span><span class="sp"></span><span class="lst-dim">حدّد ورقة أو أكثر (لنفس المستودع) ثم «جرد القطع» لمقارنة قطعها بالمخزون</span></div>
@endif
</div></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span>
  <span><kbd dir="ltr">Enter</kbd> فتح</span>
  <span><kbd dir="ltr">Space</kbd> تحديد للمقارنة</span>
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> ورقة جديدة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif
  var tb = $('#tb'); if (!tb) return;
  var rows = $$('#tb tr'), cur = null, tab = 'all';
  function vis() { return rows.filter(function (r) { return !r.hidden; }); }
  function render() {
    var n = 0; rows.forEach(function (r) { var s = tab === 'all' || r.dataset.st === tab; r.hidden = !s; if (s) n++; });
    $$('#seg button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === tab); }); $('#fc').textContent = n + ' ورقة';
  }
  function select(r) {
    rows.forEach(function (x) { x.classList.remove('cur'); }); cur = r; if (!r) return; r.classList.add('cur'); r.scrollIntoView({ block: 'nearest' });
    var o = $('#bOpen'); o.href = r.dataset.url; o.classList.remove('lst-dis'); o.removeAttribute('aria-disabled');
  }
  function cmp() {
    var ck = $$('.ck:checked'), b = $('#bCmp'); if (!b) return; $('#cmpN').textContent = ck.length;
    var same = ck.every(function (c) { return c.dataset.wh === ck[0].dataset.wh; });
    b.classList.toggle('lst-dis', !ck.length); if (ck.length && !same) b.title = 'الأوراق المحددة تخص مستودعات مختلفة'; else b.title = 'مقارنة قطع الأوراق المحددة بالمخزون';
  }
  rows.forEach(function (r) {
    r.addEventListener('click', function (e) { if (e.target.closest('input')) return; select(r); });
    r.addEventListener('dblclick', function () { location.href = r.dataset.url; });
    $('.ck', r).addEventListener('change', cmp);
  });
  $('#all').addEventListener('change', function () { var on = this.checked; vis().forEach(function (r) { $('.ck', r).checked = on; }); cmp(); });
  $$('#seg button').forEach(function (b) { b.addEventListener('click', function () { tab = b.dataset.t; render(); }); });
  $('#cf').addEventListener('submit', function (e) {
    var ck = $$('.ck:checked'); if (!ck.length) { e.preventDefault(); return; }
    if (!ck.every(function (c) { return c.dataset.wh === ck[0].dataset.wh; })) { e.preventDefault(); GkUi.toast('لا يمكن مقارنة أوراق جرد من مستودعات مختلفة', 3000); }
  });
  document.addEventListener('keydown', function (e) {
    if (GkUi.dialogOpen()) return; var t = e.target; if (t && t.matches && t.matches('input:not(.ck),textarea,select')) return;
    var v = vis(), i = v.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(v[Math.min(v.length - 1, i + 1)]); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); select(v[Math.max(0, i - 1)]); }
    else if (e.key === 'Enter' && cur) { location.href = cur.dataset.url; }
    else if (e.key === ' ' && cur) { e.preventDefault(); var c = $('.ck', cur); c.checked = !c.checked; cmp(); }
    else if (e.key === 'Insert' && $('#bNew')) { e.preventDefault(); location.href = $('#bNew').href; }
    else if (e.key >= '1' && e.key <= '4' && e.altKey) { e.preventDefault(); tab = ['all', 'draft', 'posted', 'canceled'][+e.key - 1]; render(); }
  });
  render();
});
</script>
@endpush
