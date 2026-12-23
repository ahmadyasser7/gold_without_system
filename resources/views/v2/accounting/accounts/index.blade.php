{{-- V2 · شجرة الحسابات — منقولة من التصميم docs/design-proposals/accounting/chart/A-1-chart-frame.html
     تُقدَّم تلقائيًا لمستخدمي V2 عبر V2ViewFinder. المتغيرات: $isEmpty $groupAccounts $stats $filters $visibleIds $childrenByParent $accountNetBalances $accountTotals $ledgerTotals --}}
@extends('v2.layouts.gk')

@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $canStore = current_employee_can_route('accounting.accounts.store');
    $canUpdate = current_employee_can_route('accounting.accounts.update');
    $canDestroy = current_employee_can_route('accounting.accounts.destroy');
    $types = \App\Models\AccountingAccount::TYPES;
    // تبويبات الفئات: كل نوع يظهر بجذوره
    $all = $childrenByParent->flatten(1);
    $typeCounts = $all->filter(fn ($a) => isset($visibleIds[$a->id]))->groupBy('account_type')->map->count();
    $rows = [];
    $walk = function ($account) use (&$walk, &$rows, $childrenByParent, $visibleIds) {
        $rows[] = $account;
        foreach ($childrenByParent->get($account->id, collect()) as $child) {
            if (isset($visibleIds[$child->id])) {
                $walk($child);
            }
        }
    };
    foreach ($childrenByParent->get(0, collect()) as $root) {
        if (isset($visibleIds[$root->id])) {
            $walk($root);
        }
    }
    $balanced = abs($ledgerTotals['debit'] - $ledgerTotals['credit']) < 0.01;
@endphp

