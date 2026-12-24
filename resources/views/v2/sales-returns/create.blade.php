{{-- V2 «مرتجع بيع جديد» — مبنية من docs/design-proposals/sales-returns/create/A-2-create-frame.html (التصميم المعتمد) على v2.layouts.gk.
     تُرسَل إلى نفس sales-returns.store بنفس أسماء الحقول القديمة (source_invoice_id، line_ids[]، weight_lines[i][...]).
     الحفظ بـfetch: أخطاء 422 تُعرض داخل الصفحة؛ النجاح يحوّل للوجهة. المبالغ نهائيًا يحسبها الخادم (المعروض هنا تقدير بسعر الفاتورة الأصلية).
     تُحمَّل تلقائيًا بدل sales-returns.create لمستخدمي V2 عبر V2ViewFinder. --}}
@extends('v2.layouts.gk')

@section('title', isset($salesReturn) ? 'تعديل مرتجع بيع' : 'مرتجع بيع جديد')

@php
    $editing = isset($salesReturn);
    $canPost = current_employee_can_route('sales-returns.post');
    $canPrint = ! $editing && current_employee_can_route('sales-returns.print');
    $dateVal = now()->format('Y/m/d');
    $cfg = [
        'canPost' => $canPost,
        'edit' => $editing ? [
            'date' => $salesReturn->return_date?->format('Y/m/d'), 'st' => $salesReturn->settlement_type, 'acct' => $salesReturn->cash_account_id, 'notes' => (string) $salesReturn->notes,
            'sel' => collect($initialItems ?? [])->pluck('line_id')->values(), 'wv' => collect($initialWeightLines ?? [])->mapWithKeys(fn ($w) => [$w['line_id'] => $w['weight_g_returned']]),
        ] : null,
        'source' => $sourceInvoice ? ['id' => $sourceInvoice->id, 'no' => $sourceInvoice->invoice_no, 'name' => $sourceInvoice->partyName(), 'date' => optional($sourceInvoice->created_at)->format('Y/m/d')] : null,
        'url' => [
            'invoices' => route('sales-returns.invoice-options'), 'items' => route('sales-returns.returnable-items'),
            'preview' => $canPost ? route('sales-returns.entry-preview') : null, 'store' => $editing ? route('sales-returns.update', $salesReturn) : route('sales-returns.store'), 'index' => route('sales-returns.index'),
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
.fsa-wrap{min-height:150px}
.pc-grid .ui-input{width:100%;min-width:0}
.pc-grid td{vertical-align:middle}
.pc-grid .is-invalid{border-color:var(--c-danger)!important;background:var(--c-danger-tint)}
.pc-grid tr.sel td{background:var(--c-tint,#f4f7fb)}
.pc-sum{font-size:12px;color:var(--c-muted)}
#d-dd{display:block;background:#fff;border:1px solid var(--c-line);border-radius:4px;box-shadow:0 6px 18px rgba(0,0,0,.12);max-height:260px;overflow:auto}
#d-dd[hidden]{display:none!important}
#d-dd .al-i{display:block!important;width:100%;padding:8px 12px;border-bottom:1px solid var(--c-line);color:var(--c-ink)!important;text-decoration:none!important;cursor:pointer}
#d-dd .al-i.is-act{background:var(--c-tint,#e8f0ff)}
#d-dd .al-i b{display:block!important;font-size:13px}
#d-dd .al-i span{display:block!important;color:var(--c-muted);font-size:12px}
#d-dd .al-hd{padding:8px 12px;font-weight:700}
#stSeg button{height:26px;padding:0 12px;border:1px solid #c3c9d3;border-radius:3px;background:#fff;font:inherit;cursor:pointer;white-space:nowrap}
#stSeg button[aria-pressed=true]{background:#0b7285;border-color:#0b7285;color:#fff}
#stSeg button:disabled{opacity:.45;cursor:not-allowed}
.sr-st{color:var(--c-muted)}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
    <div class="cmp-bar">
        <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('sales-returns.index') }}" class="cmp-bar__page">مرتجعات البيع</a>
        <div class="cmp-bar__tools" id="cmp-bar-tools">
            <div class="cbt cbt--page">
                <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
                <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $editing ? "تعديل مرتجع بيع ".$salesReturn->return_no : "مرتجع بيع جديد" }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مسودة</span></h1></div>
                <span class="cbt__sp"></span>
                <div class="ui-page-header__actions cbt__acts">
                    <a href="{{ $editing ? route('sales-returns.show', $salesReturn) : route('sales-returns.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
                    @if ($canPrint)
                    <button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bPrint" title="حفظ وطباعة (Ctrl+P)"><i data-ic="print" data-s="15" data-w="1.8"></i>حفظ وطباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></button>
                    @endif
                    <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ المسودة (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
                    @if ($canPost && ! $editing)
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
    <span><kbd dir="ltr">Alt+1…4</kbd> طريقة التسوية</span>
    <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
    @if ($canPost)<span><kbd dir="ltr">F9</kbd> حفظ وترحيل</span>@endif
    <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
@endsection

@section('gk_main')
<div class="cmp-sub p3e-page">
    <div id="banner"></div>
    <form class="p3-doc p3e p3e-fs" id="frm" novalidate onsubmit="return false">
        <section class="ui-card fsa-card" aria-label="بيانات المرتجع">
            <div class="p3e-grid fsa-head">
                <div class="fsa-c-cust fsa-cust">
                    <div class="ui-field" style="position:relative"><label for="d-q" class="ui-field__label">الفاتورة * <small class="dv-dim">(فواتير بيع مُرحَّلة فقط)</small></label>
                        <div class="ui-field__control"><input id="d-q" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-dd" placeholder="ابحث برقم الفاتورة أو اسم العميل..."></div>
                        <div id="d-dd" class="fsa-dd" role="listbox" hidden style="position:absolute;inset-inline:0;top:100%;z-index:40"></div>
                    </div>
                </div>
                <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ المرتجع *</label><input id="d-date" name="return_date" class="ui-input mono ease" value="{{ $dateVal }}" type="text" data-date></div>
            </div>
            <div id="invInfo" class="cmp-sub__hint" style="display:flex;flex-wrap:wrap;gap:4px 18px;margin:6px 0 0" hidden></div>
        </section>

        <section class="ui-card fsa-card" aria-label="التسوية">
            <div style="display:flex;flex-wrap:wrap;gap:10px 22px;align-items:flex-start;padding:4px 2px">
                <div class="ui-field" style="flex:1 1 100%"><label class="ui-field__label" id="d-stl">طريقة التسوية *</label>
                    <div class="ui-field__control"><span role="group" aria-labelledby="d-stl" id="stSeg" style="display:flex;gap:6px;flex-wrap:wrap"><button type="button" data-s="cash_refund" aria-pressed="true">رد المبلغ الآن</button><button type="button" data-s="receivable_reversal" aria-pressed="false">إلغاء مديونية قائمة</button><button type="button" data-s="customer_credit" aria-pressed="false">مبلغ مستحق للعميل</button><button type="button" data-s="reopen_reservation" aria-pressed="false">إعادة فتح الحجز</button></span></div>
                    <small class="cmp-sub__hint" id="stHint" style="margin:4px 0 0;display:block"></small></div>
                <div class="ui-field" id="rowAcct" style="flex:0 0 280px"><label for="d-acct" id="acctLbl" class="ui-field__label">يُردّ من حساب *</label><div class="ui-field__control"><select id="d-acct" name="cash_account_id" class="ui-input ease"><option value="">اختر صندوقًا أو حسابًا بنكيًا…</option>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div></div>
                <div style="flex:1 1 320px"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
                    <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000"></div></div></div>
            </div>
        </section>

        <section class="ui-card fsa-items" aria-label="القطع المرتجعة">
            <div class="fsa-tools p1c-tools">
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bAll"><i data-ic="check" data-s="14" data-w="2"></i>إرجاع كل القطع <kbd class="p3-kbd" dir="ltr">Ctrl+A</kbd></button>
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bNone"><i data-ic="x" data-s="14" data-w="2"></i>إلغاء التحديد</button>
                <span class="pc-sum" id="lineInfo"></span>
            </div>
            <div class="ui-table-wrap fsa-wrap">
                <table class="ui-table p3-lines fsa-grid pc-grid">
                    <thead><tr><th class="fsa-n"><input type="checkbox" id="ckAll" tabindex="-1" aria-label="تحديد الكل"></th><th style="width:120px">كود القطعة</th><th class="p3-wrap">القطعة</th><th class="fsa-c" style="width:70px">العيار</th><th class="fsa-c" style="width:90px">الوزن (جم)</th><th class="fsa-c" style="width:110px">سعر البيع بالفاتورة</th><th class="fsa-c" style="width:100px">الضريبة</th><th class="fsa-c" style="width:140px">حالة القطعة</th></tr></thead>
                    <tbody id="tbLines"></tbody>
                </table>
            </div>
            <div id="wtBox" hidden>
                <p class="cmp-sub__hint" style="margin:6px 12px 2px"><b>ذهب بالوزن</b> — يُدخل الوزن المرتجع لكل سطر (لا يتجاوز المتاح من الفاتورة).</p>
                <div class="ui-table-wrap fsa-wrap"><table class="ui-table p3-lines fsa-grid pc-grid">
                    <thead><tr><th class="fsa-n">#</th><th class="p3-wrap">التصنيف</th><th class="fsa-c" style="width:110px">وزن الفاتورة</th><th class="fsa-c" style="width:110px">مرتجع سابقًا</th><th class="fsa-c" style="width:110px">المتاح</th><th class="fsa-c" style="width:130px">الوزن المرتجع (جم)</th><th class="fsa-c" style="width:110px">الضريبة</th></tr></thead>
                    <tbody id="tbWt"></tbody></table></div>
            </div>
            <p id="emptyHint" class="cmp-sub__hint" style="margin:10px 14px">اختر فاتورة بيع مُرحَّلة لتظهر قطعها القابلة للإرجاع. المرتجع يخص فاتورة واحدة فقط.</p>
        </section>

        @if ($canPost)
        <details class="ui-card p1c-fold sec-tint sec-tint--end p3e-fold" id="entryBox">
            <summary data-nav-stop tabindex="0"><span><i data-ic="book" data-s="16" data-w="1.8"></i>معاينة القيد الآلي</span><span class="muted" style="font-weight:400;font-size:12px">عرض</span></summary>
            <p class="cmp-sub__hint" style="margin:0 0 10px;display:flex;gap:10px;align-items:center">يُحسب بنفس منطق الترحيل دون حفظ أي شيء، ويُنشأ القيد الفعلي عند الترحيل فقط ولا يُنشأ للمسودة أبدًا. <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="pvRefresh">تحديث المعاينة</button><span id="pvNote" hidden style="color:var(--c-danger)">تغيّر المرتجع بعد آخر معاينة — اضغط «تحديث المعاينة».</span></p>
            <div class="erp-entry erp-entry--stack" id="entry" data-nav-skip><p class="cmp-sub__hint">حدّد قطعًا لترى معاينة القيد.</p></div>
        </details>
        @endif

        <section class="ui-card p3e-bar fsa-bar" aria-label="التسوية والإجماليات">
            <div class="fsa-pay">
                <div class="fsa-pay__grp"><span class="fsa-pay__lbl">التسوية</span><span id="payTxt" class="pc-sum" style="color:var(--c-ink)"></span></div>
                <span class="fsa-sp"></span>
                <dl class="fsa-tot">
                    <div><dt>عدد القطع</dt><dd class="mono" id="tCnt">0</dd></div>
                    <div id="tDepW" hidden><dt>عربون معاد</dt><dd class="mono" id="tDep">0.00</dd></div>
                    <div><dt>قيمة القطع المرتجعة</dt><dd class="mono" id="tNet">0.00</dd></div>
                    <div id="tVatW" hidden><dt>الضريبة المردودة</dt><dd class="mono" id="tVat">0.00</dd></div>
                </dl>
                <span class="fsa-sep"></span>
                <div class="fsa-grand"><small>قيمة المرتجع</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
            </div>
            <p class="cmp-sub__hint" style="margin:6px 0 0">يُحسب المرتجع بسعر الفاتورة الأصلية؛ المبلغ النهائي يحسبه الخادم عند الحفظ.</p>
        </section>
    </form>
</div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
'use strict';
var CFG = @json($cfg);
var $ = function (s) { return document.getElementById(s); };
var f = function (n) { return (Math.round((n + Number.EPSILON) * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
var r2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
var HINT = {
  cash_refund: 'يُردّ المبلغ الآن من الصندوق أو البنك المختار (لا يتجاوز ما دفعه العميل على هذه الفاتورة).',
  receivable_reversal: 'يُخصم من المديونية القائمة على الفاتورة دون حركة نقدية.',
  customer_credit: 'يُسجَّل مبلغًا مستحقًا للعميل (رصيد دائن) يُصرف أو يُخصم لاحقًا.',
  reopen_reservation: 'مرتجع كامل للفاتورة فقط: يُعاد فتح الحجز ويُردّ العربون.'
};
var inv = null, items = [], wts = [], st = 'cash_refund', sel = {}, rs = {}, wv = {}, wr = {}, submitting = false, loading = 0;

/* ===== بحث الفاتورة ===== */
var dd = $('d-dd'), q = $('d-q'), res = [], act = -1, qTimer = null, qCtl = null;
function ddDraw() {
  dd.innerHTML = res.length ? res.map(function (x, i) { return '<a href="#" class="al-i' + (i === act ? ' is-act' : '') + '" data-i="' + i + '"><b>' + esc(x.number) + ' <small class="mono">' + esc(x.date || '') + '</small></b><span>' + esc(x.name) + ' · ' + f(x.total) + ' ر.س · ' + esc(x.pay) + '</span></a>'; }).join('') : '<div class="al-hd">لا توجد فاتورة مُرحَّلة مطابقة</div>';
  dd.hidden = false; q.setAttribute('aria-expanded', 'true');
}
function ddClose() { dd.hidden = true; q.setAttribute('aria-expanded', 'false'); }
function search(term) {
  clearTimeout(qTimer);
  qTimer = setTimeout(function () {
    if (qCtl) qCtl.abort(); qCtl = new AbortController();
    fetch(CFG.url.invoices + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: qCtl.signal }).then(function (r) { return r.json(); }).then(function (d) { res = d || []; act = res.length ? 0 : -1; ddDraw(); }).catch(function () {});
  }, term ? 220 : 0);
}
q.addEventListener('focus', function () { if (!inv) search(q.value.trim()); });
q.addEventListener('input', function () { if (inv) { inv = null; items = []; wts = []; sel = {}; rs = {}; wv = {}; wr = {}; $('invInfo').hidden = true; $('emptyHint').hidden = false; syncReopen(); render(); } search(q.value.trim()); });
q.addEventListener('keydown', function (e) {
  if (dd.hidden || !res.length) return;
  if (e.key === 'ArrowDown') { e.preventDefault(); e.stopPropagation(); act = Math.min(res.length - 1, act + 1); ddDraw(); }
  else if (e.key === 'ArrowUp') { e.preventDefault(); e.stopPropagation(); act = Math.max(0, act - 1); ddDraw(); }
  else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); if (res[act]) pick(res[act].id); }
}, true);
dd.addEventListener('mousedown', function (e) { var a = e.target.closest('[data-i]'); if (a) { e.preventDefault(); pick(res[+a.dataset.i].id); } });
document.addEventListener('click', function (e) { if (!e.target.closest('#d-dd') && e.target !== q) ddClose(); });

/* ===== اختيار الفاتورة وتحميل قطعها ===== */
function pick(id) {
  ddClose(); var my = ++loading;
  $('emptyHint').textContent = 'جارٍ تحميل قطع الفاتورة…'; $('emptyHint').hidden = false;
  fetch(CFG.url.items + '?invoice_id=' + id, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { if (!r.ok) throw r; return r.json(); })
    .then(function (d) {
      if (my !== loading) return;
      inv = (d.invoices || [])[0]; if (!inv) { banner('تعذّر تحميل الفاتورة.'); return; }
      items = d.items || []; wts = d.weight_lines || []; sel = {}; rs = {}; wv = {}; wr = {};
      if (CFG.edit) { CFG.edit.sel.forEach(function (id) { sel[id] = true; }); Object.keys(CFG.edit.wv).forEach(function (id) { wv[id] = CFG.edit.wv[id]; }); }
      q.value = inv.invoice_no + ' — ' + inv.party;
      var info = '<span>العميل: <b>' + esc(inv.party) + '</b></span><span>تاريخ الفاتورة: <b class="mono">' + esc(inv.date) + '</b></span><span>إجمالي الفاتورة: <b class="mono">' + f(inv.total) + '</b></span><span>الدفع: <b>' + esc(inv.pay) + '</b></span>';
      if (inv.reservation) info += '<span>حجز مرتبط: <b class="mono">' + esc(inv.reservation.no) + '</b> · عربون <b class="mono">' + f(inv.reservation.deposit) + '</b></span>';
      $('invInfo').innerHTML = info; $('invInfo').hidden = false;
      $('emptyHint').textContent = 'لا توجد قطع قابلة للإرجاع في هذه الفاتورة (أُرجعت سابقًا أو لم تعد مباعة).'; $('emptyHint').hidden = !!(items.length || wts.length);
      clearErr(); syncReopen(); syncAcct(); render();
    })
    .catch(function () { if (my === loading) { $('emptyHint').textContent = 'تعذّر تحميل قطع الفاتورة، حاول مرة أخرى.'; $('emptyHint').hidden = false; } });
}
function syncReopen() {
  var b = document.querySelector('#stSeg [data-s="reopen_reservation"]'), ok = !!(inv && inv.reservation);
  b.disabled = !ok; b.title = ok ? '' : (inv ? 'الفاتورة غير مرتبطة بحجز بعربون' : 'اختر الفاتورة أولًا');
  if (!ok && st === 'reopen_reservation') setSt('cash_refund');
}
function needAcct() { return st === 'cash_refund' || (st === 'reopen_reservation' && !!(inv && inv.paid_now)); }
function syncAcct() { $('rowAcct').hidden = !needAcct(); $('acctLbl').textContent = st === 'cash_refund' ? 'يُردّ من حساب *' : 'يُردّ باقي المبلغ من حساب *'; }
function setSt(s) {
  st = s; document.querySelectorAll('#stSeg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.s === s)); });
  $('stHint').textContent = HINT[s]; syncAcct(); render(); schedulePreview();
}

/* ===== الحساب (تقدير بسعر الفاتورة؛ النهائي من الخادم) ===== */
function wAmount(x, v) { var ratio = x.weight_g > 0 ? v / x.weight_g : 0; return { net: r2(x.net * ratio), tax: r2(x.tax * ratio) }; }
function totals() {
  var c = 0, net = 0, tax = 0;
  items.forEach(function (l) { if (sel[l.line_id]) { c++; net += l.cost; tax += l.tax || 0; } });
  wts.forEach(function (x) { var v = parseFloat(wv[x.line_id]) || 0; if (v > 0) { c++; var a = wAmount(x, v); net += a.net; tax += a.tax; } });
  net = r2(net); tax = r2(tax);
  return { cnt: c, net: net, tax: tax, dep: (st === 'reopen_reservation' && inv && inv.reservation) ? Math.min(inv.reservation.deposit, r2(net + tax)) : 0, tot: r2(net + tax) };
}
function allSel() { return !!inv && (items.length + wts.length) > 0 && items.every(function (l) { return sel[l.line_id]; }) && wts.every(function (x) { return (parseFloat(wv[x.line_id]) || 0) >= x.weight_g_remaining - 1e-9; }); }

function row(l) {
  var on = !!sel[l.line_id];
  return '<tr data-id="' + l.line_id + '"' + (on ? ' class="sel"' : '') + '><td class="fsa-n"><input type="checkbox" class="ck" data-id="' + l.line_id + '"' + (on ? ' checked' : '') + ' aria-label="إرجاع ' + esc(l.name) + '"></td><td class="mono">' + esc(l.item_code) + '</td><td>' + esc(l.name) + '</td><td class="fsa-c mono">' + esc(l.karat || '—') + '</td><td class="fsa-c mono">' + (+l.weight_g).toFixed(3) + '</td><td class="fsa-c mono">' + f(l.cost) + '</td><td class="fsa-c mono">' + f(l.tax || 0) + '</td><td class="fsa-c"><span class="sr-st">' + (on ? (st === 'reopen_reservation' && inv && inv.reservation ? 'ستعود محجوزة' : 'ستعود للمخزون') : 'مباعة') + '</span></td></tr>';
}
function wrow(x, i) {
  var v = parseFloat(wv[x.line_id]) || 0;
  return '<tr data-id="' + x.line_id + '"' + (v > 0 ? ' class="sel"' : '') + '><td class="fsa-n">' + (i + 1) + '</td><td>' + esc(x.category_name || '—') + (x.karat ? ' <small class="dv-dim">عيار ' + esc(x.karat) + '</small>' : '') + '</td><td class="fsa-c mono">' + (+x.weight_g).toFixed(3) + '</td><td class="fsa-c mono">' + (+x.weight_g_returned_before).toFixed(3) + '</td><td class="fsa-c mono">' + (+x.weight_g_remaining).toFixed(3) + '</td><td class="fsa-c"><input class="ui-input mono wv" data-id="' + x.line_id + '" dir="ltr" inputmode="decimal" value="' + esc(wv[x.line_id] || '') + '" placeholder="0.000"></td><td class="fsa-c mono" id="wtx' + x.line_id + '">' + f(v > 0 ? wAmount(x, v).tax : 0) + '</td></tr>';
}
function paintTotals() {
  var t = totals();
  $('tCnt').textContent = t.cnt; $('tNet').textContent = f(t.net); $('tTot').textContent = f(t.tot);
  $('tVatW').hidden = !t.tax; $('tVat').textContent = f(t.tax); $('tDepW').hidden = !t.dep; $('tDep').textContent = f(t.dep);
  $('lineInfo').textContent = inv ? (t.cnt + ' من ' + (items.length + wts.length) + ' بند محدّد') : '';
  if ($('bPost')) $('bPost').disabled = !t.cnt;
  return t;
}
function render() {
  var a = $('d-acct'), acc = a.selectedOptions[0];
  $('tbLines').innerHTML = inv ? items.map(row).join('') : '';
  $('wtBox').hidden = !(inv && wts.length); $('tbWt').innerHTML = inv ? wts.map(wrow).join('') : '';
  $('ckAll').checked = allSel();
  paintTotals();
  $('payTxt').textContent = st === 'cash_refund' ? 'رد نقدي — ' + (acc && acc.value ? acc.textContent : 'اختر الحساب') : ({ receivable_reversal: 'إلغاء مديونية قائمة على الفاتورة', customer_credit: 'مبلغ مستحق للعميل', reopen_reservation: 'إعادة فتح الحجز مع إرجاع العربون' })[st];
}

/* ===== الأخطاء ===== */
function clearErr() { document.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); }); $('banner').innerHTML = ''; }
function mark(el) { if (el) el.classList.add('is-invalid'); }
function banner(msg, extra) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> ' + esc(msg) + (extra ? ' <small>(+' + extra + ' أخرى)</small>' : '') + '</p></div>'; ghyIcons($('banner')); window.scrollTo(0, 0); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, m) { er.push(m); mark(el); if (!first && el) first = el; }
  if (!inv) bad(q, 'اختر فاتورة البيع');
  else {
    var t = totals();
    if (!t.cnt) bad($('tbLines'), 'حدّد قطعة واحدة على الأقل');
    wts.forEach(function (x) {
      var v = parseFloat(wv[x.line_id]) || 0;
      if (v > x.weight_g_remaining + 1e-9) bad(document.querySelector('.wv[data-id="' + x.line_id + '"]'), 'الوزن المرتجع أكبر من المتاح (' + (+x.weight_g_remaining).toFixed(3) + ' جم)');
    });
    if (needAcct() && !$('d-acct').value) bad($('d-acct'), 'اختر حساب الرد');
    if (st === 'reopen_reservation' && !allSel()) bad($('bAll'), 'إعادة فتح الحجز تتطلب مرتجعًا كاملًا للفاتورة');
  }
  if (er.length) { banner(er[0], er.length > 1 ? er.length - 1 : 0); if (first && first.focus) first.focus(); }
  return er.length === 0;
}
function showServerErrors(errs) {
  clearErr(); var msgs = [];
  Object.keys(errs).forEach(function (k) {
    var m = errs[k][0], e;
    msgs.push(m);
    if ((e = /^weight_lines\.(\d+)\.(\w+)$/.exec(k))) { var ids = Object.keys(wv).filter(function (i) { return (parseFloat(wv[i]) || 0) > 0; }); var id = ids[+e[1]]; mark(document.querySelector('.wv[data-id="' + id + '"]')); }
    else if (k === 'cash_account_id') mark($('d-acct'));
    else if (k === 'return_date') mark($('d-date'));
  });
  banner(msgs[0] || 'راجع الحقول المعلَّمة', msgs.length > 1 ? msgs.length - 1 : 0);
}

