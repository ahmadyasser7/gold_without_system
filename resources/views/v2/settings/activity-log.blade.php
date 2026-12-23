{{-- V2 · سجل النشاط (حركة المستخدمين) — من docs/design-proposals/employees/activity (A-1-activity).
     يبقى تحت الإعدادات (settings.activity-log). التصفية خادمية (GET): employee_id/section/action/subject_type/date_from/date_to/search/per_page.
     البيانات: App\Support\V2EmployeeData::activity (تجميع SQL لملخص الموظفين + ترقيم السجل). للقراءة فقط. --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2EmployeeData as D;
    $A = D::activity(request());
    $logs = $A['logs']; $F = $A['filters']; $users = $A['users']; $sel = $A['sel']; $all = $A['all'];
    $q = fn (array $over = []) => route('settings.activity-log', array_filter(array_merge(request()->except('page'), $over), fn ($v) => $v !== null && $v !== ''));
    $days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $dayLabel = function ($d) use ($days) {
        $d = $d->copy()->startOfDay();
        $pre = $d->isToday() ? 'اليوم · ' : ($d->isYesterday() ? 'أمس · ' : '');

        return $pre.$days[$d->dayOfWeek].' <bdi class="mono" dir="ltr">'.$d->format('Y/m/d').'</bdi>';
    };
    $when = fn ($t) => $t ? (\Carbon\Carbon::parse($t)->isToday() ? \Carbon\Carbon::parse($t)->format('H:i') : \Carbon\Carbon::parse($t)->format('Y/m/d')) : '';
    $chip = ['login' => ['done', 'دخول'], 'logout' => ['neutral', 'خروج'], 'created' => ['done', 'إنشاء'], 'updated' => ['wait', 'تعديل'], 'deleted' => ['cancelled', 'حذف'], 'excel_import' => ['neutral', 'استيراد']];
    $secs = ['' => 'كل النشاط', 'docs' => 'المستندات', 'inv' => 'المخزون والقطع', 'acl' => 'الموظفون والصلاحيات', 'auth' => 'الدخول والخروج'];
    $hasF = $F['action'] || $F['subject_type'] || $F['search'] !== '' || $F['date_from'] || $F['date_to'];
    $facts = $sel ? ['l' => $sel['logins'], 'n' => $sel['total'], 't' => $sel['last_at']] : ['l' => $all['logins'], 'n' => $all['total'], 't' => $all['last_at']];
    $favTitle = 'سجل النشاط';
    $canEmp = current_employee_can_route('employees.show');
@endphp

@push('head')
@include('v2.employees._css')
@endpush

@section('title', 'سجل النشاط')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['سجل النشاط', route('settings.activity-log')]],
    'titleHtml' => '<span class="sr-only">سجل النشاط</span> <span class="lst-count"><b class="mono" id="cnt">'.number_format($logs->total()).'</b>عملية</span>',
    'subText' => 'سجل كامل بكل ما يحدث في النظام: إنشاء وتعديل وحذف ودخول وخروج، للقراءة فقط.',
    'actsHtml' => '<a href="#" class="ui-btn ui-btn--plain" id="bExp">'.D::ic('doc', 14).'تصدير</a><a href="#" class="ui-btn ui-btn--primary rpt-print" id="bPrint">'.D::ic('print', 14).'طباعة</a>',
])
@endsection

