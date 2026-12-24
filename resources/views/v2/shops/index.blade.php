@extends('v2.layouts.gk')
{{-- V2 · المحلات والأفرع. $shops $owned $rented $monthlyRent $dueCount --}}
@include('v2.partials._xf')
@section('title', 'المحلات والأفرع')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('main.shops.create') }}">إنشاء محل جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الإدارة العامة', 'secUrl' => route('main.shops.index'), 'crumbs' => [['المحلات والأفرع']], 'count' => $shops->count(), 'countLabel' => 'محل', 'note' => 'مملوك '.$owned.' · مؤجَّر '.$rented.' · إيجار شهري '.number_format($monthlyRent, 2).($dueCount ? ' · '.$dueCount.' دفعة مستحقة' : ''), 'acts' => $acts])
@endsection
@section('gk_main')
@push('head')<style>.gk-root .sh-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;max-width:1100px;margin-inline:auto;width:100%}.gk-root .sh-c{display:block;background:#fff;border:1px solid var(--c-line);border-radius:6px;padding:12px;color:inherit;text-decoration:none}.gk-root .sh-c:hover{border-color:#8fb3d9}.gk-root .sh-c svg{width:100%;height:140px;background:#f7f9fb;border-radius:4px;margin:8px 0}</style>@endpush
<div class="cmp-sub xf-page" id="page">
  @if (session('status'))<div class="xf-err" style="background:#ecfdf5;border-color:#a7f3d0;color:#065f46">{{ session('status') }}</div>@endif
  @if ($shops->isEmpty())<section class="xf-card" style="text-align:center"><h2>لا توجد محلات بعد</h2><p class="xf-h">أنشئ محلًا، ارسم مخططه، وحدّد أفرعه بين مملوك ومؤجَّر.</p><a class="ui-btn ui-btn--primary fsa-act lst-b" href="{{ route('main.shops.create') }}">+ إنشاء أول محل</a></section>
  @else<div class="sh-g">
    @foreach ($shops as $shop) @php $oc = $shop->branches->where('type', 'owned')->count(); $rc = $shop->branches->where('type', 'rented')->count(); $mx = max(1, $shop->branches->max(fn ($b) => $b->x + $b->w)); $my = max(1, $shop->branches->max(fn ($b) => $b->y + $b->h)); @endphp
      <a class="sh-c" href="{{ route('main.shops.show', $shop) }}"><div style="display:flex;justify-content:space-between"><b>{{ $shop->name }}</b><span class="xf-h">{{ $shop->city }}</span></div>
        <svg viewBox="-10 -10 {{ $mx + 20 }} {{ $my + 20 }}" role="img" aria-label="مخطط {{ $shop->name }}">@foreach ($shop->branches as $b)<rect x="{{ $b->x }}" y="{{ $b->y }}" width="{{ $b->w }}" height="{{ $b->h }}" fill="{{ $b->isRented() ? '#FFE2BF' : '#CFE6D6' }}" stroke="#1B2420" stroke-width="{{ max(2, round(max($mx, $my) / 150)) }}"/>@endforeach</svg>
        <div class="xf-h">{{ $oc }} مملوك · {{ $rc }} مؤجَّر</div></a>
    @endforeach</div>@endif
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ins</kbd> محل جديد</span>@endsection
@push('v2_scripts')<script>document.addEventListener('keydown',function(e){if(e.key==='Insert'&&!/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)){e.preventDefault();document.getElementById('bNew').click()}});</script>@endpush
