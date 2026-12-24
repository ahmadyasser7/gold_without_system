@extends('v2.layouts.gk')
{{-- V2 · السلف. $advancesAccountId $employees $employee $from $to $vouchers? $balance? $summary? $cashAccounts --}}
@php
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مُرحّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    ob_start(); @endphp
@if ($advancesAccountId)<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew">إضافة سلفة <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
@php
    $acts = ob_get_clean();
    $dt = fn ($v) => str_replace('-', '/', (string) $v);
    $emps = ['' => 'كل الموظفين'] + $employees->pluck('name', 'id')->all();
    if ($employee) {
        $cols = [['l' => 'التاريخ'], ['l' => 'رقم السند'], ['l' => 'المرجع', 'grow' => 1], ['l' => 'المبلغ', 'e' => 1], ['l' => 'الحالة']];
        $rows = $vouchers->map(function ($v) use ($stl) { [$sl, $sc] = $stl[$v->status] ?? [$v->status, 'neutral']; return ['cells' => [$dt($v->voucher_date), '<span class="mono">'.e($v->voucher_no).'</span>', e($v->reference ?: '—'), number_format($v->amount, 2), '<span class="ui-chip ui-chip--'.$sc.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($sl).'</span>']]; })->all();
        $note = $employee->label().' — الرصيد المستحق حاليًا '.number_format($balance, 2).' ر.س';
        $count = $vouchers->count(); $cl = 'سند'; $et = 'لا توجد سلف لهذا الموظف بهذي الفترة'; $eh = '';
    } else {
        $cols = [['l' => 'الموظف', 'grow' => 1], ['l' => 'عدد السلف', 'e' => 1], ['l' => 'إجمالي الممنوح (مُرحّل)', 'e' => 1], ['l' => 'الرصيد المستحق', 'e' => 1], ['l' => 'التفاصيل']];
        $rows = collect($summary)->map(fn ($r) => ['url' => route('employees.advances', ['employee_id' => $r['employee']->id]), 'cells' => [e($r['employee']->name), (string) $r['count'], number_format($r['total_given'], 2), number_format($r['balance'], 2), '<a href="'.route('employee-statement', ['employee_id' => $r['employee']->id]).'">كشف الحساب</a>']])->all();
        $note = 'الرصيد المستحق يشمل كل الحركة المرحّلة بغض النظر عن فلتر التاريخ';
        $count = count($rows); $cl = 'موظف'; $et = 'لا توجد سلف مسجّلة بعد'; $eh = 'تُسجَّل السلفة من سندات الصرف باختيار «سلفة» كنوع الدفعة.';
    }
@endphp
@php ob_start(); @endphp
@if ($advancesAccountId)
@include('v2.partials._xf')
<div id="dlgAd" style="position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:none;place-items:center"><form method="POST" action="{{ route('accounting.payment-vouchers.store') }}" style="background:#fff;border-radius:6px;width:min(94%,480px);box-shadow:0 12px 40px rgba(0,0,0,.2)">@csrf
  <input type="hidden" name="payee_type" value="employee"><input type="hidden" name="employee_payment_type" value="advance"><input type="hidden" name="counter_account_id" value="{{ $advancesAccountId }}"><input type="hidden" name="method" value="cash">
  <h3 style="margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px">إضافة سلفة</h3>
  <div class="xf-g" style="padding:12px 16px;grid-template-columns:1fr 1fr">
    <div class="xf-f"><label>الموظف <b>*</b></label><select name="employee_id" required><option value="">اختر الموظف…</option>@foreach ($employees as $e)<option value="{{ $e->id }}" @selected(($employee->id ?? null) == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
    <div class="xf-f"><label>المبلغ <b>*</b></label><input type="text" class="xn" inputmode="decimal" name="amount" required></div>
    <div class="xf-f"><label>الصندوق <b>*</b></label><select name="cash_account_id" required><option value="">اختر…</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}">{{ $ca->name }}</option>@endforeach</select></div>
    <div class="xf-f"><label>التاريخ <b>*</b></label><input type="text" class="xd" name="voucher_date" required inputmode="numeric" value="{{ now()->format('Y/m/d') }}"></div>
    <div class="xf-f" style="grid-column:1/-1"><label>ملاحظة</label><input type="text" name="notes"></div>
    <p class="xf-h" style="grid-column:1/-1">يُحفظ كمسودة سند صرف — راجعه ورحّله من «سندات الصرف».</p></div>
  <div style="display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)"><button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ</button><button type="button" class="ui-btn ui-btn--plain fsa-act lst-b" id="adX">إلغاء</button></div></form></div>
<script>document.addEventListener('DOMContentLoaded',function(){var D=document.getElementById('dlgAd');function o(){D.style.display='grid'}function c(){D.style.display='none'}document.getElementById('bNew').addEventListener('click',function(e){e.preventDefault();o()});document.getElementById('adX').addEventListener('click',c);D.addEventListener('click',function(e){if(e.target===D)c()});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&D.style.display==='grid'){e.stopImmediatePropagation();c()}},true)});</script>
@endif
@php $extra = ob_get_clean(); @endphp
@include('v2.partials._list', ['sec' => 'الموظفون', 'secUrl' => route('employees.index'), 'title' => 'السلف', 'crumbs' => [['السلف']], 'acts' => $acts, 'count' => $count, 'countLabel' => $cl, 'note' => $note,
    'filters' => [['t' => 'select', 'name' => 'employee_id', 'v' => $employee->id ?? '', 'opts' => $emps], ['t' => 'date', 'l' => 'من', 'name' => 'from', 'v' => $dt($from)], ['t' => 'date', 'l' => 'إلى', 'name' => 'to', 'v' => $dt($to)]],
    'cols' => $cols, 'rows' => $rows, 'emptyTitle' => $et, 'emptyHint' => $eh, 'extra' => $extra])
