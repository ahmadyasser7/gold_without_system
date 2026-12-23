{{-- V2 «إنشاء مرتجع سند أمانة» — مبنية من docs/design-proposals/consignment-returns/create/A-2-create-frame.html على v2.layouts.gk.
     تُرسل إلى quotation-returns.store (أو update عند التعديل — edit.blade.php يمتد من هذه الصفحة) بنفس أسماء الحقول القديمة
     (party_id, return_date, notes, line_ids[]) بـfetch: أخطاء 422 داخل الصفحة والنجاح يحوّل للمرتجع.
     لا قيد ولا تسوية: المرتجع يحرّر الحجز فقط. سبب الإرجاع إلزامي لكل قطعة. تُحمَّل تلقائيًا بدل quotation-returns.create لمستخدمي V2. --}}
@extends('v2.layouts.gk')

@php
    $editing = isset($quotationReturn);
@endphp

@section('title', $editing ? 'تعديل مرتجع أمانة '.$quotationReturn->return_no : 'مرتجع أمانة جديد')

@php
    $canPost = current_employee_can_route('quotation-returns.post');
    $reasonsList = ['تغيير رأي العميل', 'السعر أعلى من المتوقع', 'غير مناسبة للمقاس', 'عيب في القطعة', 'انتهاء مدة الأمانة', 'أخرى'];
    $preQuotation = $selectedQuotation ?? null;
    $preSelected = [];
    $preReasons = [];
    if ($editing) {
        foreach (($initialItems ?? []) as $it) {
            $preSelected[] = (int) $it['line_id'];
        }
        $preReasons = collect($selectedReasons ?? [])->map(fn ($r) => (string) $r)->all();
    }
    $dateVal = str_replace('-', '/', old('return_date', $editing ? $quotationReturn->return_date->format('Y-m-d') : now()->format('Y-m-d')));
    $cfg = [
        'editing' => $editing,
        'reasons' => $reasonsList,
        'quotation' => $preQuotation,
        'selected' => $preSelected,
        'reasonsBy' => (object) $preReasons,
        'canPost' => $canPost,
        'url' => ['options' => route('quotation-returns.quotation-options'), 'index' => route('quotation-returns.index'), 'except' => $editing ? $quotationReturn->id : null],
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
.gk-root .ui-date__chev{display:none}
.gk-root .ui-field--date .ui-date .ui-input.ui-date__text{padding-left:44px!important;padding-right:10px}
.gk-root .ui-field--date .ui-date__btn{left:4px}
.fsa-bar{position:static}@media (min-height:900px){.fsa-bar{position:sticky;bottom:0}}
.fsa-wrap{min-height:150px}
.pc-sum{font-size:12px;color:var(--c-muted)}
.sv-pick{position:relative}
.sv-pick .fsa-dd{position:absolute;inset-inline:0;top:100%;z-index:30}
.qr-info{display:flex;flex-wrap:wrap;gap:6px 18px;font-size:12.5px;margin-top:8px;color:var(--c-ink)}
.qr-grid td{vertical-align:middle}
.qr-grid tr.sel td{background:var(--c-tint,#f4f7fb)}
.qr-grid .is-invalid{border-color:var(--c-danger)!important;outline:1px solid var(--c-danger)}
.qr-grid select.ui-input{width:100%;min-width:0}
.qr-empty{padding:18px;text-align:center;color:var(--c-muted);font-size:13px}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
    <div class="cmp-bar">
        <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('quotation-returns.index') }}" class="cmp-bar__page">مرتجعات الأمانة</a>
        <div class="cmp-bar__tools" id="cmp-bar-tools">
            <div class="cbt cbt--page">
                <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
                <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $editing ? 'تعديل مرتجع أمانة '.$quotationReturn->return_no : 'مرتجع أمانة جديد' }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مسودة</span></h1></div>
                <span class="cbt__sp"></span>
                <div class="ui-page-header__actions cbt__acts">
                    <a href="{{ $editing ? route('quotation-returns.show', $quotationReturn) : route('quotation-returns.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
                    <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ كمسودة (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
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

    <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ $editing ? route('quotation-returns.update', $quotationReturn) : route('quotation-returns.store') }}" novalidate>
        @csrf
        @if ($editing)@method('PUT')@endif
        <div id="hid"></div>
        <input type="hidden" name="party_id" id="h-party" value="">

        <section class="ui-card fsa-card" aria-label="بيانات المرتجع">
            <div class="p3e-grid fsa-head">
                <div class="fsa-c-cust fsa-cust">
                    <div class="ui-field sv-pick"><label for="d-q" class="ui-field__label">سند الأمانة * <small style="font-weight:400">(سندات سارية فيها قطع محجوزة فقط)</small></label>
                        <div class="ui-field__control"><input id="d-q" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-qdd" placeholder="ابحث برقم السند أو اسم العميل…"></div>
                        <div class="fsa-dd" id="d-qdd" role="listbox" hidden></div></div>
                </div>
                <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ المرتجع *</label><input id="d-date" name="return_date" class="ui-input mono ease" value="{{ $dateVal }}" type="text" data-date></div>
            </div>
            <div class="qr-info" id="qInfo" hidden></div>
        </section>

        <section class="ui-card fsa-card" aria-label="ملاحظات">
            <div class="p3e-grid fsa-more">
                <div class="fsa-m-w"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
                    <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000" value="{{ old('notes', $editing ? $quotationReturn->reason : '') }}"></div></div></div>
            </div>
            <p class="cmp-sub__hint" style="margin:6px 0 0">لا توجد تسوية مالية: المرتجع يحرّر حجز القطع فقط لتعود متاحة للبيع، ولا يُنشئ قيدًا محاسبيًا.</p>
        </section>

        <section class="ui-card fsa-items" aria-label="القطع المحجوزة">
            <div class="fsa-tools p1c-tools">
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bAll"><i data-ic="check" data-s="16" data-w="2"></i>إرجاع كل قطع السند <kbd class="p3-kbd" dir="ltr">Ctrl+A</kbd></button>
                <button class="ui-btn ui-btn--plain ui-btn--sm" data-nav-stop type="button" id="bNone"><i data-ic="x" data-s="16" data-w="2"></i>إلغاء التحديد</button>
                <span class="pc-sum" id="lineInfo"></span>
            </div>
            <div class="ui-table-wrap fsa-wrap">
                <table class="ui-table p3-lines fsa-grid qr-grid">
                    <thead><tr><th class="fsa-n"><input type="checkbox" id="ckAll" aria-label="تحديد الكل"></th><th style="width:120px">كود القطعة</th><th class="p3-wrap">القطعة</th><th class="fsa-c" style="width:70px">العيار</th><th class="fsa-c" style="width:90px">الوزن (جم)</th><th class="fsa-c" style="width:110px">قيمة الحجز</th><th class="fsa-c" style="width:150px">حالة القطعة</th></tr></thead>
                    <tbody id="tbLines"></tbody>
                </table>
                <p class="qr-empty" id="emptyHint">اختر سند الأمانة لتظهر قطعه المحجوزة، ثم حدّد القطع المراد إرجاعها واختر سبب كل قطعة.</p>
            </div>
        </section>

        <section class="ui-card p3e-bar fsa-bar" aria-label="الأثر والإجماليات">
            <div class="fsa-pay">
                <div class="fsa-pay__grp"><span class="fsa-pay__lbl">الأثر</span><span class="pc-sum" style="color:var(--c-ink)" id="payTxt">حدّد القطع المراد تحريرها</span></div>
                <span class="fsa-sp"></span>
                <dl class="fsa-tot">
                    <div><dt>عدد القطع</dt><dd class="mono" id="tCnt">0</dd></div>
                    <div><dt>الوزن (جم)</dt><dd class="mono" id="tW">0.000</dd></div>
                </dl>
                <span class="fsa-sep"></span>
                <div class="fsa-grand"><small>قيمة الحجز المحرَّر</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
            </div>
            <p class="cmp-sub__hint" style="margin:6px 0 0">القيمة للعلم فقط (مجموع الأسعار المتفق عليها في السند)؛ لا تُسجَّل مبالغ على المرتجع.</p>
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
var f = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
var Q = null, sel = {}, rs = {}, submitting = false, errs = {};
var qi = $('d-q'), qd = $('d-qdd'), qres = [], qact = -1, qt, qctl = null;

