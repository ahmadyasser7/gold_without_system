{{-- جافاسكربت نموذج سند الشراء V2 (يُضمَّن داخل _form.blade.php؛ يتوقع CFG). لا تستعمل علامة at ولا قوسين مزدوجين متتاليين هنا (Blade). --}}
var $ = function (i) { return document.getElementById(i); };
var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
var f = function (n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
var num = function (s) { var v = parseFloat(String(s == null ? '' : s).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; })); return isNaN(v) ? 0 : v; };
var CATS = CFG.cats.map(function (c) { return [c.id, c.name]; });
var CATK = {}; CFG.cats.forEach(function (c) { CATK[c.id] = c.karat; });
var KAR = ['18', '21', '22', '24'];
var kind = CFG.ctype, L = [], ID = (CFG.idImgs || []).map(function (m) { return { id: m.id, src: m.src }; }), openAll = false, submitting = false;

function opt(a, sel) { return a.map(function (x) { return '<option value="' + esc(x[0]) + '"' + (String(x[0]) === String(sel) ? ' selected' : '') + '>' + esc(x[1]) + '</option>'; }).join(''); }
function karOpts(sel) { var a = KAR.slice(); if (sel && a.indexOf(String(sel)) === -1) a.unshift(String(sel)); return a.map(function (k) { return '<option' + (String(k) === String(sel) ? ' selected' : '') + '>' + esc(k) + '</option>'; }).join(''); }
function ghy(el) { if (window.ghyIcons) ghyIcons(el); }

/* ===== العميل ===== */
function setKind(k, silent) {
  kind = k; var c = k === 'cash';
  document.querySelectorAll('#kindSeg button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.k === k); });
  if (c && $('partyInfo')) $('partyInfo').hidden = true;
  $('h-ctype').value = k; $('rowReg').hidden = c; $('rowCashN').hidden = !c; $('rowCashP').hidden = !c;
  var kyc = !CFG.ns || c; document.querySelectorAll('[data-kyc]').forEach(function (e) { e.hidden = !kyc; e.querySelectorAll('input,select').forEach(function (i) { if (i.id !== 'idFile' || true) i.disabled = !kyc; }); });
  $('d-party').disabled = c; if ($('d-supplier')) $('d-supplier').disabled = c; $('d-cname').disabled = !c; $('d-cphone').disabled = !c;
  if (!silent) { var t = c ? $('d-cname') : $('d-psearch'); t.focus(); }
}
function clearParty() { window.partyInfoLoad && partyInfoLoad($('partyInfo'), null); $('d-party').value = ''; if ($('d-supplier')) $('d-supplier').value = ''; $('d-psearch').value = ''; $('pBadge').hidden = true; $('d-pdd').hidden = true; }
function pickParty(p) {
  var isS = p.type === 'supplier'; $('d-party').value = isS ? '' : p.id; if ($('d-supplier')) $('d-supplier').value = isS ? p.id : '';
  $('d-psearch').value = p.name + (p.number ? ' — ' + p.number : ''); $('pBadge').textContent = '✓ ' + (CFG.ns ? (isS ? 'مورد: ' : 'عميل: ') : '') + p.name; $('pBadge').hidden = false;
  $('d-pdd').hidden = true; $('d-psearch').setAttribute('aria-expanded', 'false');
  if (window.partyInfoLoad) partyInfoLoad($('partyInfo'), isS ? 'supplier' : 'customer', p.id);
}
var pAct = -1, pRes = [], pTimer = null, pCtl = null;
function pDraw() {
  var dd = $('d-pdd');
  dd.innerHTML = pRes.length ? pRes.map(function (p, i) { return '<button type="button" class="p3-pick__item fsa-dd__i' + (i === pAct ? ' is-on' : '') + '" role="option" data-p="' + i + '" style="display:grid;grid-template-columns:30px 1fr auto;gap:8px;align-items:center;text-align:start"><span class="ui-chip" style="justify-content:center">' + esc((p.name || '?').charAt(0)) + '</span><span class="fsa-dd__nm">' + esc(p.name) + (CFG.ns ? ' <span class="pv-tag ' + (p.type === 'supplier' ? 'pv-tag--s">مورد' : 'pv-tag--c">عميل') + '</span>' : '') + '</span><span class="cmp-sub__hint mono" style="margin:0"><bdi>ID: ' + esc(p.id) + '</bdi> • <bdi>رقم: ' + esc(p.number || '—') + '</bdi></span></button>'; }).join('') : '<div class="p3-pick__add" role="status"><p>لا توجد نتائج مطابقة</p></div>';
  dd.hidden = false; $('d-psearch').setAttribute('aria-expanded', 'true');
}
function pSearch() {
  var q = $('d-psearch').value.trim(); if (!q) { $('d-pdd').hidden = true; return; }
  clearTimeout(pTimer); if (pCtl) pCtl.abort();
  pTimer = setTimeout(function () {
    pCtl = new AbortController();
    var go = function (u, t) { return fetch(u + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: pCtl.signal }).then(function (r) { return r.json(); }).then(function (d) { return (d || []).map(function (x) { x.type = t; return x; }); }); };
    var reqs = [go(CFG.url.customers, 'customer')]; if (CFG.ns && CFG.url.suppliers) reqs.push(go(CFG.url.suppliers, 'supplier').catch(function () { return []; }));
    Promise.all(reqs)
      .then(function (d) { pRes = [].concat.apply([], d); pAct = -1; pDraw(); }).catch(function (e) { if (e.name !== 'AbortError') $('d-pdd').hidden = true; });
  }, 250);
}

