@extends('v2.layouts.gk')
{{-- V2 · التدفقات النقدية. المتغيرات: $data $from $to --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $amt = fn ($n) => $n < 0 ? '('.number_format(abs($n), 2).')' : number_format($n, 2);
    $ok = abs($data['difference']) <= 0.01;
    $sections = [$data['operating'], $data['investing'], $data['financing']];
    $pos = $data['net_change'] >= 0;
@endphp
@include('v2.accounting.reports._rcss')
@section('title', 'التدفقات النقدية')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'التدفقات النقدية', 'rtools' => '<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.cash-flow.print', array_filter(['from' => $from, 'to' => $to]))).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <form class="rp-card rp-flt" method="GET" action="{{ route('accounting.reports.cash-flow') }}">
    <div><label for="f-from">من تاريخ</label><input class="rp-in mono rp-date" id="f-from" name="from" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $from) }}"></div>
    <div><label for="f-to">إلى تاريخ</label><input class="rp-in mono rp-date" id="f-to" name="to" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $to) }}"></div>
    <button type="submit" class="ui-btn ui-btn--primary">تحديث</button>
    @if ($from || $to)<a class="ui-btn ui-btn--plain" href="{{ route('accounting.reports.cash-flow') }}">إعادة التعيين</a>@endif
  </form>
  <div class="rp-kpis">
    <div class="rp-kpi"><small>رصيد أول المدة</small><b class="mono">{{ $fmt($data['opening_cash']) }}</b></div>
    <div class="rp-kpi {{ $pos ? 'ok' : 'bad' }}"><small>صافي التغيّر</small><b class="mono">{{ $fmt($data['net_change']) }}</b></div>
    <div class="rp-kpi"><small>رصيد آخر المدة (الفعلي)</small><b class="mono">{{ $fmt($data['closing_cash_actual']) }}</b></div>
  </div>
  @unless ($ok)<div class="rp-alert"><b>تنبيه:</b> فرق بين رصيد النقدية الفعلي والمحسوب من الحركات = {{ $fmt($data['difference']) }} — يحتاج مراجعة.</div>@endunless
  <section class="rp-card rp-scroll" style="max-width:920px;width:100%">
    <table class="rp-t" id="grid">
      <thead><tr><th>البند</th><th class="e" style="width:170px">المبلغ (ر.س)</th></tr></thead>
      <tbody>
        @foreach ($sections as $s)
          <tr class="sec"><td colspan="2">{{ $s['label'] }}</td></tr>
          @forelse ($s['rows'] as $r)<tr><td style="padding-inline-start:20px">{{ $r['label'] }}</td><td class="e mono" @if ($r['amount'] < 0) style="color:#c4293a" @endif>{{ $amt($r['amount']) }}</td></tr>
          @empty<tr><td colspan="2" class="dim" style="padding-inline-start:20px">لا توجد حركات نقدية بهذا القسم خلال الفترة.</td></tr>@endforelse
          <tr class="g"><td>صافي التدفق من {{ $s['label'] }}</td><td class="e mono">{{ $amt($s['total']) }}</td></tr>
        @endforeach
        <tr class="sec"><td style="font-size:14px">صافي التغيّر بالنقدية</td><td class="e mono" style="font-size:14px">{{ $amt($data['net_change']) }}</td></tr>
        <tr><td style="padding-inline-start:20px">(+) رصيد النقدية أول المدة</td><td class="e mono">{{ $fmt($data['opening_cash']) }}</td></tr>
      </tbody>
      <tfoot><tr><td>رصيد النقدية آخر المدة</td><td class="e mono">{{ $fmt($data['closing_cash_actual']) }}</td></tr></tfoot>
    </table>
  </section>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection
@include('v2.accounting.reports._rscripts')
