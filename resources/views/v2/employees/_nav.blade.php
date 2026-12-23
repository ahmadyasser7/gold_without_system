{{-- شريط القسم العلوي لصفحات الموظفين (مطابق لـ _common.cjs::nav).
     المتغيرات: $sec ('emp'|'set') · $crumbs [[نص, رابط|null]] · $titleHtml · $subText · $back (رابط الرجوع|null) · $actsHtml · $favTitle --}}
@php
    use App\Support\V2EmployeeData as D;
    $S = ['emp' => ['#475569', 'الموظفون', 'idcard'], 'set' => ['#3a4a66', 'الإعدادات', 'gear']][$sec ?? 'emp'];
@endphp
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:{{ $S[0] }}" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="{{ $S[1] }}">{!! D::ic($S[2], 16) !!}<span>{{ $S[1] }}</span></a>@foreach (($crumbs ?? []) as [$ct, $cu]){!! D::ic('back', 14, 2) !!}<a href="{{ $cu ?: '#' }}" class="cmp-bar__page">{{ $ct }}</a>@endforeach
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">@if (! empty($back))<a href="{{ $back }}" class="cbt__back" aria-label="رجوع" style="display:contents;color:inherit">{!! D::ic('back', 14, 2) !!}</a>@endif<div class="ui-page-header__titles"><h1 class="ui-page-header__title">{!! $titleHtml !!}</h1>@if (! empty($subText))<span class="ui-page-header__sub sr-only">{{ $subText }}</span>@endif</div><span class="cbt__sp"></span><div class="ui-page-header__actions cbt__acts" id="bar">{!! $actsHtml ?? '' !!}</div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="أضف هذه الصفحة إلى المفضلة">{!! D::ic('star', 16) !!}<span id="favT">للمفضلة</span></button>
  </div>
</nav>
