{{-- V2 · سجل الإصدارات. $releases [version,date,items[]] — بنمط القوائم المعتمد: ملخص + تبويبات + «تصفية» + جدول مجمّع بالإصدار. --}}
@extends('v2.layouts.gk')

@php
    $favTitle = 'سجل الإصدارات';
    $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $rel = collect($releases)->values()->map(function ($r, $i) use ($months) {
        $d = \Illuminate\Support\Carbon::parse($r['date']);
        return ['v' => $r['version'], 'latest' => $i === 0, 'y' => (string) $d->year, 'date' => $d->format('d').' '.$months[$d->month - 1].' '.$d->year, 'items' => $r['items']];
    });
    $nItems = $rel->sum(fn ($r) => count($r['items']));
    $years = $rel->pluck('y')->unique()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp

@push('head')
<style>
.gk-root{--tt:#0b7285}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root #lst-fpanel{flex:none!important;height:auto!important}
.gk-root .st-sum{display:flex;gap:0;border:1px solid var(--c-line);background:#fff;margin:8px 10px 0;border-radius:4px;flex-wrap:wrap}
.gk-root .st-sum>div{padding:6px 16px;border-inline-start:1px solid var(--c-line);display:flex;gap:8px;align-items:baseline;font-size:12px;color:var(--c-muted)}
.gk-root .st-sum>div:first-child{border-inline-start:0}
.gk-root .st-sum b{font-size:15px;color:var(--c-ink)}
.gk-root .st-sum .big b{font-size:17px;color:#0b7285}
.gk-root .st-sum .note{margin-inline-start:auto;font-size:11.5px}
.gk-root .lst-tab{flex:none}
.gk-root tr.rl-h td{background:#eef6f8;border-top:1px solid var(--c-line);font-weight:700;color:var(--c-ink);padding:7px 12px}
.gk-root tr.rl-h .rl-v{color:#0b7285;font-size:13.5px}
.gk-root tr.rl-h .rl-d{color:var(--c-muted);font-weight:500;font-size:12px;margin-inline-start:10px}
.gk-root tr.rl-h .ui-chip{margin-inline-start:10px}
.gk-root td.rl-i{white-space:normal;line-height:1.65}
.gk-root td.rl-n{width:42px;color:var(--c-muted);text-align:center}
</style>
@endpush

@section('title', 'سجل الإصدارات')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['سجل الإصدارات', null]],
    'titleHtml' => '<span class="sr-only">سجل الإصدارات</span> <span class="lst-count"><b class="mono">'.$rel->count().'</b>إصدار</span>',
    'actsHtml' => '<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="'.route('dashboard').'">الرئيسية <kbd class="dv-k" dir="ltr">Esc</kbd></a>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+F</kbd> بحث</span><span><kbd dir="ltr">Alt+F</kbd> تصفية</span><span><kbd dir="ltr">Esc</kbd> الرئيسية</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="st-sum">
    <div class="big">آخر إصدار <b class="mono">{{ $rel->first()['v'] ?? '—' }}</b></div>
    <div>الإصدارات <b class="mono">{{ $rel->count() }}</b></div><div>التحديثات <b class="mono">{{ $nItems }}</b></div>
    <div class="note">كل جديد يضاف للنظام — الأحدث أولًا</div>
  </div>
  <div class="lst-tabs" role="group" aria-label="السنة">
    <div class="lst-seg" id="tabs">
      <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true">الكل <b>{{ $rel->count() }}</b></button>
      @foreach ($years as $y)<button type="button" class="lst-tab" data-v="{{ $y }}" aria-pressed="false">{{ $y }} <b>{{ $rel->where('y', $y)->count() }}</b></button>@endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn" hidden>0</b></button>
  </div>
  <div id="lst-fpanel" class="lst-fpanel" hidden>
    <form class="lst-flt" id="flt" onsubmit="return false" role="search" aria-label="بحث">
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span><input id="f-q" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="ابحث في نص التحديثات أو رقم الإصدار…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open"><div class="lst-flt__reset"><button type="button" class="ui-btn ui-btn--plain" id="rst">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</button></div></div>
    </form>
  </div>
  <div class="lst-body">
    <section class="lst-card" aria-label="سجل الإصدارات">
      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        <table class="ui-table lst-grid" id="relt">
          <thead><tr><th style="width:42px">#</th><th class="lst-grow">ما الجديد</th></tr></thead>
          <tbody id="tb">
          @foreach ($rel as $r)
            <tr class="rl-h" data-g="{{ $r['v'] }}" data-y="{{ $r['y'] }}"><td colspan="2"><span class="rl-v">الإصدار <bdi dir="ltr">{{ $r['v'] }}</bdi></span><span class="rl-d">·&nbsp; {{ $r['date'] }}</span>@if ($r['latest'])<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>الأحدث</span>@endif</td></tr>
            @foreach ($r['items'] as $k => $it)
              <tr class="lst-row" data-g="{{ $r['v'] }}" data-y="{{ $r['y'] }}" data-q="{{ $r['v'] }} {{ $it }}"><td class="rl-n mono">{{ $k + 1 }}</td><td class="lst-grow rl-i">{{ $it }}</td></tr>
            @endforeach
          @endforeach
          </tbody>
        </table>
        <div class="lst-state" id="state" hidden><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد تحديثات تطابق التصفية الحالية.</p><button type="button" class="ui-btn ui-btn--soft" id="rst2">إعادة ضبط التصفية</button></div></div>
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $nItems }} من {{ $nItems }} تحديث</span><span class="lst-foot__sp"></span><span class="lst-foot__note">الأحدث أولًا</span></div>
    </section>
  </div>
</div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var items = $$('#tb tr.lst-row'), heads = $$('#tb tr.rl-h'), tab = '', q = $('#f-q'), total = items.length;
  function openF(o) { $('#lst-fpanel').hidden = !o; $('#fbtn').setAttribute('aria-expanded', String(o)); }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  function apply() {
    var s = q.value.trim().toLowerCase(), n = 0, seen = {};
    items.forEach(function (r) { var ok = (!tab || r.dataset.y === tab) && (!s || r.dataset.q.toLowerCase().indexOf(s) > -1); r.hidden = !ok; if (ok) { n++; seen[r.dataset.g] = 1; } });
    heads.forEach(function (h) { h.hidden = !seen[h.dataset.g]; });
    $('#relt').hidden = !n; $('#state').hidden = !!n;
    $('#finfo').textContent = n + ' من ' + total + ' تحديث';
    $('#fn').textContent = s ? 1 : 0; $('#fn').hidden = !s;
  }
  function reset() { q.value = ''; tab = ''; $$('#tabs .lst-tab').forEach(function (x) { var on = x.dataset.v === ''; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); }
  $('#tabs').addEventListener('click', function (e) { var t = e.target.closest('.lst-tab'); if (!t) return; tab = t.dataset.v; $$('#tabs .lst-tab').forEach(function (x) { var on = x === t; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); });
  q.addEventListener('input', apply); $('#rst').addEventListener('click', reset); $('#rst2').addEventListener('click', reset);
  document.addEventListener('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && !e.shiftKey && e.code === 'KeyF') { e.preventDefault(); openF(true); q.focus(); q.select(); }
    else if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); }
    else if (e.key === 'Escape' && document.activeElement === document.body) { var b = $('#bBack'); if (b) b.click(); }
  });
});
</script>
@endpush
