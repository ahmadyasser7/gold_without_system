@extends('v2.layouts.gk')
{{-- V2 · كشف حساب موظف — بنفس تصميم كشف حساب العميل/المورد (st-sum + شريط اختيار + «تصفية» + كتل). $statements [employee, entries, openingBalance] $from $to $all --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $fd = fn ($v) => str_replace('-', '/', (string) $v);
    $q = array_filter(['from' => $from, 'to' => $to, 'all' => $all ? 1 : null, 'employee_id' => $statements->pluck('employee.id')->all() ?: null]);
    $blocks = $statements->map(function ($s) {
        $run = (float) $s['openingBalance']; $td = 0.0; $tc = 0.0;
        $rows = $s['entries']->map(function ($r) use (&$run, &$td, &$tc) { $d = (float) $r['debit']; $c = (float) $r['credit']; $run += $d - $c; $td += $d; $tc += $c; return $r + ['running' => $run]; });
        return ['emp' => $s['employee'], 'rows' => $rows, 'opening' => (float) $s['openingBalance'], 'debit' => $td, 'credit' => $tc, 'closing' => $run];
    });
    $multi = $blocks->count() > 1;
    $g = ['opening' => $blocks->sum('opening'), 'debit' => $blocks->sum('debit'), 'credit' => $blocks->sum('credit'), 'closing' => $blocks->sum('closing'), 'moves' => $blocks->sum(fn ($b) => $b['rows']->count())];
    $lbl = fn ($b) => abs($b) < 0.005 ? '' : ($b > 0 ? 'على الموظف' : 'للموظف');
    $canPrint = current_employee_can_route('employee-statement.print');
    $canExport = current_employee_can_route('employee-statement.export');
@endphp
@push('head')
@include('v2.parties._css')
<style>
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}.gk-root .st-fp{width:auto;gap:12px;align-items:flex-end}.gk-root .st-fp .ui-field--date{width:170px;flex:none}.gk-root .st-fp .ui-date__chev{display:none}</style>
@endpush
@section('title', 'كشف حساب موظف')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('employees.index') }}" class="cmp-bar__sec" aria-label="الموظفون"><i data-ic="users" data-s="16"></i><span>الموظفون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="#" class="cmp-bar__page" aria-current="page">كشف حساب موظف</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">كشف حساب موظف</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts" id="bar">
        @if ($canPrint && $blocks->count())<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" target="_blank" href="{{ route('employee-statement.print', $q) }}">طباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></a>@endif
        @if ($canExport && $blocks->count())<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('employee-statement.export', $q) }}">Excel</a>@endif
        <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('dashboard') }}">الرئيسية <kbd class="dv-k" dir="ltr">Esc</kbd></a>
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page" style="background:#fff">
  <div class="st-sum">
    @if ($from)<div>الافتتاحي <b class="mono">{{ $fmt(abs($g['opening'])) }}</b></div>@endif<div>مدين <b class="mono">{{ $fmt($g['debit']) }}</b></div><div>دائن <b class="mono">{{ $fmt($g['credit']) }}</b></div>
    <div class="big {{ $g['closing'] < 0 ? 'cr' : '' }}">الرصيد الختامي <b class="mono">{{ $fmt(abs($g['closing'])) }}</b> <span>{{ $lbl($g['closing']) }} · ر.س</span></div><div>الحركات <b class="mono">{{ $g['moves'] }}</b></div>
  </div>
  <form class="st-flt" id="sf" method="GET" action="{{ route('employee-statement') }}">
    <div class="st-pick" id="pick"><div class="st-pick__box" id="box">
      <span id="chips">@foreach ($statements as $s)<span class="st-chip" data-id="{{ $s['employee']->id }}">{{ $s['employee']->name }}<input type="hidden" name="employee_id[]" value="{{ $s['employee']->id }}"><button type="button" aria-label="إزالة">×</button></span>@endforeach</span>
      <input id="q" type="search" autocomplete="off" placeholder="{{ $all ? 'كل الموظفين ذوي الحركة' : 'ابحث لإضافة موظف (الرمز أو الاسم)…' }}" @disabled($all)></div><div class="st-dd" id="dd" hidden></div></div>
    <span class="st-rng" dir="ltr">{{ ($from || $to) ? $fd($from).' – '.$fd($to) : 'كل الفترات' }}</span>
    <button type="button" class="ui-btn ui-btn--soft" id="fbtn" aria-expanded="false">تصفية ▾</button>
    <span class="cbt__sp" style="flex:1"></span>
    <div class="st-fp" id="fp" hidden>
      <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ $fd($from) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
      <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ $fd($to) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
      <label class="st-all"><input type="checkbox" name="all" value="1" id="all" @checked($all)> كل الموظفين ذوي الحركة المسجّلة</label>
      <button type="submit" class="ui-btn ui-btn--primary" id="apply">تطبيق</button>
    </div>
  </form>
  <div class="st-body{{ $multi ? ' st-multi' : '' }}">
  @forelse ($blocks as $b)
    @php $emp = $b['emp']; @endphp
    <section class="st-blk{{ $multi ? '' : ' st-single' }}">
      <div class="st-blk__h"><span>{{ $emp->name }}</span>@if ($emp->employee_code)<span class="mono">{{ $emp->employee_code }}</span>@endif<span class="sp"></span><span class="m">{{ $b['rows']->count() }} حركة · الختامي <b class="mono">{{ $fmt(abs($b['closing'])) }}</b> {{ $lbl($b['closing']) }}</span></div>
      <table class="ui-table lst-grid"><thead><tr><th>التاريخ</th><th>المرجع</th><th>النوع</th><th class="w">ملاحظة</th><th class="is-end">مدين</th><th class="is-end">دائن</th><th class="is-end">الرصيد (ر.س)</th></tr></thead><tbody>
        @if ($from)<tr class="st-op"><td class="mono">{{ $fd($from) }}</td><td>—</td><td colspan="4">رصيد مُرحَّل من فترة سابقة</td><td class="is-end mono">{{ $fmt($b['opening']) }}</td></tr>@endif
        @forelse ($b['rows'] as $r)
          <tr><td class="mono">{{ $fd($r['date']) }}</td><td class="mono">{{ $r['ref_no'] }}</td><td>{{ $r['type'] }}</td><td class="w">{{ $r['note'] ?? '' }}</td><td class="is-end mono">{{ (float) $r['debit'] > 0 ? $fmt($r['debit']) : '—' }}</td><td class="is-end mono">{{ (float) $r['credit'] > 0 ? $fmt($r['credit']) : '—' }}</td><td class="is-end mono">{{ $fmt($r['running']) }}</td></tr>
        @empty<tr><td colspan="7" class="st-empty">لا توجد حركات مالية بهذي الفترة.</td></tr>@endforelse
      </tbody>@if ($b['rows']->isNotEmpty())<tfoot><tr><td colspan="4">الإجمالي / الرصيد الختامي</td><td class="is-end mono">{{ $fmt($b['debit']) }}</td><td class="is-end mono">{{ $fmt($b['credit']) }}</td><td class="is-end mono">{{ $fmt($b['closing']) }}</td></tr></tfoot>@endif</table>
    </section>
  @empty
    <div class="st-empty">{{ $all ? 'لا يوجد أي موظف له حركة مالية مسجّلة بعد.' : 'اختر موظفًا أو أكثر (أو «كل الموظفين ذوي الحركة» من «تصفية») ثم اضغط Enter أو «تطبيق».' }}</div>
  @endforelse
  @if ($multi)<div class="st-grand"><b>الإجمالي العام ({{ $blocks->count() }} موظفًا)</b><span>مدين <b class="mono">{{ $fmt($g['debit']) }}</b></span><span>دائن <b class="mono">{{ $fmt($g['credit']) }}</b></span><span>الصافي <b class="mono">{{ $fmt(abs($g['closing'])) }}</b> {{ $lbl($g['closing']) }}</span></div>@endif
  </div>
  <div class="st-bar"><span>السلفة المصروفة تظهر مدينًا، وما يسدده الموظف أو يُخصم من راتبه يظهر دائنًا · الرصيد الموجب = مستحق على الموظف.</span><span class="sp"></span></div>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Enter</kbd> عرض</span>@if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif<span><kbd dir="ltr">Esc</kbd> الرئيسية</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, SEARCH = @json(route('employees.search')), tmr;
  var q = $('#q'), dd = $('#dd'), chips = $('#chips'), all = $('#all');
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function sync() { q.disabled = all.checked; if (all.checked) { chips.innerHTML = ''; q.placeholder = 'كل الموظفين ذوي الحركة'; } }
  all.addEventListener('change', sync);
  chips.addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) b.closest('.st-chip').remove(); });
  q.addEventListener('input', function () {
    clearTimeout(tmr); var v = q.value.trim(); if (!v) { dd.hidden = true; return; }
    tmr = setTimeout(async function () {
      var r = await fetch(SEARCH + '?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }); var list = await r.json();
      dd.innerHTML = (list || []).slice(0, 12).map(function (x) { return '<div data-id="' + x.id + '" data-name="' + esc(x.name) + '"><span class="mono">' + esc(x.employee_code || x.code || x.id) + '</span>' + esc(x.name) + '</div>'; }).join('') || '<div>لا نتائج</div>'; dd.hidden = false;
    }, 250);
  });
  dd.addEventListener('click', function (e) {
    var d = e.target.closest('[data-id]'); if (!d || chips.querySelector('[data-id="' + d.dataset.id + '"]')) return;
    var c = document.createElement('span'); c.className = 'st-chip'; c.dataset.id = d.dataset.id; c.textContent = d.dataset.name;
    c.insertAdjacentHTML('beforeend', '<input type="hidden" name="employee_id[]" value="' + d.dataset.id + '"><button type="button" aria-label="إزالة">×</button>');
    chips.appendChild(c); q.value = ''; dd.hidden = true; q.focus();
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('#pick')) dd.hidden = true; });
  q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var f = dd.querySelector('[data-id]'); if (!dd.hidden && f) f.click(); else $('#sf').submit(); } });
  sync();
  var fp = $('#fp'), fb = $('#fbtn');
  fb.addEventListener('click', function (e) { e.stopPropagation(); fp.hidden = !fp.hidden; fb.setAttribute('aria-expanded', String(!fp.hidden)); });
  document.addEventListener('mousedown', function (e) { if (!fp.hidden && !e.target.closest('#fp, #fbtn, [class*="ui-date"]')) { fp.hidden = true; fb.setAttribute('aria-expanded', 'false'); } });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'كشف حساب موظف' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
  var bp = $('#bPrint');
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.code === 'KeyP' && bp) { e.preventDefault(); window.open(bp.href, '_blank'); }
    else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = $('#bBack').href;
  });
});
</script>
@endpush
