@extends('v2.layouts.gk')
{{-- V2 · سند نقل قطع للمعرض. $exhibition $source(inventory|external) $nextNumber $suppliers $categories --}}
@include('v2.partials._xf')
@php $isInv = $source === 'inventory'; $pageTitle = ($isInv ? 'سند نقل من المخزون' : 'سند نقل قطع خارجية').' — '.$exhibition->name; @endphp
@section('title', $pageTitle)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.vouchers.index', $exhibition) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="voucher-form" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ سند النقل <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['السندات', route('exhibitions.vouchers.index', $exhibition)], [$isInv ? 'نقل من المخزون' : 'نقل قطع خارجية']], 'acts' => $acts])
@endsection
@section('gk_main')
@push('head')<style>.gk-root .tv-t input,.gk-root .tv-t select{height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;font-size:12.5px;padding:0 4px;min-width:60px;width:100%}.gk-root .tv-t td{padding:3px 4px}.gk-root .tv-pop{position:absolute;z-index:20;background:#fff;border:1px solid #c9d2e0;border-radius:4px;box-shadow:0 8px 24px rgba(0,0,0,.15);max-height:260px;overflow:auto;min-width:320px}.gk-root .tv-pop button{display:flex;width:100%;gap:8px;justify-content:space-between;padding:5px 10px;border:0;background:none;font:inherit;font-size:13px;cursor:pointer;text-align:start}.gk-root .tv-pop button:hover{background:#f0f6ff}.gk-root .tv-sum{display:flex;gap:18px;flex-wrap:wrap;font-size:13px}.gk-root .tv-sum b{font-family:var(--font-mono,monospace)}</style>@endpush
<div class="cmp-sub xf-page" id="page">
  @if (session('error') || $errors->any())<div class="xf-err">{{ session('error') ?: $errors->first() }}</div>@endif
  <form id="voucher-form" method="POST" action="{{ route('exhibitions.vouchers.transfer.store', $exhibition) }}" enctype="multipart/form-data" style="display:contents">@csrf
    <input type="hidden" name="source_kind" value="{{ $source }}">
    <section class="xf-card"><h2>بيانات السند</h2><div class="xf-g">
      <div class="xf-f"><label>رقم السند</label><input type="text" value="{{ $nextNumber }}" disabled></div>
      <div class="xf-f"><label>التاريخ <b>*</b></label><input type="text" class="xd" name="voucher_date" required inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', old('voucher_date', now()->toDateString())) }}"></div>
      @if (! $isInv)<div class="xf-f"><label>أصل القطع <b>*</b></label><select name="origin"><option value="exhibition" @selected(old('origin', 'exhibition') === 'exhibition')>استُلمت بالمعرض</option><option value="saudi" @selected(old('origin') === 'saudi')>من السعودية</option></select><span class="xf-h">«من السعودية»: قطع أخذتها معك للمعرض وتُحسب بأرقام الشحنة.</span></div>@endif
      @if ($isInv)<div class="xf-f"><label>القيمة المصرّحة لقطع المخزون</label><select name="declared_mode" id="dm"><option value="keep">بدون قيمة مصرّحة</option><option value="match_price">تساوي سعر المعرض</option><option value="percent_of_price">نسبة من سعر المعرض</option></select><input type="text" inputmode="decimal" name="declared_percent" id="dp" value="100" placeholder="النسبة %" hidden></div>@endif
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div></div></section>
    @if ($isInv)
    <section class="xf-card"><h2>قطع من المخزون الرئيسي</h2><p class="xf-h">ابحث بالكود أو الاسم وسعّر كل قطعة (إلزامي).</p>
      <div style="position:relative;display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:6px 0"><input type="search" id="isr" placeholder="ابحث عن قطعة متوفرة…" autocomplete="off" style="height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 8px;min-width:300px"><div class="tv-pop" id="ipop" hidden style="top:32px;inset-inline-start:0"></div>
        <span class="xf-h">استيراد Excel: <a href="{{ route('exhibitions.vouchers.inventory-import.template', $exhibition) }}">النموذج</a></span><input type="file" id="iimp" accept=".xlsx,.xls" style="width:auto"><span class="xf-h" id="iimpS"></span></div>
      <div id="iimpE" class="xf-err" hidden></div>
      <table class="xf-t tv-t"><thead><tr><th></th><th>الكود</th><th>الاسم</th><th>العيار</th><th>الوزن</th><th>التكلفة</th><th>سعر المعرض</th></tr></thead><tbody id="ibody"></tbody></table><p class="xf-h" id="iempty">لم تُضف قطع بعد.</p></section>
    @else
    <section class="xf-card"><h2>قطع خارجية</h2><p class="xf-h">قطع من موردي المعرض غير موجودة بمخزونك.</p>
      <div style="display:flex;gap:8px;margin:6px 0"><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="addS">+ مورد جديد</button><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="impBtn">استيراد من Excel</button><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="addE">+ إضافة قطعة خارجية</button></div>
      <div id="eimpBox" hidden class="xf-card" style="margin:6px 0"><p class="xf-h">في كل سطر: الصنف، اسم القطعة، اسم المورد (مسجّل بالمعرض)، سعر البيع. <a href="{{ route('exhibitions.products.import.template', $exhibition) }}">تحميل النموذج</a></p><input type="file" id="eimp" accept=".xlsx,.xls" style="width:auto"> <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="eimpGo">رفع وإضافة</button> <span class="xf-h" id="eimpS"></span><div id="eimpE" class="xf-err" hidden></div></div>
      <div style="overflow:auto"><table class="xf-t tv-t" style="min-width:1200px"><thead><tr><th>المورد</th><th>الصنف</th><th>الاسم</th><th>العيار</th><th>الوزن</th><th>ألماس</th><th>ملون</th><th>كبير</th><th>التكلفة</th><th>سعر المعرض</th><th>القيمة المصرّحة</th><th>صور</th><th></th></tr></thead><tbody id="ebody"></tbody></table></div><p class="xf-h" id="eempty">لا توجد قطع خارجية مضافة.</p></section>
    @endif
    <section class="xf-card"><h2>ملخص السند</h2><div class="tv-sum"><span>عدد القطع <b id="s-count">0</b></span><span>الوزن (جم) <b id="s-weight">0.000</b></span><span>التكلفة <b id="s-cost">0.00</b></span><span>سعر المعرض <b id="s-price">0.00</b></span><span>الربح المتوقع <b id="s-profit">0.00</b></span></div><p class="xf-h" id="s-warn" hidden style="color:#b45309">تنبيه: توجد قطع سعرها أقل من تكلفتها.</p><p class="xf-h">الحفظ ينقل القطع فعليًا للمعرض. أي خطأ بأي قطعة يلغي السند كله.</p></section>
  </form>
</div>
@if (! $isInv)
<template id="etpl"><tr data-ext-row>
  <td><select data-f="exhibition_supplier_id" required><option value="">اختر المورد</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></td>
  <td><select data-f="category_id" required><option value="">الصنف</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></td>
  <td><input data-f="name" required maxlength="150" style="min-width:140px"><input type="hidden" data-f="extra_number"><input type="hidden" data-f="model_number"></td>
  <td><input data-f="karat" maxlength="30"></td><td><input data-f="weight_g" inputmode="decimal"></td><td><input data-f="diamond_weight" inputmode="decimal"></td><td><input data-f="colored_stone_weight" inputmode="decimal"></td><td><input data-f="large_stone_weight" inputmode="decimal"></td>
  <td><input data-f="cost_price" inputmode="decimal" value="0"></td><td><input data-f="exhibition_price" inputmode="decimal" required></td><td><input data-f="declared_value" inputmode="decimal"></td>
  <td><input data-f="images" type="file" accept="image/*" multiple style="min-width:120px"><input type="hidden" data-f="quantity" value="1"></td><td><button type="button" class="ui-btn ui-btn--plain" data-remove style="height:26px">×</button></td></tr></template>
@endif
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, f = $('#voucher-form'), csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var isInv = {{ $isInv ? 'true' : 'false' }}, ib = $('#ibody'), eb = $('#ebody'), imported = {};
  function num(v) { return parseFloat(String(v == null ? '' : v).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; }).replace(/,/g, '')) || 0; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function recalc() {
    var c = 0, w = 0, k = 0, p = 0, warn = false;
    if (ib) ib.querySelectorAll('tr').forEach(function (tr) { var pi = tr.querySelector('[data-unit-price]'), pp = num(pi.value), cc = num(tr.dataset.cost); c++; w += num(tr.dataset.weight); k += cc; p += pp; if (pp < cc) warn = true; });
    if (eb) eb.querySelectorAll('[data-ext-row]').forEach(function (tr) { var g = function (n) { return tr.querySelector('[data-f="' + n + '"]'); }, pp = num(g('exhibition_price').value), cc = num(g('cost_price').value); c++; w += num(g('weight_g').value); k += cc; p += pp; if (pp < cc) warn = true; });
    $('#s-count').textContent = c; $('#s-weight').textContent = w.toFixed(3); $('#s-cost').textContent = k.toFixed(2); $('#s-price').textContent = p.toFixed(2); $('#s-profit').textContent = (p - k).toFixed(2); $('#s-warn').hidden = !warn;
    if ($('#iempty')) $('#iempty').hidden = c > 0; if ($('#eempty')) $('#eempty').hidden = c > 0;
  }
  if (isInv) {
    var added = {}, pop = $('#ipop'), sr = $('#isr'), timer;
    window.addItem = function (it) {
      if (added[it.id]) return; added[it.id] = 1;
      var tr = document.createElement('tr'); tr.dataset.cost = num(it.cost); tr.dataset.weight = num(it.weight_g); tr.dataset.id = it.id;
      tr.innerHTML = '<td><button type="button" class="ui-btn ui-btn--plain" data-rm style="height:26px">×</button><input type="hidden" name="lines[' + it.id + '][jewelry_item_id]" value="' + it.id + '"></td><td class="mono">' + esc(it.item_code) + '</td><td>' + esc(it.name) + '</td><td>' + esc(it.karat || '—') + '</td><td>' + esc(it.weight_g || '—') + '</td><td>' + num(it.cost).toFixed(2) + '</td><td><input type="text" inputmode="decimal" required name="lines[' + it.id + '][unit_price]" data-unit-price value="' + num(it.sell_price).toFixed(2) + '"></td>';
      ib.appendChild(tr); recalc();
    };
    ib.addEventListener('input', recalc);
    ib.addEventListener('click', function (e) { var b = e.target.closest('[data-rm]'); if (!b) return; var tr = b.closest('tr'); delete added[tr.dataset.id]; tr.remove(); recalc(); });
    sr.addEventListener('input', function () { clearTimeout(timer); var q = sr.value.trim(); if (!q) { pop.hidden = true; return; } timer = setTimeout(function () {
      fetch({{ Illuminate\Support\Js::from(route('items.search', ['status' => 'in_stock'])) }} + '&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (list) {
        pop.innerHTML = ''; (list || []).slice(0, 30).forEach(function (it) { var b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<span>' + esc(it.name) + ' <span class="mono">' + esc(it.item_code) + '</span></span><span>' + esc(it.karat || '') + ' ' + esc(it.weight_g || '') + '</span>'; b.onclick = function () { addItem(it); pop.hidden = true; sr.value = ''; sr.focus(); }; pop.appendChild(b); });
        if (!pop.children.length) pop.innerHTML = '<div class="xf-h" style="padding:8px">لا نتائج</div>'; pop.hidden = false; }); }, 250); });
    document.addEventListener('click', function (e) { if (!e.target.closest('#ipop') && e.target !== sr) pop.hidden = true; });
    $('#iimp').addEventListener('change', function () { var file = this.files[0], inp = this; if (!file) return; var fd = new FormData(); fd.append('excel_file', file); $('#iimpS').textContent = 'جاري قراءة الملف...'; $('#iimpE').hidden = true;
      fetch({{ Illuminate\Support\Js::from(route('exhibitions.vouchers.inventory-import.parse', $exhibition)) }}, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); }).then(function (res) {
        inp.value = ''; if (!res.ok) { $('#iimpS').textContent = ''; GkUi.toast((res.d && res.d.message) || 'تعذر قراءة الملف.', 3600); return; }
        var items = res.d.items || []; items.forEach(function (it) { if (it.declared_value != null) imported[it.id] = it.declared_value; addItem(it); }); $('#iimpS').textContent = 'أُضيفت ' + items.length + ' قطعة من ' + res.d.total_rows + ' سطر.';
        var errs = res.d.errors || []; if (errs.length) { $('#iimpE').innerHTML = errs.map(function (e) { return 'سطر ' + e.row + ': ' + esc(e.message); }).join('<br>'); $('#iimpE').hidden = false; } }).catch(function () { $('#iimpS').textContent = ''; GkUi.toast('تعذر رفع الملف.', 3600); }); });
    $('#dm').addEventListener('change', function () { $('#dp').hidden = this.value !== 'percent_of_price'; });
    f.addEventListener('submit', function () { f.querySelectorAll('[data-imp]').forEach(function (e) { e.remove(); }); ib.querySelectorAll('tr').forEach(function (tr) { var id = tr.dataset.id; if (imported[id] === undefined) return; var i = document.createElement('input'); i.type = 'hidden'; i.name = 'declared_values[' + id + ']'; i.value = imported[id]; i.dataset.imp = 1; f.appendChild(i); }); });
  } else {
    var tpl = $('#etpl');
    function reindex() { eb.querySelectorAll('[data-ext-row]').forEach(function (tr, i) { tr.querySelectorAll('[data-f]').forEach(function (el) { el.name = 'external_lines[' + i + '][' + el.dataset.f + ']' + (el.multiple ? '[]' : ''); }); }); recalc(); }
    function addRow(vals) { eb.appendChild(tpl.content.cloneNode(true)); var tr = eb.querySelector('[data-ext-row]:last-child'); Object.keys(vals || {}).forEach(function (k) { var el = tr.querySelector('[data-f="' + k + '"]'); if (el && vals[k] != null) el.value = vals[k]; }); reindex(); return tr; }
    $('#addE').onclick = function () { addRow(); }; eb.addEventListener('input', recalc);
    eb.addEventListener('click', function (e) { var b = e.target.closest('[data-remove]'); if (b) { b.closest('[data-ext-row]').remove(); reindex(); } });
    $('#impBtn').onclick = function () { $('#eimpBox').hidden = !$('#eimpBox').hidden; };
    $('#eimpGo').onclick = function () { var inp = $('#eimp'); if (!inp.files[0]) { $('#eimpS').textContent = 'اختر ملف Excel أولًا.'; return; } var fd = new FormData(); fd.append('excel_file', inp.files[0]); $('#eimpS').textContent = 'جاري قراءة الملف...'; $('#eimpE').hidden = true;
      fetch({{ Illuminate\Support\Js::from(route('exhibitions.vouchers.external-import.parse', $exhibition)) }}, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); }).then(function (res) {
        inp.value = ''; if (!res.ok) { $('#eimpS').textContent = ''; GkUi.toast((res.d && res.d.message) || 'تعذر قراءة الملف.', 3600); return; }
        var rows = res.d.rows || []; rows.forEach(addRow); $('#eimpS').textContent = 'أُضيفت ' + rows.length + ' قطعة من ' + res.d.total_rows + ' سطر.';
        var errs = res.d.errors || []; if (errs.length) { $('#eimpE').innerHTML = errs.map(function (e) { return 'سطر ' + e.row + ': ' + esc(e.message); }).join('<br>'); $('#eimpE').hidden = false; } }).catch(function () { $('#eimpS').textContent = ''; GkUi.toast('تعذر رفع الملف.', 3600); }); };
    $('#addS').onclick = function () { var name = window.prompt('اسم المورد الجديد'); if (!name || !name.trim()) return; var fd = new FormData(); fd.append('name', name.trim());
      fetch({{ Illuminate\Support\Js::from(route('exhibition-suppliers.store', $exhibition)) }}, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd }).then(function (r) { return r.json().then(function (d) { return { ok: r.status === 201, d: d }; }); }).then(function (res) {
        if (!res.ok) { GkUi.toast('تعذر إضافة المورد.', 3400); return; } var opt = '<option value="' + res.d.id + '">' + esc(res.d.name) + '</option>'; tpl.content.querySelector('[data-f="exhibition_supplier_id"]').insertAdjacentHTML('beforeend', opt); eb.querySelectorAll('[data-f="exhibition_supplier_id"]').forEach(function (s) { s.insertAdjacentHTML('beforeend', opt); }); }); };
  }
  f.addEventListener('submit', function (e) { if (!(isInv ? ib.children.length : eb.children.length)) { e.preventDefault(); GkUi.toast('أضف قطعة واحدة على الأقل للسند.', 3400); } });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = $('#bBack').href; });
  recalc();
});
</script>
@endpush