@section('gk_main')
<div class="x-wrap" style="overflow:hidden;align-items:stretch"><div class="x-main" style="min-height:0;height:100%">
<div class="cmp-sub lst-page rep-page rep-admin ua-page cmp-d" id="page" data-screen="list">
  <div class="lst-fpanel" id="fpanel"{{ $hasF ? '' : ' hidden' }}><form class="lst-flt rep-flt" method="GET" action="{{ route('settings.activity-log') }}" role="search" aria-label="بحث وتصفية">
    @foreach (['employee_id' => $F['employee_id'], 'section' => $F['section'], 'per_page' => request('per_page')] as $hk => $hv)@if ($hv)<input type="hidden" name="{{ $hk }}" value="{{ $hv }}">@endif @endforeach
    <div class="ui-field ui-field--src"><label class="ui-field__label" for="f-kind">نوع العملية</label><div class="ui-field__control"><select id="f-kind" name="action" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach (\App\Models\ActivityLog::ACTION_LABELS as $ak => $al)<option value="{{ $ak }}"@selected($F['action'] === $ak)>{{ $al }}</option>@endforeach</select></div></div>
    <div class="ui-field ui-field--src"><label class="ui-field__label" for="f-subj">نوع السجل</label><div class="ui-field__control"><select id="f-subj" name="subject_type" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach (\App\Models\ActivityLog::MODEL_LABELS as $sc => $sl)<option value="{{ $sc }}"@selected($F['subject_type'] === $sc)>{{ $sl }}</option>@endforeach</select></div></div>
    <div class="ui-field ui-field--date"><label class="ui-field__label" for="f-df">من تاريخ</label><input type="text" id="f-df" name="date_from" data-date class="ui-input ui-input--soft mono" value="{{ str_replace('-', '/', (string) $F['date_from']) }}" autocomplete="off"></div>
    <div class="ui-field ui-field--date"><label class="ui-field__label" for="f-dt">إلى تاريخ</label><input type="text" id="f-dt" name="date_to" data-date class="ui-input ui-input--soft mono" value="{{ str_replace('-', '/', (string) $F['date_to']) }}" autocomplete="off"></div>
    <div class="ui-field ui-field--grow"><label class="ui-field__label" for="f-q">بحث في الوصف</label><div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true">{!! D::ic('search', 18) !!}</span><input id="f-q" name="search" value="{{ $F['search'] }}" class="ui-input ui-input--soft ui-input--icon" type="search" autocomplete="off"></div></div>
    <div class="rep-per-btns"><button type="submit" class="ui-btn ui-btn--soft ui-btn--sm">{!! D::ic('filter', 14) !!}تطبيق</button><a class="ui-btn ui-btn--plain ui-btn--sm" id="rst" href="{{ $q(['action' => null, 'subject_type' => null, 'date_from' => null, 'date_to' => null, 'search' => null, 'section' => null]) }}">{!! D::ic('copy', 14) !!}مسح المرشحات</a></div></form></div>
  <div class="ua-split">
   <aside class="ua-users" aria-label="ملخص الموظفين"><div class="ua-mf"><button type="button" class="lst-fbtn" id="fbtn" aria-expanded="{{ $hasF ? 'true' : 'false' }}">{!! D::ic('filter') !!}<span>تصفية</span></button></div>
    <h2 class="ua-users__h">{!! D::ic('users', 16) !!}<span>ملخص الموظفين <bdi class="mono">· {{ $users->count() }}</bdi></span><small>عدد العمليات</small></h2>
    <ul class="ua-ulist" id="ul">
     <li><a class="ua-u ua-u--all{{ $sel ? '' : ' is-on' }}" href="{{ $q(['employee_id' => null]) }}"><span class="ua-av ua-av--all" aria-hidden="true">{!! D::ic('users', 16) !!}</span><span class="ua-u__n"><b>كل الموظفين</b><small>{{ $all['logins'] }} دخول</small></span><span class="ua-u__c mono" dir="ltr">{{ number_format($all['total']) }}</span></a></li>
     @foreach ($users as $u)
      <li><a class="ua-u{{ $u['logins'] ? '' : ' is-off' }}{{ $sel && $sel['e']->id === $u['e']->id ? ' is-on' : '' }}" href="{{ $q(['employee_id' => $u['e']->id]) }}"><span class="ua-av" aria-hidden="true">{{ mb_substr($u['e']->name, 0, 1) }}</span><span class="ua-u__n"><b>{{ $u['e']->name }}@if ($u['e']->is_admin) <em class="ua-tag">مدير النظام</em>@endif</b><small>@if ($u['logins'])آخر دخول <bdi class="mono" dir="ltr">{{ $when($u['last_login']) }}</bdi> · {{ $u['logins'] }} دخول@else لم يدخل بعد@endif</small></span><span class="ua-u__c mono" dir="ltr">{{ number_format($u['total']) }}</span></a></li>
     @endforeach
    </ul></aside>
   <section class="ua-main" aria-label="السجل المفصّل"><a class="ua-back" href="{{ $q(['employee_id' => null]) }}">{!! D::ic('back', 14, 2) !!} الموظفين</a>
    <header class="ua-head"><div class="ua-head__who"><span class="ua-av ua-av--lg{{ $sel ? '' : ' ua-av--all' }}" aria-hidden="true">@if ($sel){{ mb_substr($sel['e']->name, 0, 1) }}@else{!! D::ic('users', 18) !!}@endif</span><div><b class="ua-head__n">{{ $sel ? $sel['e']->name : 'كل الموظفين' }}</b></div></div>
     <dl class="ua-facts"><div><dt>مرات الدخول</dt><dd class="mono" dir="ltr">{{ $facts['l'] }}</dd></div><div><dt>عدد العمليات</dt><dd class="mono" dir="ltr">{{ number_format($facts['n']) }}</dd></div><div><dt>آخر نشاط</dt><dd class="mono" dir="ltr">{{ $facts['t'] ? \Carbon\Carbon::parse($facts['t'])->format('Y/m/d H:i') : '—' }}</dd></div></dl></header>
    <div class="lst-tabs" role="group" aria-label="القسم"><span class="ua-sec">القسم:</span><div class="lst-seg" role="tablist" id="secs">
     @foreach ($secs as $sk => $sl)<a role="tab" class="lst-tab{{ $F['section'] === $sk ? ' is-on' : '' }}" href="{{ $q(['section' => $sk ?: null]) }}">{{ $sl }}</a>@endforeach</div></div>
    <div class="lst-body"><section class="lst-card" aria-label="السجل المفصّل"><div class="lst-scroll" id="scroll" tabindex="0"><table class="ui-table lst-grid ua-tbl" data-no-table-tools id="grid">
     <thead><tr><th>الوقت</th><th>النوع</th><th>العملية</th><th class="ua-h1">على</th><th class="rep-who">ما الذي تغيّر</th><th class="ua-h2">عنوان IP</th></tr></thead><tbody id="tb">
     @php $day = null; $perDay = $logs->getCollection()->groupBy(fn ($l) => $l->created_at->toDateString())->map->count(); @endphp
     @forelse ($logs as $l)
      @php $dk = $l->created_at->toDateString(); @endphp
      @if ($dk !== $day)@php $day = $dk; @endphp<tr class="ua-day"><td colspan="6"><b>{!! $dayLabel($l->created_at) !!}</b><small>{{ $perDay[$dk] }} حركة</small></td></tr>@endif
      @php $c = $chip[$l->action] ?? ['neutral', str_contains($l->actionLabel(), '_') ? 'أخرى' : $l->actionLabel()]; $sum = D::summarize($l->properties); @endphp
      <tr class="lst-row rep-row"><td class="mono" dir="ltr">{{ $l->created_at->format('H:i') }}</td><td><span class="ui-chip ui-chip--{{ $c[0] }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $c[1] }}</span></td><td>{{ $l->description }}<span class="rep-sub">{{ $l->employee?->name ?? 'النظام' }}</span></td><td class="ua-h1">@if ($l->subjectLabel()){{ $l->subjectLabel() }}@elseif ($l->employee)<bdi class="mono" dir="ltr">{{ $l->employee->name }}</bdi>@else—@endif</td><td class="rep-who" @if ($sum) title="{{ json_encode($l->properties, JSON_UNESCAPED_UNICODE) }}"@endif>@if ($sum){{ $sum }}@else<span class="lst-dim">—</span>@endif</td><td class="ua-h2 mono lst-dim" dir="ltr">{{ $l->ip_address ?: '—' }}</td></tr>
     @empty
      <tr><td colspan="6" class="lst-dim" style="padding:18px;text-align:center">{{ $hasF || $F['section'] || $F['employee_id'] ? 'لا توجد عمليات تطابق التصفية.' : 'لا توجد عمليات مسجّلة بعد.' }}</td></tr>
     @endforelse
     </tbody></table></div>
     <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $logs->count() }} من {{ number_format($logs->total()) }} حركة معروضة · الصفحة <span class="mono">{{ $logs->currentPage() }}</span> من <span class="mono">{{ max(1, $logs->lastPage()) }}</span></span>
      @if ($logs->hasPages())<span class="tt-pager__btns" style="display:inline-flex;gap:3px;margin-inline-start:10px">@if ($logs->currentPage() > 1)<a class="tt-pg tt-pg--ico" href="{{ $q(['page' => $logs->currentPage() - 1]) }}" aria-label="الصفحة السابقة" title="الصفحة السابقة">{!! D::ic('back', 14, 2) !!}</a>@endif @if ($logs->hasMorePages())<a class="tt-pg tt-pg--ico" href="{{ $q(['page' => $logs->currentPage() + 1]) }}" aria-label="الصفحة التالية" title="الصفحة التالية" style="transform:scaleX(-1)">{!! D::ic('back', 14, 2) !!}</a>@endif</span>@endif
      <label class="tt-pick" style="margin-inline-start:10px">في الصفحة <select class="tt-sel" id="per" data-native>@foreach ([20, 50, 75, 100, 150, 200] as $n)<option value="{{ $n }}"@selected($A['perPage'] === $n)>{{ $n }}</option>@endforeach</select></label>
      <span class="lst-foot__sp"></span><span class="lst-foot__note">{!! D::ic('info', 14) !!} لا يُسجَّل الخروج عند انتهاء الجلسة ولا محاولات الدخول الفاشلة، ولا يشمل السجل ما قبل تفعيل السجل.</span></div></section></div></section></div></div>
