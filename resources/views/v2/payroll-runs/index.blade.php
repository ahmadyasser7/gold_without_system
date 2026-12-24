@extends('v2.layouts.gk')
{{-- V2 · مسيرات الرواتب. $runs --}}
@php ob_start(); @endphp
<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew">مسيّر جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>
@php
    $acts = ob_get_clean();
    $rows = $runs->map(fn ($r) => ['url' => route('payroll-runs.show', $r), 'cells' => [
        '<span class="mono">'.$r->period_start->format('Y/m/d').' — '.$r->period_end->format('Y/m/d').'</span>', (string) $r->lines_count,
        $r->status === 'posted' ? '<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>مُرحّل</span>' : '<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مسودة</span>',
        e($r->createdBy->name ?? '—'), '<a href="'.route('payroll-runs.print', $r).'" target="_blank">طباعة</a>']])->all();
@endphp
@php ob_start(); @endphp
@include('v2.partials._xf')
<div id="dlgPr" style="position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:none;place-items:center"><form method="POST" action="{{ route('payroll-runs.store') }}" style="background:#fff;border-radius:6px;width:min(94%,460px);box-shadow:0 12px 40px rgba(0,0,0,.2)">@csrf
  <h3 style="margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px">مسيّر رواتب جديد</h3>
  <div class="xf-g" style="padding:12px 16px;grid-template-columns:1fr 1fr">
    <div class="xf-f"><label>من تاريخ <b>*</b></label><input type="text" class="xd" name="period_start" required inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', old('period_start', now()->startOfMonth()->toDateString())) }}">@error('period_start')<span class="xf-h" style="color:#b91c1c">{{ $message }}</span>@enderror</div>
    <div class="xf-f"><label>إلى تاريخ <b>*</b></label><input type="text" class="xd" name="period_end" required inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', old('period_end', now()->endOfMonth()->toDateString())) }}">@error('period_end')<span class="xf-h" style="color:#b91c1c">{{ $message }}</span>@enderror</div>
    <p class="xf-h" style="grid-column:1/-1">يتولّد سطر تلقائي لكل موظف نشط بناءً على راتبه وبدلاته.</p></div>
  <div style="display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)"><button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b">توليد المسيّر</button><button type="button" class="ui-btn ui-btn--plain fsa-act lst-b" id="prX">إلغاء</button></div></form></div>
<script>document.addEventListener('DOMContentLoaded',function(){var D=document.getElementById('dlgPr');function o(){D.style.display='grid'}function c(){D.style.display='none'}document.getElementById('bNew').addEventListener('click',function(e){e.preventDefault();o()});document.getElementById('prX').addEventListener('click',c);D.addEventListener('click',function(e){if(e.target===D)c()});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&D.style.display==='grid'){e.stopImmediatePropagation();c()}},true);@if ($errors->any()) o(); @endif});</script>
@php $extra = ob_get_clean(); @endphp
@include('v2.partials._list', ['sec' => 'الموظفون', 'secUrl' => route('employees.index'), 'title' => 'مسيرات الرواتب', 'crumbs' => [['مسيرات الرواتب']],
    'acts' => $acts, 'count' => $runs->total(), 'countLabel' => 'مسيّر', 'pager' => $runs, 'note' => 'راتب أساسي، بدلات، عمولات، تأمينات، وسلف مخصومة',
    'cols' => [['l' => 'الفترة'], ['l' => 'عدد الموظفين', 'e' => 1], ['l' => 'الحالة'], ['l' => 'أُنشئ بواسطة', 'grow' => 1], ['l' => '']], 'rows' => $rows,
    'emptyTitle' => 'لا توجد مسيرات رواتب بعد', 'emptyHint' => 'أنشئ أول مسيّر بزر «مسيّر جديد».', 'extra' => $extra])
