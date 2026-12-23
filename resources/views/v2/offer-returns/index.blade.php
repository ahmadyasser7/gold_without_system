{{-- V2 · قائمة مرتجعات العرض — منقولة من التصميم docs/design-proposals/offer-returns/list/A-1-index-frame.html
     تُقدَّم تلقائيًا لمستخدمي V2 عبر V2ViewFinder (الكنترولر يرجّع view('offer-returns.index')).
     الحالة كلها في الـ URL (GET): search/status/from/to/kind/sort/per/page. المتغيرات: $returns $search $status $sort $summary $statusCounts $filters. --}}
@extends('v2.layouts.gk')

@php
    $canCreate = current_employee_can_route('offer-returns.create');
    $canCancel = current_employee_can_route('offer-returns.cancel');
    $canPrint = current_employee_can_route('offer-returns.print');
    $canEditRoute = current_employee_can_route('offer-returns.edit') && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_OFFER, 'draft');
    $canPost = current_employee_can_route('offer-returns.post');
    $fmt = fn ($n) => number_format((float) $n, 2);
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    $base = ['search' => $search ?: null, 'status' => $status !== 'all' ? $status : null, 'sort' => $sort !== 'newest' ? $sort : null,
        'from' => $filters['from'] ?: null, 'to' => $filters['to'] ?: null, 'kind' => $filters['kind'] ?: null, 'per' => $filters['per'] !== 20 ? $filters['per'] : null];
    $url = fn (array $over = []) => route('offer-returns.index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([
        $search !== '' ? 'البحث' : null, ($filters['from'] || $filters['to']) ? 'التاريخ' : null, $filters['kind'] ? 'نوع الطرف' : null,
    ]));
    $nf = count($activeNames) + ($sort !== 'newest' ? 1 : 0);
    $page = $returns->currentPage();
    $last = max(1, $returns->lastPage());
    $postedRows = $returns->getCollection()->where('status', 'posted');
    $postedSum = $postedRows->sum(fn ($r) => $r->totalValue());
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp

