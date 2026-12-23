{{-- V2 · أسعار المتغيرات (تُستخدم في حاسبة التسعير «حسب الوزن والمتغيرات»). المتغيرات: $definitions $prices $summary --}}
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
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root .wh-chip.ok{background:#e7f6ee;color:#1b7a43}.gk-root .wh-chip.w{background:#fff3e0;color:#b54708}
.gk-root .vp-in{width:140px;height:24px;box-sizing:border-box;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;text-align:left}
.gk-root .vp-bar{display:inline-block;width:160px;height:7px;background:#e7ecf3;border-radius:3px;vertical-align:middle;overflow:hidden;margin-inline-start:8px}.gk-root .vp-bar i{display:block;height:100%;background:#5b3fc4}
</style>
@endpush

@php $percent = $summary['total'] > 0 ? round(($summary['priced'] / $summary['total']) * 100) : 0; @endphp

@section('title', 'أسعار المتغيرات')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('variant-prices.index') }}" class="cmp-bar__page" aria-current="page">أسعار المتغيرات</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">أسعار المتغيرات</span> <span class="lst-count"><b class="mono">{{ $summary['priced'] }}</b>/<b class="mono">{{ $summary['total'] }}</b>مسعّر</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          @if ($definitions->isNotEmpty() && current_employee_can_route('variant-prices.update'))<button type="submit" form="vpForm" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">حفظ الأسعار <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="gb-sum">
    <div><small>إجمالي المتغيرات المعرّفة</small><b class="mono">{{ number_format($summary['total']) }}</b></div>
    <div><small>مكتمل التسعير</small><b class="mono">{{ $summary['priced'] }} / {{ $summary['total'] }}</b><span class="vp-bar"><i style="width:{{ $percent }}%"></i></span></div>
    <div><small>ملاحظة</small><span style="font-size:12.5px">المتغير بدون سعر يُستبعد من حاسبة التسعير حتى تحدّد له قيمة.</span></div>
  </div>
  @if ($definitions->isEmpty())
    <div class="wh-card" style="display:grid;place-items:center;text-align:center;padding:40px"><p><b>لا توجد متغيرات معرّفة بعد</b><br><span class="lst-dim">أضف تعريفات المتغيرات أولًا من صفحة «تعريفات المتغيرات».</span></p></div>
  @else
  <form method="POST" action="{{ route('variant-prices.update') }}" id="vpForm" style="display:flex;flex-direction:column;flex:1;min-height:0">@csrf @method('PUT')
    <div class="wh-card">
      <table class="ui-table lst-grid">
        <thead><tr><th class="w">المتغير</th><th>الوحدة</th><th>الحالة</th><th>السعر (ر.س)</th></tr></thead>
        <tbody>
        @foreach ($definitions as $d)
          @php $has = isset($prices[$d->id]) && $prices[$d->id] !== null; @endphp
          <tr>
            <td class="w"><b>{{ $d->name }}</b>@if (! $d->is_active) <span class="lst-dim">· متوقف</span>@endif</td>
            <td>{{ $d->unit ?? '—' }}</td>
            <td><span class="wh-chip {{ $has ? 'ok' : 'w' }}">{{ $has ? 'محدّد' : 'غير محدّد' }}</span></td>
            <td><input class="vp-in" type="number" step="0.01" min="0" lang="en" dir="ltr" inputmode="decimal" name="prices[{{ $d->id }}]" value="{{ $prices[$d->id] ?? '' }}" placeholder="0.00"></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
    <div class="wh-foot"><span>{{ $definitions->count() }} متغير</span><span class="sp"></span><span class="lst-dim">عدّل السعر مباشرة ثم احفظ — الحقل الفارغ يُترك كما هو</span></div>
  </form>
  @endif
</div></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Enter</kbd> الحقل التالي</span>
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ الأسعار</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif
  var form = document.getElementById('vpForm'); if (!form) return; var busy = false;
  var inputs = [].slice.call(form.querySelectorAll('.vp-in'));
  form.addEventListener('submit', function () { busy = true; });
  document.addEventListener('keydown', function (e) {
    if (GkUi.dialogOpen()) return;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (!busy) { busy = true; form.submit(); } }
    else if (e.key === 'Enter' && e.target.classList && e.target.classList.contains('vp-in')) { e.preventDefault(); var k = inputs.indexOf(e.target); (inputs[k + 1] || inputs[0]).focus(); }
  });
  if (inputs[0]) inputs[0].focus();
});
</script>
@endpush
