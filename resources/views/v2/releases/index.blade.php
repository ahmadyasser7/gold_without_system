@extends('v2.layouts.gk')
{{-- V2 · سجل الإصدارات. $releases [version,date,items[]] --}}
@php
    $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('dashboard') }}">الرئيسية <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@php
    $acts = ob_get_clean();
    $tables = collect($releases)->map(function ($r, $i) use ($months) { $d = \Illuminate\Support\Carbon::parse($r['date']);
        return ['t' => 'الإصدار '.$r['version'].($i === 0 ? ' (الأحدث)' : '').' — '.$d->format('d').' '.$months[$d->month - 1].' '.$d->year, 'cols' => [['l' => 'ما الجديد']], 'rows' => collect($r['items'])->map(fn ($it) => [e($it)])->all()]; })->all();
@endphp
@include('v2.partials._doc', ['sec' => 'النظام', 'secUrl' => route('dashboard'), 'title' => 'سجل الإصدارات', 'crumbs' => [['سجل الإصدارات']], 'acts' => $acts, 'note' => 'كل جديد يضاف للنظام — الأحدث أولًا', 'tables' => $tables])