/* ===== الأسطر ===== */
function newLine() {
  return { vars: CFG.vdefs.map(function (d) { return { d: d.id, v: '' }; }), imgs: [], cat: '', name: '', karat: '21', w: '', cost: '', add: '', sell: '', card: '', cond: 'new', extra: '', model: '', purity: '', color: '', desc: '', open: false, err: [] };
}
function hydrate(x, i) {
  var l = newLine(); if (x.id) l.id = x.id;
  l.cat = String(x.category_id || ''); l.name = x.name || ''; l.karat = x.karat ? String(x.karat) : l.karat;
  l.w = x.weight_g === null || x.weight_g === undefined ? '' : String(x.weight_g); l.cost = x.cost === null || x.cost === undefined ? '' : String(x.cost);
  l.add = x.additional_cost ? String(x.additional_cost) : ''; l.sell = x.sell_price && +x.sell_price ? String(x.sell_price) : ''; l.card = x.card_price ? String(x.card_price) : '';
  l.cond = x.condition === 'used' ? 'used' : 'new'; l.extra = x.extra_number || ''; l.model = x.model_number || ''; l.purity = x.purity || ''; l.color = x.color || ''; l.desc = x.description || '';
  (x.variants || []).forEach(function (v) { var m = l.vars.filter(function (q) { return String(q.d) === String(v.d); })[0]; if (m) m.v = v.v == null ? '' : String(v.v); });
  l.imgs = (x.images || []).map(function (m) { return { id: m.id, src: m.src }; });
  l.err = (CFG.lineErrs && CFG.lineErrs[i]) || [];
  if (l.err.length) l.open = true;
  return l;
}
function totals() {
  var sum = 0, add = 0; L.forEach(function (l) { sum += num(l.cost); add += num(l.add); });
  sum = round2(sum); add = round2(add); return { sum: sum, add: add, tot: round2(sum + add), cnt: L.length };
}
function paintTotals() {
  var t = totals(); $('tCnt').textContent = t.cnt; $('tNet').textContent = f(t.sum); if ($('tAdd')) $('tAdd').textContent = f(t.add); $('tTot').textContent = f(t.tot);
  $('lineInfo').textContent = L.length ? (L.length + ' سطر') : '';
}
function imgsHtml(arr, kindKey, i) {
  return arr.map(function (m, j) { return '<div class="pc-img' + (m.file ? ' is-x' : '') + '" title="صورة"><img src="' + esc(m.src) + '" alt="صورة"><button type="button" data-delimg="' + kindKey + ':' + i + ':' + j + '" aria-label="حذف الصورة">×</button></div>'; }).join('');
}
function errHtml(l) { return (l.err || []).length ? '<span class="pc-err">' + l.err.map(esc).join('، ') + '</span>' : ''; }
function row(l, i) {
  var h = '<tr data-i="' + i + '"' + ((l.err || []).length ? ' class="is-err"' : '') + '><td class="fsa-n">' + (i + 1) + '</td>';
  h += '<td><select class="ui-input" data-f="cat" aria-label="الصنف"><option value="">اختر…</option>' + opt(CATS, l.cat) + '</select></td>'
    + '<td class="p3-wrap"><input class="ui-input" data-f="name" maxlength="150" value="' + esc(l.name) + '" placeholder="اسم القطعة" aria-label="اسم القطعة">' + errHtml(l) + '</td>'
    + '<td class="fsa-c"><select class="ui-input mono" data-f="karat" aria-label="العيار">' + karOpts(l.karat) + '</select></td>'
    + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="w" value="' + esc(l.w) + '" aria-label="الوزن (جرام)"></td>'
    + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="cost" value="' + esc(l.cost) + '" aria-label="التكلفة"></td>'
    + (CFG.ns ? '' : '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="add" value="' + esc(l.add) + '" aria-label="تكلفة إضافية"></td>'
    + '<td class="fsa-c"><input class="ui-input mono" inputmode="decimal" data-f="sell" value="' + esc(l.sell) + '" aria-label="سعر البيع"></td>');
  h += '<td class="is-del fsa-x"><button class="ui-btn ui-btn--plain" type="button" data-tg="' + i + '" aria-label="تفاصيل القطعة" title="تفاصيل القطعة (Alt+D)" aria-expanded="' + (!!l.open) + '"><i data-ic="list" data-s="14" data-w="1.8"></i></button><button class="ui-btn ui-btn--plain" type="button" data-del="' + i + '" aria-label="حذف"><i data-ic="x" data-s="14" data-w="1.8"></i></button></td></tr>';
  if (l.open) {
    var vh = l.vars.map(function (v, j) { var dn = (CFG.vdefs.filter(function (d) { return String(d.id) === String(v.d); })[0] || {}).name || ''; return '<div class="ui-field"><label class="ui-field__label">' + esc(dn) + '</label><div class="ui-field__control"><input class="ui-input" data-vi="' + j + '" data-vf="v" maxlength="100" value="' + esc(v.v) + '"></div></div>'; }).join('');
    h += '<tr class="pc-det" data-d="' + i + '"><td></td><td colspan="' + (CFG.ns ? 6 : 8) + '"><div class="p3e-grid">'
      + '<div class="ui-field"><label class="ui-field__label">الحالة (جديد / مستعمل)</label><div class="ui-field__control"><select class="ui-input" data-f="cond"><option value="new"' + (l.cond === 'new' ? ' selected' : '') + '>جديدة</option><option value="used"' + (l.cond === 'used' ? ' selected' : '') + '>مستعملة</option></select></div></div>'
      + (CFG.ns ? '' : '<div class="ui-field"><label class="ui-field__label">رقم إضافي</label><div class="ui-field__control"><input class="ui-input mono" maxlength="50" data-f="extra" value="' + esc(l.extra) + '"></div></div>')
      + (CFG.ns ? '' : '<div class="ui-field"><label class="ui-field__label">رقم الموديل</label><div class="ui-field__control"><input class="ui-input mono" maxlength="50" data-f="model" value="' + esc(l.model) + '"></div></div>')
      + (CFG.ns ? '' : '<div class="ui-field"><label class="ui-field__label">النقاء</label><div class="ui-field__control"><input class="ui-input" maxlength="50" data-f="purity" value="' + esc(l.purity) + '"></div></div>')
      + (CFG.ns ? '' : '<div class="ui-field"><label class="ui-field__label">اللون</label><div class="ui-field__control"><input class="ui-input" maxlength="50" data-f="color" value="' + esc(l.color) + '"></div></div>')
      + (CFG.ns ? '' : '<div class="ui-field"><label class="ui-field__label">سعر الكرت</label><div class="ui-field__control"><input class="ui-input mono" inputmode="decimal" data-f="card" value="' + esc(l.card) + '"></div></div>')
      + (CFG.ns ? '' : '<div class="ui-field w6"><label class="ui-field__label">الوصف</label><div class="ui-field__control"><input class="ui-input" maxlength="2000" data-f="desc" value="' + esc(l.desc) + '"></div></div>')
      + (vh ? '<div class="pc-sec half"><h4>المتغيرات <small>المواصفات الإضافية الخاصة بالقطعة</small></h4><div class="p3e-grid" style="grid-template-columns:repeat(2,1fr);padding:0">' + vh + '</div></div>' : '')
      + '<div class="pc-sec ' + (vh ? 'half' : 'w6') + '"><h4>صور القطعة' + (CFG.ns ? '' : ' *') + ' <small>' + (CFG.ns ? 'اختيارية' : 'صورة واحدة على الأقل') + '</small></h4><div class="pc-imgs">' + imgsHtml(l.imgs, 'l', i) + '</div><label class="pc-drop" data-drop="' + i + '"><i data-ic="upload" data-s="16" data-w="2"></i><b>اسحب صور القطعة هنا أو اضغط للاختيار</b><small>يمكنك اختيار عدة صور في المرة الواحدة</small><input type="file" multiple accept="image/*" data-img="' + i + '" hidden></label></div>'
      + '</div></td></tr>';
  }
  return h;
}
function renderIds() { $('idImgs').innerHTML = imgsHtml(ID, 'id', 0); }
function render() {
  $('tbLines').innerHTML = L.map(row).join(''); ghy($('tbLines'));
  $('nextNo').textContent = L.length + 1; $('hint').style.visibility = L.length ? 'hidden' : 'visible';
  paintTotals();
}
function addLine() { L.push(newLine()); render(); var r = document.querySelector('#tbLines tr[data-i="' + (L.length - 1) + '"] [data-f]'); if (r) r.focus(); }
function toast(m) { if (window.GkUi) GkUi.toast(m); }

