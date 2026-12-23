{{-- V2 · مصفوفة صلاحيات الموظف — من docs/design-proposals/employees/permissions (A-1-permissions).
     واجهة مستويات (لا شيء/عرض/كامل/مخصص + تفصيل الإجراءات) فوق نفس التخزين: يُرسل النموذج نفس حقول V1 حرفيًا
     (is_admin · restrict_enabled · pages[key][] · warehouse_ids[] · cash_account_ids[]) إلى EmployeeAccessController::update دون أي تغيير بمنطقه.
     المتغيرات من الكنترولر: $employee $pages $groups $actions $restrictEnabled $pageActions $warehouses $cashAccounts $allowedWarehouseIds $allowedCashAccountIds. --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2EmployeeData as D;
    $M = D::perm($employee);
    $isSelf = $employee->id === current_employee()?->id;
    $selfAdmin = $isSelf && $employee->is_admin;
    $canShow = current_employee_can_route('employees.show');
    $mode0 = $employee->is_admin ? 'admin' : ($restrictEnabled ? 'restricted' : 'none');
    $roleName = $employee->role?->name;
    $roleCount = $employee->role ? $employee->role->pagePermissions->filter(fn ($r) => count((array) $r->actions))->count() : 0;
    $favTitle = 'صلاحيات '.$employee->name;
    $DATA = [
        'pages' => $M['pages'], 'tabs' => $M['tabs'], 'actions' => $M['actions'], 'sel' => $M['sel'],
        'mode' => $mode0, 'restrict' => (bool) $restrictEnabled, 'roles' => $M['roles'], 'others' => $M['others'],
        'roleName' => $roleName, 'roleCount' => $roleCount, 'selfAdmin' => $selfAdmin,
        'wh' => $M['warehouses']->count(), 'cb' => $M['cashAccounts']->count(),
    ];
@endphp

@push('head')
@include('v2.employees._css')
@endpush

@section('title', 'صلاحيات: '.$employee->name)

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'emp',
    'back' => route('employees.index'),
    'titleHtml' => '<span>صلاحيات الموظف · '.e($employee->name).'</span> <span class="ui-chip ui-chip--neutral" id="modeChip"></span>',
    'subText' => 'حالة وصول الموظف وصلاحيات الصفحات والمستودعات والصناديق المسموحة.',
    'actsHtml' => ($canShow ? '<a href="'.route('employees.show', $employee).'" class="ui-btn ui-btn--plain" id="bFile">'.D::ic('user', 14).'ملف الموظف</a>' : '').'<a href="'.route('employees.index').'" class="ui-btn ui-btn--plain" id="bBack">'.D::ic('back', 14, 2).'العودة إلى الموظفين</a>',
])
@endsection

