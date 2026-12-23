{{-- V2 · النسخ الاحتياطي — من docs/design-proposals/settings/backups (A-1-backups). للمشرف فقط (BackupController).
     الاسترجاع يبقى بحوار تأكيد بكتابة «استرجاع» (قرار المالك). المتغيرات: $backups, $isMysql, $isAvailable. --}}
@extends('v2.layouts.gk')
@php
    use App\Support\V2SysIcons as I;
    $favTitle = 'النسخ الاحتياطي';
    $latest = $backups[0] ?? null;
    $latestScheduled = collect($backups)->firstWhere('trigger', 'scheduled');
    $healthy = $latestScheduled && $latestScheduled['created_at']->greaterThan(now('Asia/Riyadh')->subHours(26));
    $sz = function (int $b): string {
        if ($b >= 1073741824) return number_format($b / 1073741824, 2).' ج.ب';
        if ($b >= 1048576) return number_format($b / 1048576, 1).' م.ب';
        return number_format($b / 1024, 1).' ك.ب';
    };
    $tl = ['manual' => ['يدوي', 'c-i'], 'scheduled' => ['تلقائي يومي', 'c-n'], 'pre_restore' => ['أمان قبل استرجاع', 'c-w'], 'yearly' => ['سنوي مجمّع', 'c-n']];
    $total = collect($backups)->sum('size');
@endphp
@section('title', 'النسخ الاحتياطي')
@push('head') @include('v2.settings._sys-css') @endpush

@section('gk_bar')
@include('v2.settings._sys-nav', ['crumb' => 'النسخ الاحتياطي', 'titleHtml' => '<span class="sr-only">النسخ الاحتياطي</span> <span class="lst-count" id="cnt">'.count($backups).' نسخ</span>',
  'actsHtml' => $isAvailable ? '<form method="POST" action="'.route('settings.backups.store').'" style="display:contents">'.csrf_field().'<button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew">'.I::ic('download').' إنشاء نسخة الآن</button></form>' : ''])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<div class="x-ban">{!! I::ic('shield', 15) !!}<span>نسخة كاملة لقاعدة البيانات والصور والمرفقات تلقائيًا كل يوم الساعة 3:00 فجرًا. صفحة للمالك فقط.</span></div>
@unless ($isAvailable)
<div class="x-ban warn">{!! I::ic('warn', 15) !!}<span><b>النسخ الاحتياطي الكامل غير مفعّل على هذا الاتصال.</b> @if (! $isMysql) قاعدة البيانات الحالية «{{ config('database.default') }}» وليست MySQL — الميزة تعمل على سيرفر الإنتاج. @else إضافة ZIP غير مفعّلة في PHP على السيرفر، وهي مطلوبة لجمع قاعدة البيانات والملفات في نسخة واحدة. @endif</span></div>
@endunless
<div class="x-2c" style="display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:8px;align-items:start">
<section class="x-card"><h3>{!! I::ic('history') !!}كل النسخ الاحتياطية <span class="x-n">· {{ count($backups) }}</span></h3>
  <table class="ui-table lst-grid"><thead><tr><th class="w">التاريخ</th><th>الحجم</th><th>المحتوى</th><th>النوع</th><th></th></tr></thead><tbody>
  @forelse ($backups as $b)
    @php [$tt, $tc] = $tl[$b['trigger']] ?? [$b['trigger'], 'c-n']; $date = $b['created_at']->format('Y/m/d H:i'); @endphp
    <tr><td class="w"><b class="mono" dir="ltr">{{ $b['trigger'] === 'yearly' ? 'سنة '.$b['created_at']->format('Y') : $date }}</b><div class="lst-dim mono" dir="ltr" style="font-size:11px">{{ $b['filename'] }}</div></td>
      <td class="mono">{{ $sz($b['size']) }}</td>
      <td>{{ $b['includes_files'] ? 'قاعدة البيانات + الملفات' : 'قاعدة البيانات فقط' }}@if ($b['files_count'])<div class="lst-dim" style="font-size:11px">{{ $b['files_count'] }} ملف مرفق</div>@endif</td>
      <td><span class="x-chip {{ $tc }}">{{ $tt }}</span></td>
      <td><a class="x-lnk" href="{{ route('settings.backups.download', $b['filename']) }}">تنزيل</a>
        @if ($b['trigger'] !== 'yearly') · <button class="x-lnk rs" type="button" data-file="{{ $b['filename'] }}" data-date="{{ $date }}" data-size="{{ $sz($b['size']) }}" data-action="{{ route('settings.backups.restore', ['filename' => $b['filename']]) }}">استرجاع</button>@endif
        · <form method="POST" action="{{ route('settings.backups.destroy', $b['filename']) }}" style="display:inline" data-confirm="تأكيد حذف هذه النسخة الاحتياطية؟" data-confirm-tone="danger">@csrf @method('DELETE')<button class="x-lnk dng" type="submit">حذف</button></form></td></tr>
  @empty
    <tr><td colspan="5" style="text-align:center;padding:22px 10px;color:#6b7893">ما فيه نسخ احتياطية بعد. اضغط «إنشاء نسخة الآن» لعمل أول نسخة.</td></tr>
  @endforelse
  </tbody></table><div class="x-foot"><span>الإجمالي {{ $sz((int) $total) }}</span></div></section>
