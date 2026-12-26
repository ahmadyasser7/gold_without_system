@extends('v2.layouts.gk')
{{-- V2 · مخطط المحل (محرر SVG). $shop $branches $workspaces --}}
@section('title', $shop->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('main.shops.index') }}">المحلات والأفرع <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('main.shops.edit', $shop) }}">بيانات المحل</a>
<button type="button" id="savePlan" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ المخطط <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الإدارة العامة', 'secUrl' => route('main.shops.index'), 'crumbs' => [['المحلات والأفرع', route('main.shops.index')], [$shop->name]], 'note' => $shop->city, 'acts' => $acts])
@endsection
@push('head')
<style>
.gk-root .sh-wrap{display:flex;gap:14px;padding:14px;align-items:flex-start}
.gk-root .sh-main{flex:1;min-width:0;display:flex;flex-direction:column;gap:10px}
.gk-root .sh-side{width:300px;flex-shrink:0;display:flex;flex-direction:column;gap:12px}
.gk-root .sh-card{background:#fff;border:1px solid var(--ui-border,#e5e7eb);border-radius:10px;padding:12px}
.gk-root .sh-card h2{font-size:13px;font-weight:800;margin:0 0 8px}
.gk-root .sh-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.gk-root .sh-tool,.gk-root .sh-tab{border:1px solid #cbd5e1;background:#fff;border-radius:8px;padding:6px 12px;font:inherit;font-size:12px;cursor:pointer}
.gk-root .sh-tool.on{border:2px solid #7F1D2D;background:#ecfdf5;font-weight:700}
.gk-root .sh-tab.on{background:#7F1D2D;color:#fff;border-color:#7F1D2D}
.gk-root .sh-canvas{border:1px solid #cbd5e1;border-radius:10px;background:#fff;overflow:hidden}
.gk-root .sh-canvas svg{display:block;width:100%;touch-action:none;user-select:none}
.gk-root #isoSvg{display:none;background:linear-gradient(#f8fafc,#e2e8f0)}
.gk-root .sh-mut{font-size:11px;color:#64748b}
.gk-root .sh-layer{display:flex;width:100%;align-items:center;gap:8px;border:1px solid #e2e8f0;background:#fff;border-radius:8px;padding:6px 10px;font:inherit;font-size:12px;cursor:pointer;margin-bottom:6px}
.gk-root .sh-layer.on{border:2px solid #2563eb}
.gk-root .sh-dot{width:12px;height:12px;border-radius:3px;border:2px solid}
.gk-root .sh-n{flex:1;text-align:right;font-weight:700}
.gk-root .sh-fld{display:block;margin-bottom:8px}.gk-root .sh-fld label{display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:3px}
.gk-root .sh-fld input,.gk-root .sh-fld select{width:100%;height:32px;border:1px solid #cbd5e1;border-radius:8px;padding:0 8px;font:inherit;font-size:12px}
.gk-root [hidden]{display:none!important}
.gk-root .sh-lg i{display:inline-block;width:11px;height:11px;border:2px solid;vertical-align:middle;margin-inline-end:4px}
@media(max-width:900px){.gk-root .sh-wrap{flex-direction:column}.gk-root .sh-side{width:100%}}
</style>
@endpush
@section('gk_main')
<div class="sh-wrap" dir="rtl">
  <div class="sh-main">
    <div class="sh-row" role="tablist"><button type="button" id="tabPlan" class="sh-tab on" role="tab">المخطط</button><button type="button" id="tab3d" class="sh-tab" role="tab">ثلاثي الأبعاد</button></div>
    <div id="planTools" class="sh-row">
      <button type="button" id="toolDraw" class="sh-tool on">رسم فرع</button>
      <button type="button" id="toolSelect" class="sh-tool">تحديد / تحريك</button>
      <button type="button" id="toolDelete" class="sh-tool" style="color:#b91c1c">حذف المحدد</button>
      <span class="sh-mut sh-lg" style="margin-inline-start:auto"><span><i style="border-color:#7F1D2D;background:#CFE6D6"></i>مملوك</span> &nbsp; <span><i style="border-color:#9A4A00;background:#FFE2BF"></i>مؤجَّر</span></span>
    </div>
    <div dir="ltr" class="sh-canvas">
      <svg id="planSvg" viewBox="0 0 800 520" role="application" aria-label="لوحة رسم المخطط"></svg>
      <svg id="isoSvg" viewBox="0 0 800 520" role="img" aria-label="مجسم ثلاثي الأبعاد للمحل"></svg>
    </div>
    <p id="planHint" class="sh-mut">اسحب على اللوحة لرسم مستطيل فرع. غيّر مكانه وحجمه بالسحب، ثم اضغط «حفظ المخطط».</p>
    <div id="isoControls" class="sh-row" hidden>
      <button type="button" id="isoCut" class="sh-tool on">مقطع مفتوح</button>
      <button type="button" id="isoFull" class="sh-tool">جدران كاملة</button>
    </div>
  </div>
  <aside class="sh-side">
    <div class="sh-card"><h2>الأفرع</h2><div id="layers"></div></div>
    <div id="props" class="sh-card" hidden>
      <h2>خصائص الفرع</h2>
      <div class="sh-fld"><label for="pName">الاسم</label><input id="pName" maxlength="120"></div>
      <div class="sh-fld"><label>النوع</label><div class="sh-row"><button type="button" id="typeOwned" class="sh-tool" style="flex:1">مالك (نعمل به)</button><button type="button" id="typeRented" class="sh-tool" style="flex:1">مؤجَّر</button></div></div>
      <div class="sh-fld"><label for="pArea">المساحة (م²)</label><input id="pArea" type="number" min="0" step="0.01"></div>
      <div class="sh-fld" id="pWsBox"><label for="pWs">مساحة العمل المرتبطة</label>
        <select id="pWs"><option value="">— بدون ربط —</option>@foreach ($workspaces as $ws)<option value="{{ $ws->id }}">{{ $ws->name }}</option>@endforeach</select></div>
      <a id="pLease" href="#" class="ui-btn ui-btn--soft fsa-act lst-b" hidden>عقد الإيجار والدفعات ←</a>
      <p id="pLeaseNote" class="sh-mut" style="color:#b45309" hidden>احفظ المخطط أولًا ليتاح عقد هذا الفرع.</p>
    </div>
  </aside>
</div>
@endsection
@push('v2_scripts')
<script>
(function () {
    var NS = 'http://www.w3.org/2000/svg';
    var W = 800, H = 520, GRID = 10, MIN = 30;
    var state = { items: @json($branches), sel: null, tool: 'draw', iso: false, tall: false };
    var counter = 0;
    state.items.forEach(function (b) { b.key = 'k' + (++counter); });
    var ws = {};
    @foreach ($workspaces as $ws) ws[{{ $ws->id }}] = @json($ws->name); @endforeach

    var planSvg = document.getElementById('planSvg'), isoSvg = document.getElementById('isoSvg');
    var COL = { owned: { f: '#CFE6D6', s: '#7F1D2D' }, rented: { f: '#FFE2BF', s: '#9A4A00' } };

    function el(name, attrs, parent) {
        var e = document.createElementNS(NS, name);
        for (var k in attrs) e.setAttribute(k, attrs[k]);
        if (parent) parent.appendChild(e);
        return e;
    }
    function snap(v) { return Math.round(v / GRID) * GRID; }
    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
    function find(key) { return state.items.filter(function (i) { return i.key === key; })[0]; }
    function point(evt) {
        var pt = planSvg.createSVGPoint(); pt.x = evt.clientX; pt.y = evt.clientY;
        var p = pt.matrixTransform(planSvg.getScreenCTM().inverse());
        return { x: clamp(p.x, 0, W), y: clamp(p.y, 0, H) };
    }

    /* ---------- رسم لوحة المخطط ---------- */
    function drawPlan() {
        while (planSvg.firstChild) planSvg.removeChild(planSvg.firstChild);
        var defs = el('defs', {}, planSvg);
        var pat = el('pattern', { id: 'g', width: 20, height: 20, patternUnits: 'userSpaceOnUse' }, defs);
        el('circle', { cx: 1, cy: 1, r: 1, fill: '#C9D2CD' }, pat);
        var hp = el('pattern', { id: 'hat', width: 10, height: 10, patternUnits: 'userSpaceOnUse', patternTransform: 'rotate(45)' }, defs);
        el('rect', { width: 10, height: 10, fill: '#FFE2BF' }, hp);
        el('line', { x1: 0, y1: 0, x2: 0, y2: 10, stroke: '#E8B27A', 'stroke-width': 3 }, hp);
        el('rect', { x: 0, y: 0, width: W, height: H, fill: '#fff' }, planSvg);
        el('rect', { x: 0, y: 0, width: W, height: H, fill: 'url(#g)', 'data-bg': 1 }, planSvg);
        state.items.forEach(function (b) {
            var c = COL[b.type], on = b.key === state.sel;
            var g = el('g', { 'data-key': b.key, style: 'cursor:' + (state.tool === 'select' ? 'move' : 'crosshair') }, planSvg);
            el('rect', { x: b.x, y: b.y, width: b.w, height: b.h, fill: b.type === 'rented' ? 'url(#hat)' : c.f, stroke: on ? '#0B6BFF' : '#1B2420', 'stroke-width': on ? 4 : 3 }, g);
            var t = el('text', { x: b.x + b.w / 2, y: b.y + b.h / 2 - 2, 'text-anchor': 'middle', 'font-size': 16, 'font-weight': 700, fill: c.s, 'pointer-events': 'none' }, g);
            t.textContent = b.name;
            var t2 = el('text', { x: b.x + b.w / 2, y: b.y + b.h / 2 + 16, 'text-anchor': 'middle', 'font-size': 12, fill: c.s, 'pointer-events': 'none' }, g);
            t2.textContent = b.type === 'rented' ? ('مؤجَّر' + (b.tenant ? ' - ' + b.tenant : '')) : 'مالك';
            if (on) el('rect', { x: b.x + b.w - 9, y: b.y + b.h - 9, width: 14, height: 14, fill: '#0B6BFF', stroke: '#fff', 'stroke-width': 2, 'data-handle': b.key, style: 'cursor:nwse-resize' }, g);
        });
    }

    /* ---------- التفاعل (سحب) ---------- */
    var drag = null;
    planSvg.addEventListener('pointerdown', function (e) {
        var p = point(e);
        var handle = e.target.getAttribute && e.target.getAttribute('data-handle');
        var g = e.target.closest && e.target.closest('[data-key]');
        planSvg.setPointerCapture(e.pointerId);
        if (handle) {
            var hb = find(handle);
            drag = { mode: 'resize', b: hb };
        } else if (g && (state.tool === 'select' || g.getAttribute('data-key') === state.sel)) {
            var b = find(g.getAttribute('data-key'));
            state.sel = b.key;
            drag = { mode: 'move', b: b, dx: p.x - b.x, dy: p.y - b.y };
            refresh();
        } else if (state.tool === 'draw') {
            var nb = { id: null, key: 'k' + (++counter), name: 'فرع ' + (state.items.length + 1), type: 'owned', x: snap(p.x), y: snap(p.y), w: 0, h: 0, area: null, linked_workspace_id: null, tenant: null, url: null };
            state.items.push(nb);
            state.sel = nb.key;
            drag = { mode: 'draw', b: nb, ox: nb.x, oy: nb.y, fresh: true };
        } else {
            state.sel = g ? g.getAttribute('data-key') : null;
            refresh();
        }
    });
    planSvg.addEventListener('pointermove', function (e) {
        if (!drag) return;
        var p = point(e), b = drag.b;
        if (drag.mode === 'move') {
            b.x = clamp(snap(p.x - drag.dx), 0, W - b.w);
            b.y = clamp(snap(p.y - drag.dy), 0, H - b.h);
        } else if (drag.mode === 'resize') {
            b.w = clamp(snap(p.x) - b.x, MIN, W - b.x);
            b.h = clamp(snap(p.y) - b.y, MIN, H - b.y);
        } else {
            var x2 = snap(p.x), y2 = snap(p.y);
            b.x = Math.min(drag.ox, x2); b.y = Math.min(drag.oy, y2);
            b.w = Math.abs(x2 - drag.ox); b.h = Math.abs(y2 - drag.oy);
        }
        drawPlan();
    });
    function endDrag() {
        if (!drag) return;
        if (drag.mode === 'draw' && (drag.b.w < MIN || drag.b.h < MIN)) {
            state.items = state.items.filter(function (i) { return i !== drag.b; });
            state.sel = null;
        }
        drag = null;
        refresh();
    }
    planSvg.addEventListener('pointerup', endDrag);
    planSvg.addEventListener('pointercancel', endDrag);

    /* ---------- الطبقات والخصائص ---------- */
    var layers = document.getElementById('layers'), props = document.getElementById('props');
    var pName = document.getElementById('pName'), pArea = document.getElementById('pArea'), pWs = document.getElementById('pWs');
    function refreshLayers() {
        layers.textContent = '';
        if (!state.items.length) { var p = document.createElement('p'); p.className = 'sh-mut'; p.textContent = 'لا أفرع بعد — ارسم مستطيلًا على اللوحة.'; layers.appendChild(p); }
        state.items.forEach(function (b) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sh-layer' + (b.key === state.sel ? ' on' : '');
            var dot = document.createElement('span'); dot.className = 'sh-dot'; dot.style.background = COL[b.type].f; dot.style.borderColor = COL[b.type].s;
            var n = document.createElement('span'); n.className = 'sh-n'; n.textContent = b.name;
            var k = document.createElement('span'); k.className = 'sh-mut'; k.textContent = b.type === 'rented' ? 'مؤجَّر' : 'مالك';
            btn.appendChild(dot); btn.appendChild(n); btn.appendChild(k);
            btn.addEventListener('click', function () { state.sel = b.key; refresh(); });
            layers.appendChild(btn);
        });
    }
    function refreshProps() {
        var b = find(state.sel);
        props.hidden = !b;
        if (!b) return;
        if (document.activeElement !== pName) pName.value = b.name;
        if (document.activeElement !== pArea) pArea.value = b.area == null ? '' : b.area;
        pWs.value = b.linked_workspace_id ? String(b.linked_workspace_id) : '';
        document.getElementById('pWsBox').hidden = b.type !== 'owned';
        ['owned', 'rented'].forEach(function (t) {
            var btn = document.getElementById(t === 'owned' ? 'typeOwned' : 'typeRented');
            btn.style.background = b.type === t ? COL[t].f : '#fff';
            btn.style.borderColor = b.type === t ? COL[t].s : '#CBD5E1';
        });
        var link = document.getElementById('pLease'), note = document.getElementById('pLeaseNote');
        var canLease = b.type === 'rented' && b.id && b.url;
        link.hidden = !canLease;
        if (canLease) link.href = b.url;
        note.hidden = !(b.type === 'rented' && !b.id);
    }
    pName.addEventListener('input', function () { var b = find(state.sel); if (b) { b.name = pName.value; drawPlan(); refreshLayers(); } });
    pArea.addEventListener('input', function () { var b = find(state.sel); if (b) b.area = pArea.value === '' ? null : pArea.value; });
    pWs.addEventListener('change', function () { var b = find(state.sel); if (b) b.linked_workspace_id = pWs.value ? parseInt(pWs.value, 10) : null; });
    document.getElementById('typeOwned').addEventListener('click', function () { var b = find(state.sel); if (b) { b.type = 'owned'; refresh(); } });
    document.getElementById('typeRented').addEventListener('click', function () { var b = find(state.sel); if (b) { b.type = 'rented'; b.linked_workspace_id = null; refresh(); } });
    // منع Enter من إرسال أي نموذج أو حفظ بالخطأ داخل المحرر
    [pName, pArea].forEach(function (i) { i.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); }); });

    /* ---------- الأدوات ---------- */
    var toolDraw = document.getElementById('toolDraw'), toolSelect = document.getElementById('toolSelect');
    function setTool(t) {
        state.tool = t;
        toolDraw.className = 'sh-tool' + (t === 'draw' ? ' on' : '');
        toolSelect.className = 'sh-tool' + (t === 'select' ? ' on' : '');
        drawPlan();
    }
    toolDraw.addEventListener('click', function () { setTool('draw'); });
    toolSelect.addEventListener('click', function () { setTool('select'); });
    document.getElementById('toolDelete').addEventListener('click', function () {
        if (!state.sel) return;
        state.items = state.items.filter(function (i) { return i.key !== state.sel; });
        state.sel = null; refresh();
    });

    /* ---------- العرض ثلاثي الأبعاد (isometric من نفس البيانات) ---------- */
    function drawIso() {
        while (isoSvg.firstChild) isoSvg.removeChild(isoSvg.firstChild);
        var k = 0.62, ox = 400 - ((W - H) / 2) * 0.866 * k, oy = 80;
        function P(x, y, z) { return (ox + (x - y) * 0.866 * k).toFixed(1) + ',' + (oy + (x + y) * 0.5 * k - z * k).toFixed(1); }
        function poly(pts, fill, stroke) { return el('polygon', { points: pts.map(function (q) { return P(q[0], q[1], q[2]); }).join(' '), fill: fill, stroke: stroke || 'none', 'stroke-width': 0.8, 'stroke-linejoin': 'round' }, isoSvg); }
        poly([[-20, -20, 0], [W + 20, -20, 0], [W + 20, H + 20, 0], [-20, H + 20, 0]], '#CBD6CF', '#B3C0B8');
        state.items.forEach(function (b) {
            poly([[b.x, b.y, 0], [b.x + b.w, b.y, 0], [b.x + b.w, b.y + b.h, 0], [b.x, b.y + b.h, 0]], COL[b.type].f.replace('#CFE6D6', '#9FD2AE').replace('#FFE2BF', '#FFC98A'), b.key === state.sel ? '#0B6BFF' : null);
        });
        var T = 8, boxes = [];
        state.items.forEach(function (b) {
            var x1 = b.x + b.w, y1 = b.y + b.h, tall = state.tall;
            boxes.push({ x0: b.x, y0: b.y, x1: x1, y1: b.y + T, h: 40 });
            boxes.push({ x0: b.x, y0: b.y, x1: b.x + T, y1: y1, h: 40 });
            boxes.push({ x0: b.x, y0: y1 - T, x1: x1, y1: y1, h: tall ? 40 : 8 });
            boxes.push({ x0: x1 - T, y0: b.y, x1: x1, y1: y1, h: tall ? 40 : 8 });
        });
        boxes.sort(function (a, b) { return (a.x1 + a.y1) - (b.x1 + b.y1); });
        boxes.forEach(function (b) {
            poly([[b.x0, b.y1, 0], [b.x1, b.y1, 0], [b.x1, b.y1, b.h], [b.x0, b.y1, b.h]], '#DDE3DF', '#1B2420');
            poly([[b.x1, b.y0, 0], [b.x1, b.y1, 0], [b.x1, b.y1, b.h], [b.x1, b.y0, b.h]], '#BCC6C0', '#1B2420');
            poly([[b.x0, b.y0, b.h], [b.x1, b.y0, b.h], [b.x1, b.y1, b.h], [b.x0, b.y1, b.h]], '#F7F9F8', '#1B2420');
        });
        state.items.forEach(function (b) {
            var c = P(b.x + b.w / 2, b.y + b.h / 2, 0).split(','), cx = parseFloat(c[0]), cy = parseFloat(c[1]);
            el('rect', { x: cx - 44, y: cy - 18, width: 88, height: 34, rx: 8, fill: '#fff', stroke: COL[b.type].s, 'stroke-width': b.key === state.sel ? 3 : 1.5 }, isoSvg);
            var t = el('text', { x: cx, y: cy - 3, 'text-anchor': 'middle', 'font-size': 13, 'font-weight': 700, fill: '#1B2420' }, isoSvg); t.textContent = b.name;
            var t2 = el('text', { x: cx, y: cy + 11, 'text-anchor': 'middle', 'font-size': 10, fill: COL[b.type].s }, isoSvg); t2.textContent = b.type === 'rented' ? 'مؤجَّر' : 'مالك';
        });
    }
    function setView(iso) {
        state.iso = iso;
        planSvg.style.display = iso ? 'none' : 'block'; isoSvg.style.display = iso ? 'block' : 'none';
        document.getElementById('planTools').hidden = iso;
        document.getElementById('planHint').hidden = iso;
        document.getElementById('isoControls').hidden = !iso;
        document.getElementById('tabPlan').className = 'sh-tab' + (iso ? '' : ' on');
        document.getElementById('tab3d').className = 'sh-tab' + (iso ? ' on' : '');
        refresh();
    }
    document.getElementById('tabPlan').addEventListener('click', function () { setView(false); });
    document.getElementById('tab3d').addEventListener('click', function () { setView(true); });
    document.getElementById('isoCut').addEventListener('click', function () { state.tall = false; drawIso(); });
    document.getElementById('isoFull').addEventListener('click', function () { state.tall = true; drawIso(); });

    function refresh() { if (state.iso) drawIso(); else drawPlan(); refreshLayers(); refreshProps(); }

    /* ---------- الحفظ ---------- */
    document.getElementById('savePlan').addEventListener('click', function () {
        var btn = this;
        var rows = state.items.map(function (b) {
            return { id: b.id, name: b.name || 'فرع', type: b.type, x: b.x, y: b.y, w: b.w, h: b.h, area: b.area === '' ? null : b.area, linked_workspace_id: b.linked_workspace_id };
        });
        btn.disabled = true;
        fetch(@json(route('main.shops.plan.update', $shop)), {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ branches: rows })
        }).then(function (r) {
            if (!r.ok) throw new Error('save');
            window.location.reload();
        }).catch(function () {
            btn.disabled = false;
            GkUi.toast('تعذّر حفظ المخطط. تحقق من أسماء الأفرع وأحجامها ثم أعد المحاولة.', 'error');
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Delete' && state.sel && !/INPUT|SELECT|TEXTAREA/.test((document.activeElement || {}).tagName || '')) document.getElementById('toolDelete').click();
    });

    setTool(state.items.length ? 'select' : 'draw');
    refresh();
})();
document.addEventListener('keydown', function (e) {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); document.getElementById('savePlan').click(); }
  else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test((document.activeElement||{}).tagName||'')) { var b = document.getElementById('bBack'); if (b) location.href = b.href; }
});
</script>
@endpush