function totals() { var c = 0, v = 0, w = 0; if (Q) Q.lines.forEach(function (l) { if (sel[l.id]) { c++; v += l.price; w += l.w; } }); return { cnt: c, val: v, w: w }; }
function allSel() { return !!Q && Q.lines.length > 0 && Q.lines.every(function (l) { return sel[l.id]; }); }
function render() {
  var t = totals(), h = '';
  if (Q) Q.lines.forEach(function (l) {
    var on = !!sel[l.id];
    h += '<tr data-id="' + l.id + '"' + (on ? ' class="sel"' : '') + '><td class="fsa-n"><input type="checkbox" class="ck" data-id="' + l.id + '"' + (on ? ' checked' : '') + ' aria-label="إرجاع ' + esc(l.code) + '"></td><td class="mono">' + esc(l.code) + '</td><td class="p3-wrap">' + esc(l.name) + '</td><td class="fsa-c mono">' + esc(l.karat || '—') + '</td><td class="fsa-c mono">' + (l.w ? Number(l.w).toFixed(3) : '—') + '</td><td class="fsa-c mono">' + f(l.price) + '</td>'
      + '<td class="fsa-c"><span class="dv-dim">' + (on ? 'ستُحرَّر للمخزون' : 'محجوزة للعميل') + '</span></td></tr>';
  });
  $('tbLines').innerHTML = h; $('ckAll').checked = allSel(); $('emptyHint').hidden = !!Q;
  $('tCnt').textContent = t.cnt; $('tW').textContent = t.w.toFixed(3); $('tTot').textContent = f(t.val);
  $('lineInfo').textContent = Q ? t.cnt + ' من ' + Q.lines.length + ' قطعة محدّدة' + (t.cnt && t.cnt === Q.lines.length && !Q.hidden ? ' — إرجاع كامل السند' : '') : '';
  $('payTxt').textContent = t.cnt ? 'تحرير حجز ' + t.cnt + ' قطعة · بلا قيد محاسبي' : 'حدّد القطع المراد تحريرها';
  if ($('bPost')) $('bPost').disabled = !t.cnt;
}

