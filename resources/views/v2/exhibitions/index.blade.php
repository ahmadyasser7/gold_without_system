@extends('v2.layouts.gk')
{{-- V2 · المعارض. المتغيرات: $exhibitions $counts --}}
@php
    $canNew = current_employee_can_route('exhibitions.store');
    $st = ['draft' => ['إعداد', 'wait'], 'active' => ['نشط', 'done'], 'closed' => ['مُقفل', 'alert'], 'archived' => ['مؤرشف', 'wait']];
    $tabs = ['all' => 'الكل', 'draft' => 'إعداد', 'active' => 'نشط', 'closed' => 'مُقفل', 'archived' => 'مؤرشف'];
@endphp
@include('v2.accounting.reports._lcss')
@section('title', 'المعارض')
@section('gk_bar')
@php ob_start(); @endphp
<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
@if ($canNew)<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('exhibitions.create') }}"><i data-ic="plus" data-s="18" data-w="2"></i>معرض جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>@endif
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'crumbs' => [['المعارض']], 'count' => $counts['all'], 'countLabel' => 'معرض', 'note' => $counts['active'] ? $counts['active'].' نشط الآن' : null, 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-body"><section class="lst-card" aria-label="المعارض">
    <div class="lst-flt" style="display:flex;gap:8px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--c-line);font-size:12.5px;flex-wrap:wrap">
      <input type="search" id="q" placeholder="ابحث بالاسم أو الكود…" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 8px;width:220px">
      @foreach ($tabs as $k => $l)<button type="button" class="ui-btn {{ $k === 'all' ? 'ui-btn--primary' : 'ui-btn--soft' }} fsa-act lst-b" data-st="{{ $k }}">{{ $l }} <span class="mono">{{ $counts[$k] }}</span></button>@endforeach
    </div>
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if ($exhibitions->count())
      <table class="ui-table lst-grid" id="grid"><thead><tr><th>الكود</th><th class="lst-grow">الاسم</th><th>المدينة / الموقع</th><th>من</th><th>إلى</th><th>الحالة</th><th>المدة</th></tr></thead><tbody id="tb">
        @foreach ($exhibitions as $e)
        <tr class="lst-row" data-url="{{ route('exhibitions.show', $e) }}" data-status="{{ $e->status }}" data-s="{{ mb_strtolower($e->name.' '.$e->code) }}">
          <td class="mono">{{ $e->code }}</td><td class="lst-grow"><b>{{ $e->name }}</b></td><td>{{ $e->city }}{{ $e->location ? ' — '.$e->location : '' }}</td><td class="mono">{{ $e->start_date->format('Y/m/d') }}</td><td class="mono">{{ $e->end_date->format('Y/m/d') }}</td>
          <td><span class="ui-chip ui-chip--{{ $st[$e->status][1] }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $st[$e->status][0] }}</span></td><td>{{ $e->relativeStatusLabel() }}</td></tr>
        @endforeach</tbody></table>
      @else<div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد معارض مسجّلة بعد</b><br>ابدأ بإنشاء أول معرض من «معرض جديد».</p></div></div>@endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info" id="info">{{ $counts['all'] }} معرض</span><span class="lst-foot__sp"></span></div>
  </section></div>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">↑↓</kbd> تنقّل</span><span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>@if ($canNew)<span><kbd dir="ltr">Ins</kbd> معرض جديد</span>@endif @endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, rows = [].slice.call(document.querySelectorAll('#tb tr')), cur = null, state = { q: '', st: 'all' };
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @endif
  function vis() { return rows.filter(function (r) { return !r.hidden; }); }
  function sel(r) { rows.forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (r) { r.classList.add('is-sel'); r.scrollIntoView({ block: 'nearest' }); } $('#bOpen').classList.toggle('lst-dis', !r); }
  function apply() { rows.forEach(function (r) { r.hidden = !((state.st === 'all' || r.dataset.status === state.st) && (!state.q || r.dataset.s.indexOf(state.q) > -1)); }); $('#info').textContent = vis().length + ' معرض'; sel(vis()[0] || null); }
  rows.forEach(function (r) { r.addEventListener('click', function () { sel(r); }); r.addEventListener('dblclick', function () { location.href = r.dataset.url; }); });
  $('#q').addEventListener('input', function () { state.q = this.value.trim().toLowerCase(); apply(); });
  document.querySelectorAll('[data-st]').forEach(function (b) { b.addEventListener('click', function () { state.st = b.dataset.st; document.querySelectorAll('[data-st]').forEach(function (x) { x.classList.toggle('ui-btn--primary', x === b); x.classList.toggle('ui-btn--soft', x !== b); }); apply(); }); });
  $('#bOpen').addEventListener('click', function () { if (cur) location.href = cur.dataset.url; });
  if (rows[0]) sel(rows[0]);
  document.addEventListener('keydown', function (e) {
    var t = e.target.tagName; if (t === 'INPUT' && e.key !== 'ArrowDown') return;
    if (e.key === 'Insert' && $('#bNew')) { e.preventDefault(); location.href = $('#bNew').href; }
    else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var v = vis(), i = v.indexOf(cur); i = e.key === 'ArrowDown' ? Math.min(v.length - 1, i + 1) : Math.max(0, i - 1); if (v[i]) sel(v[i]); }
    else if (e.key === 'Enter' && (e.ctrlKey || t !== 'INPUT') && cur) { location.href = cur.dataset.url; }
  });
});
</script>
@endpush