</div>@include('v2.settings._rail')</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  <span><kbd dir="ltr">Alt+F</kbd> تصفية</span>
  <span><kbd dir="ltr">F5</kbd> تحديث</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
@include('v2.employees._common-js')
  function openF(open) { $('#fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open)); }
  $('#fbtn').addEventListener('click', function () { openF($('#fpanel').hidden); });
  $('#per').addEventListener('change', function () { var u = new URL(location.href); u.searchParams.set('per_page', this.value); u.searchParams.delete('page'); location.href = u.toString(); });
  ['#f-kind', '#f-subj'].forEach(function (s) { $(s).addEventListener('change', function () { this.form.submit(); }); });
  ['#f-df', '#f-dt'].forEach(function (s) { $(s).addEventListener('change', function () { this.form.submit(); }); });
  $('#bPrint').addEventListener('click', function (e) { e.preventDefault(); window.print(); });
  $('#bExp').addEventListener('click', function (e) {
    e.preventDefault();
    var out = [['الوقت', 'النوع', 'العملية', 'على', 'ما الذي تغيّر', 'عنوان IP']], day = '';
    $$('#tb tr').forEach(function (r) { if (r.classList.contains('ua-day')) { day = r.cells[0].querySelector('b').innerText.replace(/\s+/g, ' ').trim(); return; } if (r.cells.length < 6) return; out.push([day + ' ' + r.cells[0].innerText.trim()].concat([].slice.call(r.cells).slice(1).map(function (c) { return c.innerText.replace(/\s+/g, ' ').trim(); }))); });
    var csv = '\ufeff' + out.map(function (l) { return l.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'activity-log.csv'; a.click();
    GkUi.toast('صُدّرت ' + (out.length - 1) + ' حركة');
  });
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    var mod = e.ctrlKey || e.metaKey;
    if (mod && e.shiftKey && e.code === 'KeyF') return;
    if (mod && !e.shiftKey && e.code === 'KeyF') { e.preventDefault(); openF(true); $('#f-q').focus(); $('#f-q').select(); return; }
    if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#fpanel').hidden); return; }
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { if (typing(e.target)) return; e.preventDefault(); $('#scroll').scrollTop += (e.key === 'ArrowDown' ? 40 : -40); }
  });
  GkNav.init({ root: '#page', modal: dlgOpen, arrow: function (e, el) { return !!el.closest('#scroll') && el.id === 'scroll'; } });
});
</script>
@endpush
