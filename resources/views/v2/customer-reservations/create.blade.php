@extends('v2.layouts.gk')
{{-- V2 · حجز قطعة بعربون. $cashAccounts $cardTypes $warehousePaymentDefaults $depositAccounts $defaultDepositAccountId $warehouseDepositDefaults $initialItems $selectedCustomer --}}
@include('v2.partials._xf')
@php
    $ct = old('customer_type', 'walk_in'); $pm = old('payment_mode', 'single'); $splits = old('payment_splits', []);
    $methods = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $init = collect($initialItems ?? [])->first();
    $cfg = ['cust' => route('customers.search'), 'items' => route('items.search', ['status' => 'in_stock']), 'init' => $init,
        'cash' => $cashAccounts->map(fn ($a) => ['id' => $a->id, 'name' => $a->name])->values(), 'cards' => $cardTypes->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
        'wpd' => $warehousePaymentDefaults, 'wdd' => $warehouseDepositDefaults, 'splits' => array_values($splits), 'defDep' => $defaultDepositAccountId,
        'selCust' => $selectedCustomer ? ['id' => $selectedCustomer->id, 'name' => $selectedCustomer->name] : null];
@endphp
@section('title', 'حجز قطعة بعربون')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('customer-reservations.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fR" class="ui-btn ui-btn--primary fsa-act lst-b">حجز القطعة واستلام العربون <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المبيعات', 'secUrl' => route('sales-invoices.index'), 'crumbs' => [['حجوزات العملاء', route('customer-reservations.index')], ['حجز جديد']], 'acts' => $acts])
@endsection
@section('gk_main')
@push('head')<style>.gk-root .rv-pop{position:absolute;z-index:20;background:#fff;border:1px solid #c9d2e0;border-radius:4px;box-shadow:0 8px 24px rgba(0,0,0,.15);max-height:260px;overflow:auto;min-width:300px}.gk-root .rv-pop button{display:flex;width:100%;justify-content:space-between;gap:8px;padding:5px 10px;border:0;background:none;font:inherit;font-size:13px;cursor:pointer;text-align:start}.gk-root .rv-pop button:hover{background:#f0f6ff}.gk-root .rv-sp{display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:8px;align-items:end;margin-bottom:6px}</style>@endpush
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fR" method="POST" action="{{ route('customer-reservations.store') }}" style="display:contents">@csrf
    <input type="hidden" name="jewelry_item_id" id="jid" value="{{ old('jewelry_item_id') }}"><input type="hidden" name="lines[0][jewelry_item_id]" id="jid2" value="{{ old('lines.0.jewelry_item_id') }}"><input type="hidden" name="lines[0][unit_price]" id="jup" value="{{ old('lines.0.unit_price') }}">
    <section class="xf-card"><h2>القطعة المحجوزة</h2><p class="xf-h">ابحث بالكود أو الرقم الإضافي أو الموديل — الحجز يقبل قطعة واحدة.</p>
      <div style="position:relative"><input type="search" id="isr" autocomplete="off" placeholder="اختر القطعة المتوفرة المراد حجزها…" style="width:100%;max-width:420px"><div class="rv-pop" id="ipop" hidden></div></div>
      <p id="icard" class="xf-h" style="margin-top:6px"></p></section>
    <section class="xf-card"><h2>بيانات العميل</h2><div class="xf-g">
      <div class="xf-f"><label>نوع العميل</label><select name="customer_type" id="ct"><option value="walk_in" @selected($ct === 'walk_in')>عميل نقدي</option><option value="registered" @selected($ct === 'registered')>عميل مسجل</option></select></div>
      <div class="xf-f" id="regF" style="position:relative"><label>العميل المسجل <b>*</b></label><input type="hidden" name="customer_id" id="cid" value="{{ old('customer_id', $selectedCustomer?->id) }}"><input type="search" id="csr" autocomplete="off" placeholder="ابحث بالاسم أو الجوال…" value="{{ $selectedCustomer?->name }}"><div class="rv-pop" id="cpop" hidden style="top:100%"></div></div>
      <div class="xf-f" id="wiN"><label>اسم العميل <b>*</b></label><input type="text" name="walk_in_name" value="{{ old('walk_in_name') }}"></div>
      <div class="xf-f" id="wiP"><label>رقم الجوال</label><input type="text" name="walk_in_phone" dir="ltr" value="{{ old('walk_in_phone') }}" placeholder="05xxxxxxxx"></div></div></section>
    <section class="xf-card"><h2>العربون</h2><div class="xf-g">
      <div class="xf-f"><label>السعر المتفق عليه (ر.س) <b>*</b></label><input type="text" class="xn" inputmode="decimal" name="agreed_price" id="ap" required value="{{ old('agreed_price') }}"></div>
      <div class="xf-f"><label>مبلغ العربون (ر.س) <b>*</b></label><input type="text" class="xn" inputmode="decimal" name="deposit_amount" id="dep" required value="{{ old('deposit_amount') }}"><span class="xf-h">لا يتجاوز السعر المتفق عليه.</span></div>
      <div class="xf-f"><label>الحجز حتى <b>*</b></label><input type="datetime-local" name="expires_at" required value="{{ old('expires_at', now()->addDays(3)->format('Y-m-d\TH:i')) }}"></div>
      <div class="xf-f"><label>حساب ترحيل العربون <b>*</b></label><select name="deposit_account_id" id="dacc" required>@foreach ($depositAccounts as $a)<option value="{{ $a->id }}" @selected((string) old('deposit_account_id', $defaultDepositAccountId) === (string) $a->id)>{{ $a->code }} — {{ $a->name_ar }}</option>@endforeach</select></div>
      <div class="xf-f"><label>طريقة استلام العربون</label><select name="payment_mode" id="pmode"><option value="single" @selected($pm === 'single')>دفع مفرد</option><option value="split" @selected($pm === 'split')>دفع مختلط</option></select></div></div>
      <div class="xf-g" id="single" style="margin-top:8px"><div class="xf-f"><label>طريقة الدفع</label><select name="payment_method" id="pmeth">@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected(old('payment_method', 'cash') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="xf-f"><label>الحساب المستلم <b>*</b></label><select name="cash_account_id" id="pcash"><option value="">اختر…</option>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}" @selected((string) old('cash_account_id') === (string) $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        <div class="xf-f" id="ctype"><label>نوع البطاقة</label><select name="card_type_id"><option value="">— اختر —</option>@foreach ($cardTypes as $c)<option value="{{ $c->id }}" @selected((string) old('card_type_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div></div>
      <div id="split" style="margin-top:8px" hidden><div style="display:flex;justify-content:space-between;align-items:center"><span class="xf-h">وسائل الدفع — يجب أن يساوي مجموعها مبلغ العربون (مرتان على الأقل)</span><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="addSp">+ إضافة وسيلة</button></div><div id="spRows"></div><p class="xf-h" id="spSt"></p></div>
      <div class="xf-f full" style="margin-top:8px"><label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var cfg = @json($cfg), $ = function (s) { return document.querySelector(s); }, f = $('#fR');
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function num(v) { return parseFloat(String(v == null ? '' : v).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; }).replace(/,/g, '')) || 0; }
  function pick(inp, pop, url, fmt, onPick) { var t; inp.addEventListener('input', function () { clearTimeout(t); var q = inp.value.trim(); if (!q) { pop.hidden = true; return; } t = setTimeout(function () {
    fetch(url + (url.indexOf('?') > -1 ? '&' : '?') + 'q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (l) { pop.innerHTML = ''; (l || []).slice(0, 20).forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.innerHTML = fmt(x); b.onclick = function () { pop.hidden = true; onPick(x); }; pop.appendChild(b); }); if (!pop.children.length) pop.innerHTML = '<div class="xf-h" style="padding:8px">لا نتائج</div>'; pop.hidden = false; }); }, 250); });
    document.addEventListener('click', function (e) { if (!pop.contains(e.target) && e.target !== inp) pop.hidden = true; }); }
  function setItem(it) { $('#jid').value = it.id; $('#jid2').value = it.id; $('#jup').value = num(it.sell_price).toFixed(2); if (!$('#ap').value) $('#ap').value = num(it.sell_price).toFixed(2); $('#isr').value = ''; $('#icard').innerHTML = '<b>' + esc(it.name || '') + '</b> <span class="mono">' + esc(it.item_code) + '</span> · ' + esc(it.karat || '') + ' · ' + esc(it.weight_g || '') + ' جم · السعر ' + num(it.sell_price).toFixed(2);
    var w = it.warehouse_id; if (w && cfg.wdd && cfg.wdd[w]) $('#dacc').value = cfg.wdd[w]; if (w && cfg.wpd && cfg.wpd[w] && !$('#pcash').value) $('#pcash').value = cfg.wpd[w][$('#pmeth').value] || ''; }
  $('#ap').addEventListener('input', function () { $('#jup').value = num(this.value).toFixed(2); });
  pick($('#isr'), $('#ipop'), cfg.items, function (it) { return '<span>' + esc(it.name || '') + ' <span class="mono">' + esc(it.item_code) + '</span></span><span>' + esc(it.karat || '') + ' ' + esc(it.weight_g || '') + '</span>'; }, setItem);
  if (cfg.init) setItem(cfg.init);
  pick($('#csr'), $('#cpop'), cfg.cust, function (c) { return '<span>' + esc(c.name) + '</span><span class="mono">' + esc(c.number || c.phone || '') + '</span>'; }, function (c) { $('#cid').value = c.id; $('#csr').value = c.name; });
  $('#csr').addEventListener('input', function () { $('#cid').value = ''; });
  function ct() { var r = $('#ct').value === 'registered'; $('#regF').hidden = !r; $('#wiN').hidden = r; $('#wiP').hidden = r; } $('#ct').addEventListener('change', ct); ct();
  function pmeth() { $('#ctype').hidden = $('#pmeth').value !== 'card'; } $('#pmeth').addEventListener('change', pmeth); pmeth();
  var rows = $('#spRows'), idx = 0;
  function opts(list, sel) { return list.map(function (x) { return '<option value="' + x.id + '"' + (String(sel) === String(x.id) ? ' selected' : '') + '>' + esc(x.name) + '</option>'; }).join(''); }
  function addSp(s) { s = s || {}; var i = idx++, d = document.createElement('div'); d.className = 'rv-sp';
    d.innerHTML = '<div class="xf-f"><label>طريقة الدفع</label><select name="payment_splits[' + i + '][method]"><option value="cash"' + (s.method === 'cash' ? ' selected' : '') + '>نقدًا</option><option value="transfer"' + (s.method === 'transfer' ? ' selected' : '') + '>تحويل بنكي</option><option value="card"' + (s.method === 'card' ? ' selected' : '') + '>شبكة</option></select></div>'
      + '<div class="xf-f"><label>الحساب</label><select name="payment_splits[' + i + '][cash_account_id]"><option value="">— اختر —</option>' + opts(cfg.cash, s.cash_account_id) + '</select></div>'
      + '<div class="xf-f"><label>نوع البطاقة</label><select name="payment_splits[' + i + '][card_type_id]"><option value="">—</option>' + opts(cfg.cards, s.card_type_id) + '</select></div>'
      + '<div class="xf-f"><label>المبلغ</label><input type="text" inputmode="decimal" data-amt name="payment_splits[' + i + '][amount]" value="' + esc(s.amount || '') + '"></div><button type="button" class="ui-btn ui-btn--plain" data-rm style="height:28px">×</button>'; rows.appendChild(d); }
  $('#addSp').onclick = function () { addSp(); }; rows.addEventListener('click', function (e) { if (e.target.dataset.rm !== undefined) { e.target.closest('.rv-sp').remove(); st(); } }); rows.addEventListener('input', st);
  function st() { var t = 0; rows.querySelectorAll('[data-amt]').forEach(function (a) { t += num(a.value); }); var d = num($('#dep').value); $('#spSt').textContent = 'مجموع الوسائل ' + t.toFixed(2) + ' من ' + d.toFixed(2); } $('#dep').addEventListener('input', st);
  function pm() { var s = $('#pmode').value === 'split'; $('#split').hidden = !s; $('#single').hidden = s; $('#single').querySelectorAll('select').forEach(function (x) { x.disabled = s; }); rows.querySelectorAll('select,input').forEach(function (x) { x.disabled = !s; }); if (s && !rows.children.length) { addSp(); addSp(); } st(); }
  (cfg.splits || []).forEach(addSp); $('#pmode').addEventListener('change', pm); $('#addSp').addEventListener('click', pm); pm();
  f.addEventListener('submit', function () { f.querySelectorAll('.xn').forEach(function (x) { x.value = num(x.value) ? num(x.value) : x.value; }); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = $('#bBack').href; });
});
</script>
@endpush
