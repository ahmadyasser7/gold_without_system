{{-- V2 · ملف التصنيف (التصميم C المعتمد): رأس مضغوط (هوية + شارات + ملخص) + تبويبات [المبيعات | بيانات التصنيف] + قائمة المبيعات بنمط القوائم.
     المتغيرات: $category, $stats, $lines (مقسّمة), $itemsCount --}}
@extends('v2.layouts.gk')

@php
    $canSee = current_employee_can_route('sales-invoices.show');
    $isW = $category->tracking_mode === 'weight_pool';
    $noStock = current_workspace_is_no_stock();
    $pageW = $lines->getCollection()->sum(fn ($l) => (float) $l->weight_g);
    $pageA = $lines->getCollection()->sum(fn ($l) => (float) $l->line_total);
    $cols = 4 + ($isW ? 1 : 0);
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
    $fs = $filters['search']; $fst = $filters['status']; $ffrom = $filters['from']; $fto = $filters['to']; $fper = $filters['per'];
    $nf = ($fs !== '' ? 1 : 0) + (($ffrom || $fto) ? 1 : 0);
    $qbase = ['search' => $fs ?: null, 'status' => $fst !== 'all' ? $fst : null, 'from' => $ffrom, 'to' => $fto, 'per' => $fper !== 25 ? $fper : null];
    $url = fn (array $over = []) => route('categories.show', ['category' => $category] + array_filter(array_merge($qbase, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $page = $lines->currentPage(); $last = max(1, $lines->lastPage());
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
@endphp

@push('head')
<style>
.gk-root .cf-top{flex:none;margin:8px 8px 0;background:#fff;border:1px solid var(--c-line)}
.gk-root .cf-id{display:flex;align-items:center;gap:12px;padding:8px 14px}
.gk-root .cf-av{width:38px;height:38px;border-radius:6px;background:#ece7fb;color:#5b3fc4;display:grid;place-items:center;font-weight:700;font-size:13px;flex:none}
.gk-root .cf-id b.n{font-size:15px}
.gk-root .cf-sum{margin-inline-start:auto;font-size:12px;color:var(--c-muted)}.gk-root .cf-sum b{color:var(--c-ink)}.gk-root .cf-sum b.m{color:#5b3fc4}
.gk-root .cf-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#e8eefc;color:#3556b0}.gk-root .cf-chip.o{background:#fff3e0;color:#b54708}.gk-root .cf-chip.ok{background:#e7f6ee;color:#1b7a43}.gk-root .cf-chip.off{background:#f1f3f6;color:#64748b}
.gk-root .cf-tabs{display:flex;border-top:1px solid var(--c-line);background:#fafcfd}
.gk-root .cf-tabs button{border:0;background:none;padding:7px 16px;font:inherit;font-size:12.5px;cursor:pointer;border-inline-end:1px solid var(--c-line);color:var(--c-muted)}
.gk-root .cf-tabs button.on{background:#fff;color:#5b3fc4;font-weight:600;box-shadow:inset 0 -2px #5b3fc4}
.gk-root .cf-tabs b{font-weight:600;margin-inline-start:4px;color:var(--c-subtle)}
.gk-root .cf-pane{flex:1 1 0;min-height:0;display:flex;flex-direction:column}
.gk-root .cf-pane[hidden]{display:none!important}
.gk-root .cf-tools{display:flex;gap:8px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--c-line);background:#fff;font-size:12px;color:var(--c-muted)}
.gk-root .cf-tools .ui-input{height:26px;min-height:26px;padding-block:0;font-size:12px;width:220px}
.gk-root .cf-t th,.gk-root .cf-t td{white-space:nowrap}.gk-root .cf-t td.w,.gk-root .cf-t th.w{width:100%;white-space:normal}
.gk-root .cf-foot{display:flex;gap:14px;padding:5px 12px;font-size:12px;color:var(--c-muted);border-top:1px solid var(--c-line);background:#f0f0f0}.gk-root .cf-foot .sp{flex:1}
.gk-root .cf-kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:0}
.gk-root .cf-kv>div{padding:10px 16px;border-bottom:1px solid #f1f4f8;border-inline-end:1px solid #f1f4f8}.gk-root .cf-kv small{display:block;color:var(--c-muted);font-size:12px}.gk-root .cf-kv b{font-size:14px}
</style>
@endpush

@section('title', 'ملف التصنيف — '.$category->name)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('categories.index') }}" class="cmp-bar__sec">التصنيفات</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ $category->code_prefix }} — {{ $category->name }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">ملف التصنيف</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" onclick="window.print()">طباعة</button>
          <a href="{{ route('categories.index') }}" class="ui-btn ui-btn--soft fsa-act lst-b">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a>
        </div>
      </div>
    </div>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page" style="background:#f0f0f0">
  <div class="cf-top">
    <div class="cf-id">
      <div class="cf-av">{{ $category->code_prefix }}</div>
      <b class="n">{{ $category->name }}</b>
      <span class="cf-chip {{ $isW ? 'o' : '' }}">{{ $isW ? 'ذهب بالوزن' : 'قطعة مفردة' }}</span>
      <span class="cf-chip {{ $category->is_active ? 'ok' : 'off' }}">{{ $category->is_active ? 'مفعّل' : 'متوقف' }}</span>
      <span class="cf-sum">بنود <b class="mono">{{ number_format($stats['lines']) }}</b>@if ($isW) · وزن <b class="mono">{{ number_format($stats['weight'], 3) }}</b> جم @endif · مبالغ <b class="mono m">{{ number_format($stats['amount'], 2) }}</b> ر.س</span>
    </div>
    <div class="cf-tabs" role="tablist">
      <button type="button" class="on" data-tab="sales" role="tab">المبيعات<b>{{ number_format($stats['lines']) }}</b></button>
      <button type="button" data-tab="info" role="tab">بيانات التصنيف</button>
    </div>
  </div>

  <div class="cf-pane" id="pane-sales">
    <div class="lst-tabs" role="group" aria-label="تصفية بالحالة">
      <div class="lst-seg" id="tabs">
        @foreach (['all' => 'الكل', 'posted' => 'مرحَّلة', 'draft' => 'مسودة'] as $k => $lbl)
          <a class="lst-tab{{ $fst === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" aria-pressed="{{ $fst === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
        @endforeach
      </div>
      <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z', 14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
    </div>

    <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
      <form class="lst-flt" id="flt" method="GET" action="{{ route('categories.show', $category) }}" role="search" aria-label="بحث وتصفية">
        @if ($fst !== 'all')<input type="hidden" name="status" value="{{ $fst }}">@endif
        <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
          <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
            <input id="f-q" name="search" value="{{ $fs }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="رقم الفاتورة أو اسم العميل…" autocomplete="off"></div></div>
        <div class="lst-fmore is-open">
          <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', (string) $ffrom) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
          <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', (string) $fto) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
          <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route('categories.show', $category) }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4', 14) !!}إعادة التعيين</a></div>
        </div>
      </form>
    </div>

    <div class="lst-body"><section class="lst-card" aria-label="المبيعات من هذا التصنيف">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach ([25, 50, 100, 250] as $n)<option value="{{ $n }}"@selected($fper === $n)>{{ $n }}</option>@endforeach</select></label>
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
          <span class="tt-jump"><input class="tt-num" id="jumpN" type="number" min="1" max="{{ $last }}" placeholder="{{ $page }}" inputmode="numeric" aria-label="الانتقال إلى صفحة"><button type="button" class="tt-pg tt-pg--go" id="jumpB">انتقل</button></span>
        </nav>
      </div>
      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        @if ($lines->count())
        <table class="ui-table lst-grid" id="grid">
          <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th class="lst-grow">العميل</th>@if ($isW)<th class="is-end">الوزن (جم)</th>@endif<th class="is-end">المبلغ (ر.س)</th><th>الحالة</th></tr></thead>
          <tbody id="tb">
          @foreach ($lines as $l)
            @php $inv = $l->salesInvoice; $when = $inv->posted_at ?? $inv->created_at; $cn = $inv->customer?->name ?? ($inv->walk_in_name ?: 'عميل نقدي'); $dr = $inv->status === 'draft'; @endphp
            <tr class="lst-row" @if ($canSee) data-href="{{ route('sales-invoices.show', $inv) }}" @endif>
              <td>@if ($canSee)<a class="lst-no mono" href="{{ route('sales-invoices.show', $inv) }}" tabindex="-1">{{ $inv->invoice_no }}</a>@else<span class="mono">{{ $inv->invoice_no }}</span>@endif</td>
              <td class="mono">{{ $when?->format('Y/m/d') }}</td>
              <td class="lst-grow" title="{{ $cn }}">{{ $cn }}</td>
              @if ($isW)<td class="is-end mono">{{ $l->weight_g !== null ? number_format((float) $l->weight_g, 3) : '—' }}</td>@endif
              <td class="is-end mono">{{ number_format((float) $l->line_total, 2) }}</td>
              <td><span class="ui-chip ui-chip--{{ $dr ? 'wait' : 'done' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $dr ? 'مسودة' : 'مرحَّلة' }}</span></td>
            </tr>
          @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="3">إجمالي هذه الصفحة ({{ $lines->count() }} بند)</td>@if ($isW)<td class="is-end mono">{{ number_format($pageW, 3) }}</td>@endif<td class="is-end mono">{{ number_format($pageA, 2) }}</td><td></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $fst !== 'all')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد مبيعات تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route('categories.show', $category) }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد مبيعات من هذا التصنيف بعد</b></p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-foot"><span class="lst-foot__info">{{ $lines->count() }} من {{ number_format($lines->total()) }} بند · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
    </section></div>
  </div>

  <div class="cf-pane" id="pane-info" hidden>
    <div class="lst-body"><div class="lst-card" style="background:#fff">
      <div class="cf-kv">
        <div><small>بادئة الكود</small><b class="mono">{{ $category->code_prefix }}</b></div>
        <div><small>الاسم</small><b>{{ $category->name }}</b></div>
        <div><small>نوع التتبّع</small><span class="cf-chip {{ $isW ? 'o' : '' }}">{{ $isW ? 'ذهب بالوزن' : 'قطعة مفردة' }}</span></div>
        <div><small>العيار</small><b class="mono">{{ $category->karat ?: '—' }}</b></div>
        <div><small>الحالة</small><span class="cf-chip {{ $category->is_active ? 'ok' : 'off' }}">{{ $category->is_active ? 'مفعّل' : 'متوقف' }}</span></div>
        @if (! $noStock)<div><small>قطع المخزون</small><b class="mono">{{ number_format($itemsCount) }}</b></div>@endif
        <div><small>عدد البنود المباعة</small><b class="mono">{{ number_format($stats['lines']) }}</b></div>
        @if ($isW)<div><small>إجمالي الوزن المباع (جم)</small><b class="mono">{{ number_format($stats['weight'], 3) }}</b></div>@endif
        <div><small>إجمالي المبالغ</small><b class="mono">{{ number_format($stats['amount'], 2) }}</b></div>
      </div>
    </div></div>
  </div>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Esc</kbd> رجوع للتصنيفات</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (x, r) { return (r || document).querySelector(x); };
  var tabs = [].slice.call(document.querySelectorAll('.cf-tabs button'));
  function showTab(t) {
    tabs.forEach(function (x) { x.classList.toggle('on', x.dataset.tab === t); });
    $('#pane-sales').hidden = t !== 'sales'; $('#pane-info').hidden = t !== 'info';
  }
  tabs.forEach(function (b) { b.addEventListener('click', function () { showTab(b.dataset.tab); }); });
  /* لوحة التصفية (حالة الطي محفوظة) */
  var fp = $('#lst-fpanel'), fb = $('#fbtn');
  function openF(open, remember) { fp.hidden = !open; fb.setAttribute('aria-expanded', String(open)); if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} } }
  fb.addEventListener('click', function () { openF(fp.hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || fp.dataset.active === '1') openF(true, false);
  /* إرسال التصفية: التواريخ وعدد الصفوف فورًا، والبحث بعد توقّف الكتابة */
  var flt = $('#flt'), q = $('#f-q'), q0 = q.value, tmr;
  function submitFlt(refocus) { if (refocus) { try { sessionStorage.setItem('lst.refocus', '1'); } catch (e) {} } flt.submit(); }
  var per = $('#per'); if (per) per.addEventListener('change', function () { submitFlt(false); });
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) submitFlt(false); });
  });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}
  /* الانتقال لرقم صفحة */
  function jump() { var v = parseInt($('#jumpN').value, 10); if (v > 0) { var u = new URL(location.href); u.searchParams.set('page', Math.min(v, {{ $last }})); location.href = u.toString(); } }
  $('#jumpB').addEventListener('click', jump);
  $('#jumpN').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); jump(); } });
  /* فتح الفاتورة بنقرتين */
  var tb = $('#tb'); if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr && tr.dataset.href) location.href = tr.dataset.href; });
});
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test((document.activeElement || {}).tagName || '') && !(window.GkUi && GkUi.dialogOpen && GkUi.dialogOpen())) { location.href = @json(route('categories.index')); }
});
</script>
@endpush
