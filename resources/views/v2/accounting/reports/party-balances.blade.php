@extends('v2.layouts.gk')
{{-- V2 · أرصدة الأطراف (عملاء/موردون). المتغيرات: $rows --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $cust = $rows->where('party_type', 'customer'); $supp = $rows->where('party_type', 'supplier');
    $sorted = $rows->sortByDesc(fn ($r) => abs($r['balance']))->values();
@endphp
@include('v2.accounting.reports._rcss')
@section('title', 'أرصدة الأطراف')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'أرصدة الأطراف', 'rnote' => $rows->count().' طرف', 'rtools' => '<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.party-balances.print')).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <div class="rp-kpis">
    <div class="rp-kpi"><small>أرصدة العملاء</small><b class="mono">{{ $fmt($cust->sum('balance')) }}</b></div>
    <div class="rp-kpi"><small>أرصدة الموردين</small><b class="mono">{{ $fmt($supp->sum('balance')) }}</b></div>
    <div class="rp-kpi"><small>الصافي</small><b class="mono">{{ $fmt($rows->sum('balance')) }}</b></div>
  </div>
  <form class="rp-card rp-flt" onsubmit="return false"><div><label for="q">بحث بالاسم</label><input class="rp-in" id="q" type="search" autocomplete="off"></div>
    <div><label for="ty">النوع</label><select class="rp-in" id="ty"><option value="">الكل</option><option value="customer">عملاء</option><option value="supplier">موردون</option></select></div>
    <span class="dim">الموجب = مستحق لنا · السالب = مستحق علينا</span></form>
  <section class="rp-card rp-scroll" style="max-width:920px;width:100%">
    <table class="rp-t" id="grid"><thead><tr><th style="width:90px">النوع</th><th>الاسم</th><th class="e" style="width:170px">الرصيد (ر.س)</th></tr></thead>
      <tbody id="tb">@forelse ($sorted as $r)<tr data-t="{{ $r['party_type'] }}" data-n="{{ $r['name'] }}"><td>{{ $r['party_type'] === 'customer' ? 'عميل' : 'مورد' }}</td><td>{{ $r['name'] }}</td><td class="e mono" @if ($r['balance'] < 0) style="color:#c4293a" @endif>{{ $fmt($r['balance']) }}</td></tr>
      @empty<tr><td colspan="3" class="dim" style="text-align:center;padding:24px">لا توجد أرصدة.</td></tr>@endforelse</tbody>
      <tfoot><tr><td colspan="2">الإجمالي (<span id="cn">{{ $rows->count() }}</span>)</td><td class="e mono" id="ts">{{ $fmt($rows->sum('balance')) }}</td></tr></tfoot></table>
  </section>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection
@include('v2.accounting.reports._rscripts')
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var rows = [].slice.call(document.querySelectorAll('#tb tr[data-t]'));
  function f() { var q = document.getElementById('q').value.trim().toLowerCase(), t = document.getElementById('ty').value, n = 0, s = 0;
    rows.forEach(function (r) { var ok = (!t || r.dataset.t === t) && (!q || r.dataset.n.toLowerCase().indexOf(q) > -1); r.hidden = !ok; if (ok) { n++; s += parseFloat(r.lastElementChild.textContent.replace(/,/g, '')); } });
    document.getElementById('cn').textContent = n; document.getElementById('ts').textContent = s.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  document.getElementById('q').addEventListener('input', f); document.getElementById('ty').addEventListener('change', f);
});
</script>
@endpush
