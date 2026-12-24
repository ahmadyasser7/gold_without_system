{{-- V2 «عرض سعر جديد» — مبني من docs/design-proposals/price-quotes/create/A-2-create-frame.html على v2.layouts.gk.
     يُرسل بـfetch إلى price-quotes.store بنفس أسماء الحقول القديمة؛ أخطاء التحقق 422 تُعرض داخل الصفحة. لا مسودة: حفظ مباشر وقيد فوري.
     معاينة القيد من الخادم (price-quotes.entry-preview) — محاكاة بحتة لا تكتب شيئًا. --}}
@extends('v2.layouts.gk')

@php
    $editing = isset($quote) && $quote;
@endphp
@section('title', $editing ? 'تعديل عرض '.$quote->quote_no : 'عرض سعر جديد')

@php
    $cfg = [
        'cats' => $weightPoolCategories->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name, 'karat' => (int) $c->karat])->values(),
        'url' => [
            'customers' => route('customers.search'), 'gold' => route('gold-price.current'), 'index' => route('price-quotes.index'),
            'preview' => route('price-quotes.entry-preview'),
        ],
        'today' => now()->format('Y/m/d'),
        'editing' => $editing,
        'show' => $editing ? route('price-quotes.show', $quote) : null,
        'partyLocked' => $editing && ($partyLocked ?? false),
        'lines' => $editing ? collect($editLines)->map(function ($x) use ($quote) { $ln = $quote->lines->firstWhere('id', $x['id'] ?? 0); $st = $ln ? (float) ($ln->stones_weight_g ?? 0) : 0; return $x + ['s' => $st > 0 ? rtrim(rtrim(number_format($st, 3, '.', ''), '0'), '.') : '']; })->values() : [],
        'head' => $editing ? [
            'kind' => $quote->customer_id ? 'registered' : 'walk_in', 'party' => $quote->customer_id, 'partyName' => $quote->customer ? $quote->customer->name.($quote->customer->number ? ' — '.$quote->customer->number : '') : '',
            'date' => $quote->quote_date->format('Y/m/d'), 'pay' => $quote->payment_method, 'notes' => $quote->notes,
            'wn' => $quote->walk_in_name, 'wp' => $quote->walk_in_phone, 'wit' => $quote->walk_in_identity_type, 'win' => $quote->walk_in_identity_number,
            'wtx' => (bool) $quote->walk_in_has_tax_number, 'wtn' => $quote->walk_in_tax_number, 'wcr' => $quote->walk_in_commercial_register, 'wad' => $quote->walk_in_national_address,
        ] : null,
    ];
@endphp

