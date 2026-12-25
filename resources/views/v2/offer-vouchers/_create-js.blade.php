{{-- جافاسكربت صفحة «إنشاء سند عرض» V2 (يُضمَّن داخل create.blade.php؛ يتوقع CFG وSERVER_ERRORS). لا تستعمل علامة at ولا قوسين مزدوجين متتاليين هنا (Blade). --}}
var $ = function (i) { return document.getElementById(i); };
var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
var f = function (n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
var CATS = CFG.cats.map(function (c) { return [c.id, c.name]; });
var CATK = {}; CFG.cats.forEach(function (c) { CATK[c.id] = c.karat || ''; });
var POOL = CFG.pool.map(function (c) { return [c.id, c.name, c.karat]; });
var WH = CFG.whs.map(function (w) { return [w.id, w.name]; });
var VDEF = CFG.vdefs.map(function (v) { return [v.id, v.name]; });
var PIN = CFG.pin;
var KAR = ['18', '21', '22', '24'];
var whDef = CFG.defWh || '';
var kind = CFG.kind, L = [], mode = CFG.tab === 'pool' ? 'weight' : 'piece', openAll = false, submitting = false;
var TYPE = { supplier: 'supplier', customer: 'customer' };

function opt(a, sel) { return a.map(function (x) { return '<option value="' + esc(x[0]) + '"' + (String(x[0]) === String(sel) ? ' selected' : '') + '>' + esc(x[1]) + '</option>'; }).join(''); }
function karOpts(sel) { var a = KAR.slice(); if (sel && a.indexOf(String(sel)) === -1) a.unshift(String(sel)); return a.map(function (k) { return '<option' + (String(k) === String(sel) ? ' selected' : '') + '>' + esc(k) + '</option>'; }).join(''); }
function poolKarat(cat) { var p = POOL.filter(function (x) { return x[0] === String(cat); })[0]; return p && p[2] ? p[2] : '—'; }
function setV(id, v) { var e = $(id); e.value = v; e.dispatchEvent(new Event('change', { bubbles: true })); e.dispatchEvent(new Event('input', { bubbles: true })); }

/* ===== الطرف ===== */
function plistUrl() { return kind === 'supplier' ? CFG.url.suppliers : CFG.url.customers; }
function clearParty() { window.partyInfoLoad && partyInfoLoad($('partyInfo'), null); $('d-party').value = ''; $('d-psearch').value = ''; $('pBadge').hidden = true; $('d-pdd').hidden = true; }
function fillParty() { clearParty(); $('partyLbl').textContent = 'بحث عن ' + (kind === 'supplier' ? 'المورد' : 'العميل') + ' *'; $('bAddParty').title = kind === 'supplier' ? 'إضافة مورد' : 'إضافة عميل'; var st = kind === 'supplier' ? CFG.url.supplierStore : CFG.url.customerStore; $('bAddParty').hidden = !st; }
function pickParty(p) {
  $('d-party').value = p.id; $('d-psearch').value = p.name + (p.number ? ' — ' + p.number : ''); $('pBadge').textContent = '✓ ' + p.name; $('pBadge').hidden = false;
  $('d-pdd').hidden = true; $('d-psearch').setAttribute('aria-expanded', 'false'); $('d-party').dispatchEvent(new Event('change', { bubbles: true }));
  if (window.partyInfoLoad) partyInfoLoad($('partyInfo'), kind === 'supplier' ? 'supplier' : 'customer', p.id);
}
var pAct = -1, pRes = [], pTimer = null, pCtl = null;
function pDraw() {
  var dd = $('d-pdd');
  dd.innerHTML = pRes.length ? pRes.map(function (p, i) { return '<button type="button" class="p3-pick__item fsa-dd__i' + (i === pAct ? ' is-on' : '') + '" role="option" data-p="' + i + '" style="display:grid;grid-template-columns:30px 1fr auto;gap:8px;align-items:center;text-align:start"><span class="ui-chip" style="justify-content:center">' + esc((p.name || '?').charAt(0)) + '</span><span class="fsa-dd__nm">' + esc(p.name) + '</span><span class="cmp-sub__hint mono" style="margin:0"><bdi>ID: ' + esc(p.id) + '</bdi> • <bdi>رقم: ' + esc(p.number || '—') + '</bdi></span></button>'; }).join('') : '<div class="p3-pick__add" role="status"><p>لا توجد نتائج مطابقة</p></div>';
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

/* ===== الأسطر ===== */
function newLine(t) {
  return t === 'pool'
    ? { t: 'pool', cat: POOL.length ? POOL[0][0] : '', wh: CFG.poolWh || whDef, w: 0, cost: 0, note: '', err: [] }
    : { t: 'item', vars: PIN.map(function (d) { return { d: d, v: '' }; }), imgs: [], pend: null, pendSrc: null, cat: '', name: '', karat: '21', w: 0, cost: 0, add: 0, sell: 0, card: 0, wh: whDef, cond: CFG.defCond || 'used', extra: '', model: '', desc: '', ps: false, psp: '', open: false, err: [] };
}
function hydrate(x) { // سطر من الخادم (old/استيراد) إلى حالة الصفحة
  var l = newLine(x.t === 'pool' ? 'pool' : 'item');
  if (x.id) { l.id = x.id; l.lock = x.lock || ''; l.psLock = !!x.psLock; }
  if (x.t === 'pool') { l.cat = x.cat || l.cat; l.wh = x.wh || l.wh; l.w = x.w || 0; l.cost = x.cost || 0; l.note = x.desc || ''; l.err = x.err || []; return l; }
  ['cat', 'name', 'karat', 'wh', 'cond', 'extra', 'model', 'desc'].forEach(function (k) { if (x[k] !== undefined && x[k] !== '' && x[k] !== null) l[k] = String(x[k]); });
  ['w', 'cost', 'add', 'sell', 'card'].forEach(function (k) { l[k] = +x[k] || 0; });
  l.ps = !!x.ps; l.psp = x.psp === undefined || x.psp === null ? '' : String(x.psp);
  l.vars = (x.vars || []).length ? x.vars.map(function (v) { return { d: v.d, v: v.v }; }) : l.vars;
  l.imgs = x.imgs || []; l.pend = x.pend || null; l.pendSrc = x.pendSrc || null; l.err = x.err || [];
  if ((x.err || []).length) l.open = true;
  return l;
}
function totals() {
  var sum = 0, add = 0, w = 0; L.forEach(function (l) { sum += +l.cost || 0; add += +l.add || 0; w += +l.w || 0; });
  sum = round2(sum);
  return { sum: sum, add: round2(add), w: w, tot: sum, net: sum, cnt: L.length };
}
function whSel(sel, extra) { return '<select class="ui-input" data-f="wh"' + (extra || '') + '><option value="">اختر المستودع…</option>' + opt(WH, sel) + '</select>'; }
function varsHtml(l, i) {
  return (l.vars || []).map(function (v, j) { return '<tr><td><select class="ui-input" data-vi="' + j + '" data-vf="d" aria-label="تعريف المتغير"><option value="">اختر...</option>' + opt(VDEF, v.d) + '</select></td><td><input class="ui-input" data-vi="' + j + '" data-vf="v" value="' + esc(v.v) + '" aria-label="قيمة المتغير"></td><td><button type="button" class="ui-btn ui-btn--plain ui-btn--sm" data-delvar="' + i + ':' + j + '" style="color:var(--c-danger)">حذف</button></td></tr>'; }).join('');
}
function imgsHtml(l, i) {
  var h = '';
  if (l.pend) h += '<div class="pc-img is-x" title="من ملف الإكسل"><img src="' + esc(l.pendSrc || '') + '" alt="صورة من ملف الإكسل"><button type="button" data-delpend="' + i + '" aria-label="حذف الصورة">×</button></div>';
  return h + (l.imgs || []).map(function (m, j) { return '<div class="pc-img" title="صورة القطعة"><img src="' + esc(m.src) + '" alt="صورة القطعة"><button type="button" data-delimg="' + i + ':' + j + '" aria-label="حذف الصورة">×</button></div>'; }).join('');
}
function errHtml(l) { return (l.err || []).length ? '<span class="pc-err">' + l.err.map(esc).join('، ') + '</span>' : ''; }
function row(l, i) {
  var h = '<tr data-i="' + i + '"' + ((l.err || []).length ? ' class="is-err"' : '') + '><td class="fsa-n">' + (i + 1) + '</td>';
  var dash = '<td class="fsa-c mono" style="color:var(--c-subtle)">—</td>';
  if (l.t === 'pool') {
    h += '<td><select class="ui-input" data-f="cat" aria-label="تصنيف الذهب">' + opt(POOL, l.cat) + '</select></td>'
      + '<td class="p3-wrap"><div class="pc-two"><span class="ui-chip" style="white-space:nowrap">ذهب بالوزن</span>' + whSel(l.wh, ' aria-label="مستودع العرض"') + '</div>' + errHtml(l) + '</td>'
      + '<td class="fsa-c mono">' + esc(poolKarat(l.cat)) + '</td>'
      + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="w" value="' + (l.w || '') + '" aria-label="الوزن (جرام)"></td>'
      + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="cost" value="' + (l.cost || '') + '" aria-label="التكلفة المتفق عليها"></td>'
      + '<td class="fsa-c"><input class="ui-input" data-f="note" value="' + esc(l.note || '') + '" placeholder="ملاحظة" aria-label="ملاحظة"></td>' + dash;
  } else {
    h += '<td><select class="ui-input" data-f="cat" aria-label="الصنف"><option value="">اختر…</option>' + opt(CATS, l.cat) + '</select></td>'
      + '<td class="p3-wrap">' + (CFG.nameIsCode ? '<span class="pc-sum">يُعتمد رقم القطعة اسمًا لها</span>' : '<input class="ui-input" data-f="name" value="' + esc(l.name || '') + '" placeholder="اسم القطعة" aria-label="اسم القطعة">') + errHtml(l) + '</td>'
      + '<td class="fsa-c"><select class="ui-input mono" data-f="karat" aria-label="العيار">' + karOpts(l.karat) + '</select></td>'
      + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="w" value="' + (l.w || '') + '" aria-label="الوزن (جرام)"></td>'
      + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="cost" value="' + (l.cost || '') + '" aria-label="التكلفة المتفق عليها"></td>'
      + (CFG.showAdd ? '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="add" value="' + (l.add || '') + '" aria-label="تكلفة إضافية"></td>' : dash)
      + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="sell" value="' + (l.sell || '') + '" aria-label="سعر البيع"></td>';
  }
  h += '<td class="is-del fsa-x">' + (l.t === 'item' ? '<button class="ui-btn ui-btn--plain" type="button" data-tg="' + i + '" aria-label="تفاصيل القطعة" title="تفاصيل القطعة (Alt+D)" aria-expanded="' + (!!l.open) + '"><i data-ic="list" data-s="14" data-w="1.8"></i></button>' : '') + '<button class="ui-btn ui-btn--plain" type="button" data-del="' + i + '" aria-label="حذف"><i data-ic="x" data-s="14" data-w="1.8"></i></button></td></tr>';
  if (l.t === 'item' && l.open) h += '<tr class="pc-det" data-d="' + i + '"><td></td><td colspan="8"><div class="p3e-grid">'
    + '<div class="ui-field"><label class="ui-field__label">مستودع العرض *</label><div class="ui-field__control">' + whSel(l.wh) + '</div></div>'
    + '<div class="ui-field"><label class="ui-field__label">الحالة (جديد / مستعمل)</label><div class="ui-field__control"><select class="ui-input" data-f="cond"><option value="new"' + (l.cond === 'new' ? ' selected' : '') + '>جديدة</option><option value="used"' + (l.cond === 'used' ? ' selected' : '') + '>مستعملة</option></select></div></div>'
    + '<div class="ui-field"><label class="ui-field__label">رقم إضافي</label><div class="ui-field__control"><input class="ui-input mono" data-f="extra" value="' + esc(l.extra || '') + '"></div></div>'
    + '<div class="ui-field"><label class="ui-field__label">رقم الموديل</label><div class="ui-field__control"><input class="ui-input mono" data-f="model" value="' + esc(l.model || '') + '"></div></div>'
    + '<div class="ui-field"><label class="ui-field__label">سعر الكرت</label><div class="ui-field__control"><input class="ui-input mono" inputmode="decimal" data-f="card" value="' + (l.card || '') + '"></div></div>'
    + '<div class="ui-field"><label class="ui-field__label">حاسبة السعر</label><div class="ui-field__control"><button type="button" class="ui-btn ui-btn--soft ui-btn--sm" data-calc="' + i + '"><i data-ic="list" data-s="14" data-w="1.8"></i>فتح الحاسبة</button></div></div>'
    + '<div class="ui-field" style="grid-column:span 4"><label class="ui-field__label">الوصف</label><div class="ui-field__control"><input class="ui-input" data-f="desc" value="' + esc(l.desc || '') + '"></div></div>'
    + '<div class="ui-field" style="grid-column:span 2"><label class="ui-field__label">مشاركة الربح</label><div class="ui-field__control"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" data-f="ps"' + (l.ps ? ' checked' : '') + '> تفعيل مشاركة الربح لهذه القطعة</label>' + (l.ps ? '<input class="ui-input mono" inputmode="decimal" data-f="psp" value="' + esc(l.psp || '') + '" placeholder="النسبة % (0–100)" aria-label="نسبة مشاركة الربح" style="margin-top:4px">' : '') + '</div></div>'
    + '<div class="pc-sec half"><h4>المتغيرات الديناميكية <small>المواصفات الإضافية الخاصة بالقطعة</small></h4><table class="pc-vt"><tbody>' + varsHtml(l, i) + '</tbody></table><button type="button" class="ui-btn ui-btn--soft ui-btn--sm pc-add" data-addvar="' + i + '"><i data-ic="plus" data-s="14" data-w="2"></i>إضافة متغير جديد</button></div>'
    + '<div class="pc-sec half"><h4>صور المنتج <small>يمكنك اختيار عدة صور في المرة الواحدة</small></h4><div class="pc-imgs">' + imgsHtml(l, i) + '</div><label class="pc-drop" data-drop="' + i + '"><i data-ic="upload" data-s="16" data-w="2"></i><b>اسحب صور المنتج هنا أو اضغط للاختيار</b><small>يمكنك اختيار عدة صور في المرة الواحدة</small><input type="file" multiple accept="image/*" data-img="' + i + '" hidden></label></div>'
    + '</div></td></tr>';
  return h;
}
function payText() { return 'آجل — تُسوّى لاحقًا بسند صرف أو بمرتجع عرض'; }
function canPost() { return L.length && $('d-party').value && !CFG.noWh; }
function paintTotals() {
  var t = totals(); $('tCnt').textContent = t.cnt; $('tAdd').textContent = f(t.add); $('tNet').textContent = f(t.net); $('tTot').textContent = f(t.tot);
  $('lineInfo').textContent = L.length ? (L.length + ' سطر · الوزن ' + t.w.toFixed(3) + ' جم') : '';
}
function lockRows() {
  if (!CFG.fix) return;
  L.forEach(function (l, i) {
    document.querySelectorAll('#tbLines tr[data-i="' + i + '"], #tbLines tr[data-d="' + i + '"]').forEach(function (tr) {
      tr.querySelectorAll('[data-f]').forEach(function (el) { var f = el.dataset.f;
        if (l.lock && ['cat', 'karat', 'w', 'purity', 'cost', 'add', 'sell', 'card', 'cond', 'wh', 'pr', 'mk', 'ps', 'psp'].indexOf(f) > -1) { el.disabled = true; el.title = l.lock; }
        else if (CFG.fix.lockCat && l.id && f === 'cat') el.disabled = true;
        if (l.psLock && (f === 'ps' || f === 'psp')) el.disabled = true; });
      var d = tr.querySelector('[data-del]'); if (d && l.lock) { d.disabled = true; d.title = 'لا يمكن حذف هذه القطعة — أنشئ مرتجعًا'; }
    });
    var c = document.querySelector('#tbLines tr[data-i="' + i + '"] td.p3-wrap'); if (l.lock && c && !c.querySelector('.pc-lock')) c.insertAdjacentHTML('beforeend', '<span class="pc-err pc-lock" style="color:#92400e">مقفلة: ' + esc(l.lock) + '</span>');
  });
}
function lockHdr(ids) { ids.forEach(function (id) { var e = $(id); if (!e) return; e.style.pointerEvents = 'none'; e.style.opacity = '.6'; e.tabIndex = -1; if ('readOnly' in e) e.readOnly = true; }); }
function render() {
  $('tbLines').innerHTML = L.map(row).join(''); ghyIcons($('tbLines'));
  $('nextNo').textContent = L.length + 1; $('hint').style.visibility = L.length ? 'hidden' : 'visible'; $('tAddBox').hidden = !CFG.showAdd;
  paintTotals(); if ($('bPost')) $('bPost').disabled = !canPost();
  var t = totals(), en = $('entry');
  en.innerHTML = L.length ? '<div><b>مدين</b><span>مخزن حيازة العرض</span><span class="mono">' + f(t.net) + '</span></div><div><b>دائن</b><span>التزام أمانات ' + (kind === 'supplier' ? 'المورد' : 'العميل') + '</span><span class="mono">' + f(t.tot) + '</span></div>' : '<p class="cmp-sub__hint">أضف قطعًا لترى معاينة القيد.</p>';
  lockRows();
}
function addLine() { if (CFG.noWh) return; L.push(newLine(mode === 'weight' ? 'pool' : 'item')); render(); var r = document.querySelector('#tbLines tr[data-i="' + (L.length - 1) + '"] [data-f]'); if (r) r.focus(); }
function toast(m) { GkUi.toast(m); }

/* ===== نوع الطرف ===== */
function setKind(k, silent) {
  kind = k; document.querySelectorAll('#kindSeg button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.k === k); });
  $('h-ptype').value = TYPE[k]; if (!silent) fillParty();
  render(); if (!silent) $('d-psearch').focus();
}

/* ===== التحقق ===== */
function clearErr() { document.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); e.removeAttribute('aria-invalid'); }); document.querySelectorAll('.ui-field__error').forEach(function (e) { e.remove(); }); $('banner').innerHTML = ''; }
function mark(el, msg) { var fl = el.closest('.ui-field') || el.closest('.fsa-pf'); if (fl) { fl.classList.add('is-invalid'); var m = document.createElement('span'); m.className = 'ui-field__error'; m.textContent = msg; fl.appendChild(m); } else el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, msg) { if (el) mark(el, msg); er.push(msg); first = first || el; }
  if (CFG.noWh) { er.push('لا يوجد مستودع عرض فعّال.'); }
  if (!$('d-party').value) bad($('d-psearch'), kind === 'supplier' ? 'اختر المورد' : 'اختر العميل');
  if (!$('d-date').value.trim()) bad($('d-date'), 'تاريخ السند مطلوب');
  if (!L.length) { er.push('أضف قطعة واحدة على الأقل للسند قبل الحفظ.'); first = first || $('bAdd'); }
  L.forEach(function (l, i) {
    var tr = document.querySelector('#tbLines tr[data-i="' + i + '"]'); if (!tr) return; var q = function (s) { return tr.querySelector('[data-f=' + s + ']') || (document.querySelector('#tbLines tr[data-d="' + i + '"] [data-f=' + s + ']')); };
    if (l.t === 'item') { if (!l.cat) bad(q('cat'), 'السطر ' + (i + 1) + ': اختر الصنف'); if (!CFG.nameIsCode && !(l.name || '').trim()) bad(q('name'), 'السطر ' + (i + 1) + ': اسم القطعة مطلوب'); if (!l.wh) { l.open = true; bad(q('wh'), 'السطر ' + (i + 1) + ': اختر مستودع العرض'); }
      if (l.ps) { var p = parseFloat(l.psp); if (!(p >= 0 && p <= 100)) { l.open = true; bad(q('psp'), 'السطر ' + (i + 1) + ': نسبة مشاركة الربح بين 0 و100'); } } }
    else { if (!l.cat) bad(q('cat'), 'السطر ' + (i + 1) + ': اختر تصنيف الذهب'); if (!l.wh) bad(q('wh'), 'السطر ' + (i + 1) + ': اختر مستودع العرض'); }
    if (!(l.w > 0)) bad(q('w'), 'السطر ' + (i + 1) + ': الوزن مطلوب'); if (!(l.cost > 0)) bad(q('cost'), 'السطر ' + (i + 1) + ': التكلفة مطلوبة');
  });
  if (er.length) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> ' + esc(er[0]) + (er.length > 1 ? ' <small>(+' + (er.length - 1) + ' أخرى)</small>' : '') + '</p></div>'; ghyIcons($('banner')); if (first && first.focus) first.focus(); }
  return er.length === 0;
}