@section('gk_main')
<div class="cmp-sub usr-page usr-form lst-sec lst-sec--employees cmp-d" id="page"><div id="banner">@if ($errors->any())<div class="usr-ban is-err" role="alert">{!! D::ic('info', 16) !!}<p><b>{{ $errors->first() }}</b></p></div>@endif</div>
 <form class="usr-formf" id="aform" method="POST" action="{{ route('employees.access.update', $employee) }}" novalidate>
  @csrf
  @method('PUT')
  <div id="hid" hidden></div>
  <div class="usr-lay" id="lay" data-mode="{{ $mode0 }}">
   <nav class="usr-rail" aria-label="أقسام الصلاحيات" id="rail"></nav>
   <div class="usr-main">
    <section class="usr-sec" data-s="access" aria-label="مستوى الوصول" hidden>
     <div class="usr-pn"><h2>{!! D::ic('shield') !!}مستوى الوصول</h2>
      <div class="usr-opt usr-opt--3" role="radiogroup" id="modeOpt" style="grid-template-columns:repeat(3,1fr)">
       <label><input type="radio" name="mode" value="admin"><span><b>مدير النظام</b><small>كل الصفحات والإجراءات + إدارة الصلاحيات. لا تسري عليه القيود.</small></span></label>
       <label><input type="radio" name="mode" value="none"@disabled($selfAdmin)><span><b>بلا صلاحيات صفحات</b><small>لا يدخل صفحات النظام إلا بما يمنحه دوره (إن وُجد). هذا ما يطبّقه الخادم لمن لا صلاحيات مُهيّأة له.</small></span></label>
       <label><input type="radio" name="mode" value="restricted"@disabled($selfAdmin)><span><b>صلاحيات صفحات محددة</b><small>يرى فقط ما تحدده مصفوفة الصفحات (مع صلاحيات دوره)، وما عداه محجوب.</small></span></label></div>
      <p class="usr-note usr-note--pad usr-note--ic" id="modeNote">{!! D::ic('info') !!}<span></span></p>
      @if ($selfAdmin)<p class="usr-note usr-note--pad">لا يمكنك إلغاء صلاحية «مدير النظام» عن حسابك الخاص.</p>@endif</div></section>

    <section class="usr-sec" data-s="pages" aria-label="صلاحيات الصفحات"><div class="usr-pn perm-wrap-pn" style="position:relative">
     <h2>{!! D::ic('shield') !!}صلاحيات الصفحات<span class="usr-sp"></span><small><b class="mono" id="nSel">0</b> صفحة من <b class="mono">{{ count($M['pages']) }}</b></small></h2>
     <div class="perm-lock" id="lock"></div>
     <div class="perm-wrap">
      <div class="usr-pr" id="presets"><span>ابدأ من دور:</span>@foreach ($M['roles'] as $i => $r)<button type="button" class="usr-pill" data-p="{{ $i }}">{{ $r['name'] }}</button>@endforeach<button type="button" class="usr-pill usr-pill--clr" id="clr">مسح التحديد</button>
       @if (count($M['others']))<span style="margin-inline-start:10px">نسخ من موظف:</span><span class="ui-field__control" style="display:inline-flex;vertical-align:middle"><select id="cpEmp" class="ui-input ui-input--soft" style="width:160px"><option value="">— اختر موظفًا —</option>@foreach ($M['others'] as $i => $o)<option value="{{ $i }}">{{ $o['name'] }}</option>@endforeach</select></span>@endif</div>
      <div class="usr-sr"><label class="usr-srch">{!! D::ic('search') !!}<input type="search" id="q" placeholder="ابحث عن صفحة… مثلاً: مرتجع، الرواتب، المستودعات" aria-label="بحث في الصفحات"></label>
       <p class="usr-lgd"><span><b>لا شيء</b> لا يرى الصفحة</span><span><b>عرض</b> يقرأ فقط</span><span><b>كامل</b> كل الإجراءات</span><span><b>مخصص</b> تختار بنفسك من التفصيل</span></p></div>
      <div class="usr-ptabs" role="tablist" id="ptabs"></div><div role="tabpanel" id="rows"></div><p class="usr-empty-q" id="emptyQ" hidden>لا صفحة تطابق البحث.</p></div></div></section>

    <section class="usr-sec" data-s="scope" aria-label="النطاق" hidden>
     <div class="usr-pn"><h2>{!! D::ic('box') !!}المستودعات المسموحة<span class="usr-sp"></span><small><button type="button" class="usr-pill" data-all="wh">تحديد الكل</button> <button type="button" class="usr-pill usr-pill--clr" data-none="wh">مسح</button></small></h2>
      <div class="usr-cgrid" id="whList" style="padding:6px 12px 10px;display:grid;grid-template-columns:repeat(3,1fr);gap:4px 12px">@forelse ($M['warehouses'] as $w)<label class="usr-ck"><input type="checkbox" name="warehouse_ids[]" value="{{ $w->id }}"@checked(in_array($w->id, $M['whIds'], true))> {{ $w->name }}</label>@empty<span class="usr-faint">لا توجد مستودعات.</span>@endforelse</div>
      <p class="usr-note usr-note--pad">بدون أي تحديد، الموظف لا يرى أي مستودع. يظهر له في المستندات والأرصدة المستودعات المسموحة فقط، ويرفض الخادم غيرها عند الحفظ والترحيل. مدير النظام غير مقيّد دائمًا.</p></div>
     <div class="usr-pn"><h2>{!! D::ic('wallet') !!}الصناديق النقدية المسموحة<span class="usr-sp"></span><small><button type="button" class="usr-pill" data-all="cb">تحديد الكل</button> <button type="button" class="usr-pill usr-pill--clr" data-none="cb">مسح</button></small></h2>
      <div class="usr-cgrid" id="cbList" style="padding:6px 12px 10px;display:grid;grid-template-columns:repeat(3,1fr);gap:4px 12px">@forelse ($M['cashAccounts'] as $c)<label class="usr-ck"><input type="checkbox" name="cash_account_ids[]" value="{{ $c->id }}"@checked(in_array($c->id, $M['cbIds'], true))> {{ $c->name }}</label>@empty<span class="usr-faint">لا توجد صناديق نقدية.</span>@endforelse</div>
      <p class="usr-note usr-note--pad">بدون أي تحديد، الموظف لا يرى أي صندوق.</p></div></section>
   </div></div>
   <div class="usr-stk"><span class="usr-stk__step"><small id="stepT"></small><b id="stepN">2</b></span>
    <span class="usr-stk__sum"><span>الوصول <b id="sMode"></b></span><span>الصفحات <b id="sPages">0</b></span><span>المستودعات <b id="sWh">0</b></span><span>الصناديق <b id="sCb">0</b></span></span>
    <a class="usr-b usr-b--soft" href="{{ route('employees.index') }}" id="bCancel">إلغاء</a><button class="usr-b usr-b--pri" type="submit" id="bSave">حفظ الصلاحيات <kbd class="usr-kbd">Ctrl+S</kbd></button><a class="usr-b usr-b--soft usr-b--x" href="{{ route('employees.index') }}" aria-label="إلغاء">{!! D::ic('x', 16, 2) !!}</a></div>
 </form></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
  <span><kbd dir="ltr">/</kbd> بحث في الصفحات</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
