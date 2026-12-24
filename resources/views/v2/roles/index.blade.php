@extends('v2.layouts.gk')
{{-- V2 · الأدوار والصلاحيات. $roles --}}
@php ob_start(); @endphp
<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew">إضافة دور جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>
@php
    $acts = ob_get_clean();
    $rows = $roles->map(fn ($r) => ['url' => route('roles.edit', $r), 'cells' => [e($r->name), number_format($r->employees_count),
        '<a href="'.route('roles.edit', $r).'">تعديل الصلاحيات</a>'.' · <form method="POST" action="'.route('roles.destroy', $r).'" data-confirm="هل تريد حذف هذا الدور؟ الموظفون المرتبطون به سيصبحون بلا دور." style="display:inline">'.csrf_field().method_field('DELETE').'<button type="submit" style="border:0;background:none;color:#b91c1c;cursor:pointer;font:inherit">حذف</button></form>']])->all();
@endphp
@php ob_start(); @endphp
@include('v2.partials._xf')
<div id="dlgRole" style="position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:none;place-items:center"><form method="POST" action="{{ route('roles.store') }}" style="background:#fff;border-radius:6px;width:min(94%,420px);box-shadow:0 12px 40px rgba(0,0,0,.2)">@csrf
  <h3 style="margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px">إضافة دور جديد</h3>
  <div style="padding:12px 16px"><div class="xf-f"><label>اسم الدور <b>*</b></label><input type="text" name="name" required value="{{ old('name') }}" placeholder="مثال: محاسب">@error('name')<span class="xf-h" style="color:#b91c1c">{{ $message }}</span>@enderror</div><p class="xf-h">تحدّد صلاحياته في الخطوة التالية.</p></div>
  <div style="display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)"><button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b">إنشاء ومتابعة الصلاحيات</button><button type="button" class="ui-btn ui-btn--plain fsa-act lst-b" id="rX">إلغاء</button></div></form></div>
<script>document.addEventListener('DOMContentLoaded',function(){var D=document.getElementById('dlgRole'),B=document.getElementById('bNew');function o(){D.style.display='grid';var i=D.querySelector('input[name=name]');if(i)i.focus()}function c(){D.style.display='none'}B.addEventListener('click',function(e){e.preventDefault();o()});document.getElementById('rX').addEventListener('click',c);D.addEventListener('click',function(e){if(e.target===D)c()});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&D.style.display==='grid'){e.stopImmediatePropagation();c()}},true);@if ($errors->any()) o(); @endif});</script>
@php $extra = ob_get_clean(); @endphp
@include('v2.partials._list', ['sec' => 'الموظفون', 'secUrl' => route('employees.index'), 'title' => 'الأدوار والصلاحيات', 'crumbs' => [['الأدوار والصلاحيات']],
    'acts' => $acts, 'count' => $roles->count(), 'countLabel' => 'دور', 'note' => 'مجموعات صلاحيات تُطبَّق على أكثر من موظف',
    'cols' => [['l' => 'الدور', 'grow' => 1], ['l' => 'عدد الموظفين', 'e' => 1], ['l' => 'الإجراءات']], 'rows' => $rows,
    'emptyTitle' => 'لا توجد أدوار بعد', 'emptyHint' => 'ابدأ بإضافة أول دور (مثلًا «محاسب» أو «مستلم») لتوحيد صلاحيات فريقك.', 'extra' => $extra])
