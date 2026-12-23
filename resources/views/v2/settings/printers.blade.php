{{-- V2 · الطابعات — من docs/design-proposals/settings/printers (A-1-printers). المسارات الحالية دون تغيير:
     settings.printers.index/store/update/destroy. «جعلها افتراضية» = PUT update بنفس الاسم/الدقة مع is_default. --}}
@extends('v2.layouts.gk')
@php
    use App\Support\V2SysIcons as I;
    $canEdit = current_employee_can_route('settings.printers.update');
    $favTitle = 'الطابعات';
    $edit = request()->filled('edit') ? $printers->firstWhere('id', (int) request('edit')) : null;
    $dpis = [203 => '203 dpi — Zebra GK420T وأغلب طابعات الليبل المكتبية', 300 => '300 dpi', 600 => '600 dpi'];
@endphp
@section('title', 'الطابعات')
@push('head') @include('v2.settings._sys-css') @endpush

@section('gk_bar')
@include('v2.settings._sys-nav', [
    'crumb' => 'الطابعات',
    'titleHtml' => '<span class="sr-only">الطابعات</span> <span class="lst-count" id="cnt">'.$printers->count().' طابعات</span>',
    'actsHtml' => current_employee_can_route('settings.printers.store') ? '<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" data-dlg-open="dNew">'.I::ic('plus').' إضافة طابعة <kbd class="dv-k" dir="ltr">Ins</kbd></button>' : '',
])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
  <div class="x-ban">{!! I::ic('info', 15) !!}<span>الدقة (DPI) تحدد حجم النقطة عند الطباعة المباشرة (Zebra/ZPL) ليخرج الكرت بالمقاس الحقيقي. الطابعة الافتراضية تُختار تلقائيًا عند طباعة الكروت.</span></div>
  <section class="x-card"><h3>{!! I::ic('printer') !!}قائمة الطابعات</h3>
    <table class="ui-table lst-grid"><thead><tr><th class="w">الاسم</th><th>الدقة (DPI)</th><th>افتراضية</th><th>الحالة</th><th></th></tr></thead><tbody>
    @forelse ($printers as $p)
      <tr><td class="w"><b>{{ $p->name }}</b></td><td class="mono">{{ $p->dpi }} dpi</td>
        <td>@if ($p->is_default)<span class="x-chip c-w">★ افتراضية</span>@elseif ($canEdit)<form method="POST" action="{{ route('settings.printers.update', $p) }}" style="display:inline">@csrf @method('PUT')<input type="hidden" name="name" value="{{ $p->name }}"><input type="hidden" name="dpi" value="{{ $p->dpi }}"><input type="hidden" name="is_default" value="1">@if ($p->is_active)<input type="hidden" name="is_active" value="1">@endif<button class="x-lnk" type="submit">جعلها افتراضية</button></form>@else—@endif</td>
        <td>@if ($p->is_active)<span class="x-chip c-ok">مفعّلة</span>@else<span class="x-chip c-n">موقوفة</span>@endif</td>
        <td>@if ($canEdit)<button class="x-lnk" type="button" data-dlg-open="dEdit{{ $p->id }}">تعديل</button>@endif
          @if (current_employee_can_route('settings.printers.destroy')) · <form method="POST" action="{{ route('settings.printers.destroy', $p) }}" style="display:inline" data-confirm="هل تريد حذف الطابعة «{{ $p->name }}»؟" data-confirm-tone="danger">@csrf @method('DELETE')<button class="x-lnk dng" type="submit">حذف</button></form>@endif</td></tr>
    @empty
      <tr><td colspan="5" style="text-align:center;padding:22px 10px;color:#6b7893">لا توجد طابعات بعد — أضف طابعتك الحرارية (مثال: Zebra GK420T بدقة 203) لتفعيل الطباعة المباشرة بصفحة طباعة الكروت.</td></tr>
    @endforelse
    </tbody></table></section>
</div>@include('v2.settings._rail')</div></div></div>

{{-- حوار الإضافة --}}
<div class="ac-dlg" id="dNew" hidden @if ($errors->any() && old('_form') === 'new') data-auto @endif><form method="POST" action="{{ route('settings.printers.store') }}">@csrf<input type="hidden" name="_form" value="new">
  <h3>إضافة طابعة</h3><div class="b">
    <div class="full x-f"><label class="x-l">الاسم<i>*</i></label><input class="x-i" name="name" value="{{ old('_form') === 'new' ? old('name') : '' }}" required placeholder="مثال: طابعة الكروت الرئيسية (Zebra GK420T)"></div>
    <div class="full x-f"><label class="x-l">الدقة (DPI)</label><select class="x-i" name="dpi">@foreach ($dpis as $v => $t)<option value="{{ $v }}" @selected(old('_form') === 'new' ? old('dpi', 203) == $v : $v == 203)>{{ $t }}</option>@endforeach</select></div>
    <label class="full x-ck"><input type="checkbox" name="is_default" value="1" @checked(old('_form') === 'new' && old('is_default'))> اجعلها الطابعة الافتراضية</label>
  </div><div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-dlg-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
{{-- حوارات التعديل --}}
@foreach ($printers as $p)
<div class="ac-dlg" id="dEdit{{ $p->id }}" hidden><form method="POST" action="{{ route('settings.printers.update', $p) }}">@csrf @method('PUT')<input type="hidden" name="_form" value="edit{{ $p->id }}">
  <h3>تعديل: {{ $p->name }}</h3><div class="b">
    <div class="full x-f"><label class="x-l">الاسم<i>*</i></label><input class="x-i" name="name" value="{{ old('_form') === 'edit'.$p->id ? old('name') : $p->name }}" required></div>
    <div class="full x-f"><label class="x-l">الدقة (DPI)</label><select class="x-i" name="dpi">@foreach ($dpis as $v => $t)<option value="{{ $v }}" @selected($p->dpi == $v)>{{ $t }}</option>@endforeach @unless (isset($dpis[$p->dpi]))<option value="{{ $p->dpi }}" selected>{{ $p->dpi }} dpi</option>@endunless</select></div>
    <label class="x-ck"><input type="checkbox" name="is_default" value="1" @checked($p->is_default)> الطابعة الافتراضية</label>
    <label class="x-ck"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> مفعّلة</label>
  </div><div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ التعديلات <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-dlg-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
@endforeach
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ins</kbd> إضافة طابعة</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
  if (SYS) SYS.onIns = function () { openDlg('dNew'); };
  @if ($errors->any() && str_starts_with((string) old('_form'), 'edit')) openDlg('dEdit{{ (int) substr(old('_form'), 4) }}'); @elseif ($errors->any() && old('_form') === 'new') openDlg('dNew'); @endif
  @if ($edit) openDlg('dEdit{{ $edit->id }}'); @endif
  if (location.hash === '#new') openDlg('dNew');
});
</script>
@endpush