<div style="display:flex;flex-direction:column;gap:8px">
  <section class="x-card"><h3>{!! I::ic('db') !!}حالة النسخ</h3><div class="x-pad">
    <div class="x-row" style="padding:2px 0"><div><b>آخر نسخة ناجحة</b><span class="d mono" dir="ltr">{{ $latest ? $latest['created_at']->format('Y/m/d H:i').' · '.$sz($latest['size']) : 'لم تُنشأ نسخة بعد' }}</span></div>@if ($latest)<span class="x-chip c-ok">ناجحة</span>@endif</div>
    <div class="x-row" style="padding:2px 0"><div><b>النسخ التلقائي اليومي</b><span class="d">{{ $latestScheduled ? 'آخر تشغيل '.$latestScheduled['created_at']->format('Y/m/d H:i') : 'موعد التشغيل 03:00 فجرًا' }}</span></div><span class="x-chip {{ $healthy ? 'c-ok' : 'c-w' }}">{{ $healthy ? 'يعمل' : 'بانتظار نسخة' }}</span></div>
    <div class="x-row" style="padding:2px 0"><div><b>سياسة الاحتفاظ</b><span class="d">آخر 14 نسخة ثم يُحذف الأقدم (الموجود الآن {{ count($backups) }})</span></div></div></div></section>
  <div class="x-ban warn" style="align-items:flex-start">{!! I::ic('warn', 15) !!}<span>قبل أي استرجاع تؤخذ نسخة أمان تلقائية للحالة الحالية، لكنها لا تحمي من عطل السيرفر نفسه — نوصي بتنزيل نسخة دورية إلى جهازك أو مكان خارجي.</span></div>
</div></div>
</div>@include('v2.settings._rail')</div></div></div>

<div class="ac-dlg" id="dRs" hidden><form method="POST" action="" id="rsForm">@csrf<h3>تأكيد الاسترجاع</h3><div class="b">
  <div class="full x-ban bad" style="align-items:flex-start">{!! I::ic('warn', 15) !!}<span><b>إجراء لا يمكن التراجع عنه.</b> سيتم استبدال <b>كل</b> بيانات النظام والملفات المرفوعة (إن كانت النسخة كاملة) بمحتوى النسخة المؤرخة <b class="mono" dir="ltr" id="rsDate"></b> (<span id="rsSize"></span>). تُؤخذ نسخة أمان تلقائية للحالة الحالية قبل التنفيذ.</span></div>
  <div class="full x-f"><label class="x-l">اكتب كلمة «استرجاع» للتأكيد</label><input class="x-i" name="confirm" id="rsConf" placeholder="استرجاع" autocomplete="off" required></div></div>
  <div class="a"><button class="ui-btn ui-btn--primary" type="submit" id="rsOk" disabled style="background:#c4293a!important;border-color:#a3202f!important">استرجاع نهائيًا</button><button class="ui-btn ui-btn--plain" type="button" data-dlg-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
@endsection

@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> إغلاق الحوار</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
  function rs(b) { $('#rsForm').action = b.dataset.action; $('#rsDate').textContent = b.dataset.date; $('#rsSize').textContent = b.dataset.size; $('#rsConf').value = ''; $('#rsOk').disabled = true; openDlg('dRs'); }
  $$('.rs').forEach(function (b) { b.addEventListener('click', function () { rs(b); }); });
  $('#rsConf').addEventListener('input', function () { $('#rsOk').disabled = this.value.trim() !== 'استرجاع'; });
  if (location.hash === '#restore') { var f = $('.rs'); if (f) rs(f); }
});
</script>
@endpush