@push('head')
<style>
.gk-root{--tt:#b4540a}
.gk-root .tt-bar{--tt:#b4540a}.gk-root .tt-pg.is-on{border-color:#b4540a;background:#b4540a;color:#fff}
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
.gk-root .imp-f{display:grid;gap:10px;margin:8px 0 14px;text-align:start}.gk-root .imp-f label{display:grid;gap:4px}
</style>
@endpush

@section('title', 'مرتجعات العرض')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="العروض"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 7h11v9H3z M14 10h4l3 3v3h-7 M7 19.5a1.5 1.5 0 1 0 .01 0 M17 19.5a1.5 1.5 0 1 0 .01 0"></path></svg><span>العروض</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('offer-returns.index') }}" class="cmp-bar__page" aria-current="page">مرتجعات العرض</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">مرتجعات العرض</span> <span class="lst-count"><b class="mono" id="cnt">{{ $statusCounts['all'] }}</b>مرتجع</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bOpen" title="فتح المرتجع المظلّل">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @if ($canEditRoute)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" title="تعديل المسودة">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canPost)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPost" title="ترحيل المسودة">ترحيل <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
          @if ($canPrint)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrint" title="طباعة">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>@endif
          @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bCancel" title="إلغاء مسودة">إلغاء المسودة <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canCreate)
            <span class="dv-sep" aria-hidden="true"></span>
            <a href="{{ route('offer-returns.create') }}" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>مرتجع عرض جديد <kbd class="p3-kbd" dir="ltr">Ins</kbd></a>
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
      @foreach (['all' => 'الكل', 'draft' => 'مسودة', 'posted' => 'مرحَّل', 'canceled' => 'ملغى'] as $k => $lbl)
        <a class="lst-tab{{ $status === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('offer-returns.index') }}" role="search" aria-label="بحث وتصفية">
      @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="رقم المرتجع أو رقم سند العرض أو اسم الطرف…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', $filters['from']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', $filters['to']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="f-kind" class="ui-field__label">نوع الطرف</label><div class="ui-field__control"><select id="f-kind" name="kind" class="ui-input ui-input--soft"><option value="">الكل</option><option value="supplier"@selected($filters['kind'] === 'supplier')>مورد</option><option value="customer"@selected($filters['kind'] === 'customer')>عميل</option></select></div></div>
        <div class="ui-field ui-field--src"><label for="f-so" class="ui-field__label">الترتيب</label><div class="ui-field__control"><select id="f-so" name="sort" class="ui-input ui-input--soft"><option value="newest"@selected($sort === 'newest')>الأحدث أولًا</option><option value="oldest"@selected($sort === 'oldest')>الأقدم أولًا</option></select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route('offer-returns.index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="مرتجعات العرض">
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

      <div class="lst-scroll tt-on{{ $returns->count() > 12 ? ' tt-tall' : '' }}" id="scroll" tabindex="0" data-nav-stop>
        @if ($returns->count())
        <table class="ui-table lst-grid" data-tbar id="grid">
          <thead><tr><th class="lst-ck"><input type="checkbox" class="lst-cb lst-cb--all" tabindex="-1" aria-label="تحديد الكل"></th><th>رقم المرتجع</th><th>سند العرض</th><th>التاريخ</th><th class="lst-grow">الطرف</th><th>نوع الطرف</th><th class="is-end">عدد القطع</th><th class="is-end">قيمة المرتجع (ر.س)</th><th>الحالة</th><th>القيد</th></tr></thead>
          <tbody id="tb">
            @foreach ($returns as $inv)
              @php
                [$sl, $st] = $stl[$inv->status] ?? [$inv->status, 'neutral'];
                $party = $inv->offerVoucher->partyName();
                $srcNos = $inv->lines->map(fn ($l) => $l->offerVoucherLine?->offerVoucher?->voucher_no)->filter()->unique()->values();
                $val = $inv->totalValue();
              @endphp
              <tr class="lst-row lst-row--{{ $inv->status }}" data-id="{{ $inv->id }}" data-no="{{ $inv->return_no }}" data-status="{{ $inv->status }}" data-total="{{ $val }}"
                  data-href="{{ route('offer-returns.show', $inv) }}" data-print="{{ route('offer-returns.print', $inv) }}"@if ($canPost && $inv->status === 'draft') data-post="{{ route('offer-returns.post', $inv) }}"@endif @if ($canEditRoute && $inv->status === 'draft') data-edit="{{ route('offer-returns.edit', $inv) }}"@endif @if ($canCancel && $inv->status === 'draft') data-cancel="{{ route('offer-returns.cancel', $inv) }}"@endif>
                <td class="lst-ck"><input type="checkbox" class="lst-cb" tabindex="-1" aria-label="تحديد {{ $inv->return_no }}"></td>
                <td><a class="lst-no mono" href="{{ route('offer-returns.show', $inv) }}" tabindex="-1">{{ $inv->return_no }}</a></td>
                <td class="mono">@if ($srcNos->count())<a class="lst-no mono" href="{{ route('offer-vouchers.show', $inv->offer_voucher_id) }}" tabindex="-1">{{ $srcNos->first() }}</a>@if ($srcNos->count() > 1) <span class="lst-dim">+{{ $srcNos->count() - 1 }}</span>@endif @else —@endif</td>
                <td class="mono">{{ $inv->return_date?->format('Y/m/d') }}</td>
                <td class="lst-grow" title="{{ $party }}">{{ $party }}</td>
                <td>{{ $inv->offerVoucher->party_type === 'customer' ? 'عميل' : 'مورد' }}</td>
                <td class="is-end mono">{{ $inv->lines_count }}</td>
                <td class="is-end mono">{{ $fmt($val) }}</td>
                <td><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></td>
                <td class="mono lst-keep">@if ($inv->journalEntry){{ $inv->journalEntry->entry_no }}@else<span class="lst-dim">{{ $inv->status === 'draft' ? 'لم يُرحَّل بعد' : '—' }}</span>@endif</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="7">إجمالي المرحَّل في الصفحة ({{ $postedRows->count() }} مرتجعات · لا يشمل المسودات ولا الملغاة)</td><td class="is-end mono">{{ $fmt($postedSum) }}</td><td colspan="2"></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $status !== 'all' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد مرتجعات تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route('offer-returns.index') }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد مرتجعات عرض بعد</b><br>يُنشأ مرتجع العرض لقطع سندات عرض مُرحَّلة من طرف واحد (مورد أو عميل)، فتخرج من مستودع العرض ويُعكس قيد الأمانة.</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-bulk" id="bulk" role="region" aria-label="إجراءات على المحدّد" hidden></div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $returns->count() }} من {{ $returns->total() }} مرتجع عرض · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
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
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  @if ($canEditRoute)<span><kbd dir="ltr">F3</kbd> تعديل المسودة</span>@endif
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> مرتجع جديد</span>@endif
  @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل المسودة</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var INDEX = @json(route('offer-returns.index')), CREATE = @json($canCreate ? route('offer-returns.create') : null);
  var CAN_CANCEL = @json($canCancel), CAN_PRINT = @json($canPrint), CAN_EDIT = @json($canEditRoute), CAN_POST = @json($canPost), LAST = {{ $last }}, PAGE = {{ $page }};
  var PREV = @json($page > 1 ? $url(['page' => $page - 1]) : null), NEXT = @json($page < $last ? $url(['page' => $page + 1]) : null);
  var TABS = [@json($url(['status' => null])), @json($url(['status' => 'draft'])), @json($url(['status' => 'posted'])), @json($url(['status' => 'canceled']))];
  var CSRF = @json(csrf_token());
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };
  var rows = function () { return $$('#tb tr.lst-row'); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };

  /* رسائل مؤجَّلة بعد إعادة التحميل + رسائل الجلسة */
  try { var pt = sessionStorage.getItem('lst.toast'); if (pt) { sessionStorage.removeItem('lst.toast'); GkUi.toast(pt, 2600); } } catch (e) {}
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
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
  ['#f-kind', '#f-so', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  /* التواريخ: قناع yyyy/mm/dd ثم إرسال عند اكتمال التاريخ أو تفريغه */
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) submitFlt(false); });
  });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  /* ---- كثافة الصفوف + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll'), COLS = ['رقم المرتجع', 'سند العرض', 'التاريخ', 'الطرف', 'نوع الطرف', 'عدد القطع', 'القيمة (ر.س)', 'الحالة', 'القيد'];
  var dense = 'roomy', hid = []; try { dense = localStorage.getItem('lst.dense') || 'roomy'; hid = JSON.parse(localStorage.getItem('lst.or.hid') || '[]'); } catch (e) {}
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { [].slice.call(r.cells).forEach(function (c, i) { if (i > 0) c.classList.toggle('tt-hide', hid.indexOf(i - 1) > -1 && c.colSpan === 1); }); });
  }
  $('#ttbar .tt-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem('lst.or.hid', JSON.stringify(hid)); } catch (x) {} paintTable(); });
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
      var dr = s.filter(function (r) { return r.dataset.status === 'draft'; }), po = s.filter(function (r) { return r.dataset.status === 'posted'; });
      var tot = s.reduce(function (a, r) { return a + (+r.dataset.total || 0); }, 0);
      bk.innerHTML = '<b><span>' + s.length + '</span> <span>مرتجعات محدّدة</span></b><span class="lst-bulk__d">الإجمالي <span class="mono">' + fmt(tot) + '</span> ر.س · ' + [dr.length && dr.length + ' مسودة', po.length && po.length + ' مرحَّل'].filter(Boolean).join(' · ') + '</span><span class="lst-foot__sp"></span>' +
        (CAN_CANCEL ? '<button type="button" class="ui-btn ui-btn--primary lst-bulk__b" id="bulkCancel"' + (dr.length ? '' : ' disabled') + '><span>إلغاء المسودات المحدّدة (' + dr.length + ')</span> <kbd class="dv-k" dir="ltr">Del</kbd></button>' : '') +
        (CAN_PRINT ? '<button type="button" class="ui-btn ui-btn--soft lst-bulk__b" id="bulkPrint"' + (po.length ? '' : ' disabled') + '><span>طباعة المرحَّل المحدّدة (' + po.length + ')</span> <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>' : '') +
        '<button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear">إلغاء التحديد <kbd class="dv-k" dir="ltr">Esc</kbd></button>';
    }
    paintBtns();
  }
  if (ckAll) ckAll.addEventListener('click', function () { var rs = rows(), on = !rs.every(function (r) { return r.classList.contains('lst-chk'); }); rs.forEach(function (r) { setRow(r, on); }); paintSel(); });
  var tb = $('#tb');
  if (tb) tb.addEventListener('click', function (e) { var tr = e.target.closest('tr'); if (!tr) return; if (e.target.closest('input.lst-cb')) { setRow(tr, e.target.checked); paintSel(); } });
  document.addEventListener('click', function (e) {
    if (e.target.closest('#bulkClear')) { rows().forEach(function (r) { setRow(r, false); }); paintSel(); }
    if (e.target.closest('#bulkCancel')) cancelDrafts();
    if (e.target.closest('#bulkPrint')) selRows().filter(function (r) { return r.dataset.status === 'posted'; }).forEach(function (r) { window.open(r.dataset.print, '_blank'); });
  });

  /* ---- أزرار الشريط العلوي حسب الصف الحالي ---- */
  var list;
  function curRow() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function paintBtns() {
    var r = curRow(), o = $('#bOpen'), p = $('#bPrint'), c = $('#bCancel'), ed = $('#bEdit'), po = $('#bPost');
    if (po) po.classList.toggle('lst-dis', !(r && r.dataset.post));
    if (o) o.classList.toggle('lst-dis', !r);
    if (p) p.classList.toggle('lst-dis', !r || r.dataset.status === 'draft');
    if (ed) ed.classList.toggle('lst-dis', !(r && r.dataset.edit));
    if (c) c.classList.toggle('lst-dis', !(r && r.dataset.status === 'draft') && !selRows().some(function (x) { return x.dataset.status === 'draft'; }));
  }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  function editRow(r) {
    if (!CAN_EDIT) return;
    if (!r) return;
    if (!r.dataset.edit) { GkUi.toast('التعديل للمسودات فقط'); return; }
    location.href = r.dataset.edit;
  }
  async function postRow(r) {
    if (!CAN_POST || !r) return;
    if (!r.dataset.post) { GkUi.toast('الترحيل للمسودات فقط'); return; }
    var ok = await GkUi.confirm('سيُرحَّل المرتجع ' + r.dataset.no + ': تخرج قطعه من مستودع العرض ويُسجَّل قيده العكسي. متابعة؟', { ok: 'ترحيل' });
    if (!ok) return;
    try {
      var res = await fetch(r.dataset.post, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, body: new URLSearchParams({ _method: 'PATCH', _token: CSRF }), credentials: 'same-origin', redirect: 'follow' });
      if (res.ok) { try { sessionStorage.setItem('lst.toast', 'تم ترحيل المرتجع ' + r.dataset.no); } catch (e) {} location.reload(); } else GkUi.toast('تعذّر الترحيل');
    } catch (e) { GkUi.toast('تعذّر الاتصال بالخادم'); }
  }
  function printRow(r) {
    if (!CAN_PRINT) return;
    if (!r) return;
    if (r.dataset.status === 'draft') { GkUi.toast('المسودة لا تُطبع قبل ترحيلها'); return; }
    window.open(r.dataset.print, '_blank');
  }
  async function cancelDrafts() {
    if (!CAN_CANCEL) return;
    var s = selRows(), targets = s.length ? s : (curRow() ? [curRow()] : []);
    if (!targets.length) return;
    var dr = targets.filter(function (r) { return r.dataset.cancel; });
    if (!dr.length) { GkUi.toast('لا يمكن إلغاء مرتجع مُرحّل أو ملغى — الإلغاء للمسودات فقط (للتصحيح افتح المرتجع المُرحَّل وعدّل التاريخ والملاحظات والأسباب)'); return; }
    var ok = await GkUi.confirm(dr.length === 1 ? 'ستُلغى مسودة مرتجع العرض ' + dr[0].dataset.no + ' ولا يمكن التراجع عن ذلك. متابعة؟' : 'ستُلغى ' + dr.length + ' مسودات ولا يمكن التراجع عن ذلك. متابعة؟', { ok: 'إلغاء المسودة', tone: 'danger' });
    if (!ok) return;
    var done = 0;
    for (var i = 0; i < dr.length; i++) {
      try {
        var res = await fetch(dr[i].dataset.cancel, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, body: new URLSearchParams({ _method: 'PATCH', _token: CSRF }), credentials: 'same-origin' });
        if (res.ok) done++;
      } catch (e) {}
    }
    try { sessionStorage.setItem('lst.toast', done === dr.length ? 'أُلغيت ' + done + (done === 1 ? ' مسودة' : ' مسودات') : 'أُلغيت ' + done + ' من ' + dr.length + ' — تعذّر إلغاء الباقي'); } catch (e) {}
    location.reload();
  }
  if ($('#bOpen')) $('#bOpen').addEventListener('click', function () { openRow(curRow()); });
  if ($('#bPrint')) $('#bPrint').addEventListener('click', function () { printRow(curRow()); });
  if ($('#bCancel')) $('#bCancel').addEventListener('click', cancelDrafts);
  if ($('#bEdit')) $('#bEdit').addEventListener('click', function () { editRow(curRow()); });
  if ($('#bPost')) $('#bPost').addEventListener('click', function () { postRow(curRow()); });
  if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr) openRow(tr); });

  /* ---- المفضلة (نفس مفتاح الغلاف) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: 'مرتجعات العرض' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  /* ---- مؤشر الصفوف (GkList) + Enter/الأسهم (GkNav) ---- */
  list = GkList.init({
    scroll: '#scroll', rows: '#tb tr.lst-row', modal: dlgOpen,
    onOpen: openRow,
    onToggle: function (r) { setRow(r, !r.classList.contains('lst-chk')); paintSel(); },
    onSelectAll: function () { rows().forEach(function (r) { setRow(r, true); }); paintSel(); },
    onDelete: cancelDrafts,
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
    if (e.code === 'F9' && !mod && CAN_POST) { e.preventDefault(); postRow(curRow()); return; }
    if (e.code === 'F3' && !mod && CAN_EDIT) { e.preventDefault(); editRow(curRow()); return; }
    if (e.altKey && !mod && /^Digit[1-4]$/.test(e.code)) { e.preventDefault(); location.href = TABS[+e.code.slice(5) - 1]; return; }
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
