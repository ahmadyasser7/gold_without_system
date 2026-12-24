@extends('v2.layouts.gk')
{{-- V2 · إنشاء/تعديل محل. $shop --}}
@include('v2.partials._xf')
@php $edit = $shop->exists; @endphp
@section('title', $edit ? 'تعديل المحل' : 'إنشاء محل')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ $edit ? route('main.shops.show', $shop) : route('main.shops.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($edit)<form method="POST" action="{{ route('main.shops.destroy', $shop) }}" data-confirm="حذف المحل بكل أفرعه وعقوده؟" style="display:inline">@csrf @method('DELETE')<button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">حذف المحل</button></form>@endif
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fS" class="ui-btn ui-btn--primary fsa-act lst-b">{{ $edit ? 'حفظ' : 'التالي: رسم المخطط' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); $cr = [['المحلات والأفرع', route('main.shops.index')]]; if ($edit) { $cr[] = [$shop->name, route('main.shops.show', $shop)]; } $cr[] = [$edit ? 'تعديل' : 'جديد']; @endphp
@include('v2.partials._bar', ['sec' => 'الإدارة العامة', 'secUrl' => route('main.shops.index'), 'crumbs' => $cr, 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fS" method="POST" action="{{ $edit ? route('main.shops.update', $shop) : route('main.shops.store') }}" style="display:contents">@csrf @if ($edit) @method('PUT') @endif
    <section class="xf-card"><h2>بيانات المحل</h2>@unless ($edit)<p class="xf-h">بعد الحفظ تنتقل لرسم المخطط وتحديد الأفرع.</p>@endunless<div class="xf-g">
      <div class="xf-f"><label>اسم المحل <b>*</b></label><input name="name" required value="{{ old('name', $shop->name) }}"></div>
      <div class="xf-f"><label>المدينة / الحي</label><input name="city" value="{{ old('city', $shop->city) }}"></div>
      <div class="xf-f"><label>العنوان</label><input name="address" value="{{ old('address', $shop->address) }}"></div>
      <div class="xf-f"><label>المساحة الإجمالية (م²)</label><input name="area" type="text" class="xn" inputmode="decimal" value="{{ old('area', $shop->area) }}"></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" rows="3">{{ old('notes', $shop->notes) }}</textarea></div></div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); document.getElementById('fS').requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; }); });</script>
@endpush
