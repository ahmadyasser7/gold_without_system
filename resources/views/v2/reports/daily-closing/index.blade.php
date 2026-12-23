@extends('v2.layouts.gk')
{{-- V2 · سجل الإقفال الشهري. المتغيرات: $closings $filters --}}
@php $canClose = current_employee_can_route('reports.daily-closing.store'); @endphp
@include('v2.accounting.reports._lcss')
@section('title', 'الإقفال الشهري')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">الإقفال الشهري</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">الإقفال الشهري</span> <span class="lst-count"><b class="mono">{{ $closings->total() }}</b>إقفال</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bRange">كشف لفترة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>
        <a class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen" href="#">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></a>
        @if ($canClose)<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('reports.daily-closing.create') }}"><i data-ic="plus" data-s="18" data-w="2"></i>إقفال شهر <kbd class="dv-k" dir="ltr">Ins</kbd></a>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-body"><section class="lst-card" aria-label="الإقفالات">
    <form method="GET" class="lst-flt" style="display:flex;gap:10px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--c-line);font-size:12.5px">
      <label>من شهر <input type="month" name="date_from" value="{{ $filters['date_from'] ? substr($filters['date_from'], 0, 7) : '' }}" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"></label>
      <label>إلى شهر <input type="month" name="date_to" value="{{ $filters['date_to'] ? substr($filters['date_to'], 0, 7) : '' }}" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"></label>
      <button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">تطبيق</button>
      @if ($filters['date_from'] || $filters['date_to'])<a class="ui-btn ui-btn--plain fsa-act lst-b" href="{{ route('reports.daily-closing.index') }}">إعادة تعيين</a>@endif
    </form>
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if ($closings->count())
      <table class="ui-table lst-grid" id="grid"><thead><tr><th class="lst-grow">الشهر</th><th>عدد الصناديق</th><th>أُقفل بواسطة</th><th>وقت الإقفال</th><th>الحالة</th></tr></thead><tbody id="tb">
        @foreach ($closings as $c)
        <tr class="lst-row" data-url="{{ route('reports.daily-closing.show', $c) }}"><td class="lst-grow">{{ ['','يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'][$c->closing_date->month].' '.$c->closing_date->year }}</td><td class="mono">{{ $c->snapshots->count() }}</td><td>{{ $c->closedBy->name ?? '—' }}</td><td class="mono">{{ $c->closed_at->format('Y/m/d H:i') }}</td>
          <td>@if ($c->isReopened())<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>فُتح مجددًا</span>@else<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>مُقفل</span>@endif</td></tr>
        @endforeach</tbody></table>
      @else<div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد إقفالات مسجّلة بعد</b><br>اضغط «إقفال شهر» لمراجعة أرصدة الشهر قبل إقفاله.</p></div></div>@endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info">{{ $closings->total() }} إقفال</span><span class="lst-foot__sp"></span>@if ($closings->hasPages())<span>{{ $closings->links() }}</span>@endif</div>
  </section></div>
</div>
<div class="vd" id="dlg" hidden>
  <form method="GET" action="{{ route('reports.daily-closing.range-print') }}" target="_blank">
    <h3>كشف إقفالات لفترة</h3>
    <div class="b"><div><label>من شهر</label><input type="month" name="date_from" value="{{ $filters['date_from'] ? substr($filters['date_from'], 0, 7) : '' }}" style="width:100%;height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"></div><div><label>إلى شهر</label><input type="month" name="date_to" value="{{ $filters['date_to'] ? substr($filters['date_to'], 0, 7) : '' }}" style="width:100%;height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"></div></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">طباعة</button><button class="ui-btn ui-btn--soft" type="submit" formaction="{{ route('reports.daily-closing.range-export') }}" formtarget="_self">تصدير Excel</button><button class="ui-btn ui-btn--plain" type="button" id="dX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">↑↓</kbd> تنقّل</span><span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>@if ($canClose)<span><kbd dir="ltr">Ins</kbd> إقفال شهر</span>@endif<span><kbd dir="ltr">Ctrl+P</kbd> كشف لفترة</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, rows = [].slice.call(document.querySelectorAll('#tb tr')), cur = null, dlg = $('#dlg');
  @if (session('status')) GkUi.toast(@json(session('status')), 3000); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @endif
  function sel(r) { rows.forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (r) { r.classList.add('is-sel'); r.scrollIntoView({ block: 'nearest' }); $('#bOpen').href = r.dataset.url; } $('#bOpen').classList.toggle('lst-dis', !r); }
  rows.forEach(function (r) { r.addEventListener('click', function () { sel(r); }); r.addEventListener('dblclick', function () { location.href = r.dataset.url; }); });
  if (rows[0]) sel(rows[0]);
  $('#bRange').addEventListener('click', function () { dlg.hidden = false; }); $('#dX').addEventListener('click', function () { dlg.hidden = true; });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { dlg.hidden = true; return; } if (!dlg.hidden) return;
    var t = e.target.tagName; if (t === 'INPUT' || t === 'SELECT') return;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') { e.preventDefault(); dlg.hidden = false; }
    else if (e.key === 'Insert' && $('#bNew')) { e.preventDefault(); location.href = $('#bNew').href; }
    else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var i = rows.indexOf(cur); i = e.key === 'ArrowDown' ? Math.min(rows.length - 1, i + 1) : Math.max(0, i - 1); if (rows[i]) sel(rows[i]); }
    else if (e.key === 'Enter' && (e.ctrlKey || cur) && cur) { location.href = cur.dataset.url; }
  });
});
</script>
@endpush
