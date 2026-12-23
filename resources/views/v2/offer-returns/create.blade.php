{{-- V2 «إنشاء مرتجع عرض» — مبنية من docs/design-proposals/offer-returns/create/A-2-create-frame.html على v2.layouts.gk.
     الإنشاء مبني على الطرف (مورد/عميل): تُجلب القطع القابلة للإرجاع من كل سندات العرض المرحَّلة له عبر offer-returns.returnable-items،
     وتُرسل إلى offer-returns.store بنفس أسماء الحقول القديمة (line_ids[] / reasons[id] / weight_lines[i][...]). تُحمَّل تلقائيًا بدل offer-returns.create لمستخدمي V2.
     لا نقد ولا ضريبة: القيد عكس قيد السند بالتكلفة. --}}
@extends('v2.layouts.gk')

@section('title', 'مرتجع عرض جديد')

@php
    $canPost = current_employee_can_route('offer-returns.post');
    $reqType = request('party_type');
    $kindKey = in_array($reqType, ['supplier', 'customer'], true) ? $reqType : ($selectedParty['type'] ?? 'supplier');
    $dateVal = str_replace('-', '/', old('return_date', now()->format('Y-m-d')));
    $cfg = [
        'kind' => $kindKey,
        'party' => $selectedParty ?? null,
        'reasons' => ['غير مناسبة للعرض', 'عيب في التصنيع', 'انتهت مدة العرض', 'زيادة عن المطلوب', 'طلب الطرف استرجاعها', 'أخرى'],
        'url' => [
            'customers' => route('customers.search'), 'suppliers' => route('suppliers.search'),
            'items' => route('offer-returns.returnable-items'), 'index' => route('offer-returns.index'),
        ],
    ];
@endphp

