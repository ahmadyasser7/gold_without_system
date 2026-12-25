<!DOCTYPE html>
@php
    // حدود السنة المالية لاختصار «السنة المالية» بمنتقي التواريخ (resources/js/date-picker.js)
    $dpFiscal = \App\Support\DatePickerContext::fiscalRange();
    $employee = current_employee();
    $userName = $employee?->name ?? auth()->user()->name;
    $wsName = workspace_display_name();
    $isMainWs = (bool) current_workspace()?->isMain();
    $pageTitle = trim($__env->yieldContent('title')) ?: 'لوحة التحكم';
    $v2Settings = $v2Settings ?? [];
    $v2SetIc = [
        'settings.general' => '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1M9 13h1m4 0h1M10 21v-4h4v4"/>',
        'settings.navigation' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'settings.numbering' => '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>',
        'settings.sales-defaults' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'settings.printing' => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/>',
        'settings.card-types.index' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h6"/>',
        'settings.card-designs.index' => '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.4A3.6 3.6 0 0 0 21 11c0-4.4-4-8-9-8z"/><circle cx="7.5" cy="11" r="1"/><circle cx="12" cy="7.5" r="1"/><circle cx="16.5" cy="11" r="1"/>',
        'settings.printers.index' => '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="9" rx="2"/><path d="M7 14h10v7H7z"/>',
        'settings.activity-log' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3 2"/>',
        'settings.ai-image-generation' => '<path d="m12 3 1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 16l.7 1.8L21.5 18.5l-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7z"/>',
        'settings.features' => '<path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'settings.backups' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        'workspaces.choose' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        '_' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
    ];
    $v2Alerts = $v2Alerts ?? collect();
    $v2Notes = $v2Notes ?? collect();
    $v2Palette = $v2Palette ?? [];
    $alertTotal = (int) $v2Alerts->sum('count');
    // نوافذ V2 (مثل غيارك): المضيف (v2.windows) يحمل الشريط ويعرض كل صفحة بـ iframe؛ الصفحة داخل iframe بلا شريط (المتصفح يرسل Sec-Fetch-Dest: iframe فنوفّر رسم الشريط وبياناته من الخادم)
    $useWindows = (bool) config('ui.v2_windows');
    $isHost = $__env->hasSection('v2_host');
    $framed = $useWindows && ! $isHost && request()->header('Sec-Fetch-Dest') === 'iframe';
    $toHost = $useWindows && ! $isHost && request()->isMethod('GET') && ! request()->ajax() && ! $__env->hasSection('v2_no_host');
@endphp
{{-- غلاف واجهة V2 (لوحة التحكم الجديدة): يُحمَّل تلقائيًا بدل layouts.app لمستخدمي V2 عبر App\Support\V2ViewFinder.
     يحافظ على كل ما تعتمد عليه الصفحات القديمة: @yield('content'/'title')، @stack('onboarding-steps') داخل <x-onboarding-tour>،
     #page-progress، x-toast / x-quick-item-search / x-confirm-dialog، data-confirm، data-dp-fiscal، قفل الإرسال المزدوج.
     resources/js/app.js يُحمَّل مرة واحدة هنا (لا تضفه في صفحات V2). --}}
<html lang="ar" dir="rtl" @if($dpFiscal) data-dp-fiscal="{{ $dpFiscal }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'لوحة التحكم') — {{ config('app.name') }}</title>
    @if ($toHost)
    {{-- صفحة فُتحت وحدها (رابط مباشر/تبويب متصفح جديد): تُسلَّم للمضيف ليعرضها بنافذة؛ داخل iframe تبقى كما هي. ?nohost=1 يعطّل ذلك لهذه الجلسة (للاختبار الآلي). --}}
    <script>try{if(/[?&]nohost=1/.test(location.search))sessionStorage.setItem('v2.nohost','1');if(window.top===window){if(!sessionStorage.getItem('v2.nohost')){document.documentElement.style.display='none';location.replace('{{ route('windows', [], false) }}?open='+encodeURIComponent(location.pathname+location.search))}}else{document.documentElement.classList.add('v2-framed')}}catch(e){}</script>
    @elseif ($framed)
    <script>document.documentElement.classList.add('v2-framed')</script>
    @endif
    <script>try{var z=parseInt(localStorage.getItem('v2.zoom'),10);var cb=parseInt(localStorage.getItem('v2.boost'),10);if(cb===1||cb===2)document.documentElement.dataset.colorBoost=cb;@if ($isHost)window.__v2Zoom=z;@else if(z>=70&&z<=150&&z!==100)document.documentElement.style.zoom=z/100;@endif}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/v2/base.css', 'resources/css/v2/ghyarak-host.css', 'resources/css/v2/shell.css', 'resources/js/v2/shell.js'])
    @stack('head')
