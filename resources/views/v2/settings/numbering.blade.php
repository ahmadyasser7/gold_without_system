{{-- V2 · ترقيم المستندات — من التصميم المعتمد docs/design-proposals/settings/numbering (SettingController::numbering/updateNumbering). --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $favTitle = 'ترقيم المستندات';
    $prefixes = $setting->document_number_prefixes ?? [];
    $year = now()->year;
    $total = 0;
@endphp

@section('title', 'ترقيم المستندات')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['ترقيم المستندات', null]],
    'titleHtml' => '<span class="sr-only">ترقيم المستندات</span> <span class="lst-count" id="cnt"></span>',
    'actsHtml' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bReset">'.S::ic('undo').' استعادة الافتراضي</button><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.S::ic('check').' حفظ التغييرات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<form id="sform" method="POST" action="{{ route('settings.numbering.update') }}" class="x-main" novalidate>
@csrf
@method('PUT')
<div class="x-ban ok">{!! S::ic('lock', 15) !!}<span><b>الترقيم الضريبي محمي.</b> فواتير البيع ومرتجعاتها متتابعة بلا فجوات. تغيير البادئة يسري على المستندات <b>الجديدة فقط</b>، وتبقى السابقة بأرقامها.</span><span style="flex:1"></span><span class="x-chip c-w x-dirty">تغييرات غير محفوظة</span></div>
<section class="x-card"><div style="max-height:calc((100vh - 230px) / .92);overflow:auto"><table class="ui-table lst-grid"><thead><tr><th class="w">المستند</th><th>البادئة</th><th>مثال على الرقم</th><th></th></tr></thead><tbody>
@foreach (\App\Support\DocumentNumberingKeys::GROUPS as $groupName => $keys)
    @php if (! current_workspace_is_no_stock()) { unset($keys['price_quote'], $keys['price_quote_return']); } @endphp
    <tr class="g"><td colspan="4">{{ $groupName }} <span class="lst-dim">· {{ count($keys) }}</span></td></tr>
    @foreach ($keys as $key => [$label, $default])
    @php $total++; $val = old($key, $prefixes[$key] ?? $default); @endphp
    <tr><td class="w">{{ $label }}@if ($key === 'sales_invoice' || $key === 'sales_return') <span class="x-chip c-n" title="الرقم الضريبي محمي">{!! S::ic('lock', 11) !!} متسلسل بلا فجوات</span>@endif</td>
    <td><input class="x-i mono pfx" name="{{ $key }}" value="{{ $val }}" maxlength="20" dir="ltr" style="width:96px" data-def="{{ $default }}" data-orig="{{ $val }}"></td>
    <td class="mono nx" dir="ltr">{{ $val }}-{{ $year }}-000001</td>
    <td><button class="x-lnk rs" type="button">افتراضي</button></td></tr>
    @error($key)<tr><td colspan="4"><p class="x-err">{{ $message }}</p></td></tr>@enderror
    @endforeach
@endforeach
</tbody></table></div><div class="x-foot"><span>{{ $total }} نوع مستند</span><span class="sp"></span><span>الصيغة: البادئة-السنة-تسلسل من 6 خانات</span></div></section>
</form>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  var YEAR = {{ $year }};
  $('#cnt').textContent = '{{ $total }} نوع';
  function paint(i) { var r = i.closest('tr'); r.querySelector('.nx').textContent = (i.value || '—') + '-' + YEAR + '-000001'; }
  $$('.pfx').forEach(function (i) { i.addEventListener('input', function () { paint(i); }); });
  $$('.rs').forEach(function (b) { b.addEventListener('click', function () { var i = b.closest('tr').querySelector('.pfx'); i.value = i.dataset.def; paint(i); markDirty(); }); });
  $('#bSave').addEventListener('click', function () { SFORM.requestSubmit(); });
  $('#bReset').addEventListener('click', function () { $$('.pfx').forEach(function (i) { i.value = i.dataset.def; paint(i); }); markDirty(); GkUi.toast('أُعيدت البادئات الافتراضية — احفظ للتأكيد'); });
  GkNav.init({ root: '#sform', modal: dlgOpen });
});
</script>
@endpush
