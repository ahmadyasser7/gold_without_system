{{-- V2 · المستودعات (على نمط قائمة غيارك: جدول كثيف + لوحة تفاصيل الصف المحدد + نافذة إضافة/تعديل)
     تُقدَّم تلقائيًا لمستخدمي V2 عبر V2ViewFinder. المتغيرات: $warehouses $editingWarehouse $inventoryAccounts $revenueAccounts $costOfSalesAccounts $liabilityAccounts $depositAccounts --}}
@extends('v2.layouts.gk')

@php
    $canStore = current_employee_can_route('warehouses.store');
    $canUpdate = current_employee_can_route('warehouses.update');
    $canDestroy = current_employee_can_route('warehouses.destroy');
    $acc = fn ($c) => $c->map(fn ($a) => ['id' => $a->id, 'label' => $a->code.' — '.$a->name_ar])->values()->all();
    $opts = ['inv' => $acc($inventoryAccounts), 'rev' => $acc($revenueAccounts), 'cos' => $acc($costOfSalesAccounts), 'lia' => $acc($liabilityAccounts), 'dep' => $acc($depositAccounts)];
    $codeOf = collect([$inventoryAccounts, $revenueAccounts, $costOfSalesAccounts, $liabilityAccounts, $depositAccounts])->flatten(1)->mapWithKeys(fn ($a) => [$a->id => $a->code]);
    $fields = [
        'inventory_account_id' => ['حساب المخزون', 'inv', 'inventory'], 'revenue_account_id' => ['حساب الإيرادات', 'rev', 'inventory'],
        'cost_of_sales_account_id' => ['حساب تكلفة المبيعات', 'cos', 'inventory'], 'manufacturing_revenue_account_id' => ['حساب إيراد المصنعية', 'rev', 'inventory'],
        'offer_holding_account_id' => ['حساب مخزن سجل الأمانات (الحيازة)', 'inv', 'offer'], 'offer_cost_account_id' => ['حساب تكلفة بيع الأمانات', 'cos', 'offer'],
        'offer_revenue_account_id' => ['حساب إيراد مبيعات الأمانات', 'rev', 'offer'], 'offer_liability_customer_account_id' => ['حساب سندات الأمانات — مصدرها عميل', 'lia', 'offer'],
        'offer_liability_supplier_account_id' => ['حساب سندات الأمانات — مصدرها مورد', 'lia', 'offer'],
    ];
    $nameOf = collect([$inventoryAccounts, $revenueAccounts, $costOfSalesAccounts, $liabilityAccounts, $depositAccounts])->flatten(1)->mapWithKeys(fn ($a) => [$a->id => $a->name_ar]);
    $totalItems = $warehouses->sum('items_count');
    $rowsJson = $warehouses->map(fn ($w) => array_merge(['id' => $w->id, 'name' => $w->name, 'code' => $w->code, 'type' => $w->type, 'items' => $w->items_count, 'fixed' => $w->isFixedSalesWarehouse(), 'deposit_account_id' => $w->deposit_account_id], collect(array_keys($fields))->mapWithKeys(fn ($f) => [$f => $w->{$f}])->all()))->values();
@endphp

