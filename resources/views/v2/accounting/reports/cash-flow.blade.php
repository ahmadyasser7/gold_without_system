@extends('v2.layouts.gk')
{{-- V2 · التدفقات النقدية — بنمط التقارير/القوائم المعتمد (شريط ملخص st-sum + زر «تصفية» ولوحته + جدول lst-grid بعرض كامل + تذييل).
     المتغيرات: $data $from $to. لا يعتمد على _rcss/_rbar المشتركة (يعدّلها وكلاء آخرون). --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $amt = fn ($n) => $n < 0 ? '('.number_format(abs($n), 2).')' : number_format($n, 2);
    $ok = abs($data['difference']) <= 0.01;
    $sections = [$data['operating'], $data['investing'], $data['financing']];
    $pos = $data['net_change'] >= 0;
    $nf = ($from || $to) ? 1 : 0;
    $rng = ($from || $to) ? (($from ? str_replace('-', '/', (string) $from) : '…').' – '.($to ? str_replace('-', '/', (string) $to) : '…')) : 'كل الفترات';
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
    $rowCount = collect($sections)->sum(fn ($s) => count($s['rows']));
@endphp

@push('head')
@include('v2.parties._css')
<style>
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root .cf-sum-pos b{color:#16856b}.gk-root .cf-sum-neg b{color:#c4293a}
.gk-root .st-sum{flex-wrap:nowrap}.gk-root .st-sum .cf-big b{font-size:17px;color:#0b7285}.gk-root .st-sum .cf-big.cr b{color:#b4540a}
.gk-root .cf-rng{color:var(--c-muted);font-size:12px;align-self:center}
.gk-root .cf-warn{margin:8px 10px 0;padding:6px 12px;border-radius:4px;font-size:12.5px;border:1px solid #f0b4bb;background:#fdecee;color:#8a1a28}
.gk-root .lst-grid .cf-sec td{background:#eef3f4;font-weight:700}
.gk-root .lst-grid .cf-sub td{font-weight:700;background:#fafbfc}
.gk-root .lst-grid .cf-ind{padding-inline-start:26px}
.gk-root .lst-grid .cf-neg{color:#c4293a}
.gk-root .lst-grid .cf-net td{background:#e6f4f7;font-weight:700;color:#0b7285}
.gk-root .lst-grid td.cf-amt,.gk-root .lst-grid th.cf-amt{width:190px;text-align:end}
</style>
@endpush

@section('title', 'التدفقات النقدية')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('accounting.reports.cash-flow') }}" class="cmp-bar__page" aria-current="page">التدفقات النقدية</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">التدفقات النقدية</span>@if ($nf)<span class="lst-note" id="note">تصفية فعّالة: التاريخ</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="{{ route('accounting.reports.cash-flow.print', array_filter(['from' => $from, 'to' => $to])) }}" target="_blank">طباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></a>
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="st-sum">
    <div>رصيد أول المدة <b class="mono">{{ $fmt($data['opening_cash']) }}</b></div>
    <div class="{{ $pos ? 'cf-sum-pos' : 'cf-sum-neg' }}">صافي التغيّر <b class="mono">{{ $fmt($data['net_change']) }}</b></div>
    <div class="cf-big {{ $data['closing_cash_actual'] < 0 ? 'cr' : '' }}">رصيد آخر المدة (الفعلي) <b class="mono">{{ $fmt($data['closing_cash_actual']) }}</b> <span>ر.س</span></div>
  </div>

  <div class="lst-tabs" role="group" aria-label="التصفية">
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z', 14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
    <span class="cf-rng mono" dir="ltr">{{ $rng }}</span>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('accounting.reports.cash-flow') }}" role="search" aria-label="تصفية التدفقات النقدية">
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', (string) $from) }}" class="ui-input ui-input--soft mono" type="text" placeholder="yyyy/mm/dd" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', (string) $to) }}" class="ui-input ui-input--soft mono" type="text" placeholder="yyyy/mm/dd" data-date></div>
        <div class="lst-flt__reset"><button type="submit" class="ui-btn ui-btn--soft">تحديث</button>@if ($nf)<a class="ui-btn ui-btn--plain" id="rst" href="{{ route('accounting.reports.cash-flow') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4', 14) !!}إعادة التعيين</a>@endif</div>
      </div>
    </form>
  </div>

  @unless ($ok)<div class="cf-warn"><b>تنبيه:</b> فرق بين رصيد النقدية الفعلي والمحسوب من الحركات = {{ $fmt($data['difference']) }} — يحتاج مراجعة.</div>@endunless

  <div class="lst-body">
    <section class="lst-card" aria-label="التدفقات النقدية">
      <div class="lst-scroll" id="scroll" tabindex="0" data-nav-stop>
        <table class="ui-table lst-grid" id="grid">
          <thead><tr><th class="lst-grow">البند</th><th class="cf-amt is-end">المبلغ (ر.س)</th></tr></thead>
          <tbody>
            @foreach ($sections as $s)
              <tr class="cf-sec"><td colspan="2">{{ $s['label'] }}</td></tr>
              @forelse ($s['rows'] as $r)<tr><td class="lst-grow cf-ind">{{ $r['label'] }}</td><td class="cf-amt mono{{ $r['amount'] < 0 ? ' cf-neg' : '' }}">{{ $amt($r['amount']) }}</td></tr>
              @empty<tr><td colspan="2" class="lst-dim cf-ind">لا توجد حركات نقدية بهذا القسم خلال الفترة.</td></tr>@endforelse
              <tr class="cf-sub"><td>صافي التدفق من {{ $s['label'] }}</td><td class="cf-amt mono">{{ $amt($s['total']) }}</td></tr>
            @endforeach
            <tr class="cf-net"><td>صافي التغيّر بالنقدية</td><td class="cf-amt mono">{{ $amt($data['net_change']) }}</td></tr>
            <tr><td class="cf-ind">(+) رصيد النقدية أول المدة</td><td class="cf-amt mono">{{ $fmt($data['opening_cash']) }}</td></tr>
          </tbody>
          <tfoot><tr><td>رصيد النقدية آخر المدة</td><td class="cf-amt mono">{{ $fmt($data['closing_cash_actual']) }}</td></tr></tfoot>
        </table>
      </div>
      <div class="lst-foot"><span class="lst-foot__info">{{ $rowCount }} بند · الفترة <span class="mono" dir="ltr">{{ $rng }}</span></span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>
@endsection

@section('gk_keys')<span><kbd dir="ltr">Alt+F</kbd> تصفية</span><span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); };
  var panel = $('#lst-fpanel'), fb = $('#fbtn');
  function openF(open, remember) {
    panel.hidden = !open; fb.setAttribute('aria-expanded', String(open));
    if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} }
  }
  fb.addEventListener('click', function () { openF(panel.hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || panel.dataset.active === '1') openF(true, false);
  var flt = $('#flt');
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) flt.submit(); });
  });
  var bp = $('#bPrint');
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.code === 'KeyP' && bp) { e.preventDefault(); window.open(bp.href, '_blank'); }
    else if (e.altKey && e.code === 'KeyF') { e.preventDefault(); openF(panel.hidden); }
    else if (e.key === 'Escape' && !panel.hidden && panel.contains(document.activeElement)) { openF(false); fb.focus(); }
  });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'التدفقات النقدية' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
});
</script>
@endpush
