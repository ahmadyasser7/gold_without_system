{{-- V2 · قائمة الموظفين — من التصميم المعتمد docs/design-proposals/employees/list (A-1-employees).
     تُقدَّم لمستخدمي V2 عبر V2ViewFinder (EmployeeController::index يرجّع view('employees.index')). التصفية/البحث بالمتصفح على كل الصفوف.
     البيانات: App\Support\V2EmployeeData::list() (الصلاحيات تُقرأ من الجداول الفعلية دون تغيير منطقها). $workspaceChips من الكنترولر. --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2EmployeeData as D;
    $data = D::list();
    $rows = $data['rows'];
    $canCreate = current_employee_can_route('employees.create');
    $canEdit = current_employee_can_route('employees.edit');
    $canShow = current_employee_can_route('employees.show');
    $isAdmin = (bool) current_employee()?->is_admin;
    $act = $rows->where('active', true);
    $nAdmin = $act->where('mode', 'admin')->count();
    $nRestricted = $act->where('mode', 'restricted')->count();
    $nNone = $act->where('mode', 'none')->count();
    $chips = $workspaceChips ?? [];
    $permLbl = fn ($r) => $r['mode'] === 'admin' ? ['مدير النظام', 'done'] : ($r['mode'] === 'restricted' ? ['مقيّد · '.$r['pages'].' صفحة', 'wait'] : ['بلا صلاحيات', 'neutral']);
    $favTitle = 'الموظفون';
@endphp

@push('head')
@include('v2.employees._css')
@endpush

@section('title', 'الموظفون')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'emp',
    'titleHtml' => '<span class="sr-only">الموظفون</span> <span class="lst-count"><b class="mono" id="cnt">'.$rows->count().'</b>موظف</span><span class="lst-note" id="note" hidden></span>',
    'subText' => 'حسابات دخول موظفي النظام وصلاحياتهم وراتب كل موظف وعمولته.',
    'actsHtml' => $canCreate ? '<a href="'.route('employees.create').'" class="ui-btn fsa-act lst-b lst-sec-btn lst-sec-btn--employees" id="bNew">'.D::ic('plus', 18, 2).'موظف جديد <kbd class="dv-k" dir="ltr">Alt+N</kbd></a>' : '',
])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page lst-sec lst-sec--employees emp-page cmp-d" id="page" data-plural="الموظفين">
  <div class="lst-tabs" role="group" aria-label="تصفية حسب الحالة"><div class="lst-seg" id="tabs">
    <button type="button" class="lst-tab is-on" data-v="all" aria-pressed="true">الكل <b id="nAll">{{ $rows->count() }}</b></button>
    <button type="button" class="lst-tab" data-v="on" aria-pressed="false">نشط <b id="nOn">{{ $act->count() }}</b></button>
    <button type="button" class="lst-tab" data-v="off" aria-pressed="false">موقوف <b id="nOff">{{ $rows->count() - $act->count() }}</b></button></div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-controls="lst-fpanel" aria-expanded="false" title="إظهار البحث والفلاتر أو إخفاؤها (Alt+F)">{!! D::ic('filter') !!}<span>تصفية</span><b class="mono" id="fn" hidden>0</b></button></div>
  <div id="lst-fpanel" class="lst-fpanel" hidden><div class="lst-flt" role="search" aria-label="بحث وتصفية">
    <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label><div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true">{!! D::ic('search', 18) !!}</span><input id="f-q" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="الاسم أو الرمز أو البريد الإلكتروني أو الدور" autocomplete="off"></div></div>
    <div class="lst-fmore is-open">
      <div class="ui-field ui-field--src"><label for="f-role" class="ui-field__label">الدور</label><div class="ui-field__control"><select id="f-role" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($data['roles'] as $rn)<option>{{ $rn }}</option>@endforeach</select></div></div>
      <div class="ui-field ui-field--src"><label for="f-perm" class="ui-field__label">الصلاحيات</label><div class="ui-field__control"><select id="f-perm" class="ui-input ui-input--soft"><option value="">الكل</option><option value="admin">مدير النظام</option><option value="none">بلا صلاحيات</option><option value="restricted">مقيّد</option></select></div></div>
      <div class="lst-flt__reset"><button type="button" class="ui-btn ui-btn--plain" id="rst">{!! D::ic('copy', 14) !!}إعادة ضبط</button></div></div></div></div>
    <div class="lst-kp" aria-label="ملخص" id="kp">
      <div><span class="lst-kp__l">موظفون نشطون</span><b class="lst-kp__v">{{ $act->count() }}</b><span class="lst-kp__s">من {{ $rows->count() }} · {{ $rows->count() - $act->count() }} موقوف</span></div>
      <div><span class="lst-kp__l">مديرو النظام</span><b class="lst-kp__v">{{ $nAdmin }}</b><span class="lst-kp__s">{{ $nRestricted }} نشط بصلاحيات مقيّدة · {{ $nNone }} بلا صلاحيات</span></div>
      <div><span class="lst-kp__l">إجمالي الرواتب الشهرية</span><b class="lst-kp__v">{{ D::fmt($act->sum('total')) }}</b><span class="lst-kp__s">ر.س · أساسي وبدلات للنشطين</span></div>
      <div><span class="lst-kp__l">سلف قائمة</span><b class="lst-kp__v">{{ D::fmt($rows->sum('adv')) }}</b><span class="lst-kp__s">ر.س · على الموظفين من القيود المرحَّلة</span></div>
    </div>
  <div class="lst-body"><section class="lst-card" aria-label="الموظفون">
    <div class="tt-bar tt-bar--one" id="ttbar"><button type="button" class="tt-btn tt-fold" aria-expanded="false">⚙ خيارات الجدول</button>
      <span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" class="tt-ico" data-v="roomy" title="مريح" aria-label="مريح" aria-pressed="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M4 17h16"/></svg></button><button type="button" class="tt-ico" data-v="compact" title="مضغوط" aria-label="مضغوط" aria-pressed="false"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h16M4 12h16M4 16h16"/></svg></button></span>
      <span class="tt-cols"><button type="button" class="tt-btn tt-ico" id="colsBtn" title="الأعمدة" aria-label="الأعمدة" aria-haspopup="true" aria-expanded="false"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM10 4v16M15 4v16"/></svg></button><span class="tt-menu" id="colsMenu" hidden></span></span>
      <button type="button" class="tt-btn tt-ico" id="expBtn" title="تصدير المعروض" aria-label="تصدير المعروض"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4M5 20h14"/></svg></button></div>
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop><table class="ui-table lst-grid" data-tbar id="grid"@if (! $rows->count()) hidden @endif>
      <thead><tr><th>الرقم</th><th class="lst-grow">الموظف</th><th>مساحات العمل</th><th>الدور</th><th>الصلاحيات</th><th class="is-end">الأساسي (ر.س)</th><th class="is-end">إجمالي الراتب (ر.س)</th><th class="is-end">سلفة قائمة</th><th>الحالة</th><th><span class="sr-only">إجراءات</span></th></tr></thead>
      <tbody id="tb">
      @foreach ($rows as $r)
        @php $e = $r['e']; [$pl, $pt] = $permLbl($r); $wsn = $chips[$e->account_id] ?? []; @endphp
        <tr class="lst-row lst-row--{{ $r['active'] ? 'posted' : 'cancelled' }}" data-id="{{ $e->id }}" data-active="{{ $r['active'] ? 1 : 0 }}" data-role="{{ $r['role'] }}" data-mode="{{ $r['mode'] }}"
            data-base="{{ $r['base'] }}" data-total="{{ $r['total'] }}" data-adv="{{ $r['adv'] }}" data-q="{{ $e->name }} {{ $r['code'] }} {{ $r['email'] }} {{ $r['role'] }}"
            @if ($canShow) data-href="{{ route('employees.show', $e) }}"@endif @if ($canEdit) data-edit="{{ route('employees.edit', $e) }}"@endif>
          <td>@if ($r['code'])<a class="erp-link mono" href="{{ $canShow ? route('employees.show', $e) : '#' }}" tabindex="-1">{{ $r['code'] }}</a>@else<span class="lst-dim">—</span>@endif</td>
          <td class="lst-grow"><div class="erp-name-cell"><b>{{ $e->name }}</b><span class="erp-sub">{{ $r['email'] ?: 'بلا بريد — يدخل برمز الموظف' }}</span></div></td>
          <td>@if ($wsn)<span class="em-ws" title="{{ implode('، ', $wsn) }}">@foreach (array_slice($wsn, 0, 2) as $w)<i>{{ $w }}</i>@endforeach @if (count($wsn) > 2)<i class="em-more">+{{ count($wsn) - 2 }}</i>@endif</span>@else<span class="lst-dim">—</span>@endif</td>
          <td>@if ($r['role']){{ $r['role'] }}@else<span class="lst-dim">—</span>@endif</td>
          <td><span class="ui-chip ui-chip--{{ $pt }}">@if ($r['mode'] === 'admin'){!! D::ic('shield', 12, 2) !!} @endif{{ $pl }}</span></td>
          <td class="is-end mono">{{ D::fmt($r['base']) }}</td><td class="is-end mono">{{ D::fmt($r['total']) }}</td><td class="is-end mono">{{ $r['adv'] ? D::fmt($r['adv']) : '—' }}</td>
          <td><span class="ui-chip ui-chip--{{ $r['active'] ? 'done' : 'neutral' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $r['active'] ? 'نشط' : 'موقوف' }}</span></td>
          <td class="is-end"><span class="erp-actions">@if ($canShow)<a class="ui-btn ui-btn--soft" href="{{ route('employees.show', $e) }}" title="عرض" aria-label="فتح ملف {{ $e->name }}" tabindex="-1">{!! D::ic('eye', 16) !!}</a>@endif @if ($isAdmin)<a class="ui-btn ui-btn--soft" href="{{ route('employees.access.edit', $e) }}" title="الصلاحيات" aria-label="صلاحيات {{ $e->name }}" tabindex="-1">{!! D::ic('key', 16) !!}</a>@endif @if ($canEdit)<a class="ui-btn ui-btn--soft" href="{{ route('employees.edit', $e) }}" title="تعديل" aria-label="تعديل {{ $e->name }}" tabindex="-1">{!! D::ic('edit', 16) !!}</a>@endif</span></td></tr>
      @endforeach
      </tbody><tfoot id="tf"></tfoot></table>
      <div class="lst-state" id="state"@if ($rows->count()) hidden @endif>@unless ($rows->count())<div class="ui-state ui-state--empty"><span class="ui-state__icon">{!! D::ic('users', 28, 1.6) !!}</span><p><b style="color:var(--c-ink)">لا يوجد موظفون بعد</b><br>أضف أول موظف ليُنشأ له حساب دخول.</p></div>@endunless</div></div>
    <div class="lst-foot"><span class="lst-foot__info" id="finfo"></span><span class="lst-foot__sp"></span><span class="lst-foot__note">{!! D::ic('info', 14) !!} الموظف الموقوف لا يستطيع الدخول ويبقى كشفه. «مدير النظام» لا تسري عليه قيود الصفحات.</span></div></section></div>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الصفوف</span>
  <span><kbd dir="ltr">Enter</kbd> فتح</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  <span><kbd dir="ltr">F5</kbd> تحديث</span>
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canCreate)<span><kbd dir="ltr">Alt+N</kbd> جديد</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
@include('v2.employees._common-js')
  var CREATE = @json($canCreate ? route('employees.create') : null), SHOW = @json($canShow);
  var S = { q: '', st: 'all', role: '', perm: '' }, dense = 'roomy', hid = [];
  var COLS = ['الرقم', 'الموظف', 'مساحات العمل', 'الدور', 'الصلاحيات', 'الأساسي (ر.س)', 'إجمالي الراتب (ر.س)', 'سلفة قائمة', 'الحالة'];
  var HK = 'lst.employees.hid';
  try { dense = localStorage.getItem('lst.dense') || 'roomy'; hid = JSON.parse(localStorage.getItem(HK) || '[]'); } catch (e) {}
  var rows = function () { return $$('#tb tr.lst-row:not([hidden])'); };
  var all = function () { return $$('#tb tr.lst-row'); };
  var sum = function (rs, k) { return rs.reduce(function (a, r) { return a + (+r.dataset[k] || 0); }, 0); };

  function apply() {
    var n = 0;
    all().forEach(function (r) {
      var ok = (S.st === 'all' || (S.st === 'on' ? r.dataset.active === '1' : r.dataset.active === '0')) && (!S.role || r.dataset.role === S.role) && (!S.perm || r.dataset.mode === S.perm) && (!S.q || r.dataset.q.indexOf(S.q) > -1);
      r.hidden = !ok; if (ok) n++;
    });
    var nf = (S.role ? 1 : 0) + (S.perm ? 1 : 0) + (S.q ? 1 : 0);
    $('#fn').textContent = nf; $('#fn').hidden = !nf;
    $$('#tabs .lst-tab').forEach(function (b) { var on = b.dataset.v === S.st; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', String(on)); });
    var rs = rows(), act = rs.filter(function (r) { return r.dataset.active === '1'; });
    var g = $('#grid'), st = $('#state');
    if (g) g.hidden = !rs.length;
    if (!rs.length && all().length) {
      st.hidden = false;
      st.innerHTML = '<div class="ui-state ui-state--empty"><span class="ui-state__icon">@php echo D::ic('search', 28, 1.6); @endphp</span><p class="ui-state__text">لا يوجد موظفون يطابقون التصفية الحالية.</p><button type="button" class="ui-btn ui-btn--soft" id="rst2">إعادة ضبط التصفية</button></div>';
      $('#rst2').addEventListener('click', reset);
    } else if (all().length) { st.hidden = true; st.innerHTML = ''; }
    $('#tf').innerHTML = rs.length ? '<tr><td colspan="5">إجمالي الرواتب الشهرية للنشطين (' + act.length + ')</td><td class="is-end mono">' + fmt(sum(act, 'base')) + '</td><td class="is-end mono">' + fmt(sum(act, 'total')) + '</td><td class="is-end mono">' + fmt(sum(rs, 'adv')) + '</td><td colspan="2"></td></tr>' : '';
    $('#finfo').innerHTML = rs.length + ' من ' + all().length + ' موظف · الصفحة <span class="mono">1</span>';
    paintTable();
    if (list) list.repaint(false);
  }
  function reset() { S.q = ''; S.role = ''; S.perm = ''; S.st = 'all'; $('#f-q').value = ''; $('#f-role').value = ''; $('#f-perm').value = ''; ['#f-role', '#f-perm'].forEach(function (s) { $(s).dispatchEvent(new Event('change')); }); apply(); }

  /* ---- الكثافة + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll');
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { [].slice.call(r.cells).forEach(function (c, i) { c.classList.toggle('tt-hide', hid.indexOf(i) > -1 && c.colSpan === 1 && i < COLS.length); }); });
  }
  $('#ttbar .tt-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem(HK, JSON.stringify(hid)); } catch (x) {} paintTable(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tt-cols')) cm.hidden = true; });

  /* ---- تصدير المعروض (CSV) ---- */
  $('#expBtn').addEventListener('click', function () {
    var out = [COLS];
    rows().forEach(function (r) { out.push([].slice.call(r.cells).slice(0, COLS.length).map(function (c) { return c.innerText.replace(/\s+/g, ' ').trim(); })); });
    var csv = '\ufeff' + out.map(function (l) { return l.map(function (v) { return '"' + v.replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'employees.csv'; a.click();
    appToast('صُدّر ' + rows().length + ' صفًا');
  });

  /* ---- التصفية ---- */
  $$('#tabs .lst-tab').forEach(function (b) { b.addEventListener('click', function () { S.st = b.dataset.v; apply(); }); });
  $('#f-q').addEventListener('input', function (e) { S.q = e.target.value.trim(); apply(); });
  $('#f-role').addEventListener('change', function (e) { S.role = e.target.value; apply(); });
  $('#f-perm').addEventListener('change', function (e) { S.perm = e.target.value; apply(); });
  $('#rst').addEventListener('click', reset);
  function openF(open) { $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open)); }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });

  /* ---- فتح/تعديل/جديد ---- */
  var list;
  function cur() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  function editRow(r) { if (r && r.dataset.edit) location.href = r.dataset.edit; }
  $('#tb').addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr && !e.target.closest('a')) openRow(tr); });
  list = GkList.init({ scroll: '#scroll', rows: '#tb tr.lst-row:not([hidden])', modal: dlgOpen, onOpen: openRow });
  GkNav.init({ root: '#page', modal: dlgOpen, arrow: function (e, el) { return !!el.closest('#scroll') && el.id === 'scroll'; } });

  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    var mod = e.ctrlKey || e.metaKey, t = e.target;
    if (mod && e.shiftKey && e.code === 'KeyF') return;
    if ((mod && !e.shiftKey && e.code === 'KeyF') || (!mod && !e.altKey && e.key === '/' && !typing(t))) { e.preventDefault(); openF(true); $('#f-q').focus(); $('#f-q').select(); return; }
    if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); return; }
    if (((e.altKey && !mod && e.code === 'KeyN') || e.key === 'Insert') && CREATE) { e.preventDefault(); location.href = CREATE; return; }
    if (e.code === 'F3' && !mod) { e.preventDefault(); editRow(cur()); return; }
    if (e.key === 'Enter' && !mod && !typing(t) && !(t.matches && t.matches('button,a,summary'))) { e.preventDefault(); openRow(cur()); return; }
    if (e.key === 'Escape' && !mod) {
      if (typing(t) && t.id === 'f-q' && t.value) { e.preventDefault(); t.value = ''; S.q = ''; apply(); return; }
      if (S.q || S.role || S.perm || S.st !== 'all') { e.preventDefault(); reset(); }
    }
  });

  apply();
  if (!document.activeElement || document.activeElement === document.body) { try { sc.focus({ preventScroll: true }); } catch (e) {} }
});
</script>
@endpush
