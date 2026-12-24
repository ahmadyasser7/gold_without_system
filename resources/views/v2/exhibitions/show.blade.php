@extends('v2.layouts.gk')
{{-- V2 · لوحة المعرض. المتغيرات: $exhibition $summary $recentSales $recentExpenses $cashBox $cashBoxBalance $cashBoxFormData --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $st = ['draft' => ['إعداد', 'wait'], 'active' => ['نشط', 'done'], 'closed' => ['مُقفل', 'alert'], 'archived' => ['مؤرشف', 'wait']][$exhibition->status];
    $open = in_array($exhibition->status, ['draft', 'active'], true);
    $cbOn = $cashBox && $cashBox->is_active;
    $can = fn ($r) => current_employee_can_route($r);
    $e = $exhibition;
@endphp
@include('v2.accounting.reports._rcss')
@include('v2.partials._xf')
@push('head')<style>.gk-root .ex-tabs{display:flex;gap:6px;flex-wrap:wrap;max-width:980px;width:100%;margin-inline:auto}.gk-root .ex-links{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:8px}.gk-root .ex-l{display:block;border:1px solid var(--c-line);border-radius:4px;padding:8px 12px;background:#fff;color:inherit;text-decoration:none;font-size:13px;text-align:start;cursor:pointer;font-family:inherit}.gk-root .ex-l:hover{border-color:#8fb3d9;background:#f6faff}.gk-root .ex-l b{display:block}.gk-root .ex-l small{color:#667;font-size:12px}.gk-root .ex-row{display:flex;justify-content:space-between;gap:12px;padding:5px 2px;border-top:1px solid #eef0f4;font-size:13px;color:inherit;text-decoration:none}.gk-root .rp-kpis{max-width:980px;margin-inline:auto;width:100%}.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,560px);max-height:92vh;display:flex;flex-direction:column;box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .vd .b{padding:12px 16px;overflow:auto}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}</style>@endpush
@section('title', $e->name)
@section('gk_bar')
@php ob_start(); @endphp
@if ($e->status === 'draft' && $can('exhibitions.activate'))<form method="POST" action="{{ route('exhibitions.activate', $e) }}" id="fAct" style="display:inline">@csrf @method('PATCH')<button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b">تفعيل المعرض</button></form>@endif
@if ($open && $can('exhibitions.update'))<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" href="{{ route('exhibitions.edit', $e) }}">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>@endif
@if ($open && $can('exhibitions.closing.store'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.closing.create', $e) }}">إقفال المعرض</a>@endif
@if ($e->closingReport)<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.closing-report', $e) }}">تقرير التسوية</a>@endif
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.index') }}">القائمة <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$e->name]], 'note' => $e->code.' · '.$st[0], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  <div class="xf-card" style="padding:8px 14px;display:flex;gap:6px 24px;flex-wrap:wrap;font-size:13px">
    <span><span class="ui-chip ui-chip--{{ $st[1] }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $st[0] }}</span></span><span>الكود: <b class="mono">{{ $e->code }}</b></span>
    @if ($e->city)<span>{{ $e->city }}{{ $e->location ? ' — '.$e->location : '' }}</span>@endif
    <span class="mono">{{ $e->start_date->format('Y/m/d') }} – {{ $e->end_date->format('Y/m/d') }}</span><span>{{ $e->relativeStatusLabel() }}</span>
  </div>
  <div class="ex-tabs" id="tabs">
    @foreach (['overview' => 'نظرة عامة', 'products' => 'قطع المعرض', 'sales' => 'المبيعات', 'expenses' => 'المصاريف', 'cash' => 'الصندوق', 'letters' => 'الخطابات'] as $k => $l)<button type="button" class="ui-btn {{ $k === 'overview' ? 'ui-btn--primary' : 'ui-btn--soft' }} fsa-act lst-b" data-tab="{{ $k }}">{{ $l }}</button>@endforeach
  </div>

  <div data-pan="overview" style="display:contents">
    <div class="rp-kpis">
      <div class="rp-kpi"><small>إجمالي القطع</small><b class="mono">{{ number_format($summary['products_total']) }}</b></div>
      <div class="rp-kpi"><small>متوفرة</small><b class="mono">{{ number_format($summary['products_available']) }}</b></div>
      <div class="rp-kpi"><small>الكمية المتبقية</small><b class="mono">{{ number_format($summary['products_remaining_qty']) }}</b></div>
      <div class="rp-kpi"><small>عدد المبيعات</small><b class="mono">{{ number_format($summary['sales_count']) }}</b></div>
      <div class="rp-kpi"><small>إجمالي المبيعات</small><b class="mono">{{ $fmt($summary['sales_total']) }}</b></div>
      <div class="rp-kpi ok"><small>صافي بعد المصاريف</small><b class="mono">{{ $fmt($summary['net_after_expenses']) }}</b></div>
    </div>
    <div class="xf-card" style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
      <div><h2>آخر المبيعات <a style="font-weight:400;font-size:12px" href="{{ route('exhibitions.sales.index', $e) }}">عرض الكل</a></h2>
        @forelse ($recentSales as $s)<a class="ex-row" href="{{ route('exhibition-sales.show', $s) }}"><span class="mono">{{ $s->sale_no }}</span><span>{{ $s->partyName() }}</span><b class="mono">{{ $fmt($s->total) }}</b></a>@empty<p class="xf-h">لا توجد مبيعات بعد.</p>@endforelse</div>
      <div><h2>آخر المصاريف <a style="font-weight:400;font-size:12px" href="{{ route('exhibitions.expenses.index', $e) }}">عرض الكل</a></h2>
        @forelse ($recentExpenses as $x)<a class="ex-row" href="{{ route('exhibitions.expenses.show', [$e, $x]) }}"><span>{{ $x->categoryLabel() }}</span><span class="mono">{{ $x->expense_date->format('Y/m/d') }}</span><b class="mono">{{ $fmt($x->total()) }}</b></a>@empty<p class="xf-h">لا توجد مصاريف بعد.</p>@endforelse</div>
    </div>
  </div>

  <div data-pan="products" hidden class="xf-card"><div class="ex-links">
    <button type="button" class="ex-l" id="bVoucher"><b>سند جديد</b><small>نقل قبل المعرض أو جرد بعد المعرض</small></button>
    <button type="button" class="ex-l" id="bReturn"><b>سند مرتجع جديد</b><small>للمخزون أو للمورد</small></button>
    <a class="ex-l" href="{{ route('exhibitions.vouchers.index', $e) }}"><b>المنتجات والسندات</b><small>كل السندات المحفوظة وقطع المعرض</small></a>
    <a class="ex-l" href="{{ route('exhibitions.products.index', $e) }}"><b>عرض كل قطع المعرض</b><small>كل القطع بحالتها</small></a>
    <a class="ex-l" href="{{ route('exhibitions.pricing.index', $e) }}"><b>تسعير جماعي</b><small>تعديل أسعار مجموعة قطع دفعة واحدة</small></a>
  </div></div>
  <div data-pan="sales" hidden class="xf-card"><div class="ex-links">
    <a class="ex-l" href="{{ route('exhibitions.sales.create', $e) }}"><b>بيع بالمعرض</b><small>ترحيل فوري</small></a>
    <a class="ex-l" href="{{ route('exhibitions.sales.index', $e) }}"><b>مبيعات المعرض</b><small>قائمة الفواتير</small></a>
    <a class="ex-l" href="{{ route('exhibitions.bulk-returns.index', $e) }}"><b>المرتجعات الجماعية</b><small>إرجاع قطع من المعرض</small></a>
  </div></div>
  <div data-pan="expenses" hidden class="xf-card"><div class="ex-links"><a class="ex-l" href="{{ route('exhibitions.expenses.index', $e) }}"><b>مصاريف المعرض</b><small>فندق، طيران، جناح…</small></a></div></div>
  <div data-pan="cash" hidden class="xf-card">
    @if (! $cashBox)
      <p class="xf-h"><b>لا يوجد صندوق نقدية مستقل لهذا المعرض.</b> فعّله من تعديل المعرض لتسجيل مبيعات ومصاريف نقدية بصندوق منفصل.</p>
      @if ($open)<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.edit', $e) }}">تفعيل صندوق نقدية</a>@endif
    @else
      <p class="xf-h">رصيد <b>تشغيلي</b> محسوب من مبيعات ومصاريف وسندات صندوق المعرض.</p>
      <div class="rp-kpis" style="max-width:none"><div class="rp-kpi"><small>الرصيد التشغيلي — {{ $cashBox->name }}</small><b class="mono">{{ $fmt($cashBoxBalance) }}</b></div><div class="rp-kpi"><small>الرصيد الافتتاحي</small><b class="mono">{{ $fmt($cashBox->opening_balance) }}</b></div><div class="rp-kpi"><small>الحالة</small><b>{{ $cashBox->is_active ? 'نشط' : 'مُعطَّل (سُوّي وأُقفل)' }}</b></div></div>
      @if ($cbOn)<div class="ex-links" style="margin-top:8px"><button type="button" class="ex-l" data-cv="receipt"><b>قبض يدوي</b><small>مبلغ مُستلم بصندوق المعرض</small></button><button type="button" class="ex-l" data-cv="payment"><b>صرف يدوي</b><small>مبلغ مدفوع من صندوق المعرض</small></button></div>@endif
    @endif
  </div>
  <div data-pan="letters" hidden class="xf-card"><div class="ex-links">
    <a class="ex-l" href="{{ route('exhibitions.letters.create', $e) }}"><b>إنشاء خطاب جديد</b><small>جمارك أو مباحث — خروج أو رجوع</small></a>
    <a class="ex-l" href="{{ route('exhibitions.letters.index', $e) }}"><b>كل الخطابات</b><small>عرض وطباعة السابقة</small></a>
  </div></div>
</div>

<div class="vd" id="dlgV" hidden><form onsubmit="return false"><h3>سند جديد</h3><div class="b ex-links" style="grid-template-columns:1fr 1fr">
  <div><p class="xf-h"><b>قبل المعرض</b> — نقل القطع للمعرض</p><a class="ex-l" href="{{ route('exhibitions.vouchers.transfer.create', [$e, 'source' => 'inventory']) }}"><b>من المخزون</b><small>قطع المخزون الرئيسي</small></a><a class="ex-l" style="margin-top:6px" href="{{ route('exhibitions.vouchers.transfer.create', [$e, 'source' => 'external']) }}"><b>قطع خارجية</b><small>يدوي أو Excel</small></a></div>
  <div><p class="xf-h"><b>بعد المعرض</b> — جرد المتبقي</p><a class="ex-l" href="{{ route('exhibitions.vouchers.stocktake.create', [$e, 'source' => 'inventory']) }}"><b>من المخزون</b><small>الموجودة بالمعرض</small></a><a class="ex-l" style="margin-top:6px" href="{{ route('exhibitions.vouchers.stocktake.create', [$e, 'source' => 'external']) }}"><b>قطع خارجية</b><small>الموجودة بالمعرض</small></a></div>
</div><div class="a"><button class="ui-btn ui-btn--plain" type="button" data-x>إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
<div class="vd" id="dlgR" hidden><form onsubmit="return false"><h3>سند مرتجع جديد</h3><div class="b ex-links" style="grid-template-columns:1fr 1fr">
  <a class="ex-l" href="{{ route('exhibitions.vouchers.return.create', [$e, 'source' => 'inventory']) }}"><b>إلى المخزون</b><small>قطع المخزون ترجع للمخزون الرئيسي</small></a>
  <a class="ex-l" href="{{ route('exhibitions.vouchers.return.create', [$e, 'source' => 'external']) }}"><b>إلى المورد</b><small>القطع الخارجية ترجع لمالكها</small></a>
</div><div class="a"><button class="ui-btn ui-btn--plain" type="button" data-x>إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>

@if ($cbOn)
@foreach (['receipt' => ['قبض يدوي', 'accounting.receipt-vouchers.store', 'payer'], 'payment' => ['صرف يدوي', 'accounting.payment-vouchers.store', 'payee']] as $k => [$t, $r, $p])
<div class="vd" id="dlgC-{{ $k }}" hidden><form method="POST" action="{{ route($r) }}">@csrf
  <input type="hidden" name="return_to_exhibition_id" value="{{ $e->id }}"><input type="hidden" name="cash_account_id" value="{{ $cashBox->id }}">
  <h3>{{ $t }} — {{ $cashBox->name }}</h3>
  <div class="b xf-g">
    <div class="xf-f"><label>التاريخ <b>*</b></label><input type="text" class="xd" name="voucher_date" value="{{ now()->format('Y/m/d') }}" required inputmode="numeric"></div>
    <div class="xf-f"><label>المبلغ <b>*</b></label><input type="text" class="xn" name="amount" required inputmode="decimal" placeholder="0.00"></div>
    <div class="xf-f"><label>{{ $k === 'receipt' ? 'الدافع' : 'المستفيد' }} <b>*</b></label><select name="{{ $p }}_type" data-pt><option value="customer">عميل</option><option value="supplier">مورد</option><option value="employee">موظف</option><option value="other">أخرى</option></select></div>
    <div class="xf-f"><label>الطرف</label>
      <select name="customer_id" data-pp="customer"><option value="">—</option>@foreach ($cashBoxFormData['customers'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
      <select name="supplier_id" data-pp="supplier" hidden><option value="">—</option>@foreach ($cashBoxFormData['suppliers'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
      <select name="employee_id" data-pp="employee" hidden><option value="">—</option>@foreach ($cashBoxFormData['employees'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
      <input type="text" name="{{ $p }}_name" data-pp="other" hidden placeholder="الاسم"></div>
    <div class="xf-f"><label>الحساب المقابل (إلزامي لـ «أخرى»)</label><select name="counter_account_id"><option value="">تلقائي</option>@foreach ($cashBoxFormData['accounts'] as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name_ar }}</option>@endforeach</select></div>
    <div class="xf-f"><label>طريقة السداد</label><select name="method"><option value="cash">نقدًا</option><option value="transfer">تحويل</option><option value="card">شبكة</option></select></div>
    <div class="xf-f"><label>المرجع</label><input type="text" name="reference"></div>
    <div class="xf-f full"><label>ملاحظات</label><textarea name="notes"></textarea></div>
  </div>
  <div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ وترحيل</button><button class="ui-btn ui-btn--plain" type="button" data-x>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
</form></div>
@endforeach
@endif
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> القائمة</span>@if ($open)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif @endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3800); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  function tab(k) { $$('[data-tab]').forEach(function (b) { b.classList.toggle('ui-btn--primary', b.dataset.tab === k); b.classList.toggle('ui-btn--soft', b.dataset.tab !== k); }); $$('[data-pan]').forEach(function (p) { p.hidden = p.dataset.pan !== k; }); try { history.replaceState(null, '', '#' + k); } catch (e) {} }
  $$('[data-tab]').forEach(function (b) { b.addEventListener('click', function () { tab(b.dataset.tab); }); });
  var h = location.hash.slice(1); if (h && $('[data-pan="' + h + '"]')) tab(h);
  $$('[data-x]').forEach(function (b) { b.addEventListener('click', function () { b.closest('.vd').hidden = true; }); });
  function show(id) { var d = $(id); if (d) d.hidden = false; }
  if ($('#bVoucher')) $('#bVoucher').addEventListener('click', function () { show('#dlgV'); }); if ($('#bReturn')) $('#bReturn').addEventListener('click', function () { show('#dlgR'); });
  $$('[data-cv]').forEach(function (b) { b.addEventListener('click', function () { show('#dlgC-' + b.dataset.cv); }); });
  $$('select[data-pt]').forEach(function (s) { function t() { var f = s.closest('form'); f.querySelectorAll('[data-pp]').forEach(function (x) { x.hidden = x.dataset.pp !== s.value; if (x.hidden) x.value = ''; }); } s.addEventListener('change', t); t(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { var o = $$('.vd').filter(function (d) { return !d.hidden; }); if (o.length) { o.forEach(function (d) { d.hidden = true; }); return; } location.href = $('#bBack').href; }
    else if (e.key === 'F3' && $('#bEdit')) { e.preventDefault(); location.href = $('#bEdit').href; }
  });
});
</script>
@endpush
