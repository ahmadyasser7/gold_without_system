{{-- V2 · جرد الذهب بالوزن: جدول العدّ (عرض/مقارنة فقط، بلا قيود ولا تعديل للأرصدة) + الجلسات السابقة. المتغيرات: $balances $sessions --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.gk-root .wh{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .wh-card{min-height:240px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;overflow:auto}
.gk-root .wh-card table{width:100%;border-collapse:collapse}.gk-root .wh-card th,.gk-root .wh-card td{white-space:nowrap}.gk-root .wh-card td.w,.gk-root .wh-card th.w{width:100%;white-space:normal}
.gk-root .wh-card td{height:27px}.gk-root .wh-card tbody tr{cursor:default}.gk-root .wh-card tr.cur td{background:#d9e8ff!important}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#f1f3f6;color:#475569}.gk-root .wh-chip.in{background:#e7f6ee;color:#1b7a43}.gk-root .wh-chip.out{background:#fdecee;color:#c4293a}
.gk-root .wh-foot{display:flex;gap:18px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px 10px;font-size:12.5px}.gk-root .wh-foot .sp{flex:1}
.gk-root .gb-sum{display:flex;gap:0;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line)}.gk-root .gb-sum div{flex:1;padding:8px 14px;border-inline-start:1px solid var(--c-line)}.gk-root .gb-sum div:first-child{border-inline-start:0}.gk-root .gb-sum small{display:block;color:var(--c-muted);font-size:12px}.gk-root .gb-sum b{font-size:16px}
.gk-root a.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root .wh-tabs{display:flex;gap:8px;align-items:center;padding:8px 10px 0}
.gk-root .wh-seg{display:inline-flex}.gk-root .wh-seg button{border:1px solid var(--c-line);margin-inline-start:-1px;background:#fff;padding:3px 14px;font:inherit;font-size:12.5px;cursor:pointer;color:var(--c-muted)}.gk-root .wh-seg button.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}
.gk-root .ws-meta{display:flex;gap:12px;align-items:end;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);padding:8px 12px}
.gk-root .ws-meta label{display:block;font-size:12px;color:var(--c-muted);margin-bottom:2px}.gk-root .ws-meta input{height:28px;box-sizing:border-box;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px}.gk-root .ws-meta .n{flex:1}.gk-root .ws-meta .n input{width:100%}
.gk-root .ws-act{width:130px;height:24px;box-sizing:border-box;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;text-align:left}
.gk-root .gb-neg{color:#c4293a}.gk-root .gb-pos{color:#1b7a43}.gk-root .gb-dim{color:#94a3b8}
</style>
@endpush

@section('title', 'جرد الذهب بالوزن')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('weight-stocktakes.index') }}" class="cmp-bar__page">جرد الذهب بالوزن</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">جرد الذهب بالوزن</span> <span class="lst-count"><b class="mono">{{ $balances->count() }}</b>رصيد · <b class="mono">{{ $sessions->count() }}</b>جلسة</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if ($balances->isNotEmpty() && current_employee_can_route('weight-stocktakes.store'))<button type="submit" form="wsForm" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">حفظ جلسة الجرد <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="wh-tabs"><span class="wh-seg" id="seg"><button type="button" data-t="count" class="on">جدول العدّ</button><button type="button" data-t="hist">الجلسات السابقة<b style="margin-inline-start:6px;opacity:.8">{{ $sessions->count() }}</b></button></span></div>

  <div id="p-count" style="display:flex;flex-direction:column;flex:1;min-height:0">
  @if ($balances->isEmpty())
    <div class="wh-card" style="display:grid;place-items:center;text-align:center;padding:40px"><p><b>لا يوجد أي رصيد وزن مسجّل بعد</b><br><span class="lst-dim">رصيد الوزن يُنشأ تلقائيًا أول ما تسجّل شراء أو استلام سند عرض لتصنيف ذهب بالوزن.</span></p></div>
  @else
  <form method="POST" action="{{ route('weight-stocktakes.store') }}" id="wsForm" style="display:flex;flex-direction:column;flex:1;min-height:0" data-weight-stocktake-form>@csrf
    <div class="ws-meta">
      <div><label for="ws-d">تاريخ الجرد</label><input id="ws-d" type="date" name="stocktake_date" value="{{ old('stocktake_date', now()->format('Y-m-d')) }}" required></div>
      <div class="n"><label for="ws-n">ملاحظات (اختياري)</label><input id="ws-n" type="text" name="notes" value="{{ old('notes') }}" maxlength="1000" placeholder="مثال: جرد نهاية الشهر"></div>
      <span class="lst-dim" style="font-size:12px">أدخل الوزن الفعلي للأصناف التي عددتها فقط — الباقي يبقى فارغًا.</span>
    </div>
    <div class="wh-card">
      <table class="ui-table lst-grid">
        <thead><tr><th class="w">التصنيف</th><th>المستودع</th><th class="is-end">الرصيد المتوقع (جم)</th><th>الوزن الفعلي المعدود (جم)</th><th class="is-end">الفرق (جم)</th></tr></thead>
        <tbody id="tb">
        @foreach ($balances as $b)
          <tr data-weight-row data-expected="{{ (float) $b->weight_grams }}">
            <td class="w"><b>{{ $b->category->name ?? '—' }}</b>@if ($b->category?->karat) <span class="lst-dim">· عيار {{ $b->category->karat }}</span>@endif</td>
            <td>{{ $b->warehouse->name ?? '—' }}</td>
            <td class="is-end mono">{{ number_format((float) $b->weight_grams, 3) }}</td>
            <td><input type="hidden" name="lines[{{ $b->id }}][balance_id]" value="{{ $b->id }}"><input type="number" class="ws-act" step="0.001" min="0" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $b->id }}][actual_weight_grams]" data-actual-input placeholder="—" value="{{ old('lines.'.$b->id.'.actual_weight_grams') }}"></td>
            <td class="is-end mono gb-dim" data-diff-cell>—</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
    <div class="wh-foot"><span>{{ $balances->count() }} رصيد</span><span class="sp"></span><span>إجمالي الزيادة <b class="mono gb-pos" id="tPos">0.000</b></span><span>إجمالي النقص <b class="mono gb-neg" id="tNeg">0.000</b></span></div>
  </form>
  @endif
  </div>

  <div id="p-hist" style="display:none;flex-direction:column;flex:1;min-height:0">
    <div class="wh-card">
      <table class="ui-table lst-grid">
        <thead><tr><th>رقم الجلسة</th><th>التاريخ</th><th class="w">بواسطة</th><th class="is-end">عدد الأصناف المعدودة</th></tr></thead>
        <tbody id="hb">
        @forelse ($sessions as $s)
          <tr data-url="{{ route('weight-stocktakes.show', $s) }}"><td><b class="mono">{{ $s->weight_stocktake_no }}</b></td><td class="mono" dir="ltr">{{ $s->stocktake_date->format('Y-m-d') }}</td><td class="w">{{ $s->createdByEmployee->name ?? '—' }}</td><td class="is-end mono">{{ number_format($s->lines_count) }}</td></tr>
        @empty
          <tr><td colspan="4" style="text-align:center;padding:40px" class="lst-dim">لم تُحفظ أي جلسة جرد وزن حتى الآن.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    <div class="wh-foot"><span>آخر {{ $sessions->count() }} جلسة</span><span class="sp"></span><span class="lst-dim">Enter أو نقر مزدوج لفتح الجلسة</span></div>
  </div>
