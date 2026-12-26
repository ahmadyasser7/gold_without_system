@extends('layouts.app')

@section('title', $shop->name)

@section('content')
<div class="mx-auto max-w-[1500px] space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('main.shops.index') }}" class="text-sm font-bold text-[#7F1D2D]">→ المحلات والأفرع</a>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-800">{{ $shop->name }} <span class="text-sm font-medium text-slate-500">{{ $shop->city }}</span></h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl border border-slate-300 bg-white p-1 text-sm font-bold" role="tablist">
                <button type="button" id="tabPlan" role="tab" class="rounded-lg bg-[#7F1D2D] px-4 py-2 text-white">المخطط</button>
                <button type="button" id="tab3d" role="tab" class="rounded-lg px-4 py-2 text-slate-600">ثلاثي الأبعاد</button>
            </div>
            <a href="{{ route('main.shops.edit', $shop) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700">بيانات المحل</a>
            <button type="button" id="savePlan" class="rounded-xl bg-[#7F1D2D] px-5 py-2 text-sm font-extrabold text-white hover:bg-[#5B1520]">حفظ المخطط</button>
        </div>
    </div>

    <div class="flex flex-col gap-4 lg:flex-row" dir="rtl">
        <div class="min-w-0 flex-1 space-y-3">
            <div id="planTools" class="flex flex-wrap items-center gap-2 text-sm">
                <button type="button" id="toolDraw" class="rounded-lg border-2 border-[#7F1D2D] bg-emerald-50 px-3 py-2 font-bold">رسم فرع</button>
                <button type="button" id="toolSelect" class="rounded-lg border border-slate-300 bg-white px-3 py-2">تحديد / تحريك</button>
                <button type="button" id="toolDelete" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-red-700">حذف المحدد</button>
                <span class="ms-auto flex items-center gap-3 text-xs text-slate-600">
                    <span class="flex items-center gap-1"><i class="inline-block h-3 w-3 border-2 border-[#7F1D2D] bg-[#CFE6D6]"></i> مملوك</span>
                    <span class="flex items-center gap-1"><i class="inline-block h-3 w-3 border-2 border-[#9A4A00] bg-[#FFE2BF]"></i> مؤجَّر</span>
                </span>
            </div>
            <div dir="ltr" class="overflow-hidden rounded-2xl border border-slate-300 bg-white shadow-sm">
                <svg id="planSvg" viewBox="0 0 800 520" class="block w-full touch-none select-none" role="application" aria-label="لوحة رسم المخطط"></svg>
                <svg id="isoSvg" viewBox="0 0 800 520" class="hidden w-full bg-gradient-to-b from-slate-50 to-slate-200" role="img" aria-label="مجسم ثلاثي الأبعاد للمحل"></svg>
            </div>
            <p id="planHint" class="text-xs text-slate-500">اسحب على اللوحة لرسم مستطيل فرع. غيّر مكانه وحجمه بالسحب، ثم اضغط «حفظ المخطط».</p>
            <div id="isoControls" class="hidden items-center gap-2 text-sm">
                <button type="button" id="isoCut" class="rounded-lg border-2 border-[#7F1D2D] bg-emerald-50 px-3 py-2 font-bold">مقطع مفتوح</button>
                <button type="button" id="isoFull" class="rounded-lg border border-slate-300 bg-white px-3 py-2">جدران كاملة</button>
            </div>
        </div>

        <aside class="w-full shrink-0 space-y-4 lg:w-80">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="mb-2 text-sm font-extrabold text-slate-800">الأفرع</h2>
                <div id="layers" class="space-y-1.5"></div>
            </div>
            <div id="props" class="hidden space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="text-sm font-extrabold text-slate-800">خصائص الفرع</h2>
                <div>
                    <label for="pName" class="text-xs font-bold text-slate-600">الاسم</label>
                    <input id="pName" maxlength="120" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-600">النوع</p>
                    <div class="mt-1 flex gap-2">
                        <button type="button" id="typeOwned" class="flex-1 rounded-lg border px-3 py-2 text-sm font-bold">مالك (نعمل به)</button>
                        <button type="button" id="typeRented" class="flex-1 rounded-lg border px-3 py-2 text-sm font-bold">مؤجَّر</button>
                    </div>
                </div>
                <div>
                    <label for="pArea" class="text-xs font-bold text-slate-600">المساحة (م²)</label>
                    <input id="pArea" type="number" min="0" step="0.01" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div id="pWsBox">
                    <label for="pWs" class="text-xs font-bold text-slate-600">مساحة العمل المرتبطة</label>
                    <select id="pWs" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— بدون ربط —</option>
                        @foreach ($workspaces as $ws)<option value="{{ $ws->id }}">{{ $ws->name }}</option>@endforeach
                    </select>
                </div>
                <a id="pLease" href="#" class="hidden items-center text-sm font-bold text-[#7F1D2D]">عقد الإيجار والدفعات ←</a>
                <p id="pLeaseNote" class="hidden text-xs text-amber-700">احفظ المخطط أولًا ليتاح عقد هذا الفرع.</p>
            </div>
        </aside>
    </div>