@push('head')
<style>
.gk-root .wh{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .wh-card{min-height:260px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;min-height:0;overflow:auto}
.gk-root .wh-card table{width:100%;border-collapse:collapse}.gk-root .wh-card th,.gk-root .wh-card td{white-space:nowrap}.gk-root .wh-card td.w,.gk-root .wh-card th.w{width:100%;white-space:normal}
.gk-root .wh-card td{height:27px}.gk-root .wh-card tbody tr{cursor:default}.gk-root .wh-card tr.cur td{background:#d9e8ff!important}
.gk-root .wh-code{font-family:'IBM Plex Mono',monospace;font-weight:700}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#e8eefc;color:#3556b0}.gk-root .wh-chip.o{background:#fff3e0;color:#b54708}
.gk-root .wh-foot{display:flex;gap:14px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px;font-size:12.5px}.gk-root .wh-foot .sp{flex:1}
.gk-root .wh-info{margin:8px 10px 10px;background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #5b3fc4;padding:7px 12px;font-size:12.5px;min-height:34px}
.gk-root .wh-info table{width:100%;border-collapse:collapse;margin-top:6px}.gk-root .wh-info th,.gk-root .wh-info td{text-align:start;padding:3px 8px;border-top:1px solid #eef0f4;font-size:12.5px}.gk-root .wh-info th{color:var(--c-muted);font-weight:600;background:#f7f8fa}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .wh-dlg{position:fixed;inset:0;z-index:70;background:var(--c-scrim,rgba(0,0,0,.35));display:grid;place-items:center}.gk-root .wh-dlg[hidden]{display:none}
.gk-root .wh-dlg>form{background:#fff;border-radius:6px;width:min(94%,640px);max-height:90vh;overflow:auto;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .wh-dlg h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px;color:#5b3fc4;background:#f3f0fc}
.gk-root .wh-dlg .b{padding:12px 16px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}.gk-root .wh-dlg .b label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .wh-dlg .b input[type=text],.gk-root .wh-dlg .b select{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px}
.gk-root .wh-dlg .b .full{grid-column:1/-1}.gk-root .wh-dlg .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
.gk-root .wh-seg{display:inline-flex}.gk-root .wh-seg label{border:1px solid var(--c-line);margin-inline-start:-1px;padding:3px 16px;cursor:pointer;color:var(--c-muted);margin-bottom:0}.gk-root .wh-seg input{display:none}.gk-root .wh-seg label.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', 'المستودعات')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    @if (! current_workspace_is_no_stock() && current_employee_can_route('items.index'))<a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>@endif
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('warehouses.index') }}" class="cmp-bar__page" aria-current="page">المستودعات</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">المستودعات</span> <span class="lst-count"><b class="mono">{{ $warehouses->count() }}</b>مستودع</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if (! current_workspace_is_no_stock() && current_employee_can_route('stocktakes.index'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('stocktakes.index') }}" title="جرد المستودعات">الجرد</a>@endif
          @if ($canUpdate)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit" title="تعديل المستودع المحدد">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canDestroy)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bDel" title="حذف المستودع المحدد">حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canStore)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>مستودع جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="wh-card">
    <table class="ui-table lst-grid" id="t">
      <thead><tr><th>الرمز</th><th class="w">اسم المستودع</th><th>النوع</th><th>الحسابات المرتبطة</th><th class="is-end">عدد القطع</th><th class="is-end">قيمة المخزون</th><th class="is-end">رصيد الدفاتر</th></tr></thead>
      <tbody id="tb">
      @forelse ($warehouses as $w)
        @php
            $links = $w->type === 'offer'
                ? [['حيازة', $w->offer_holding_account_id], ['تكلفة', $w->offer_cost_account_id], ['إيراد', $w->offer_revenue_account_id]]
                : [['مخزون', $w->inventory_account_id], ['إيراد', $w->revenue_account_id], ['تكلفة', $w->cost_of_sales_account_id]];
        @endphp
        <tr data-id="{{ $w->id }}">
          <td><span class="wh-code">{{ $w->code }}</span></td>
          <td class="w">{{ $w->name }}</td>
          <td><span class="wh-chip {{ $w->type === 'offer' ? 'o' : '' }}">{{ $w->type === 'offer' ? 'عرض / أمانة' : 'مخزون' }}</span></td>
          <td>@foreach ($links as [$l, $id])<span class="lst-dim">{{ $l }}</span> <b class="mono">{{ $id ? ($codeOf[$id] ?? '—') : '—' }}</b>&nbsp;&nbsp;@endforeach</td>
          <td class="is-end mono">{{ number_format($w->items_count) }}</td>
          <td class="is-end mono">{{ number_format($valuations[$w->id]["stock_value"] ?? 0, 2) }}</td>
          <td class="is-end mono">{{ ($valuations[$w->id]["ledger_balance"] ?? null) === null ? "—" : number_format($valuations[$w->id]["ledger_balance"], 2) }}</td>
        </tr>
      @empty
        <tr><td colspan="7" style="text-align:center;padding:40px" class="lst-dim">لا توجد مستودعات بعد.@if ($canStore) اضغط «مستودع جديد» لإضافة أول مستودع.@endif</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="wh-foot"><span>{{ $warehouses->count() }} مستودع · {{ $warehouses->where('type', 'inventory')->count() }} مخزون · {{ $warehouses->where('type', 'offer')->count() }} عرض</span><span class="sp"></span><span>إجمالي القطع <b class="mono">{{ number_format($totalItems) }}</b></span><span>قيمة المخزون <b class="mono">{{ number_format(collect($valuations)->sum("stock_value"), 2) }}</b></span><span>رصيد دفاتر المخزون <b class="mono">{{ number_format($warehouses->whereNotNull("inventory_account_id")->unique("inventory_account_id")->sum(fn ($w) => $valuations[$w->id]["ledger_balance"] ?? 0), 2) }}</b></span></div>
  <div class="wh-info" id="info"><b>اختر مستودعًا من القائمة</b><br><span class="lst-dim">تظهر هنا حساباته المحاسبية وإجراءاته.</span></div>
</div></div>

<div class="wh-dlg" id="dlg" hidden>
  <form method="POST" action="{{ route('warehouses.store') }}" id="fW" novalidate>@csrf
    <span id="mth"></span>
    <h3 id="dT">مستودع جديد</h3>
    <div class="b">
      <div><label>اسم المستودع <b style="color:#c4293a">*</b></label><input type="text" name="name" id="w-name" maxlength="100" required></div>
      <div><label>رمز المستودع <b style="color:#c4293a">*</b></label><input type="text" name="code" id="w-code" maxlength="10" placeholder="مثال: 01" dir="ltr" required></div>
      <div class="full"><label>نوع المستودع</label><span class="wh-seg" id="seg"><label class="on"><input type="radio" name="type" value="inventory" checked>مخزون (عادي)</label><label><input type="radio" name="type" value="offer">عرض / أمانة</label></span><span class="lst-dim" id="fixedNote" hidden> مستودع ثابت: لا يتغير اسمه أو رمزه أو نوعه.</span></div>
      @foreach ($fields as $name => [$label, $key, $grp])
        <div data-grp="{{ $grp }}"><label>{{ $label }}</label><select name="{{ $name }}" id="w-{{ $name }}"><option value="">— بدون —</option>@foreach ($opts[$key] as $o)<option value="{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</select></div>
      @endforeach
      <div class="full"><label>حساب العربون المُرحّل</label><select name="deposit_account_id" id="w-deposit_account_id"><option value="">— بدون —</option>@foreach ($opts['dep'] as $o)<option value="{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</select></div>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
<form method="POST" id="fDel" action="#" hidden>@csrf @method('DELETE')</form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين المستودعات</span>
  @if ($canStore)<span><kbd dir="ltr">Ins</kbd> مستودع جديد</span>@endif
  @if ($canUpdate)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canDestroy)<span><kbd dir="ltr">Del</kbd> حذف</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif
  var DATA = @json($rowsJson), BASE = @json(url('/warehouses')), FIELDS = @json(array_keys($fields)), LABELS = @json(collect($fields)->map(fn ($f) => $f[0])), CODES = @json($codeOf), NAMES = @json($nameOf), OLD = @json(old()), EDIT_ID = @json($editingWarehouse?->id), OLD_ID = @json(old('_wid'));
  var rows = $$('#tb tr[data-id]'), cur = null, byId = {}; DATA.forEach(function (d) { byId[d.id] = d; });
  function dat() { return cur ? byId[cur.dataset.id] : null; }
  function select(r) {
    rows.forEach(function (x) { x.classList.remove('cur'); }); cur = r; if (!r) return; r.classList.add('cur'); r.scrollIntoView({ block: 'nearest' });
    var d = dat(), offer = d.type === 'offer';
    var h = '<b>' + d.code + ' — ' + String(d.name).replace(/</g, '&lt;') + '</b> <span class="lst-dim">· ' + d.items + ' قطعة</span>' + (d.fixed ? ' <span class="lst-dim">· مستودع ثابت</span>' : '') + '<table><thead><tr><th>الدور</th><th>رمز الحساب</th><th>اسم الحساب</th></tr></thead><tbody>';
    FIELDS.forEach(function (f) { var grp = f.indexOf('offer_') === 0 ? 'offer' : 'inventory'; if ((offer ? 'offer' : 'inventory') !== grp) return; h += '<tr><td>' + LABELS[f] + '</td><td class="mono">' + (d[f] ? (CODES[d[f]] || d[f]) : '—') + '</td><td>' + (d[f] ? String(NAMES[d[f]] || '').replace(/</g, '&lt;') : '') + '</td></tr>'; });
    $('#info').innerHTML = h + '</tbody></table>';
    ['#bEdit', '#bDel'].forEach(function (q) { var b = $(q); if (b) { b.classList.remove('lst-dis'); b.removeAttribute('aria-disabled'); } });
  }
  rows.forEach(function (r) { r.addEventListener('click', function () { select(r); }); r.addEventListener('dblclick', function () { select(r); if (be) edit(); }); });
  /* ---- النافذة ---- */
  var dlg = $('#dlg'), form = $('#fW');
  function syncType() { var t = $('input[name=type]:checked', form).value; $$('#seg label').forEach(function (l) { l.classList.toggle('on', l.querySelector('input').checked); }); $$('[data-grp]', form).forEach(function (g) { g.hidden = g.dataset.grp !== t; }); }
  $$('input[name=type]', form).forEach(function (i) { i.addEventListener('change', syncType); });
  function fill(d, old) {
    function g(k) { return old && old[k] !== undefined && old[k] !== null ? old[k] : (d ? d[k] : ''); }
    $('#w-name').value = g('name') || ''; $('#w-code').value = g('code') || '';
    var tv = g('type') || 'inventory'; $$('input[name=type]', form).forEach(function (i) { i.checked = i.value === tv; });
    FIELDS.concat(['deposit_account_id']).forEach(function (f) { var s = $('#w-' + f); if (s) s.value = g(f) ? String(g(f)) : ''; });
    var fx = !!(d && d.fixed); ['#w-name', '#w-code'].forEach(function (q) { $(q).readOnly = fx; }); $$('input[name=type]', form).forEach(function (i) { i.disabled = fx; }); $('#fixedNote').hidden = !fx;
    syncType();
  }
  function open() { dlg.hidden = false; $('#w-name').focus(); }
  function close() { dlg.hidden = true; }
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', close); });
  dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) close(); });
  function add() { form.action = @json(route('warehouses.store')); $('#mth').innerHTML = ''; $('#dT').textContent = 'مستودع جديد'; fill(null, null); open(); }
  function edit(id, old) {
    var d = id ? byId[id] : dat(); if (!d) { GkUi.toast('اختر مستودعًا أولًا', 1800); return; }
    form.action = BASE + '/' + d.id; $('#mth').innerHTML = '<input type="hidden" name="_method" value="PUT"><input type="hidden" name="_wid" value="' + d.id + '">';
    $('#dT').textContent = 'تعديل مستودع — ' + d.code; fill(d, old); open();
  }
  function del() {
    var d = dat(); if (!d) { GkUi.toast('اختر مستودعًا أولًا', 1800); return; }
    if (d.fixed) { GkUi.toast('هذا المستودع ثابت ولا يمكن حذفه', 2600); return; }
    if (d.items > 0) { GkUi.toast('لا يمكن حذف مستودع فيه قطع مخزون', 2600); return; }
    GkUi.confirm('هل تريد حذف المستودع «' + d.name + '»؟', { title: 'حذف المستودع', tone: 'danger', ok: 'حذف' }).then(function (ok) { if (ok) { var f = $('#fDel'); f.action = BASE + '/' + d.id; f.submit(); } });
  }
  var bn = $('#bNew'), be = $('#bEdit'), bd = $('#bDel');
  if (bn) bn.addEventListener('click', add); if (be) be.addEventListener('click', function () { edit(); }); if (bd) bd.addEventListener('click', del);
  form.addEventListener('submit', function (e) { if (!$('#w-name').value.trim() || !$('#w-code').value.trim()) { e.preventDefault(); GkUi.toast('الاسم والرمز مطلوبان', 2400); } });
  document.addEventListener('keydown', function (e) {
    if (!dlg.hidden) { if (e.key === 'Escape') close(); else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); form.requestSubmit(); } return; }
    if (typeof GkUi !== 'undefined' && GkUi.dialogOpen()) return;
    var t = e.target; if (t && t.matches && t.matches('input,textarea,select')) return;
    var i = rows.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(rows[Math.min(rows.length - 1, i + 1)]); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); select(rows[Math.max(0, i - 1)]); }
    else if (e.key === 'Insert' && bn) { e.preventDefault(); add(); }
    else if (e.key === 'F3' && be) { e.preventDefault(); edit(); }
    else if (e.key === 'Delete' && bd) { e.preventDefault(); del(); }
  });
  if (OLD_ID && byId[OLD_ID]) { var rr = rows.filter(function (r) { return r.dataset.id == OLD_ID; })[0]; select(rr); edit(OLD_ID, OLD); }
  else if (@json($errors->any()) && !OLD_ID) { add(); fill(null, OLD); }
  else if (EDIT_ID && byId[EDIT_ID]) { select(rows.filter(function (r) { return r.dataset.id == EDIT_ID; })[0]); edit(EDIT_ID); }
});
</script>
@endpush
