{{-- V2 · اختيار نوع التصميم — من التصميم المعتمد docs/design-proposals/settings/template-type (PrintTemplateController::create بدون type). --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $favTitle = 'اختر نوع التصميم';
@endphp

@section('title', 'اختر نوع التصميم')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['قوالب الطباعة', route('settings.printing')], ['اختر نوع التصميم', null]],
    'titleHtml' => '<span class="sr-only">اختر نوع التصميم</span>',
    'actsHtml' => '<a href="'.route('settings.printing').'" class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack">'.S::ic('chev').' قوالب الطباعة</a>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> رجوع</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<style>.gk-root .tt-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px}.gk-root .tt{display:flex;align-items:center;gap:8px;padding:8px 10px;background:#fff;border:1px solid #b9c0cb;cursor:pointer;min-height:44px;text-decoration:none;color:inherit}.gk-root .tt:hover,.gk-root .tt:focus-visible{border-color:#3a4a66;background:#f6f8fb;outline:none}.gk-root .tt b{display:block;font-size:12.5px}.gk-root .tt small{color:#6b7893;font-size:11.5px}.gk-root .tt .ti{width:30px;height:30px;display:grid;place-items:center;background:#eef1f6;color:#3a4a66;flex:none}</style>
@foreach ($documentGroups as $family => $group)
<section class="x-card"><h3>{!! S::ic('file') !!}{{ $group['label'] }}<span class="sp"></span><span class="x-n">{{ count($group['types']) }} نوع</span></h3><div class="x-pad"><div class="tt-g">
@foreach ($group['types'] as $type => $meta)
<a class="tt" href="{{ route('print-templates.create', ['type' => $type]) }}"><span class="ti">{!! S::ic('file', 16) !!}</span><span><b>{{ $meta['label'] }}</b><small>تصميم جديد</small></span></a>
@endforeach
</div></div></section>
@endforeach
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dlgOpen() && !typing(e.target)) { location.href = $('#bBack').href; } });
  GkNav.init({ root: '#page', stops: '#page a.tt', modal: dlgOpen });
});
</script>
@endpush
