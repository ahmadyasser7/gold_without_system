{{-- V2 · المتجر الإلكتروني — من docs/design-proposals/settings/ecommerce (A-1-ecommerce). صفحة «قريبًا»؛ تُخفى من الرف حتى الإطلاق (قرار المالك) وتبقى متاحة بالرابط. --}}
@extends('v2.layouts.gk')
@php use App\Support\V2SysIcons as I; $favTitle = 'المتجر الإلكتروني'; @endphp
@section('title', 'المتجر الإلكتروني')
@push('head') @include('v2.settings._sys-css') @endpush

@section('gk_bar')
@include('v2.settings._sys-nav', ['crumb' => 'المتجر الإلكتروني', 'titleHtml' => '<span class="sr-only">المتجر الإلكتروني</span>', 'actsHtml' => ''])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<div class="x-card" style="display:grid;place-items:center;padding:34px 10px;text-align:center;gap:6px"><span style="width:44px;height:44px;display:grid;place-items:center;background:#eef1f6;border-radius:50%;color:#3a4a66">{!! I::ic('store', 22) !!}</span><b style="font-size:14px">لا يوجد متجر إلكتروني مربوط حاليًا</b><span class="x-chip c-w">قريبًا</span><p class="x-h" style="max-width:480px">هذه الصفحة ستُفعَّل تلقائيًا وتعرض بيانات الربط الفعلية (حالة الربط، رموز الوصول، حجوزات المخزون) عند إطلاق المتجر الإلكتروني.</p></div>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;opacity:.6">
  @foreach ([['حالة الربط', 'غير مربوط'], ['رموز الوصول', '0'], ['حجوزات المخزون المعلّقة', '0']] as [$l, $v])
    <div class="x-card x-pad"><small class="lst-dim">{{ $l }}</small><b style="font-size:15px">{{ $v }}</b></div>
  @endforeach</div>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
});
</script>
@endpush
