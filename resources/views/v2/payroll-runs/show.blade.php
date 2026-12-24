@extends('v2.layouts.gk')
{{-- V2 · مسيّر رواتب. $payrollRun --}}
@include('v2.partials._xf')
@php
    $pr = $payrollRun; $draft = $pr->status === 'draft'; $L = $pr->lines;
    $tG = $L->sum('gross_amount'); $tS = $L->sum('gosi_employee_amount'); $tA = $L->sum('advance_deduction'); $tL = $L->sum('late_penalty_deduction'); $tO = $L->sum('other_deduction'); $tN = $L->sum('net_amount');
    $neg = $L->contains(fn ($l) => (float) $l->net_amount < 0);
    $n2 = fn ($v) => number_format((float) $v, 2);
@endphp
@section('title', 'مسيّر رواتب '.$pr->period_start->format('Y-m-d'))
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('payroll-runs.index') }}">المسيرات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('payroll-runs.print', $pr) }}">طباعة</a>
@if ($draft)
<span class="dv-sep" aria-hidden="true"></span>
<form method="POST" action="{{ route('payroll-runs.destroy', $pr) }}" data-confirm="حذف هذا المسيّر نهائيًا؟" style="display:inline">@csrf @method('DELETE')<button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">حذف المسيّر</button></form>
<button type="submit" form="payrollLinesForm" class="ui-btn ui-btn--soft fsa-act lst-b">حفظ التعديلات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
<form method="POST" action="{{ route('payroll-runs.post', $pr) }}" data-confirm="اعتماد وترحيل هذا المسيّر؟ هذا الإجراء نهائي." style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">اعتماد وترحيل</button></form>
@endif
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الموظفون', 'secUrl' => route('employees.index'), 'crumbs' => [['مسيرات الرواتب', route('payroll-runs.index')], [$pr->period_start->format('Y/m/d').' — '.$pr->period_end->format('Y/m/d')]], 'note' => $draft ? 'مسودة' : 'مُرحّل', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if (session('error'))<div class="xf-err">{{ session('error') }}</div>@endif
  <p class="xf-h">{{ $draft ? 'مسودة — راجع الخصومات (سلف، غرامات تأخير، أخرى) قبل الاعتماد والترحيل. حفظ التعديلات أولًا ثم الاعتماد.' : 'مُرحّل بتاريخ '.optional($pr->posted_at)->format('Y-m-d H:i').' بواسطة '.($pr->postedBy->name ?? '—') }}</p>
  <section class="xf-card"><div class="xf-g" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
    @foreach ([['إجمالي الرواتب والبدلات والعمولات', $n2($tG), ''], ['إجمالي التأمينات', $n2($tS), ''], ['إجمالي خصم السلف', $n2($tA), 'data-total-advances'], ['إجمالي غرامات التأخير', $n2($tL), 'data-total-late'], ['إجمالي الخصومات الأخرى', $n2($tO), 'data-total-other'], ['صافي المستحق للموظفين', $n2($tN), 'data-total-net']] as [$l, $v, $a])
      <div><div class="xf-h">{{ $l }}</div><b class="mono" style="font-size:16px" {!! $a !!}>{{ $v }}</b></div>@endforeach</div></section>
  <div class="xf-err" data-neg @if (! $neg) hidden @endif>تنبيه: يوجد موظف صافيه سالب — لن يُقبل الحفظ ولا الترحيل حتى تُصحَّح الخصومات.</div>
  <form id="payrollLinesForm" method="POST" action="{{ route('payroll-runs.update', $pr) }}" style="display:contents">@csrf @method('PUT')
    <section class="xf-card"><h2>سطور الرواتب ({{ $L->count() }} موظف)</h2><div style="overflow:auto">
      <table class="xf-t" style="min-width:1000px"><thead><tr><th>الرمز</th><th>الموظف</th><th>الراتب الأساسي</th><th>البدلات</th><th>العمولة</th><th>الإجمالي</th><th>التأمينات</th><th>خصم سلفة</th><th>غرامات تأخير</th><th>خصومات أخرى</th><th>الصافي</th></tr></thead><tbody>
      @foreach ($L as $line) @php $al = $line->housing_allowance + $line->transport_allowance + $line->meal_allowance + $line->phone_allowance; @endphp
        <tr data-line data-gross="{{ $line->gross_amount }}" data-gosi="{{ $line->gosi_employee_amount }}" data-advance="{{ $line->advance_deduction }}" data-late="{{ $line->late_penalty_deduction }}" data-other="{{ $line->other_deduction }}">
          <td class="mono" dir="ltr">{{ $line->employee->employee_code ?: '—' }}</td><td>{{ $line->employee->name }}</td><td>{{ $n2($line->base_salary) }}</td><td>{{ $n2($al) }}</td><td>{{ $n2($line->commission_amount) }}</td><td>{{ $n2($line->gross_amount) }}</td><td>{{ $n2($line->gosi_employee_amount) }}</td>
          @foreach (['advance_deduction' => 'advance', 'late_penalty_deduction' => 'late', 'other_deduction' => 'other'] as $col => $k)
            <td>@if ($draft)<input type="text" class="xn" inputmode="decimal" data-in="{{ $k }}" name="{{ $col }}[{{ $line->id }}]" value="{{ old($col.'.'.$line->id, $line->$col) }}" style="width:90px">@else{{ $n2($line->$col) }}@endif</td>@endforeach
          <td data-net class="mono"><b>{{ $n2($line->net_amount) }}</b></td></tr>
      @endforeach</tbody></table></div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> رجوع</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  var rows = [].slice.call(document.querySelectorAll('[data-line]')), warn = document.querySelector('[data-neg]');
  function num(v) { return parseFloat(String(v == null ? '' : v).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; }).replace(/,/g, '')) || 0; }
  function fmt(v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function recalc() { var s = { net: 0, advance: 0, late: 0, other: 0 }, any = false;
    rows.forEach(function (r) { var v = {}; ['advance', 'late', 'other'].forEach(function (k) { var i = r.querySelector('[data-in="' + k + '"]'); v[k] = i ? num(i.value) : num(r.dataset[k]); s[k] += v[k]; });
      var net = Math.round((num(r.dataset.gross) - num(r.dataset.gosi) - v.advance - v.late - v.other) * 100) / 100, c = r.querySelector('[data-net]'); c.innerHTML = '<b>' + fmt(net) + '</b>'; c.style.color = net < 0 ? '#b91c1c' : ''; if (net < 0) any = true; s.net += net; });
    document.querySelector('[data-total-net]').textContent = fmt(s.net); document.querySelector('[data-total-advances]').textContent = fmt(s.advance); document.querySelector('[data-total-late]').textContent = fmt(s.late); document.querySelector('[data-total-other]').textContent = fmt(s.other); warn.hidden = !any; }
  document.querySelectorAll('[data-in]').forEach(function (i) { i.addEventListener('input', recalc); });
  var f = document.getElementById('payrollLinesForm');
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && f && document.querySelector('[data-in]')) { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; });
});
</script>
@endpush