</div>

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
        if (!state.items.length) { var p = document.createElement('p'); p.className = 'text-xs text-slate-500'; p.textContent = 'لا أفرع بعد — ارسم مستطيلًا على اللوحة.'; layers.appendChild(p); }
        state.items.forEach(function (b) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'flex w-full items-center gap-2 rounded-lg border px-3 py-2 text-sm ' + (b.key === state.sel ? 'border-2 border-blue-600' : 'border-slate-200');
            var dot = document.createElement('span'); dot.className = 'h-3 w-3 rounded-sm border-2'; dot.style.background = COL[b.type].f; dot.style.borderColor = COL[b.type].s;
            var n = document.createElement('span'); n.className = 'flex-1 text-right font-bold'; n.textContent = b.name;
            var k = document.createElement('span'); k.className = 'text-xs text-slate-500'; k.textContent = b.type === 'rented' ? 'مؤجَّر' : 'مالك';
            btn.appendChild(dot); btn.appendChild(n); btn.appendChild(k);
            btn.addEventListener('click', function () { state.sel = b.key; refresh(); });
            layers.appendChild(btn);
        });
    }
    function refreshProps() {
        var b = find(state.sel);
        props.classList.toggle('hidden', !b);
        if (!b) return;
        if (document.activeElement !== pName) pName.value = b.name;
        if (document.activeElement !== pArea) pArea.value = b.area == null ? '' : b.area;
        pWs.value = b.linked_workspace_id ? String(b.linked_workspace_id) : '';
        document.getElementById('pWsBox').classList.toggle('hidden', b.type !== 'owned');
        ['owned', 'rented'].forEach(function (t) {
            var btn = document.getElementById(t === 'owned' ? 'typeOwned' : 'typeRented');
            btn.style.background = b.type === t ? COL[t].f : '#fff';
            btn.style.borderColor = b.type === t ? COL[t].s : '#CBD5E1';
        });
        var link = document.getElementById('pLease'), note = document.getElementById('pLeaseNote');
        var canLease = b.type === 'rented' && b.id && b.url;
        link.classList.toggle('hidden', !canLease); link.classList.toggle('inline-flex', !!canLease);
        if (canLease) link.href = b.url;
        note.classList.toggle('hidden', !(b.type === 'rented' && !b.id));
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
        toolDraw.className = 'rounded-lg px-3 py-2 ' + (t === 'draw' ? 'border-2 border-[#7F1D2D] bg-emerald-50 font-bold' : 'border border-slate-300 bg-white');
        toolSelect.className = 'rounded-lg px-3 py-2 ' + (t === 'select' ? 'border-2 border-[#7F1D2D] bg-emerald-50 font-bold' : 'border border-slate-300 bg-white');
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
        planSvg.classList.toggle('hidden', iso); isoSvg.classList.toggle('hidden', !iso);
        document.getElementById('planTools').classList.toggle('hidden', iso);
        document.getElementById('planHint').classList.toggle('hidden', iso);
        var ic = document.getElementById('isoControls'); ic.classList.toggle('hidden', !iso); ic.classList.toggle('flex', iso);
        document.getElementById('tabPlan').className = 'rounded-lg px-4 py-2 ' + (iso ? 'text-slate-600' : 'bg-[#7F1D2D] text-white');
        document.getElementById('tab3d').className = 'rounded-lg px-4 py-2 ' + (iso ? 'bg-[#7F1D2D] text-white' : 'text-slate-600');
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
            alert('تعذّر حفظ المخطط. تحقق من أسماء الأفرع وأحجامها ثم أعد المحاولة.');
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Delete' && state.sel && !/INPUT|SELECT|TEXTAREA/.test((document.activeElement || {}).tagName || '')) document.getElementById('toolDelete').click();
    });

    setTool(state.items.length ? 'select' : 'draw');
    refresh();
})();
</script>
@endsection
