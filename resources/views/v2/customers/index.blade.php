{{-- V2 · قائمة العملاء والموردين (قالب واحد بمعامل $partyType) — منقولة من التصميم المعتمد docs/design-proposals/customers-suppliers/parties-list
     تُقدَّم تلقائيًا لمستخدمي V2 عبر V2ViewFinder (CustomerController/SupplierController يرجّعان view('customers.index')).
     الحالة كلها في الـ URL (GET): status(active|archived)/search/balance/sort/per/page. المتغيرات: $partyType $parties $tab $counts $summary $filters.
     الأرصدة من PartyLedgerService::balancesByParty (تجميع SQL) — نفس أرقام customerBalance/supplierBalance. --}}
@extends('v2.layouts.gk')

@php
    $isC = $partyType === 'customer';
    $pfx = $isC ? 'customers' : 'suppliers';
    $N = $isC ? 'عميل' : 'مورد';
    $NS = $isC ? 'العملاء' : 'الموردون';
    $archived = $tab === 'archived';
    $canCreate = current_employee_can_route($pfx.'.create');
    $canEdit = current_employee_can_route($pfx.'.edit');
    $canArchive = current_employee_can_route($pfx.'.destroy');
    $canRestore = current_employee_can_route($pfx.'.restore');
    $canForce = current_employee_can_route($pfx.'.force-destroy');
    $canImport = \Illuminate\Support\Facades\Route::has($pfx.'.import.wizard') && current_employee_can_route($pfx.'.import.wizard');
    $canShow = current_employee_can_route($pfx.'.show');
    $canStatement = current_employee_can_route($isC ? 'customer-statement' : 'supplier-statement');
    $fmt = fn ($n) => number_format((float) $n, 2);
    $base = ['status' => $archived ? 'archived' : null, 'search' => $filters['search'] ?: null, 'balance' => $filters['balance'] ?: null,
        'sort' => $filters['sort'] !== 'number' ? $filters['sort'] : null, 'per' => $filters['per'] !== 20 ? $filters['per'] : null];
    $url = fn (array $over = []) => route($pfx.'.index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([$filters['search'] !== '' ? 'البحث' : null, $filters['balance'] ? 'الرصيد' : null]));
    $nf = count($activeNames) + ($filters['sort'] !== 'number' ? 1 : 0);
    $page = $parties->currentPage();
    $last = max(1, $parties->lastPage());
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
    $colNames = $isC ? ['الكود', 'العميل', 'الجوال', 'الرقم الضريبي', 'الحساب في الشجرة', 'حد الائتمان', 'الرصيد (ر.س)', 'الحالة', 'إجراءات'] : ['الكود', 'المورد', 'الجوال', 'الرقم الضريبي', 'الحساب في الشجرة', 'الرصيد (ر.س)', 'عدد الفواتير', 'الحالة', 'إجراءات'];
    $balLabel = fn ($b) => $isC ? ($b > 0 ? 'عليه' : 'له') : ($b > 0 ? 'له' : 'عليه');
    $statementUrl = fn ($id) => route($isC ? 'customer-statement' : 'supplier-statement', [$isC ? 'customer_id' : 'supplier_id' => [$id]]);
@endphp

@push('head')
@include('v2.parties._css')
@endpush

@section('title', $NS)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="العملاء والموردين"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 4h18v11H3z M8 20h8 M12 15v5 M7 9h6"></path></svg><span>العملاء والموردين</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($pfx.'.index') }}" class="cmp-bar__page" aria-current="page">{{ $NS }}</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">{{ $NS }}</span> <span class="lst-count"><b class="mono" id="cnt">{{ $summary['count'] }}</b>{{ $N }}</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if ($canShow)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bOpen" title="فتح ملف {{ $N }} المظلّل">فتح الملف <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>@endif
          @if ($canEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" title="تعديل بيانات {{ $N }}">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canStatement)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bStmt" title="كشف حساب {{ $N }}">كشف الحساب <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
          @if ($canImport)<a href="{{ route($pfx.'.import.wizard') }}" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImport" title="استيراد {{ $NS }} من ملف Excel"><i data-ic="upload" data-s="14"></i> استيراد من Excel</a>@endif
          @if ($canArchive || $canRestore)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bArch" title="{{ $archived ? 'استرجاع' : 'أرشفة' }} {{ $N }} (يمكن استرجاعه)">{{ $archived ? 'استرجاع' : 'أرشفة' }} <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canCreate)
            <span class="dv-sep" aria-hidden="true"></span>
            <a href="{{ route($pfx.'.create') }}" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>{{ $N }} جديد <kbd class="p3-kbd" dir="ltr">Ins</kbd></a>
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
      <a class="lst-tab{{ ! $archived ? ' is-on' : '' }}" href="{{ $url(['status' => null]) }}" data-v="active" aria-pressed="{{ ! $archived ? 'true' : 'false' }}">نشط <b>{{ $counts['active'] }}</b></a>
      <a class="lst-tab{{ $archived ? ' is-on' : '' }}" href="{{ $url(['status' => 'archived']) }}" data-v="archived" aria-pressed="{{ $archived ? 'true' : 'false' }}">الأرشيف <b>{{ $counts['archived'] }}</b></a>
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route($pfx.'.index') }}" role="search" aria-label="بحث وتصفية">
      @if ($archived)<input type="hidden" name="status" value="archived">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $filters['search'] }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="الاسم أو الجوال أو الرقم الضريبي أو السجل التجاري{{ $isC ? ' أو الإيميل' : '' }}…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--src"><label for="f-bal" class="ui-field__label">الرصيد</label><div class="ui-field__control"><select id="f-bal" name="balance" class="ui-input ui-input--soft"><option value="">الكل</option><option value="debit"@selected($filters['balance'] === 'debit')>{{ $isC ? 'عليه (مدين)' : 'له (دائن)' }}</option><option value="credit"@selected($filters['balance'] === 'credit')>{{ $isC ? 'له (دائن)' : 'عليه (مدين)' }}</option><option value="zero"@selected($filters['balance'] === 'zero')>صفر</option></select></div></div>
        <div class="ui-field ui-field--src"><label for="f-so" class="ui-field__label">الترتيب</label><div class="ui-field__control"><select id="f-so" name="sort" class="ui-input ui-input--soft"><option value="number"@selected($filters['sort'] === 'number')>رقم {{ $N }}</option><option value="name"@selected($filters['sort'] === 'name')>الاسم</option><option value="newest"@selected($filters['sort'] === 'newest')>الأحدث</option></select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route($pfx.'.index', $archived ? ['status' => 'archived'] : []) }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="{{ $NS }}">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <button type="button" class="tt-btn tt-fold" aria-expanded="false">⚙ خيارات الجدول</button>
        <span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" class="tt-ico" data-v="roomy" title="مريح" aria-label="مريح" aria-pressed="true">{!! $svg('M4 7h16M4 17h16') !!}</button><button type="button" class="tt-ico" data-v="compact" title="مضغوط" aria-label="مضغوط" aria-pressed="false">{!! $svg('M4 6h16M4 12h16M4 18h16') !!}</button></span>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach (\App\Services\PartyDirectoryService::PER_PAGE as $n)<option value="{{ $n }}"@selected($filters['per'] === $n)>{{ $n }}</option>@endforeach</select></label>
        <span class="tt-cols"><button type="button" class="tt-btn tt-ico" id="colsBtn" title="الأعمدة" aria-label="الأعمدة" aria-haspopup="true" aria-expanded="false">{!! $svg('M4 4h16v16H4zM10 4v16M15 4v16') !!}</button><span class="tt-menu" id="colsMenu" hidden></span></span>
        <button type="button" class="tt-btn tt-ico" id="expBtn" title="تصدير {{ $NS }} (CSV)" aria-label="تصدير">{!! $svg('M12 4v12m0 0-4-4m4 4 4-4M5 20h14') !!}</button>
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

      <div class="lst-scroll tt-on{{ $parties->count() > 12 ? ' tt-tall' : '' }}" id="scroll" tabindex="0" data-nav-stop>
        @if ($parties->count())
        <table class="ui-table lst-grid" data-tbar id="grid">
          <thead><tr><th class="lst-ck"><input type="checkbox" class="lst-cb lst-cb--all" tabindex="-1" aria-label="تحديد الكل"></th><th>الكود</th><th class="lst-grow">{{ $N }}</th><th>الجوال</th><th>الرقم الضريبي</th><th>الحساب في الشجرة</th>@if ($isC)<th class="is-end">حد الائتمان (ر.س)</th>@endif<th class="is-end">الرصيد (ر.س)</th>@unless ($isC)<th class="is-end">عدد الفواتير</th>@endunless<th>الحالة</th><th class="lst-act">إجراءات</th></tr></thead>
          <tbody id="tb">
            @foreach ($parties as $p)
              @php $code = ($isC ? 'CU-' : 'SU-').str_pad((string) $p->number, 4, '0', STR_PAD_LEFT); @endphp
              <tr class="lst-row lst-row--{{ $archived ? 'archived' : 'active' }}" data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-balance="{{ $p->balance }}"
                  @if ($canShow && ! $archived) data-href="{{ route($pfx.'.show', $p->id) }}"@endif
                  @if ($canEdit && ! $archived) data-edit="{{ route($pfx.'.edit', $p->id) }}"@endif
                  data-stmt="{{ $statementUrl($p->id) }}"
                  @if ($canArchive && ! $archived) data-archive="{{ route($pfx.'.destroy', $p->id) }}"@endif
                  @if ($canRestore && $archived) data-restore="{{ route($pfx.'.restore', $p->id) }}"@endif>
                <td class="lst-ck"><input type="checkbox" class="lst-cb" tabindex="-1" aria-label="تحديد {{ $p->name }}"></td>
                <td><a class="lst-no mono" href="{{ ($canShow && ! $archived) ? route($pfx.'.show', $p->id) : '#' }}" tabindex="-1">{{ $code }}</a></td>
                <td class="lst-grow" title="{{ $p->name }}">@if ($canShow && ! $archived)<a class="lst-no" href="{{ route($pfx.'.show', $p->id) }}" tabindex="-1">{{ $p->name }}</a>@else{{ $p->name }}@endif @if ($p->email)<span class="lst-dim">{{ $p->email }}</span>@endif</td>
                <td class="mono" dir="ltr">{{ $p->phone ?: '' }}@unless ($p->phone)<span class="lst-dim">—</span>@endunless</td>
                <td class="mono">@if ($p->tax_number){{ $p->tax_number }}@else<span class="lst-dim">—</span>@endif</td>
                <td class="mono">@if ($isC){{ $p->accountingAccount?->code ?: '—' }}@if ($p->payableAccountingAccount) <span class="lst-dim">· {{ $p->payableAccountingAccount->code }}</span>@endif @else{{ $p->accountingAccount?->code ?: '—' }}@endif</td>
                @if ($isC)<td class="is-end">@if ($p->credit_limit !== null && (float) $p->credit_limit > 0)<span class="mono">{{ $fmt($p->credit_limit) }}</span>@if ($p->over_limit) <span class="lst-over" title="الرصيد تجاوز حد الائتمان — تنبيه فقط ولا يمنع إنشاء الفواتير">تجاوز</span>@endif @else<span class="lst-dim">بلا حد</span>@endif</td>@endif
                <td class="is-end">@if (abs($p->balance) < 0.005)<span class="lst-dim">0.00</span>@else<span class="mono">{{ $fmt(abs($p->balance)) }}</span> <span class="lst-dim">{{ $balLabel($p->balance) }}</span>@endif</td>
                @unless ($isC)<td class="is-end mono">{{ $p->invoices_count ?? 0 }}</td>@endunless
                <td><span class="ui-chip ui-chip--{{ $archived ? 'neutral' : 'done' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $archived ? 'مؤرشف' : 'نشط' }}</span></td>
                <td class="lst-act">
                  @if (! $archived)
                    @if ($canEdit)<a href="{{ route($pfx.'.edit', $p->id) }}" class="lst-no" tabindex="-1">تعديل</a>@endif @if ($canEdit && $canStatement) · @endif @if ($canStatement)<a href="{{ $statementUrl($p->id) }}" class="lst-no" tabindex="-1">كشف</a>@endif
                  @else
                    @if ($canRestore)<a href="#" class="lst-no" data-restore-link="{{ route($pfx.'.restore', $p->id) }}" tabindex="-1">استرجاع</a>@endif @if ($canRestore && $canForce) · @endif @if ($canForce)<a href="#" class="lst-no" data-force-link="{{ route($pfx.'.force-destroy', $p->id) }}" data-name="{{ $p->name }}" tabindex="-1">حذف نهائي</a>@endif
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
          @php $net = $summary['debit'] - $summary['credit']; @endphp
          <tfoot id="tf"><tr><td colspan="{{ $isC ? 7 : 6 }}">إجمالي {{ $summary['count'] }} {{ $N }} · صافي الأرصدة</td><td class="is-end">{!! abs($net) < 0.005 ? '0.00' : e($fmt(abs($net))).' <span class="lst-dim">'.$balLabel($net).'</span>' !!}</td><td colspan="{{ $isC ? 2 : 3 }}"></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $filters['search'] !== '' || $archived)
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">{{ $archived && ! $nf ? 'لا يوجد '.$NS.' في الأرشيف.' : 'لا يوجد '.$NS.' يطابقون التصفية الحالية.' }}</p><a class="ui-btn ui-btn--soft" href="{{ route($pfx.'.index') }}">عرض الكل</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا يوجد {{ $NS }} بعد</b><br>أضف {{ $N }} جديدًا أو استورد القائمة من ملف Excel.</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-bulk" id="bulk" role="region" aria-label="إجراءات على المحدّد" hidden></div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $parties->count() }} من {{ $parties->total() }} {{ $N }} · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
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
  @if ($canArchive || $canRestore)<span><kbd dir="ltr">Del</kbd> {{ $archived ? 'استرجاع' : 'أرشفة' }}</span>@endif
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canStatement)<span><kbd dir="ltr">F9</kbd> كشف الحساب</span>@endif
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> {{ $N }} جديد</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var INDEX = @json(route($pfx.'.index')), CREATE = @json($canCreate ? route($pfx.'.create') : null), ARCHIVED = @json($archived), IS_C = @json($isC);
  var N = @json($N), NS = @json($NS), LAST = {{ $last }}, PAGE = {{ $page }};
  var PREV = @json($page > 1 ? $url(['page' => $page - 1]) : null), NEXT = @json($page < $last ? $url(['page' => $page + 1]) : null);
  var TABS = [@json($url(['status' => null])), @json($url(['status' => 'archived']))];
  var CSRF = @json(csrf_token());
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };
  var rows = function () { return $$('#tb tr.lst-row'); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };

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

  var flt = $('#flt'), q = $('#f-q'), q0 = q.value, tmr;
  function submitFlt(refocus) { if (refocus) { try { sessionStorage.setItem('lst.refocus', '1'); } catch (e) {} } flt.submit(); }
  ['#f-bal', '#f-so', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  /* ---- كثافة الصفوف + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll'), COLS = @json($colNames);
  var HK = 'lst.parties.' + (IS_C ? 'c' : 's') + '.hid';
  var dense = 'roomy', hid = []; try { dense = localStorage.getItem('lst.dense') || 'roomy'; hid = JSON.parse(localStorage.getItem(HK) || '[]'); } catch (e) {}
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { [].slice.call(r.cells).forEach(function (c, i) { if (i > 0) c.classList.toggle('tt-hide', hid.indexOf(i - 1) > -1 && c.colSpan === 1); }); });
  }
  $('#ttbar .tt-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem(HK, JSON.stringify(hid)); } catch (x) {} paintTable(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tt-cols')) cm.hidden = true; });
  paintTable();

  function jump() { var v = parseInt($('#jumpN').value, 10); if (v > 0) { var u = new URL(location.href); u.searchParams.set('page', Math.min(v, LAST)); location.href = u.toString(); } }
  $('#jumpB').addEventListener('click', jump);

  /* ---- تصدير الصفحة الحالية CSV ---- */
  $('#expBtn').addEventListener('click', function () {
    var out = [COLS.slice(0, -1)];
    rows().forEach(function (r) { out.push([].slice.call(r.cells).slice(1, -1).map(function (c) { return c.innerText.replace(/\s+/g, ' ').trim(); })); });
    var csv = '\ufeff' + out.map(function (l) { return l.map(function (v) { return '"' + v.replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = (IS_C ? 'customers' : 'suppliers') + '.csv'; a.click();
    GkUi.toast('صُدّرت ' + rows().length + ' صفًا');
  });

  /* ---- التحديد والشريط الجماعي ---- */
  var ckAll = $('.lst-cb--all');
  function selRows() { return rows().filter(function (r) { return r.classList.contains('lst-chk'); }); }
  function setRow(r, on) { r.classList.toggle('lst-chk', on); var cb = $('.lst-cb', r); if (cb) cb.checked = on; }
  function stmtUrl(rs) { var base = @json(route($isC ? 'customer-statement' : 'supplier-statement')); return base + '?' + rs.map(function (r) { return (IS_C ? 'customer_id' : 'supplier_id') + '[]=' + r.dataset.id; }).join('&'); }
  function paintSel() {
    var rs = rows(), s = selRows(), bk = $('#bulk');
    if (ckAll) { ckAll.checked = rs.length > 0 && s.length === rs.length; ckAll.indeterminate = s.length > 0 && s.length < rs.length; }
    bk.hidden = !s.length;
    if (s.length) {
      var net = s.reduce(function (a, r) { return a + (+r.dataset.balance || 0); }, 0);
      bk.innerHTML = '<b><span>' + s.length + '</span> <span>' + (IS_C ? 'عملاء محدّدين' : 'موردين محدّدين') + '</span></b><span class="lst-bulk__d">صافي الأرصدة <span class="mono">' + fmt(Math.abs(net)) + '</span></span><span class="lst-foot__sp"></span>' +
        @if ($canStatement)'<a class="ui-btn ui-btn--primary lst-bulk__b" href="' + stmtUrl(s) + '"><span>كشف حساب المحدّد (' + s.length + ')</span></a>' +@endif
        (ARCHIVED ? @json($canRestore) : @json($canArchive)) ? '<button type="button" class="ui-btn ui-btn--soft lst-bulk__b" id="bulkArch"><span>' + (ARCHIVED ? 'استرجاع' : 'أرشفة') + ' المحدّد (' + s.length + ')</span> <kbd class="dv-k" dir="ltr">Del</kbd></button>' : '' +
        '<button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear">إلغاء التحديد <kbd class="dv-k" dir="ltr">Esc</kbd></button>';
      if (!bk.querySelector('#bulkClear')) bk.insertAdjacentHTML('beforeend', '<button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear">إلغاء التحديد <kbd class="dv-k" dir="ltr">Esc</kbd></button>');
    }
    paintBtns();
  }
  if (ckAll) ckAll.addEventListener('click', function () { var rs = rows(), on = !rs.every(function (r) { return r.classList.contains('lst-chk'); }); rs.forEach(function (r) { setRow(r, on); }); paintSel(); });
  var tb = $('#tb');
  if (tb) tb.addEventListener('click', function (e) { var tr = e.target.closest('tr'); if (!tr) return; if (e.target.closest('input.lst-cb')) { setRow(tr, e.target.checked); paintSel(); } });
  document.addEventListener('click', function (e) {
    if (e.target.closest('#bulkClear')) { rows().forEach(function (r) { setRow(r, false); }); paintSel(); }
    if (e.target.closest('#bulkArch')) archiveRows();
    var rl = e.target.closest('[data-restore-link]'); if (rl) { e.preventDefault(); act(rl.dataset.restoreLink, 'PATCH').then(function () { done('استُرجع ' + N); }); }
    var fl = e.target.closest('[data-force-link]'); if (fl) { e.preventDefault(); forceDelete(fl.dataset.forceLink, fl.dataset.name); }
  });

  var list;
  function curRow() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function paintBtns() {
    var r = curRow(), o = $('#bOpen'), ed = $('#bEdit'), st = $('#bStmt'), ar = $('#bArch');
    if (o) o.classList.toggle('lst-dis', !(r && r.dataset.href));
    if (ed) ed.classList.toggle('lst-dis', !(r && r.dataset.edit));
    if (st) st.classList.toggle('lst-dis', !r);
    if (ar) ar.classList.toggle('lst-dis', !(r && (r.dataset.archive || r.dataset.restore)) && !selRows().length);
  }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  function editRow(r) { if (r && r.dataset.edit) location.href = r.dataset.edit; else if (r && ARCHIVED) GkUi.toast('استرجع ' + N + ' أولًا لتعديله'); }
  function stmtRow(r) { if (r) location.href = r.dataset.stmt; }
  function act(url, method) {
    return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, body: new URLSearchParams({ _method: method, _token: CSRF }), credentials: 'same-origin', redirect: 'follow' });
  }
  function done(msg) { try { sessionStorage.setItem('lst.toast', msg); } catch (e) {} location.reload(); }
  async function archiveRows() {
    var s = selRows(), targets = s.length ? s : (curRow() ? [curRow()] : []);
    var k = ARCHIVED ? 'restore' : 'archive', ts = targets.filter(function (r) { return r.dataset[k]; });
    if (!ts.length) { GkUi.toast('لا توجد صلاحية أو لا يوجد ' + N + ' محدّد'); return; }
    if (!ARCHIVED) {
      var ok = await GkUi.confirm(ts.length === 1 ? 'سيُؤرشف ' + N + ' «' + ts[0].dataset.name + '» ويختفي من القوائم والبحث، وتبقى مستنداته وأرصدته كما هي ويمكن استرجاعه. متابعة؟' : 'ستُؤرشف ' + ts.length + ' من ' + NS + ' ويمكن استرجاعهم لاحقًا. متابعة؟', 'أرشفة');
      if (!ok) return;
    }
    var n = 0;
    for (var i = 0; i < ts.length; i++) { try { var res = await act(ts[i].dataset[k], ARCHIVED ? 'PATCH' : 'DELETE'); if (res.ok) n++; } catch (e) {} }
    done(n === ts.length ? (ARCHIVED ? 'استُرجع ' : 'أُرشف ') + n : 'نجح ' + n + ' من ' + ts.length);
  }
  async function forceDelete(url, name) {
    var ok = await GkUi.confirm('سيُحذف «' + name + '» نهائيًا مع حسابه في شجرة الحسابات ولا يمكن التراجع (يُمنع إن كان له حركات). متابعة؟', 'حذف نهائي');
    if (!ok) return;
    try { var res = await act(url, 'DELETE'); if (res.ok) { done('حُذف نهائيًا'); } else { GkUi.toast('تعذّر الحذف النهائي — قد يكون للطرف حركات'); } } catch (e) { GkUi.toast('تعذّر الحذف النهائي'); }
  }
  if ($('#bOpen')) $('#bOpen').addEventListener('click', function () { openRow(curRow()); });
  if ($('#bEdit')) $('#bEdit').addEventListener('click', function () { editRow(curRow()); });
  if ($('#bStmt')) $('#bStmt').addEventListener('click', function () { stmtRow(curRow()); });
  if ($('#bArch')) $('#bArch').addEventListener('click', archiveRows);
  if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr && !e.target.closest('a')) openRow(tr); });

  /* ---- المفضلة (نفس مفتاح الغلاف) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: NS }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  list = GkList.init({
    scroll: '#scroll', rows: '#tb tr.lst-row', modal: dlgOpen,
    onOpen: openRow,
    onToggle: function (r) { setRow(r, !r.classList.contains('lst-chk')); paintSel(); },
    onSelectAll: function () { rows().forEach(function (r) { setRow(r, true); }); paintSel(); },
    onDelete: archiveRows,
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

  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    var mod = e.ctrlKey || e.metaKey, t = e.target;
    if (mod && e.shiftKey && e.code === 'KeyF') return;
    if ((mod && !e.shiftKey && e.code === 'KeyF') || (!mod && !e.altKey && e.key === '/' && !typing(t))) { e.preventDefault(); openF(true); q.focus(); q.select(); return; }
    if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); return; }
    if ((e.key === 'Insert' || (e.key === 'F7' && !mod)) && CREATE) { e.preventDefault(); location.href = CREATE; return; }
    if (e.code === 'F3' && !mod) { e.preventDefault(); editRow(curRow()); return; }
    if (e.code === 'F9' && !mod && $('#bStmt')) { e.preventDefault(); stmtRow(curRow()); return; }
    if (e.altKey && !mod && /^Digit[1-2]$/.test(e.code)) { e.preventDefault(); location.href = TABS[+e.code.slice(5) - 1]; return; }
    if (e.key === 'Escape' && !mod) {
      if (selRows().length) { e.preventDefault(); rows().forEach(function (r) { setRow(r, false); }); paintSel(); return; }
      if (typing(t) && t.id === 'f-q' && q.value) { e.preventDefault(); q.value = ''; if (q0 !== '') submitFlt(true); return; }
      if (@json((bool) ($nf || $filters['search'] !== ''))) { e.preventDefault(); location.href = INDEX; return; }
      if (!$('#lst-fpanel').hidden) { openF(false); $('#fbtn').focus(); }
    }
  });

  if (!document.activeElement || document.activeElement === document.body) { try { sc.focus({ preventScroll: true }); } catch (e) {} }
});
</script>
@endpush