/* ===== الإرسال: حقول lines[i][...] المخفية + ملفات الصور ===== */
function hi(name, v) { return '<input type="hidden" name="' + name + '" value="' + esc(v) + '">'; }
function build() {
  var h = '', hid = $('hid'); hid.innerHTML = '';
  L.forEach(function (l, i) {
    var p = 'lines[' + i + ']';
    if (l.id) h += hi(p + '[id]', l.id);
    if (l.t === 'pool') {
      h += hi(p + '[line_type]', 'weight_pool') + hi(p + '[category_id]', l.cat) + hi(p + '[warehouse_id]', l.wh) + hi(p + '[weight_g]', l.w) + hi(p + '[cost]', l.cost) + hi(p + '[description]', l.note || '');
      return;
    }
    h += hi(p + '[line_type]', 'serialized') + hi(p + '[category_id]', l.cat) + hi(p + '[name]', CFG.nameIsCode ? '' : (l.name || '')) + hi(p + '[extra_number]', l.extra || '') + hi(p + '[model_number]', l.model || '')
      + hi(p + '[warehouse_id]', l.wh) + hi(p + '[condition]', l.cond || 'used') + hi(p + '[karat]', l.karat || '')
      + hi(p + '[weight_g]', l.w) + hi(p + '[cost]', l.cost) + hi(p + '[additional_cost]', l.add || 0) + hi(p + '[sell_price]', l.sell || 0) + hi(p + '[card_price]', l.card || '') + hi(p + '[description]', l.desc || '');
    if (l.ps) h += hi(p + '[profit_share_enabled]', 1) + hi(p + '[profit_share_percent]', l.psp);
    var j = 0; (l.vars || []).forEach(function (v) { if (!v.d && !v.v) return; h += hi(p + '[variants][' + j + '][variant_definition_id]', v.d) + hi(p + '[variants][' + j + '][value]', v.v); j++; });
    (l.imgs || []).forEach(function (m) { if (m.id && !m.file) h += hi(p + '[keep_image_ids][]', m.id); });
    if (l.pend) h += hi(p + '[pending_image_path]', l.pend);
  });
  hid.innerHTML = h;
  L.forEach(function (l, i) {
    var files = (l.imgs || []).filter(function (m) { return m.file; }).map(function (m) { return m.file; }); if (l.t !== 'item' || !files.length) return;
    var dt = new DataTransfer(); files.forEach(function (fl) { dt.items.add(fl); });
    var inp = document.createElement('input'); inp.type = 'file'; inp.name = 'lines[' + i + '][images][]'; inp.multiple = true; inp.hidden = true; inp.files = dt.files; hid.appendChild(inp);
  });
}
function banner(msg) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + msg + '</p></div>'; ghyIcons($('banner')); window.scrollTo(0, 0); }
var HDR = { party_id: 'd-psearch', voucher_date: 'd-date', notes: 'd-note' };
function showServerErrors(errs) {
  clearErr(); L.forEach(function (l) { l.err = []; }); var msgs = [], firstRow = -1;
  Object.keys(errs).forEach(function (k) {
    var m = /^lines\.(\d+)\./.exec(k), msg = errs[k][0];
    if (m && L[+m[1]]) { var l = L[+m[1]]; l.err.push(msg); if (l.t === 'item') l.open = true; if (firstRow < 0) firstRow = +m[1]; msgs.push('السطر ' + (+m[1] + 1) + ': ' + msg); }
    else { msgs.push(msg); if (HDR[k] && $(HDR[k])) mark($(HDR[k]), msg); }
  });
  render();
  $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> ' + esc(msgs[0] || 'راجع الحقول المعلَّمة') + (msgs.length > 1 ? ' <small>(+' + (msgs.length - 1) + ' أخرى)</small>' : '') + '</p></div>'; ghyIcons($('banner'));
  var r = firstRow >= 0 ? document.querySelector('#tbLines tr[data-i="' + firstRow + '"]') : null; if (r) r.scrollIntoView({ block: 'center' }); else window.scrollTo(0, 0);
}
function busy(on) { ['bSave', 'bPost', 'bPrint'].forEach(function (id) { if ($(id)) { if (on) { $(id).dataset.was = $(id).disabled ? '1' : ''; $(id).disabled = true; } else $(id).disabled = id === 'bPost' ? !canPost() : false; } }); document.body.style.cursor = on ? 'progress' : ''; }
/* الحفظ بـfetch: أخطاء 422 تُعرض داخل الصفحة فلا تضيع الأسطر ولا الصور؛ النجاح يحوّل للوجهة. بدون JS يبقى إرسال النموذج العادي. */
function send(post, print) {
  if (submitting) return; submitting = true; build();
  if (post) { var a = document.createElement('input'); a.type = 'hidden'; a.name = 'post_immediately'; a.value = '1'; $('hid').appendChild(a); }
  if (print) { var b = document.createElement('input'); b.type = 'hidden'; b.name = 'print_after_save'; b.value = '1'; $('hid').appendChild(b); }
  var fd = new FormData($('frm')); ['voucher_date'].forEach(function (n) { if (fd.get(n)) fd.set(n, String(fd.get(n)).replace(/\//g, '-')); });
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
function save(post, print) {
  if (submitting) return;
  if (window.imgPending > 0) { setTimeout(function () { save(post, print); }, 150); return; }
  if (!validate()) return;
  if (!post) { send(false, print); return; }
  var t = totals();
  GkUi.confirm('سيتم ترحيل السند: إنشاء ' + L.length + ' قطعة بمستودعات العرض وقيدها المحاسبي بإجمالي ' + f(t.tot) + ' ر.س (' + payText() + '). لا يمكن التراجع عن الترحيل إلا بمرتجع عرض. هل تريد المتابعة؟', { title: 'تأكيد الترحيل', ok: 'حفظ وترحيل', cancel: 'رجوع للتعديل', tone: 'info' }).then(function (ok) { if (ok) send(true, print); });
}
function dirty() { return L.length > 0 || !!$('d-party').value || !!$('d-note').value; }
function leave() { if (!dirty() || submitting) { location.href = CFG.url.index; return; } GkUi.confirm('توجد بيانات غير محفوظة في هذا السند، وسيتم تجاهلها إن خرجت الآن.', { title: 'إلغاء السند؟', ok: 'إلغاء وخروج', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } }); }

/* ===== إضافة طرف سريعة ===== */
function qaOpen() {
  var c = kind === 'supplier'; if (!(c ? CFG.url.supplierStore : CFG.url.customerStore)) return;
  $('qaT').textContent = c ? 'مورد جديد' : 'عميل جديد'; $('qaS').textContent = 'أضف بيانات ' + (c ? 'المورد' : 'العميل') + ' وسيتم اختياره تلقائيًا بعد الحفظ'; $('qaNL').textContent = 'اسم ' + (c ? 'المورد' : 'العميل') + ' *'; $('qaOkL').textContent = c ? 'حفظ المورد' : 'حفظ العميل'; $('qaPR').hidden = c; $('qaErr').hidden = true;
  document.querySelectorAll('[data-qa]').forEach(function (e) { e.value = ''; }); $('dlgQA').hidden = false; $('qa-n').focus();
}
function qaSave() {
  var c = kind === 'supplier', er = [];
  if (!$('qa-n').value.trim()) er.push('اسم ' + (c ? 'المورد' : 'العميل') + ' مطلوب'); if (!c && !$('qa-p').value.trim()) er.push('رقم الجوال مطلوب للعميل');
  function showErr(m) { $('qaErr').innerHTML = '<p style="margin:0"><b>' + esc(m) + '</b></p>'; $('qaErr').hidden = false; }
  if (er.length) { showErr(er[0]); return; }
  var fd = new FormData(); document.querySelectorAll('[data-qa]').forEach(function (e) { fd.append(e.dataset.qa, e.value); }); fd.append('_token', document.querySelector('#frm input[name=_token]').value);
  $('qaOk').disabled = true;
  fetch(c ? CFG.url.supplierStore : CFG.url.customerStore, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 201) { $('dlgQA').hidden = true; pickParty(x.j); appToast('تمت إضافة ' + (c ? 'المورد' : 'العميل') + ' بنجاح.'); return; }
      if (x.s === 422 && x.j.errors) { showErr(Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0]); return; }
      showErr((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.');
    }).catch(function () { showErr('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); }).then(function () { $('qaOk').disabled = false; });
}

/* ===== حاسبة السعر (مثل _price-mini-calc القديمة: على التكلفة فقط) ===== */
var cI = -1, OPL = { mul: 'الرقم (المضروب فيه)', div: 'الرقم (المقسوم عليه)', fix: 'المبلغ الثابت (ر.س)', pct: 'النسبة %' };
function cBase() { var l = L[cI]; return round2((+l.cost || 0) + ($('c-base').value === 'total' ? (+l.add || 0) : 0)); }
function cCalc() {
  var b = cBase(), v = parseFloat($('c-v').value) || 0, op = $('c-op').value, r = b;
  if (op === 'mul') r = v ? b * v : b; else if (op === 'div') r = v > 0 ? b / v : b; else if (op === 'fix') r = b + v; else r = b * (1 + v / 100);
  $('c-vl').textContent = OPL[op]; $('c-w').textContent = f(b); $('c-r').textContent = f(r); return round2(r);
}
function cOpen(i) { cI = i; var l = L[i]; $('cName').textContent = l.name || ('سطر ' + (i + 1)); cCalc(); $('dlgCalc').hidden = false; $('c-v').focus(); }
function cUse(fld) { L[cI][fld] = cCalc(); $('dlgCalc').hidden = true; render(); toast('أُعيدت القيمة إلى حقل ' + (fld === 'sell' ? 'سعر البيع' : 'سعر الكرت')); }
['c-v', 'c-base', 'c-op'].forEach(function (id) { $(id).addEventListener('input', cCalc); $(id).addEventListener('change', cCalc); });
$('cSell').onclick = function () { cUse('sell'); }; $('cCard').onclick = function () { cUse('card'); }; $('cNo').onclick = function () { $('dlgCalc').hidden = true; };

/* ===== الاستيراد (داخل الصفحة) ===== */
if ($('bImport')) {
  $('bImport').onclick = function () { $('iErr').hidden = true; $('dlgImp').hidden = false; $('i-wh').focus(); };
  $('iNo').onclick = function () { $('dlgImp').hidden = true; $('bImport').focus(); };
  $('iOk').onclick = function () {
    var file = $('i-file').files[0]; function showErr(m) { $('iErr').innerHTML = '<p style="margin:0"><b>' + esc(m) + '</b></p>'; $('iErr').hidden = false; }
    if (!$('i-wh').value) { showErr('اختر المستودع'); return; } if (!file) { showErr('اختر ملف Excel'); return; }
    var fd = new FormData(); fd.append('warehouse_id', $('i-wh').value); fd.append('excel_file', file); fd.append('_token', document.querySelector('#frm input[name=_token]').value); $('iOk').disabled = true;
    fetch(CFG.url.import, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (!x.ok) { showErr((x.j.errors ? Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0] : x.j.message) || 'تعذّر الاستيراد'); return; }
        $('dlgImp').hidden = true; $('i-file').value = ''; x.j.lines.forEach(function (ln) { L.push(hydrate(ln)); }); render();
        var badN = x.j.lines.filter(function (ln) { return (ln.err || []).length; }).length;
        toast('تم استيراد ' + x.j.lines.length + ' قطعة من الملف' + (badN ? ' — ' + badN + ' تحتاج تصحيحًا' : ' — راجعها قبل الحفظ'));
        if ((x.j.unmatched_columns || []).length) $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="status"><i data-ic="info" data-s="18"></i><p><b>أعمدة بملف الإكسل ما تطابقت مع أي متغير معرّف، تم تجاهلها:</b> ' + esc(x.j.unmatched_columns.join('، ')) + '</p></div>', ghyIcons($('banner'));
      }).catch(function () { showErr('تعذّر الاتصال بالخادم أو قراءة الملف.'); }).then(function () { $('iOk').disabled = false; });
  };
}

/* ===== أحداث الصفحة ===== */
$('kindSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) setKind(b.dataset.k); });
function setMode(m) { mode = m; $('mPiece').setAttribute('aria-pressed', m === 'piece'); $('mWeight').setAttribute('aria-pressed', m === 'weight'); }
$('mPiece').onclick = function () { setMode('piece'); }; $('mWeight').onclick = function () { setMode('weight'); };
if (CFG.tabs.indexOf('item') === -1) $('mPiece').hidden = true; if (CFG.tabs.indexOf('pool') === -1) $('mWeight').hidden = true; if (CFG.tabs.length < 2) $('modeSeg').hidden = true;
$('bAdd').onclick = addLine;
$('bFold').onclick = function () { openAll = !openAll; L.forEach(function (l) { if (l.t === 'item') l.open = openAll; }); $('bFold').lastChild.textContent = openAll ? 'طيّ كل التفاصيل' : 'فتح كل التفاصيل'; render(); };
var psI = $('d-psearch');
psI.addEventListener('input', function () { if (window.partyInfoLoad) partyInfoLoad($('partyInfo'), null); $('d-party').value = ''; $('pBadge').hidden = true; pAct = -1; pSearch(); $('d-party').dispatchEvent(new Event('change', { bubbles: true })); });
psI.addEventListener('focus', function () { if (psI.value.trim() && !$('d-party').value) pSearch(); });
psI.addEventListener('blur', function () { setTimeout(function () { $('d-pdd').hidden = true; }, 150); });
$('d-pdd').addEventListener('mousedown', function (e) { var b = e.target.closest('.fsa-dd__i'); if (b) { e.preventDefault(); pickParty(pRes[+b.dataset.p]); } });
$('bAddParty').onclick = qaOpen; $('qaOk').onclick = qaSave; $('qaNo').onclick = function () { $('dlgQA').hidden = true; $('d-psearch').focus(); };

function lineOf(el) { var tr = el.closest('tr[data-i], tr[data-d]'); return tr ? +(tr.dataset.i !== undefined ? tr.dataset.i : tr.dataset.d) : -1; }
$('tbLines').addEventListener('input', function (e) {
  var t = e.target;
  if (t.dataset.vf) { L[lineOf(t)].vars[+t.dataset.vi][t.dataset.vf] = t.value; return; }
  var fl = t.dataset.f; if (!fl) return; var l = L[lineOf(t)]; if (!l) return;
  if (fl === 'ps') return;
  if (['w', 'cost', 'add', 'sell', 'card'].indexOf(fl) > -1) l[fl] = parseFloat(String(t.value).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; })) || 0; else l[fl] = t.value;
  if (t.classList.contains('is-invalid')) { t.classList.remove('is-invalid'); }
  paintTotals(); if ($('bPost')) $('bPost').disabled = !canPost();
});
$('tbLines').addEventListener('change', function (e) {
  var t = e.target, fi = t.dataset && t.dataset.img;
  if (fi !== undefined && fi !== '') { addFiles(+fi, t.files); t.value = ''; return; }
  if (t.dataset.vf) { L[lineOf(t)].vars[+t.dataset.vi][t.dataset.vf] = t.value; return; }
  var l = L[lineOf(t)]; if (l && t.dataset.f === 'ps') { l.ps = t.checked; render(); return; }
  /* اختيار الصنف يضبط العيار تلقائيًا من عيار الصنف (إن كان له عيار) */
  if (l && t.dataset.f === 'cat' && l.t !== 'pool' && CATK[t.value]) { l.karat = CATK[t.value]; var ks = t.closest('tr').querySelector('[data-f=karat]'); if (ks) { if (![].some.call(ks.options, function (o) { return o.value === l.karat; })) ks.add(new Option(l.karat, l.karat)); ks.value = l.karat; } }
if (l && t.dataset.f === 'cat' && l.t === 'pool') render(); else if (l && t.dataset.f === 'karat') render();
});
function addFiles(i, files) { var ln = L[i]; [].forEach.call(files, function (fl) { if (/^image\//.test(fl.type)) pushImg(ln.imgs, fl); }); render(); var r = document.querySelector('#tbLines tr[data-d="' + i + '"]'); if (r) r.scrollIntoView({ block: 'nearest' }); }
$('tbLines').addEventListener('click', function (e) {
  var T = e.target, d = T.closest('[data-del]'); if (d) { L.splice(+d.dataset.del, 1); render(); return; }
  var av = T.closest('[data-addvar]'); if (av) { L[+av.dataset.addvar].vars.push({ d: '', v: '' }); render(); return; }
  var dv = T.closest('[data-delvar]'); if (dv) { var q2 = dv.dataset.delvar.split(':'); L[+q2[0]].vars.splice(+q2[1], 1); render(); return; }
  var di = T.closest('[data-delimg]'); if (di) { var q3 = di.dataset.delimg.split(':'); L[+q3[0]].imgs.splice(+q3[1], 1); render(); return; }
  var dp = T.closest('[data-delpend]'); if (dp) { var lp = L[+dp.dataset.delpend]; lp.pend = null; lp.pendSrc = null; render(); return; }
  var cc = T.closest('[data-calc]'); if (cc) { cOpen(+cc.dataset.calc); return; }
  var g = T.closest('[data-tg]'); if (g) { var l = L[+g.dataset.tg]; l.open = !l.open; render(); }
});
['dragover', 'dragleave', 'drop'].forEach(function (ev) {
  $('tbLines').addEventListener(ev, function (e) {
    var z = e.target.closest && e.target.closest('[data-drop]'); if (!z) return; e.preventDefault();
    if (ev === 'dragover') z.classList.add('is-over'); else z.classList.remove('is-over');
    if (ev === 'drop' && e.dataTransfer) addFiles(+z.dataset.drop, e.dataTransfer.files);
  });
});
['d-party'].forEach(function (id) { $(id).addEventListener('input', render); $(id).addEventListener('change', render); });
if (CFG.fix) { var hl = []; if (CFG.fix.lockParty) hl = hl.concat(['rowParty','kindSeg','bAddParty']); if (CFG.fix.lockSettle) hl = hl.concat([]); lockHdr(hl); }
$('bSave').onclick = function () { save(false); };
if ($('bPost')) $('bPost').onclick = function () { save(true); };
if ($('bPrint')) $('bPrint').onclick = function () { save(false, true); };
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
window.addEventListener('pageshow', function (e) { if (e.persisted) submitting = false; });
window.addEventListener('beforeunload', function (e) { if (dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });

function dlgOpen() { return !$('dlgQA').hidden || !$('dlgCalc').hidden || ($('dlgImp') && !$('dlgImp').hidden); }
document.addEventListener('keydown', function (e) {
  var k = e.key, mod = e.ctrlKey || e.metaKey;
  if (GkUi.dialogOpen()) return;
  if (!$('dlgCalc').hidden) { if (k === 'Escape') { e.preventDefault(); $('cNo').click(); } else if (k === 'Enter' && e.target.tagName !== 'BUTTON') { e.preventDefault(); $('cSell').click(); } return; }
  if (!$('dlgQA').hidden) { if (k === 'Escape') { e.preventDefault(); $('qaNo').click(); } else if (mod && e.code === 'KeyS') { e.preventDefault(); qaSave(); } return; }
  if ($('dlgImp') && !$('dlgImp').hidden) { if (k === 'Escape') { e.preventDefault(); $('iNo').click(); } else if (k === 'Enter' && e.target.tagName !== 'SELECT' && e.target.tagName !== 'BUTTON') { e.preventDefault(); $('iOk').click(); } return; }
  if (mod && e.code === 'KeyS') { e.preventDefault(); save(false); return; }
  if (mod && e.code === 'KeyP') { e.preventDefault(); if ($('bPrint')) save(false, true); return; }
  if (e.code === 'F9') { if ($('bPost')) { e.preventDefault(); save(true); } return; }
  if (k === 'Insert' || e.code === 'F7') { e.preventDefault(); addLine(); return; }
  if (e.altKey && /^Digit[12]$/.test(e.code)) { e.preventDefault(); setKind(['supplier', 'customer'][+e.code.slice(5) - 1]); return; }
  if (e.altKey && e.code === 'KeyD') { e.preventDefault(); var i = lineOf(document.activeElement); if (i < 0) i = L.length - 1; if (L[i] && L[i].t === 'item') { L[i].open = !L[i].open; render(); } return; }
  if (k === 'Escape') { if (!$('d-pdd').hidden) { $('d-pdd').hidden = true; e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);

GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button',
  modal: function () { return dlgOpen() || GkUi.dialogOpen(); },
  enter: function (e, el) { if (el === psI && !$('d-pdd').hidden && pRes.length) { pickParty(pRes[pAct >= 0 ? pAct : 0]); return true; } return false; },
  arrow: function (e, el, dir) { if (el === psI && !$('d-pdd').hidden && pRes.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); pAct = Math.max(0, Math.min(pRes.length - 1, pAct + (dir === 'down' ? 1 : -1))); pDraw(); return true; } return false; }
});

/* ===== تهيئة ===== */
CFG.initial.forEach(function (x) { L.push(hydrate(x)); });
fillParty(); if (CFG.party) pickParty(CFG.party);
setKind(kind, true); render();
if (SERVER_ERRORS.length && !$('banner').children.length) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + esc(SERVER_ERRORS[0]) + '</p></div>'; ghyIcons($('banner')); }
if (CFG.initial.some(function (x) { return (x.err || []).length; })) toast('بعض القطع تحتاج تصحيحًا — راجع الأسطر المظلّلة');