@push('head')
<style>
[hidden]{display:none!important}
#banner{flex:none}
#banner:empty{display:none}
#banner .erp-banner{display:flex;align-items:center;gap:8px;height:auto;max-height:none;min-height:30px;overflow:visible;padding:6px 12px;margin-bottom:4px;border:1px solid var(--c-danger-line);background:var(--c-danger-tint);color:var(--c-danger);border-radius:4px}
#banner .erp-banner p{margin:0;color:var(--c-ink)}
#banner .erp-banner b{color:var(--c-danger)}
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.fsa-bar{position:static}@media (min-height:900px){.fsa-bar{position:sticky;bottom:0}}
.fsa-wrap{min-height:150px}
.pc-grid .ui-input{width:100%;min-width:0}
.pc-grid td{vertical-align:middle}
.pc-sum{font-size:12px;color:var(--c-muted)}
.p3e-fs textarea.ui-input{height:auto;min-height:44px;padding-block:3px}
.sv-pick{position:relative}
.sv-pick .fsa-dd{position:absolute;inset-inline:0;top:100%;z-index:30}
.pq-seg button{height:26px;padding:0 12px;border:1px solid #c3c9d3;border-radius:3px;background:#fff;font:inherit;cursor:pointer;white-space:nowrap}
.pq-seg button[aria-pressed=true]{background:#0b7285;border-color:#0b7285;color:#fff}
.wl input,.wl select{width:100%}.wl td{vertical-align:middle}
.ui-input.is-bad{outline:2px solid #dc2626}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('price-quotes.index') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('price-quotes.index') }}" class="cmp-bar__page">عروض الأسعار</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $editing ? 'تعديل عرض '.$quote->quote_no : 'عرض سعر جديد' }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $editing ? 'تعديل' : 'جديد' }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          <a href="{{ $editing ? route('price-quotes.show', $quote) : route('price-quotes.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
          <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star" id="bFav" title="للمفضلة" aria-label="للمفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Insert</kbd> إضافة سطر</span>
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
@endsection

@section('gk_main')
<div class="cmp-sub p3e-page">
  <div id="banner">
    @if ($errors->any())
      <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> {{ $errors->first() }}</p></div>
    @elseif (session('error'))
      <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>{{ session('error') }}</p></div>
    @endif
  </div>

  <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ $editing ? route('price-quotes.update', $quote) : route('price-quotes.store') }}" novalidate>
    @csrf
    @if ($editing)@method('PUT')@endif
    @if ($editing && ($partyLocked ?? false))<div class="dv-ban dv-ban--info" role="status" style="margin:0 0 6px"><span class="dv-ico">i</span><span><b>العميل مقفل:</b> العرض مرتبط بفاتورة بيع قائمة فلا يتغير عميله. يمكنك تعديل الأسطر والتاريخ والملاحظات.</span></div>@endif
    <section class="ui-card fsa-card" aria-label="بيانات عرض السعر">
      <div class="p3e-grid fsa-head">
        <div class="fsa-c-cust fsa-cust">
          <div class="ui-field"><label class="ui-field__label" id="d-kl">نوع العميل *</label>
            <div class="ui-field__control"><span class="pq-seg" role="group" aria-labelledby="d-kl" id="kSeg" style="display:flex;gap:6px"><button type="button" data-k="registered" aria-pressed="true">عميل مسجّل</button><button type="button" data-k="walk_in" aria-pressed="false">عميل نقدي</button></span></div></div>
          <div id="rowReg" class="p3-addrow" style="margin-top:6px">
            <div class="ui-field sv-pick"><label for="d-cu" class="ui-field__label">العميل *</label>
              <div class="ui-field__control"><input id="d-cu" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-cdd" placeholder="ابحث بالاسم أو رقم العميل..."><input type="hidden" id="d-party" name="party_id"></div>
              <div id="d-cdd" class="fsa-dd" role="listbox" hidden></div></div>
            @if (current_employee_can_route('customers.store'))
              <a class="ui-btn ui-btn--soft ui-btn--sm p3-addrow__btn" data-nav-stop href="{{ route('customers.index') }}" target="_blank" rel="noopener" aria-label="إضافة عميل" title="إضافة عميل (صفحة العملاء بتبويب جديد)"><i data-ic="plus" data-s="18" data-w="2"></i></a>
            @endif
          </div>
        </div>
        <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ العرض</label><input id="d-date" name="quote_date" class="ui-input mono ease" value="{{ $cfg['today'] }}" type="text" data-date></div>
      </div>

      <div id="rowWalk" class="p3e-grid fsa-more" hidden>
        <div class="ui-field fsa-m-s"><label for="d-wn" class="ui-field__label">اسم العميل النقدي *</label><div class="ui-field__control"><input id="d-wn" name="walk_in_name" class="ui-input ease" autocomplete="off" maxlength="150"></div></div>
        <div class="ui-field fsa-m-s"><label for="d-wp" class="ui-field__label">الجوال</label><div class="ui-field__control"><input id="d-wp" name="walk_in_phone" class="ui-input mono ease" dir="ltr" inputmode="tel" maxlength="30"></div></div>
        <div class="ui-field fsa-m-s"><label for="d-wit" class="ui-field__label">نوع الوثيقة</label><div class="ui-field__control"><select id="d-wit" name="walk_in_identity_type" class="ui-input ease"><option value="">—</option>@foreach ($identityLabels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div></div>
        <div class="ui-field fsa-m-s"><label for="d-win" class="ui-field__label">رقم الوثيقة</label><div class="ui-field__control"><input id="d-win" name="walk_in_identity_number" class="ui-input mono ease" dir="ltr" maxlength="50"></div></div>
        <label class="fsa-m-w" style="display:flex;gap:6px;align-items:center;margin-top:18px"><input type="checkbox" id="d-wtx" name="walk_in_has_tax_number" value="1"> العميل النقدي لديه رقم ضريبي (منشأة)</label>
      </div>
      <div id="rowTax" class="p3e-grid fsa-more" hidden>
        <div class="ui-field fsa-m-s"><label for="d-wtn" class="ui-field__label">الرقم الضريبي *</label><div class="ui-field__control"><input id="d-wtn" name="walk_in_tax_number" class="ui-input mono ease" dir="ltr" maxlength="50"></div></div>
        <div class="ui-field fsa-m-s"><label for="d-wcr" class="ui-field__label">السجل التجاري *</label><div class="ui-field__control"><input id="d-wcr" name="walk_in_commercial_register" class="ui-input mono ease" dir="ltr" maxlength="50"></div></div>
        <div class="fsa-m-w"><div class="ui-field"><label for="d-wad" class="ui-field__label">العنوان الوطني *</label><div class="ui-field__control"><input id="d-wad" name="walk_in_national_address" class="ui-input ease" autocomplete="off" maxlength="500"></div></div></div>
      </div>
      <div class="p3e-grid fsa-more">
        <div class="ui-field fsa-m-s"><label for="d-pay" class="ui-field__label">طريقة الدفع *</label><div class="ui-field__control"><select id="d-pay" name="payment_method" class="ui-input ease"><option value="">اختر…</option><option value="cash">نقدًا</option><option value="card">شبكة</option><option value="transfer">تحويل بنكي</option></select></div></div>
        <div class="fsa-m-w"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
          <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000"></div></div></div>
      </div>
    </section>

    <section class="ui-card fsa-items" aria-label="الأسطر">
      <div class="fsa-tools p1c-tools">
        <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bAdd"><i data-ic="plus" data-s="14" data-w="2"></i>إضافة سطر <kbd class="p3-kbd" dir="ltr">Insert</kbd></button>
        <span class="pc-sum" id="lineInfo"></span>
        <span class="pc-sum" style="margin-inline-start:auto" id="goldInfo">سعر الذهب اليومي: …</span>
      </div>
      <div class="ui-table-wrap fsa-wrap">
        <table class="ui-table p3-lines fsa-grid pc-grid wl">
          <thead><tr><th class="fsa-n">#</th><th style="width:190px">التصنيف (ذهب بالوزن) *</th><th class="p3-wrap">البيان</th><th class="fsa-c" style="width:100px">الوزن (جم) *</th><th class="fsa-c" style="width:100px">وزن الفصوص (جم)</th><th class="fsa-c" style="width:110px">سعر الجرام</th><th class="fsa-c" style="width:120px">سعر البيع *</th><th class="fsa-c" style="width:100px">المصنعية</th><th class="fsa-c" style="width:90px">الضريبة</th><th class="fsa-x" style="width:44px"></th></tr></thead>
          <tbody id="tbLines"></tbody>
        </table>
      </div>
      <p class="cmp-sub__hint" style="margin:6px 14px">المصنعية = سعر البيع − (الوزن × سعر الجرام). عيار 24 بلا ضريبة، وغيره السعر شامل ضريبة 15%. اترك سعر الجرام فارغًا ليُؤخذ سعر اليوم.</p>
    </section>

    

    <section class="ui-card p3e-bar fsa-bar" aria-label="الإجماليات">
      <div class="fsa-pay">
        <div class="fsa-pay__grp"><span class="fsa-pay__lbl">الأثر</span><span class="pc-sum" style="color:var(--c-ink)">الذهب لدى العميل بسعر معروض؛ لا مخزون يتحرك حتى التحويل لفاتورة</span></div>
        <span class="fsa-sp"></span>
        <dl class="fsa-tot">
          <div><dt>عدد الأسطر</dt><dd class="mono" id="tCnt">0</dd></div>
          <div><dt>إجمالي الوزن القائم (جم)</dt><dd class="mono" id="tW">0.000</dd></div>
          <div><dt>المجموع الفرعي</dt><dd class="mono" id="tSub">0.00</dd></div>
          <div><dt>الضريبة</dt><dd class="mono" id="tVat">0.00</dd></div>
        </dl>
        <span class="fsa-sep"></span>
        <div class="fsa-grand"><small>الإجمالي</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
      </div>
    </section>
  </form>
</div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
'use strict';
var CFG = @json($cfg);
var $ = function (id) { return document.getElementById(id); };
var f = function (n) { return (Math.round((Number(n) + Number.EPSILON) * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
var CSRF = document.querySelector('#frm input[name=_token]').value;
var kind = 'registered', L = [], LOCKCAT = {}, MINW = {}, uid = 1, RATE = {}, submitting = false, busyFlag = false;
var catById = {}; CFG.cats.forEach(function (c) { catById[c.id] = c; });
var HDR = { party_id: 'd-cu', walk_in_name: 'd-wn', walk_in_phone: 'd-wp', walk_in_identity_type: 'd-wit', walk_in_identity_number: 'd-win', walk_in_tax_number: 'd-wtn', walk_in_commercial_register: 'd-wcr', walk_in_national_address: 'd-wad', payment_method: 'd-pay', quote_date: 'd-date', notes: 'd-note' };

function num(v) { var n = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isNaN(n) ? 0 : n; }
function r2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }
function calcLine(l) {
  var c = catById[l.cat], w = num(l.w), p = num(l.p);
  if (!c) return { tax: 0, sub: p, fee: 0, rate: 0 };
  var rate = num(l.r) || RATE[c.karat] || 0, tax = c.karat === 24 ? 0 : r2(p * 0.15 / 1.15);
  return { rate: rate, tax: tax, sub: r2(p - tax), fee: Math.max(0, r2(p - r2(w * rate))) };
}
function valid(l) { return l.cat && num(l.w) > 0 && num(l.p) > 0; }
function totals() {
  var sub = 0, vat = 0, w = 0, n = 0;
  L.forEach(function (l) { if (valid(l)) { var c = calcLine(l); sub += c.sub; vat += c.tax; w += num(l.w); n++; } });
  return { n: n, sub: r2(sub), vat: r2(vat), w: w, tot: r2(sub + vat) };
}
function rowH(l, i) {
  var c = calcLine(l), cc = catById[l.cat], ok = num(l.p) > 0 && num(l.w) > 0;
  return '<tr data-u="' + l.u + '"><td class="fsa-n">' + (i + 1) + '</td><td><select class="ui-input q-c" data-u="' + l.u + '"' + (l.locked ? ' disabled title="مرتبط بفاتورة أو مرتجع"' : '') + '><option value="">— اختر التصنيف —</option>' +
    CFG.cats.map(function (x) { return '<option value="' + x.id + '"' + (String(l.cat) === x.id ? ' selected' : '') + '>' + esc(x.name) + ' — عيار ' + x.karat + '</option>'; }).join('') + '</select></td>' +
    '<td><input class="ui-input q-d" data-u="' + l.u + '" value="' + esc(l.d) + '" placeholder="بيان اختياري" maxlength="255"></td>' +
    '<td class="fsa-c"><input class="ui-input mono q-w" data-u="' + l.u + '" dir="ltr" inputmode="decimal" value="' + esc(l.w) + '" placeholder="0.000" style="text-align:end"' + (l.min > 0 ? ' title="الحد الأدنى ' + l.min.toFixed(3) + ' جم (مباع/مرتجع)"' : '') + '>' + (l.min > 0 ? '<small class="dv-dim" style="display:block;font-size:10px;text-align:center">الأدنى ' + l.min.toFixed(3) + '</small>' : '') + '</td>' +
    '<td class="fsa-c"><input class="ui-input mono q-s" data-u="' + l.u + '" dir="ltr" inputmode="decimal" value="' + esc(l.s || '') + '" placeholder="0.000" aria-label="وزن الفصوص (جم)" style="text-align:end"></td>' +
    '<td class="fsa-c"><input class="ui-input mono q-r" data-u="' + l.u + '" dir="ltr" inputmode="decimal" value="' + esc(l.r) + '" placeholder="' + (cc && RATE[cc.karat] ? f(RATE[cc.karat]) : '—') + '" style="text-align:end"></td>' +
    '<td class="fsa-c"><input class="ui-input mono q-p" data-u="' + l.u + '" dir="ltr" inputmode="decimal" value="' + esc(l.p) + '" placeholder="0.00" style="text-align:end"></td>' +
    '<td class="fsa-c mono" id="fee-' + l.u + '">' + (ok ? f(c.fee) : '—') + '</td><td class="fsa-c mono" id="tx-' + l.u + '">' + (cc ? (cc.karat === 24 ? '<span class="dv-dim">بدون</span>' : f(c.tax)) : '—') + '</td>' +
    '<td class="fsa-x"><button type="button" class="ui-btn ui-btn--plain ui-btn--sm q-x" data-u="' + l.u + '" aria-label="حذف السطر" tabindex="-1"' + (l.locked ? ' disabled title="مرتبط بفاتورة بيع أو مرتجع فلا يُحذف"' : '') + '>×</button></td></tr>';
}
function summary() {
  var t = totals();
  $('tCnt').textContent = t.n; $('tW').textContent = t.w.toFixed(3); $('tSub').textContent = f(t.sub); $('tVat').textContent = f(t.vat); $('tTot').textContent = f(t.tot);
  $('lineInfo').textContent = L.length + ' سطر';
  L.forEach(function (l) {
    var c = calcLine(l), a = $('fee-' + l.u), b = $('tx-' + l.u), cc = catById[l.cat];
    if (a) a.textContent = num(l.p) > 0 && num(l.w) > 0 ? f(c.fee) : '—';
    if (b) b.innerHTML = cc ? (cc.karat === 24 ? '<span class="dv-dim">بدون</span>' : f(c.tax)) : '—';
  });
  schedulePreview();
}
function render() { $('tbLines').innerHTML = L.map(rowH).join(''); summary(); }
function addLine(focus) { L.push({ u: uid++, cat: '', d: '', w: '', r: '', p: '' }); render(); if (focus) { var s = document.querySelector('.q-c[data-u="' + L[L.length - 1].u + '"]'); if (s) s.focus(); } }

/* ---- معاينة القيد من الخادم (محاكاة بحتة) ---- */
var pvTimer = null, pvSeq = 0;
function lineFields(fd) {
  var i = 0; L.forEach(function (l) {
    if (!valid(l)) return;
    if (l.id) fd.append('lines[' + i + '][id]', l.id);
    fd.append('lines[' + i + '][product_category_id]', l.cat); fd.append('lines[' + i + '][weight_g]', num(l.w)); if (num(l.s) > 0) fd.append('lines[' + i + '][stones_weight_g]', num(l.s));
    fd.append('lines[' + i + '][sale_price]', num(l.p)); if (num(l.r) > 0) fd.append('lines[' + i + '][gold_price_per_gram]', num(l.r));
    if (l.d) fd.append('lines[' + i + '][description]', l.d); i++;
  });
  return i;
}
function schedulePreview() { clearTimeout(pvTimer); return; pvTimer = setTimeout(runPreview, 400); }
function runPreview() {
  var box = $('entry'), fd = new FormData(); fd.append('_token', CSRF);
  if (!lineFields(fd)) { box.innerHTML = '<p class="cmp-sub__hint">أضف أسطرًا لترى معاينة القيد.</p>'; return; }
  var seq = ++pvSeq;
  fetch(CFG.url.preview, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (seq !== pvSeq) return;
      if (x.s === 200 && x.j.lines) {
        box.innerHTML = x.j.lines.map(function (l) { var d = l.debit > 0; return '<div><b>' + (d ? 'مدين' : 'دائن') + '</b><span>' + esc(l.code) + ' — ' + esc(l.name) + '</span><span class="mono">' + f(d ? l.debit : l.credit) + '</span></div>'; }).join('');
      } else if (x.s === 422 && x.j.errors) {
        box.innerHTML = '<p class="cmp-sub__hint" style="color:var(--c-danger)">' + esc(Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0]) + '</p>';
      } else { box.innerHTML = '<p class="cmp-sub__hint" style="color:var(--c-danger)">تعذّرت المعاينة.</p>'; }
    }).catch(function () { if (seq === pvSeq) box.innerHTML = '<p class="cmp-sub__hint" style="color:var(--c-danger)">تعذّر الاتصال بالخادم.</p>'; });
}


/* ---- سعر الذهب اليومي ---- */
fetch(CFG.url.gold, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
  RATE = (d && d.prices) || {}; var ks = Object.keys(RATE).map(Number).sort(function (a, b) { return b - a; });
  $('goldInfo').innerHTML = ks.length ? 'سعر الذهب اليومي: ' + ks.map(function (k) { return '<b class="mono">' + k + ' = ' + f(RATE[k]) + '</b>'; }).join(' · ') + ' ر.س/جم' : 'سعر الذهب اليومي غير متاح — أدخل سعر الجرام في كل سطر';
  render();
}).catch(function () { $('goldInfo').textContent = 'سعر الذهب اليومي غير متاح — أدخل سعر الجرام في كل سطر'; });

/* ---- نوع العميل ---- */
function setKind(k) {
  kind = k; document.querySelectorAll('#kSeg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.k === k)); });
  $('rowReg').hidden = k !== 'registered'; $('rowWalk').hidden = k !== 'walk_in'; $('rowTax').hidden = !(k === 'walk_in' && $('d-wtx').checked);
}
$('kSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) setKind(b.dataset.k); });
$('d-wtx').addEventListener('change', function () { $('rowTax').hidden = !(kind === 'walk_in' && this.checked); });

/* ---- بحث العميل ---- */
var cu = $('d-cu'), cd = $('d-cdd'), pres = [], pact = -1, pt;
function setParty(id, name, no) { $('d-party').value = id || ''; cu.value = name ? name + (no ? ' — ' + no : '') : ''; cd.hidden = true; cu.setAttribute('aria-expanded', 'false'); }
function drawParty() {
  var h = '<div class="fsa-dd__h"><span>الرقم</span><span>الاسم</span><span></span><span></span></div>';
  pres.forEach(function (c, i) { h += '<button class="p3-pick__item fsa-dd__i' + (i === pact ? ' is-on' : '') + '" type="button" role="option" data-c="' + i + '"><span class="mono">' + esc(c.number || '') + '</span><span class="fsa-dd__nm">' + esc(c.name) + '</span><span></span><span></span></button>'; });
  if (!pres.length) h += '<div class="p3-pick__add" role="status"><p>لا عملاء يطابقون «' + esc(cu.value) + '».</p></div>';
  cd.innerHTML = h; cd.hidden = false; cu.setAttribute('aria-expanded', 'true');
}
cu.addEventListener('input', function () {
  $('d-party').value = ''; clearTimeout(pt); var s = cu.value.trim(); if (!s) { cd.hidden = true; return; }
  pt = setTimeout(function () { fetch(CFG.url.customers + '?q=' + encodeURIComponent(s), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { pres = r || []; pact = pres.length ? 0 : -1; drawParty(); }); }, 200);
});
cd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-c]'); if (b) { e.preventDefault(); var c = pres[+b.dataset.c]; setParty(c.id, c.name, c.number); } });
cu.addEventListener('keydown', function (e) {
  if (cd.hidden || !pres.length) return;
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); pact = Math.max(0, Math.min(pres.length - 1, pact + (e.key === 'ArrowDown' ? 1 : -1))); drawParty(); }
  else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); var c = pres[pact < 0 ? 0 : pact]; if (c) setParty(c.id, c.name, c.number); }
});
cu.addEventListener('blur', function () { setTimeout(function () { cd.hidden = true; }, 120); });

