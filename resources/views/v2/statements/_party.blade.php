{{-- V2 · كشف حساب الطرف (عميل/مورد) — من docs/design-proposals/customers-suppliers/statement
     البيانات: PartyProfileService::statementPage. الأرقام من PartyLedgerService (افتتاحي قبل from + حركات + رصيد جارٍ).
     «كل الأطراف ذوي النشاط» بحد أقصى {{ $cap }} طرفًا مع رسالة عند التجاوز. طباعة/Excel/CSV بنفس معاملات الصفحة. --}}
@php
    $isC = $partyType === 'customer';
    $param = $isC ? 'customer_id' : 'supplier_id';
    $route = $isC ? 'customer-statement' : 'supplier-statement';
    $other = $isC ? 'supplier-statement' : 'customer-statement';
    $dir = $isC ? ['عليه', 'له'] : ['له', 'عليه'];
    $fmt = fn ($n) => number_format((float) $n, 2);
    $lbl = fn ($b) => abs($b) < 0.005 ? '' : ($b > 0 ? $dir[0] : $dir[1]);
    $q = array_filter(['from' => $from, 'to' => $to, 'all' => $all ? 1 : null, $param => $picked->pluck('id')->all() ?: null]);
    $multi = $blocks->count() > 1;
    $canPrint = current_employee_can_route($route.'.print');
    $canExport = current_employee_can_route($route.'.export');
@endphp

@push('head')
@include('v2.parties._css')
<style>.gk-root .st-fp{width:auto;gap:12px;align-items:flex-end}.gk-root .st-fp .ui-field--date{width:170px;flex:none}.gk-root .st-fp .ui-date__chev{display:none}</style>
@endpush