@include('v2.employees._common-js')
  var D = @json($DATA);
  var PG = D.pages, TABS = D.tabs, AL = D.actions;
  var sel = JSON.parse(JSON.stringify(D.sel)), mode = D.mode, restrict = D.restrict, tab = TABS[0][0], open = {}, cur = (location.hash === '#scope') ? 'scope' : (location.hash === '#access' ? 'access' : 'pages');
  var IC_DOWN = @json(D::ic('down', 12, 2)), IC_COPY = @json(D::ic('copy', 12));
  var MODES = { admin: ['مدير النظام', 'done'], none: ['بلا صلاحيات صفحات', 'neutral'], restricted: ['مقيّد', 'wait'] };
  var NOTE = {
    admin: 'مدير النظام يمرّ من كل التحقق ولا تُطبَّق عليه قيود الصفحات. لا يمكنك إزالة صفتك عن حسابك، ويجب أن يبقى مدير نظام واحد على الأقل.',
    none: 'بلا صلاحيات صفحات خاصة: الموظف غير المدير لا يدخل الصفحات المفهرسة إلا بما يمنحه دوره' + (D.roleName ? ' («' + D.roleName + '»' + (D.roleCount ? ': ' + D.roleCount + ' صفحة' : ' بلا صلاحيات') + ')' : ' (لا دور له)') + '. اختر «صلاحيات صفحات محددة» لمنحه صفحات.',
    restricted: 'يُحجب عن الموظف كل ما لم يُمنح له في المصفوفة أو في دوره. صفحتا الصلاحيات والأدوار تبقيان لمدير النظام وحده.'
  };
  var lvl = function (p) {
    var a = (sel[p.key] || []).filter(function (x) { return p.acts.indexOf(x) > -1; });
    if (!a.length) return 'none';
    if (a.length === 1 && a[0] === 'view') return 'view';
    return a.length === p.acts.length ? 'full' : 'custom';
  };
  var count = function () { return Object.keys(sel).filter(function (k) { return (sel[k] || []).length; }).length; };

  function checked(id) { return $$('#' + id + ' input:checked').length; }
  function rail() {
    var n = count();
    var it = [['access', 'مستوى الوصول', MODES[mode][0]], ['pages', 'صلاحيات الصفحات', mode === 'restricted' ? n + ' صفحة' : (mode === 'admin' ? 'كل الصفحات' : 'بلا صلاحيات خاصة')], ['scope', 'النطاق', checked('whList') + ' مستودع · ' + checked('cbList') + ' صندوق']];
    $('#rail').innerHTML = it.map(function (x, i) { return '<button type="button" class="usr-it' + (cur === x[0] ? ' is-on' : '') + ' is-done" data-s="' + x[0] + '"><span class="usr-it__n">' + (cur === x[0] ? (i + 1) : '✓') + '</span><span class="usr-it__t">' + x[1] + '<small>' + x[2] + '</small></span></button>'; }).join('') +
      '<button type="button" class="usr-it" id="railCopy"><span class="usr-it__n">' + IC_COPY + '</span><span class="usr-it__t">نسخ من موظف أو دور<small>يستبدل ما في النموذج</small></span></button>';
    $$('#rail button[data-s]').forEach(function (b) { b.addEventListener('click', function () { cur = b.dataset.s; show(); }); });
    $('#railCopy').addEventListener('click', function () { cur = 'pages'; show(); var p = $('#presets'); p.scrollIntoView({ block: 'center' }); var f = $('#presets button, #cpEmp'); if (f) f.focus(); });
    var i = it.findIndex(function (x) { return x[0] === cur; });
    $('#stepT').textContent = 'القسم ' + (i + 1) + ' من 3'; $('#stepN').textContent = i + 1;
    $('#sWh').textContent = checked('whList'); $('#sCb').textContent = checked('cbList');
  }
  function show() { $$('.usr-sec').forEach(function (s) { s.hidden = s.dataset.s !== cur; }); rail(); }
  function setMode(m, keep) {
    mode = m;
    if (m === 'restricted') restrict = true; else if (m === 'none') restrict = false;
    $('#lay').dataset.mode = m; $$('#modeOpt input').forEach(function (i) { i.checked = i.value === m; });
    $('#modeNote span').textContent = NOTE[m];
    var c = $('#modeChip'); c.className = 'ui-chip ui-chip--' + MODES[m][1]; c.textContent = MODES[m][0]; $('#sMode').textContent = MODES[m][0];
    $('#lock').textContent = m === 'admin' ? 'مدير النظام: المصفوفة لا تسري عليه. (القيم المحفوظة تبقى كما هي).' : 'بلا صلاحيات صفحات: المصفوفة معطّلة. اختر «صلاحيات صفحات محددة» لتفعيلها.';
    $('#banner .usr-ban:not(.is-err)') && $('#banner .usr-ban:not(.is-err)').remove();
    if (!document.querySelector('#banner .usr-ban') && m !== 'restricted') $('#banner').innerHTML = '<div class="usr-ban">' + @json(D::ic('info', 15)) + '<p>' + (m === 'admin' ? 'هذا الموظف «مدير نظام»: يرى كل شيء ويدير الصلاحيات.' : 'لا صلاحيات صفحات خاصة بهذا الموظف حاليًا' + (D.roleCount ? ' (صلاحيات دوره سارية).' : ': لن يصل لصفحات النظام حتى تُمنح له صلاحيات أو دور.')) + '</p></div>';
    rail(); if (!keep) render();
  }
  function render() {
    var q = $('#q').value.trim();
    var ps = PG.filter(function (p) { return !q || p.label.indexOf(q) > -1; });
    $('#ptabs').innerHTML = TABS.map(function (t) { var all = PG.filter(function (p) { return p.tab === t[0]; }); var n = all.filter(function (p) { return (sel[p.key] || []).length; }).length; return '<button type="button" role="tab" class="' + (tab === t[0] ? 'is-on' : '') + '" aria-selected="' + (tab === t[0]) + '" data-t="' + t[0] + '">' + t[1] + ' <b>' + n + '</b></button>'; }).join('');
    $$('#ptabs button').forEach(function (b) { b.addEventListener('click', function () { tab = b.dataset.t; render(); }); });
    var rows = ps.filter(function (p) { return q ? true : p.tab === tab; });
    $('#emptyQ').hidden = !!rows.length;
    var g = '', html = '';
    rows.forEach(function (p) {
      var L = lvl(p), a = (sel[p.key] || []).filter(function (x) { return p.acts.indexOf(x) > -1; });
      if (q && p.tab !== g) { g = p.tab; html += '<div class="usr-cg">' + TABS.filter(function (t) { return t[0] === g; })[0][1] + '</div>'; }
      html += '<div><div class="usr-br"><span class="usr-br__nm">' + p.label + '</span><span class="usr-br__ct">' + a.length + '/' + p.acts.length + '</span><span class="usr-lv" role="radiogroup" aria-label="مستوى ' + p.label + '">' +
        [['none', 'لا شيء'], ['view', 'عرض'], ['full', 'كامل'], ['custom', 'مخصص']].map(function (x) { return '<button type="button" role="radio" class="is-' + x[0] + '" data-k="' + p.key + '" data-l="' + x[0] + '" aria-checked="' + (L === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</span>' +
        '<button type="button" class="usr-br__dt" data-d="' + p.key + '" aria-expanded="' + (!!open[p.key]) + '">تفصيل' + IC_DOWN + '</button></div>' +
        '<div class="usr-bx"' + (open[p.key] ? '' : ' hidden') + '>' + p.acts.map(function (x) { return '<button type="button" class="usr-pill' + (a.indexOf(x) > -1 ? ' is-on' : '') + '" data-k="' + p.key + '" data-a="' + x + '" aria-pressed="' + (a.indexOf(x) > -1) + '">' + AL[x] + '</button>'; }).join('') + '<button type="button" class="usr-pill usr-pill--all" data-all="' + p.key + '">تحديد الكل</button></div></div>';
    });
    $('#rows').innerHTML = html;
    var P = function (k) { return PG.filter(function (x) { return x.key === k; })[0]; };
    // المستوى يستبدل الإجراءات المنطبقة فقط ويحفظ ما سواها (إجراءات لا تطابقها أي راوت) كما هي
    var keepExtra = function (p) { return (sel[p.key] || []).filter(function (x) { return p.acts.indexOf(x) < 0; }); };
    var setActs = function (p, acts) { var v = acts.concat(keepExtra(p)); if (acts.length) sel[p.key] = v; else delete sel[p.key]; };
    $$('#rows [data-l]').forEach(function (b) { b.addEventListener('click', function () { var p = P(b.dataset.k), l = b.dataset.l; if (l === 'none') { delete sel[p.key]; } else if (l === 'view') setActs(p, ['view']); else if (l === 'full') setActs(p, p.acts.slice()); else { open[p.key] = true; if (!(sel[p.key] || []).length) setActs(p, ['view']); } render(); }); });
    $$('#rows [data-d]').forEach(function (b) { b.addEventListener('click', function () { open[b.dataset.d] = !open[b.dataset.d]; render(); }); });
    $$('#rows [data-a]').forEach(function (b) { b.addEventListener('click', function () { var k = b.dataset.k, x = b.dataset.a, a = sel[k] || []; sel[k] = a.indexOf(x) > -1 ? a.filter(function (y) { return y !== x; }) : a.concat([x]); if (!sel[k].length) delete sel[k]; render(); }); });
    $$('#rows [data-all]').forEach(function (b) { b.addEventListener('click', function () { var p = P(b.dataset.all); setActs(p, p.acts.slice()); render(); }); });
    var n = count(); $('#nSel').textContent = n; $('#sPages').textContent = mode === 'restricted' ? n : (mode === 'admin' ? 'الكل' : 'بلا'); rail();
  }
  function applyPerms(perms, label) {
    var valid = {}; PG.forEach(function (p) { valid[p.key] = 1; });
    sel = {}; Object.keys(perms).forEach(function (k) { if (valid[k] && perms[k].length) sel[k] = perms[k].slice(); });
    if (mode !== 'restricted') setMode('restricted', true);
    GkUi.toast('طُبِّق «' + label + '» على النموذج (لم يُحفظ بعد)'); render();
  }
  $$('#modeOpt input').forEach(function (i) { i.addEventListener('change', function () { setMode(i.value); }); });
  $$('#presets [data-p]').forEach(function (b) { b.addEventListener('click', function () { var r = D.roles[+b.dataset.p]; applyPerms(r.perms, r.name); }); });
  var cp = $('#cpEmp'); if (cp) cp.addEventListener('change', function () { if (cp.value === '') return; var o = D.others[+cp.value]; applyPerms(o.perms, o.name); cp.value = ''; cp.dispatchEvent(new Event('change')); });
  $('#clr').addEventListener('click', function () { sel = {}; render(); });
  $('#q').addEventListener('input', render);
  $$('[data-all=wh],[data-all=cb]').forEach(function (b) { b.addEventListener('click', function () { $$('#' + b.dataset.all + 'List input').forEach(function (i) { i.checked = true; }); rail(); }); });
  $$('[data-none=wh],[data-none=cb]').forEach(function (b) { b.addEventListener('click', function () { $$('#' + b.dataset.none + 'List input').forEach(function (i) { i.checked = false; }); rail(); }); });
  $$('#whList input, #cbList input').forEach(function (i) { i.addEventListener('change', rail); });

  /* ---- الإرسال: نفس حقول V1 ---- */
  var form = $('#aform');
  form.addEventListener('submit', function () {
    var h = $('#hid'), out = '';
    var add = function (n, v) { out += '<input type="hidden" name="' + n + '" value="' + v + '">'; };
    add('is_admin', mode === 'admin' ? 1 : 0); add('restrict_enabled', restrict ? 1 : 0);
    if (restrict) Object.keys(sel).forEach(function (k) { (sel[k] || []).forEach(function (a) { add('pages[' + k + '][]', a); }); });
    h.innerHTML = out;
  });
  function save() { if (typeof form.requestSubmit === 'function') form.requestSubmit($('#bSave')); else form.submit(); }
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    if ((e.ctrlKey || e.metaKey) && !e.shiftKey && e.code === 'KeyS') { e.preventDefault(); save(); return; }
    if (e.key === '/' && !e.ctrlKey && !e.altKey && !typing(e.target)) { e.preventDefault(); cur = 'pages'; show(); $('#q').focus(); return; }
    if (e.key === 'Escape' && !e.ctrlKey && !e.altKey && !typing(e.target)) { e.preventDefault(); location.href = @json(route('employees.index')); }
  });
  GkNav.init({ root: '#aform', modal: dlgOpen });

  setMode(mode, true); show(); render();
});
</script>
@endpush
