@extends('v2.layouts.gk')

@section('title', 'لوحة التحكم')

@php
    // $can/$inventory/$sales/... تأتي من DashboardController (مقيّدة بالصلاحيات). التنبيهات تُفلتر هنا حسب صلاحيات الموظف
    // (AlertService::build() الخام يعدّ كل المسودات دون نظر للصلاحيات، فلا نستخدم $alerts القادم من الكنترولر).
    $alerts = app(\App\Services\AlertService::class)->buildForEmployee();
    $d = \App\Support\V2DashboardData::build($can, $inventory, $sales, $purchases, $cashBalance, $parties, $activeExhibitions, $activeReservations);
    $ico = fn (string $path, int $s = 16, $w = '1.8') => '<svg class="ui-icon" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" stroke-width="'.$w.'" aria-hidden="true" focusable="false"><path d="'.$path.'"></path></svg>';
    $alertIco = [
        'receipt' => 'M8 6h13 M8 12h13 M8 18h13 M3.5 6h.01 M3.5 12h.01 M3.5 18h.01',
        'shopping-cart' => 'M3 4h2l2.4 11h11l2-8H6.3 M9 20.5h.01 M18 20.5h.01',
        'tag' => 'M21 8l-9-5-9 5 9 5 9-5z M3 8v8l9 5 9-5V8 M12 13v8',
        'timer' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3 2',
    ];
@endphp

@push('head')
    @vite(['resources/css/v2/dashboard.css'])
@endpush
@push('v2_scripts')
    @vite(['resources/js/v2/dashboard.js'])
@endpush

@section('gk_main')
<div class="cmp-sub" id="page">
<div class="cmp-ctl" dir="rtl">
 <div class="cmp-g" data-home-g>
  @if (count($d['pills']))
  <section class="cmp-g__gear" aria-label="ناقل الحركة"><h2>ناقل الحركة<br><span>اختر وانطلق</span></h2>
   <div class="cmp-g__track" role="toolbar" aria-label="ناقل الحركة" data-g-gear style="--n: {{ count($d['pills']) }}">
    @foreach ($d['pills'] as $i => $p)
     <a class="cmp-g__stop{{ $i === 0 ? ' is-sel' : '' }}" href="{{ $p['url'] }}" data-stop data-alt="{{ $i + 1 }}" data-g-n="{{ $i + 1 }}" style="--sec: {{ $p['color'] }}"><span class="cmp-g__k">{{ $i + 1 }}</span><span class="cmp-g__t"><b>{{ $p['label'] }}</b><small dir="ltr">Alt+{{ $i + 1 }}</small></span></a>
    @endforeach
   </div></section>
  @endif
  @if (count($d['quick']))
  <section class="cmp-g__qa" aria-label="الدخول السريع"><h2>الدخول السريع<br><span>صفحات شائعة</span></h2>
   <div class="cmp-g__qrow" data-g-quick>
    @foreach ($d['quick'] as $q)
     <a href="{{ $q['url'] }}" data-stop style="--sec: {{ $q['color'] }}"><b>{{ $q['label'] }}</b><span class="cmp-g__m" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 18l-6-6 6-6"/></svg></span></a>
    @endforeach
   </div></section>
  @endif
  <section class="cmp-g__secs" aria-label="الأقسام">
   @foreach ($d['cards'] as $c)
   <article class="cmp-g__sc" style="--sec: {{ $c['color'] }}" tabindex="0" data-stop data-href="{{ $c['url'] }}"><h3><span class="cmp-g__ic">{!! $ico($c['d']) !!}</span><a href="{{ $c['url'] }}" class="cmp-g__name" tabindex="-1">{{ $c['label'] }}</a><em>{{ $c['count'] }} {{ $c['count'] > 10 ? 'صفحة' : ($c['count'] > 2 ? 'صفحات' : 'صفحة') }}</em></h3><div class="cmp-g__pl">@foreach ($c['chips'] as $chip)<a href="{{ $chip['url'] }}" tabindex="-1">{{ $chip['label'] }}</a>@endforeach @if ($c['more'] > 0)<a href="{{ $c['url'] }}" class="is-m" tabindex="-1">+{{ $c['more'] }}</a>@endif</div></article>
   @endforeach
  </section>
 </div>
 <div class="p56u-home"><div class="p56u-top">
  <section class="ui-card p56u-att" aria-labelledby="p56u-att-h"><div class="p56u-between"><div class="p56u-row"><span class="ui-hico" aria-hidden="true">{!! $ico('M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0', 18) !!}</span><h2 id="p56u-att-h" class="ui-table__title">تحتاج انتباهك</h2>@if ($alerts->count())<span class="ui-chip ui-chip--alert">{{ $alerts->count() }} {{ $alerts->count() > 2 ? 'أمور' : 'أمر' }}</span>@endif</div></div>
   <ul class="p56u-atts">
    @forelse ($alerts as $a)
    <li class="p56u-att__row is-warn"><span class="p56u-att__ico" aria-hidden="true">{!! $ico($alertIco[$a['icon'] ?? ''] ?? $alertIco['receipt'], 18) !!}</span><span class="p56u-att__t"><b>{{ $a['count'] }} {{ $a['label'] }}</b></span><a href="{{ $a['url'] }}" class="ui-btn ui-btn--soft ui-btn--sm" data-stop>عرض</a></li>
    @empty
    <li class="p56u-att__row"><span class="p56u-att__t"><b>لا شيء يحتاج انتباهك الآن</b></span></li>
    @endforelse
   </ul></section>
  <section class="ui-card p56u-favbox" aria-labelledby="p56u-fav-h"><div class="p56u-between"><div class="p56u-row"><span class="ui-hico" aria-hidden="true">{!! $ico('M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z', 18) !!}</span><h2 id="p56u-fav-h" class="ui-table__title">المفضلة</h2></div></div>
   <div class="p56u-favs" id="v2Favs"><div class="p56u-fav p56u-fav--add"><span class="p56u-fav__ico" aria-hidden="true">{!! $ico('M12 5v14M5 12h14', 18, '2') !!}</span><span><b>أضف اختصارًا</b><small>أو اضغط «☆ المفضلة» في رأس أي صفحة</small></span></div></div></section>
 </div></div>
</div>
</div>
@endsection