@section('title', $isC ? 'كشف حساب عميل' : 'كشف حساب مورد')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="العملاء والموردين"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 4h18v11H3z M8 20h8 M12 15v5 M7 9h6"></path></svg><span>العملاء والموردين</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="#" class="cmp-bar__page" aria-current="page">كشف حساب الطرف</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">كشف حساب</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts" id="bar">
        <span class="lst-seg" role="group" aria-label="نوع الطرف"><a class="lst-tab{{ $isC ? ' is-on' : '' }}" href="{{ route('customer-statement') }}" aria-pressed="{{ $isC ? 'true' : 'false' }}">عميل</a><a class="lst-tab{{ ! $isC ? ' is-on' : '' }}" href="{{ route('supplier-statement') }}" aria-pressed="{{ ! $isC ? 'true' : 'false' }}">مورد</a></span>
        <span class="dv-sep" aria-hidden="true"></span>
        @if ($canPrint && $blocks->count())<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" target="_blank" href="{{ route($route.'.print', $q) }}">طباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></a>@endif
        @if ($canExport && $blocks->count())<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route($route.'.export', $q) }}">Excel (XLSX)</a><a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route($route.'.export', $q + ['format' => 'csv']) }}">CSV</a>@endif
        <a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route($isC ? 'customers.index' : 'suppliers.index') }}">رجوع</a>
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page" style="background:#fff">
  <div class="st-sum">
    <div>الافتتاحي <b class="mono">{{ $fmt(abs($grand['opening'] ?? 0)) }}</b></div><div>مدين <b class="mono">{{ $fmt($grand['debit'] ?? 0) }}</b></div><div>دائن <b class="mono">{{ $fmt($grand['credit'] ?? 0) }}</b></div>
    <div class="big {{ ($grand['closing'] ?? 0) < 0 ? 'cr' : '' }}">الرصيد الختامي <b class="mono">{{ $fmt(abs($grand['closing'] ?? 0)) }}</b> <span>{{ $lbl($grand['closing'] ?? 0) }} · ر.س</span></div><div>الحركات <b class="mono">{{ $grand['moves'] ?? 0 }}</b></div>
  </div>
  <form class="st-flt" id="sf" method="GET" action="{{ route($route) }}">
    <div class="st-pick" id="pick"><div class="st-pick__box" id="box">
      <span id="chips">@foreach ($picked as $pk)<span class="st-chip" data-id="{{ $pk['id'] }}">{{ $pk['name'] }}<input type="hidden" name="{{ $param }}[]" value="{{ $pk['id'] }}"><button type="button" aria-label="إزالة">×</button></span>@endforeach</span>
      <input id="q" type="search" autocomplete="off" placeholder="{{ $all ? 'كل الأطراف ذوي النشاط' : 'ابحث لإضافة طرف…' }}" @disabled($all)></div><div class="st-dd" id="dd" hidden></div></div>
    <span class="st-rng" dir="ltr">{{ ($from || $to) ? str_replace('-', '/', (string) $from).' – '.str_replace('-', '/', (string) $to) : 'كل الفترات' }}</span>
    <button type="button" class="ui-btn ui-btn--soft" id="fbtn" aria-expanded="false">تصفية ▾</button>
    <span class="cbt__sp" style="flex:1"></span>
    <div class="lst-seg"><a class="lst-tab is-on" href="{{ route($route) }}" aria-pressed="true">حركة الحساب</a><a class="lst-tab" href="{{ route($route.'.items', array_filter([$param => $picked->pluck('id')->all() ?: null, 'all' => $all ? 1 : null])) }}" aria-pressed="false">كشف القطع <b>ق</b></a></div>
    <div class="st-fp" id="fp" hidden>
      <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', (string) $from) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
      <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', (string) $to) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
      <label class="st-all"><input type="checkbox" name="all" value="1" id="all" @checked($all)> كل الأطراف ذوي النشاط (حد أقصى {{ $cap }} طرف)</label>
      <button type="submit" class="ui-btn ui-btn--primary" id="apply">تطبيق</button>
    </div>
  </form>
  @if ($capped)<div class="cp-warn" style="margin:8px 10px">عُرض أول {{ $cap }} طرفًا فقط من أصل {{ $totalIds }} طرف ذي نشاط (حدّ أقصى للأداء). ضيّق الاختيار أو اختر الأطراف يدويًا.</div>@endif

  <div class="st-body{{ $multi ? ' st-multi' : '' }}">
  @forelse ($blocks as $b)
    @php $p = $b['party']; $st = $b['st']; @endphp
    <section class="st-blk{{ $multi ? '' : ' st-single' }}">
      <div class="st-blk__h"><span>{{ $p->name }}</span><span class="mono">{{ ($isC ? 'CU-' : 'SU-').str_pad((string) $p->number, 4, '0', STR_PAD_LEFT) }}</span><span class="sp"></span><span class="m">الختامي <b class="mono">{{ $fmt(abs($st['closing'])) }}</b> {{ $lbl($st['closing']) }}</span></div>
      <table class="ui-table lst-grid"><thead><tr><th>التاريخ</th><th>المرجع</th><th>النوع</th><th class="w">البيان</th><th class="is-end">مدين</th><th class="is-end">دائن</th><th class="is-end">الرصيد (ر.س)</th></tr></thead><tbody>
        @if ($from)<tr class="st-op"><td class="mono">{{ str_replace('-', '/', $from) }}</td><td>—</td><td colspan="4">رصيد مُرحَّل من فترة سابقة</td><td class="is-end mono">{{ $fmt(abs($st['opening'])) }} <span class="lst-dim">{{ $lbl($st['opening']) }}</span></td></tr>@endif
        @forelse ($st['rows'] as $r)
          <tr><td class="mono">{{ str_replace('-', '/', (string) $r['date']) }}</td><td class="mono">{{ $r['ref_no'] }}</td><td>{{ $r['type'] }}</td><td class="w">{{ $r['note'] ?? '' }}</td><td class="is-end mono">{{ $r['debit'] > 0 ? $fmt($r['debit']) : '—' }}</td><td class="is-end mono">{{ $r['credit'] > 0 ? $fmt($r['credit']) : '—' }}</td><td class="is-end mono">{{ $fmt(abs($r['running'])) }} <span class="lst-dim">{{ $lbl($r['running']) }}</span></td></tr>
        @empty<tr><td colspan="7" class="st-empty">لا توجد حركات في الفترة.</td></tr>@endforelse
      </tbody><tfoot><tr><td colspan="4">الإجمالي</td><td class="is-end mono">{{ $fmt($st['debit']) }}</td><td class="is-end mono">{{ $fmt($st['credit']) }}</td><td class="is-end mono">{{ $fmt(abs($st['closing'])) }} <span class="lst-dim">{{ $lbl($st['closing']) }}</span></td></tr></tfoot></table>
    </section>
  @empty
    <div class="st-empty">{{ $isC ? 'اختر عميلًا أو أكثر' : 'اختر موردًا أو أكثر' }} (أو «كل الأطراف ذوي النشاط») ثم اضغط «عرض».</div>
  @endforelse
  @if ($multi)<div class="st-grand"><b>الإجمالي العام ({{ $blocks->count() }} طرفًا)</b><span>مدين <b class="mono">{{ $fmt($grand['debit']) }}</b></span><span>دائن <b class="mono">{{ $fmt($grand['credit']) }}</b></span><span>الصافي <b class="mono">{{ $fmt(abs($grand['closing'])) }}</b> {{ $lbl($grand['closing']) }}</span></div>@endif
  </div>
  <div class="st-bar"><span>القيود المرحَّلة فقط · السند الملغى يظهر مع عكسه · لا مسودات · تُستبعد قيود الرواتب وسندات قبض العروض والعربون من الكشف.</span><span class="sp"></span></div>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Enter</kbd> عرض</span>@if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, SEARCH = @json(route($isC ? 'customers.search' : 'suppliers.search')), PARAM = @json($param), tmr;
  var q = $('#q'), dd = $('#dd'), chips = $('#chips'), all = $('#all');
  function sync() { q.disabled = all.checked; if (all.checked) { chips.innerHTML = ''; q.placeholder = 'كل الأطراف ذوي النشاط'; } }
  all.addEventListener('change', sync);
  chips.addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) b.closest('.st-chip').remove(); });
  q.addEventListener('input', function () {
    clearTimeout(tmr); var v = q.value.trim(); if (!v) { dd.hidden = true; return; }
    tmr = setTimeout(async function () {
      var r = await fetch(SEARCH + '?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }); var list = await r.json();
      dd.innerHTML = list.map(function (x) { return '<div data-id="' + x.id + '" data-name="' + String(x.name).replace(/"/g, '&quot;') + '"><span class="mono">' + x.number + '</span>' + x.name + '</div>'; }).join('') || '<div>لا نتائج</div>'; dd.hidden = false;
    }, 250);
  });
  dd.addEventListener('click', function (e) {
    var d = e.target.closest('[data-id]'); if (!d || chips.querySelector('[data-id="' + d.dataset.id + '"]')) return;
    var c = document.createElement('span'); c.className = 'st-chip'; c.dataset.id = d.dataset.id; c.textContent = d.dataset.name;
    c.insertAdjacentHTML('beforeend', '<input type="hidden" name="' + PARAM + '[]" value="' + d.dataset.id + '"><button type="button" aria-label="إزالة">×</button>');
    chips.appendChild(c); q.value = ''; dd.hidden = true; q.focus();
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('#pick')) dd.hidden = true; });
  q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var f = dd.querySelector('[data-id]'); if (!dd.hidden && f) f.click(); else if (!q.value) $('#sf').submit(); } });
  sync();
  var fp = $('#fp'), fb = $('#fbtn');
  fb.addEventListener('click', function (e) { e.stopPropagation(); fp.hidden = !fp.hidden; fb.setAttribute('aria-expanded', String(!fp.hidden)); });
  document.addEventListener('mousedown', function (e) { if (!fp.hidden && !e.target.closest('#fp, #fbtn, [class*="ui-date"]')) { fp.hidden = true; fb.setAttribute('aria-expanded', 'false'); } });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'كشف حساب الطرف' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
  var bp = $('#bPrint'); document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.code === 'KeyP' && bp) { e.preventDefault(); window.open(bp.href, '_blank'); } });
});
</script>
@endpush
