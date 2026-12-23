{{-- شريط القسم العلوي لصفحات «الإعدادات» V2 (10–18) — مطابق لـ docs/design-proposals/settings/_lib.cjs::page.
     المتغيرات: $crumb · $titleHtml (HTML) · $actsHtml (HTML) · $back (رابط|null) · $crumbs (اختياري: [[نص, رابط]] قبل الصفحة الأخيرة) --}}
@php use App\Support\V2SysIcons as I; @endphp
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#3a4a66" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('settings.general') }}" class="cmp-bar__sec" aria-label="الإعدادات"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 4h18v11H3z M8 20h8 M12 15v5 M7 9h6"></path></svg><span>الإعدادات</span></a>
    @foreach (($crumbs ?? []) as [$ct, $cu])<svg class="ui-icon cmp-bar__sep" width="14" height="14" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true" focusable="false"><path d="m15 6-6 6 6 6"></path></svg><a href="{{ $cu ?: '#' }}" class="cmp-bar__page">{{ $ct }}</a>@endforeach
    <svg class="ui-icon cmp-bar__sep" width="14" height="14" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true" focusable="false"><path d="m15 6-6 6 6 6"></path></svg><a href="#" class="cmp-bar__page" aria-current="page">{{ $crumb }}</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title">{!! $titleHtml !!}</h1></div><span class="cbt__sp"></span><div class="ui-page-header__actions cbt__acts" id="bar">{!! $actsHtml ?? '' !!}</div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg><span id="favT">للمفضلة</span></button>
  </div>
</nav>
