{{-- V2 · قائمة عروض الأسعار — منقولة من التصميم المعتمد docs/design-proposals/price-quotes/list/A-1-index-frame.html
     تُقدَّم تلقائيًا لمستخدمي V2 عبر V2ViewFinder (الكنترولر يرجّع view('price-quotes.index')).
     الحالة كلها في الـ URL (GET): search/status/from/to/kind/per/page. المتغيرات: $quotes $progress $search $status $statusCounts $filters $linkedIds.
     الحالة (مفتوح/جزئي/مغلق) محسوبة من PriceQuoteService::progress وليست مخزّنة؛ العرض المرتبط بفاتورة بيع قائمة لا يُحذف. --}}
@extends('v2.layouts.gk')

@php
    $canCreate = current_employee_can_route('price-quotes.create');
    $canDelete = current_employee_can_route('price-quotes.destroy');
    $canBulkDelete = current_employee_can_route('price-quotes.bulk-destroy');
    $canPdf = current_employee_can_route('price-quotes.pdf.export');
    $canPrint = current_employee_can_route('price-quotes.print');
    $canConvert = current_employee_can_route('price-quotes.convert') && current_employee_can_route('sales-invoices.create');
    $canReturn = current_employee_can_route('price-quote-returns.create');
    $fmt = fn ($n) => number_format((float) $n, 2);
    $w3 = fn ($n) => number_format((float) $n, 3);
    $stl = ['open' => ['مفتوح', 'wait'], 'partial' => ['جزئي', 'info'], 'closed' => ['مغلق', 'done']];
    // «الترحيل» حالة فقط: يظهر بدل حالة الوزن في عمود الحالة والتبويبات (الوزن المتبقي له عمود «لدى العميل»)
    $postable = \Illuminate\Support\Facades\Schema::hasColumn('price_quotes', 'posted_at');
    $tabLabels = $postable ? ['all' => 'الكل', 'draft' => 'مسودة', 'posted' => 'مُرحَّل'] : ['all' => 'الكل', 'open' => 'مفتوح', 'partial' => 'جزئي', 'closed' => 'مغلق'];
    $base = ['search' => $search ?: null, 'status' => $status !== 'all' ? $status : null,
        'from' => $filters['from'] ?: null, 'to' => $filters['to'] ?: null, 'kind' => $filters['kind'] ?: null, 'per' => $filters['per'] !== 20 ? $filters['per'] : null];
    $url = fn (array $over = []) => route('price-quotes.index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([
        $search !== '' ? 'البحث' : null, ($filters['from'] || $filters['to']) ? 'التاريخ' : null, $filters['kind'] ? 'نوع العميل' : null,
    ]));
    $nf = count($activeNames);
    $page = $quotes->currentPage();
    $last = max(1, $quotes->lastPage());
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
    $sum = ['total' => 0.0, 'quoted' => 0.0, 'sold' => 0.0, 'returned' => 0.0, 'remaining' => 0.0];
    foreach ($quotes as $q) {
        $t = $progress[$q->id]['totals'];
        $sum['total'] += (float) $q->total;
        foreach (['quoted', 'sold', 'returned', 'remaining'] as $k) { $sum[$k] += $t[$k]; }
    }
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