@push('head')
<style>
.gk-root .ac{flex:1 1 0;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .ac-tabs{display:flex;gap:8px;align-items:center;padding:8px 10px 0;flex-wrap:wrap}.gk-root .ac-tabs .sp{flex:1}
.gk-root .ac-seg{display:inline-flex}.gk-root .ac-seg button{border:1px solid var(--c-line);margin-inline-start:-1px;background:#fff;padding:3px 12px;font:inherit;font-size:12.5px;cursor:pointer;color:var(--c-muted)}.gk-root .ac-seg button.on{background:#0b7285;color:#fff;border-color:#0b7285}.gk-root .ac-seg b{margin-inline-start:4px}
.gk-root .ac-card{margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;min-height:0;overflow:auto;display:flex;flex-direction:column}
.gk-root .ac-card table{width:100%;border-collapse:collapse}.gk-root .ac-card th,.gk-root .ac-card td{white-space:nowrap}.gk-root .ac-card td.w,.gk-root .ac-card th.w{width:100%;white-space:normal}
.gk-root .ac-card tr.cur td{background:#d9e8ff!important}.gk-root .ac-card tr.g td{background:#f1f6f8;font-weight:600}.gk-root .ac-card tr.g1 td{background:#e7f0f3;font-weight:700}
.gk-root .ac-card tbody tr{cursor:default}.gk-root .ac-code{font-family:'IBM Plex Mono',monospace;font-weight:600;color:#0b7285}
.gk-root .ac-tg{display:inline-grid;place-items:center;width:18px;height:18px;border:1px solid #c9d2e0;border-radius:3px;background:#fff;font-size:11px;cursor:pointer;margin-inline-end:6px;line-height:1}
.gk-root .ac-card td{height:27px}.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .ac-bar{display:inline-block;width:100px;height:7px;background:#e7ecf3;border-radius:3px;vertical-align:middle;margin-inline-start:6px;overflow:hidden}.gk-root .ac-bar i{display:block;height:100%;background:#0b7285}
.gk-root .ac-foot{display:flex;gap:14px;align-items:center;padding:6px 14px;background:#eef1f5;border:1px solid var(--c-line);border-top:0;margin:0 10px;font-size:12.5px}.gk-root .ac-foot .sp{flex:1}
.gk-root .ac-info{margin:8px 10px;background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #0b7285;padding:7px 12px;font-size:12.5px;min-height:34px}
.gk-root .ac-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px}.gk-root .c-ok{background:#e7f6ee;color:#1b7a43}.gk-root .c-w{background:#fff3e0;color:#b54708}.gk-root .c-b{background:#fdecee;color:#c4293a}.gk-root .c-n{background:#eef1f5;color:#556}.gk-root .c-i{background:#e8efff;color:#1d4ed8}
.gk-root .ac-flt{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:8px;align-items:end;padding:8px 10px 0}.gk-root .ac-flt label{display:block;font-size:12px;color:var(--c-muted);margin-bottom:2px}.gk-root .ac-flt input,.gk-root .ac-flt select{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff}
.gk-root .ac-dlg{position:fixed;inset:0;z-index:70;background:var(--c-scrim,rgba(0,0,0,.35));display:grid;place-items:center}.gk-root .ac-dlg[hidden]{display:none}.gk-root .ac-dlg>form{background:#fff;border-radius:6px;width:min(92%,520px);box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .ac-dlg h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .ac-dlg .b{padding:12px 16px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}.gk-root .ac-dlg .b label{display:block;font-size:12.5px;margin-bottom:3px}.gk-root .ac-dlg .b input[type=text],.gk-root .ac-dlg .b select{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px}.gk-root .ac-dlg .b .full{grid-column:1/-1}.gk-root .ac-dlg .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root .ac{max-height:100%}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', 'شجرة الحسابات')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('accounting.accounts.index') }}" class="cmp-bar__page" aria-current="page">شجرة الحسابات</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">شجرة الحسابات</span> <span class="lst-count"><b class="mono" id="cnt">{{ $stats['total'] }}</b>حساب</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if (! $isEmpty)
            <a class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bSt" href="#" aria-disabled="true">كشف حساب</a>
            @if ($canStore)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bSub" title="حساب فرعي تحت الحساب المحدد">حساب فرعي</button>@endif
            @if ($canUpdate)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit" title="تعديل الحساب المحدد">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
            @if ($canDestroy)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bDel" title="حذف الحساب المحدد">حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
            @if ($canStore)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>حساب جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
          @endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac">
@if ($isEmpty)
  <div class="ac-card" style="align-items:center;justify-content:center;text-align:center;padding:40px">
    <p><b>شجرة الحسابات فارغة</b><br><span class="lst-dim">يمكنك البدء بالقالب الافتراضي المُعدّ لمحل مجوهرات.</span></p>
    @if ($canStore)
      <form method="POST" action="{{ route('accounting.accounts.initialize') }}">@csrf<button type="submit" class="ui-btn ui-btn--primary">تهيئة الشجرة الافتراضية</button></form>
    @endif
  </div>
@else
  <div class="ac-tabs">
    <span class="ac-seg" id="seg">
      <button type="button" data-t="all" class="on">الكل<b>{{ $stats['total'] }}</b></button>
      @foreach (array_keys($types) as $t)
        @if ($typeCounts[$t] ?? 0)<button type="button" data-t="{{ $t }}">{{ $types[$t] }}<b>{{ $typeCounts[$t] }}</b></button>@endif
      @endforeach
    </span>
    <button class="ui-btn ui-btn--soft ui-btn--sm" id="bFlt" type="button">تصفية ▾</button>
    <span class="sp"></span>
    <button class="ui-btn ui-btn--soft ui-btn--sm" id="bCol" type="button">طيّ الكل</button>
    <button class="ui-btn ui-btn--soft ui-btn--sm" id="bExp" type="button">فتح الكل</button>
    <button class="ui-btn ui-btn--soft ui-btn--sm" id="bZero" type="button">إخفاء الأرصدة الصفرية</button>
  </div>
  <form class="ac-flt" id="flt" method="GET" action="{{ route('accounting.accounts.index') }}" @if (! $hasFilters) hidden @endif>
    <div><label for="f-q">بحث</label><input id="f-q" name="q" value="{{ $filters['q'] }}" placeholder="الرمز أو اسم الحساب" autocomplete="off"></div>
    <div><label for="f-type">النوع</label><select id="f-type" name="type"><option value="">الكل</option>@foreach ($types as $k => $l)<option value="{{ $k }}"@selected($filters['type'] === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label for="f-act">الحالة</label><select id="f-act" name="active"><option value="">الكل</option><option value="1"@selected($filters['active'] === '1')>نشط</option><option value="0"@selected($filters['active'] === '0')>متوقف</option></select></div>
    <div><button type="submit" class="ui-btn ui-btn--primary">تطبيق</button> <a class="ui-btn ui-btn--plain" href="{{ route('accounting.accounts.index') }}">إعادة التعيين</a></div>
  </form>
  <div class="ac-card">
    <table class="ui-table lst-grid" id="t">
      <thead><tr><th>الرمز</th><th class="w">اسم الحساب</th><th>النوع</th><th>الطبيعة</th><th>نسبة من المجموعة</th><th class="is-end">الرصيد (ر.س)</th></tr></thead>
      <tbody id="tb">
      @foreach ($rows as $a)
        @php
            $tot = $accountTotals[$a->id] ?? 0;
            $parentTot = $a->parent_id ? ($accountTotals[$a->parent_id] ?? 0) : $tot;
            $pc = $parentTot ? min(100, abs($tot / $parentTot * 100)) : 0;
            $hasKids = $childrenByParent->get($a->id, collect())->contains(fn ($c) => isset($visibleIds[$c->id]));
            $d = max(0, $a->level - 1);
            $canDel = ! $a->is_system && $childrenByParent->get($a->id, collect())->isEmpty();
        @endphp
        <tr class="{{ $a->is_group ? ($d === 0 ? 'g1' : 'g') : '' }}" data-id="{{ $a->id }}" data-code="{{ $a->code }}" data-parent="{{ $a->parent_id ?: 0 }}" data-level="{{ $a->level }}" data-type="{{ $a->account_type }}" data-name="{{ $a->name_ar }}" data-bal="{{ $tot }}"
            data-group="{{ $a->is_group ? 1 : 0 }}" data-system="{{ $a->is_system ? 1 : 0 }}" data-active="{{ $a->is_active ? 1 : 0 }}" data-manual="{{ $a->allow_manual_entries ? 1 : 0 }}" data-del="{{ $canDel ? 1 : 0 }}" data-typel="{{ $a->typeLabel() }}"
            data-delmsg="{{ abs($accountNetBalances[$a->id] ?? 0) < 0.01 ? 'هل تريد حذف الحساب «'.$a->name_ar.'»؟' : 'تنبيه: رصيد الحساب «'.$a->name_ar.'» غير صفري! حذفه يحذف كل سطوره من القيود المرتبطة وهذا يكسر توازنها. متأكد؟' }}">
          <td style="padding-inline-start:{{ 8 + $d * 18 }}px">@if ($hasKids)<span class="ac-tg" data-tg="{{ $a->id }}">−</span>@else<span style="display:inline-block;width:24px;text-align:center;color:#b5c0cf">•</span>@endif<span class="ac-code">{{ $a->code }}</span></td>
          <td class="w">{{ $a->name_ar }}@if ($a->is_system) <span class="ac-chip c-n">نظامي</span>@endif @if (! $a->is_active)<span class="ac-chip c-b">متوقف</span>@endif</td>
          <td>{{ $a->typeLabel() }}</td>
          <td>{{ $a->normal_balance === 'debit' ? 'مدين' : 'دائن' }}</td>
          <td>{{ round($pc) }}% <span class="ac-bar"><i style="width:{{ $pc }}%"></i></span></td>
          <td class="is-end mono">@if (abs($tot) < 0.005)<span class="lst-dim">0.00</span>@else{{ $fmt($tot) }}@endif</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <div class="ac-foot" style="background:#fff;font-weight:600"><span id="fc">{{ count($rows) }} من {{ $stats['total'] }} حساب · الصفحة 1</span></div>
  <div class="ac-foot" style="margin-top:0"><span class="sp"></span>
    <span class="ac-chip {{ $balanced ? 'c-ok' : 'c-b' }}" id="balchip">{{ $balanced ? 'متوازنة' : 'غير متوازنة' }}</span>
    <span>مدين <b class="mono" id="fd">{{ $fmt($ledgerTotals['debit']) }}</b></span><span>دائن <b class="mono" id="fcr">{{ $fmt($ledgerTotals['credit']) }}</b></span></div>
  <div class="ac-info" id="info"><b>اختر حسابًا من الشجرة</b><br><span class="lst-dim">يظهر هنا رصيده ونوعه وإجراءاته.</span></div>
@endif
</div></div>

{{-- نافذة الإضافة/التعديل --}}
<div class="ac-dlg" id="dlgAdd" hidden>
  <form method="POST" action="{{ route('accounting.accounts.store') }}" id="fAdd">@csrf
    <h3 id="addT">حساب جديد</h3>
    <div class="b">
      <div class="full"><label>الحساب الأب (اختياري)</label><select name="parent_id" id="a-parent"><option value="">— بدون (حساب رئيسي) —</option>@foreach ($groupAccounts as $g)<option value="{{ $g->id }}" data-type="{{ $g->account_type }}" data-nb="{{ $g->normal_balance }}">{{ $g->code }} · {{ $g->name_ar }}</option>@endforeach</select></div>
      <div><label>الرمز</label><input type="text" name="code" id="a-code" value="{{ old('code') }}" required></div>
      <div><label>اسم الحساب <b style="color:#c4293a">*</b></label><input type="text" name="name_ar" value="{{ old('name_ar') }}" required></div>
      <div id="a-typew"><label>النوع</label><select name="account_type" id="a-type">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
      <div><label>الطبيعة</label><select name="normal_balance" id="a-nb"><option value="debit">مدين</option><option value="credit">دائن</option></select></div>
      <div class="full"><label><input type="checkbox" name="is_group" value="1" id="a-grp" style="width:auto;height:auto"> حساب مجموعة (لا تُقيَّد عليه قيود)</label></div>
      <div class="full"><label><input type="checkbox" name="allow_manual_entries" value="1" id="a-man" checked style="width:auto;height:auto"> يقبل قيودًا يدوية</label></div>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ</button><button class="ui-btn ui-btn--plain" type="button" data-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
<div class="ac-dlg" id="dlgEdit" hidden>
  <form method="POST" action="#" id="fEdit">@csrf @method('PUT')
    <h3>تعديل حساب <span class="ac-code" id="e-code"></span></h3>
    <div class="b">
      <div class="full"><label>اسم الحساب <b style="color:#c4293a">*</b></label><input type="text" name="name_ar" id="e-name" required></div>
      <div class="full" id="e-opts"><label><input type="checkbox" name="is_active" value="1" id="e-act" style="width:auto;height:auto"> فعّال</label><br><label><input type="checkbox" name="allow_manual_entries" value="1" id="e-man" style="width:auto;height:auto"> يقبل قيودًا يدوية</label></div>
      <div class="full lst-dim" id="e-sys" hidden>حساب نظامي: يُسمح بتعديل الاسم فقط لأنه مرتبط بترحيل الفواتير والسندات.</div>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ</button><button class="ui-btn ui-btn--plain" type="button" data-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
<form method="POST" id="fDel" action="#" hidden>@csrf @method('DELETE')</form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الحسابات</span>
  <span><kbd dir="ltr">Enter</kbd> طيّ/فتح الفرع</span>
  @if ($canStore)<span><kbd dir="ltr">Ins</kbd> حساب جديد</span>@endif
  @if ($canUpdate)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canDestroy)<span><kbd dir="ltr">Del</kbd> حذف</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif
  var tb = $('#tb'); if (!tb) return;
  var UPD = @json(url('/accounting/accounts')), NEXT = @json(route('accounting.accounts.next-code'));
  var rows = $$('#tb tr'), closed = {}, tab = 'all', hideZero = false, cur = null;
  var byId = {}; rows.forEach(function (r) { byId[r.dataset.id] = r; });
  function hiddenByAncestor(r) { var p = r.dataset.parent; while (p && p !== '0') { if (closed[p]) return true; p = byId[p] ? byId[p].dataset.parent : '0'; } return false; }
  function render() {
    var shown = 0;
    rows.forEach(function (r) {
      var show = !hiddenByAncestor(r) && (tab === 'all' || r.dataset.type === tab) && !(hideZero && Math.abs(+r.dataset.bal) < 0.005);
      r.hidden = !show; if (show) shown++;
      var tg = $('.ac-tg', r); if (tg) tg.textContent = closed[r.dataset.id] ? '+' : '−';
    });
    $$('#seg button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === tab); });
    $('#fc').textContent = shown + ' من ' + rows.length + ' حساب · الصفحة 1';
  }
  function select(r) {
    rows.forEach(function (x) { x.classList.remove('cur'); }); cur = r; if (!r) return; r.classList.add('cur'); r.scrollIntoView({ block: 'nearest' });
    var d = r.dataset, g = d.group === '1';
    $('#info').innerHTML = '<b>' + d.code + ' · ' + d.name.replace(/</g, '&lt;') + '</b> <span class="ac-chip c-n">' + d.typel + '</span> <span class="lst-dim">· الرصيد</span> <b class="mono">' + fmt(d.bal) + '</b> ' + (g ? '<span class="lst-dim">· حساب مجموعة (لا تُقيَّد عليه قيود)</span>' : '') + (d.system === '1' ? '<br><span class="lst-dim">حساب نظامي: يُعدَّل اسمه فقط ولا يُحذف</span>' : '');
    ['#bSt', '#bSub', '#bEdit', '#bDel'].forEach(function (q) { var b = $(q); if (b) { b.classList.remove('lst-dis'); b.removeAttribute('aria-disabled'); } });
    var st = $('#bSt'); if (st) st.href = @json(route('accounting.reports.general-ledger')) + '?account_id=' + d.id;
  }
  rows.forEach(function (r) { r.addEventListener('click', function (e) { var t = e.target.closest('[data-tg]'); if (t) { e.stopPropagation(); closed[t.dataset.tg] = !closed[t.dataset.tg]; render(); return; } select(r); }); });
  $('#bCol').addEventListener('click', function () { rows.forEach(function (r) { if ($('.ac-tg', r)) closed[r.dataset.id] = true; }); render(); });
  $('#bExp').addEventListener('click', function () { closed = {}; render(); });
  $('#bZero').addEventListener('click', function () { hideZero = !hideZero; this.textContent = hideZero ? 'إظهار الأرصدة الصفرية' : 'إخفاء الأرصدة الصفرية'; render(); });
  $$('#seg button').forEach(function (b) { b.addEventListener('click', function () { tab = b.dataset.t; render(); }); });
  $('#bFlt').addEventListener('click', function () { var f = $('#flt'); f.hidden = !f.hidden; if (!f.hidden) $('#f-q').focus(); });
  /* ---- النوافذ ---- */
  function open(id) { var d = $(id); d.hidden = false; var i = $('input[type=text]:not([readonly])', d); if (i) i.focus(); }
  function closeAll() { $$('.ac-dlg').forEach(function (d) { d.hidden = true; }); }
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', closeAll); });
  $$('.ac-dlg').forEach(function (d) { d.addEventListener('mousedown', function (e) { if (e.target === d) closeAll(); }); });
  var parentSel = $('#a-parent');
  function syncParent() {
    var o = parentSel.options[parentSel.selectedIndex], has = !!parentSel.value;
    $('#a-typew').hidden = has; $('#a-type').disabled = has;
    if (has) { $('#a-nb').value = o.dataset.nb; }
    fetch(NEXT + '?parent_id=' + encodeURIComponent(parentSel.value), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) { if (!$('#a-code').dataset.touched) $('#a-code').value = j.code || ''; }).catch(function () {});
  }
  $('#a-code').addEventListener('input', function () { this.dataset.touched = '1'; });
  parentSel.addEventListener('change', syncParent);
  $('#a-grp').addEventListener('change', function () { $('#a-man').disabled = this.checked; if (this.checked) $('#a-man').checked = false; });
  function newAcc(parent) {
    $('#fAdd').reset(); delete $('#a-code').dataset.touched; $('#a-man').disabled = false; $('#a-man').checked = true;
    $('#addT').textContent = parent ? 'حساب فرعي' : 'حساب جديد'; parentSel.value = parent ? String(parent) : ''; syncParent(); open('#dlgAdd');
  }
  function editAcc() {
    if (!cur) { GkUi.toast('اختر حسابًا أولًا', 1800); return; }
    var d = cur.dataset, sys = d.system === '1';
    $('#fEdit').action = UPD + '/' + d.id; $('#e-code').textContent = d.code; $('#e-name').value = d.name;
    $('#e-act').checked = d.active === '1'; $('#e-man').checked = d.manual === '1';
    $('#e-opts').hidden = sys; $('#e-sys').hidden = !sys; $('#e-man').disabled = d.group === '1'; open('#dlgEdit');
  }
  function delAcc() {
    if (!cur) { GkUi.toast('اختر حسابًا أولًا', 1800); return; }
    if (cur.dataset.del !== '1') { GkUi.toast('لا يمكن حذف هذا الحساب (نظامي أو له فروع)', 2600); return; }
    if (!window.confirm(cur.dataset.delmsg)) return;
    var f = $('#fDel'); f.action = UPD + '/' + cur.dataset.id; f.submit();
  }
  var bn = $('#bNew'); if (bn) bn.addEventListener('click', function () { newAcc(null); });
  var bs = $('#bSub'); if (bs) bs.addEventListener('click', function () {
    if (!cur) { GkUi.toast('اختر الحساب الأب أولًا', 1800); return; }
    if (cur.dataset.group !== '1') { GkUi.toast('الحساب الفرعي يُضاف تحت حساب مجموعة فقط', 2400); return; } newAcc(cur.dataset.id);
  });
  var be = $('#bEdit'); if (be) be.addEventListener('click', editAcc);
  var bd = $('#bDel'); if (bd) bd.addEventListener('click', delAcc);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeAll(); return; }
    var dlgOpen = $$('.ac-dlg').some(function (d) { return !d.hidden; }); if (dlgOpen) return;
    var t = e.target; if (t && t.matches && t.matches('input,textarea,select')) return;
    var vis = rows.filter(function (r) { return !r.hidden; }), i = vis.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(vis[Math.min(vis.length - 1, i + 1)]); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); select(vis[Math.max(0, i - 1)]); }
    else if (e.key === 'Enter' && cur && $('.ac-tg', cur)) { closed[cur.dataset.id] = !closed[cur.dataset.id]; render(); }
    else if (e.key === 'Insert' && bn) { e.preventDefault(); newAcc(null); }
    else if (e.key === 'F3' && be) { e.preventDefault(); editAcc(); }
    else if (e.key === 'Delete' && bd) { e.preventDefault(); delAcc(); }
  });
  if (!@json($hasFilters)) rows.forEach(function (r) { if ($(".ac-tg", r) && +r.dataset.level >= 3) closed[r.dataset.id] = true; });
  render();
});
</script>
@endpush