/* ===== اختيار السند ===== */
function pick(o, silent) {
  Q = o; sel = {}; rs = {}; errs = {}; qd.hidden = true; qi.value = o.no + ' — ' + o.customer; $('h-party').value = o.customer_id;
  var inf = $('qInfo'); inf.hidden = false;
  inf.innerHTML = '<span>العميل: <b>' + esc(o.customer) + '</b></span><span>تاريخ السند: <b class="mono">' + esc(o.date || '—') + '</b></span><span>صالح حتى: <b class="mono">' + esc(o.until || '—') + '</b></span><span>الحالة: <b>' + esc(o.status) + '</b></span>' + (o.hidden ? '<span class="dv-dim">' + o.hidden + ' قطعة مخفية: سبق تحريرها أو ضمن مرتجع آخر</span>' : '');
  render(); $('banner').innerHTML = '';
}
function drawQ() {
  var h = '<div class="fsa-dd__h"><span>السند</span><span>العميل</span><span></span><span></span></div>';
  qres.forEach(function (x, i) { h += '<button class="p3-pick__item fsa-dd__i' + (i === qact ? ' is-on' : '') + '" type="button" role="option" data-i="' + i + '"><span class="mono">' + esc(x.no) + '</span><span class="fsa-dd__nm">' + esc(x.customer) + '</span><span class="fsa-c">' + x.lines.length + ' قطعة · ' + esc(x.status) + '</span><span class="mono">' + esc(x.date || '') + '</span></button>'; });
  if (!qres.length) h += '<div class="p3-pick__add" role="status"><p>لا توجد سندات أمانة سارية فيها قطع محجوزة قابلة للإرجاع' + (qi.value.trim() ? ' تطابق «' + esc(qi.value) + '»' : '') + '.</p></div>';
  qd.innerHTML = h; qd.hidden = false; qi.setAttribute('aria-expanded', 'true');
}
function searchQ(term) {
  if (qctl) qctl.abort(); qctl = new AbortController();
  fetch(CFG.url.options + '?q=' + encodeURIComponent(term) + (CFG.url.except ? '&except=' + CFG.url.except : ''), { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: qctl.signal })
    .then(function (r) { return r.json(); }).then(function (r) { qres = r || []; qact = qres.length ? 0 : -1; drawQ(); }).catch(function () {});
}
qi.addEventListener('focus', function () { searchQ(Q && qi.value.indexOf(Q.no) === 0 ? '' : qi.value.trim()); });
qi.addEventListener('input', function () { clearTimeout(qt); var v = qi.value.trim(); qt = setTimeout(function () { searchQ(v); }, 200); });
qi.addEventListener('blur', function () { setTimeout(function () { qd.hidden = true; }, 150); });
qd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-i]'); if (b) { e.preventDefault(); pick(qres[+b.dataset.i]); } });

