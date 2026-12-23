{{-- V2 «مرتجع عرض سعر جديد» — مبني من docs/design-proposals/price-quote-returns/create/A-2-create-frame.html على v2.layouts.gk.
     يُرسل بـfetch إلى price-quote-returns.store (weights[lineId]) ؛ أخطاء التحقق 422 تُعرض داخل الصفحة. لا مسودة ولا ترحيل: حفظ نشط مباشر.
     أثره على قيد العرض يُعاين من الخادم (price-quote-returns.entry-preview) — محاكاة بحتة لا تكتب شيئًا. --}}
@extends('v2.layouts.gk')

@section('title', $editing ? 'تعديل مرتجع '.$editing->return_no : 'مرتجع عرض سعر جديد')

@php
    $cfg = [
        'quotes' => $v2Quotes,
        'preselect' => $quote?->id,
        'editing' => $editing ? true : false,
        'url' => ['index' => $editing ? route('price-quote-returns.show', $editing) : route('price-quote-returns.index'), 'preview' => route('price-quote-returns.entry-preview')],
        'today' => now()->format('Y/m/d'),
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
#d-cdd .al-i{display:block;width:100%;text-align:start;color:var(--c-ink);text-decoration:none;padding:5px 10px;border:0;background:none;font:inherit;cursor:pointer}
#d-cdd .al-i:hover,#d-cdd .al-i.is-on{background:var(--c-tint,#eef3fb)}
#d-cdd .al-i b,#d-cdd .al-i span{display:block}
#d-cdd{background:#fff;border:1px solid var(--c-line);border-radius:4px;box-shadow:0 6px 18px rgba(0,0,0,.12);max-height:260px;overflow:auto}
.wl input{width:100%}.wl td{vertical-align:middle}
.ui-input.is-bad{outline:2px solid #dc2626}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('price-quote-returns.index') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('price-quote-returns.index') }}" class="cmp-bar__page">مرتجعات عروض الأسعار</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $editing ? 'تعديل مرتجع '.$editing->return_no : 'مرتجع عرض سعر جديد' }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $editing ? 'تعديل' : 'جديد' }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          <a href="{{ $editing ? route('price-quote-returns.show', $editing) : route('price-quote-returns.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
          <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ (Ctrl+S)" disabled><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star" id="bFav" title="للمفضلة" aria-label="للمفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+A</kbd> إرجاع كل المتبقي</span>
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

  <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ $editing ? route('price-quote-returns.update', $editing) : route('price-quote-returns.store') }}" novalidate>
    @csrf
    @if ($editing)@method('PUT')@endif
    <section class="ui-card fsa-card" aria-label="بيانات المرتجع">
      <div class="p3e-grid fsa-head">
        <div class="fsa-c-cust fsa-cust">
          <div class="ui-field sv-pick"><label for="d-q" class="ui-field__label">عرض السعر * <small class="dv-dim">(عروض بقي منها وزن لدى العميل فقط)</small></label>
            <div class="ui-field__control"><input id="d-q" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-cdd" placeholder="ابحث برقم العرض أو اسم العميل..."@if ($editing) readonly @endif><input type="hidden" id="d-qid" name="price_quote_id"></div>
            <div id="d-cdd" class="fsa-dd" role="listbox" hidden></div></div>
        </div>
        <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ المرتجع</label><input id="d-date" name="return_date" class="ui-input mono ease" value="{{ $editing ? $editing->return_date->format('Y/m/d') : $cfg['today'] }}" type="text" data-date></div>
      </div>
      <div id="qInfo" class="cmp-sub__hint" style="display:flex;flex-wrap:wrap;gap:4px 18px;margin:6px 0 0" hidden></div>
      <div class="p3e-grid fsa-more"><div class="fsa-m-w"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
        <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000" value="{{ $editing?->notes }}"></div></div></div></div>
    </section>

    <section class="ui-card fsa-items" aria-label="الأوزان المرتجعة">
      <div class="fsa-tools p1c-tools">
        <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bAll"><i data-ic="check" data-s="14" data-w="2"></i>إرجاع كل المتبقي <kbd class="p3-kbd" dir="ltr">Ctrl+A</kbd></button>
        <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bNone"><i data-ic="x" data-s="14" data-w="2"></i>تصفير</button>
        <span class="pc-sum" id="lineInfo"></span>
      </div>
      <div class="ui-table-wrap fsa-wrap">
        <table class="ui-table p3-lines fsa-grid pc-grid wl">
          <thead><tr><th class="fsa-n">#</th><th class="p3-wrap">التصنيف / البيان</th><th class="fsa-c" style="width:100px">الوزن المعروض</th><th class="fsa-c" style="width:110px">المباع (مرحّل)</th><th class="fsa-c" style="width:100px">مرتجع سابقًا</th><th class="fsa-c" style="width:100px">لدى العميل</th><th class="fsa-c" style="width:130px">الوزن المرتجع (جم)</th><th class="fsa-c" style="width:110px">القيمة</th></tr></thead>
          <tbody id="tbLines"></tbody>
        </table>
      </div>
      <p id="emptyHint" class="cmp-sub__hint" style="margin:10px 14px">اختر عرض سعر لتظهر أسطره وما بقي منها لدى العميل. المرتجع يخص عرضًا واحدًا، ولا يتجاوز الوزن المرتجع المتبقي. القيمة بالتناسب من سعر سطر العرض.</p>
    </section>

    

    <section class="ui-card p3e-bar fsa-bar" aria-label="الإجماليات">
      <div class="fsa-pay">
        <div class="fsa-pay__grp"><span class="fsa-pay__lbl">الأثر</span><span class="pc-sum" style="color:var(--c-ink)" id="payTxt">أدخل الأوزان المرتجعة</span></div>
        <span class="fsa-sp"></span>
        <dl class="fsa-tot">
          <div><dt>عدد الأسطر</dt><dd class="mono" id="tCnt">0</dd></div>
          <div><dt>الوزن (جم)</dt><dd class="mono" id="tW">0.000</dd></div>
          <div><dt>المجموع الفرعي</dt><dd class="mono" id="tSub">0.00</dd></div>
          <div><dt>الضريبة</dt><dd class="mono" id="tVat">0.00</dd></div>
        </dl>
        <span class="fsa-sep"></span>
        <div class="fsa-grand"><small>قيمة المرتجع</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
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
function num(v) { var n = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isNaN(n) ? 0 : n; }
function r2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }
var CSRF = document.querySelector('#frm input[name=_token]').value;
var STL = { open: 'مفتوح', partial: 'جزئي', closed: 'مغلق' };
var q = null, wv = {}, submitting = false, act = -1, results = [];
var HDR = { price_quote_id: 'd-q', return_date: 'd-date', notes: 'd-note' };