/* ===== الصور ===== */
var pendingImgs = 0;
/* ضغط الصورة في المتصفح قبل الرفع: أطول ضلع 1600px وJPEG بجودة 0.8 (لا يُستبدل الأصل إن لم يصغر) */
function compressImg(file) {
  return new Promise(function (ok) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) return ok(file);
    createImageBitmap(file).then(function (bm) {
      var sc = Math.min(1, 1600 / Math.max(bm.width, bm.height)), c = document.createElement('canvas');
      c.width = Math.round(bm.width * sc); c.height = Math.round(bm.height * sc);
      var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(bm, 0, 0, c.width, c.height);
      c.toBlob(function (b) {
        if (!b || b.size >= file.size) return ok(file);
        ok(new File([b], (file.name || 'image').replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
      }, 'image/jpeg', 0.8);
    }).catch(function () { ok(file); });
  });
}
function pushFiles(arr, files, max) {
  [].forEach.call(files, function (fl) {
    if (/^image\//.test(fl.type) && (!max || arr.length < max)) {
      var m = { src: URL.createObjectURL(fl), file: fl }; arr.push(m); pendingImgs++;
      compressImg(fl).then(function (f) { m.file = f; pendingImgs--; });
    }
  });
}
function addFiles(i, files) { pushFiles(L[i].imgs, files); L[i].err = []; render(); var r = document.querySelector('#tbLines tr[data-d="' + i + '"]'); if (r) r.scrollIntoView({ block: 'nearest' }); }
$('idFile').addEventListener('change', function (e) { pushFiles(ID, e.target.files, 5); e.target.value = ''; renderIds(); });
['dragover', 'dragleave', 'drop'].forEach(function (ev) {
  $('idDrop').addEventListener(ev, function (e) { e.preventDefault(); if (ev === 'dragover') $('idDrop').classList.add('is-over'); else $('idDrop').classList.remove('is-over'); if (ev === 'drop' && e.dataTransfer) { pushFiles(ID, e.dataTransfer.files, 5); renderIds(); } });
});
$('idImgs').addEventListener('click', function (e) { var d = e.target.closest('[data-delimg]'); if (d) { ID.splice(+d.dataset.delimg.split(':')[2], 1); renderIds(); } });

