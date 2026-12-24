{{-- شريط علوي مشترك لصفحات V2. المتغيرات: $sec (اسم القسم)، $secUrl، $crumbs [[نص, رابط?]…] (الأخير = الصفحة الحالية)، $count? $countLabel?، $note?، $acts (HTML أزرار) --}}
@php $secUrl = $secUrl ?? route('dashboard'); @endphp
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ $secUrl }}" class="cmp-bar__sec" aria-label="{{ $sec }}"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>{{ $sec }}</span></a>
    @foreach ($crumbs as $i => $c)
      <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i>@if (! empty($c[1]) && $i < count($crumbs) - 1)<a href="{{ $c[1] }}" class="cmp-bar__page">{{ $c[0] }}</a>@else<span class="cmp-bar__page" aria-current="page">{{ $c[0] }}</span>@endif
    @endforeach
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">{{ end($crumbs)[0] }}</span>@isset($count) <span class="lst-count"><b class="mono">{{ $count }}</b>{{ $countLabel ?? '' }}</span>@endisset @isset($note)<span class="lst-note">{{ $note }}</span>@endisset</h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">{!! $acts ?? '' !!}</div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