@push('head')
<style>
.gk-root .ui-date__chev{display:none}
.gk-root .ui-field--date .ui-date .ui-input.ui-date__text{padding-left:44px!important;padding-right:10px}
.gk-root .ui-field--date .ui-date__btn{left:4px}
[hidden]{display:none!important}
#banner{flex:none}
#banner:empty{display:none}
#banner .erp-banner{display:flex;align-items:center;gap:8px;height:auto;max-height:none;min-height:30px;overflow:visible;padding:6px 12px;margin-bottom:4px;border:1px solid var(--c-danger-line);background:var(--c-danger-tint);color:var(--c-danger);border-radius:4px}
#banner .erp-banner p{margin:0;color:var(--c-ink)}
#banner .erp-banner b{color:var(--c-danger)}
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.fsa-bar{position:static}@media (min-height:900px){.fsa-bar{position:sticky;bottom:0}}
.fsa-wrap{min-height:90px}
.pc-grid .ui-input{width:100%;min-width:0}
.pc-grid td{vertical-align:middle}
.pc-grid .is-invalid,.ui-input.is-invalid{border-color:var(--c-danger)!important;background:var(--c-danger-tint)}
.pc-grid tr.sel td{background:#fff7ee}
.pc-sum{font-size:12px;color:var(--c-muted)}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
    <div class="cmp-bar">
        <a href="{{ route('offer-returns.index') }}" class="cmp-bar__sec" aria-label="العروض"><i data-ic="truck" data-s="16"></i><span>العروض</span></a>
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('offer-returns.index') }}" class="cmp-bar__page">مرتجعات العرض</a>
        <div class="cmp-bar__tools" id="cmp-bar-tools">
            <div class="cbt cbt--page">
                <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
                <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>مرتجع عرض جديد</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مسودة</span></h1></div>
                <span class="cbt__sp"></span>
                <div class="ui-page-header__actions cbt__acts">
                    <a href="{{ route('offer-returns.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
                    <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ المسودة (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
                    @if ($canPost)
                    <button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bPost" disabled title="حفظ وترحيل (F9)"><i data-ic="check" data-s="15" data-w="2"></i>حفظ وترحيل <kbd class="p3-kbd" dir="ltr">F9</kbd></button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</nav>
@endsection

@section('gk_keys')
    <span><kbd dir="ltr">Space</kbd> تحديد القطعة</span>
    <span><kbd dir="ltr">Ctrl+A</kbd> كل القطع</span>
    <span><kbd dir="ltr">Alt+1/2</kbd> مورد / عميل</span>
    <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
    @if ($canPost)<span><kbd dir="ltr">F9</kbd> حفظ وترحيل</span>@endif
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

    <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ route('offer-returns.store') }}" novalidate>
        @csrf
        <div id="hid"></div>

        <section class="ui-card fsa-card" aria-label="بيانات المرتجع">
            <div class="p3e-grid fsa-head">
                <div class="ui-field fsa-m-s"><label class="ui-field__label" id="d-kindlbl">نوع الطرف *</label>
                    <div class="ui-field__control"><span class="p3-seg" role="group" aria-labelledby="d-kindlbl" id="kindSeg"><button type="button" data-k="supplier" aria-pressed="true">مورد</button><button type="button" data-k="customer" aria-pressed="false">عميل</button></span></div></div>
                <div class="fsa-c-cust fsa-cust">
                    <div class="ui-field" style="position:relative"><label for="d-psearch" class="ui-field__label" id="partyLbl">المورد *</label>
                        <div class="ui-field__control"><input id="d-psearch" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-pdd" placeholder="ابحث بالاسم أو رقم الـID..."><input type="hidden" id="d-party"></div>
                        <div id="d-pdd" class="fsa-dd" role="listbox" hidden style="position:absolute;inset-inline:0;top:100%;z-index:40"></div>
                    </div>
                </div>
                <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ المرتجع *</label><input id="d-date" class="ui-input mono ease" value="{{ $dateVal }}" type="text" data-date></div>
                <div style="flex:1 1 320px"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
                    <div class="ui-field__control p3k-ph__ctl"><input id="d-note" class="ui-input ease" autocomplete="off" maxlength="2000" value="{{ old('notes') }}"></div></div></div>
            </div>
            <div id="invInfo" class="cmp-sub__hint" style="display:flex;flex-wrap:wrap;gap:4px 18px;margin:6px 0 0" hidden></div>
        </section>

        <section class="ui-card fsa-items" aria-label="القطع المرتجعة">
            <div class="fsa-tools p1c-tools">
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bAll"><i data-ic="check" data-s="14" data-w="2"></i>إرجاع كل القطع <kbd class="p3-kbd" dir="ltr">Ctrl+A</kbd></button>
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bNone"><i data-ic="x" data-s="14" data-w="2"></i>إلغاء التحديد</button>
                <span class="pc-sum" id="lineInfo"></span>
            </div>
            <div class="ui-table-wrap fsa-wrap">
                <table class="ui-table p3-lines fsa-grid pc-grid">
                    <thead><tr><th class="fsa-n"><input type="checkbox" id="ckAll" tabindex="-1" aria-label="تحديد الكل"></th><th style="width:110px">كود القطعة</th><th class="p3-wrap">القطعة</th><th class="fsa-c" style="width:150px">سند العرض</th><th class="fsa-c" style="width:60px">العيار</th><th class="fsa-c" style="width:90px">الوزن (جم)</th><th class="fsa-c" style="width:110px">التكلفة المتفق عليها</th><th class="fsa-c" style="width:190px">سبب الإرجاع</th></tr></thead>
                    <tbody id="tbLines"></tbody>
                </table>
            </div>
            <div id="wtBox" hidden>
                <p class="cmp-sub__hint" style="margin:6px 12px 2px"><b>ذهب بالوزن</b> — يُدخل الوزن المرتجع لكل سطر (لا يتجاوز المتاح من السند، ويُخصم من رصيد الوزن بمستودع العرض).</p>
                <div class="ui-table-wrap fsa-wrap"><table class="ui-table p3-lines fsa-grid pc-grid">
                    <thead><tr><th class="fsa-n">#</th><th class="p3-wrap">التصنيف / المستودع</th><th class="fsa-c" style="width:150px">سند العرض</th><th class="fsa-c" style="width:100px">وزن السند</th><th class="fsa-c" style="width:100px">المتاح</th><th class="fsa-c" style="width:130px">الوزن المرتجع (جم)</th><th class="fsa-c" style="width:110px">القيمة</th><th class="fsa-c" style="width:190px">السبب</th></tr></thead>
                    <tbody id="tbWt"></tbody></table></div>
            </div>
            <p id="emptyHint" class="cmp-sub__hint" style="margin:10px 14px">اختر المورد أو العميل لتظهر قطعه القابلة للإرجاع من كل سندات العرض المُرحَّلة له (القطع التي ما زالت في مستودع العرض ولم يبدأ تسديد قيمتها).</p>
        </section>

        <details class="ui-card p1c-fold sec-tint sec-tint--end p3e-fold">
            <summary data-nav-stop tabindex="0"><span><i data-ic="book" data-s="16" data-w="1.8"></i>معاينة القيد الآلي</span><span class="muted" style="font-weight:400;font-size:12px">عرض</span></summary>
            <p class="cmp-sub__hint" style="margin:0 0 10px">معاينة تقديرية في المتصفح؛ القيد الفعلي (عكس قيد السند على حسابات مستودع كل سطر) يُنشأ عند الترحيل فقط ولا يُنشأ للمسودة أبدًا.</p>
            <div class="erp-entry erp-entry--stack" id="entry" data-nav-skip></div>
        </details>

        <section class="ui-card p3e-bar fsa-bar" aria-label="الإجماليات">
            <div class="fsa-pay">
                <div class="fsa-pay__grp"><span class="fsa-pay__lbl">الأثر</span><span id="payTxt" class="pc-sum" style="color:var(--c-ink)">—</span></div>
                <span class="fsa-sp"></span>
                <dl class="fsa-tot">
                    <div><dt>عدد البنود</dt><dd class="mono" id="tCnt">0</dd></div>
                    <div><dt>الوزن المرتجع (جم)</dt><dd class="mono" id="tW">0.000</dd></div>
                </dl>
                <span class="fsa-sep"></span>
                <div class="fsa-grand"><small>قيمة المرتجع (بالتكلفة)</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
            </div>
            <p class="cmp-sub__hint" style="margin:6px 0 0">تُحسب القيمة بالتكلفة المتفق عليها في السند الأصلي؛ لا نقد ولا ضريبة — يخفض القيد أمانة الطرف فقط. المبلغ النهائي يحسبه الخادم عند الترحيل.</p>
        </section>
    </form>