/* القيمة بالتناسب من سعر سطر العرض (priceForWeight) + الضريبة (عيار 24 بلا ضريبة، غيره شامل 15%) */
function val(l, w) { var p = r2(l.price * w / l.weight), t = l.tax === 'none' ? 0 : r2(p * 0.15 / 1.15); return { p: p, t: t }; }
function totals() {
  var n = 0, w = 0, v = 0, t = 0;
  if (q) q.lines.forEach(function (l) { var x = num(wv[l.id]); if (x > 0) { n++; w += x; var y = val(l, x); v += y.p; t += y.t; } });
  return { n: n, w: w, v: r2(v), t: r2(t) };
}
function render() {
  $('tbLines').innerHTML = q ? q.lines.map(function (l, i) {
    var r = l.remaining, x = num(wv[l.id]);
    return '<tr data-id="' + l.id + '"><td class="fsa-n">' + (i + 1) + '</td><td>' + esc(l.cat) + (l.desc ? ' <span class="dv-dim">· ' + esc(l.desc) + '</span>' : '') + '</td>' +
      '<td class="fsa-c mono">' + l.weight.toFixed(3) + '</td><td class="fsa-c mono">' + l.sold.toFixed(3) + (l.draft > 0 ? ' <span class="dv-dim" title="وزن محجوز بمسودة فاتورة بيع لا يمنع الإرجاع">(+' + l.draft.toFixed(3) + ' مسودة)</span>' : '') + '</td><td class="fsa-c mono">' + l.returned.toFixed(3) + '</td><td class="fsa-c mono"><b>' + r.toFixed(3) + '</b></td>' +
      '<td class="fsa-c">' + (r > 0.0005 ? '<input class="ui-input mono wv" data-id="' + l.id + '" dir="ltr" inputmode="decimal" placeholder="0.000" value="' + esc(wv[l.id] || '') + '" style="text-align:end">' : '<span class="dv-dim">لا شيء متبقٍ</span>') + '</td>' +
      '<td class="fsa-c mono" id="v-' + l.id + '">' + (x > 0 ? f(val(l, x).p) : '—') + '</td></tr>';
  }).join('') : '';
  summary();
}
function summary() {
  var t = totals();
  $('tCnt').textContent = t.n; $('tW').textContent = t.w.toFixed(3); $('tSub').textContent = f(r2(t.v - t.t)); $('tVat').textContent = f(t.t); $('tTot').textContent = f(t.v);
  $('lineInfo').textContent = q ? (t.n + ' من ' + q.lines.length + ' سطر محدّد') : '';
  $('payTxt').textContent = t.n ? 'يعود ' + t.w.toFixed(3) + ' جم من العرض بقيمة ' + f(t.v) + ' ر.س' : 'أدخل الأوزان المرتجعة';
  if (q) q.lines.forEach(function (l) { var x = num(wv[l.id]), e = $('v-' + l.id); if (e) e.textContent = x > 0 ? f(val(l, x).p) : '—'; });
  $('bSave').disabled = !t.n || submitting;
  schedulePreview();
}