/* ===== بناء النموذج للإرسال (يطابق حقول store القديمة) ===== */
function buildFD() {
  var fd = new FormData();
  fd.append('source_invoice_id', inv.id);
  if (CFG.edit) fd.append('_method', 'PUT');
  fd.append('return_date', String($('d-date').value).replace(/\//g, '-'));
  fd.append('settlement_type', st);
  if (needAcct()) fd.append('cash_account_id', $('d-acct').value);
  fd.append('notes', $('d-note').value);
  items.forEach(function (l) { if (sel[l.line_id]) { fd.append('line_ids[]', l.line_id); } });
  var i = 0; wts.forEach(function (x) { var v = parseFloat(wv[x.line_id]) || 0; if (v > 0) { fd.append('weight_lines[' + i + '][sales_invoice_line_id]', x.line_id); fd.append('weight_lines[' + i + '][weight_g_returned]', v); i++; } });
  return fd;
}
function busy(on) { ['bSave', 'bPost', 'bPrint'].forEach(function (id) { if ($(id)) $(id).disabled = on ? true : (id === 'bPost' ? !totals().cnt : false); }); document.body.style.cursor = on ? 'progress' : ''; }
function send(post, print) {
  if (submitting) return; submitting = true;
  var fd = buildFD(); if (post) fd.append('post_after_save', '1'); if (print) fd.append('print_after_save', '1');
  busy(true);
  fetch(CFG.url.store, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': @json(csrf_token()) }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 200 && x.j.redirect) { submitting = true; location.href = x.j.redirect; return; }
      submitting = false; busy(false);
      if (x.s === 422 && x.j.errors) { showServerErrors(x.j.errors); return; }
      banner(x.s === 419 ? 'انتهت صلاحية الصفحة. حدّث الصفحة وأعد المحاولة.' : ((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.'));
    }).catch(function () { submitting = false; busy(false); banner('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); });
}
function save(post, print) {
  if (submitting || !validate()) return;
  if (!post) { send(false, print); return; }
  var t = totals();
  GkUi.confirm('سيتم ترحيل المرتجع: إعادة ' + t.cnt + ' بند للمخزون وتسجيل القيد بقيمة ' + f(t.tot) + ' ر.س (' + $('payTxt').textContent + '). لا يُعدَّل المرتجع بعد الترحيل. هل تريد المتابعة؟', { title: 'تأكيد الترحيل', ok: 'حفظ وترحيل', cancel: 'رجوع للتعديل', tone: 'info' }).then(function (ok) { if (ok) send(true, print); });
}
function dirty() { return !!inv || !!$('d-note').value; }
function leave() { if (!dirty() || submitting) { location.href = CFG.url.index; return; } GkUi.confirm('لم يُحفظ المرتجع. سيُتجاهل ما أدخلته.', { title: 'تجاهل التغييرات؟', ok: 'نعم، تجاهل', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } }); }

/* ===== معاينة القيد (محاكاة بحتة على الخادم) ===== */
var pvLast = 0, pvDirty = false, pvSeq = 0;
function schedulePreview() { var b = $('entryBox'); if (!b || !b.open || !pvLast) return; pvDirty = true; if ($('pvNote')) $('pvNote').hidden = false; }
function runPreview() {
  var box = $('entry'); if (!box) return;
  var wait = 3000 - (Date.now() - pvLast); if (pvLast && wait > 0) { GkUi.toast('انتظر ' + Math.ceil(wait / 1000) + ' ثوانٍ قبل تحديث المعاينة'); return; }
  pvLast = Date.now(); pvDirty = false; $('pvNote').hidden = true;
  if (!inv || !totals().cnt) { box.innerHTML = '<p class="cmp-sub__hint">حدّد قطعًا لترى معاينة القيد.</p>'; return; }
  var seq = ++pvSeq; box.innerHTML = '<p class="cmp-sub__hint">جارٍ الحساب…</p>';
  fetch(CFG.url.preview, { method: 'POST', body: buildFD(), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': @json(csrf_token()) }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); })
    .then(function (x) {
      if (seq !== pvSeq) return;
      if (!x.ok) { var msg = x.j && x.j.errors ? Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0] : (x.j && x.j.message) || 'تعذّرت المعاينة'; box.innerHTML = '<p class="cmp-sub__hint">لا يمكن إظهار القيد الآن: ' + esc(msg) + '</p>'; return; }
      box.innerHTML = x.j.lines.map(function (l) { return '<div><b>' + (l.debit > 0 ? 'مدين' : 'دائن') + '</b><span>' + esc((l.code ? l.code + ' · ' : '') + (l.account || '')) + '</span><span class="mono">' + f(l.debit > 0 ? l.debit : l.credit) + '</span></div>'; }).join('') + '<p class="cmp-sub__hint" style="margin:8px 0 0">معاينة فقط — رقم المرتجع ورقم القيد يُحدَّدان عند الحفظ/الترحيل. قيمة المرتجع بحسب الخادم: <b class="mono">' + f(x.j.total) + '</b> ر.س.</p>';
    }).catch(function () { if (seq === pvSeq) box.innerHTML = '<p class="cmp-sub__hint">تعذّرت المعاينة.</p>'; });
}
if ($('entryBox')) {
  $('entryBox').addEventListener('toggle', function () { if (this.open && (!pvLast || pvDirty)) runPreview(); });
  $('pvRefresh').addEventListener('click', function (e) { e.preventDefault(); runPreview(); });
}

/* ===== أحداث ===== */
$('stSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b && !b.disabled) setSt(b.dataset.s); });
$('d-acct').addEventListener('change', function () { render(); schedulePreview(); });
$('d-date').addEventListener('change', schedulePreview);
$('tbLines').addEventListener('change', function (e) {
  var c = e.target;
  if (c.classList.contains('ck')) { sel[c.dataset.id] = c.checked; render(); schedulePreview(); }
});
$('tbWt').addEventListener('input', function (e) { if (e.target.classList.contains('wv')) { wv[e.target.dataset.id] = e.target.value; paintTotals(); var x = wts.filter(function (q) { return String(q.line_id) === e.target.dataset.id; })[0], t = $('wtx' + e.target.dataset.id); if (x && t) t.textContent = f((parseFloat(e.target.value) || 0) > 0 ? wAmount(x, parseFloat(e.target.value)).tax : 0); } });
$('tbWt').addEventListener('change', function (e) {
  if (e.target.classList.contains('wv')) { var v = parseFloat(e.target.value); if (isNaN(v) || v < 0) { e.target.value = ''; wv[e.target.dataset.id] = ''; } render(); }
  schedulePreview();
});
function selAll(v) {
  if (!inv) return;
  items.forEach(function (l) { sel[l.line_id] = v; });
  wts.forEach(function (x) { wv[x.line_id] = v ? (+x.weight_g_remaining).toFixed(3) : ''; });
  render(); schedulePreview();
}
$('bAll').addEventListener('click', function () { selAll(true); }); $('bNone').addEventListener('click', function () { selAll(false); });
$('ckAll').addEventListener('change', function () { selAll($('ckAll').checked); });
$('bSave').addEventListener('click', function () { save(false); });
if ($('bPost')) $('bPost').addEventListener('click', function () { save(true); });
if ($('bPrint')) $('bPrint').addEventListener('click', function () { save(false, true); });
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
window.addEventListener('beforeunload', function (e) { if (dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });
window.addEventListener('pageshow', function (e) { if (e.persisted) submitting = false; });

document.addEventListener('keydown', function (e) {
  var k = e.key, c = e.code, mod = e.ctrlKey || e.metaKey, tg = e.target;
  if (GkUi.dialogOpen()) return;
  if (mod && c === 'KeyS') { e.preventDefault(); save(false); return; }
  if (mod && c === 'KeyP') { e.preventDefault(); if ($('bPrint')) save(false, true); return; }
  if (c === 'F9') { e.preventDefault(); if ($('bPost')) save(true); return; }
  if (mod && c === 'KeyA' && !/INPUT|SELECT|TEXTAREA/.test(tg.tagName)) { e.preventDefault(); selAll(true); return; }
  if (e.altKey && /^Digit[1-4]$/.test(c)) { e.preventDefault(); var b = document.querySelectorAll('#stSeg button')[+c.slice(5) - 1]; if (b && !b.disabled) setSt(b.dataset.s); return; }
  if ((k === ' ' || c === 'Space') && tg.closest && tg.closest('#tbLines tr') && !/INPUT|SELECT|TEXTAREA|BUTTON/.test(tg.tagName)) { e.preventDefault(); var ck = tg.closest('tr').querySelector('.ck'); if (ck) { ck.checked = !ck.checked; ck.dispatchEvent(new Event('change', { bubbles: true })); } return; }
  if (k === 'Escape') { if (!dd.hidden) { ddClose(); e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);
GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button',
  modal: function () { return GkUi.dialogOpen(); },
  enter: function (e, el) { if (el === q) { if (!dd.hidden && res[act]) { pick(res[act].id); return true; } } return false; },
  arrow: function (e, el, dir) { if (el === q && !dd.hidden && res.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); act = Math.max(0, Math.min(res.length - 1, act + (dir === 'down' ? 1 : -1))); ddDraw(); return true; } return false; }
});

/* ===== تهيئة ===== */
setSt(CFG.edit ? CFG.edit.st : 'cash_refund');
if (CFG.edit) { $('d-date').value = CFG.edit.date || $('d-date').value; $('d-note').value = CFG.edit.notes || ''; if (CFG.edit.acct) $('d-acct').value = CFG.edit.acct; q.readOnly = true; }
if (!CFG.edit) syncReopen();
if (CFG.source) { q.value = CFG.source.no + ' — ' + CFG.source.name; pick(CFG.source.id); }
else q.focus();
});
</script>
@endpush