$('tbLines').addEventListener('change', function (e) {
  var c = e.target;
  if (c.classList.contains('ck')) { sel[c.dataset.id] = c.checked; if (!c.checked) { delete rs[c.dataset.id]; delete errs[c.dataset.id]; } render(); }
});
function selAll(v) { if (!Q) return; Q.lines.forEach(function (l) { sel[l.id] = v; if (!v) { delete rs[l.id]; delete errs[l.id]; } }); render(); }
$('bAll').addEventListener('click', function () { selAll(true); }); $('bNone').addEventListener('click', function () { selAll(false); });
$('ckAll').addEventListener('change', function () { selAll($('ckAll').checked); });

/* ===== التحقق والحفظ ===== */
function banner(msg) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + msg + '</p></div>'; try { ghyIcons($('banner')); } catch (e) {} window.scrollTo(0, 0); }
function clearMarks() { document.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); }); document.querySelectorAll('.ui-field__error').forEach(function (e) { e.remove(); }); $('banner').innerHTML = ''; }
function validate() {
  clearMarks(); errs = {}; var er = [], first = null;
  if (!Q) { er.push('اختر سند الأمانة'); first = qi; qi.classList.add('is-invalid'); }
  else {
    if (!totals().cnt) { er.push('حدّد قطعة واحدة على الأقل'); first = first || $('tbLines'); }
  }
  if (!$('d-date').value.trim()) { er.push('تاريخ المرتجع مطلوب'); first = first || $('d-date'); }
  render();
  if (er.length) { banner('<b>تعذّر الحفظ.</b> ' + esc(er[0]) + (er.length > 1 ? ' <small>(+' + (er.length - 1) + ' أخرى)</small>' : '')); var bad = document.querySelector('.rs.is-invalid'); if (bad) bad.focus(); else if (first && first.focus) first.focus(); }
  return er.length === 0;
}
function hi(name, v) { return '<input type="hidden" name="' + name + '" value="' + esc(v) + '">'; }
function build() { var h = ''; Q.lines.forEach(function (l) { if (sel[l.id]) h += hi('line_ids[]', l.id); }); $('hid').innerHTML = h; }
function showServerErrors(es) {
  clearMarks(); var msgs = [];
  Object.keys(es).forEach(function (k) { msgs.push(es[k][0]); });
  render(); banner('<b>تعذّر الحفظ.</b> ' + esc(msgs[0] || 'راجع الحقول المعلَّمة') + (msgs.length > 1 ? ' <small>(+' + (msgs.length - 1) + ' أخرى)</small>' : ''));
}
function busy(on) { ['bSave', 'bPost'].forEach(function (id) { if ($(id)) $(id).disabled = on || (id === 'bPost' && !totals().cnt); }); document.body.style.cursor = on ? 'progress' : ''; }
function send(post) {
  if (submitting) return; submitting = true; build();
  if (post) { var a = document.createElement('input'); a.type = 'hidden'; a.name = 'post_after_save'; a.value = '1'; $('hid').appendChild(a); }
  var fd = new FormData($('frm')); ['return_date'].forEach(function (n) { if (fd.get(n)) fd.set(n, String(fd.get(n)).replace(/\//g, '-')); });
  busy(true);
  fetch($('frm').action, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 200 && x.j.redirect) { submitting = true; location.href = x.j.redirect; return; }
      submitting = false; busy(false);
      if (x.s === 422 && x.j.errors) { showServerErrors(x.j.errors); return; }
      banner(x.s === 419 ? 'انتهت صلاحية الصفحة. انسخ ما تحتاجه ثم حدّث الصفحة وأعد المحاولة.' : esc((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.'));
    }).catch(function () { submitting = false; busy(false); banner('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); });
}
function save(post) {
  if (submitting || !validate()) return;
  if (!post) { send(false); return; }
  var t = totals();
  GkUi.confirm('سيتم ترحيل المرتجع: تحرير حجز ' + t.cnt + ' قطعة (قيمة الحجز ' + f(t.val) + ' ر.س) لتعود متاحة للبيع. لا قيد محاسبي، ولا يُعدَّل المرتجع بعد الترحيل. هل تريد المتابعة؟', { title: 'تأكيد الترحيل', ok: 'حفظ وترحيل', cancel: 'رجوع للتعديل', tone: 'info' }).then(function (ok) { if (ok) send(true); });
}
function dirty() { return !!Q || !!$('d-note').value; }
function leave() { if (CFG.editing || !dirty() || submitting) { location.href = $('bCancel').href; return; } GkUi.confirm('لم يُحفظ المرتجع. سيُتجاهل ما أدخلته.', { title: 'تجاهل التغييرات؟', ok: 'نعم، تجاهل', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = $('bCancel').href; } }); }
$('bSave').onclick = function () { save(false); };
if ($('bPost')) $('bPost').onclick = function () { save(true); };
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
window.addEventListener('pageshow', function (e) { if (e.persisted) submitting = false; });
window.addEventListener('beforeunload', function (e) { if (!CFG.editing && dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });

document.addEventListener('keydown', function (e) {
  var k = e.key, mod = e.ctrlKey || e.metaKey;
  if (GkUi.dialogOpen()) return;
  if (mod && e.code === 'KeyS') { e.preventDefault(); save(false); return; }
  if (k === 'F9' && $('bPost')) { e.preventDefault(); save(true); return; }
  if (mod && e.code === 'KeyA' && !/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) { e.preventDefault(); selAll(true); return; }
  if (k === ' ' && document.activeElement && document.activeElement.matches && document.activeElement.matches('#tbLines tr')) { e.preventDefault(); var cb = document.activeElement.querySelector('.ck'); if (cb) { cb.checked = !cb.checked; cb.dispatchEvent(new Event('change', { bubbles: true })); } return; }
  if (k === 'Escape') { if (!qd.hidden) { qd.hidden = true; e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);
GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button',
  modal: function () { return GkUi.dialogOpen(); },
  enter: function (e, el) { if (el === qi && !qd.hidden && qres.length) { pick(qres[qact >= 0 ? qact : 0]); return true; } return false; },
  arrow: function (e, el, dir) { if (el === qi && !qd.hidden && qres.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); qact = Math.max(0, Math.min(qres.length - 1, qact + (dir === 'down' ? 1 : -1))); drawQ(); return true; } return false; }
});

/* ===== تهيئة ===== */
if (CFG.quotation) {
  pick(CFG.quotation, true);
  if (CFG.editing) { CFG.selected.forEach(function (id) { sel[id] = true; }); render(); }
}
else render();
});
</script>
@endpush
