{{-- V2 · سجل حركة رصيد ذهب بالوزن (تصنيف × مستودع) — قراءة فقط. المتغيرات: $balance $movements --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.gk-root .wh{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .wh-card{min-height:240px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;overflow:auto}
.gk-root .wh-card table{width:100%;border-collapse:collapse}.gk-root .wh-card th,.gk-root .wh-card td{white-space:nowrap}.gk-root .wh-card td.w,.gk-root .wh-card th.w{width:100%;white-space:normal}
.gk-root .wh-card td{height:27px}.gk-root .wh-card tbody tr{cursor:default}.gk-root .wh-card tr.cur td{background:#d9e8ff!important}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#f1f3f6;color:#475569}.gk-root .wh-chip.in{background:#e7f6ee;color:#1b7a43}.gk-root .wh-chip.out{background:#fdecee;color:#c4293a}
.gk-root .wh-foot{display:flex;gap:18px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px 10px;font-size:12.5px}.gk-root .wh-foot .sp{flex:1}
.gk-root .gb-sum{display:flex;gap:0;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line)}.gk-root .gb-sum div{flex:1;padding:8px 14px;border-inline-start:1px solid var(--c-line)}.gk-root .gb-sum div:first-child{border-inline-start:0}.gk-root .gb-sum small{display:block;color:var(--c-muted);font-size:12px}.gk-root .gb-sum b{font-size:16px}
.gk-root a.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', ($balance->category->name ?? 'رصيد وزن').' — '.($balance->warehouse->name ?? ''))

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('gold-balances.index') }}" class="cmp-bar__page">أرصدة الذهب بالوزن</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ $balance->category->name ?? '—' }}@if ($balance->category?->karat) · عيار {{ $balance->category->karat }}@endif — {{ $balance->warehouse->name ?? '—' }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">سجل الحركة</span> <span class="lst-count"><b class="mono">{{ $movements->count() }}</b>حركة</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts"><a class="ui-btn ui-btn--plain fsa-act lst-b" href="{{ route('gold-balances.index') }}">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a></div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="gb-sum">
    <div><small>الوزن الحالي (جم)</small><b class="mono">{{ number_format((float) $balance->weight_grams, 3) }}</b></div>
    <div><small>متوسط التكلفة/جرام</small><b class="mono">{{ number_format($balance->wacPerGram, 4) }}</b></div>
    <div><small>القيمة الإجمالية (ر.س)</small><b class="mono">{{ number_format((float) $balance->total_cost, 2) }}</b></div>
  </div>
  <div class="wh-card">
    <table class="ui-table lst-grid">
      <thead><tr><th>التاريخ</th><th class="w">نوع الحركة</th><th class="is-end">الوزن (جم)</th><th class="is-end">القيمة</th><th>الطرف</th><th>المستند</th><th>بواسطة</th></tr></thead>
      <tbody>
      @forelse ($movements as $m)
        @php $dir = $m->direction(); @endphp
        <tr>
          <td class="mono" dir="ltr">{{ $m->moved_at?->format('Y/m/d h:i A') }}</td>
          <td class="w"><span class="wh-chip {{ $dir }}">{{ $m->label() }}</span></td>
          <td class="is-end mono">{{ $dir === 'in' ? '+' : ($dir === 'out' ? '−' : '') }}{{ number_format((float) $m->weight_g, 3) }}</td>
          <td class="is-end mono">{{ number_format((float) $m->cost_amount, 2) }}</td>
          <td>{{ $m->party_name ?: '—' }}</td>
          <td>@if ($m->documentUrl())<a href="{{ $m->documentUrl() }}" class="mono">{{ $m->ref_no }}</a>@else<span class="mono">{{ $m->ref_no ?: '—' }}</span>@endif</td>
          <td>{{ $m->createdByEmployee->name ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="7" style="text-align:center;padding:40px" class="lst-dim">لا توجد حركات مسجّلة لهذا الرصيد.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="wh-foot"><span>{{ $movements->count() }} حركة</span></div>
</div></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Esc</kbd> رجوع للأرصدة</span>
@endsection

@push('v2_scripts')
<script>document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !GkUi.dialogOpen()) location.href = @json(route('gold-balances.index')); });</script>
@endpush
