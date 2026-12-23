@extends('v2.layouts.gk')
{{-- V2 · قائمة الدخل. المتغيرات: $data $from $to --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $neg = fn ($n) => '('.number_format((float) $n, 2).')';
    $lines = [
        ['sec', 'نتائج النشاط'],
        ['row', 'الإيرادات', 'revenue', '+', 'revenue'],
        ['row', '(-) تكلفة الإيرادات', 'cost_of_sales', '-', 'cost_of_sales'],
        ['sub', 'مجمل الدخل', 'gross_profit'],
        ['row', '(-) مصروفات النشاط', 'activity_expenses', '-', 'activity_expenses'],
        ['row', '(-) المصاريف العمومية والإدارية', 'administrative_expenses', '-', 'administrative_expenses'],
        ['sub', 'مجموع المصاريف التشغيلية', 'expenses', '-'],
        ['sub', 'صافي الدخل من النشاط', 'operating_profit'],
        ['sec', 'بنود أخرى'],
        ['row', '(+) إيرادات أخرى', 'other_income', '+', 'other_income'],
        ['row', '(-) مصروفات أخرى', 'other_expense', '-', 'other_expense'],
        ['row', '(-) التكاليف التمويلية', 'finance_costs', '-', 'finance_costs'],
        ['sub', 'صافي الدخل قبل الزكاة', 'profit_before_zakat'],
        ['row', '(-) مخصص الزكاة', 'zakat', '-', 'zakat'],
        ['tot', 'صافي دخل السنة', 'net_profit'],
    ];
    $pos = $data['net_profit'] >= 0;
@endphp
@include('v2.accounting.reports._rcss')
@section('title', 'قائمة الدخل')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'قائمة الدخل', 'rtools' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bAll">عرض كل التفاصيل</button><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.income-statement.print', array_filter(['from' => $from, 'to' => $to]))).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <form class="rp-card rp-flt" method="GET" action="{{ route('accounting.reports.income-statement') }}">
    <div><label for="f-from">من تاريخ</label><input class="rp-in mono rp-date" id="f-from" name="from" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $from) }}"></div>
    <div><label for="f-to">إلى تاريخ</label><input class="rp-in mono rp-date" id="f-to" name="to" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $to) }}"></div>
    <button type="submit" class="ui-btn ui-btn--primary">تحديث</button>
    @if ($from || $to)<a class="ui-btn ui-btn--plain" href="{{ route('accounting.reports.income-statement') }}">إعادة التعيين</a>@endif
  </form>
  <div class="rp-kpis">
    <div class="rp-kpi"><small>الإيرادات</small><b class="mono">{{ $fmt($data['revenue']) }}</b></div>
    <div class="rp-kpi"><small>مجمل الدخل</small><b class="mono">{{ $fmt($data['gross_profit']) }}</b></div>
    <div class="rp-kpi"><small>صافي الدخل من النشاط</small><b class="mono">{{ $fmt($data['operating_profit']) }}</b></div>
    <div class="rp-kpi {{ $pos ? 'ok' : 'bad' }}"><small>صافي الربح</small><b class="mono">{{ $fmt($data['net_profit']) }}</b></div>
  </div>
  <section class="rp-card rp-scroll" style="max-width:920px;width:100%">
    <table class="rp-t" id="grid">
      <thead><tr><th>البند</th><th class="e" style="width:170px">المبلغ (ر.س)</th></tr></thead>
      <tbody>
        @foreach ($lines as $i => $l)
          @if ($l[0] === 'sec')<tr class="sec"><td colspan="2">{{ $l[1] }}</td></tr>
          @elseif ($l[0] === 'row')
            @if ($l[2] === 'other_expense' && abs($data['other_expense']) <= 0.001) @continue @endif
            @php $det = $data['details'][$l[4]] ?? collect(); @endphp
            <tr><td style="padding-inline-start:20px">@if ($det->isNotEmpty())<button type="button" class="tg" data-det="d{{ $i }}" data-open="0">◂</button>@else<span style="display:inline-block;width:18px"></span>@endif{{ $l[1] }}</td><td class="e mono">{{ $l[3] === '-' ? $neg($data[$l[2]]) : $fmt($data[$l[2]]) }}</td></tr>
            @foreach ($det as $row)<tr data-of="d{{ $i }}" hidden><td style="padding-inline-start:52px" class="dim"><span class="mono">{{ $row['account']->code }}</span> · {{ $row['account']->name_ar }}</td><td class="e mono dim">{{ $fmt($row['balance']) }}</td></tr>@endforeach
          @elseif ($l[0] === 'sub')<tr class="g"><td>{{ $l[1] }}</td><td class="e mono">{{ ($l[3] ?? '') === '-' ? $neg($data[$l[2]]) : $fmt($data[$l[2]]) }}</td></tr>
          @else<tr class="sec"><td style="font-size:14px">{{ $l[1] }}</td><td class="e mono" style="font-size:14px;color:{{ $pos ? '#16856b' : '#c4293a' }}">{{ $fmt($data[$l[2]]) }}</td></tr>
          @endif
        @endforeach
      </tbody>
    </table>
  </section>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection
@include('v2.accounting.reports._rscripts')