</head>
<body class="v2b @if ($isHost) v2-host @endif min-h-screen font-sans text-[#1F2937] antialiased print:bg-white"
    data-v2-ws="{{ session('current_workspace_id') }}" data-v2-home="{{ route('dashboard') }}"@if ($isHost) data-v2-host="1"@endif>

    {{-- شريط تقدّم التنقّل بين الصفحات — منطقه في resources/js/app.js (bindPageProgress) --}}
    <div id="page-progress" class="fixed inset-x-0 top-0 z-[1000] h-[3px] origin-right scale-x-0 bg-gradient-to-l from-[#A8B0BB] to-[#E8EBEF] opacity-0 print:hidden"></div>

    {{-- جولة التعريف بالميزات — تظهر لو الصفحة سجّلت خطوات عبر @push('onboarding-steps') --}}
    <x-onboarding-tour />

    <div class="v2-top print:hidden">
        @unless ($framed)
        {{-- المضيف: نفس markup مضيف غيارك (cmp-top/cmp-win) — CSS من resources/css/v2/ghyarak-host.css بنطاق .gk-root.
             div.pv2 الداخلي مطلوب لأن القواعد المُصرَّفة تأتي بنمطين (.gk-root.pv2 x و .gk-root .pv2 x). zoom المضيف = 1 --}}
        <div class="gk-root cmp-host-doc pv2 cmp-d cmp-win" id="v2Host" data-text-scale="100"><div class="pv2">
        <nav class="cmp-top cmp-nav cmp-top--host" dir="rtl" aria-label="التنقل">
         <div class="cmp-top__bar" id="v2Bar">
          <a href="{{ route('dashboard') }}" class="cmp-top__brand" aria-label="لوحة التحكم" title="{{ config('app.name') }}">
           <span class="cmp-top__logo" aria-hidden="true"><svg class="ui-icon" width="22" height="22" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true" focusable="false"><path d="M6 3h12l4 6-10 12L2 9z"></path><path d="M11 3 8 9l4 12 4-12-3-6M2 9h20"></path></svg></span>
           <span class="cmp-top__brand-text"><b>{{ config('app.name') }}</b><small>لوحة التحكم</small></span>
          </a>
          <div class="cmp-win__strip" id="v2Tabs" role="tablist" aria-label="النوافذ المفتوحة">
           <div class="cmp-win__tab is-on" role="tab" aria-selected="true" tabindex="0" title="{{ $pageTitle }}" style="--h:#155eef" data-fallback><span class="cmp-win__dot"></span><span class="cmp-win__name">{{ $pageTitle }}</span></div>
           <button type="button" class="cmp-win__add" id="v2TabAdd" aria-label="نافذة جديدة" title="نافذة جديدة (Alt+T)"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></button>
          </div>
          <button type="button" class="cmp-top__search ease" id="v2Search" aria-label="بحث" title="ابحث أو انتقل إلى أي قسم (Ctrl+Shift+F)">
           <svg class="ui-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm9 3-4.3-4.3"></path></svg><span class="cmp-top__search-t">ابحث أو انتقل إلى أي قسم</span><kbd class="cmp-top__search-k" dir="ltr">Ctrl+Shift+F</kbd>
          </button>
          <div class="cmp-top__tools">
           <button type="button" class="ui-icon-btn ease cmp-top__fold" id="v2Fold" aria-expanded="true" aria-controls="cmp-top-folded" aria-label="الأدوات" title="الأدوات"><svg class="ui-icon" width="20" height="20" viewBox="0 0 24 24" stroke-width="2.4" aria-hidden="true" focusable="false"><path d="M5 12h.01M12 12h.01M19 12h.01"></path></svg>@if ($alertTotal > 0)<span class="ui-count-badge ui-icon-btn__badge cmp-top__fold-n">{{ $alertTotal > 99 ? '99+' : $alertTotal }}</span>@endif</button>
           <div class="cmp-top__panel" id="cmp-top-folded" role="group" aria-label="الأدوات">
            <a href="{{ route('dashboard') }}" class="ui-icon-btn ease" aria-label="لوحة التحكم" title="لوحة التحكم"><svg class="ui-icon" width="20" height="20" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"></path></svg></a>
            <a href="{{ route('releases') }}" class="ui-icon-btn ease cmp-top__news" aria-label="ما الجديد" title="ما الجديد — سجل الإصدارات (v{{ \App\Support\ReleaseNotes::current() }})"><svg class="ui-icon" width="20" height="20" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="m3 11 18-5v12L3 14v-3z M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg></a>
            <div class="cmp-disp" id="v2Aa" data-pop="aa">
             <button type="button" class="ui-icon-btn ease cmp-disp__tog" data-pb aria-haspopup="dialog" aria-expanded="false" aria-label="العرض" title="العرض"><span class="cmp-disp__ico" aria-hidden="true"><i>A</i><b>A</b></span></button>
             <div class="cmp-disp__pop" role="dialog" aria-label="العرض" hidden>
              <h3>العرض: حجم الخط</h3>
              <div class="cmp-disp__row"><span>حجم النص</span><span class="cmp-disp__size"><button type="button" class="cmp-disp__btn ease" data-zoom="10" aria-label="أكبر" title="أكبر">+</button><b dir="ltr" id="v2ZoomVal">100%</b><button type="button" class="cmp-disp__btn ease" data-zoom="-10" aria-label="أصغر" title="أصغر">−</button></span></div>
              <div>
               <div class="cmp-disp__row" style="margin-bottom:6px"><span>تقوية الألوان</span></div>
               <div class="cmp-disp__seg" role="group" aria-label="تقوية الألوان">
                <button type="button" class="ease" data-boost="0" aria-pressed="true">عادية</button>
                <button type="button" class="ease" data-boost="1" aria-pressed="false">قوية</button>
                <button type="button" class="ease" data-boost="2" aria-pressed="false">أقوى</button>
               </div>
              </div>
              <button type="button" class="cmp-disp__btn ease" data-zoom="0" style="width:100%">إعادة (100%)</button>
             </div>
            </div>
            <div class="pv2-pop-wrap" data-pop="help" style="position:relative">
             <button type="button" class="ui-icon-btn ease cmp-top__help" data-pb aria-haspopup="dialog" aria-expanded="false" aria-label="التعليمات" title="اختصارات لوحة المفاتيح"><svg class="ui-icon" width="21" height="21" viewBox="0 0 24 24" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M9.3 9.2a2.8 2.8 0 0 1 5.4 1c0 1.9-2.7 2.4-2.7 4 M12 17.3v.2"></path></svg></button>
             <div class="pv2-pop hpop" role="dialog" aria-label="اختصارات لوحة المفاتيح" hidden>
              <div class="al-hd">اختصارات لوحة المفاتيح</div>
              <div class="al-keys">
               <div><kbd dir="ltr">Ctrl+Shift+F</kbd> بحث شامل في الصفحات</div>
               <div><kbd>/</kbd> بحث عن قطعة / عميل / فاتورة</div>
               <div><kbd dir="ltr">Alt+T</kbd> نافذة جديدة</div>
               <div><kbd>Esc</kbd> إغلاق القوائم والنوافذ</div>
               <div><kbd>↑ ↓</kbd> تنقل داخل القوائم</div>
              </div>
             </div>
            </div>
            <div class="pv2-pop-wrap" data-pop="alerts" style="position:relative">
             <button type="button" class="ui-icon-btn ease pv2-top__bell" data-pb aria-haspopup="dialog" aria-expanded="false" title="التنبيهات"><svg class="ui-icon" width="21" height="21" viewBox="0 0 24 24" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="M12 8v5M12 16.5h.01M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path></svg><span class="sr-only">التنبيهات</span>@if ($alertTotal > 0)<span class="ui-count-badge ui-icon-btn__badge">{{ $alertTotal > 99 ? '99+' : $alertTotal }}</span>@endif</button>
             <div class="pv2-pop hpop" role="dialog" aria-label="التنبيهات" hidden>
              <div class="al-hd"><span>يحتاج انتباه</span>@if ($alertTotal > 0)<em class="al-n">{{ $alertTotal > 99 ? '99+' : $alertTotal }}</em>@endif</div>
              @forelse ($v2Alerts as $alert)
               <a class="al-i al-row" href="{{ $alert['url'] }}" data-stop2><span class="al-ic al-ic--warn"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v5M12 16.5h.01M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path></svg></span><span class="al-tx"><b>{{ $alert['label'] }}</b></span><em class="al-n">{{ $alert['count'] }}</em></a>
              @empty
               <div class="al-em">لا توجد تنبيهات حاليًا</div>
              @endforelse
             </div>
            </div>
            <div class="pv2-pop-wrap" data-pop="notes" style="position:relative">
             <button type="button" class="ui-icon-btn ease pv2-top__bell" data-pb aria-haspopup="dialog" aria-expanded="false" title="آخر العمليات"><svg class="ui-icon" width="21" height="21" viewBox="0 0 24 24" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9zM10 20a2 2 0 0 0 4 0"></path></svg><span class="sr-only">آخر العمليات</span></button>
             <div class="pv2-pop hpop" role="dialog" aria-label="آخر العمليات" hidden>
              <div class="al-hd"><span>آخر العمليات</span></div>
              @forelse ($v2Notes as $log)
               @php($alK = in_array($log->action, ['created', 'updated', 'deleted'], true) ? $log->action : 'other')
               <div class="al-i al-row" tabindex="0" data-stop2>
                <span class="al-ic al-ic--{{ $alK }}"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if ($alK === 'created')<path d="M12 5v14M5 12h14"/>@elseif ($alK === 'updated')<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>@elseif ($alK === 'deleted')<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>@else<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@endif</svg></span>
                <span class="al-tx">
                 <b>{{ $log->actionLabel() }}{{ $log->subjectLabel() ? ' '.$log->subjectLabel() : '' }}<small>{{ $log->created_at?->format('m/d H:i') }}</small></b>
                 <span>{{ \Illuminate\Support\Str::limit((string) $log->description, 60) }} · {{ $log->employee?->name ?? '—' }}</span>
                </span>
               </div>
              @empty
               <div class="al-em">لا توجد عمليات لعرضها</div>
              @endforelse
              @if ($v2Notes->isNotEmpty() && \Illuminate\Support\Facades\Route::has('settings.activity-log'))
               <a class="al-i al-more" href="{{ route('settings.activity-log') }}" data-stop2>عرض سجل العمليات كاملًا</a>
              @endif
             </div>
            </div>
            @if (count($v2Settings))
            <div class="pv2-pop-wrap" data-pop="settings" style="position:relative">
             <button type="button" class="ui-icon-btn ease" data-pb aria-haspopup="dialog" aria-expanded="false" title="الإعدادات" aria-label="الإعدادات"><svg class="ui-icon" width="20" height="20" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"></path></svg></button>
             <div class="pv2-pop hpop" role="dialog" aria-label="الإعدادات" hidden>
              <div class="al-hd">{{ $isMainWs ? 'إعدادات الإدارة العامة' : 'الإعدادات' }}</div>
              @foreach ($v2Settings as $row)
               <a class="al-i al-i--ic{{ request()->routeIs($row['route'].'*') ? ' is-cur' : '' }}" href="{{ $row['url'] }}" data-stop2><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" fill="none" aria-hidden="true" focusable="false">{!! $v2SetIc[$row['route']] ?? $v2SetIc['_'] !!}</svg><b>{{ $row['label'] }}</b></a>
              @endforeach
             </div>
            </div>
            @endif
           </div>
           <div class="cmp-top__user" data-pop="usr" style="position:relative">
            <button type="button" class="cmp-top__who ease" id="v2UserBtn" data-pb aria-haspopup="true" aria-expanded="false" aria-label="قائمة المستخدم">
             <span class="pv2-top__avatar" aria-hidden="true">{{ mb_substr($userName, 0, 1) }}</span>
             <span class="pv2-top__who"><span class="cmp-nav__who-name">{{ $userName }}</span><small class="cmp-nav__who-role">{{ $v2Role ?? '' }}</small></span>
             <svg class="ui-icon cmp-top__chev" width="14" height="14" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true" focusable="false"><path d="m15 6-6 6 6 6"></path></svg>
            </button>
            <div class="cmp-top__menu" id="v2UserMenu" hidden>
             <div class="cmp-top__menu-head"><span class="pv2-top__avatar" aria-hidden="true">{{ mb_substr($userName, 0, 1) }}</span><span><b>{{ $userName }}</b><small>{{ $v2Role ?? '' }} · {{ $wsName }}</small></span></div>
             <div class="cmp-top__menu-rows">
              <a href="{{ route('workspaces.choose') }}" data-stop2><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 21V5l8-2 8 2v16 M9 9h.01 M15 9h.01 M9 13h.01 M15 13h.01 M10 21v-4h4v4"></path></svg>تبديل مساحة العمل</a>
              @if (\Illuminate\Support\Facades\Route::has('settings.activity-log') && current_employee_can_route('settings.activity-log') && ! $isMainWs)
               <a href="{{ route('settings.activity-log') }}" data-stop2><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M3 21a7 7 0 0 1 10-6.3 M18 13l4 1.5V17c0 2.5-1.8 3.8-4 4.5-2.2-.7-4-2-4-4.5v-2.5z"></path></svg>سجل العمليات</a>
              @endif
             </div>
             <div class="cmp-top__strip">
              <a href="{{ route('releases') }}" class="cmp-top__sb" aria-label="ما الجديد" data-tip="ما الجديد" data-stop2><svg class="ui-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"></path></svg></a>
              <button type="button" class="cmp-top__sb" id="v2Fullscreen" aria-label="ملء الشاشة" data-tip="ملء الشاشة" data-stop2><svg class="ui-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M8 3H5a2 2 0 0 0-2 2v3 M21 8V5a2 2 0 0 0-2-2h-3 M3 16v3a2 2 0 0 0 2 2h3 M16 21h3a2 2 0 0 0 2-2v-3"></path></svg></button>
             </div>
             <a href="{{ route('logout') }}" class="cmp-top__out" id="v2Logout" data-tip="تسجيل الخروج" data-stop2><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"></path></svg>تسجيل الخروج</a>
            </div>
           </div>
          </div>
          <button type="button" class="cmp-top__hide ease" id="v2Hide" aria-expanded="true" aria-label="إخفاء الشريط" title="إخفاء الشريط"><svg class="ui-icon" width="14" height="14" viewBox="0 0 24 24" stroke-width="2.4" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6"></path></svg></button>
         </div>
        </nav>
        <form method="POST" action="{{ route('logout') }}" id="v2LogoutForm" hidden>@csrf</form>
        </div>
        {{-- لوحة البحث الشامل (Ctrl+Shift+F): cmp-jump من غيارك --}}
        <div class="cmp-jump" id="v2Jump" hidden>
         <div class="cmp-jump__scrim" aria-hidden="true"></div>
         <div class="cmp-jump__box" role="dialog" aria-modal="true" aria-label="ابحث أو انتقل إلى أي قسم">
          <div class="cmp-jump__in"><svg class="ui-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-4-4"></path></svg>
           <input type="text" id="v2Q" placeholder="ابحث أو انتقل إلى أي قسم" aria-label="ابحث أو انتقل إلى أي قسم" autocomplete="off" role="combobox" aria-expanded="true" aria-controls="v2Res"><kbd>Esc</kbd></div>
          <div class="cmp-jump__tabs" role="tablist" id="v2JT"></div>
          <div class="cmp-jump__list" id="v2Res" role="listbox"></div>
          <div class="cmp-jump__keys" aria-hidden="true"><span><kbd>↑</kbd><kbd>↓</kbd><span>تنقّل</span></span><span><kbd>Enter</kbd><span>فتح</span></span><span><kbd>Esc</kbd><span>إغلاق</span></span></div>
         </div>
        </div>
        </div>
        @endunless

        @unless ($__env->hasSection('v2_bare'))
        <div class="v2">
        {{-- رأس الصفحة: العنوان + المفضلة + أزرار الصفحة (@section('v2_actions')) --}}
        <div class="ph">
            <span class="secn">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>{{ $pageTitle }}
            </span>
            <span class="sp"></span>
            <button class="btn fav" type="button" id="v2FavBtn" title="إضافة هذه الصفحة إلى المفضلة" aria-pressed="false">☆ المفضلة</button>
            @yield('v2_actions')
        </div>
        </div>
        @endunless
    </div>

    <x-toast />
    <x-quick-item-search />
    <x-confirm-dialog />
    <button type="button" data-open-quick-search id="v2OpenQuick" hidden></button>

    <main class="v2-main print:p-0">
        @yield('content')
    </main>

    @yield('v2_foot')

    {{-- رسالة عائمة --}}
    <div class="v2 print:hidden"><div class="toastx" id="v2Toast"></div></div>
    <script type="application/json" id="v2PaletteData">@json($v2Palette)</script>

    @stack('v2_scripts')

    @include('v2.layouts.partials._submit-guard')
    @include('v2.partials._smart-select')
    @include('v2.partials._dialog-nav')
</body>
</html>