/* ---- معاينة الأثر من الخادم (محاكاة بحتة) ---- */
var pvTimer = null, pvSeq = 0;
function weightFields(fd) {
  var n = 0; if (q) q.lines.forEach(function (l) { var x = num(wv[l.id]); if (x > 0) { fd.append('weights[' + l.id + ']', x); n++; } });
  return n;
}
function schedulePreview() { clearTimeout(pvTimer); return; pvTimer = setTimeout(runPreview, 400); }
function runPreview() {
  var box = $('entry'), fd = new FormData(); fd.append('_token', CSRF);
  if (!q || !weightFields(fd)) { box.innerHTML = '<p class="cmp-sub__hint">أدخل وزنًا لترى أثره على القيد.</p>'; return; }
  fd.append('price_quote_id', q.id);
  var seq = ++pvSeq;
  fetch(CFG.url.preview, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (seq !== pvSeq) return;
      if (x.s === 200 && x.j.lines) {
        var order = x.j.lines.slice().sort(function (a, b) { return (a.credit > 0 && a.code === '12039001' ? 1 : 0) - (b.credit > 0 && b.code === '12039001' ? 1 : 0); });
        box.innerHTML = order.map(function (l) { var d = l.debit > 0; return '<div><b>' + (d ? 'مدين' : 'دائن') + '</b><span>' + esc(l.code) + ' — ' + esc(l.name) + '</span><span class="mono">' + f(d ? l.debit : l.credit) + '</span></div>'; }).join('');
      } else if (x.s === 422 && x.j.errors) {
        box.innerHTML = '<p class="cmp-sub__hint" style="color:var(--c-danger)">' + esc(Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0]) + '</p>';
      } else { box.innerHTML = '<p class="cmp-sub__hint" style="color:var(--c-danger)">تعذّرت المعاينة.</p>'; }
    }).catch(function () { if (seq === pvSeq) box.innerHTML = '<p class="cmp-sub__hint" style="color:var(--c-danger)">تعذّر الاتصال بالخادم.</p>'; });
}


