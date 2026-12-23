{{-- V2 · ورقة الجرد: قطع الجرد + تصفية + طباعة/Excel + ترحيل/إلغاء (للمسودة) + إضافة قطع. تُقدَّم تلقائيًا لمستخدمي V2.
     المتغيرات: $stocktake $lines $filters $categories $karats $totalLines --}}
@extends('v2.layouts.gk')

@php
    $draft = $stocktake->status === 'draft';
    $lbl = ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'];
    $canPost = $draft && current_employee_can_route('stocktakes.post');
    $canCancel = $draft && current_employee_can_route('stocktakes.cancel');
    $canAdd = $draft && current_employee_can_route('stocktakes.add-lines');
    $printUrl = route('stocktakes.print', ['stocktake' => $stocktake] + array_filter($filters));
@endphp

@push('head')
<style>
.gk-root .st{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .st-flt{display:flex;flex-wrap:wrap;gap:8px;align-items:end;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);padding:8px 12px}
.gk-root .st-flt label{display:block;font-size:12px;color:var(--c-muted);margin-bottom:2px}
.gk-root .st-flt input,.gk-root .st-flt select{height:28px;box-sizing:border-box;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;min-width:130px}.gk-root .st-flt .q{min-width:240px}
.gk-root .st-flt .ui-btn{height:28px!important;min-height:0!important;padding-block:0!important;font-size:12.5px!important}
.gk-root .st-card{min-height:200px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;overflow:auto}
.gk-root .st-card table{width:100%;border-collapse:collapse}.gk-root .st-card th,.gk-root .st-card td{white-space:nowrap}.gk-root .st-card td.w,.gk-root .st-card th.w{width:100%;white-space:normal}
.gk-root .st-card td{height:34px}.gk-root .st-card tbody tr{cursor:default}
.gk-root .st-th{width:30px;height:30px;border:1px solid #d5d9e0;border-radius:3px;object-fit:cover;vertical-align:middle;margin-inline-end:8px;background:#f1f3f6}
.gk-root .st-code{font-family:'IBM Plex Mono',monospace;font-weight:600}
.gk-root .st-chip{display:inline-block;border-radius:3px;padding:0 6px;font-size:11px;line-height:17px;background:#f1f3f6;color:#475569;margin-inline-end:4px}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px}.gk-root .c-draft{background:#fff3e0;color:#b54708}.gk-root .c-posted{background:#e7f6ee;color:#1b7a43}.gk-root .c-canceled{background:#f1f3f6;color:#64748b}
.gk-root .st-foot{display:flex;gap:14px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px 10px;font-size:12.5px}.gk-root .st-foot .sp{flex:1}
.gk-root .st-add{margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #5b3fc4;padding:10px 12px}
.gk-root .st-dlg{position:fixed;inset:0;z-index:70;background:var(--c-scrim,rgba(0,0,0,.35));display:grid;place-items:center}.gk-root .st-dlg[hidden]{display:none}
.gk-root .st-dlg>div{background:#fff;border-radius:6px;width:min(96%,1100px);height:88vh;display:flex;flex-direction:column;box-shadow:0 12px 40px rgba(0,0,0,.25)}
.gk-root .st-dlg h3{margin:0;padding:8px 14px;border-bottom:1px solid var(--c-line);font-size:14px;display:flex;justify-content:space-between;align-items:center}
.gk-root .st-dlg iframe{flex:1;border:0;width:100%}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
.gk-root .ad-dd{position:absolute;inset-inline:0;top:100%;z-index:30;background:#fff;border:1px solid #c9d2e0;box-shadow:0 8px 24px rgba(0,0,0,.15);max-height:240px;overflow:auto}
.gk-root .ad-dd button{display:flex;width:100%;gap:8px;align-items:center;border:0;background:#fff;padding:5px 10px;text-align:start;font:inherit;font-size:12.5px;cursor:pointer;border-bottom:1px solid #f0f1f5}.gk-root .ad-dd button.hi,.gk-root .ad-dd button:hover{background:#f3f0fc}
.gk-root .ad-dd .s{display:block;color:var(--c-muted);font-size:11.5px;font-family:'IBM Plex Mono',monospace}.gk-root .ad-dd .none{padding:10px;text-align:center;color:var(--c-muted)}
.gk-root .ad-chip{display:inline-flex;align-items:center;gap:6px;background:#f3f0fc;border:1px solid #d9d0f5;padding:2px 8px;margin:0 0 4px 6px;font-size:12.5px}.gk-root .ad-chip button{border:0;background:none;cursor:pointer;color:#7a6aa8}
</style>
@endpush

@section('title', 'ورقة جرد '.$stocktake->stocktake_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('stocktakes.index') }}" class="cmp-bar__page">جرد المخزون</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ $stocktake->stocktake_no }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">ورقة جرد</span> <span class="wh-chip c-{{ $stocktake->status }}">{{ $lbl[$stocktake->status] ?? $stocktake->status }}</span> <span class="lst-count">{{ $stocktake->warehouse->name }} · <span dir="ltr" class="mono">{{ $stocktake->stocktake_date->format("Y-m-d") }}</span></span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <a class="ui-btn ui-btn--plain fsa-act lst-b" href="{{ route('stocktakes.index') }}">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a>
          @if (current_employee_can_route('stocktakes.print'))<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrint">معاينة وطباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>@endif
          @if (current_employee_can_route('stocktakes.export'))<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bXls" href="{{ route('stocktakes.export', ['stocktake' => $stocktake] + array_filter($filters)) }}">تصدير Excel</a>@endif
          @if ($canAdd)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bAdd">إضافة قطع <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
          @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bCancel">إلغاء الجرد</button>@endif
          @if ($canPost)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bPost">ترحيل الجرد <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="st">
  <form class="st-flt" method="GET" action="{{ route('stocktakes.show', $stocktake) }}">
    <div><label for="f-q">بحث</label><input id="f-q" class="q" name="q" value="{{ $filters['q'] }}" placeholder="كود / اسم / موديل / رقم إضافي" autocomplete="off"></div>
    <div><label for="f-c">التصنيف</label><select id="f-c" name="category_id"><option value="">الكل</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected((string) $filters['category_id'] === (string) $cat->id)>{{ $cat->name }}</option>@endforeach</select></div>
    <div><label for="f-k">العيار</label><select id="f-k" name="karat"><option value="">الكل</option>@foreach ($karats as $k)<option value="{{ $k }}" @selected((string) $filters['karat'] === (string) $k)>{{ $k }}</option>@endforeach</select></div>
    <div><button class="ui-btn ui-btn--primary" type="submit">تصفية</button> <a class="ui-btn ui-btn--plain" href="{{ route('stocktakes.show', $stocktake) }}">مسح</a></div>
  </form>

  @if ($canAdd)
    <div class="st-add" id="addBox" hidden data-url="{{ route('stocktakes.pickable-items') }}" data-wh="{{ $stocktake->warehouse_id }}" data-excl="{{ $stocktake->lines->pluck('jewelry_item_id')->values()->implode(',') }}">
      <b style="color:#5b3fc4;font-size:13px">إضافة قطعة وُجدت أثناء الجرد</b>
      <div style="position:relative;margin-top:6px"><input type="text" id="adSearch" autocomplete="off" placeholder="اكتب كود القطعة أو الموديل أو الرقم الإضافي أو الوزن…" style="width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px"><div id="adDd" class="ad-dd" hidden></div></div>
      <form method="POST" action="{{ route('stocktakes.add-lines', $stocktake) }}" id="adForm" hidden style="margin-top:8px">@csrf<div id="adList"></div><button type="submit" class="ui-btn ui-btn--primary" style="margin-top:6px">إضافة <span id="adN">0</span> قطعة للجرد</button></form>
      <div id="adNote" style="margin-top:6px;font-size:12px;color:var(--c-muted)">اكتب بالمربع أعلاه للبحث عن قطعة متوفرة بنفس المستودع وإضافتها للجرد.</div>
    </div>
  @endif

  <div class="st-card">
    <table class="ui-table lst-grid">
      <thead><tr><th class="w">القطعة</th><th>الكود</th><th>الموديل / الإضافي</th><th>المتغيرات</th><th>العيار</th><th class="is-end">الوزن (جم)</th></tr></thead>
      <tbody>
      @forelse ($lines as $line)
        @php $item = $line->item; $image = $item->images->first(); @endphp
        <tr>
          <td class="w">@if ($image)<img class="st-th" src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="">@else<span class="st-th" style="display:inline-block"></span>@endif{{ $item->name ?: optional($item->category)->name }}</td>
          <td><span class="st-code">{{ $item->item_code }}</span></td>
          <td>{{ implode(' / ', array_filter([$item->model_number, $item->extra_number])) ?: '—' }}</td>
          <td>@forelse ($item->variantValues as $vv)@if (optional($vv->definition)->name)<span class="st-chip">{{ $vv->definition->name }}: {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}</span>@endif @empty<span class="lst-dim">—</span>@endforelse</td>
          <td class="mono">{{ $item->karat ?: '—' }}</td>
          <td class="is-end mono">{{ $item->weight_g ? number_format((float) $item->weight_g, 3) : '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:36px" class="lst-dim">{{ $totalLines ? 'لا توجد قطع مطابقة للتصفية.' : 'لا توجد قطع مضافة لهذا الجرد بعد.' }}</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="st-foot"><span>{{ $lines->count() }} من {{ $totalLines }} قطعة</span><span class="sp"></span>@if ($stocktake->notes)<span class="lst-dim">ملاحظات: {{ $stocktake->notes }}</span>@endif @if ($stocktake->posted_at)<span class="lst-dim">رُحِّل {{ $stocktake->posted_at->format('Y-m-d H:i') }}</span>@endif</div>
</div></div>

<div class="st-dlg" id="dlgPrint" hidden><div><h3><span>معاينة الطباعة</span><button type="button" class="ui-btn ui-btn--plain ui-btn--sm" data-close>إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></h3><iframe id="pf" title="معاينة الطباعة"></iframe></div></div>
<form method="POST" id="fPost" action="{{ route('stocktakes.post', $stocktake) }}" hidden>@csrf @method('PATCH')</form>
<form method="POST" id="fCancel" action="{{ route('stocktakes.cancel', $stocktake) }}" hidden>@csrf @method('PATCH')</form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
  <span><kbd dir="ltr">Ctrl+P</kbd> معاينة وطباعة</span>
  @if ($canAdd)<span><kbd dir="ltr">Ins</kbd> إضافة قطع</span>@endif
  @if ($canPost)<span><kbd dir="ltr">Ctrl+Enter</kbd> ترحيل</span>@endif
@endsection

@push('v2_scripts')
<script>
(function () {
  var box = document.getElementById('addBox'); if (!box) return;
  var inp = document.getElementById('adSearch'), dd = document.getElementById('adDd'), form = document.getElementById('adForm'), list = document.getElementById('adList');
  var excl = (box.dataset.excl || '').split(',').filter(Boolean).map(Number), pool = null, staged = {}, hits = [], hi = -1;
  function esc(v) { var d = document.createElement('div'); d.textContent = v == null ? '' : String(v); return d.innerHTML; }
  function load(cb) {
    if (pool) return cb();
    var u = new URL(box.dataset.url, location.origin); u.searchParams.set('warehouse_id', box.dataset.wh);
    fetch(u, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) { pool = d.items || []; cb(); }).catch(function () { pool = []; document.getElementById('adNote').textContent = 'تعذّر تحميل القطع، حاول مرة أخرى.'; });
  }
  function close() { dd.hidden = true; hits = []; hi = -1; }
  function paint() { Array.prototype.forEach.call(dd.children, function (el, n) { el.classList.toggle('hi', n === hi); }); }
  function open() {
    var t = inp.value.trim().toLowerCase(); if (!t) { close(); return; }
    load(function () {
      hits = pool.filter(function (i) { return excl.indexOf(i.id) < 0 && !staged[i.id] && [i.item_code, i.extra_number, i.model_number, i.name, i.weight_g].some(function (v) { return String(v == null ? '' : v).toLowerCase().indexOf(t) !== -1; }); }).slice(0, 8);
      hi = hits.length ? 0 : -1;
      dd.innerHTML = hits.length ? hits.map(function (i, n) { return '<button type="button" data-n="' + n + '"><span style="flex:1"><b>' + esc(i.name || '—') + '</b><span class="s">' + esc(i.item_code) + (i.model_number ? ' • ' + esc(i.model_number) : '') + '</span></span><span>' + esc(i.weight_g ? i.weight_g + ' جم' : '') + '</span></button>'; }).join('') : '<div class="none">لا توجد نتائج مطابقة</div>';
      dd.hidden = false; paint();
    });
  }
  function render() {
    var ids = Object.keys(staged);
    list.innerHTML = ids.map(function (id) { var i = staged[id]; return '<span class="ad-chip"><input type="hidden" name="item_ids[]" value="' + i.id + '">' + esc(i.item_code) + ' — ' + esc(i.name || '') + '<button type="button" data-rm="' + i.id + '">&#10005;</button></span>'; }).join('');
    document.getElementById('adN').textContent = ids.length; form.hidden = !ids.length; document.getElementById('adNote').hidden = !!ids.length;
  }
  function pick(i) { staged[i.id] = i; inp.value = ''; close(); render(); inp.focus(); }
  inp.addEventListener('input', open);
  dd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-n]'); if (b) { e.preventDefault(); pick(hits[+b.dataset.n]); } });
  list.addEventListener('click', function (e) { var b = e.target.closest('[data-rm]'); if (b) { delete staged[b.dataset.rm]; render(); } });
  inp.addEventListener('keydown', function (e) {
    var o = !dd.hidden && hits.length;
    if (e.key === 'ArrowDown' && o) { e.preventDefault(); hi = (hi + 1) % hits.length; paint(); }
    else if (e.key === 'ArrowUp' && o) { e.preventDefault(); hi = (hi - 1 + hits.length) % hits.length; paint(); }
    else if (e.key === 'Enter') { e.preventDefault(); if (o && hi >= 0) pick(hits[hi]); }
    else if (e.key === 'Escape' && !dd.hidden) { e.stopPropagation(); close(); }
  });
  document.addEventListener('click', function (e) { if (!dd.contains(e.target) && e.target !== inp) close(); });
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif
  var dlg = $('#dlgPrint'), PRINT = @json($printUrl);
  function openPrint() { if (!$('#bPrint')) return; $('#pf').src = PRINT + (PRINT.indexOf('?') === -1 ? '?' : '&') + 'embed=1'; dlg.hidden = false; }
  function closePrint() { dlg.hidden = true; $('#pf').removeAttribute('src'); }
  if ($('#bPrint')) $('#bPrint').addEventListener('click', openPrint);
  dlg.querySelector('[data-close]').addEventListener('click', closePrint);
  window.addEventListener('message', function (e) { if (e.origin === location.origin && e.data === 'close-stocktake-print') closePrint(); });
  function ask(msg, title, ok, form) { GkUi.confirm(msg, { title: title, ok: ok, tone: 'warn' }).then(function (y) { if (y) $(form).submit(); }); }
  function post() { if ($('#bPost')) ask('سيُرحَّل الجرد ولا يمكن تعديله بعد ذلك. متابعة؟', 'ترحيل الجرد', 'ترحيل', '#fPost'); }
  if ($('#bPost')) $('#bPost').addEventListener('click', post);
  if ($('#bCancel')) $('#bCancel').addEventListener('click', function () { GkUi.confirm('إلغاء هذا الجرد؟', { title: 'إلغاء الجرد', ok: 'إلغاء الجرد', tone: 'danger' }).then(function (y) { if (y) $('#fCancel').submit(); }); });
  function toggleAdd() { var b = $('#addBox'); if (b) { b.hidden = !b.hidden; if (!b.hidden) { var i = b.querySelector('input'); if (i) i.focus(); } } }
  if ($('#bAdd')) $('#bAdd').addEventListener('click', toggleAdd);
  document.addEventListener('keydown', function (e) {
    if (!dlg.hidden) { if (e.key === 'Escape') closePrint(); return; }
    if (GkUi.dialogOpen()) return;
    var t = e.target, typing = t && t.matches && t.matches('input,textarea,select');
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p' && $('#bPrint')) { e.preventDefault(); openPrint(); }
    else if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && $('#bPost')) { e.preventDefault(); post(); }
    else if (e.key === 'Escape' && !typing) { location.href = @json(route('stocktakes.index')); }
    else if (e.key === 'Insert' && !typing && $('#bAdd')) { e.preventDefault(); toggleAdd(); }
  });
});
</script>
@endpush