@section('title', 'عروض الأسعار')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('price-quotes.index') }}" class="cmp-bar__page" aria-current="page">عروض الأسعار</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">عروض الأسعار</span> <span class="lst-count"><b class="mono" id="cnt">{{ $statusCounts['all'] }}</b>عرض</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bOpen" title="فتح العرض المظلّل">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @if ($canConvert)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bConvert" title="تحويل الباقي لدى العميل إلى فاتورة بيع مسودة">تحويل لفاتورة <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canReturn)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bReturn" title="مرتجع من هذا العرض">مرتجع <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
          @if ($canPrint)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrint" title="طباعة">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>@endif
          @if ($canDelete)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bDelete" title="حذف العرض ومرتجعاته (ممنوع إن ارتبط بفاتورة بيع قائمة)">حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canCreate)
            <span class="dv-sep" aria-hidden="true"></span>
            <a href="{{ route('price-quotes.create') }}" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="14" data-w="2"></i>عرض سعر جديد <kbd class="p3-kbd" dir="ltr">Ins</kbd></a>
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
      @foreach ($tabLabels as $k => $lbl)
        <a class="lst-tab{{ $status === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('price-quotes.index') }}" role="search" aria-label="بحث وتصفية">
      @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="رقم العرض أو اسم العميل أو جواله…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', $filters['from']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', $filters['to']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="f-kind" class="ui-field__label">نوع العميل</label><div class="ui-field__control"><select id="f-kind" name="kind" class="ui-input ui-input--soft"><option value="">الكل</option><option value="registered"@selected($filters['kind'] === 'registered')>عميل مسجّل</option><option value="walk_in"@selected($filters['kind'] === 'walk_in')>عميل نقدي</option></select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route('price-quotes.index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="عروض الأسعار">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <button type="button" class="tt-btn tt-fold" aria-expanded="false">⚙ خيارات الجدول</button>
        <span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" class="tt-ico" data-v="roomy" title="مريح" aria-label="مريح" aria-pressed="true">{!! $svg('M4 7h16M4 17h16') !!}</button><button type="button" class="tt-ico" data-v="compact" title="مضغوط" aria-label="مضغوط" aria-pressed="false">{!! $svg('M4 8h16M4 12h16M4 16h16') !!}</button></span>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach ([20, 25, 50, 100] as $n)<option value="{{ $n }}"@selected($filters['per'] === $n)>{{ $n }}</option>@endforeach</select></label>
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

      <div class="lst-scroll tt-on{{ $quotes->count() > 12 ? ' tt-tall' : '' }}" id="scroll" tabindex="0" data-nav-stop>
        @if ($quotes->count())
        <table class="ui-table lst-grid" data-tbar id="grid">
          <thead><tr><th class="lst-ck"><input type="checkbox" class="lst-cb lst-cb--all" tabindex="-1" aria-label="تحديد الكل"></th><th>رقم العرض</th><th>التاريخ</th><th class="lst-grow">العميل</th><th class="is-end">الإجمالي (ر.س)</th><th class="is-end">الوزن المعروض (جم)</th><th class="is-end">المباع</th><th class="is-end">المرتجع</th><th class="is-end">لدى العميل</th><th>الحالة</th></tr></thead>
          <tbody id="tb">
            @foreach ($quotes as $quote)
              @php
                $pg = $progress[$quote->id];
                $t = $pg['totals'];
                [$sl, $st] = $postable ? ($quote->posted_at ? ['مُرحَّل', 'done'] : ['مسودة', 'wait']) : $stl[$pg['status']];
                $linked = in_array($quote->id, $linkedIds, true);
              @endphp
              <tr class="lst-row lst-row--{{ $pg['status'] }}" data-id="{{ $quote->id }}" data-no="{{ $quote->quote_no }}" data-status="{{ $pg['status'] }}" data-total="{{ (float) $quote->total }}" data-quoted="{{ $t['quoted'] }}" data-rem="{{ $t['remaining'] }}" data-linked="{{ $linked ? 1 : 0 }}"
                  data-href="{{ route('price-quotes.show', $quote) }}" data-print="{{ route('price-quotes.print', $quote) }}"@if ($canConvert && $t['remaining'] > 0) data-convert="{{ route('price-quotes.show', $quote) }}#convert"@endif @if ($canReturn && $t['remaining'] > 0) data-return="{{ route('price-quote-returns.create', ['price_quote_id' => $quote->id]) }}"@endif @if ($canDelete && ! $linked) data-delete="{{ route('price-quotes.destroy', $quote) }}"@endif>
                <td class="lst-ck"><input type="checkbox" class="lst-cb" tabindex="-1" aria-label="تحديد {{ $quote->quote_no }}"></td>
                <td><a class="lst-no mono" href="{{ route('price-quotes.show', $quote) }}" tabindex="-1">{{ $quote->quote_no }}</a></td>
                <td class="mono">{{ $quote->quote_date?->format('Y/m/d') }}</td>
                <td class="lst-grow" title="{{ $quote->partyName() }}">{{ $quote->partyName() }}@unless ($quote->customer_id) <span class="lst-dim">(نقدي)</span>@endunless</td>
                <td class="is-end mono">{{ $fmt($quote->total) }}</td>
                <td class="is-end mono">{{ $w3($t['quoted']) }}</td>
                <td class="is-end mono">@if ($t['sold'] > 0){{ $w3($t['sold']) }}@else<span class="lst-dim">—</span>@endif</td>
                <td class="is-end mono">@if ($t['returned'] > 0){{ $w3($t['returned']) }}@else<span class="lst-dim">—</span>@endif</td>
                <td class="is-end mono"><b>{{ $w3($t['remaining']) }}</b></td>
                <td><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="4">إجمالي الصفحة ({{ $quotes->count() }} عرضًا)</td><td class="is-end mono">{{ $fmt($sum['total']) }}</td><td class="is-end mono">{{ $w3($sum['quoted']) }}</td><td class="is-end mono">{{ $w3($sum['sold']) }}</td><td class="is-end mono">{{ $w3($sum['returned']) }}</td><td class="is-end mono">{{ $w3($sum['remaining']) }}</td><td></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $status !== 'all' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد عروض تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route('price-quotes.index') }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد عروض أسعار بعد</b><br>أنشئ عرضًا بأوزان وأسعار ذهب يأخذها العميل ويشتري منها لاحقًا.</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-bulk" id="bulk" role="region" aria-label="إجراءات على المحدّد" hidden></div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $quotes->count() }} من {{ $quotes->total() }} عرض سعر · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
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
  @if ($canDelete)<span><kbd dir="ltr">Del</kbd> حذف</span>@endif
  @if ($canConvert)<span><kbd dir="ltr">F3</kbd> تحويل لفاتورة</span>@endif
  @if ($canReturn)<span><kbd dir="ltr">F9</kbd> مرتجع</span>@endif
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> عرض جديد</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var w3 = function (n) { return Number(n).toFixed(3); };
  var INDEX = @json(route('price-quotes.index')), CREATE = @json($canCreate ? route('price-quotes.create') : null);
  var PDF = @json($canPdf ? route('price-quotes.pdf.export') : null), BULK = @json($canBulkDelete ? route('price-quotes.bulk-destroy') : null);
  var CAN_DELETE = @json($canDelete), CAN_PRINT = @json($canPrint), CAN_CONVERT = @json($canConvert), CAN_RETURN = @json($canReturn), LAST = {{ $last }}, PAGE = {{ $page }};
  var PREV = @json($page > 1 ? $url(['page' => $page - 1]) : null), NEXT = @json($page < $last ? $url(['page' => $page + 1]) : null);
  var TABS = [@json($url(['status' => null]))@foreach (array_slice(array_keys($tabLabels), 1) as $tk), @json($url(['status' => $tk]))@endforeach];
  var CSRF = @json(csrf_token());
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
  ['#f-kind', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  /* التواريخ: قناع yyyy/mm/dd ثم إرسال عند اكتمال التاريخ أو تفريغه */
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) submitFlt(false); });
  });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  /* ---- كثافة الصفوف + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll'), COLS = ['رقم العرض', 'التاريخ', 'العميل', 'الإجمالي (ر.س)', 'الوزن المعروض', 'المباع', 'المرتجع', 'لدى العميل', 'الحالة'];
  var dense = 'roomy', hid = []; try { dense = localStorage.getItem('lst.dense') || 'roomy'; hid = JSON.parse(localStorage.getItem('lst.pq.hid') || '[]'); } catch (e) {}
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { [].slice.call(r.cells).forEach(function (c, i) { if (i > 0) c.classList.toggle('tt-hide', hid.indexOf(i - 1) > -1 && c.colSpan === 1); }); });
  }
  $('#ttbar .tt-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem('lst.pq.hid', JSON.stringify(hid)); } catch (x) {} paintTable(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tt-cols')) cm.hidden = true; });
  paintTable();

  /* ---- الانتقال لرقم صفحة ---- */
  function jump() { var v = parseInt($('#jumpN').value, 10); if (v > 0) { var u = new URL(location.href); u.searchParams.set('page', Math.min(v, LAST)); location.href = u.toString(); } }
  $('#jumpB').addEventListener('click', jump);

  /* ---- التحديد والشريط الجماعي (تصدير PDF + حذف) ---- */
  var ckAll = $('.lst-cb--all');
  function selRows() { return rows().filter(function (r) { return r.classList.contains('lst-chk'); }); }
  function setRow(r, on) { r.classList.toggle('lst-chk', on); var cb = $('.lst-cb', r); if (cb) cb.checked = on; }
  function paintSel() {
    var rs = rows(), s = selRows(), bk = $('#bulk');
    if (ckAll) { ckAll.checked = rs.length > 0 && s.length === rs.length; ckAll.indeterminate = s.length > 0 && s.length < rs.length; }
    bk.hidden = !s.length;
    if (s.length) {
      var del = s.filter(function (r) { return r.dataset.linked !== '1'; }).length;
      var tot = s.reduce(function (a, r) { return a + (+r.dataset.total || 0); }, 0), qt = s.reduce(function (a, r) { return a + (+r.dataset.quoted || 0); }, 0);
      bk.innerHTML = '<b><span>' + s.length + '</span> <span>عروض محدّدة</span></b><span class="lst-bulk__d">الإجمالي <span class="mono">' + fmt(tot) + '</span> ر.س · الوزن المعروض <span class="mono">' + w3(qt) + '</span> جم' + (del < s.length ? ' · ' + (s.length - del) + ' مرتبطة بفاتورة (لا تُحذف)' : '') + '</span><span class="lst-foot__sp"></span>' +
        (PDF ? '<button type="button" class="ui-btn ui-btn--primary lst-bulk__b" id="bulkPdf"><span>تصدير PDF (' + s.length + ')</span></button>' : '') +
        ((CAN_DELETE || BULK) ? '<button type="button" class="ui-btn ui-btn--soft lst-bulk__b" id="bulkDelete"' + (del ? '' : ' disabled') + '><span>حذف المحدّد (' + del + ')</span> <kbd class="dv-k" dir="ltr">Del</kbd></button>' : '') +
        '<button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear">إلغاء التحديد <kbd class="dv-k" dir="ltr">Esc</kbd></button>';
    }
    paintBtns();
  }
  if (ckAll) ckAll.addEventListener('click', function () { var rs = rows(), on = !rs.every(function (r) { return r.classList.contains('lst-chk'); }); rs.forEach(function (r) { setRow(r, on); }); paintSel(); });
  var tb = $('#tb');
  if (tb) tb.addEventListener('click', function (e) { var tr = e.target.closest('tr'); if (!tr) return; if (e.target.closest('input.lst-cb')) { setRow(tr, e.target.checked); paintSel(); } });
  document.addEventListener('click', function (e) {
    if (e.target.closest('#bulkClear')) { rows().forEach(function (r) { setRow(r, false); }); paintSel(); }
    if (e.target.closest('#bulkDelete')) deleteQuotes();
    if (e.target.closest('#bulkPdf')) exportPdf();
  });

  /* ---- أزرار الشريط العلوي حسب الصف الحالي ---- */
  var list;
  function curRow() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function paintBtns() {
    var r = curRow(), set = function (id, off) { var b = $(id); if (b) b.classList.toggle('lst-dis', off); };
    set('#bOpen', !r); set('#bPrint', !r); set('#bConvert', !(r && r.dataset.convert)); set('#bReturn', !(r && r.dataset.return));
    set('#bDelete', !(r && r.dataset.delete) && !selRows().some(function (x) { return x.dataset.linked !== '1'; }));
  }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  function printRow(r) { if (CAN_PRINT && r) window.open(r.dataset.print, '_blank'); }
  function convertRow(r) {
    if (!CAN_CONVERT || !r) return;
    if (!r.dataset.convert) { GkUi.toast('لا يبقى وزن لدى العميل لتحويله'); return; }
    location.href = r.dataset.convert;
  }
  function returnRow(r) {
    if (!CAN_RETURN || !r) return;
    if (!r.dataset.return) { GkUi.toast('لا يبقى وزن لدى العميل لإرجاعه'); return; }
    location.href = r.dataset.return;
  }
  function postForm(action, fields) {
    var f = document.createElement('form'); f.method = 'POST'; f.action = action; f.style.display = 'none';
    fields.forEach(function (p) { var i = document.createElement('input'); i.type = 'hidden'; i.name = p[0]; i.value = p[1]; f.appendChild(i); });
    document.body.appendChild(f); f.submit();
  }
  async function deleteQuotes() {
    if (!CAN_DELETE && !BULK) return;
    var s = selRows(), targets = s.length ? s : (curRow() ? [curRow()] : []);
    if (!targets.length) return;
    var dr = targets.filter(function (r) { return r.dataset.linked !== '1'; });
    if (!dr.length) { GkUi.toast('لا يمكن حذف عرض مرتبط بفاتورة بيع غير ملغاة — ألغِ الفاتورة أولًا'); return; }
    var ok = await GkUi.confirm(dr.length === 1 ? 'سيُحذف عرض السعر ' + dr[0].dataset.no + ' ومرتجعاته نهائيًا ولا يمكن التراجع. متابعة؟' : 'ستُحذف ' + dr.length + ' عروض ومرتجعاتها وقيودها نهائيًا ولا يمكن التراجع. متابعة؟', { ok: 'حذف نهائي', tone: 'danger' });
    if (!ok) return;
    if (dr.length === 1 && dr[0].dataset.delete) {
      try {
        var res = await fetch(dr[0].dataset.delete, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: new URLSearchParams({ _method: 'DELETE', _token: CSRF }), credentials: 'same-origin' });
        if (res.status === 422) { var j = await res.json(); GkUi.toast((j.errors && (j.errors.quote || [])[0]) || j.message || 'تعذّر الحذف', 3600); return; }
        if (!res.ok) { GkUi.toast('تعذّر الحذف', 3000); return; }
      } catch (e) { GkUi.toast('تعذّر الاتصال بالخادم', 3000); return; }
      try { sessionStorage.setItem('lst.toast', 'حُذف عرض السعر ' + dr[0].dataset.no); } catch (e) {}
      location.reload(); return;
    }
    if (!BULK) { GkUi.toast('لا تملك صلاحية الحذف الجماعي'); return; }
    postForm(BULK, [['_token', CSRF]].concat(dr.map(function (r) { return ['ids[]', r.dataset.id]; })));
  }
  async function exportPdf() {
    if (!PDF) return;
    var s = selRows(); if (!s.length) return;
    if (s.length > 50) { GkUi.toast('الحد الأقصى 50 عرضًا في الدفعة الواحدة'); return; }
    var b = $('#bulkPdf'); if (b) { b.disabled = true; }
    var body = new URLSearchParams(); body.append('_token', CSRF); s.forEach(function (r) { body.append('ids[]', r.dataset.id); });
    try {
      var res = await fetch(PDF, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/pdf,application/zip,application/json' }, body: body, credentials: 'same-origin' });
      var ct = res.headers.get('content-type') || '';
      if (res.ok && /pdf|zip|octet/.test(ct)) {
        var blob = await res.blob(), cd = res.headers.get('content-disposition') || '', m = /filename\*?=(?:UTF-8'')?"?([^";]+)/i.exec(cd);
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = m ? decodeURIComponent(m[1]) : (s.length === 1 ? s[0].dataset.no + '.pdf' : 'price-quotes.zip');
        document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
        appToast('تم تصدير ' + s.length + (s.length === 1 ? ' عرض' : ' عروض') + ' PDF');
      } else {
        var msg = 'تعذّر تصدير PDF'; try { var j = await res.json(); msg = (j.errors && Object.values(j.errors)[0][0]) || j.message || msg; } catch (e) {}
        GkUi.toast(msg, 3600);
      }
    } catch (e) { GkUi.toast('تعذّر الاتصال بالخادم', 3000); }
    if (b) b.disabled = false;
  }
  if ($('#bOpen')) $('#bOpen').addEventListener('click', function () { openRow(curRow()); });
  if ($('#bPrint')) $('#bPrint').addEventListener('click', function () { printRow(curRow()); });
  if ($('#bConvert')) $('#bConvert').addEventListener('click', function () { convertRow(curRow()); });
  if ($('#bReturn')) $('#bReturn').addEventListener('click', function () { returnRow(curRow()); });
  if ($('#bDelete')) $('#bDelete').addEventListener('click', deleteQuotes);
  if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr) openRow(tr); });

  /* ---- المفضلة (نفس مفتاح الغلاف) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: 'عروض الأسعار' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  /* ---- مؤشر الصفوف (GkList) + Enter/الأسهم (GkNav) ---- */
  list = GkList.init({
    scroll: '#scroll', rows: '#tb tr.lst-row', modal: dlgOpen,
    onOpen: openRow,
    onToggle: function (r) { setRow(r, !r.classList.contains('lst-chk')); paintSel(); },
    onSelectAll: function () { rows().forEach(function (r) { setRow(r, true); }); paintSel(); },
    onDelete: deleteQuotes,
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
    if (e.code === 'F3' && !mod && CAN_CONVERT) { e.preventDefault(); convertRow(curRow()); return; }
    if (e.code === 'F9' && !mod && CAN_RETURN) { e.preventDefault(); returnRow(curRow()); return; }
    if (e.altKey && !mod && /^Digit[1-4]$/.test(e.code)) { e.preventDefault(); var tgt = TABS[+e.code.slice(5) - 1]; if (tgt) location.href = tgt; return; }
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