/* ---- اختيار العرض ---- */
var dq = $('d-q'), dd = $('d-cdd');
if (CFG.editing) { dq.readOnly = true; }
function list(s) {
  s = (s || '').trim().toLowerCase();
  results = CFG.quotes.filter(function (x) { return !s || x.no.toLowerCase().indexOf(s) > -1 || x.party.toLowerCase().indexOf(s) > -1; });
  if (act >= results.length) act = results.length - 1;
  dd.innerHTML = results.length ? results.map(function (x, i) { return '<button type="button" class="al-i' + (i === act ? ' is-on' : '') + '" data-id="' + x.id + '"><b>' + esc(x.no) + ' <small class="mono">' + x.date + '</small></b><span>' + esc(x.party) + (x.walkIn ? ' (نقدي)' : '') + ' · لدى العميل ' + x.remaining.toFixed(3) + ' جم · ' + STL[x.status] + '</span></button>'; }).join('') : '<div class="al-hd" style="padding:6px 10px">لا توجد عروض بقي منها وزن مطابقة</div>';
  dd.hidden = false; dq.setAttribute('aria-expanded', 'true');
}
function pick(id) {
  q = CFG.quotes.filter(function (x) { return x.id === +id; })[0] || null; wv = {}; dd.hidden = true; dq.setAttribute('aria-expanded', 'false');
  $('d-qid').value = q ? q.id : '';
  if (!q) { $('qInfo').hidden = true; $('emptyHint').hidden = false; render(); return; }
  dq.value = q.no + ' — ' + q.party + (q.walkIn ? ' (نقدي)' : '');
  q.lines.forEach(function (l) { if (l.cur != null) wv[l.id] = Number(l.cur).toFixed(3); });
  $('qInfo').hidden = false; $('qInfo').innerHTML = '<span>العميل: <b>' + esc(q.party) + (q.walkIn ? ' (نقدي)' : '') + '</b></span><span>تاريخ العرض: <b class="mono">' + q.date + '</b></span><span>الحالة: <b>' + STL[q.status] + '</b></span>';
  $('emptyHint').hidden = true; clearErr(); render();
  var first = document.querySelector('.wv'); if (first) first.focus();
}
dq.addEventListener('focus', function () { if (CFG.editing) return; list(dq.value === (q ? q.no + ' — ' + q.party + (q.walkIn ? ' (نقدي)' : '') : '') ? '' : dq.value); });
dq.addEventListener('input', function () { if (CFG.editing) return; if (q) { q = null; wv = {}; $('d-qid').value = ''; $('qInfo').hidden = true; $('emptyHint').hidden = false; render(); } act = -1; list(dq.value); });
dq.addEventListener('keydown', function (e) {
  if (dd.hidden || !results.length) return;
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); act = Math.max(0, Math.min(results.length - 1, (act < 0 ? 0 : act) + (e.key === 'ArrowDown' ? 1 : -1))); list(dq.value); }
  else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); var r = results[act < 0 ? 0 : act]; if (r) pick(r.id); }
});
dd.addEventListener('mousedown', function (e) { var a = e.target.closest('[data-id]'); if (a) { e.preventDefault(); pick(a.dataset.id); } });
document.addEventListener('click', function (e) { if (!e.target.closest('#d-cdd') && e.target !== dq) dd.hidden = true; });

$('tbLines').addEventListener('input', function (e) { var t = e.target; if (t.classList.contains('wv')) { wv[t.dataset.id] = t.value; t.classList.remove('is-bad'); summary(); } });
function all(on) { if (!q) return; q.lines.forEach(function (l) { wv[l.id] = on && l.remaining > 0.0005 ? l.remaining.toFixed(3) : ''; }); render(); }
$('bAll').addEventListener('click', function () { all(true); });
$('bNone').addEventListener('click', function () { all(false); });

