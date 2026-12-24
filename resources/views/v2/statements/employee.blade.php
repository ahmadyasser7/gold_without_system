@extends('v2.layouts.gk')
{{-- V2 · كشف حساب موظف. $statements [employee, entries, openingBalance] $from $to $all --}}
@include('v2.partials._xf')
@php $dt = fn ($v) => str_replace('-', '/', (string) $v); $q = array_filter(['from' => $from, 'to' => $to, 'all' => $all ? 1 : null, 'employee_id' => $statements->pluck('employee.id')->all() ?: null]); @endphp
@section('title', 'كشف حساب موظف')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('dashboard') }}">الرئيسية <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($statements->isNotEmpty())
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('employee-statement.print', $q) }}">طباعة</a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('employee-statement.export', $q) }}">Excel</a>
@endif
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الموظفون', 'secUrl' => route('employees.index'), 'crumbs' => [['كشف حساب موظف']], 'acts' => $acts])
@endsection
@section('gk_main')
@push('head')<style>.gk-root .it-pop{position:absolute;z-index:20;background:#fff;border:1px solid #c9d2e0;border-radius:4px;box-shadow:0 8px 24px rgba(0,0,0,.15);max-height:240px;overflow:auto;min-width:300px}.gk-root .it-pop button{display:flex;width:100%;justify-content:space-between;gap:8px;padding:5px 10px;border:0;background:none;font:inherit;font-size:13px;cursor:pointer;text-align:start}.gk-root .it-pop button:hover{background:#f0f6ff}.gk-root .it-chip{display:inline-flex;gap:6px;align-items:center;border:1px solid #c9d2e0;border-radius:12px;padding:2px 8px;margin:2px;background:#f6f9ff;font-size:12.5px;cursor:pointer}</style>@endpush
<div class="cmp-sub xf-page" id="page">
  <form method="GET" action="{{ route('employee-statement') }}" style="display:contents">
    <section class="xf-card"><h2>بحث كشف الحساب</h2><div class="xf-g">
      <div class="xf-f full" style="position:relative"><label>الموظفون <label class="xf-ck" style="display:inline-flex;margin-inline-start:12px"><input type="checkbox" name="all" value="1" id="all" @checked($all)> كشف كامل لجميع الموظفين</label></label>
        <div id="pbody"><input type="search" id="psr" autocomplete="off" placeholder="اكتب الرمز أو رقم ID أو اسم الموظف…"><div class="it-pop" id="ppop" hidden></div>
          <div id="pins">@foreach ($statements as $s)<input type="hidden" name="employee_id[]" value="{{ $s['employee']->id }}">@endforeach</div>
          <div id="pchips">@foreach ($statements as $s)<span class="it-chip" data-id="{{ $s['employee']->id }}">{{ $s['employee']->name }} ×</span>@endforeach</div></div></div>
      <div class="xf-f"><label>من تاريخ</label><input type="text" class="xd" name="from" inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ $dt($from) }}"></div>
      <div class="xf-f"><label>إلى تاريخ</label><input type="text" class="xd" name="to" inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ $dt($to) }}"></div></div>
      <div style="display:flex;gap:8px;margin-top:8px"><button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">تطبيق</button>@if ($statements->isNotEmpty() || $from || $to || $all)<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('employee-statement') }}">إعادة تعيين</a>@endif</div></section>
  </form>
  @if ($all)<p class="xf-h">كشف كامل — <b>{{ $statements->count() }}</b> موظف له حركة مسجّلة</p>@endif
  @if ($statements->isNotEmpty())<p class="xf-h"><b>قراءة الكشف:</b> السلفة المصروفة للموظف تظهر في المدين، وما يسدده أو يُخصم من راتبه يظهر في الدائن، والرصيد الموجب هو المستحق على الموظف.</p>@endif
  @forelse ($statements as $st) @php $emp = $st['employee']; $en = $st['entries']; $ob = $st['openingBalance']; $td = $en->sum('debit'); $tc = $en->sum('credit'); $cb = $ob + $td - $tc; $run = $ob; @endphp
    <section class="xf-card"><h2>{{ $emp->label() }} <span class="xf-h">{{ $from && $to ? 'الفترة من '.$from.' إلى '.$to : ($from ? 'من '.$from : ($to ? 'حتى '.$to : 'كل الحركات المسجّلة')) }}</span></h2>
      <p class="xf-h">مدين <b>{{ number_format($td, 2) }}</b> — دائن <b>{{ number_format($tc, 2) }}</b> — الرصيد <b>{{ number_format($cb, 2) }}</b></p>
      <div style="overflow:auto"><table class="xf-t"><thead><tr><th>التاريخ</th><th>المرجع</th><th>النوع</th><th>مدين</th><th>دائن</th><th>الرصيد</th><th>ملاحظة</th></tr></thead><tbody>
      @if ($from)<tr><td colspan="5">رصيد مُرحّل من فترة سابقة</td><td>{{ number_format($ob, 2) }}</td><td></td></tr>@endif
      @forelse ($en as $r) @php $d = (float) $r['debit']; $c = (float) $r['credit']; $run += $d - $c; @endphp
        <tr><td class="mono">{{ $r['date'] }}</td><td class="mono">{{ $r['ref_no'] }}</td><td>{{ $r['type'] }}</td><td>{{ $d > 0 ? number_format($d, 2) : '—' }}</td><td>{{ $c > 0 ? number_format($c, 2) : '—' }}</td><td>{{ number_format($run, 2) }}</td><td>{{ $r['note'] ?? '—' }}</td></tr>
      @empty<tr><td colspan="7" class="xf-h">لا توجد حركات مالية بهذي الفترة.</td></tr>@endforelse</tbody>
      @if ($en->isNotEmpty())<tfoot><tr><td colspan="3"><b>الإجمالي / الرصيد الختامي</b></td><td><b>{{ number_format($td, 2) }}</b></td><td><b>{{ number_format($tc, 2) }}</b></td><td><b>{{ number_format($cb, 2) }}</b></td><td></td></tr></tfoot>@endif</table></div></section>
  @empty
    <section class="xf-card"><h2>{{ $all ? 'لا يوجد أي موظف له حركة مالية مسجّلة بعد' : 'اختر موظفًا واحدًا أو أكثر لعرض كشوفات حساباتهم' }}</h2><p class="xf-h">{{ $all ? 'سيظهر هنا كشف كامل لكل موظف فور تسجيل أول حركة مُرحّلة له.' : 'استخدم مربع البحث، أو فعّل «كشف كامل لجميع الموظفين»، وحدّد الفترة إذا لزم.' }}</p></section>
  @endforelse
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> رجوع</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, url = @json(route('employees.search')), t;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function tog() { $('#pbody').hidden = $('#all').checked; } $('#all').addEventListener('change', tog); tog();
  function bind(ch) { ch.addEventListener('click', function () { var i = $('#pins input[value="' + ch.dataset.id + '"]'); if (i) i.remove(); ch.remove(); }); }
  document.querySelectorAll('#pchips .it-chip').forEach(bind);
  $('#psr').addEventListener('input', function () { clearTimeout(t); var q = this.value.trim(), pop = $('#ppop'); if (!q) { pop.hidden = true; return; } t = setTimeout(function () {
    fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (l) { pop.innerHTML = ''; (l || []).slice(0, 12).forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<span>' + esc(x.name || x.label) + '</span><span class="mono">' + esc(x.employee_code || x.number || '') + '</span>';
      b.onclick = function () { pop.hidden = true; $('#psr').value = ''; if ($('#pins input[value="' + x.id + '"]')) return; var i = document.createElement('input'); i.type = 'hidden'; i.name = 'employee_id[]'; i.value = x.id; $('#pins').appendChild(i); var c = document.createElement('span'); c.className = 'it-chip'; c.dataset.id = x.id; c.innerHTML = esc(x.name || x.label) + ' ×'; bind(c); $('#pchips').appendChild(c); };
      pop.appendChild(b); }); if (!pop.children.length) pop.innerHTML = '<div class="xf-h" style="padding:8px">لا نتائج</div>'; pop.hidden = false; }); }, 250); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = $('#bBack').href; });
});
</script>
@endpush