/* ===== التحقق ===== */
function clearErr() { document.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); e.removeAttribute('aria-invalid'); }); document.querySelectorAll('.ui-field__error').forEach(function (e) { e.remove(); }); $('banner').innerHTML = ''; }
function mark(el, msg) { var fl = el.closest('.ui-field'); if (fl) { fl.classList.add('is-invalid'); var m = document.createElement('span'); m.className = 'ui-field__error'; m.textContent = msg; fl.appendChild(m); } else el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, msg) { if (el) mark(el, msg); er.push(msg); first = first || el; }
  if (kind === 'registered') { if (!$('d-party').value && !($('d-supplier') && $('d-supplier').value)) bad($('d-psearch'), CFG.ns ? 'اختر العميل أو المورد' : 'اختر العميل المسجل'); }
  else { if (!$('d-cname').value.trim()) bad($('d-cname'), 'اكتب اسم العميل النقدي'); if (!$('d-cphone').value.trim()) bad($('d-cphone'), 'اكتب رقم جوال العميل'); }
  var needKyc = !CFG.ns || kind === 'cash';
  if (needKyc && !$('d-idno').value.trim()) bad($('d-idno'), 'اكتب رقم هوية العميل');
  if (needKyc && !$('d-nat').value) bad($('d-nat'), 'اختر جنسية العميل');
  if (!$('d-date').value.trim()) bad($('d-date'), 'تاريخ السند مطلوب');
  if (needKyc && !ID.length) { er.push('أضف صورة هوية العميل'); first = first || $('idFile'); $('idDrop').classList.add('is-invalid'); }
  if (!L.length) { er.push('أضف قطعة واحدة على الأقل للسند قبل الحفظ.'); first = first || $('bAdd'); }
  L.forEach(function (l, i) {
    var q = function (s) { return document.querySelector('#tbLines tr[data-i="' + i + '"] [data-f=' + s + ']') || document.querySelector('#tbLines tr[data-d="' + i + '"] [data-f=' + s + ']'); };
    if (!l.cat) bad(q('cat'), 'السطر ' + (i + 1) + ': اختر الصنف');
    if (String(l.w).trim() === '' || num(l.w) < 0) bad(q('w'), 'السطر ' + (i + 1) + ': الوزن مطلوب');
    if (String(l.cost).trim() === '' || num(l.cost) < 0) bad(q('cost'), 'السطر ' + (i + 1) + ': التكلفة مطلوبة');
    if (!CFG.ns && !l.imgs.length) { l.open = true; er.push('السطر ' + (i + 1) + ': أضف صورة واحدة على الأقل'); l.err = ['أضف صورة واحدة على الأقل']; first = first || q('cat'); }
  });
  if (er.length) {
    var anyImg = L.some(function (l) { return (l.err || []).length; });
    if (anyImg) { render(); }
    $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> ' + esc(er[0]) + (er.length > 1 ? ' <small>(+' + (er.length - 1) + ' أخرى)</small>' : '') + '</p></div>'; ghy($('banner')); if (first && first.focus) first.focus();
  }
  return er.length === 0;
}