/* ---- التحقق المحلي + الحفظ ---- */
function clearErr() { document.querySelectorAll('.is-bad').forEach(function (e) { e.classList.remove('is-bad'); }); $('banner').innerHTML = ''; }
function mark(el) { if (el) el.classList.add('is-bad'); }
function banner(msg) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + msg + '</p></div>'; if (window.ghyIcons) ghyIcons($('banner')); window.scrollTo(0, 0); }
function fail(list, first) { banner('<b>تعذّر الحفظ.</b> ' + esc(list[0]) + (list.length > 1 ? ' <small>(+' + (list.length - 1) + ' أخرى)</small>' : '')); if (first && first.focus) first.focus(); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, m) { er.push(m); if (!first) first = el; mark(el); }
  if (!q) bad(dq, 'اختر عرض السعر');
  else {
    var any = false;
    q.lines.forEach(function (l, i) {
      var raw = wv[l.id], x = num(raw), el = document.querySelector('.wv[data-id="' + l.id + '"]');
      if (raw && !(x >= 0)) bad(el, 'السطر ' + (i + 1) + ': وزن غير صالح');
      if (x > 0) any = true;
      if (x > l.remaining + 0.0005) bad(el, 'السطر ' + (i + 1) + ': الوزن المرتجع (' + x.toFixed(3) + ') أكبر من المتبقي لدى العميل (' + l.remaining.toFixed(3) + ')');
    });
    if (!any && !er.length) bad($('bAll'), 'أدخل وزنًا مرتجعًا لسطر واحد على الأقل');
  }
  if (er.length) { fail(er, first); return false; }
  return true;
}
function showServerErrors(errs) {
  clearErr(); var msgs = [], first = null;
  Object.keys(errs).forEach(function (k) {
    var m = /^weights\.(\d+)/.exec(k), msg = errs[k][0], el = null;
    if (m) { el = document.querySelector('.wv[data-id="' + m[1] + '"]'); } else if (k === 'weights') { el = document.querySelector('.wv'); } else { el = HDR[k] && $(HDR[k]); }
    msgs.push(msg); mark(el); if (!first) first = el;
  });
  fail(msgs.length ? msgs : ['راجع الحقول المعلَّمة'], first);
}
function send() {
  if (submitting) return; submitting = true; $('bSave').disabled = true; document.body.style.cursor = 'progress';
  var fd = new FormData($('frm')); weightFields(fd);
  if (fd.get('return_date')) fd.set('return_date', String(fd.get('return_date')).replace(/\//g, '-'));
  fetch($('frm').action, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 200 && x.j.redirect) { location.href = x.j.redirect; return; }
      submitting = false; document.body.style.cursor = ''; summary();
      if (x.s === 422 && x.j.errors) { showServerErrors(x.j.errors); return; }
      banner(x.s === 419 ? 'انتهت صلاحية الصفحة. انسخ ما تحتاجه ثم حدّث الصفحة وأعد المحاولة.' : esc((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.'));
    }).catch(function () { submitting = false; document.body.style.cursor = ''; summary(); banner('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); });
}
function save() {
  if (submitting || !validate()) return;
  var t = totals();
  GkUi.confirm((CFG.editing ? 'ستُحفظ تعديلات المرتجع: ' : 'سيُحفظ مرتجع ') + t.w.toFixed(3) + ' جم بقيمة ' + f(t.v) + ' ر.س. يمكن تعديله أو إلغاؤه لاحقًا فيعود وزنه لدى العميل.', { title: CFG.editing ? 'حفظ التعديل' : 'حفظ المرتجع', ok: 'حفظ', cancel: 'رجوع', tone: 'info' }).then(function (ok) { if (ok) send(); });
}
function dirty() { return !CFG.editing && (!!q || !!$('d-note').value); }
function leave() {
  if (!dirty() || submitting) { location.href = CFG.url.index; return; }
  GkUi.confirm('لم يُحفظ المرتجع. سيُتجاهل ما أدخلته.', { title: 'تجاهل التغييرات؟', ok: 'نعم، تجاهل', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } });
}
/* المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) */
function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (x) { return x.url === V2.currentUrl(); }); $('favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('bFav').classList.toggle('is-on', on); }
$('bFav').addEventListener('click', function () {
  if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (x) { return x.url === V2.currentUrl(); });
  if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'مرتجع عرض سعر جديد' }); GkUi.toast('أُضيفت إلى المفضلة'); }
  V2.save('v2.fav.' + V2.ws, list); paintFav();
});
paintFav();
$('bSave').addEventListener('click', save);
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
document.addEventListener('keydown', function (e) {
  if (e.isComposing || (window.GkUi && GkUi.dialogOpen())) return;
  if (e.key === 'Escape') { if (!dd.hidden) { dd.hidden = true; return; } e.preventDefault(); leave(); return; }
  if ((e.ctrlKey || e.metaKey) && e.code === 'KeyS') { e.preventDefault(); save(); return; }
  if ((e.ctrlKey || e.metaKey) && e.code === 'KeyA' && !/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) { e.preventDefault(); all(true); }
});

render();
if (CFG.preselect) pick(CFG.preselect);
});
</script>
@endpush
