@extends('v2.layouts.gk')
{{-- V2 · أرصدة الأطراف (عملاء/موردون) — بنمط القوائم المعتمد (تبويبات + لوحة تصفية + جدول كامل العرض + صف إجماليات ثابت).
     المتغيرات: $rows. التصفية والترقيم من جهة المتصفح (الكنترولر يرجّع كل الأطراف). --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $cust = $rows->where('party_type', 'customer'); $supp = $rows->where('party_type', 'supplier');
    $sorted = $rows->sortByDesc(fn ($r) => abs($r['balance']))->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp
@push('head')
<style>
.gk-root{--tt:#0b7285}
.gk-root .tt-bar{--tt:#0b7285}.gk-root .tt-pg.is-on{border-color:#0b7285;background:#0b7285;color:#fff}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .st-sum{display:flex;gap:0;border:1px solid var(--c-line);background:#fff;margin:8px 10px 0;border-radius:4px;flex-wrap:wrap}
.gk-root .st-sum>div{padding:6px 16px;border-inline-start:1px solid var(--c-line);display:flex;gap:8px;align-items:baseline;font-size:12px;color:var(--c-muted)}
.gk-root .st-sum>div:first-child{border-inline-start:0}
.gk-root .st-sum b{font-size:15px;color:var(--c-ink)}
.gk-root .st-sum .big b{font-size:17px;color:#0b7285}
.gk-root .st-sum .note{margin-inline-start:auto;font-size:11.5px}
.gk-root .pb-neg{color:#c4293a}
</style>
@endpush
@section('title', 'أرصدة الأطراف')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'أرصدة الأطراف', 'rnote' => $rows->count().' طرف', 'rtools' => '<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.party-balances.print')).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="st-sum">
    <div>أرصدة العملاء <b class="mono">{{ $fmt($cust->sum('balance')) }}</b></div>
    <div>أرصدة الموردين <b class="mono">{{ $fmt($supp->sum('balance')) }}</b></div>
    <div class="big">الصافي <b class="mono">{{ $fmt($rows->sum('balance')) }}</b> <span>ر.س</span></div>
    <div class="note">الموجب = مستحق لنا · السالب = مستحق علينا</div>
  </div>
  <div class="lst-tabs" role="group" aria-label="تصفية بالنوع">
    <div class="lst-seg" id="tabs">
      <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true">الكل <b>{{ $rows->count() }}</b></button>
      <button type="button" class="lst-tab" data-v="customer" aria-pressed="false">عملاء <b>{{ $cust->count() }}</b></button>
      <button type="button" class="lst-tab" data-v="supplier" aria-pressed="false">موردون <b>{{ $supp->count() }}</b></button>
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn" hidden>0</b></button>
  </div>
  <div id="lst-fpanel" class="lst-fpanel" hidden>
    <form class="lst-flt" id="flt" onsubmit="return false" role="search" aria-label="بحث وتصفية">
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث بالاسم</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="اسم العميل أو المورد…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open"><div class="lst-flt__reset"><button type="button" class="ui-btn ui-btn--plain" id="rst">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</button></div></div>
    </form>
  </div>
  <div class="lst-body">
    <section class="lst-card" aria-label="أرصدة الأطراف">
      <div class="tt-bar tt-bar--one" id="ttbar" hidden>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" data-native>@foreach ([25, 50, 100] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select></label>
        <nav class="tt-pager tt-pager--mini" id="pager" aria-label="تنقل الصفحات"><span class="tt-pager__info" id="pinfo"></span>
          <div class="tt-pager__btns"><button type="button" class="tt-pg tt-pg--ico" id="pPrev" aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</button><span class="tt-pg-of" id="pOf"></span><button type="button" class="tt-pg tt-pg--ico" id="pNext" aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</button></div></nav>
      </div>
      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        @if ($sorted->count())
        <table class="ui-table lst-grid" id="grid">
          <thead><tr><th style="width:110px">النوع</th><th class="lst-grow">الاسم</th><th class="is-end" style="width:190px">الرصيد (ر.س)</th></tr></thead>
          <tbody id="tb">@foreach ($sorted as $r)<tr class="lst-row" data-t="{{ $r['party_type'] }}" data-n="{{ $r['name'] }}" data-b="{{ (float) $r['balance'] }}"><td>{{ $r['party_type'] === 'customer' ? 'عميل' : 'مورد' }}</td><td class="lst-grow">{{ $r['name'] }}</td><td class="is-end mono{{ $r['balance'] < 0 ? ' pb-neg' : '' }}">{{ $fmt($r['balance']) }}</td></tr>@endforeach</tbody>
          <tfoot id="tf"><tr><td colspan="2">الإجمالي (<span id="cn">{{ $rows->count() }}</span> طرف)</td><td class="is-end mono" id="ts">{{ $fmt($rows->sum('balance')) }}</td></tr></tfoot>
        </table>
        <div class="lst-state" id="state" hidden><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد أرصدة تطابق التصفية الحالية.</p><button type="button" class="ui-btn ui-btn--soft" id="rst2">إعادة ضبط التصفية</button></div></div>
        @else
          <div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p>لا توجد أرصدة.</p></div></div>
        @endif
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $rows->count() }} من {{ $rows->count() }} طرف</span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+F</kbd> بحث</span><span><kbd dir="ltr">Alt+F</kbd> تصفية</span><span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var rows = $$('#tb tr.lst-row'), type = '', page = 1, per = 25, PRINT = @json(route('accounting.reports.party-balances.print'));
  var q = $('#f-q');
  function openF(open) { $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open)); }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  function apply() {
    var s = q.value.trim().toLowerCase(), vis = [], sum = 0;
    rows.forEach(function (r) { var ok = (!type || r.dataset.t === type) && (!s || r.dataset.n.toLowerCase().indexOf(s) > -1); r._ok = ok; if (ok) { vis.push(r); sum += parseFloat(r.dataset.b); } });
    var last = Math.max(1, Math.ceil(vis.length / per)); page = Math.min(page, last);
    var from = (page - 1) * per, to = from + per;
    rows.forEach(function (r) { r.hidden = true; });
    vis.forEach(function (r, i) { r.hidden = !(i >= from && i < to); });
    if (!$('#grid')) return;
    $('#cn').textContent = vis.length; $('#ts').textContent = fmt(sum);
    $('#grid').hidden = !vis.length; $('#state').hidden = !!vis.length;
    $('#ttbar').hidden = vis.length <= 25;
    $('#pinfo').textContent = 'صفحة ' + page + ' من ' + last; $('#pOf').textContent = page + ' / ' + last;
    $('#pPrev').disabled = page <= 1; $('#pNext').disabled = page >= last;
    $('#finfo').textContent = Math.min(per, Math.max(0, vis.length - from)) + ' من ' + vis.length + ' طرف';
    var n = (s ? 1 : 0); $('#fn').textContent = n; $('#fn').hidden = !n;
  }
  function reset() { q.value = ''; type = ''; page = 1; $$('#tabs .lst-tab').forEach(function (b) { var on = b.dataset.v === ''; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', String(on)); }); apply(); }
  $('#tabs').addEventListener('click', function (e) { var b = e.target.closest('.lst-tab'); if (!b) return; type = b.dataset.v; page = 1; $$('#tabs .lst-tab').forEach(function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); });
  q.addEventListener('input', function () { page = 1; apply(); });
  $('#per').addEventListener('change', function () { per = +this.value; page = 1; apply(); });
  $('#pPrev').addEventListener('click', function () { page--; apply(); }); $('#pNext').addEventListener('click', function () { page++; apply(); });
  $('#rst').addEventListener('click', reset); if ($('#rst2')) $('#rst2').addEventListener('click', reset);
  document.addEventListener('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && !e.shiftKey && e.code === 'KeyF') { e.preventDefault(); openF(true); q.focus(); q.select(); }
    else if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); }
    else if (mod && !e.altKey && e.code === 'KeyP') { e.preventDefault(); window.open(PRINT, '_blank'); }
    else if (e.key === 'Escape' && document.activeElement === q && q.value) { q.value = ''; apply(); }
  });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'أرصدة الأطراف' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav(); apply();
});
</script>
@endpush
