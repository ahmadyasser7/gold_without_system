@extends('v2.layouts.gk')
{{-- V2 · تفاصيل إقفال شهر. المتغير: $dailyClosing --}}
@php $fmt = fn ($n) => number_format((float) $n, 2); $reopened = $dailyClosing->isReopened(); $isAdmin = (bool) current_employee()?->is_admin; @endphp
@include('v2.accounting.reports._rcss')
@section('title', 'إقفال شهر '.$dailyClosing->closing_date->format('Y-m'))
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('reports.daily-closing.index') }}" class="cmp-bar__page">الإقفال الشهري</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ ['','يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'][$dailyClosing->closing_date->month].' '.$dailyClosing->closing_date->year }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">إقفال شهر</span> @if ($reopened)<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>فُتح مجددًا</span>@else<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>مُقفل</span>@endif</h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('reports.daily-closing.index') }}">السجل <kbd class="dv-k" dir="ltr">Esc</kbd></a>
        <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrint" href="{{ route('reports.daily-closing.print', $dailyClosing) }}" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>
        @if ($reopened)<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" href="{{ route('reports.daily-closing.create', ['month' => $dailyClosing->closing_date->format('Y-m')]) }}">إقفال الشهر مرة أخرى</a>
        @elseif ($isAdmin)<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fReopen" class="ui-btn ui-btn--soft fsa-act lst-b">فتح الشهر مجددًا</button>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <div class="rp-card" style="padding:8px 14px;font-size:13px">أُقفل بواسطة <b>{{ $dailyClosing->closedBy->name ?? '—' }}</b> — <span class="mono">{{ $dailyClosing->closed_at->format('Y/m/d H:i') }}</span>@if ($reopened) · فُتح مجددًا بواسطة <b>{{ $dailyClosing->reopenedBy->name ?? '—' }}</b>@endif</div>
  <section class="rp-card"><h3 class="rp-h">أرصدة الصناديق خلال الشهر ووقت الإقفال</h3>
    <table class="rp-t"><thead><tr><th>الصندوق</th><th class="e">الرصيد الافتتاحي</th><th class="e">إجمالي القبض</th><th class="e">إجمالي الصرف</th><th class="e">الرصيد المتوقع</th><th class="e">الرصيد المعدود</th><th class="e">الفرق</th></tr></thead><tbody>
      @forelse ($dailyClosing->snapshots as $s)
        <tr><td>{{ $s->cashAccount->name ?? '—' }}</td><td class="e mono">{{ $fmt($s->opening_balance) }}</td><td class="e mono">{{ $fmt($s->total_in) }}</td><td class="e mono">{{ $fmt($s->total_out) }}</td><td class="e mono">{{ $fmt($s->expected_closing_balance) }}</td><td class="e mono">{{ $s->counted_balance !== null ? $fmt($s->counted_balance) : '—' }}</td>
          <td class="e">@if ($s->variance === null)<span class="dim">—</span>@elseif (abs($s->variance) < 0.01)<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>مطابق</span>@else<span class="mono" style="color:#c4293a;font-weight:600">{{ $fmt($s->variance) }}</span>@endif</td></tr>
      @empty<tr><td colspan="7" class="dim" style="text-align:center;padding:14px">لا توجد صناديق مسجّلة بهذا الإقفال.</td></tr>@endforelse
    </tbody></table>
    @if ($dailyClosing->notes)<div style="padding:8px 14px;font-size:13px"><b>ملاحظات:</b> {{ $dailyClosing->notes }}</div>@endif
  </section>
</div>
@if (! $reopened && $isAdmin)<form id="fReopen" method="POST" action="{{ route('reports.daily-closing.reopen', $dailyClosing) }}">@csrf</form>@endif
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> السجل</span><span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('status')) GkUi.toast(@json(session('status')), 3600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @endif
  var r = document.getElementById('fReopen');
  if (r) r.addEventListener('submit', function (e) { if (!confirm('تأكيد فتح هذا الشهر؟ سيسمح بإضافة وتعديل الحركات النقدية فيه، ويمكن إقفاله مرة أخرى بعد الانتهاء.')) e.preventDefault(); });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') { e.preventDefault(); window.open(document.getElementById('bPrint').href, '_blank'); }
    else if (e.key === 'Escape') location.href = document.getElementById('bBack').href;
  });
});
</script>
@endpush
