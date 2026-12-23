{{-- V2 · مصمم الكرت — من docs/design-proposals/settings/card-builder (A-1-card-builder). بملء العرض بلا رف.
     منطق المصمم منقول من settings/card-designs/_builder-script (نفس بيانات layout_json وراوتات الحفظ/المعاينة).
     المتغيرات: $cardDesign, $fields, $identifierFields, $previewItem. --}}
@extends('v2.layouts.gk')
@php
    use App\Support\V2SysIcons as I;
    $favTitle = 'مصمم الكرت — '.$cardDesign->name;
    $mm = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $canSave = current_employee_can_route('settings.card-designs.layout');
@endphp
@section('title', 'مصمم الكرت')
@push('head')
@include('v2.settings._sys-css')
<style>
.gk-root .cb{flex:1;min-height:0;display:grid;grid-template-columns:170px minmax(0,3fr) minmax(0,1fr);gap:8px;padding:8px 10px 6px;align-items:start;overflow:auto}
.gk-root .cb-p{order:2;background:#fff;border:1px solid #b9c0cb}.gk-root .cb-stage{order:1}.gk-root .cb-p.pal{order:0}
.gk-root .cb-p h3{margin:0;min-height:24px;display:flex;align-items:center;padding:2px 10px;background:#e9ecf1;font-size:12.5px}
.gk-root .cb-pal button,.gk-root .cb-ly{display:flex;align-items:center;gap:7px;width:100%;min-height:28px;padding:0 10px;border:0;border-bottom:1px solid #eef0f4;background:#fff;font:inherit;font-size:12px;cursor:pointer;text-align:start;color:#16233b}
.gk-root .cb-pal button:hover,.gk-root .cb-ly:hover{background:#f6f8fb}.gk-root .cb-ly.sel{background:#eef1f6;font-weight:700;border-inline-start:3px solid #3a4a66}
.gk-root .cb-lyh{padding:3px 10px;background:#e9ecf1;font-weight:700;font-size:12px;color:#46556f;border-top:1px solid #d0d4da}
.gk-root .cb-stage{border:1px solid #b9c0cb;padding:12px;display:flex;flex-direction:column;align-items:center;gap:8px;min-height:calc((100vh - 130px)/.92);overflow:auto;background-color:#dfe5ef;background-image:linear-gradient(#d3dae7 1px,transparent 1px),linear-gradient(90deg,#d3dae7 1px,transparent 1px);background-size:12px 12px}
.gk-root .cb-tb{display:flex;gap:10px;align-items:center;align-self:stretch;background:#fff;border:1px solid #b9c0cb;min-height:28px;padding:0 8px;font-size:12px;flex-wrap:wrap}.gk-root .cb-tb .sp{flex:1}
.gk-root .cb-wrap{position:relative;margin-top:10px;max-width:100%;overflow:auto}
.gk-root #cardCanvas{position:relative;border:1px solid #8f9aab;box-shadow:0 2px 8px rgba(0,0,0,.12);overflow:hidden}
.gk-root .cb-element{position:absolute;box-sizing:border-box;cursor:move;border:1px dashed transparent}.gk-root .cb-element:hover{border-color:#8f9aab}
.gk-root .cb-element.is-selected{border:1px solid #155eef;background:rgba(21,94,239,.06)}
.gk-root .cb-resize-handle{position:absolute;width:9px;height:9px;background:#155eef;border:1.5px solid #fff;bottom:-5px;left:-5px;cursor:nwse-resize;z-index:50;display:none}.gk-root .cb-element.is-selected .cb-resize-handle{display:block}
.gk-root .cb-ru{font-size:10px;color:#6b7893;display:flex;justify-content:space-between}
.gk-root .cb-pp{padding:8px 10px;display:flex;flex-direction:column;gap:8px}
.gk-root .cb-pr{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.gk-root .cb-pp input[type=color].x-i{padding:1px 2px}
.gk-root .cb-pv{position:relative}.gk-root .cb-pvr{max-height:200px;overflow:auto;border:1px solid #b9c0cb;margin-top:4px}.gk-root .cb-pvr button{display:block;width:100%;text-align:start;border:0;border-bottom:1px solid #eef0f4;background:#fff;padding:4px 8px;font:inherit;font-size:12px;cursor:pointer}.gk-root .cb-pvr button:hover{background:#f6f8fb}
</style>
@endpush

@section('gk_bar')
@include('v2.settings._sys-nav', [
    'crumbs' => [['تصميم كروت القطع', route('settings.card-designs.index')]],
    'crumb' => 'مصمم الكرت — '.$cardDesign->name,
    'titleHtml' => '<span class="sr-only">مصمم الكرت — '.e($cardDesign->name).'</span>',
    'actsHtml' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrev" data-dlg-open="dPrev">'.I::ic('eye').' معاينة ببيانات حقيقية</button>'.($canSave ? '<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="saveLayoutBtn">'.I::ic('check').' حفظ التخطيط <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>' : ''),
])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac">
<div class="cb" id="cardBuilder"
    data-design-id="{{ $cardDesign->id }}" data-width-mm="{{ $cardDesign->width_mm }}" data-height-mm="{{ $cardDesign->height_mm }}"
    data-save-url="{{ route('settings.card-designs.layout', $cardDesign) }}" data-preview-url="{{ route('settings.card-designs.preview-item', $cardDesign) }}"
    data-search-url="{{ route('items.search') }}" data-bg="{{ $cardDesign->background_color ?: '#ffffff' }}"
    data-fields='@json($fields)' data-identifier-fields='@json($identifierFields)' data-initial-elements='@json($cardDesign->elements())'>
  <aside class="cb-p"><h3>خصائص: <span id="pt">—</span></h3><div class="cb-pp" id="propertiesPanel"><p class="x-h" style="text-align:center;padding:14px 0">اختر عنصرًا من الكانفاس أو الطبقات لتعديل خصائصه</p></div></aside>
  <div class="cb-stage"><div class="cb-tb"><span>المقاس <b class="mono" dir="ltr">{{ $mm($cardDesign->width_mm) }} × {{ $mm($cardDesign->height_mm) }} مم</b></span><span>تكبير</span><span class="x-seg" id="cz"><button type="button" data-z="3">100%</button><button type="button" data-z="6" class="on">200%</button><button type="button" data-z="9">300%</button></span><span class="sp"></span><span class="x-h">اسحب العنصر لتحريكه · Delete لحذفه · الأسهم لنقل 0.5 مم · Shift+نقر لتحديد متعدد</span></div>
    <div class="cb-wrap"><div id="cardCanvas"></div></div><div class="cb-ru"><span class="x-h" id="pvNote">معاينة ببيانات وهمية</span></div></div>
  <aside class="cb-p pal"><h3>عناصر الكرت</h3><div class="cb-pal">
    @foreach ([['text', 'نص ثابت', 'text'], ['dynamic_text', 'نص من بيانات القطعة', 'db'], ['rectangle', 'مستطيل', 'layout'], ['line', 'خط فاصل', 'move'], ['barcode', 'باركود', 'bar'], ['qr_code', 'QR', 'qr']] as [$t, $l, $ic])
      <button type="button" data-add-element="{{ $t }}">{!! I::ic($ic, 13) !!} {{ $l }}</button>
    @endforeach</div><div class="cb-lyh">الطبقات</div><div id="layersList"></div></aside>
</div>
</div></div>

<div class="ac-dlg" id="dPrev" hidden><div style="--dw:460px"><h3>معاينة ببيانات قطعة حقيقية</h3><div class="b"><div class="full x-f cb-pv"><label class="x-l">كود القطعة</label><input class="x-i" id="pvQ" autocomplete="off" placeholder="ابحث بكود القطعة للمعاينة..."><div class="cb-pvr" id="pvR" hidden></div></div></div>
  <div class="a"><button class="ui-btn ui-btn--plain" type="button" id="pvDummy">بيانات وهمية</button><button class="ui-btn ui-btn--plain" type="button" data-dlg-close>إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></div></div>
@endsection

@section('gk_keys')<span><kbd dir="ltr">Del</kbd> حذف العنصر</span><span><kbd dir="ltr">←↑→↓</kbd> نقل 0.5 مم</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
  var root = $('#cardBuilder'), PX = 6, SAVE_URL = root.dataset.saveUrl, PREVIEW_URL = root.dataset.previewUrl, SEARCH_URL = root.dataset.searchUrl;
  var FIELDS = JSON.parse(root.dataset.fields || '[]'), IDF = JSON.parse(root.dataset.identifierFields || '[]');
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var W_MM = parseFloat(root.dataset.widthMm), H_MM = parseFloat(root.dataset.heightMm);
  var canvas = $('#cardCanvas'), layersList = $('#layersList'), panel = $('#propertiesPanel');
  var elements = JSON.parse(root.dataset.initialElements || '[]'), selectedIds = [], previewValues = {}, counter = 1;
  var TL = { text: 'نص ثابت', dynamic_text: 'نص من بيانات', rectangle: 'مستطيل', line: 'خط', barcode: 'باركود', qr_code: 'QR' };
  var TI = { text: '<path d="M5 6V4h14v2M12 4v16M9 20h6"/>', dynamic_text: '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 2 4 3 8 3s8-1 8-3V5M4 12c0 2 4 3 8 3s8-1 8-3"/>', rectangle: '<rect x="3" y="4" width="18" height="16" rx="1"/>', line: '<path d="M3 12h18"/>', barcode: '<path d="M4 5v14M7 5v14M11 5v14M14 5v14M18 5v14M20 5v14"/>', qr_code: '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3M21 14v7h-4M14 21v-3"/>' };
  var ico = function (t, s) { return '<svg class="x-ic" width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + TI[t] + '</svg>'; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); };
  var isSel = function (id) { return selectedIds.indexOf(id) !== -1; };
  var mmPx = function (mm) { return mm * PX; }, pxMm = function (px) { return Math.round((px / PX) * 2) / 2; };
  function nextZ() { return elements.reduce(function (m, e) { return Math.max(m, e.z_index || 0); }, 0) + 1; }
  function defProps(t) {
    switch (t) {
      case 'text': return { content: 'نص', font_size: 10, color: '#000000', bold: false, text_align: 'right' };
      case 'dynamic_text': return { field_key: FIELDS[0] ? FIELDS[0].key : '', prefix: '', suffix: '', fallback_text: '', hide_if_empty: false, font_size: 10, color: '#000000', bold: false, text_align: 'right' };
      case 'rectangle': return { background_color: '#f1f5f9', border_color: '#94a3b8', border_width: 1 };
      case 'line': return { color: '#000000', thickness: 1 };
      case 'barcode': return { field_key: IDF[0] || '', show_text: true };
      case 'qr_code': return { field_key: IDF[0] || '' };
    } return {};
  }
  function defSize(t) { return { barcode: { width: 30, height: 12 }, qr_code: { width: 15, height: 15 }, line: { width: 20, height: 0.5 }, rectangle: { width: 20, height: 10 } }[t] || { width: 25, height: 6 }; }
  function addEl(t) { var s = defSize(t), el = { id: 'el_' + (counter++) + '_' + Date.now(), type: t, x: 2, y: 2, width: s.width, height: s.height, z_index: nextZ(), props: defProps(t) }; elements.push(el); selectedIds = [el.id]; render(); }
  function find(id) { for (var i = 0; i < elements.length; i++) if (elements[i].id === id) return elements[i]; return null; }
  function remove(ids) { elements = elements.filter(function (e) { return ids.indexOf(e.id) === -1; }); selectedIds = selectedIds.filter(function (i) { return ids.indexOf(i) === -1; }); render(); }
  function fLabel(k) { for (var i = 0; i < FIELDS.length; i++) if (FIELDS[i].key === k) return FIELDS[i].label; return k; }
  function elText(el) {
    if (el.type === 'text') return el.props.content || '';
    if (el.type === 'dynamic_text') { var v = previewValues[el.props.field_key]; if (v === undefined) v = '{' + '{ ' + fLabel(el.props.field_key) + ' }' + '}'; if (v === '' && el.props.fallback_text) v = el.props.fallback_text; return (el.props.prefix || '') + v + (el.props.suffix || ''); }
    return '';
  }
  function sizeCanvas() { canvas.style.width = (W_MM * PX) + 'px'; canvas.style.height = (H_MM * PX) + 'px'; canvas.style.background = root.dataset.bg; }
  function node(el) {
    var n = document.createElement('div'); n.className = 'cb-element' + (isSel(el.id) ? ' is-selected' : ''); n.dataset.elId = el.id;
    var st = n.style; st.left = mmPx(el.x) + 'px'; st.top = mmPx(el.y) + 'px'; st.width = mmPx(el.width) + 'px'; st.height = mmPx(el.height) + 'px'; st.zIndex = el.z_index;
    var k = PX / 6;
    if (el.type === 'text' || el.type === 'dynamic_text') { st.fontSize = ((el.props.font_size || 10) * k) + 'px'; st.color = el.props.color || '#000'; st.fontWeight = el.props.bold ? '800' : '500'; st.textAlign = el.props.text_align || 'right'; st.overflow = 'hidden'; st.lineHeight = '1.15'; st.whiteSpace = 'nowrap'; n.textContent = elText(el); }
    else if (el.type === 'rectangle') { st.background = el.props.background_color || 'transparent'; st.border = (el.props.border_width || 0) + 'px solid ' + (el.props.border_color || '#000'); }
    else if (el.type === 'line') { st.borderTop = (el.props.thickness || 1) + 'px solid ' + (el.props.color || '#000'); }
    else if (el.type === 'barcode') { st.background = 'repeating-linear-gradient(90deg,#000 0 2px,#fff 2px 4px)'; st.display = 'flex'; st.alignItems = 'flex-end'; st.justifyContent = 'center'; st.fontSize = (7 * k) + 'px'; st.color = '#334155'; var lb = document.createElement('span'); lb.style.background = '#fff'; lb.style.padding = '0 2px'; lb.textContent = previewValues[el.props.field_key] || fLabel(el.props.field_key); n.appendChild(lb); }
    else if (el.type === 'qr_code') { st.background = '#fff'; st.border = '1px solid #cbd5e1'; st.display = 'flex'; st.alignItems = 'center'; st.justifyContent = 'center'; n.innerHTML = '<svg width="70%" height="70%" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="1.8">' + TI.qr_code + '</svg>'; }
    var h = document.createElement('div'); h.className = 'cb-resize-handle'; h.addEventListener('mousedown', function (e) { startResize(e, el); }); n.appendChild(h);
    n.addEventListener('mousedown', function (e) {
      if (e.target === h) return;
      if (e.shiftKey) { var i = selectedIds.indexOf(el.id); if (i === -1) selectedIds.push(el.id); else selectedIds.splice(i, 1); } else if (selectedIds.indexOf(el.id) === -1) selectedIds = [el.id];
      startDrag(e, el); renderLayers(); renderProps(); markSel();
    });
    return n;
  }
  function markSel() { $$('.cb-element', canvas).forEach(function (n) { n.classList.toggle('is-selected', isSel(n.dataset.elId)); }); }
  function render() { sizeCanvas(); $$('.cb-element', canvas).forEach(function (n) { n.remove(); }); elements.slice().sort(function (a, b) { return (a.z_index || 0) - (b.z_index || 0); }).forEach(function (el) { canvas.appendChild(node(el)); }); renderLayers(); renderProps(); }
  function renderLayers() {
    layersList.innerHTML = '';
    if (!elements.length) { layersList.innerHTML = '<p class="x-h" style="padding:6px 10px">ما فيه عناصر بعد</p>'; return; }
    elements.slice().sort(function (a, b) { return (b.z_index || 0) - (a.z_index || 0); }).forEach(function (el) {
      var r = document.createElement('button'); r.type = 'button'; r.className = 'cb-ly' + (isSel(el.id) ? ' sel' : '');
      r.innerHTML = ico(el.type, 13) + '<span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + TL[el.type] + (el.type === 'dynamic_text' ? ' — ' + esc(fLabel(el.props.field_key)) : (el.type === 'text' ? ' — ' + esc((el.props.content || '').slice(0, 14)) : '')) + '</span>';
      r.addEventListener('click', function (e) { if (e.shiftKey) { var i = selectedIds.indexOf(el.id); if (i === -1) selectedIds.push(el.id); else selectedIds.splice(i, 1); } else selectedIds = [el.id]; renderLayers(); renderProps(); markSel(); });
      layersList.appendChild(r);
    });
  }
  function pf(l, h) { return '<div class="x-f"><label class="x-l">' + l + '</label>' + h + '</div>'; }
  function opts(list, sel) { return list.map(function (f) { var k = typeof f === 'string' ? f : f.key, l = typeof f === 'string' ? fLabel(f) : f.label; return '<option value="' + esc(k) + '"' + (k === sel ? ' selected' : '') + '>' + esc(l) + '</option>'; }).join(''); }
  var inp = function (p, v, x) { return '<input class="x-i mono" dir="ltr" inputmode="decimal" ' + (x || '') + ' data-prop="' + p + '" value="' + esc(v) + '">'; };
  var delBtn = '<button type="button" class="ui-btn ui-btn--soft" id="delBtn" style="color:#c4293a"><svg class="x-ic" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg> حذف العنصر <kbd class="dv-k" dir="ltr">Del</kbd></button>';
  function renderProps() {
    if (selectedIds.length > 1) { panel.innerHTML = '<b>' + selectedIds.length + ' عناصر محددة</b><p class="x-h">اسحب أي عنصر منها لتحريك المجموعة كاملة بنفس المسافة. Shift+نقر على عنصر يضيفه أو يزيله من التحديد.</p>' + delBtn; $('#pt').textContent = 'تحديد متعدد'; $('#delBtn').onclick = function () { remove(selectedIds.slice()); }; return; }
    var el = find(selectedIds[0]);
    if (!el) { panel.innerHTML = '<p class="x-h" style="text-align:center;padding:14px 0">اختر عنصرًا من الكانفاس أو الطبقات لتعديل خصائصه</p>'; $('#pt').textContent = '—'; return; }
    $('#pt').textContent = TL[el.type];
    var h = '<div class="cb-pr">' + pf('X (مم)', inp('x', el.x, 'step="0.5"')) + pf('Y (مم)', inp('y', el.y, 'step="0.5"')) + '</div><div class="cb-pr">' + pf('العرض (مم)', inp('width', el.width, 'step="0.5" min="1"')) + pf('الارتفاع (مم)', inp('height', el.height, 'step="0.5" min="0.2"')) + '</div>';
    var p = el.props;
    if (el.type === 'text') h += pf('النص', '<textarea class="x-i" rows="2" data-prop="content">' + esc(p.content) + '</textarea>');
    if (el.type === 'dynamic_text') h += pf('الحقل', '<select class="x-i" data-prop="field_key">' + opts(FIELDS, p.field_key) + '</select>') + '<div class="cb-pr">' + pf('قبل النص', '<input class="x-i" data-prop="prefix" value="' + esc(p.prefix) + '">') + pf('بعد النص', '<input class="x-i" data-prop="suffix" value="' + esc(p.suffix) + '">') + '</div>' + pf('نص بديل إن كانت القيمة فارغة', '<input class="x-i" data-prop="fallback_text" value="' + esc(p.fallback_text) + '">');
    if (el.type === 'text' || el.type === 'dynamic_text') h += '<div class="cb-pr">' + pf('حجم الخط (pt)', inp('font_size', p.font_size || 10, 'min="4" max="72"')) + pf('اللون', '<input class="x-i" type="color" data-prop="color" value="' + esc(p.color || '#000000') + '">') + '</div><div class="cb-pr">' + pf('الوزن', '<select class="x-i" data-prop="bold"><option value="0"' + (!p.bold ? ' selected' : '') + '>عادي</option><option value="1"' + (p.bold ? ' selected' : '') + '>عريض</option></select>') + pf('المحاذاة', '<select class="x-i" data-prop="text_align"><option value="right"' + (p.text_align === 'right' ? ' selected' : '') + '>يمين</option><option value="center"' + (p.text_align === 'center' ? ' selected' : '') + '>وسط</option><option value="left"' + (p.text_align === 'left' ? ' selected' : '') + '>يسار</option></select>') + '</div>';
    if (el.type === 'rectangle') h += '<div class="cb-pr">' + pf('لون التعبئة', '<input class="x-i" type="color" data-prop="background_color" value="' + esc(p.background_color || '#f1f5f9') + '">') + pf('لون الحد', '<input class="x-i" type="color" data-prop="border_color" value="' + esc(p.border_color || '#94a3b8') + '">') + '</div>' + pf('سماكة الحد', inp('border_width', p.border_width || 0, 'min="0" max="10"'));
    if (el.type === 'line') h += pf('اللون', '<input class="x-i" type="color" data-prop="color" value="' + esc(p.color || '#000000') + '">') + pf('السماكة', inp('thickness', p.thickness || 1, 'step="0.1" min="0.1"'));
    if (el.type === 'barcode' || el.type === 'qr_code') h += pf('الحقل (معرّف فقط)', '<select class="x-i" data-prop="field_key">' + opts(IDF, p.field_key) + '</select>');
    panel.innerHTML = h + delBtn;
    $$('[data-prop]', panel).forEach(function (i) { i.addEventListener('input', function () { applyProp(el, i); }); i.addEventListener('change', function () { applyProp(el, i); }); });
    $('#delBtn').onclick = function () { remove([el.id]); };
  }
  function applyProp(el, i) {
    var p = i.dataset.prop, v = i.value;
    if (['x', 'y', 'width', 'height'].indexOf(p) !== -1) el[p] = parseFloat(v) || 0;
    else if (p === 'font_size' || p === 'border_width') el.props[p] = parseInt(v, 10) || 0;
    else if (p === 'thickness') el.props[p] = parseFloat(v) || 0;
    else if (p === 'bold') el.props[p] = v === '1';
    else el.props[p] = v;
    inPlace(el.id); renderLayers(); dirty();
  }
  function inPlace(id) { var n = canvas.querySelector('[data-el-id="' + id + '"]'), el = find(id); if (n && el) n.replaceWith(node(el)); }
  var drag = null;
  function startDrag(e, el) { e.preventDefault(); var o = {}; selectedIds.forEach(function (id) { var t = find(id); if (t) o[id] = { x: t.x, y: t.y }; }); if (!o[el.id]) o[el.id] = { x: el.x, y: el.y }; drag = { mode: 'move', sx: e.clientX, sy: e.clientY, o: o }; document.addEventListener('mousemove', onMove); document.addEventListener('mouseup', onUp); }
  function startResize(e, el) { e.preventDefault(); e.stopPropagation(); selectedIds = [el.id]; drag = { mode: 'resize', el: el, sx: e.clientX, sy: e.clientY, w: el.width, h: el.height }; document.addEventListener('mousemove', onMove); document.addEventListener('mouseup', onUp); }
  function onMove(e) {
    if (!drag) return; var dx = pxMm(e.clientX - drag.sx), dy = pxMm(e.clientY - drag.sy);
    if (drag.mode === 'move') { Object.keys(drag.o).forEach(function (id) { var t = find(id); if (t) { t.x = Math.max(0, drag.o[id].x + dx); t.y = Math.max(0, drag.o[id].y + dy); } }); Object.keys(drag.o).forEach(inPlace); }
    else { drag.el.width = Math.max(1, drag.w + dx); drag.el.height = Math.max(0.2, drag.h + dy); inPlace(drag.el.id); }
    dirty();
  }
  function onUp() { drag = null; document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); renderProps(); }
  canvas.addEventListener('mousedown', function (e) { if (e.target === canvas) { selectedIds = []; renderLayers(); renderProps(); markSel(); } });
  $$('[data-add-element]').forEach(function (b) { b.addEventListener('click', function () { addEl(b.dataset.addElement); dirty(); }); });
  $$('#cz button').forEach(function (b) { b.addEventListener('click', function () { $$('#cz button').forEach(function (x) { x.classList.toggle('on', x === b); }); PX = parseFloat(b.dataset.z); render(); }); });
  // المعاينة
  function loadPreview(id) { fetch(PREVIEW_URL + (id ? '?item_id=' + id : ''), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) { previewValues = d.fields || {}; $('#pvNote').textContent = id ? 'معاينة ببيانات قطعة حقيقية' : 'معاينة ببيانات آخر قطعة'; render(); }); }
  var pvT = null, pvQ = $('#pvQ'), pvR = $('#pvR');
  pvQ.addEventListener('input', function () { clearTimeout(pvT); var t = pvQ.value.trim(); if (t.length < 2) { pvR.hidden = true; return; } pvT = setTimeout(function () { fetch(SEARCH_URL + '?q=' + encodeURIComponent(t), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (items) { pvR.innerHTML = ''; items.forEach(function (it) { var b = document.createElement('button'); b.type = 'button'; b.textContent = it.item_code + ' — ' + (it.name || ''); b.onclick = function () { pvQ.value = it.item_code; pvR.hidden = true; closeDlg($('#dPrev')); loadPreview(it.id); }; pvR.appendChild(b); }); pvR.hidden = !items.length; }); }, 250); });
  $('#pvDummy').onclick = function () { previewValues = {}; $('#pvNote').textContent = 'معاينة ببيانات وهمية'; closeDlg($('#dPrev')); render(); };
  // الحفظ
  var saveBtn = $('#saveLayoutBtn');
  function save() {
    if (!saveBtn || saveBtn.disabled) return; saveBtn.disabled = true;
    fetch(SAVE_URL, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }, body: JSON.stringify({ layout_json: { version: 1, elements: elements } }) })
      .then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function () { GkUi.toast('تم حفظ التخطيط'); $('#ac').classList.remove('dirty'); })
      .catch(function () { GkUi.toast('تعذّر الحفظ', 3200); }).then(function () { saveBtn.disabled = false; });
  }
  if (saveBtn) saveBtn.addEventListener('click', save); SYS.onSave = save;
  document.addEventListener('keydown', function (e) {
    if ($('.ac-dlg:not([hidden])') || (window.GkUi && GkUi.dialogOpen()) || typing(e.target) || !selectedIds.length) return;
    if (e.key === 'Delete') { e.preventDefault(); remove(selectedIds.slice()); dirty(); return; }
    var d = { ArrowLeft: [-0.5, 0], ArrowRight: [0.5, 0], ArrowUp: [0, -0.5], ArrowDown: [0, 0.5] }[e.key];
    if (d) { e.preventDefault(); selectedIds.forEach(function (id) { var t = find(id); if (t) { t.x = Math.max(0, t.x + d[0]); t.y = Math.max(0, t.y + d[1]); inPlace(id); } }); renderProps(); dirty(); }
  });
  loadPreview(null); render();
});
</script>
@endpush