/* ===== الإرسال: حقول lines[i][...] المخفية + ملفات الصور (إرسال النموذج العادي) ===== */
function hi(name, v) { return '<input type="hidden" name="' + name + '" value="' + esc(v) + '">'; }
function addFileInput(hid, name, files) {
  if (!files.length) return; var dt = new DataTransfer(); files.forEach(function (fl) { dt.items.add(fl); });
  var inp = document.createElement('input'); inp.type = 'file'; inp.name = name; inp.multiple = true; inp.hidden = true; inp.files = dt.files; hid.appendChild(inp);
}
function build(after) {
  var h = '', hid = $('hid'); hid.innerHTML = '';
  L.forEach(function (l, i) {
    var p = 'lines[' + i + ']';
    if (l.id) h += hi(p + '[id]', l.id);
    h += hi(p + '[category_id]', l.cat) + hi(p + '[name]', l.name) + hi(p + '[extra_number]', l.extra) + hi(p + '[model_number]', l.model) + hi(p + '[karat]', l.karat)
      + hi(p + '[purity]', l.purity) + hi(p + '[color]', l.color) + hi(p + '[weight_g]', l.w) + hi(p + '[cost]', l.cost) + hi(p + '[additional_cost]', l.add)
      + hi(p + '[sell_price]', l.sell) + hi(p + '[card_price]', l.card) + hi(p + '[condition]', l.cond) + hi(p + '[description]', l.desc);
    var j = 0; l.vars.forEach(function (v) { if (!v.d || String(v.v).trim() === '') return; h += hi(p + '[variants][' + j + '][variant_definition_id]', v.d) + hi(p + '[variants][' + j + '][value]', v.v); j++; });
    l.imgs.forEach(function (m) { if (m.id && !m.file) h += hi(p + '[keep_image_ids][]', m.id); });
  });
  var idOn = !CFG.ns || kind === 'cash';
  if (idOn) ID.forEach(function (m) { if (m.id && !m.file) h += hi('keep_id_image_ids[]', m.id); });
  h += hi('after_save', after);
  hid.innerHTML = h;
  L.forEach(function (l, i) { addFileInput(hid, 'lines[' + i + '][images][]', l.imgs.filter(function (m) { return m.file; }).map(function (m) { return m.file; })); });
  if (idOn) addFileInput(hid, 'id_images[]', ID.filter(function (m) { return m.file; }).map(function (m) { return m.file; }));
}
function save(after) {
  if (submitting) return;
  if (pendingImgs > 0) { setTimeout(function () { save(after); }, 150); return; }
  if (!validate()) return;
  submitting = true; ['bSave', 'bPreview'].forEach(function (id) { $(id).disabled = true; });
  ['d-date', 'd-birth'].forEach(function (id) { $(id).value = $(id).value.replace(/\//g, '-'); });
  build(after); $('frm').submit();
}
function dirty() { return L.length > 0 || ID.length > 0 || !!$('d-party').value || !!($('d-supplier') && $('d-supplier').value) || !!$('d-note').value; }
function leave() {
  if (CFG.edit || !dirty() || submitting) { submitting = true; location.href = CFG.url.back; return; }
  GkUi.confirm('توجد بيانات غير محفوظة في هذا السند، وسيتم تجاهلها إن خرجت الآن.', { title: 'إلغاء السند؟', ok: 'إلغاء وخروج', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.back; } });
}

/* ===== إضافة عميل سريعة ===== */
function qaOpen() {
  if (!CFG.url.customerStore) return;
  $('qaT').textContent = 'عميل جديد'; $('qaS').textContent = 'أضف بيانات العميل وسيتم اختياره تلقائيًا بعد الحفظ'; $('qaNL').textContent = 'اسم العميل *'; $('qaOkL').textContent = 'حفظ العميل'; $('qaPR').hidden = false; $('qaErr').hidden = true;
  document.querySelectorAll('[data-qa]').forEach(function (e) { e.value = ''; }); $('dlgQA').hidden = false; $('qa-n').focus();
}
function qaSave() {
  var er = [];
  if (!$('qa-n').value.trim()) er.push('اسم العميل مطلوب'); if (!$('qa-p').value.trim()) er.push('رقم الجوال مطلوب للعميل');
  function showErr(m) { $('qaErr').innerHTML = '<p style="margin:0"><b>' + esc(m) + '</b></p>'; $('qaErr').hidden = false; }
  if (er.length) { showErr(er[0]); return; }
  var fd = new FormData(); document.querySelectorAll('[data-qa]').forEach(function (e) { fd.append(e.dataset.qa, e.value); }); fd.append('_token', document.querySelector('#frm input[name=_token]').value);
  $('qaOk').disabled = true;
  fetch(CFG.url.customerStore, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 201) { $('dlgQA').hidden = true; pickParty(x.j); if (window.appToast) appToast('تمت إضافة العميل بنجاح.'); return; }
      if (x.s === 422 && x.j.errors) { showErr(Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0]); return; }
      showErr((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.');
    }).catch(function () { showErr('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); }).then(function () { $('qaOk').disabled = false; });
}

/* ===== أحداث الصفحة ===== */
$('kindSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) setKind(b.dataset.k); });
$('bAdd').onclick = addLine;
$('bFold').onclick = function () { openAll = !openAll; L.forEach(function (l) { l.open = openAll; }); $('bFold').lastChild.textContent = openAll ? 'طيّ كل التفاصيل' : 'فتح كل التفاصيل'; render(); };
var psI = $('d-psearch');
psI.addEventListener('input', function () { if (window.partyInfoLoad) partyInfoLoad($('partyInfo'), null); $('d-party').value = ''; if ($('d-supplier')) $('d-supplier').value = ''; $('pBadge').hidden = true; pAct = -1; pSearch(); });
psI.addEventListener('focus', function () { if (psI.value.trim() && !$('d-party').value) pSearch(); });
psI.addEventListener('blur', function () { setTimeout(function () { $('d-pdd').hidden = true; }, 150); });
$('d-pdd').addEventListener('mousedown', function (e) { var b = e.target.closest('.fsa-dd__i'); if (b) { e.preventDefault(); pickParty(pRes[+b.dataset.p]); } });
$('bAddParty').hidden = !CFG.url.customerStore;
$('bAddParty').onclick = qaOpen; $('qaOk').onclick = qaSave; $('qaNo').onclick = function () { $('dlgQA').hidden = true; $('d-psearch').focus(); };

function lineOf(el) { var tr = el.closest('tr[data-i], tr[data-d]'); return tr ? +(tr.dataset.i !== undefined ? tr.dataset.i : tr.dataset.d) : -1; }
$('tbLines').addEventListener('input', function (e) {
  var t = e.target, l = L[lineOf(t)]; if (!l) return;
  if (t.dataset.vf) { l.vars[+t.dataset.vi].v = t.value; return; }
  var fl = t.dataset.f; if (!fl) return; l[fl] = t.value;
  if (t.classList.contains('is-invalid')) t.classList.remove('is-invalid');
  if (fl === 'cat' && CATK[t.value]) { l.karat = CATK[t.value]; var ks = t.closest('tr').querySelector('[data-f=karat]'); if (ks) { if (![].some.call(ks.options, function (o) { return o.value === l.karat || o.text === l.karat; })) ks.add(new Option(l.karat, l.karat)); ks.value = l.karat; } }
  if (['w', 'cost', 'add'].indexOf(fl) > -1) paintTotals();
});
$('tbLines').addEventListener('change', function (e) {
  var t = e.target, fi = t.dataset && t.dataset.img;
  if (fi !== undefined && fi !== '') { addFiles(+fi, t.files); t.value = ''; }
});
$('tbLines').addEventListener('click', function (e) {
  var T = e.target, d = T.closest('[data-del]'); if (d) { L.splice(+d.dataset.del, 1); render(); return; }
  var di = T.closest('[data-delimg]'); if (di) { var q = di.dataset.delimg.split(':'); L[+q[1]].imgs.splice(+q[2], 1); render(); return; }
  var g = T.closest('[data-tg]'); if (g) { var l = L[+g.dataset.tg]; l.open = !l.open; render(); }
});
['dragover', 'dragleave', 'drop'].forEach(function (ev) {
  $('tbLines').addEventListener(ev, function (e) {
    var z = e.target.closest && e.target.closest('[data-drop]'); if (!z) return; e.preventDefault();
    if (ev === 'dragover') z.classList.add('is-over'); else z.classList.remove('is-over');
    if (ev === 'drop' && e.dataTransfer) addFiles(+z.dataset.drop, e.dataTransfer.files);
  });
});
$('bSave').onclick = function () { save('preview'); };
$('bPreview').onclick = function () { save('preview'); };
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
window.addEventListener('pageshow', function (e) { if (e.persisted) { submitting = false; ['bSave', 'bPreview'].forEach(function (id) { $(id).disabled = false; }); } });
window.addEventListener('beforeunload', function (e) { if (!CFG.edit && dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });

document.addEventListener('keydown', function (e) {
  var k = e.key, mod = e.ctrlKey || e.metaKey;
  if (window.GkUi && GkUi.dialogOpen()) return;
  if (!$('dlgQA').hidden) { if (k === 'Escape') { e.preventDefault(); $('qaNo').click(); } else if (mod && e.code === 'KeyS') { e.preventDefault(); qaSave(); } return; }
  if (mod && e.code === 'KeyS') { e.preventDefault(); save('index'); return; }
  if (k === 'Insert' || e.code === 'F7') { e.preventDefault(); addLine(); return; }
  if (e.altKey && /^Digit[12]$/.test(e.code)) { e.preventDefault(); setKind(['registered', 'cash'][+e.code.slice(5) - 1]); return; }
  if (e.altKey && e.code === 'KeyD') { e.preventDefault(); var i = lineOf(document.activeElement); if (i < 0) i = L.length - 1; if (L[i]) { L[i].open = !L[i].open; render(); } return; }
  if (k === 'Escape') { if (!$('d-pdd').hidden) { $('d-pdd').hidden = true; e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);

GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button',
  modal: function () { return !$('dlgQA').hidden || (window.GkUi && GkUi.dialogOpen()); },
  enter: function (e, el) { if (el === psI && !$('d-pdd').hidden && pRes.length) { pickParty(pRes[pAct >= 0 ? pAct : 0]); return true; } return false; },
  arrow: function (e, el, dir) { if (el === psI && !$('d-pdd').hidden && pRes.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); pAct = Math.max(0, Math.min(pRes.length - 1, pAct + (dir === 'down' ? 1 : -1))); pDraw(); return true; } return false; }
});

/* ===== تهيئة ===== */
(CFG.lines || []).forEach(function (x, i) { L.push(hydrate(x, i)); });
if (!L.length) L.push(newLine());
if (CFG.party) pickParty(CFG.party);
setKind(kind, true); renderIds(); render();
