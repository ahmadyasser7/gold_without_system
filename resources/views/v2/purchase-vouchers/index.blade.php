{{-- V2 · قائمة سندات الشراء — بنفس نمط قائمة فواتير البيع. الحالة كلها في الـ URL: search/status/type/from/to/sort/per/page.
     المتغيرات: $vouchers $search $type $status $sort $summary $statusCounts $filters. --}}
@extends('v2.layouts.gk')

@php
    $canCreate = current_employee_can_route('purchase-vouchers.create');
    $canEdit = current_employee_can_route('purchase-vouchers.edit');
    $canPrint = current_employee_can_route('purchase-vouchers.print');
    $stl = ['open' => ['مفتوح', 'wait'], 'locked' => ['مقفل', 'neutral']];
    $typeLabels = ['registered' => 'عميل مسجل', 'cash' => 'عميل نقدي'];
    $base = ['search' => $search ?: null, 'status' => $status !== 'all' ? $status : null, 'type' => $type !== 'all' ? $type : null, 'sort' => $sort !== 'newest' ? $sort : null,
        'from' => $filters['from'] ?: null, 'to' => $filters['to'] ?: null, 'per' => $filters['per'] !== 25 ? $filters['per'] : null];
    $url = fn (array $over = []) => route('purchase-vouchers.index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([
        $search !== '' ? 'البحث' : null, ($filters['from'] || $filters['to']) ? 'التاريخ' : null, $type !== 'all' ? 'النوع' : null,
    ]));
    $nf = count($activeNames) + ($sort !== 'newest' ? 1 : 0);
    $page = $vouchers->currentPage();
    $last = max(1, $vouchers->lastPage());
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp

@push('head')
<style>
.gk-root{--tt:#0b7285}
.gk-root .tt-bar{--tt:#0b7285}.gk-root .tt-pg.is-on{border-color:#0b7285;background:#0b7285;color:#fff}
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
/* غلاف V2 لا يحسب شريط المضيف (36px) ولا شريط الحالة (20px): نملأ الارتفاع الفعلي */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}
.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
</style>
@endpush

@section('title', 'سندات الشراء')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المشتريات"><i data-ic="pos" data-s="16"></i><span>المشتريات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('purchase-vouchers.index') }}" class="cmp-bar__page" aria-current="page">سندات الشراء</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">سندات الشراء</span> <span class="lst-count"><b class="mono" id="cnt">{{ $statusCounts['all'] }}</b>سند</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bOpen" title="فتح السند المظلّل">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @if ($canEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" title="تعديل السند (للمفتوح فقط)">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canPrint)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrint" title="طباعة">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>@endif
          @if ($canCreate)
            <span class="dv-sep" aria-hidden="true"></span>
            <a href="{{ route('purchase-vouchers.create') }}" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="14" data-w="2"></i>سند شراء جديد <kbd class="p3-kbd" dir="ltr">Ins</kbd></a>
          @endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-tabs" role="group" aria-label="تصفية بالحالة">
    <div class="lst-seg" id="tabs">
      @foreach (['all' => 'الكل', 'open' => 'مفتوحة', 'locked' => 'مقفلة'] as $k => $lbl)
        <a class="lst-tab{{ $status === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('purchase-vouchers.index') }}" role="search" aria-label="بحث وتصفية">
      @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="رقم السند أو العميل أو الجوال…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', $filters['from']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', $filters['to']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="f-ty" class="ui-field__label">النوع</label><div class="ui-field__control"><select id="f-ty" name="type" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($typeLabels as $k => $l)<option value="{{ $k }}"@selected($type === $k)>{{ $l }}</option>@endforeach</select></div></div>
        <div class="ui-field ui-field--src"><label for="f-so" class="ui-field__label">الترتيب</label><div class="ui-field__control"><select id="f-so" name="sort" class="ui-input ui-input--soft"><option value="newest"@selected($sort === 'newest')>الأحدث أولًا</option><option value="oldest"@selected($sort === 'oldest')>الأقدم أولًا</option></select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route('purchase-vouchers.index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="سندات الشراء">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <button type="button" class="tt-btn tt-fold" aria-expanded="false">⚙ خيارات الجدول</button>
        <span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" class="tt-ico" data-v="roomy" title="مريح" aria-label="مريح" aria-pressed="true">{!! $svg('M4 7h16M4 17h16') !!}</button><button type="button" class="tt-ico" data-v="compact" title="مضغوط" aria-label="مضغوط" aria-pressed="false">{!! $svg('M4 8h16M4 12h16M4 16h16') !!}</button></span>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach ([25, 50, 100] as $n)<option value="{{ $n }}"@selected($filters['per'] === $n)>{{ $n }}</option>@endforeach</select></label>
        <span class="tt-cols"><button type="button" class="tt-btn tt-ico" id="colsBtn" title="الأعمدة" aria-label="الأعمدة" aria-haspopup="true" aria-expanded="false">{!! $svg('M4 4h16v16H4zM10 4v16M15 4v16') !!}</button><span class="tt-menu" id="colsMenu" hidden></span></span>
        <nav class="tt-pager tt-pager--mini" id="pager" aria-label="تنقل الصفحات">
          <span class="tt-pager__info">صفحة {{ $page }} من {{ $last }}</span>
          <div class="tt-pager__btns">
            @if ($page > 1)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page - 1]) }}" title="الصفحة السابقة" aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</button>@endif
            @foreach ($pageNums as $i => $n)
              @if ($i && $n - $pageNums[$i - 1] > 1)<span class="tt-gap">…</span>@endif
              <a class="tt-pg tt-pg--n{{ $n === $page ? ' is-on' : '' }}" href="{{ $url(['page' => $n]) }}"@if ($n === $page) aria-current="page"@endif>{{ $n }}</a>
            @endforeach
            <span class="tt-pg-of">{{ $page }} / {{ $last }}</span>
            @if ($page < $last)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page + 1]) }}" title="الصفحة التالية" aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</button>@endif
          </div>
          <span class="tt-jump"><input class="tt-num" id="jumpN" type="number" min="1" max="{{ $last }}" placeholder="{{ $page }}" inputmode="numeric" aria-label="الانتقال إلى صفحة"><button type="button" class="tt-pg tt-pg--go" id="jumpB" title="الانتقال إلى الصفحة المكتوبة">انتقل</button></span>
        </nav>
      </div>

      <div class="lst-scroll tt-on{{ $vouchers->count() > 12 ? ' tt-tall' : '' }}" id="scroll" tabindex="0" data-nav-stop>
        @if ($vouchers->count())
        <table class="ui-table lst-grid" data-tbar id="grid">
          <thead><tr><th class="lst-ck"><input type="checkbox" class="lst-cb lst-cb--all" tabindex="-1" aria-label="تحديد الكل"></th><th>رقم السند</th><th>التاريخ</th><th class="lst-grow">العميل</th><th>الجوال</th><th>النوع</th><th class="is-end">القطع</th><th>الحالة</th></tr></thead>
          <tbody id="tb">
            @foreach ($vouchers as $v)
              @php
                $stKey = $v->isLocked() ? 'locked' : 'open';
                [$sl, $st] = $stl[$stKey];
                $party = $v->partyName() ?: '—';
              @endphp
              <tr class="lst-row lst-row--{{ $stKey }}" data-id="{{ $v->id }}" data-no="{{ $v->voucher_no }}" data-status="{{ $stKey }}"
                  data-href="{{ route('purchase-vouchers.show', $v) }}" data-print="{{ route('purchase-vouchers.print', $v) }}"@if (! $v->isLocked()) data-edit="{{ route('purchase-vouchers.edit', $v) }}"@endif>
                <td class="lst-ck"><input type="checkbox" class="lst-cb" tabindex="-1" aria-label="تحديد {{ $v->voucher_no }}"></td>
                <td><a class="lst-no mono" href="{{ route('purchase-vouchers.show', $v) }}" tabindex="-1">{{ $v->voucher_no }}</a></td>
                <td class="mono">{{ $v->voucher_date?->format('Y/m/d') }}</td>
                <td class="lst-grow" title="{{ $party }}">{{ $party }}</td>
                <td class="mono">@if ($v->partyPhone())<bdi dir="ltr">{{ $v->partyPhone() }}</bdi>@else<span class="lst-dim">—</span>@endif</td>
                <td>{{ $v->isCash() ? 'نقدي' : ($v->isSupplier() ? 'مورد' : 'مسجل') }}</td>
                <td class="is-end mono">{{ $v->items_count }}</td>
                <td><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="7">إجمالي القطع في الصفحة ({{ $vouchers->count() }} سندات)</td><td class="is-end mono">{{ $vouchers->getCollection()->sum('items_count') }}</td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $status !== 'all' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد سندات تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route('purchase-vouchers.index') }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد سندات شراء بعد</b><br>وثّق شراء القطع من العملاء بسند جديد.</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-bulk" id="bulk" role="region" aria-label="إجراءات على المحدّد" hidden></div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $vouchers->count() }} من {{ $vouchers->total() }} سند · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الصفوف</span>
  <span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>
  <span><kbd dir="ltr">Space</kbd> تحديد</span>
  <span><kbd dir="ltr">Ctrl+A</kbd> تحديد الكل</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  <span><kbd dir="ltr">F5</kbd> تحديث</span>
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> سند جديد</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var INDEX = @json(route('purchase-vouchers.index')), CREATE = @json($canCreate ? route('purchase-vouchers.create') : null);
  var CAN_EDIT = @json($canEdit), CAN_PRINT = @json($canPrint), LAST = {{ $last }}, PAGE = {{ $page }};
  var PREV = @json($page > 1 ? $url(['page' => $page - 1]) : null), NEXT = @json($page < $last ? $url(['page' => $page + 1]) : null);
  var TABS = [@json($url(['status' => null])), @json($url(['status' => 'open'])), @json($url(['status' => 'locked']))];
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };
  var rows = function () { return $$('#tb tr.lst-row'); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };

  /* رسائل مؤجَّلة بعد إعادة التحميل + رسائل الجلسة */
  try { var pt = sessionStorage.getItem('lst.toast'); if (pt) { sessionStorage.removeItem('lst.toast'); GkUi.toast(pt, 2600); } } catch (e) {}
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif

  /* ---- لوحة التصفية (حالة الطي محفوظة) ---- */
  function openF(open, remember) {
    $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open));
    if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} }
  }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || $('#lst-fpanel').dataset.active === '1') openF(true, false);

  /* ---- إرسال التصفية: القوائم والتواريخ فورًا، والبحث بعد توقّف الكتابة ---- */
  var flt = $('#flt'), q = $('#f-q'), q0 = q.value, tmr;
  function submitFlt(refocus) { if (refocus) { try { sessionStorage.setItem('lst.refocus', '1'); } catch (e) {} } flt.submit(); }
  ['#f-ty', '#f-so', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  /* التواريخ: قناع yyyy/mm/dd ثم إرسال عند اكتمال التاريخ أو تفريغه */
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) submitFlt(false); });
  });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  /* ---- كثافة الصفوف + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll'), COLS = ['رقم السند', 'التاريخ', 'العميل', 'الجوال', 'النوع', 'القطع', 'الحالة'];
  var dense = 'roomy', hid = []; try { dense = localStorage.getItem('lst.dense') || 'roomy'; hid = JSON.parse(localStorage.getItem('lst.pv.hid') || '[]'); } catch (e) {}
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { [].slice.call(r.cells).forEach(function (c, i) { if (i > 0) c.classList.toggle('tt-hide', hid.indexOf(i - 1) > -1 && c.colSpan === 1); }); });
  }
  $('#ttbar .tt-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem('lst.pv.hid', JSON.stringify(hid)); } catch (x) {} paintTable(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tt-cols')) cm.hidden = true; });
  paintTable();

  /* ---- الانتقال لرقم صفحة ---- */
  function jump() { var v = parseInt($('#jumpN').value, 10); if (v > 0) { var u = new URL(location.href); u.searchParams.set('page', Math.min(v, LAST)); location.href = u.toString(); } }
  $('#jumpB').addEventListener('click', jump);

  /* ---- التحديد والشريط الجماعي ---- */
  var ckAll = $('.lst-cb--all');
  function selRows() { return rows().filter(function (r) { return r.classList.contains('lst-chk'); }); }
  function setRow(r, on) { r.classList.toggle('lst-chk', on); var cb = $('.lst-cb', r); if (cb) cb.checked = on; }
  function paintSel() {
    var rs = rows(), s = selRows(), bk = $('#bulk');
    if (ckAll) { ckAll.checked = rs.length > 0 && s.length === rs.length; ckAll.indeterminate = s.length > 0 && s.length < rs.length; }
    bk.hidden = !s.length;
    if (s.length) {
      var lk = s.filter(function (r) { return r.dataset.status === 'locked'; }).length;
      bk.innerHTML = '<b><span>' + s.length + '</span> <span>سندات محدّدة</span></b><span class="lst-bulk__d">' + [(s.length - lk) && (s.length - lk) + ' مفتوح', lk && lk + ' مقفل'].filter(Boolean).join(' · ') + '</span><span class="lst-foot__sp"></span>' +
        '<button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear">إلغاء التحديد <kbd class="dv-k" dir="ltr">Esc</kbd></button>';
    }
    paintBtns();
  }
  if (ckAll) ckAll.addEventListener('click', function () { var rs = rows(), on = !rs.every(function (r) { return r.classList.contains('lst-chk'); }); rs.forEach(function (r) { setRow(r, on); }); paintSel(); });
  var tb = $('#tb');
  if (tb) tb.addEventListener('click', function (e) { var tr = e.target.closest('tr'); if (!tr) return; if (e.target.closest('input.lst-cb')) { setRow(tr, e.target.checked); paintSel(); } });
  document.addEventListener('click', function (e) {
    if (e.target.closest('#bulkClear')) { rows().forEach(function (r) { setRow(r, false); }); paintSel(); }
  });

  /* ---- أزرار الشريط العلوي حسب الصف الحالي ---- */
  var list;
  function curRow() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function paintBtns() {
    var r = curRow(), o = $('#bOpen'), p = $('#bPrint'), c = $('#bEdit');
    if (o) o.classList.toggle('lst-dis', !r);
    if (p) p.classList.toggle('lst-dis', !r);
    if (c) c.classList.toggle('lst-dis', !(r && r.dataset.edit));
  }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  function printRow(r) { if (CAN_PRINT && r) window.open(r.dataset.print, '_blank'); }
  function editRow(r) {
    if (!CAN_EDIT || !r) return;
    if (!r.dataset.edit) { GkUi.toast('السند مقفل ولا يمكن تعديله'); return; }
    location.href = r.dataset.edit;
  }
  if ($('#bOpen')) $('#bOpen').addEventListener('click', function () { openRow(curRow()); });
  if ($('#bPrint')) $('#bPrint').addEventListener('click', function () { printRow(curRow()); });
  if ($('#bEdit')) $('#bEdit').addEventListener('click', function () { editRow(curRow()); });
  if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr) openRow(tr); });

  /* ---- المفضلة (نفس مفتاح الغلاف) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: 'سندات الشراء' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  /* ---- مؤشر الصفوف (GkList) + Enter/الأسهم (GkNav) ---- */
  list = GkList.init({
    scroll: '#scroll', rows: '#tb tr.lst-row', modal: dlgOpen,
    onOpen: openRow,
    onToggle: function (r) { setRow(r, !r.classList.contains('lst-chk')); paintSel(); },
    onSelectAll: function () { rows().forEach(function (r) { setRow(r, true); }); paintSel(); },
    onPage: function (d) { var u = d > 0 ? NEXT : PREV; if (u) location.href = u; }
  });
  if (tb) tb.addEventListener('click', function () { paintBtns(); });
  document.addEventListener('keydown', function () { setTimeout(paintBtns, 0); });
  paintBtns();
  GkNav.init({
    root: '#page', stops: '#bar a.lst-b, #bar button.lst-b', modal: dlgOpen,
    arrow: function (e, el) { return !!el.closest('#scroll') && el.id === 'scroll'; },
    enter: function (e, el) { if (el.id === 'jumpN' && el.value) { jump(); return true; } return false; }
  });

  /* ---- اختصارات الصفحة ---- */
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    var mod = e.ctrlKey || e.metaKey, t = e.target;
    if (mod && e.shiftKey && e.code === 'KeyF') return;
    if ((mod && !e.shiftKey && e.code === 'KeyF') || (!mod && !e.altKey && e.key === '/' && !typing(t))) { e.preventDefault(); openF(true); q.focus(); q.select(); return; }
    if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); return; }
    if ((e.key === 'Insert' || (e.key === 'F7' && !mod)) && CREATE) { e.preventDefault(); location.href = CREATE; return; }
    if (e.altKey && !mod && /^Digit[1-3]$/.test(e.code)) { e.preventDefault(); location.href = TABS[+e.code.slice(5) - 1]; return; }
    if (e.code === 'F3' && !mod) { e.preventDefault(); editRow(curRow()); return; }
    if (mod && !e.altKey && e.code === 'KeyP') { e.preventDefault(); printRow(curRow()); return; }
    if (e.key === 'Escape' && !mod) {
      if (selRows().length) { e.preventDefault(); rows().forEach(function (r) { setRow(r, false); }); paintSel(); return; }
      if (typing(t) && t.id === 'f-q' && q.value) { e.preventDefault(); q.value = ''; if (q0 !== '') submitFlt(true); return; }
      if (@json((bool) ($nf || $status !== 'all' || $search !== ''))) { e.preventDefault(); location.href = INDEX; return; }
      if (!$('#lst-fpanel').hidden) { openF(false); $('#fbtn').focus(); }
    }
  });

  /* التركيز الابتدائي على الجدول ليعمل مؤشر الصفوف بالأسهم فورًا */
  if (!document.activeElement || document.activeElement === document.body) { try { sc.focus({ preventScroll: true }); } catch (e) {} }
});
</script>
@endpush
