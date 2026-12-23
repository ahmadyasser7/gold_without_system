@extends('v2.layouts.gk')
{{-- V2 · معاينة استيراد الأرصدة الافتتاحية. $type $rows من الجلسة. --}}
@php
    $typeLabel = ['customers' => 'عملاء', 'suppliers' => 'موردين', 'employees' => 'موظفين'][$type] ?? '';
    $partyCol = ['customers' => 'العميل', 'suppliers' => 'المورد', 'employees' => 'الموظف'][$type] ?? 'الطرف';
    $valid = collect($rows)->filter(fn ($r) => empty($r['errors']))->count();
    $bad = count($rows) - $valid;
@endphp
@push('head')
<style>
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .imp{flex:1;min-height:0;display:flex;flex-direction:column;padding:10px;gap:8px}
.gk-root .imp-k{display:flex;gap:8px}.gk-root .imp-k>div{background:#fff;border:1px solid var(--c-line);padding:6px 12px;font-size:12.5px;min-width:160px}.gk-root .imp-k b{font-size:15px;margin-inline-start:6px}
.gk-root .imp-t{flex:1 1 0;min-height:0;overflow:auto;background:#fff;border:1px solid var(--c-line)}.gk-root .imp-t table{width:100%;border-collapse:collapse}.gk-root .imp-t th,.gk-root .imp-t td{white-space:nowrap}.gk-root .imp-t tr.bad td{background:#fdf3f4}
.gk-root .imp-t td,.gk-root .imp-t th{padding:0 10px!important;height:21px;font-size:13px;line-height:19px}.gk-root .imp-t th{height:22px;background:#e9ecf1;font-weight:600}
.gk-root .imp-f{display:flex;gap:8px;align-items:center;padding:8px 10px;background:#eef1f5;border:1px solid var(--c-line)}
</style>
@endpush
@section('title', 'مراجعة استيراد رصيد افتتاحي')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('opening-balances.index') }}" class="cmp-bar__sec">الرصيد الافتتاحي</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">مراجعة الاستيراد</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">مراجعة استيراد رصيد افتتاحي — {{ $typeLabel }}</span> <span class="lst-count"><b class="mono">{{ count($rows) }}</b>سطر بالملف</span></h1></div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<form method="POST" action="{{ route('opening-balances.import.store') }}" class="imp" id="impForm">@csrf
  <div class="imp-k"><div>صفوف صالحة للاستيراد<b class="mono" style="color:#1b7a43">{{ $valid }}</b></div><div>صفوف فيها أخطاء (لن تُستورد)<b class="mono" style="color:{{ $bad ? '#c4293a' : 'inherit' }}">{{ $bad }}</b></div></div>
  <div class="imp-t lst-scroll tt-on">
    <table class="ui-table lst-grid">
      <thead><tr><th><input type="checkbox" id="all" checked></th><th class="lst-grow">{{ $partyCol }}</th><th>اتجاه الرصيد</th><th class="is-end">المبلغ (ر.س)</th><th>ملاحظة</th><th>ملاحظات الاستيراد</th></tr></thead>
      <tbody>
      @foreach ($rows as $i => $row)
        <tr class="{{ ! empty($row['errors']) ? 'bad' : '' }}">
          <td><input type="checkbox" name="rows[]" value="{{ $i }}" class="rc" {{ empty($row['errors']) ? 'checked' : 'disabled' }}></td>
          <td class="lst-grow">{{ $row['party_display'] ?? ($row['party_text'] ?: '—') }}</td>
          <td>@if ($row['direction'] === 'debit')مدين@elseif ($row['direction'] === 'credit')دائن@else{{ $row['direction_text'] ?: '—' }}@endif</td>
          <td class="is-end mono">{{ $row['amount'] !== null ? number_format($row['amount'], 2) : '—' }}</td>
          <td>{{ $row['note'] ?: '—' }}</td>
          <td>@if (! empty($row['errors']))<span class="lst-note-err" style="color:#c4293a">{{ implode('، ', $row['errors']) }}</span>@else<span class="ui-chip ui-chip--done"><span class="ui-chip__dot"></span>جاهز</span>@endif</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <div class="imp-f"><button type="submit" class="ui-btn ui-btn--primary" id="okBtn" @disabled($valid === 0)>تأكيد استيراد <span id="okN">{{ $valid }}</span> سطر في مستند مسودة</button><a class="ui-btn ui-btn--plain" href="{{ route('opening-balances.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a></div>
</form>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var rc = [].slice.call(document.querySelectorAll('.rc:not(:disabled)')), all = document.getElementById('all');
  function upd() { var n = rc.filter(function (c) { return c.checked; }).length; document.getElementById('okN').textContent = n; document.getElementById('okBtn').disabled = n === 0; all.checked = n === rc.length && n > 0; }
  all.addEventListener('change', function () { rc.forEach(function (c) { c.checked = all.checked; }); upd(); });
  rc.forEach(function (c) { c.addEventListener('change', upd); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') location.href = @json(route('opening-balances.index')); });
  upd();
});
</script>
@endpush
