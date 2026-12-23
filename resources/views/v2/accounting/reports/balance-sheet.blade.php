@extends('v2.layouts.gk')
{{-- V2 · الميزانية العمومية. المتغيرات: $data $asOf --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $st = $data['statement'];
    $ok = abs($data['difference']) <= 0.01;
    $k = 0;
@endphp
@include('v2.accounting.reports._rcss')
@section('title', 'الميزانية العمومية')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'الميزانية العمومية', 'rnote' => 'كما بتاريخ '.str_replace('-', '/', $asOf), 'rtools' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bAll">عرض كل التفاصيل</button><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.balance-sheet.print', ['as_of' => $asOf])).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <form class="rp-card rp-flt" method="GET" action="{{ route('accounting.reports.balance-sheet') }}">
    <div><label for="f-as">كما بتاريخ</label><input class="rp-in mono rp-date" id="f-as" name="as_of" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', $asOf) }}"></div>
    <button type="submit" class="ui-btn ui-btn--primary">تحديث</button>
  </form>
  <div class="rp-kpis">
    <div class="rp-kpi"><small>إجمالي الموجودات</small><b class="mono">{{ $fmt($st['assets_total']) }}</b></div>
    <div class="rp-kpi"><small>المطلوبات + حقوق الملكية</small><b class="mono">{{ $fmt($st['liabilities_and_equity_total']) }}</b></div>
    <div class="rp-kpi {{ $ok ? 'ok' : 'bad' }}"><small>الفرق</small><b class="mono">{{ $fmt($data['difference']) }}</b></div>
  </div>
  @unless ($ok)<div class="rp-alert"><b>تنبيه:</b> فرق بين الأصول والالتزامات + حقوق الملكية = {{ $fmt($data['difference']) }} — يحتاج مراجعة قيود الفترة.</div>@endunless
  <section class="rp-card rp-scroll" style="max-width:920px;width:100%">
    <table class="rp-t" id="grid">
      <thead><tr><th>البند</th><th class="e" style="width:170px">المبلغ (ر.س)</th></tr></thead>
      <tbody>
        @foreach ([['الموجودات', $st['assets'], $st['assets_total'], 'إجمالي الموجودات'], ['المطلوبات', $st['liabilities'], null, null]] as [$hd, $secs, $tot, $totLbl])
          <tr class="sec"><td colspan="2" style="font-size:14px">{{ $hd === 'المطلوبات' ? 'المطلوبات وحقوق الملكية' : $hd }}</td></tr>
          @foreach ($secs as $sec)
            <tr class="g"><td>{{ $sec['label'] }}</td><td class="e"></td></tr>
            @foreach ($sec['groups'] as $g)
              @php $k++; $hasRows = ($g['rows'] ?? collect())->isNotEmpty(); @endphp
              <tr><td style="padding-inline-start:26px">@if ($hasRows)<button type="button" class="tg" data-det="d{{ $k }}" data-open="0">◂</button>@else<span style="display:inline-block;width:18px"></span>@endif{{ $g['label'] }}</td><td class="e mono">{{ $fmt($g['total']) }}</td></tr>
              @foreach ($g['assets'] ?? [] as $ra)
                <tr><td style="padding-inline-start:52px" class="dim">{{ $ra['name'] }} — تكلفة {{ $fmt($ra['cost']) }} − مجمع إهلاك {{ $fmt($ra['accumulated_depreciation']) }}</td><td class="e mono dim">{{ $fmt($ra['net_book_value']) }}</td></tr>
              @endforeach
              @if ($hasRows)
                @foreach ($g['rows'] as $r)<tr data-of="d{{ $k }}" hidden><td style="padding-inline-start:52px" class="dim"><span class="mono">{{ $r['account']->code }}</span> · {{ $r['account']->name_ar }}</td><td class="e mono dim">{{ $fmt($r['balance']) }}</td></tr>@endforeach
              @endif
            @endforeach
            <tr class="g"><td>مجموع {{ $sec['label'] }}</td><td class="e mono">{{ $fmt($sec['total']) }}</td></tr>
          @endforeach
          @if ($tot !== null)<tr class="sec"><td>{{ $totLbl }}</td><td class="e mono">{{ $fmt($tot) }}</td></tr>@endif
        @endforeach
        <tr class="g"><td>{{ $st['equity']['label'] }}</td><td class="e"></td></tr>
        @foreach ($st['equity']['groups'] as $g)<tr><td style="padding-inline-start:26px">{{ $g['label'] }}</td><td class="e mono">{{ $fmt($g['total']) }}</td></tr>@endforeach
        <tr class="g"><td>مجموع حقوق الملكية</td><td class="e mono">{{ $fmt($st['equity']['total']) }}</td></tr>
      </tbody>
      <tfoot><tr><td>إجمالي المطلوبات وحقوق الملكية</td><td class="e mono">{{ $fmt($st['liabilities_and_equity_total']) }}</td></tr></tfoot>
    </table>
  </section>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection
@include('v2.accounting.reports._rscripts')
