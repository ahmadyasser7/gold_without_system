@extends('v2.layouts.gk')
{{-- V2 · إقفال شهر. المتغيرات: $cashAccounts $previews $month $periodStart $periodEnd $existingClosing --}}
@php $fmt = fn ($n) => number_format((float) $n, 2); @endphp
@include('v2.accounting.reports._rcss')
@push('head')<style>.gk-root .cl-f{display:flex;gap:8px;align-items:center;font-size:12.5px}.gk-root .cl-f input[type=month]{height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 6px}.gk-root .rp-t input.cl-n{width:120px;height:24px;border:1px solid #c9d2e0;border-radius:3px;padding:0 6px;font:inherit;font-size:13px;text-align:end}.gk-root .cl-note{width:100%;box-sizing:border-box;height:54px;border:1px solid #c9d2e0;border-radius:3px;padding:6px 8px;font:inherit;font-size:13px}</style>@endpush
@section('title', 'إقفال شهر')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('reports.daily-closing.index') }}" class="cmp-bar__page">الإقفال الشهري</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">إقفال {{ ['','يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'][$periodStart->month].' '.$periodStart->year }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">إقفال شهر</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('reports.daily-closing.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
        <span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fClose" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">{{ $existingClosing?->isReopened() ? 'إقفال الشهر مرة أخرى' : 'تأكيد إقفال الشهر' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <div class="rp-card" style="padding:8px 14px">
    <form method="GET" action="{{ route('reports.daily-closing.create') }}" class="cl-f"><label>شهر الإقفال</label><input type="month" name="month" value="{{ $month }}" max="{{ now()->format('Y-m') }}"><button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">عرض أرصدة الشهر</button>
      <span class="dim">الفترة من {{ $periodStart->format('Y/m/d') }} إلى {{ $periodEnd->format('Y/m/d') }}</span></form>
  </div>
  @if ($existingClosing?->isReopened())<div class="rp-alert">هذا الشهر مفتوح حاليًا. عند التأكيد سيُقفل مرة أخرى وتُحدَّث أرصدة الإقفال بأحدث الحركات.</div>@endif
  <form method="POST" id="fClose" action="{{ route('reports.daily-closing.store') }}">@csrf<input type="hidden" name="closing_month" value="{{ $month }}">
    <section class="rp-card"><h3 class="rp-h">أرصدة الصناديق <span class="dim">· الرصيد المتوقع محسوب من الحركات المُرحّلة، والمعدود اختياري</span></h3>
      <table class="rp-t"><thead><tr><th>الصندوق</th><th class="e">الرصيد الافتتاحي</th><th class="e">إجمالي القبض</th><th class="e">إجمالي الصرف</th><th class="e">الرصيد المتوقع</th><th class="e">الرصيد الفعلي المعدود</th></tr></thead><tbody>
        @forelse ($cashAccounts as $a)@php $p = $previews[$a->id]; @endphp
          <tr><td>{{ $a->name }}</td><td class="e mono">{{ $fmt($p['opening_balance']) }}</td><td class="e mono">{{ $fmt($p['total_in']) }}</td><td class="e mono">{{ $fmt($p['total_out']) }}</td><td class="e mono">{{ $fmt($p['expected_closing_balance']) }}</td>
            <td class="e"><input class="cl-n mono" type="text" inputmode="decimal" name="counted_balances[{{ $a->id }}]" value="{{ old('counted_balances.'.$a->id) }}" placeholder="{{ $fmt($p['expected_closing_balance']) }}"></td></tr>
        @empty<tr><td colspan="6" class="dim" style="text-align:center;padding:14px">لا توجد صناديق نشطة حاليًا.</td></tr>@endforelse
      </tbody></table>
      <div style="padding:8px 14px"><label style="font-size:12.5px;display:block;margin-bottom:3px">ملاحظات (اختياري)</label><textarea class="cl-note" name="notes" maxlength="2000">{{ old('notes', $existingClosing?->notes) }}</textarea></div>
    </section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> تأكيد الإقفال</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  var f = document.getElementById('fClose'), ok = false;
  f.addEventListener('submit', function (e) {
    if (!ok && !confirm('تأكيد إقفال الشهر؟ لن يمكن إضافة أو تعديل حركة نقدية ضمن الشهر أو ما قبله إلا بعد فتح آخر إقفال.')) { e.preventDefault(); return; }
    ok = true; f.querySelectorAll('.cl-n').forEach(function (i) { i.value = i.value.replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; }).replace(/[٫,]/g, '.'); });
  });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); }
    else if (e.key === 'Escape') location.href = document.getElementById('bBack').href;
  });
});
</script>
@endpush
