@extends('v2.layouts.gk')
{{-- V2 · بيع بالمعرض (ترحيل فوري). $exhibition $cashAccounts $exhibitionCustomers --}}
@include('v2.partials._xf')
@php $ex = $exhibition; @endphp
@section('title', 'بيع بالمعرض — '.$ex->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $ex) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fS" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">ترحيل الفاتورة الآن <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['بيع جديد']], 'note' => 'ترحيل فوري', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if (session('error'))<div class="xf-err">{{ session('error') }}</div>@elseif ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fS" method="POST" action="{{ route('exhibitions.sales.store', $ex) }}" style="display:contents">@csrf
    <input type="hidden" name="customer_type" id="ct" value="{{ old('customer_type', 'walk_in') }}">
    <section class="xf-card"><h2>بيانات العميل</h2>
      <div style="display:flex;gap:6px;margin-bottom:8px">@foreach (['walk_in' => 'زبون نقدي', 'registered' => 'عميل مسجّل', 'exhibition' => 'عميل معرض'] as $k => $l)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" data-ct="{{ $k }}">{{ $l }}</button>@endforeach</div>
      <div class="xf-g">
        <div class="xf-f" data-cf="walk_in"><label>اسم الزبون <b>*</b></label><input type="text" name="walk_in_name" value="{{ old('walk_in_name') }}"></div>
        <div class="xf-f" data-cf="walk_in"><label>جوال الزبون</label><input type="text" name="walk_in_phone" value="{{ old('walk_in_phone') }}"></div>
        <div class="xf-f" data-cf="walk_in"><label>الصندوق المستلم <b>*</b></label><select name="cash_account_id"><option value="">اختر الصندوق…</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}" @selected((string) old('cash_account_id') === (string) $ca->id)>{{ $ca->name }}</option>@endforeach</select></div>
        <div class="xf-f" data-cf="registered" style="position:relative"><label>العميل <b>*</b></label><input type="text" id="cq" placeholder="ابحث بالاسم أو الرقم…" autocomplete="off"><input type="hidden" name="party_id" id="cid" value="{{ old('party_id') }}"><div id="cpop" class="ob-pop" hidden></div></div>
        <div class="xf-f" data-cf="exhibition"><label>عميل المعرض <b>*</b> <a href="#" id="addEc" style="font-weight:400">+ جديد</a></label><select name="exhibition_customer_id" id="ecs"><option value="">اختر…</option>@foreach ($exhibitionCustomers as $c)<option value="{{ $c->id }}" @selected((string) old('exhibition_customer_id') === (string) $c->id)>{{ $c->name }}{{ $c->phone ? ' — '.$c->phone : '' }}</option>@endforeach</select></div>
        <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" maxlength="2000">{{ old('notes') }}</textarea></div>
      </div></section>
    <section class="xf-card" style="position:relative"><h2>القطع المباعة</h2>
      <div class="xf-f" style="max-width:420px;position:relative"><input type="text" id="pq" placeholder="ابحث بكود القطعة أو اسمها ثم Enter…" autocomplete="off"><div id="ppop" class="ob-pop" hidden></div></div>
      <table class="xf-t" style="margin-top:8px"><thead><tr><th>القطعة</th><th class="e">المتاح</th><th class="e">الكمية</th><th class="e">سعر الوحدة</th><th class="e">الإجمالي</th><th style="width:30px"></th></tr></thead><tbody id="ptb"><tr id="pEmpty"><td colspan="6" style="text-align:center;color:#667;padding:12px">لم تُضف قطع بعد.</td></tr></tbody>
        <tfoot><tr><td colspan="2" style="font-weight:600">الإجمالي</td><td class="e mono" id="sCnt" style="font-weight:600">0</td><td></td><td class="e mono" id="sTot" style="font-weight:600">0.00</td><td></td></tr></tfoot></table>
      <p class="xf-h" style="margin-top:8px">فواتير المعرض تُرحَّل فورًا بلا مسودة وبلا أثر محاسبي.</p></section>
  </form>
