@extends('v2.layouts.gk')
{{-- V2 · تقرير أعمار الديون — بنمط القوائم المعتمد: شريط ملخص + تبويبات الأقسام + لوحة «تصفية» + جدول موحّد + صف إجماليات ثابت.
     المتغيرات: $asOf $summary $suppliers $customerCredits $customerDebits. التبويب والتصفية والترقيم من جهة المتصفح؛ «حتى تاريخ» من الخادم. --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $q = array_filter(['as_of' => $asOf, 'sections' => ['suppliers', 'customer_credits', 'customer_debits']]);
    $bk = ['0-30 يوم' => 'done', '31-60 يوم' => 'neutral', '61-90 يوم' => 'wait', 'أكثر من 90 يوم' => 'alert', 'بدون تاريخ' => 'neutral'];
    $buckets = array_keys($bk);
    $groups = [
        ['k' => 's', 'l' => 'الموردون', 'rows' => $suppliers, 'route' => 'supplier-statement', 'p' => 'supplier_id'],
        ['k' => 'cc', 'l' => 'دائنو سندات العرض', 'rows' => $customerCredits, 'route' => 'customer-statement', 'p' => 'customer_id'],
        ['k' => 'cd', 'l' => 'مدينون', 'rows' => $customerDebits, 'route' => 'customer-statement', 'p' => 'customer_id'],
    ];
    $all = $suppliers->count() + $customerCredits->count() + $customerDebits->count();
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
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root #lst-fpanel{flex:none!important;height:auto!important}
.gk-root .st-sum{display:flex;gap:0;border:1px solid var(--c-line);background:#fff;margin:8px 10px 0;border-radius:4px;flex-wrap:wrap}
.gk-root .st-sum>div{padding:6px 16px;border-inline-start:1px solid var(--c-line);display:flex;gap:8px;align-items:baseline;font-size:12px;color:var(--c-muted)}
.gk-root .st-sum>div:first-child{border-inline-start:0}
.gk-root .st-sum b{font-size:15px;color:var(--c-ink)}
.gk-root .st-sum .big b{font-size:17px;color:#0b7285}
.gk-root .st-sum .note{margin-inline-start:auto;font-size:11.5px}
.gk-root .lst-tabs .lst-seg{flex:0 1 auto;width:auto}.gk-root .lst-tab{flex:none}
.gk-root .lst-no a{color:inherit}.gk-root .ag-n a{color:var(--c-ink);text-decoration:none}.gk-root .ag-n a:hover{color:#0b7285;text-decoration:underline}
.gk-root .ag-rv{font-size:11px;color:#b4540a;margin-inline-start:6px}
</style>
@endpush
@section('title', 'تقرير أعمار الديون')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'أعمار الديون', 'rnote' => $all.' طرف', 'rtools' => '<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="'.e(route('dashboard')).'">الرئيسية <kbd class="dv-k" dir="ltr">Esc</kbd></a><a class="ui-btn ui-btn--soft fsa-act lst-b" id="bXls" href="'.e(route('reports.aging.export', $q)).'">تصدير Excel</a><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('reports.aging.print', $q)).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="st-sum">
    <div>الموردون ({{ number_format($summary['suppliers_count']) }}) <b class="mono">{{ $fmt($summary['suppliers_total']) }}</b></div>
    <div>دائنو سندات العرض ({{ number_format($summary['customer_credits_count']) }}) <b class="mono">{{ $fmt($summary['customer_credits_total']) }}</b></div>
    <div class="big">مدينون ({{ number_format($summary['customer_debits_count']) }}) <b class="mono">{{ $fmt($summary['customer_debits_total']) }}</b> <span>ر.س</span></div>
    <div class="note">{{ $asOf ? 'حتى '.str_replace('-', '/', (string) $asOf) : 'حتى اليوم' }} · مَن عليه فلوس ومنذ متى — مرتبة حسب مدة عدم الحركة</div>
  </div>

  <div class="lst-tabs" role="group" aria-label="القسم">
    <div class="lst-seg" id="tabs">
      <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true">الكل <b>{{ $all }}</b></button>
      @foreach ($groups as $g)<button type="button" class="lst-tab" data-v="{{ $g['k'] }}" aria-pressed="false">{{ $g['l'] }} <b>{{ $g['rows']->count() }}</b></button>@endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $asOf ? '' : ' hidden' }}>{{ $asOf ? 1 : 0 }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('reports.aging') }}" role="search" aria-label="بحث وتصفية">
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث بالاسم</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span><input id="f-q" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="اسم العميل أو المورد…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-as" class="ui-field__label">حتى تاريخ</label><input id="f-as" name="as_of" value="{{ str_replace('-', '/', (string) $asOf) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="f-bk" class="ui-field__label">الفئة العمرية</label><div class="ui-field__control"><select id="f-bk" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($buckets as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach</select></div></div>
        <div class="lst-flt__reset"><button type="submit" class="ui-btn ui-btn--primary" id="apply">تطبيق</button><button type="button" class="ui-btn ui-btn--plain" id="rst">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</button></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="أعمار الديون">
      <div class="tt-bar tt-bar--one" id="ttbar" hidden>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" data-native>@foreach ([25, 50, 100] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select></label>
        <nav class="tt-pager tt-pager--mini" id="pager" aria-label="تنقل الصفحات"><span class="tt-pager__info" id="pinfo"></span>
          <div class="tt-pager__btns"><button type="button" class="tt-pg tt-pg--ico" id="pPrev" aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</button><span class="tt-pg-of" id="pOf"></span><button type="button" class="tt-pg tt-pg--ico" id="pNext" aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</button></div></nav>
      </div>
      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        @if ($all)
        <table class="ui-table lst-grid" id="grid">
          <thead><tr><th style="width:140px">القسم</th><th class="lst-grow">الاسم</th><th class="is-end" style="width:150px">الرصيد (ر.س)</th><th style="width:110px">آخر حركة</th><th class="is-end" style="width:90px">أيام</th><th style="width:130px">الفئة العمرية</th></tr></thead>
          <tbody id="tb">
          @foreach ($groups as $g)@foreach ($g['rows'] as $r)
            <tr class="lst-row" data-k="{{ $g['k'] }}" data-n="{{ $r['name'] }}" data-b="{{ (float) $r['balance'] }}" data-bk="{{ $r['bucket'] }}">
              <td>{{ $g['l'] }}</td>
              <td class="lst-grow ag-n"><a href="{{ route($g['route'], [$g['p'] => [$r['id']]]) }}" tabindex="-1">{{ $r['name'] }}</a>@if (($r['type'] ?? '') === 'supplier' && ($r['is_reversed'] ?? false))<span class="ag-rv">رصيد مدين لنا</span>@endif</td>
              <td class="is-end mono">{{ $fmt($r['balance']) }}</td>
              <td class="mono">{{ $r['last_activity'] ? str_replace('-', '/', $r['last_activity']) : '—' }}</td>
              <td class="is-end mono">{{ ($r['days_since'] ?? null) !== null ? $r['days_since'] : '—' }}</td>
              <td><span class="ui-chip ui-chip--{{ $bk[$r['bucket']] ?? 'neutral' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $r['bucket'] }}</span></td>
            </tr>
          @endforeach @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="2">الإجمالي (<span id="cn">{{ $all }}</span> طرف)</td><td class="is-end mono" id="ts">0.00</td><td colspan="3"></td></tr></tfoot>
        </table>
        <div class="lst-state" id="state" hidden><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد أرصدة تطابق التصفية الحالية.</p><button type="button" class="ui-btn ui-btn--soft" id="rst2">إعادة ضبط التصفية</button></div></div>
        @else
          <div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p>لا توجد أرصدة مفتوحة.</p></div></div>
        @endif
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $all }} من {{ $all }} طرف</span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+F</kbd> بحث</span><span><kbd dir="ltr">Alt+F</kbd> تصفية</span><span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span><span><kbd dir="ltr">Esc</kbd> الرئيسية</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var PRINT = @json(route('reports.aging.print', $q)), HOME = @json(route('dashboard'));
  var q = $('#f-q'), bk = $('#f-bk');
  function openF(open) { $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open)); }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  var rows = $$('#tb tr.lst-row'), tab = '', page = 1, per = 25;
  function apply() {
    var s = q.value.trim().toLowerCase(), b = bk.value, vis = [], sum = 0;
    rows.forEach(function (r) { var ok = (!tab || r.dataset.k === tab) && (!b || r.dataset.bk === b) && (!s || r.dataset.n.toLowerCase().indexOf(s) > -1); if (ok) { vis.push(r); sum += parseFloat(r.dataset.b); } });
    var last = Math.max(1, Math.ceil(vis.length / per)); page = Math.min(page, last);
    var from = (page - 1) * per, to = from + per;
    rows.forEach(function (r) { r.hidden = true; }); vis.forEach(function (r, i) { r.hidden = !(i >= from && i < to); });
    if (!$('#grid')) return;
    $('#cn').textContent = vis.length; $('#ts').textContent = fmt(sum);
    $('#grid').hidden = !vis.length; $('#state').hidden = !!vis.length; $('#ttbar').hidden = vis.length <= 25;
    $('#pinfo').textContent = 'صفحة ' + page + ' من ' + last; $('#pOf').textContent = page + ' / ' + last;
    $('#pPrev').disabled = page <= 1; $('#pNext').disabled = page >= last;
    $('#finfo').textContent = Math.min(per, Math.max(0, vis.length - from)) + ' من ' + vis.length + ' طرف';
    var n = (s ? 1 : 0) + (b ? 1 : 0) + ($('#f-as').value ? 1 : 0); $('#fn').textContent = n; $('#fn').hidden = !n;
  }
  function reset() { q.value = ''; bk.value = ''; tab = ''; page = 1; $$('#tabs .lst-tab').forEach(function (x) { var on = x.dataset.v === ''; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); }
  $('#tabs').addEventListener('click', function (e) { var t = e.target.closest('.lst-tab'); if (!t) return; tab = t.dataset.v; page = 1; $$('#tabs .lst-tab').forEach(function (x) { var on = x === t; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); });
  q.addEventListener('input', function () { page = 1; apply(); }); bk.addEventListener('change', function () { page = 1; apply(); });
  q.form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target === q) e.preventDefault(); });
  $('#per').addEventListener('change', function () { per = +this.value; page = 1; apply(); });
  $('#pPrev').addEventListener('click', function () { page--; apply(); }); $('#pNext').addEventListener('click', function () { page++; apply(); });
  $('#rst').addEventListener('click', function () { if ($('#f-as').value) { location.href = @json(route('reports.aging')); } else reset(); });
  if ($('#rst2')) $('#rst2').addEventListener('click', reset);
  document.addEventListener('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && !e.shiftKey && e.code === 'KeyF') { e.preventDefault(); openF(true); q.focus(); q.select(); }
    else if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); }
    else if (mod && !e.altKey && e.code === 'KeyP') { e.preventDefault(); window.open(PRINT, '_blank'); }
    else if (e.key === 'Escape' && !(document.activeElement && document.activeElement.matches('input,select'))) { location.href = HOME; }
  });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'أعمار الديون' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav(); apply();
});
</script>
@endpush
