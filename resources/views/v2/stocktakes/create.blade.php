{{-- V2 · ورقة جرد جديدة (أصلي بالكامل): وضعان — إضافة قطع يدويًا، أو قائمة تحقق بالباركود. بلا أي جزء من الواجهة القديمة.
     المتغيرات: $warehouses $mode --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.gk-root .stc{padding:10px;display:flex;flex-direction:column;gap:8px;flex:1 1 0;min-height:0}
.gk-root .stc-seg{display:inline-flex}.gk-root .stc-seg a{border:1px solid var(--c-line);margin-inline-start:-1px;background:#fff;padding:3px 16px;font-size:12.5px;color:var(--c-muted);text-decoration:none}.gk-root .stc-seg a.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}
.gk-root .stc-grid{display:grid;grid-template-columns:260px 1fr;gap:10px;flex:1;min-height:0}
.gk-root .stc-side{background:#fff;border:1px solid var(--c-line);align-self:start}
.gk-root .stc-side h3,.gk-root .stc-pane h3{margin:0;padding:6px 12px;font-size:13px;color:#5b3fc4;background:#f3f0fc;border-bottom:1px solid var(--c-line)}
.gk-root .stc-side .b{padding:10px 12px;display:flex;flex-direction:column;gap:8px}
.gk-root .stc-side label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .stc-side input,.gk-root .stc-side select,.gk-root .stc-side textarea,.gk-root .stc-scan input{width:100%;box-sizing:border-box;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;height:28px;background:#fff}
.gk-root .stc-side textarea{height:auto;padding:5px 8px;resize:vertical}
.gk-root .stc-sum{background:#f7f8fb;border:1px solid #e6e9f0;padding:6px 10px;font-size:12.5px}
.gk-root .stc-sum div{display:flex;justify-content:space-between;padding:2px 0}.gk-root .stc-sum b{font-family:'IBM Plex Mono',monospace}
.gk-root .stc-pane{background:#fff;border:1px solid var(--c-line);display:flex;flex-direction:column;min-height:0;min-width:0}
.gk-root .stc-scan{position:relative;padding:8px 12px;border-bottom:1px solid var(--c-line)}
.gk-root .stc-scan label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .stc-dd{position:absolute;inset-inline:12px;top:calc(100% - 6px);z-index:30;background:#fff;border:1px solid #c9d2e0;box-shadow:0 8px 24px rgba(0,0,0,.15);max-height:260px;overflow:auto}
.gk-root .stc-dd button{display:flex;width:100%;gap:8px;align-items:center;border:0;background:#fff;padding:5px 10px;text-align:start;font:inherit;font-size:12.5px;cursor:pointer;border-bottom:1px solid #f0f1f5}
.gk-root .stc-dd button.hi,.gk-root .stc-dd button:hover{background:#f3f0fc}
.gk-root .stc-dd .m{flex:1;min-width:0}.gk-root .stc-dd .s{display:block;color:var(--c-muted);font-size:11.5px;font-family:'IBM Plex Mono',monospace}
.gk-root .stc-dd .none{padding:10px;text-align:center;color:var(--c-muted);font-size:12.5px}
.gk-root .stc-tbl{flex:1;min-height:120px;overflow:auto}
.gk-root .stc-tbl table{width:100%;border-collapse:collapse}.gk-root .stc-tbl th,.gk-root .stc-tbl td{white-space:nowrap}.gk-root .stc-tbl td{height:27px}
.gk-root .stc-tbl td.w,.gk-root .stc-tbl th.w{width:100%;white-space:normal}
.gk-root .stc-tbl td.mono{font-family:'IBM Plex Mono',monospace}
.gk-root .stc-th{width:26px;height:26px;object-fit:cover;border:1px solid #dde1ea;vertical-align:middle;margin-inline-end:6px}
.gk-root .stc-chip{display:inline-block;border-radius:3px;padding:0 6px;margin-inline-end:3px;font-size:11px;line-height:17px;background:#eef0f4;color:#4a5568}
.gk-root .stc-x{border:0;background:none;color:#9aa3b2;cursor:pointer;font-size:14px;padding:0 4px}.gk-root .stc-x:hover{color:#d92d20}
.gk-root .stc-empty{padding:34px 10px;text-align:center;color:var(--c-muted);font-size:13px}
.gk-root .stc-msg{margin-top:6px;padding:4px 10px;font-size:12.5px;font-weight:700}
.gk-root .stc-msg.ok{background:#e8f6ee;color:#14703c}.gk-root .stc-msg.warn{background:#fff3e0;color:#b54708}.gk-root .stc-msg.err{background:#fde8e8;color:#b42318}
.gk-root .stc-err{background:#fde8e8;color:#b42318;border:1px solid #f5c2c2;padding:6px 12px;font-size:12.5px}
.gk-root .stc-pg{display:flex;gap:10px;align-items:center;justify-content:space-between;padding:5px 12px;border-top:1px solid var(--c-line);font-size:12.5px}
.gk-root .stc-pg select{height:24px;border:1px solid #c9d2e0;font:inherit;font-size:12.5px}
.gk-root .stc-split{display:flex;flex-direction:column;gap:8px;min-height:0;min-width:0}.gk-root .stc-split .stc-pane{flex:1}
.gk-root .stc-state{text-decoration:none}.gk-root tr.stc-done td{background:#eef8f1;color:#7a8a80}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root [hidden]{display:none!important}
@media (max-width:900px){.gk-root .stc-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('title', 'ورقة جرد جديدة')


@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('stocktakes.index') }}" class="cmp-bar__page">جرد المخزون</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">ورقة جديدة</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">ورقة جرد جديدة</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts"><button type="submit" form="cf" id="bSave" class="ui-btn ui-btn--primary fsa-act lst-b lst-dis" disabled>حفظ الجرد <kbd class="dv-k p3-kbd" dir="ltr">Ctrl+S</kbd></button><a class="ui-btn ui-btn--plain fsa-act" href="{{ route('stocktakes.index') }}">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a></div>
      </div>
    </div>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub stc">
  <span class="stc-seg"><a href="{{ route('stocktakes.create') }}" class="{{ $mode === 'manual' ? 'on' : '' }}">إضافة قطع للجرد</a><a href="{{ route('stocktakes.create', ['mode' => 'checklist']) }}" class="{{ $mode === 'checklist' ? 'on' : '' }}">قائمة تحقق بالباركود</a></span>
  @if ($errors->any())<div class="stc-err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
  <form id="cf" method="POST" action="{{ route('stocktakes.store') }}" class="stc-grid" data-url="{{ route('stocktakes.pickable-items') }}" data-mode="{{ $mode }}" data-back="{{ route('stocktakes.index') }}">
    @csrf
    <div class="stc-side">
      <h3>بيانات الجرد</h3>
      <div class="b">
        <div><label for="wid">المستودع *</label>
          <select name="warehouse_id" id="wid" required>
            <option value="">اختر مستودعًا…</option>
            @foreach ($warehouses as $wh)<option value="{{ $wh->id }}" @selected((string) old('warehouse_id') === (string) $wh->id)>{{ $wh->name }} ({{ $wh->in_stock_items_count }} قطعة متوفرة)</option>@endforeach
          </select></div>
        <div><label for="sdate">تاريخ الجرد *</label><input type="date" id="sdate" name="stocktake_date" value="{{ old('stocktake_date', now()->format('Y-m-d')) }}" required></div>
        <div><label for="snotes">ملاحظات</label><textarea id="snotes" name="notes" rows="3">{{ old('notes') }}</textarea></div>
        <div class="stc-sum">
          @if ($mode === 'checklist')
            <div><span>كل القطع</span><b id="sTotal">0</b></div>
            <div><span>المجرودة</span><b id="sCount">0</b></div>
            <div><span>المتبقية</span><b id="sLeft">0</b></div>
          @else
            <div><span>عدد القطع</span><b id="sCount">0</b></div>
          @endif
          <div><span>الوزن (جم)</span><b id="sWeight">0.000</b></div>
          <div><span>إجمالي التكلفة</span><b id="sCost">0.00</b></div>
        </div>
        <button type="submit" class="ui-btn ui-btn--primary lst-b lst-dis" id="bSave2" disabled>حفظ الجرد</button>
        <a class="ui-btn ui-btn--plain" href="{{ route('stocktakes.index') }}">إلغاء</a>
      </div>
    </div>

    <div class="stc-split">
      <div class="stc-pane" id="pNotice"><div class="stc-empty" id="noticeTx">اختر مستودعًا لعرض قطعه.</div></div>
      <div class="stc-pane" id="pMain" hidden>
        <h3 id="mainTitle">{{ $mode === 'checklist' ? 'مسح الباركود' : 'إضافة القطع' }} <span style="font-weight:400;color:var(--c-muted);font-size:12px" id="availTx"></span></h3>
        <div class="stc-scan">
          <label for="scan">{{ $mode === 'checklist' ? 'رقم القطعة / الباركود — Enter لتحديدها كمجرودة' : 'ابحث بالكود أو الاسم أو الموديل أو الوزن ثم Enter للإضافة' }}</label>
          <input type="text" id="scan" autocomplete="off" placeholder="{{ $mode === 'checklist' ? 'امسح الباركود أو اكتب الكود…' : 'ابدأ بالكتابة…' }}">
          <div class="stc-dd" id="dd" hidden></div>
          <div class="stc-msg" id="msg" hidden></div>
        </div>
        @if ($mode === 'checklist')
        <div class="stc-tbl" style="max-height:34vh">
          <table class="ui-table lst-grid"><thead><tr><th>الكود</th><th class="w">القطعة</th><th>الموديل / الإضافي</th><th>العيار / الوزن</th><th>الحالة</th></tr></thead><tbody id="allBody"></tbody></table>
        </div>
        <div class="stc-pg"><button type="button" class="ui-btn ui-btn--soft" id="pgNext">السابق</button><span id="pgInfo"></span><label>صفوف <select id="pgSize"><option>20</option><option>50</option><option>100</option><option>150</option></select></label><button type="button" class="ui-btn ui-btn--soft" id="pgPrev">التالي</button></div>
        @endif
      </div>
      <div class="stc-pane" id="pChosen" hidden>
        <h3>{{ $mode === 'checklist' ? 'القطع المجرودة' : 'القطع المضافة للجرد' }}</h3>
        <div class="stc-tbl">
          <table class="ui-table lst-grid"><thead><tr><th style="width:30px"></th><th>الكود</th><th class="w">القطعة</th><th>الموديل / الإضافي</th><th>المتغيرات</th><th>العيار</th><th>الوزن</th><th>التكلفة</th></tr></thead><tbody id="chosenBody"></tbody></table>
        </div>
      </div>
    </div>
  </form>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  <span><kbd dir="ltr">↑↓</kbd> تنقل بالنتائج</span>
  <span><kbd dir="ltr">Enter</kbd> {{ $mode === 'checklist' ? 'جرد القطعة' : 'إضافة' }}</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع</span>
@endsection

@push('v2_scripts')
<script>
(function () {
  var form = document.getElementById('cf'), mode = form.dataset.mode, checklist = mode === 'checklist';
  var $ = function (id) { return document.getElementById(id); };
  var wid = $('wid'), scan = $('scan'), dd = $('dd'), msg = $('msg'), chosenBody = $('chosenBody');
  var pool = [], chosen = {}, order = [], hits = [], hi = -1, page = 0, msgT = null;
  function esc(v) { var d = document.createElement('div'); d.textContent = v == null ? '' : String(v); return d.innerHTML; }
  function fmt(n, d) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }); }
  function model(i) { return [i.model_number, i.extra_number].filter(Boolean).join(' / ') || '—'; }
  function wt(i) { return [i.karat ? i.karat + ' عيار' : '', i.weight_g ? i.weight_g + ' جم' : ''].filter(Boolean).join(' / ') || '—'; }
  function thumb(i) { return i.image ? '<img class="stc-th" src="' + esc(i.image) + '" alt="">' : ''; }
  function flash(t, tone) { msg.hidden = false; msg.className = 'stc-msg ' + tone; msg.textContent = t; clearTimeout(msgT); msgT = setTimeout(function () { msg.hidden = true; }, 4000); }
  function notice(t) { $('pNotice').hidden = false; $('noticeTx').textContent = t; $('pMain').hidden = true; $('pChosen').hidden = true; }
  function summary() {
    var w = 0, c = 0; order.forEach(function (id) { w += parseFloat(chosen[id].weight_g || 0); c += parseFloat(chosen[id].cost || 0); });
    $('sCount').textContent = order.length; $('sWeight').textContent = fmt(w, 3); $('sCost').textContent = fmt(c, 2);
    if (checklist) { $('sTotal').textContent = pool.length; $('sLeft').textContent = pool.length - order.length; }
    ['bSave', 'bSave2'].forEach(function (k) { var b = $(k); if (!b) return; b.disabled = !order.length; b.classList.toggle('lst-dis', !order.length); });
  }
  function renderChosen() {
    chosenBody.innerHTML = order.length ? (checklist ? order.slice().reverse() : order).map(function (id) {
      var i = chosen[id];
      var v = (i.variants || []).map(function (x) { return '<span class="stc-chip">' + esc(x.label) + ': ' + esc(x.value) + '</span>'; }).join('') || '—';
      return '<tr><td><input type="hidden" name="item_ids[]" value="' + i.id + '"><button type="button" class="stc-x" data-rm="' + i.id + '" title="إزالة">&#10005;</button></td>' +
        '<td class="mono">' + esc(i.item_code) + '</td><td class="w">' + thumb(i) + '<b>' + esc(i.name || '—') + '</b></td><td>' + esc(model(i)) + '</td><td>' + v + '</td>' +
        '<td>' + esc(i.karat || '—') + '</td><td class="mono">' + esc(i.weight_g || '—') + '</td><td class="mono">' + fmt(i.cost, 2) + '</td></tr>';
    }).join('') : '<tr><td colspan="8" class="stc-empty">' + (checklist ? 'لم تُجرد أي قطعة بعد.' : 'لم تتم إضافة أي قطعة بعد — استخدم مربع البحث أعلاه.') + '</td></tr>';
  }
  function renderAll() {
    if (!checklist) return;
    var size = parseInt($('pgSize').value, 10), pages = Math.max(1, Math.ceil(pool.length / size));
    if (page >= pages) page = pages - 1;
    $('allBody').innerHTML = pool.slice(page * size, page * size + size).map(function (i) {
      var d = !!chosen[i.id];
      return '<tr class="' + (d ? 'stc-done' : '') + '"><td class="mono">' + esc(i.item_code) + '</td><td class="w">' + thumb(i) + esc(i.name || '—') + '</td><td>' + esc(model(i)) + '</td><td>' + esc(wt(i)) + '</td><td>' +
        (d ? '<span class="wh-chip" style="background:#e8f6ee;color:#14703c">تم الجرد</span>' : '<span class="wh-chip o">لم تُجرد</span>') + '</td></tr>';
    }).join('');
    $('pgInfo').textContent = 'صفحة ' + (page + 1) + ' من ' + pages;
    $('pgNext').disabled = page === 0; $('pgPrev').disabled = page >= pages - 1;
  }
  function refresh() { renderChosen(); renderAll(); summary(); }
  function add(i) { if (chosen[i.id]) return false; chosen[i.id] = i; order.push(i.id); return true; }
  function closeDd() { dd.hidden = true; hits = []; hi = -1; }
  function paint() { Array.prototype.forEach.call(dd.children, function (el, n) { el.classList.toggle('hi', n === hi); if (n === hi) el.scrollIntoView({ block: 'nearest' }); }); }
  function openDd() {
    var t = scan.value.trim().toLowerCase(); if (!t) { closeDd(); return; }
    hits = pool.filter(function (i) { return !chosen[i.id] && [i.item_code, i.extra_number, i.model_number, i.name, i.weight_g].some(function (v) { return String(v == null ? '' : v).toLowerCase().indexOf(t) !== -1; }); }).slice(0, 8);
    hi = hits.length ? 0 : -1;
    dd.innerHTML = hits.length ? hits.map(function (i, n) {
      return '<button type="button" data-n="' + n + '">' + thumb(i) + '<span class="m"><b>' + esc(i.name || '—') + '</b><span class="s">' + esc(i.item_code) + ' • ' + esc(model(i)) + '</span></span><span class="mono">' + esc(wt(i)) + '</span></button>';
    }).join('') : '<div class="none">لا توجد نتائج مطابقة</div>';
    dd.hidden = false; paint();
  }
  function pickItem(i) {
    closeDd(); scan.value = '';
    if (checklist) {
      if (chosen[i.id]) { flash('القطعة ' + i.item_code + ' مجرودة مسبقًا!', 'warn'); return; }
      add(i); page = Math.floor(pool.indexOf(i) / parseInt($('pgSize').value, 10)); flash('تم جرد القطعة ' + i.item_code + ' — ' + (i.name || ''), 'ok');
    } else { add(i); }
    refresh(); scan.focus();
  }
  function exact(t) { t = t.trim().toLowerCase(); return t && pool.find(function (i) { return String(i.item_code || '').toLowerCase() === t || String(i.extra_number || '').toLowerCase() === t; }); }
  scan.addEventListener('input', openDd);
  scan.addEventListener('focus', function () { if (scan.value.trim()) openDd(); });
  dd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-n]'); if (!b) return; e.preventDefault(); pickItem(hits[+b.dataset.n]); });
  document.addEventListener('click', function (e) { if (!dd.contains(e.target) && e.target !== scan) closeDd(); });
  scan.addEventListener('keydown', function (e) {
    var open = !dd.hidden && hits.length;
    if (e.key === 'ArrowDown' && open) { e.preventDefault(); hi = (hi + 1) % hits.length; paint(); }
    else if (e.key === 'ArrowUp' && open) { e.preventDefault(); hi = (hi - 1 + hits.length) % hits.length; paint(); }
    else if (e.key === 'Escape' && !dd.hidden) { e.stopPropagation(); closeDd(); }
    else if (e.key === 'Enter') {
      e.preventDefault(); var ex = exact(scan.value);
      if (ex) pickItem(ex);
      else if (open && hi >= 0) pickItem(hits[hi]);
      else if (scan.value.trim()) { flash('القطعة "' + scan.value.trim() + '" غير موجودة ضمن قطع هذا المستودع.', 'err'); scan.value = ''; closeDd(); }
    }
  });
  chosenBody.addEventListener('click', function (e) { var b = e.target.closest('[data-rm]'); if (!b) return; var id = b.dataset.rm; delete chosen[id]; order = order.filter(function (x) { return String(x) !== String(id); }); refresh(); });
  if (checklist) {
    $('pgSize').addEventListener('change', function () { page = 0; renderAll(); });
    $('pgNext').addEventListener('click', function () { page--; renderAll(); });
    $('pgPrev').addEventListener('click', function () { page++; renderAll(); });
  }
  function load() {
    var id = wid.value; pool = []; chosen = {}; order = []; page = 0; closeDd(); scan.value = '';
    if (!id) { notice('اختر مستودعًا لعرض قطعه.'); refresh(); return; }
    notice('جارِ تحميل القطع…');
    var u = new URL(form.dataset.url, location.origin); u.searchParams.set('warehouse_id', id);
    fetch(u, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (wid.value !== id) return;
      pool = d.items || [];
      if (!pool.length) { notice('لا توجد قطع متوفرة بهذا المستودع.'); refresh(); return; }
      $('pNotice').hidden = true; $('pMain').hidden = false; $('pChosen').hidden = false; $('availTx').textContent = '— ' + pool.length + ' قطعة متوفرة';
      refresh(); scan.focus();
    }).catch(function () { notice('تعذّر تحميل القطع، حاول مرة أخرى.'); });
  }
  form.addEventListener('submit', function (e) { if (!order.length) e.preventDefault(); });
  wid.addEventListener('change', load);
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); if (order.length) form.requestSubmit(); return; }
    if (e.key === 'Escape' && !/input|textarea|select/i.test(e.target.tagName || '') && !GkUi.dialogOpen()) location.href = form.dataset.back;
  });
  if (wid.value) load(); else { renderChosen(); summary(); }
})();
</script>
@endpush
