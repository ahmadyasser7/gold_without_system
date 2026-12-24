@extends('v2.layouts.gk')
{{-- V2 · تعديل تصنيف (الإدارة المعتادة من نافذة صفحة التصنيفات؛ هذه للروابط المباشرة). $category --}}
@include('v2.partials._xf')
@section('title', 'تعديل تصنيف')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('categories.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fC" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المخزون', 'secUrl' => route('categories.index'), 'crumbs' => [['التصنيفات', route('categories.index')], [$category->name]], 'acts' => $acts])
@endsection
@section('gk_main')
@php $tm = old('tracking_mode', $category->tracking_mode ?? 'serialized'); @endphp
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fC" method="POST" action="{{ route('categories.update', $category) }}" style="display:contents">@csrf @method('PUT')
    <section class="xf-card"><h2>بيانات التصنيف</h2><div class="xf-g">
      <div class="xf-f"><label>الاسم <b>*</b></label><input type="text" name="name" required value="{{ old('name', $category->name) }}" placeholder="مثال: خاتم"></div>
      <div class="xf-f"><label>بادئة الكود (حروف إنجليزية) <b>*</b></label><input type="text" name="code_prefix" required maxlength="10" dir="ltr" value="{{ old('code_prefix', $category->code_prefix) }}" placeholder="RG"></div>
      <div class="xf-f"><label>نوع التتبّع</label><select name="tracking_mode" id="tm"><option value="serialized" @selected($tm === 'serialized')>قطعة مفردة</option><option value="weight_pool" @selected($tm === 'weight_pool')>ذهب بالوزن</option></select></div>
      <div class="xf-f" id="kf" @if ($tm !== 'weight_pool') hidden @endif><label>العيار</label><input type="text" inputmode="numeric" name="karat" value="{{ old('karat', $category->karat) }}" placeholder="21"></div>
      <label class="xf-ck full"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> التصنيف مفعّل</label></div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>document.addEventListener('DOMContentLoaded', function () { var t = document.getElementById('tm'), k = document.getElementById('kf'); t.addEventListener('change', function () { k.hidden = t.value !== 'weight_pool'; });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); document.getElementById('fC').requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; }); });</script>
@endpush