</div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
var CFG = @json($cfg);
var $ = function (i) { return document.getElementById(i); };
var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
var f = function (n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
var kind = CFG.kind, party = null, data = null, sel = {}, rs = {}, wv = {}, wr = {}, submitting = false;

function toast(m) { GkUi.toast(m); }
function banner(msg) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + msg + '</p></div>'; try { ghyIcons($('banner')); } catch (e) {} window.scrollTo(0, 0); }
function reasonOpts(cur) { return '<option value="">— اختر السبب —</option>' + CFG.reasons.map(function (r) { return '<option' + (cur === r ? ' selected' : '') + '>' + esc(r) + '</option>'; }).join(''); }

/* ===== الطرف ===== */
function plistUrl() { return kind === 'supplier' ? CFG.url.suppliers : CFG.url.customers; }
function resetItems() { data = null; sel = {}; rs = {}; wv = {}; wr = {}; $('invInfo').hidden = true; $('emptyHint').hidden = false; $('emptyHint').textContent = 'اختر المورد أو العميل لتظهر قطعه القابلة للإرجاع من كل سندات العرض المُرحَّلة له.'; render(); }
function clearParty() { party = null; $('d-party').value = ''; $('d-psearch').value = ''; $('d-pdd').hidden = true; resetItems(); }
function pickParty(p) {
  party = p; $('d-party').value = p.id; $('d-psearch').value = p.name + (p.number ? ' — ' + p.number : ''); $('d-pdd').hidden = true; $('d-psearch').setAttribute('aria-expanded', 'false');
  loadItems();
}
function loadItems() {
  $('emptyHint').hidden = false; $('emptyHint').textContent = 'جارٍ تحميل القطع القابلة للإرجاع…';
  fetch(CFG.url.items + '?party_type=' + kind + '&party_id=' + party.id, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      data = d; sel = {}; rs = {}; wv = {}; wr = {};
      var n = d.items.length + d.weight_lines.length;
      $('invInfo').hidden = false;
      $('invInfo').innerHTML = '<span>' + (kind === 'supplier' ? 'المورد' : 'العميل') + ': <b>' + esc(party.name) + '</b></span><span>سندات العرض المُرحَّلة: <b class="mono">' + d.invoices_count + '</b></span><span>البنود القابلة للإرجاع: <b class="mono">' + n + '</b></span>';
      $('emptyHint').textContent = 'لا توجد قطع قابلة للإرجاع لهذا الطرف: لا سندات عرض مُرحَّلة له، أو خرجت قطعها من مستودع العرض.';
      $('emptyHint').hidden = n > 0;
      render();
    }).catch(function () { banner('تعذّر تحميل القطع القابلة للإرجاع، حاول مرة أخرى.'); });
}
var pAct = -1, pRes = [], pTimer = null, pCtl = null;
function pDraw() {
  var dd = $('d-pdd');
  dd.innerHTML = pRes.length ? pRes.map(function (p, i) { return '<button type="button" class="p3-pick__item fsa-dd__i' + (i === pAct ? ' is-on' : '') + '" role="option" data-p="' + i + '" style="display:grid;grid-template-columns:30px 1fr auto;gap:8px;align-items:center;text-align:start"><span class="ui-chip" style="justify-content:center">' + esc((p.name || '?').charAt(0)) + '</span><span class="fsa-dd__nm">' + esc(p.name) + '</span><span class="cmp-sub__hint mono" style="margin:0"><bdi>' + esc(p.number || ('ID: ' + p.id)) + '</bdi></span></button>'; }).join('') : '<div class="al-hd" style="padding:8px">لا توجد نتائج</div>';
  dd.hidden = false; $('d-psearch').setAttribute('aria-expanded', 'true');
}
function pSearch() {
  var q = $('d-psearch').value.trim(); if (!q) { $('d-pdd').hidden = true; return; }
  clearTimeout(pTimer); if (pCtl) pCtl.abort();
  pTimer = setTimeout(function () {
    pCtl = new AbortController();
    fetch(plistUrl() + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: pCtl.signal }).then(function (r) { return r.json(); })
      .then(function (d) { pRes = d || []; pAct = -1; pDraw(); }).catch(function (e) { if (e.name !== 'AbortError') $('d-pdd').hidden = true; });
  }, 250);
}
function setKind(k, silent) {
  kind = k; document.querySelectorAll('#kindSeg button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.k === k); });
  $('partyLbl').textContent = (k === 'supplier' ? 'المورد' : 'العميل') + ' *';
  if (!silent) { clearParty(); $('d-psearch').focus(); }
}

/* ===== البنود ===== */
function weightValue(x, v) { return x.weight_g > 0 ? round2(x.unit_price * (v / x.weight_g)) : 0; }
function totals() {
  var c = 0, tot = 0, w = 0;
  if (data) {
    data.items.forEach(function (it) { if (sel[it.line_id]) { c++; tot += it.cost; w += it.weight_g; } });
    data.weight_lines.forEach(function (x) { var v = parseFloat(wv[x.line_id]) || 0; if (v > 0) { c++; tot += weightValue(x, v); w += v; } });
  }
  return { cnt: c, tot: round2(tot), w: w };
}
function allSel() { return !!data && (data.items.length + data.weight_lines.length) > 0 && data.items.every(function (it) { return sel[it.line_id]; }) && data.weight_lines.every(function (x) { return (parseFloat(wv[x.line_id]) || 0) >= x.weight_g_remaining - 1e-9; }); }
function itemRow(it) {
  var on = !!sel[it.line_id];
  return '<tr data-id="' + it.line_id + '"' + (on ? ' class="sel"' : '') + '><td class="fsa-n"><input type="checkbox" class="ck" data-id="' + it.line_id + '"' + (on ? ' checked' : '') + ' aria-label="إرجاع ' + esc(it.name) + '"></td>'
    + '<td class="mono">' + esc(it.item_code) + '</td><td>' + esc(it.name || '—') + (it.model_number ? ' <small class="dv-dim mono">' + esc(it.model_number) + '</small>' : '') + '</td>'
    + '<td class="fsa-c mono">' + esc(it.invoice_no) + '</td><td class="fsa-c mono">' + esc(it.karat || '—') + '</td><td class="fsa-c mono">' + Number(it.weight_g).toFixed(3) + '</td><td class="fsa-c mono">' + f(it.cost) + '</td>'
    + '<td class="fsa-c"><select class="ui-input rs" data-id="' + it.line_id + '"' + (on ? '' : ' disabled') + '>' + reasonOpts(rs[it.line_id]) + '</select></td></tr>';
}
function wtRow(x, i) {
  var v = parseFloat(wv[x.line_id]) || 0;
  return '<tr><td class="fsa-n">' + (i + 1) + '</td><td>' + esc(x.category_name || '—') + ' <span class="erp-sub">' + esc(x.warehouse_name || '') + '</span></td><td class="fsa-c mono">' + esc(x.invoice_no) + '</td><td class="fsa-c mono">' + Number(x.weight_g).toFixed(3) + '</td><td class="fsa-c mono">' + Number(x.weight_g_remaining).toFixed(3) + '</td>'
    + '<td class="fsa-c"><input class="ui-input mono wv" data-id="' + x.line_id + '" dir="ltr" inputmode="decimal" value="' + esc(wv[x.line_id] || '') + '" placeholder="0.000"></td><td class="fsa-c mono" id="wval-' + x.line_id + '">' + (v > 0 ? f(weightValue(x, v)) : '—') + '</td>'
    + '<td class="fsa-c"><select class="ui-input wr" data-id="' + x.line_id + '">' + reasonOpts(wr[x.line_id]) + '</select></td></tr>';
}
function render() {
  var t = totals(), items = data ? data.items : [], wl = data ? data.weight_lines : [];
  $('tbLines').innerHTML = items.map(itemRow).join('');
  $('wtBox').hidden = !wl.length; $('tbWt').innerHTML = wl.map(wtRow).join('');
  $('ckAll').checked = allSel();
  paintTotals(t);
  if ($('bPost')) $('bPost').disabled = !t.cnt;
}
function paintTotals(t) {
  t = t || totals();
  $('tCnt').textContent = t.cnt; $('tW').textContent = t.w.toFixed(3); $('tTot').textContent = f(t.tot);
  $('lineInfo').textContent = data ? (t.cnt + ' من ' + (data.items.length + data.weight_lines.length) + ' بند محدّد') : '';
  var word = kind === 'supplier' ? 'المورد' : 'العميل';
  $('payTxt').textContent = t.cnt ? 'تُخفَّض أمانة ' + word + ' بمقدار التكلفة' : '—';
  var lb = kind === 'supplier' ? 'التزام أمانات المورد' : 'التزام أمانات العميل';
  $('entry').innerHTML = t.cnt
    ? '<div><b>مدين</b><span>' + lb + ' — ' + esc(party ? party.name : '') + '</span><span class="mono">' + f(t.tot) + '</span></div><div><b>دائن</b><span>مخزن حيازة العرض</span><span class="mono">' + f(t.tot) + '</span></div>'
    : '<p class="cmp-sub__hint">حدّد قطعًا لترى معاينة القيد.</p>';
}
function selAll(v) {
  if (!data) return;
  data.items.forEach(function (it) { sel[it.line_id] = v; if (!v) delete rs[it.line_id]; });
  data.weight_lines.forEach(function (x) { wv[x.line_id] = v ? Number(x.weight_g_remaining).toFixed(3) : ''; });
  render();
}

/* ===== التحقق والحفظ ===== */
function clearErr() { document.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); e.removeAttribute('aria-invalid'); }); $('banner').innerHTML = ''; }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, m) { er.push(m); if (!first) first = el; if (el) { el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); } }
  if (!party) bad($('d-psearch'), 'اختر ' + (kind === 'supplier' ? 'المورد' : 'العميل'));
  if (!/^\d{4}\/\d{2}\/\d{2}$/.test($('d-date').value)) bad($('d-date'), 'تاريخ المرتجع مطلوب');
  if (party && data) {
    if (!totals().cnt) bad($('tbLines'), 'حدّد قطعة واحدة على الأقل');
    data.items.forEach(function (it) { if (sel[it.line_id] && !rs[it.line_id]) bad(document.querySelector('.rs[data-id="' + it.line_id + '"]'), 'اختر سبب إرجاع ' + it.item_code); });
    data.weight_lines.forEach(function (x) {
      var v = parseFloat(wv[x.line_id]) || 0;
      if (v > x.weight_g_remaining + 0.0005) bad(document.querySelector('.wv[data-id="' + x.line_id + '"]'), 'الوزن المرتجع أكبر من المتاح (' + Number(x.weight_g_remaining).toFixed(3) + ' جم)');
      if (v > 0 && !wr[x.line_id]) bad(document.querySelector('.wr[data-id="' + x.line_id + '"]'), 'اختر سبب إرجاع الوزن');
    });
  }
  if (er.length) { banner('<b>تعذّر الحفظ.</b> ' + esc(er[0]) + (er.length > 1 ? ' <small>(+' + (er.length - 1) + ' أخرى)</small>' : '')); if (first && first.focus) first.focus(); }
  return er.length === 0;
}
function build() {
  var h = $('hid'); h.innerHTML = '';
  function add(n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; h.appendChild(i); }
  add('party_type', kind); add('party_id', party.id); add('return_date', $('d-date').value.replace(/\//g, '-')); add('notes', $('d-note').value);
  data.items.forEach(function (it) { if (sel[it.line_id]) { add('line_ids[]', it.line_id); add('reasons[' + it.line_id + ']', rs[it.line_id]); } });
  var k = 0;
  data.weight_lines.forEach(function (x) { var v = parseFloat(wv[x.line_id]) || 0; if (v > 0) { add('weight_lines[' + k + '][offer_voucher_line_id]', x.line_id); add('weight_lines[' + k + '][weight_g_returned]', v.toFixed(3)); add('weight_lines[' + k + '][reason]', wr[x.line_id]); k++; } });
}
function busy(on) { ['bSave', 'bPost'].forEach(function (id) { if ($(id)) $(id).disabled = on || (id === 'bPost' && !totals().cnt); }); document.body.style.cursor = on ? 'progress' : ''; }
function send(post) {
  if (submitting) return; submitting = true; build();
  if (post) { var a = document.createElement('input'); a.type = 'hidden'; a.name = 'post_immediately'; a.value = '1'; $('hid').appendChild(a); }
  busy(true);
  fetch($('frm').action, { method: 'POST', body: new FormData($('frm')), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 200 && x.j.redirect) { location.href = x.j.redirect; return; }
      submitting = false; busy(false);
      if (x.s === 422 && x.j.errors) { var m = Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; }); banner('<b>تعذّر الحفظ.</b> ' + esc(m[0]) + (m.length > 1 ? ' <small>(+' + (m.length - 1) + ' أخرى)</small>' : '')); return; }
      banner(x.s === 419 ? 'انتهت صلاحية الصفحة. حدّث الصفحة وأعد المحاولة.' : esc((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.'));
    }).catch(function () { submitting = false; busy(false); banner('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); });
}
function save(post) {
  if (submitting || !validate()) return;
  if (!post) { send(false); return; }
  var t = totals();
  GkUi.confirm('سيتم ترحيل المرتجع: إخراج ' + t.cnt + ' بند من مستودع العرض وتسجيل القيد العكسي بقيمة ' + f(t.tot) + ' ر.س. بعد الترحيل يمكن تصحيحه (بسبب مكتوب) فيُعاد بناء قيده. هل تريد المتابعة؟', { title: 'تأكيد الترحيل', ok: 'حفظ وترحيل', cancel: 'رجوع للتعديل' }).then(function (ok) { if (ok) send(true); });
}
function dirty() { return !!party || !!$('d-note').value; }
function leave() {
  if (!dirty() || submitting) { location.href = CFG.url.index; return; }
  GkUi.confirm('لم يُحفظ المرتجع. سيُتجاهل ما أدخلته.', { title: 'تجاهل التغييرات؟', ok: 'نعم، تجاهل', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } });
}

/* ===== الأحداث ===== */
$('kindSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b && b.dataset.k !== kind) setKind(b.dataset.k); });
var psI = $('d-psearch');
psI.addEventListener('input', function () { if (party) { party = null; $('d-party').value = ''; resetItems(); } pAct = -1; pSearch(); });
psI.addEventListener('focus', function () { if (psI.value.trim() && !party) pSearch(); });
psI.addEventListener('blur', function () { setTimeout(function () { $('d-pdd').hidden = true; }, 150); });
$('d-pdd').addEventListener('mousedown', function (e) { var b = e.target.closest('.fsa-dd__i'); if (b) { e.preventDefault(); pickParty(pRes[+b.dataset.p]); } });
$('tbLines').addEventListener('change', function (e) { var c = e.target; if (c.classList.contains('ck')) { sel[c.dataset.id] = c.checked; if (!c.checked) delete rs[c.dataset.id]; render(); } else if (c.classList.contains('rs')) { rs[c.dataset.id] = c.value; } });
$('tbLines').addEventListener('click', function (e) { var tr = e.target.closest('tr[data-id]'); if (tr && !e.target.closest('input,select,button')) { var c = tr.querySelector('.ck'); c.checked = !c.checked; c.dispatchEvent(new Event('change', { bubbles: true })); } });
$('tbWt').addEventListener('input', function (e) {
  if (!e.target.classList.contains('wv')) return;
  wv[e.target.dataset.id] = e.target.value.replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; });
  var x = data.weight_lines.filter(function (y) { return String(y.line_id) === e.target.dataset.id; })[0], v = parseFloat(wv[e.target.dataset.id]) || 0;
  var cell = $('wval-' + e.target.dataset.id); if (cell && x) cell.textContent = v > 0 ? f(weightValue(x, v)) : '—';
  paintTotals(); if ($('bPost')) $('bPost').disabled = !totals().cnt;
});
$('tbWt').addEventListener('change', function (e) { if (e.target.classList.contains('wr')) wr[e.target.dataset.id] = e.target.value; if (e.target.classList.contains('wv')) render(); });
$('bAll').addEventListener('click', function () { selAll(true); }); $('bNone').addEventListener('click', function () { selAll(false); }); $('ckAll').addEventListener('change', function () { selAll($('ckAll').checked); });
$('bSave').onclick = function () { save(false); };
if ($('bPost')) $('bPost').onclick = function () { save(true); };
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
window.addEventListener('pageshow', function (e) { if (e.persisted) submitting = false; });
window.addEventListener('beforeunload', function (e) { if (dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });
document.addEventListener('keydown', function (e) {
  var k = e.key, mod = e.ctrlKey || e.metaKey;
  if (GkUi.dialogOpen()) return;
  if (mod && e.code === 'KeyS') { e.preventDefault(); save(false); return; }
  if (e.code === 'F9') { if ($('bPost')) { e.preventDefault(); save(true); } return; }
  if (mod && e.code === 'KeyA' && !/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) { e.preventDefault(); selAll(true); return; }
  if (e.altKey && /^Digit[12]$/.test(e.code)) { e.preventDefault(); setKind(['supplier', 'customer'][+e.code.slice(5) - 1]); return; }
  if (k === 'Escape') { if (!$('d-pdd').hidden) { $('d-pdd').hidden = true; e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);
GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button', modal: function () { return GkUi.dialogOpen(); },
  enter: function (e, el) { if (el === psI && !$('d-pdd').hidden && pRes.length) { pickParty(pRes[pAct >= 0 ? pAct : 0]); return true; } return false; },
  arrow: function (e, el, dir) { if (el === psI && !$('d-pdd').hidden && pRes.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); pAct = Math.max(0, Math.min(pRes.length - 1, pAct + (dir === 'down' ? 1 : -1))); pDraw(); return true; } return false; }
});

/* ===== تهيئة ===== */
setKind(kind, true); render();
if (CFG.party) pickParty(CFG.party);
});
</script>
@endpush
