{{-- V2 · قوالب الطباعة (المركز) — من التصميم المعتمد docs/design-proposals/settings/printing (SettingController::printing). --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    use App\Support\PrintDocumentTypes as T;
    $favTitle = 'قوالب الطباعة';
    $groups = T::grouped(true, array_keys($documentTypes));
    $canCreate = current_employee_can_route('print-templates.create');
    $canEdit = current_employee_can_route('print-templates.edit');
    $canDel = current_employee_can_route('print-templates.destroy');
@endphp

@section('title', 'قوالب الطباعة')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['قوالب الطباعة', null]],
    'titleHtml' => '<span class="sr-only">قوالب الطباعة</span>',
    'actsHtml' => $canCreate ? '<a href="'.route('print-templates.create').'" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew">'.S::ic('plus').' إنشاء تصميم <kbd class="dv-k" dir="ltr">Ins</kbd></a>' : '',
])
@endsection

@section('gk_keys')@if ($canCreate)<span><kbd dir="ltr">Ins</kbd> إنشاء تصميم</span>@endif @endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<style>.gk-root .pt-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:8px}.gk-root .pt-c{background:#fff;border:1px solid #b9c0cb}.gk-root .pt-c.off{opacity:.6}.gk-root .pt-h{display:flex;align-items:center;gap:6px;min-height:30px;padding:2px 10px;background:#f5f6f9;border-bottom:1px solid #e4e7ec}.gk-root .pt-h .lst-dim{margin-inline-start:auto;font-size:11px}.gk-root .pt-t{display:flex;align-items:center;gap:8px;padding:4px 10px;border-bottom:1px solid #eef0f4;font-size:12.5px}.gk-root .pt-t:last-child{border-bottom:0}.gk-root .pt-t .sp{flex:1}.gk-root .pt-e{padding:6px 10px;color:#8791a5;font-size:12px}.gk-root .pt-add{display:block;padding:4px 10px;font-size:12px;border-top:1px solid #eef0f4}</style>
<div class="x-ban">{!! S::ic('info', 15) !!}<span>اختر نوع المستند لعرض تصاميمه. التصميم <b>الافتراضي ★</b> هو ما يُطبع عند الضغط على «طباعة»، والمعاينة الحية في المحرر هي نفسها الطباعة الفعلية.</span></div>
<section class="x-card"><div class="x-tabs" id="gt">@foreach ($groups as $fk => $g)<button type="button" class="{{ $loop->first ? 'on' : '' }}" data-g="{{ $fk }}">{{ $g['label'] }} <b>{{ count($g['types']) }}</b></button>@endforeach</div>
<div class="x-pad">
@foreach ($groups as $fk => $g)
<div class="pt-g" data-g="{{ $fk }}" @if (! $loop->first) hidden @endif>
@foreach ($g['types'] as $type => $meta)
@php $tpls = $templatesByType->get($type, collect()); $active = $meta['active'] ?? false; @endphp
<div class="pt-c{{ $active ? '' : ' off' }}"><div class="pt-h">{!! S::ic('file', 15) !!}<b>{{ $meta['label'] }}</b><span class="lst-dim">@if (! $active)قريبًا @elseif ($tpls->isEmpty())لا يوجد تصميم بعد @else{{ $tpls->count() }} {{ $tpls->count() === 1 ? 'تصميم' : 'تصاميم' }}@endif</span></div>
@forelse ($tpls as $t)
<div class="pt-t"><span>{{ $t->name }}@if ($t->is_default) <span class="x-chip c-w">★ افتراضية</span>@endif</span><span class="sp"></span>
@if ($canEdit)<a class="x-lnk" href="{{ route('print-templates.edit', $t) }}">تعديل</a>@endif
@if ($canDel)<button class="x-lnk dng del" type="button" data-url="{{ route('print-templates.destroy', $t) }}" data-name="{{ $t->name }}">حذف</button>@endif</div>
@empty
@if ($active)<div class="pt-e">يُطبع بالتصميم الافتراضي للنظام</div>@endif
@endforelse
@if ($active && $canCreate)<a class="x-lnk pt-add" href="{{ route('print-templates.create', ['type' => $type]) }}">+ إضافة تصميم</a>@endif
</div>
@endforeach
</div>
@endforeach
</div><div class="x-foot"><span id="pc"></span></div></section>
<form id="fDel" method="POST" hidden>@csrf @method('DELETE')</form>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  var KEY = 'v2.printing.tab';
  function show(g) {
    if (!$('.pt-g[data-g="' + g + '"]')) g = $('#gt button').dataset.g;
    $$('#gt button').forEach(function (b) { b.classList.toggle('on', b.dataset.g === g); });
    $$('.pt-g').forEach(function (p) { p.hidden = p.dataset.g !== g; });
    var p = $('.pt-g[data-g="' + g + '"]'); $('#pc').textContent = p.children.length + ' نوع مستند · ' + $$('.pt-t', p).length + ' تصميم';
    try { localStorage.setItem(KEY, g); } catch (e) {}
  }
  $$('#gt button').forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.g); }); });
  show(location.hash.slice(1) || (function () { try { return localStorage.getItem(KEY); } catch (e) {} })() || $('#gt button').dataset.g);
  $$('.del').forEach(function (b) { b.addEventListener('click', function () {
    GkUi.confirm('حذف التصميم «' + b.dataset.name + '»؟', { ok: 'حذف', tone: 'danger' }).then(function (ok) { if (ok) { var f = $('#fDel'); f.action = b.dataset.url; f.submit(); } });
  }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Insert' && $('#bNew') && !dlgOpen() && !typing(e.target)) { e.preventDefault(); location.href = $('#bNew').href; } });
  GkNav.init({ root: '#page', modal: dlgOpen });
});
</script>
@endpush
