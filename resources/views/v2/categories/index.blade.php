{{-- V2 · التصنيفات (جدول كثيف + لوحة الصف المحدد + نافذة إضافة/تعديل). تُقدَّم تلقائيًا لمستخدمي V2. المتغيرات: $categories --}}
@extends('v2.layouts.gk')

@php
    $canStore = current_employee_can_route('categories.store');
    $canUpdate = current_employee_can_route('categories.update');
    $canDestroy = current_employee_can_route('categories.destroy');
    $ns = current_workspace_is_no_stock();
    $rowsJson = $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'code' => $c->code_prefix, 'mode' => $c->tracking_mode, 'karat' => $c->karat, 'active' => (bool) $c->is_active, 'items' => $c->jewelry_items_count, 'cnt' => $ns ? (int) $c->sold_lines_count : (int) $c->jewelry_items_count, 'sort' => $c->sort_order])->values();
@endphp

@push('head')
<style>
.gk-root .wh{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .wh-card{min-height:260px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;overflow:auto}
.gk-root .wh-card table{width:100%;border-collapse:collapse}.gk-root .wh-card th,.gk-root .wh-card td{white-space:nowrap}.gk-root .wh-card td.w,.gk-root .wh-card th.w{width:100%;white-space:normal}
.gk-root .wh-card td{height:27px}.gk-root .wh-card tbody tr{cursor:default}.gk-root .wh-card tr.cur td{background:#d9e8ff!important}
.gk-root .wh-code{font-family:'IBM Plex Mono',monospace;font-weight:700}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#e8eefc;color:#3556b0}.gk-root .wh-chip.o{background:#fff3e0;color:#b54708}.gk-root .wh-chip.ok{background:#e7f6ee;color:#1b7a43}.gk-root .wh-chip.off{background:#f1f3f6;color:#64748b}
.gk-root .wh-foot{display:flex;gap:14px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px;font-size:12.5px}.gk-root .wh-foot .sp{flex:1}
.gk-root .wh-info{margin:8px 10px 10px;background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #5b3fc4;padding:7px 12px;font-size:12.5px;min-height:34px}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .wh-dlg{position:fixed;inset:0;z-index:70;background:var(--c-scrim,rgba(0,0,0,.35));display:grid;place-items:center}.gk-root .wh-dlg[hidden]{display:none}
.gk-root .wh-dlg>form{background:#fff;border-radius:6px;width:min(94%,480px);max-height:90vh;overflow:auto;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .wh-dlg h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px;color:#5b3fc4;background:#f3f0fc}
.gk-root .wh-dlg .b{padding:12px 16px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}.gk-root .wh-dlg .b label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .wh-dlg .b input[type=text],.gk-root .wh-dlg .b input[type=number],.gk-root .wh-dlg .b select{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px}
.gk-root .wh-dlg .b .full{grid-column:1/-1}.gk-root .wh-dlg .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', 'التصنيفات')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    @if (! current_workspace_is_no_stock() && current_employee_can_route('items.index'))<a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>@endif
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('categories.index') }}" class="cmp-bar__page" aria-current="page">التصنيفات</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">التصنيفات</span> <span class="lst-count" style="display:inline-flex;align-items:baseline;gap:6px;margin-inline-start:10px;padding:1px 10px;border-radius:10px;background:#eef2fb"><b class="mono" style="margin:0">{{ $categories->count() }}</b><span>تصنيف</span></span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen" title="فتح ملف التصنيف المحدد (Enter أو نقر مزدوج)">ملف التصنيف <kbd class="dv-k" dir="ltr">Enter</kbd></button>
          @if ($canUpdate)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit" title="تعديل التصنيف المحدد">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canDestroy)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bDel" title="حذف التصنيف المحدد">حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canStore)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>تصنيف جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="wh-card">
    <table class="ui-table lst-grid" id="t">
      <thead><tr><th>بادئة الكود</th><th class="w">اسم التصنيف</th><th>نوع التتبّع</th><th>العيار</th><th class="is-end">{{ $ns ? 'عدد القطع المباعة' : 'عدد القطع' }}</th><th>الحالة</th></tr></thead>
      <tbody id="tb">
      @forelse ($categories as $c)
        <tr data-id="{{ $c->id }}">
          <td><a class="lst-no mono" href="{{ route('categories.show', $c) }}" tabindex="-1">{{ $c->code_prefix }}</a></td>
          <td class="w">{{ $c->name }}</td>
          <td><span class="wh-chip {{ $c->tracking_mode === 'weight_pool' ? 'o' : '' }}">{{ $c->tracking_mode === 'weight_pool' ? 'ذهب بالوزن' : 'قطعة مفردة' }}</span></td>
          <td class="mono">{{ $c->karat ?: '—' }}</td>
          <td class="is-end mono">{{ number_format($ns ? $c->sold_lines_count : $c->jewelry_items_count) }}</td>
          <td><span class="wh-chip {{ $c->is_active ? 'ok' : 'off' }}">{{ $c->is_active ? 'مفعّل' : 'متوقف' }}</span></td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:40px" class="lst-dim">لا توجد تصنيفات بعد.@if ($canStore) اضغط «تصنيف جديد» لإضافة أول تصنيف.@endif</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="wh-foot"><span>{{ $categories->count() }} تصنيف · {{ $categories->where('is_active', true)->count() }} مفعّل</span><span class="sp"></span><span>{{ $ns ? 'إجمالي القطع المباعة' : 'إجمالي القطع' }} <b class="mono">{{ number_format($ns ? $categories->sum('sold_lines_count') : $categories->sum('jewelry_items_count')) }}</b></span></div>
  <div class="wh-info" id="info"><b>اختر تصنيفًا من القائمة</b><br><span class="lst-dim">تظهر هنا تفاصيله وإجراءاته.</span></div>
</div></div>

<div class="wh-dlg" id="dlg" hidden>
  <form method="POST" action="{{ route('categories.store') }}" id="fW" novalidate>@csrf
    <span id="mth"></span>
    <h3 id="dT">تصنيف جديد</h3>
    <div class="b">
      <div class="full"><label>الاسم <b style="color:#c4293a">*</b></label><input type="text" name="name" id="c-name" maxlength="100" placeholder="مثال: خاتم" required></div>
      <div><label>بادئة الكود (حروف إنجليزية) <b style="color:#c4293a">*</b></label><input type="text" name="code_prefix" id="c-code" maxlength="10" placeholder="مثال: RG" dir="ltr" style="text-transform:uppercase" required></div>
      @if (current_workspace_is_no_stock())<input type="hidden" name="tracking_mode" id="c-mode" value="weight_pool">@else<div><label>نوع التتبّع</label><select name="tracking_mode" id="c-mode"><option value="serialized">قطعة مفردة</option><option value="weight_pool">ذهب بالوزن</option></select></div>@endif
      <div id="c-karatw" hidden><label>العيار <b style="color:#c4293a">*</b></label><select name="karat" id="c-karat"><option value="">اختر العيار</option>@foreach ([18, 21, 22, 23, 24] as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select></div>
      <div class="full" id="c-actw" hidden><input type="hidden" name="is_active" value="0"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" id="c-act" style="width:auto;height:auto"> التصنيف مفعّل</label></div>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit" id="c-save">حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-close id="c-close">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@include('v2.partials._quick-dialog-nav', ['dlg' => 'dlg', 'save' => 'c-save', 'close' => 'c-close'])
<form method="POST" id="fDel" action="#" hidden>@csrf @method('DELETE')</form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين التصنيفات</span>
  <span><kbd dir="ltr">Enter</kbd> ملف التصنيف</span>
  @if ($canStore)<span><kbd dir="ltr">Ins</kbd> تصنيف جديد</span>@endif
  @if ($canUpdate)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canDestroy)<span><kbd dir="ltr">Del</kbd> حذف</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif
  var DATA = @json($rowsJson), BASE = @json(url('/categories')), OLD = @json(old()), OLD_ID = @json(old('_cid'));
  var rows = $$('#tb tr[data-id]'), cur = null, byId = {}; DATA.forEach(function (d) { byId[d.id] = d; });
  function dat() { return cur ? byId[cur.dataset.id] : null; }
  function select(r) {
    rows.forEach(function (x) { x.classList.remove('cur'); }); cur = r; if (!r) return; r.classList.add('cur'); r.scrollIntoView({ block: 'nearest' });
    var d = dat();
    $('#info').innerHTML = '<b>' + d.code + ' — ' + String(d.name).replace(/</g, '&lt;') + '</b> <span class="lst-dim">· ' + d.cnt + (@json($ns) ? ' قطعة مباعة' : ' قطعة') + ' · ' + (d.mode === 'weight_pool' ? 'ذهب بالوزن عيار ' + d.karat : 'قطع مفردة') + (d.active ? '' : ' · متوقف') + '</span>' + (d.items > 0 ? '<br><span class="lst-dim">مرتبط بقطع مخزون: لا يمكن حذفه.</span>' : '');
    ['#bOpen', '#bEdit', '#bDel'].forEach(function (q) { var b = $(q); if (b) { b.classList.remove('lst-dis'); b.removeAttribute('aria-disabled'); } });
  }
  rows.forEach(function (r) { r.addEventListener('click', function () { select(r); }); r.addEventListener('dblclick', function () { select(r); openFile(); }); });
  var dlg = $('#dlg'), form = $('#fW');
  function syncMode() { $('#c-karatw').hidden = $('#c-mode').value !== 'weight_pool'; }
  $('#c-mode').addEventListener('change', syncMode);
  function fill(d, old) {
    function g(k, dk) { return old && old[k] !== undefined && old[k] !== null ? old[k] : (d ? d[dk || k] : ''); }
    $('#c-name').value = g('name') || ''; $('#c-code').value = g('code_prefix', 'code') || ''; $('#c-mode').value = @json(current_workspace_is_no_stock()) ? 'weight_pool' : (g('tracking_mode', 'mode') || 'serialized'); var kv = String(g('karat') || ''); if (kv && ![].some.call($('#c-karat').options, function (o) { return o.value === kv; })) { var ko = document.createElement('option'); ko.value = kv; ko.textContent = kv; $('#c-karat').appendChild(ko); } $('#c-karat').value = kv;
    $('#c-act').checked = d ? (old ? !!old.is_active && old.is_active !== '0' : d.active) : true; $('#c-actw').hidden = !d; syncMode();
  }
  function open() { dlg.hidden = false; $('#c-name').focus(); }
  function close() { dlg.hidden = true; }
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', close); });
  dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) close(); });
  function add(old) { form.action = @json(route('categories.store')); $('#mth').innerHTML = ''; $('#dT').textContent = 'تصنيف جديد'; fill(null, old || null); open(); }
  function edit(id, old) {
    var d = id ? byId[id] : dat(); if (!d) { GkUi.toast('اختر تصنيفًا أولًا', 1800); return; }
    form.action = BASE + '/' + d.id; $('#mth').innerHTML = '<input type="hidden" name="_method" value="PUT"><input type="hidden" name="_cid" value="' + d.id + '">';
    $('#dT').textContent = 'تعديل تصنيف — ' + d.code; fill(d, old); open();
  }
  function del() {
    var d = dat(); if (!d) { GkUi.toast('اختر تصنيفًا أولًا', 1800); return; }
    if (d.items > 0) { GkUi.toast('لا يمكن حذف تصنيف مرتبط بقطع مخزون', 2600); return; }
    GkUi.confirm('هل تريد حذف التصنيف «' + d.name + '»؟', { title: 'حذف التصنيف', tone: 'danger', ok: 'حذف' }).then(function (ok) { if (ok) { var f = $('#fDel'); f.action = BASE + '/' + d.id; f.submit(); } });
  }
  function openFile() { var d = dat(); if (!d) { GkUi.toast('اختر تصنيفًا أولًا', 1800); return; } location.href = BASE + '/' + d.id; }
  var bo = $('#bOpen'); if (bo) bo.addEventListener('click', openFile);
  var bn = $('#bNew'), be = $('#bEdit'), bd = $('#bDel');
  if (bn) bn.addEventListener('click', function () { add(); }); if (be) be.addEventListener('click', function () { edit(); }); if (bd) bd.addEventListener('click', del);
  form.addEventListener('submit', function (e) {
    if (!$('#c-name').value.trim() || !$('#c-code').value.trim()) { e.preventDefault(); GkUi.toast('الاسم وبادئة الكود مطلوبان', 2400); return; }
    if ($('#c-mode').value === 'weight_pool' && !$('#c-karat').value) { e.preventDefault(); GkUi.toast('العيار مطلوب لذهب الوزن', 2400); }
  });
  document.addEventListener('keydown', function (e) {
    if (!dlg.hidden) { if (e.key === 'Escape') close(); else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); form.requestSubmit(); } return; }
    if (GkUi.dialogOpen()) return;
    var t = e.target; if (t && t.matches && t.matches('input,textarea,select')) return;
    var i = rows.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(rows[Math.min(rows.length - 1, i + 1)]); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); select(rows[Math.max(0, i - 1)]); }
    else if (e.key === 'Enter' && cur && !(t && t.closest && t.closest('button,a'))) { e.preventDefault(); openFile(); }
    else if (e.key === 'Insert' && bn) { e.preventDefault(); add(); }
    else if (e.key === 'F3' && be) { e.preventDefault(); edit(); }
    else if (e.key === 'Delete' && bd) { e.preventDefault(); del(); }
  });
  if (OLD_ID && byId[OLD_ID]) { select(rows.filter(function (r) { return r.dataset.id == OLD_ID; })[0]); edit(OLD_ID, OLD); }
  else if (@json($errors->any())) { add(OLD); }
});
</script>
@endpush
