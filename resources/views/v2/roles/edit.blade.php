@extends('v2.layouts.gk')
{{-- V2 · صلاحيات دور. $role $pages $groups $actions $pageActions --}}
@include('v2.partials._xf')
@php $byGroup = collect($pages)->map(fn ($p, $k) => array_merge($p, ['key' => $k]))->groupBy('group'); @endphp
@section('title', 'صلاحيات الدور: '.$role->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('roles.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fRole" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ الصلاحيات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الموظفون', 'secUrl' => route('employees.index'), 'crumbs' => [['الأدوار والصلاحيات', route('roles.index')], [$role->name]], 'note' => $role->employees()->count().' موظف', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fRole" method="POST" action="{{ route('roles.update', $role) }}" style="display:contents">@csrf @method('PUT')
    <section class="xf-card"><h2>الدور</h2><div class="xf-g"><div class="xf-f"><label>اسم الدور <b>*</b></label><input type="text" name="name" required value="{{ old('name', $role->name) }}"></div></div></section>
    @foreach ($groups as $gk => $gl) @continue(! isset($byGroup[$gk]))
    <section class="xf-card"><h2>{{ $gl }}</h2>
      <table class="xf-t"><thead><tr><th>الصفحة</th>@foreach ($actions as $ak => $al)<th style="text-align:center">{{ $al }}</th>@endforeach</tr></thead><tbody>
      @foreach ($byGroup[$gk] as $pg)<tr><td><label class="xf-ck" style="margin:0"><input type="checkbox" data-row-toggle title="تحديد كل صلاحيات هذي الصفحة"> {{ $pg['label'] }}</label></td>
        @foreach ($actions as $ak => $al)<td style="text-align:center"><input type="checkbox" name="pages[{{ $pg['key'] }}][]" value="{{ $ak }}" data-rc @checked(in_array($ak, $pageActions[$pg['key']] ?? [], true))></td>@endforeach</tr>@endforeach</tbody></table></section>
    @endforeach
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-row-toggle]').forEach(function (t) { var cs = [].slice.call(t.closest('tr').querySelectorAll('[data-rc]')); function s() { t.checked = cs.every(function (c) { return c.checked; }); }
    t.addEventListener('change', function () { cs.forEach(function (c) { c.checked = t.checked; }); }); cs.forEach(function (c) { c.addEventListener('change', s); }); s(); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); document.getElementById('fRole').requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; });
});
</script>
@endpush