/* ---- حقول الأسطر ---- */
function lineOf(t) { return L.filter(function (x) { return x.u === +t.dataset.u; })[0]; }
$('tbLines').addEventListener('input', function (e) { var t = e.target, l = lineOf(t); if (!l) return; if (t.classList.contains('q-d')) l.d = t.value; if (t.classList.contains('q-w')) l.w = t.value; if (t.classList.contains('q-s')) l.s = t.value; if (t.classList.contains('q-r')) l.r = t.value; if (t.classList.contains('q-p')) l.p = t.value; t.classList.remove('is-bad'); summary(); });
$('tbLines').addEventListener('change', function (e) { var t = e.target, l = lineOf(t); if (l && t.classList.contains('q-c')) { l.cat = t.value; render(); var n = document.querySelector('.q-w[data-u="' + l.u + '"]'); if (n) n.focus(); } });
$('tbLines').addEventListener('click', function (e) { var x = e.target.closest('.q-x'); if (x && !x.disabled) { L = L.filter(function (l) { return l.u !== +x.dataset.u; }); if (!L.length) L.push({ u: uid++, cat: '', d: '', w: '', r: '', p: '' }); render(); } });
$('bAdd').addEventListener('click', function () { addLine(true); });

/* ---- التحقق المحلي + الحفظ ---- */
function clearErr() { document.querySelectorAll('.is-bad').forEach(function (e) { e.classList.remove('is-bad'); }); $('banner').innerHTML = ''; }
function mark(el) { if (el) el.classList.add('is-bad'); }
function banner(msg) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + msg + '</p></div>'; if (window.ghyIcons) ghyIcons($('banner')); window.scrollTo(0, 0); }
function fail(list, first) { banner('<b>تعذّر الحفظ.</b> ' + esc(list[0]) + (list.length > 1 ? ' <small>(+' + (list.length - 1) + ' أخرى)</small>' : '')); if (first && first.focus) first.focus(); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, m) { er.push(m); if (!first) first = el; mark(el); }
  if (kind === 'registered' && !$('d-party').value) bad($('d-cu'), 'اختر العميل');
  if (kind === 'walk_in') {
    if (!$('d-wn').value.trim()) bad($('d-wn'), 'أدخل اسم العميل النقدي');
    if ($('d-wtx').checked) { if (!$('d-wtn').value.trim()) bad($('d-wtn'), 'الرقم الضريبي مطلوب'); if (!$('d-wcr').value.trim()) bad($('d-wcr'), 'السجل التجاري مطلوب'); if (!$('d-wad').value.trim()) bad($('d-wad'), 'العنوان الوطني مطلوب'); }
  }
  if (!$('d-pay').value) bad($('d-pay'), 'اختر طريقة الدفع');
  var ok = 0;
  L.forEach(function (l, i) {
    if (!(l.cat || l.w || l.p)) return; ok++;
    var r = function (c) { return document.querySelector('.' + c + '[data-u="' + l.u + '"]'); };
    if (!l.cat) bad(r('q-c'), 'السطر ' + (i + 1) + ': اختر التصنيف');
    if (!(num(l.w) >= 0.001)) bad(r('q-w'), 'السطر ' + (i + 1) + ': الوزن يجب ألا يقل عن 0.001');
    if (!(num(l.p) >= 0.01)) bad(r('q-p'), 'السطر ' + (i + 1) + ': أدخل سعر البيع');
    if (l.min > 0 && num(l.w) + 0.0005 < l.min) bad(r('q-w'), 'السطر ' + (i + 1) + ': لا يقل الوزن عن ' + l.min.toFixed(3) + ' جم (المباع والمرتجع)');
  });
  if (!ok) bad($('bAdd'), 'أضف سطرًا واحدًا على الأقل لعرض السعر');
  if (er.length) { fail(er, first); return false; }
  return true;
}
function showServerErrors(errs) {
  clearErr(); var msgs = [], first = null;
  Object.keys(errs).forEach(function (k) {
    var m = /^lines\.(\d+)\.(\w+)/.exec(k), msg = errs[k][0];
    if (m) {
      var idx = +m[1], vis = L.filter(valid)[idx] || L[idx];
      msgs.push('السطر ' + (idx + 1) + ': ' + msg);
      if (vis) { var cls = { product_category_id: 'q-c', weight_g: 'q-w', stones_weight_g: 'q-s', sale_price: 'q-p', gold_price_per_gram: 'q-r', description: 'q-d' }[m[2]]; var el = cls && document.querySelector('.' + cls + '[data-u="' + vis.u + '"]'); mark(el); if (!first) first = el; }
    } else { msgs.push(msg); var el2 = HDR[k] && $(HDR[k]); mark(el2); if (!first) first = el2; }
  });
  fail(msgs.length ? msgs : ['راجع الحقول المعلَّمة'], first);
}
function busy(on) { busyFlag = on; $('bSave').disabled = on; document.body.style.cursor = on ? 'progress' : ''; }
function send() {
  if (submitting) return; submitting = true; busy(true);
  var fd = new FormData($('frm')); fd.set('customer_type', kind);
  if (kind === 'walk_in') fd.delete('party_id'); else ['walk_in_name', 'walk_in_phone', 'walk_in_identity_type', 'walk_in_identity_number', 'walk_in_has_tax_number', 'walk_in_tax_number', 'walk_in_commercial_register', 'walk_in_national_address'].forEach(function (n) { fd.delete(n); });
  if (kind === 'walk_in' && !$('d-wtx').checked) ['walk_in_tax_number', 'walk_in_commercial_register', 'walk_in_national_address'].forEach(function (n) { fd.delete(n); });
  if (fd.get('quote_date')) fd.set('quote_date', String(fd.get('quote_date')).replace(/\//g, '-'));
  lineFields(fd);
  fetch($('frm').action, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 200 && x.j.redirect) { location.href = x.j.redirect; return; }
      submitting = false; busy(false);
      if (x.s === 422 && x.j.errors) { showServerErrors(x.j.errors); return; }
      banner(x.s === 419 ? 'انتهت صلاحية الصفحة. انسخ ما تحتاجه ثم حدّث الصفحة وأعد المحاولة.' : esc((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.'));
    }).catch(function () { submitting = false; busy(false); banner('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); });
}
function save() {
  if (submitting || !validate()) return;
  var t = totals();
  GkUi.confirm((CFG.editing ? 'ستُحفظ تعديلات العرض بإجمالي ' : 'سيُحفظ العرض بإجمالي ') + f(t.tot) + ' ر.س (' + t.w.toFixed(3) + ' جم). لا يؤثر على المخزون.', { title: CFG.editing ? 'حفظ التعديل' : 'حفظ عرض السعر', ok: 'حفظ', cancel: 'رجوع', tone: 'info' }).then(function (ok) { if (ok) send(); });
}
function dirty() { if (CFG.editing) return false; return L.some(function (l) { return l.cat || l.w || l.p; }) || !!$('d-party').value || !!$('d-note').value || !!$('d-wn').value; }
function leave() {
  if (!dirty() || submitting) { location.href = CFG.editing ? CFG.show : CFG.url.index; return; }
  GkUi.confirm('لم يُحفظ عرض السعر. سيُتجاهل ما أدخلته.', { title: 'تجاهل التغييرات؟', ok: 'نعم، تجاهل', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } });
}
/* المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) */
function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (x) { return x.url === V2.currentUrl(); }); $('favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('bFav').classList.toggle('is-on', on); }
$('bFav').addEventListener('click', function () {
  if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (x) { return x.url === V2.currentUrl(); });
  if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'عرض سعر جديد' }); GkUi.toast('أُضيفت إلى المفضلة'); }
  V2.save('v2.fav.' + V2.ws, list); paintFav();
});
paintFav();
$('bSave').addEventListener('click', save);
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
document.addEventListener('keydown', function (e) {
  if (e.isComposing || (window.GkUi && GkUi.dialogOpen())) return;
  if (e.key === 'Escape') { if (!cd.hidden) { cd.hidden = true; return; } e.preventDefault(); leave(); return; }
  if ((e.ctrlKey || e.metaKey) && e.code === 'KeyS') { e.preventDefault(); save(); return; }
  if (e.key === 'Insert') { e.preventDefault(); addLine(true); }
});

if (CFG.editing) {
  var H = CFG.head; L = CFG.lines.map(function (x) { return { u: uid++, id: x.id, cat: x.cat, d: x.d, w: x.w, s: x.s || '', r: x.r, p: x.p, min: x.min, locked: x.locked }; });
  $('d-date').value = H.date; $('d-pay').value = H.pay || ''; $('d-note').value = H.notes || '';
  $('d-wn').value = H.wn || ''; $('d-wp').value = H.wp || ''; $('d-wit').value = H.wit || ''; $('d-win').value = H.win || ''; $('d-wtx').checked = H.wtx;
  $('d-wtn').value = H.wtn || ''; $('d-wcr').value = H.wcr || ''; $('d-wad').value = H.wad || '';
  setKind(H.kind); if (H.party) setParty(H.party, H.partyName, ''); 
  if (CFG.partyLocked) { document.querySelectorAll('#kSeg button').forEach(function (b) { b.disabled = true; }); ['d-cu','d-wn','d-wp','d-wit','d-win','d-wtx','d-wtn','d-wcr','d-wad'].forEach(function (i) { $(i).disabled = true; }); }
  render();
} else { L.push({ u: uid++, cat: '', d: '', w: '', r: '', p: '' }); render(); setKind('registered'); }
});
</script>
@endpush