</div>
<div class="vd" id="dlgEc" hidden><form onsubmit="return false"><h3>إضافة عميل معرض</h3><div class="b xf-g"><div class="xf-f"><label>الاسم <b>*</b></label><input type="text" id="ecn"></div><div class="xf-f"><label>جوال</label><input type="text" id="ecp" dir="ltr"></div><p id="ecerr" class="xf-h" style="color:#c4293a;grid-column:1/-1"></p></div><div class="a"><button class="ui-btn ui-btn--primary" type="button" id="ecok">حفظ العميل</button><button class="ui-btn ui-btn--plain" type="button" id="ecx">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> ترحيل</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('head')<style>.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,420px);box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .vd .b{padding:12px 16px}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}.ob-pop{position:absolute;inset-inline:0;top:100%;z-index:90;background:#fff;border:1px solid #c9d2e0;border-radius:3px;max-height:220px;overflow:auto;box-shadow:0 6px 18px rgba(0,0,0,.15);font-size:12.5px}.ob-pop div{padding:5px 8px;cursor:pointer}.ob-pop div:hover{background:#e7f3f2}.gk-root #ptb input{width:84px;height:24px;border:1px solid #c9d2e0;border-radius:3px;text-align:end;font:inherit;font-size:13px;padding:0 6px}</style>@endpush
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); }, n = 0, csrf = document.querySelector('meta[name="csrf-token"]');
  function ct(t) { $('#ct').value = t; $$('[data-ct]').forEach(function (b) { b.classList.toggle('ui-btn--primary', b.dataset.ct === t); b.classList.toggle('ui-btn--soft', b.dataset.ct !== t); }); $$('[data-cf]').forEach(function (e) { e.hidden = e.dataset.cf !== t; }); }
  $$('[data-ct]').forEach(function (b) { b.addEventListener('click', function () { ct(b.dataset.ct); }); }); ct($('#ct').value);
  function jget(u) { return fetch(u, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
  function box(inp, pop, url, label, pick) { var tm; inp.addEventListener('input', function () { clearTimeout(tm); var q = inp.value.trim(); if (!q) { pop.hidden = true; return; } tm = setTimeout(function () { jget(url + encodeURIComponent(q)).then(function (list) { pop.innerHTML = ''; list.forEach(function (it) { var d = document.createElement('div'); d.textContent = label(it); d.addEventListener('mousedown', function (e) { e.preventDefault(); pick(it); pop.hidden = true; }); pop.appendChild(d); }); if (!list.length) pop.innerHTML = '<div>لا نتائج</div>'; pop.hidden = false; }); }, 200); }); inp.addEventListener('blur', function () { setTimeout(function () { pop.hidden = true; }, 150); }); return function () { var f = pop.querySelector('div'); if (f && !pop.hidden) f.dispatchEvent(new MouseEvent('mousedown', { bubbles: true })); }; }
  box($('#cq'), $('#cpop'), @json(route('customers.search')).replace(/\/?$/, '') + '?q=', function (c) { return (c.number ? c.number + ' · ' : '') + c.name; }, function (c) { $('#cid').value = c.id; $('#cq').value = c.name; });
  $('#cq').addEventListener('input', function () { $('#cid').value = ''; });
  function recalc() { var t = 0, c = 0; $$('#ptb tr[data-p]').forEach(function (r) { var q = parseInt(r.querySelector('[data-q]').value, 10) || 0, p = parseFloat(r.querySelector('[data-u]').value) || 0; t += q * p; c += q; r.querySelector('[data-t]').textContent = (q * p).toFixed(2); }); $('#sCnt').textContent = c; $('#sTot').textContent = t.toFixed(2); $('#pEmpty').hidden = $$('#ptb tr[data-p]').length > 0; }
  function addP(it) { if ($('#ptb tr[data-id="' + it.id + '"]')) { $('#ptb tr[data-id="' + it.id + '"] [data-q]').focus(); return; } var i = n++, tr = document.createElement('tr'); tr.dataset.p = 1; tr.dataset.id = it.id;
    tr.innerHTML = '<td><b></b> <span class="mono" style="color:#889"></span><input type="hidden" name="lines[' + i + '][exhibition_product_id]" value="' + it.id + '"></td><td class="e mono">' + it.remaining_quantity + '</td><td class="e"><input type="text" class="xn" data-q name="lines[' + i + '][qty]" value="1"></td><td class="e"><input type="text" class="xn" data-u name="lines[' + i + '][unit_price]" value="' + (+it.sell_price || 0).toFixed(2) + '"></td><td class="e mono" data-t>0.00</td><td><button type="button" class="ui-btn ui-btn--plain" style="height:22px;padding:0 6px">×</button></td>';
    tr.querySelector('b').textContent = it.name; tr.querySelector('span').textContent = it.item_code + (it.karat ? ' · ' + it.karat : ''); tr.querySelector('[data-q]').dataset.max = it.remaining_quantity;
    tr.querySelectorAll('input[data-q],input[data-u]').forEach(function (x) { x.addEventListener('input', recalc); }); tr.querySelector('button').addEventListener('click', function () { tr.remove(); recalc(); });
    $('#ptb').appendChild(tr); recalc(); tr.querySelector('[data-q]').select(); $('#pq').value = ''; }
  var first = box($('#pq'), $('#ppop'), @json(route('exhibitions.sales.sellable-items', $ex)) + '?q=', function (p) { return p.item_code + ' — ' + p.name + ' (' + p.remaining_quantity + ')'; }, addP);
  $('#pq').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); first(); } });
  var f = $('#fS'); f.addEventListener('submit', function (e) { if (!$$('#ptb tr[data-p]').length) { e.preventDefault(); GkUi.toast('أضف قطعة واحدة على الأقل', 3000); return; } var bad = $$('#ptb [data-q]').some(function (q) { return (+q.value < 1) || (+q.value > +q.dataset.max); }); if (bad) { e.preventDefault(); GkUi.toast('كمية خارج المتاح', 3000); } });
  var dE = $('#dlgEc'); $('#addEc').addEventListener('click', function (e) { e.preventDefault(); $('#ecn').value = ''; $('#ecp').value = ''; $('#ecerr').textContent = ''; dE.hidden = false; $('#ecn').focus(); }); $('#ecx').addEventListener('click', function () { dE.hidden = true; });
  $('#ecok').addEventListener('click', function () { var fd = new FormData(); fd.append('name', $('#ecn').value); fd.append('phone', $('#ecp').value); fetch(@json(route('exhibition-customers.store', $ex)), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '' }, body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().then(function (d) { return { s: r.status, d: d }; }); }).then(function (x) { if (x.s === 201) { var o = new Option(x.d.name, x.d.id, true, true); $('#ecs').add(o); dE.hidden = true; } else { $('#ecerr').textContent = (x.d.errors && Object.values(x.d.errors)[0][0]) || 'حدث خطأ.'; } }); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape') { if (!dE.hidden) dE.hidden = true; else location.href = $('#bBack').href; } });
});
</script>
@endpush
