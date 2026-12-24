@extends('v2.layouts.gk')
{{-- V2 · الاشتراك. $companyName $expiresAt $expired $daysRemaining --}}
@php
    ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('dashboard') }}">الرئيسية <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@php
    $acts = ob_get_clean();
    $info = $expiresAt ? '<span class="ui-chip ui-chip--'.($expired ? 'alert' : 'done').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.($expired ? 'منتهي منذ '.abs($daysRemaining).' يوم' : 'ساري — يتبقى '.$daysRemaining.' يوم').'</span>' : '<span class="ui-chip ui-chip--neutral"><span class="ui-chip__dot" aria-hidden="true"></span>لم يُحدَّد تاريخ انتهاء</span>';
    $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $date = $expiresAt ? $expiresAt->format('d').' '.$months[$expiresAt->month - 1].' '.$expiresAt->year : 'غير محدد';
@endphp
@include('v2.partials._doc', ['sec' => 'النظام', 'secUrl' => route('dashboard'), 'title' => 'الاشتراك', 'crumbs' => [['الاشتراك']], 'acts' => $acts, 'info' => $info,
    'kpis' => [['اسم الشركة', e($companyName)], ['تاريخ انتهاء الاشتراك', $date]],
    'extra' => $expired ? '<div class="xf-page" style="padding-top:0"><div class="xf-err">النظام حاليًا بوضع القراءة فقط. يرجى التواصل لتجديد الاشتراك لاستعادة كامل الصلاحيات.</div></div>' : ''])
