@extends('v2.layouts.gk')
{{-- V2 · أوزان أحجار قطعة معرض. $exhibition $product --}}
@include('v2.partials._xf')
@section('title', 'أوزان الأحجار — '.$product->item_code)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.products.index', $exhibition) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fS" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['القطع', route('exhibitions.products.index', $exhibition)], ['أحجار '.$product->item_code]], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fS" method="POST" action="{{ route('exhibitions.products.update-stones', [$exhibition, $product]) }}" style="display:contents">@csrf @method('PATCH')
    <section class="xf-card"><h2>{{ $product->name }} <span class="mono">{{ $product->item_code }}</span></h2><p class="xf-h">تُستخدم هذه الأوزان فقط لحساب «وزن الذهب الصافي» في خطابات الجمارك والمباحث، ولا تؤثر على وزن القطعة ({{ number_format($product->weight_g, 3) }} جم) ولا تكلفتها.</p>
      <div class="xf-g">
        @foreach (['diamond_weight' => 'وزن الألماس (جم)', 'colored_stone_weight' => 'وزن الحجر الملون (جم)', 'large_stone_weight' => 'وزن الحجر الكبير (جم)'] as $n => $l)
          <div class="xf-f"><label>{{ $l }}</label><input type="text" class="xn" inputmode="decimal" name="{{ $n }}" value="{{ old($n, $product->{$n}) }}"></div>
        @endforeach
      </div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')<script>document.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){e.preventDefault();document.getElementById('fS').requestSubmit();}else if(e.key==='Escape')location.href=document.getElementById('bBack').href;});</script>@endpush