</div></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Enter</kbd> الحقل التالي</span>
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ الجلسة</span>
  <span><kbd dir="ltr">Alt+1</kbd> العدّ <kbd dir="ltr">Alt+2</kbd> الجلسات</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif
  function tab(t) { $('#p-count').style.display = t === 'count' ? 'flex' : 'none'; $('#p-hist').style.display = t === 'hist' ? 'flex' : 'none'; $$('#seg button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === t); }); var sv = $('#bSave'); if (sv) sv.hidden = t !== 'count'; }
  $$('#seg button').forEach(function (b) { b.addEventListener('click', function () { tab(b.dataset.t); }); });
  var fmt = function (n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 }); };
  var rows = $$('[data-weight-row]');
  function recalc() {
    var pos = 0, neg = 0;
    rows.forEach(function (row) {
      var exp = parseFloat(row.dataset.expected) || 0, inp = $('[data-actual-input]', row), cell = $('[data-diff-cell]', row), raw = inp.value;
      cell.classList.remove('gb-pos', 'gb-neg', 'gb-dim');
      if (raw === '') { cell.textContent = '—'; cell.classList.add('gb-dim'); return; }
      var d = Math.round(((parseFloat(raw) || 0) - exp) * 1000) / 1000;
      cell.textContent = (d > 0 ? '+' : '') + fmt(d);
      if (d > 0) { pos += d; cell.classList.add('gb-pos'); } else if (d < 0) { neg += d; cell.classList.add('gb-neg'); }
    });
    if ($('#tPos')) { $('#tPos').textContent = fmt(pos); $('#tNeg').textContent = fmt(neg); }
  }
  rows.forEach(function (r) { $('[data-actual-input]', r).addEventListener('input', recalc); }); recalc();
  var form = $('#wsForm'), busy = false;
  function save() { if (!form || busy) return; busy = true; var b = $('#bSave'); if (b) b.disabled = true; form.submit(); }
  var hrows = $$('#hb tr[data-url]'), cur = null;
  hrows.forEach(function (r) { r.addEventListener('click', function () { hrows.forEach(function (x) { x.classList.remove('cur'); }); cur = r; r.classList.add('cur'); }); r.addEventListener('dblclick', function () { location.href = r.dataset.url; }); });
  document.addEventListener('keydown', function (e) {
    if (GkUi.dialogOpen()) return;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && form) { e.preventDefault(); save(); return; }
    if (e.altKey && e.key === '1') { e.preventDefault(); tab('count'); return; } if (e.altKey && e.key === '2') { e.preventDefault(); tab('hist'); return; }
    if ($('#p-hist').style.display !== 'none') { var i = hrows.indexOf(cur);
      if (e.key === 'ArrowDown') { e.preventDefault(); (hrows[Math.min(hrows.length - 1, i + 1)] || hrows[0]).click(); } else if (e.key === 'ArrowUp') { e.preventDefault(); (hrows[Math.max(0, i - 1)] || hrows[0]).click(); } else if (e.key === 'Enter' && cur) { location.href = cur.dataset.url; } return; }
    if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-actual-input]')) { e.preventDefault(); var inputs = $$('[data-actual-input]'), k = inputs.indexOf(e.target); (inputs[k + 1] || $('#ws-n')).focus(); }
  });
  tab('count');
});
</script>
@endpush
