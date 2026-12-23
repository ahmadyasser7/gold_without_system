{{-- V2 · ترتيب شريط التنقل — من docs/design-proposals/settings/navigation (A-1-navigation).
     يحفظ بنفس حقول النموذج الحالي: navigation[groups][i][key|visible|items][j][key|visible] عبر settings.navigation.update. المتغيرات: $setting, $navigation. --}}
@extends('v2.layouts.gk')
@php
    use App\Support\V2SysIcons as I;
    use App\Support\NavigationRegistry;
    $favTitle = 'ترتيب شريط التنقل';
    $slim = fn (array $groups) => collect($groups)->map(fn ($g) => [
        'key' => $g['key'], 'label' => $g['label'], 'direct' => (bool) $g['route'], 'on' => (bool) $g['visible'],
        'items' => collect($g['items'])->map(fn ($i) => ['key' => $i['key'], 'label' => $i['label'], 'on' => (bool) $i['visible']])->values()->all(),
    ])->values()->all();
    $canSave = current_employee_can_route('settings.navigation.update');
@endphp
@section('title', 'ترتيب شريط التنقل')
@push('head') @include('v2.settings._sys-css')
<style>
.gk-root .nv{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);gap:8px;align-items:start}
.gk-root .nv-r{display:flex;align-items:center;gap:6px;min-height:30px;padding:0 8px;border-bottom:1px solid #eef0f4;background:#fff;cursor:pointer;border-inline-start:3px solid transparent}.gk-root .nv-r:hover{background:#f6f8fb}
.gk-root .nv-r.sel{background:#eef1f6;border-inline-start-color:#3a4a66;font-weight:700}.gk-root .nv-r .gr{color:#98a6bf;cursor:grab}.gk-root .nv-r .sp{flex:1}.gk-root .nv-r.off{opacity:.55}.gk-root .nv-r.off b{text-decoration:line-through}
.gk-root .nv-r.drag{opacity:.4}
.gk-root .nv-a{border:1px solid #b9c0cb;background:#fff;width:22px;height:22px;display:grid;place-items:center;cursor:pointer;padding:0;color:#46556f;font:inherit;font-size:10px}.gk-root .nv-a:hover{background:#eef1f6}.gk-root .nv-a:disabled{opacity:.35;cursor:default}
.gk-root .nv-pv{display:flex;gap:0;background:#fff;border:1px solid #b9c0cb;min-height:34px;align-items:center;overflow:hidden}.gk-root .nv-pv span{padding:0 12px;height:34px;display:flex;align-items:center;gap:6px;font-size:12px;border-inline-end:1px solid #eef0f4;white-space:nowrap}.gk-root .nv-pv span.hid{display:none}.gk-root .nv-pv span.on{background:#eef1f6;font-weight:700}
</style>
@endpush

@section('gk_bar')
@include('v2.settings._sys-nav', ['crumb' => 'ترتيب شريط التنقل', 'titleHtml' => '<span class="sr-only">ترتيب شريط التنقل</span>',
  'actsHtml' => $canSave ? '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bReset">'.I::ic('undo').' استعادة الترتيب الافتراضي</button><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.I::ic('check').' حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>' : ''])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<form method="POST" action="{{ route('settings.navigation.update') }}" id="navForm" class="x-form">@csrf @method('PUT')<div id="navFields" hidden></div></form>
<div class="x-ban">{!! I::ic('info', 15) !!}<span>رتّب الأقسام الرئيسية، ثم اختر أي قسم للتحكم في ترتيب صفحاته وظهورها. <b>الإخفاء من الشريط لا يلغي صلاحية الصفحة</b> — للتحكم في الوصول الفعلي استخدم صلاحيات الموظفين.</span><span style="flex:1"></span><span class="x-chip c-w x-dirty">تغييرات غير محفوظة</span></div>
<div><div style="font-size:11.5px;color:#6b7893;margin-bottom:3px">معاينة الشريط (كما سيظهر للمستخدمين)</div><div class="nv-pv" id="pv"></div></div>
<div class="nv"><section class="x-card"><h3>{!! I::ic('nav') !!}الأقسام الرئيسية<span class="sp"></span><span class="x-n" id="sc"></span></h3><div id="secs"></div><div class="x-foot"><span>اسحب من {!! I::ic('grip', 11) !!} أو استخدم الأسهم، واضغط لعرض التفاصيل</span></div></section>
<section class="x-card"><h3>{!! I::ic('nav') !!}<span id="pt">صفحات القائمة المنسدلة</span><span class="sp"></span><span class="x-n" id="pc"></span></h3><div id="pgs"></div><div class="x-foot"><span id="pfoot">اسحب لترتيب الصفحة، أو استخدم الأسهم لتغيير ترتيب الظهور.</span></div></section></div>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
  var CUR = @json($slim($navigation)), DEF = @json($slim(NavigationRegistry::resolved(null)));
  var st = JSON.parse(JSON.stringify(CUR)), cur = 0;
  var hash = parseInt((location.hash || '').slice(1), 10); if (!isNaN(hash) && st[hash]) cur = hash;
  var esc = function (s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); };
  function row(t, on, sel, i, k, first, last) { return '<div class="nv-r' + (sel ? ' sel' : '') + (on ? '' : ' off') + '" data-i="' + i + '" data-k="' + k + '" draggable="true"><span class="gr">⋮⋮</span><b style="font-weight:inherit">' + esc(t) + '</b><span class="sp"></span><button type="button" class="nv-a" data-a="up" title="للأعلى"' + (first ? ' disabled' : '') + '>▲</button><button type="button" class="nv-a" data-a="dn" title="للأسفل"' + (last ? ' disabled' : '') + '>▼</button><button type="button" class="x-tg' + (on ? ' on' : '') + '" data-a="tg" role="switch" aria-checked="' + on + '" aria-label="إظهار"></button></div>'; }
  function draw() {
    $('#secs').innerHTML = st.map(function (s, i) { return row(s.label, s.on, i === cur, i, 's', i === 0, i === st.length - 1); }).join('');
    $('#sc').textContent = st.filter(function (s) { return s.on; }).length + ' / ' + st.length + ' ظاهرة';
    var c = st[cur]; $('#pt').textContent = 'صفحات «' + c.label + '»';
    if (c.direct || !c.items.length) { $('#pgs').innerHTML = '<p class="x-h" style="padding:12px 10px">هذا القسم صفحة رئيسية مباشرة وليس قائمة منسدلة — يمكنك إظهاره أو إخفاءه من مفتاح القسم.</p>'; $('#pc').textContent = ''; $('#pfoot').textContent = 'لا توجد صفحات فرعية'; }
    else { $('#pgs').innerHTML = c.items.map(function (p, i) { return row(p.label, p.on, false, i, 'p', i === 0, i === c.items.length - 1); }).join(''); $('#pc').textContent = c.items.filter(function (p) { return p.on; }).length + ' / ' + c.items.length + ' صفحة'; $('#pfoot').textContent = 'اسحب لترتيب الصفحة، أو استخدم الأسهم لتغيير ترتيب الظهور.'; }
    $('#pv').innerHTML = st.map(function (s, i) { return '<span class="' + (s.on ? '' : 'hid ') + (i === cur ? 'on' : '') + '">' + esc(s.label) + '</span>'; }).join('');
  }
  var arr = function (r) { return r.dataset.k === 's' ? st : st[cur].items; };
  function move(a, i, j) { if (j < 0 || j >= a.length) return; var t = a.splice(i, 1)[0]; a.splice(j, 0, t); return true; }
  document.addEventListener('click', function (e) {
    var r = e.target.closest('.nv-r'); if (!r) return; var i = +r.dataset.i, a = arr(r), b = e.target.closest('[data-a]');
    if (b) { var act = b.dataset.a; if (act === 'tg') a[i].on = !a[i].on; else { var j = act === 'up' ? i - 1 : i + 1; if (move(a, i, j) && r.dataset.k === 's' && cur === i) cur = j; } dirty(); }
    else if (r.dataset.k === 's') cur = i;
    draw();
  });
  var dragEl = null;
  document.addEventListener('dragstart', function (e) { var r = e.target.closest && e.target.closest('.nv-r'); if (!r) return; dragEl = r; r.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', r.dataset.i); });
  document.addEventListener('dragover', function (e) { if (dragEl && e.target.closest('.nv-r')) e.preventDefault(); });
  document.addEventListener('drop', function (e) {
    var t = e.target.closest('.nv-r'); if (!dragEl || !t || t === dragEl || t.dataset.k !== dragEl.dataset.k) { dragEl = null; return; } e.preventDefault();
    var a = arr(t), from = +dragEl.dataset.i, to = +t.dataset.i, selKey = st[cur].key; move(a, from, to); if (t.dataset.k === 's') cur = st.findIndex(function (s) { return s.key === selKey; }); dragEl = null; dirty(); draw();
  });
  document.addEventListener('dragend', function () { dragEl = null; $$('.nv-r.drag').forEach(function (x) { x.classList.remove('drag'); }); });
  function save() {
    var h = '', add = function (n, v) { h += '<input type="hidden" name="' + n + '" value="' + v + '">'; };
    st.forEach(function (g, gi) { var p = 'navigation[groups][' + gi + ']'; add(p + '[key]', g.key); add(p + '[visible]', g.on ? 1 : 0); g.items.forEach(function (it, ii) { add(p + '[items][' + ii + '][key]', it.key); add(p + '[items][' + ii + '][visible]', it.on ? 1 : 0); }); });
    $('#navFields').innerHTML = h; $('#navForm').submit();
  }
  var bs = $('#bSave'); if (bs) { bs.addEventListener('click', save); SYS.onSave = save; }
  var br = $('#bReset'); if (br) br.addEventListener('click', function () { GkUi.confirm('سيُستبدل الترتيب الحالي بالترتيب الافتراضي (لا يُحفظ حتى تضغط حفظ). متابعة؟', { ok: 'استعادة', title: 'استعادة الترتيب الافتراضي', tone: 'warn' }).then(function (ok) { if (ok) { st = JSON.parse(JSON.stringify(DEF)); cur = 0; dirty(); draw(); } }); });
  draw();
});
</script>
@endpush
