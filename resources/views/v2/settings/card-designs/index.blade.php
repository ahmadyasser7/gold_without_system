{{-- V2 · تصميم كروت القطع (القائمة) — من docs/design-proposals/settings/card-designs (A-1-card-designs).
     مسارات حالية دون تغيير: settings.card-designs.index/store/update/destroy/import/builder. المتغيرات: $cardDesigns, $otherBranches. --}}
@extends('v2.layouts.gk')
@php
    use App\Support\V2SysIcons as I;
    $favTitle = 'تصميم كروت القطع';
    $mm = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $edit = request()->filled('edit') ? $cardDesigns->firstWhere('id', (int) request('edit')) : null;
    $canStore = current_employee_can_route('settings.card-designs.store');
    $actsHtml = '';
    if ($otherBranches->isNotEmpty() && current_employee_can_route('settings.card-designs.import')) $actsHtml .= '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImp" data-dlg-open="dImp">'.I::ic('download').' استدعاء من فرع آخر</button>';
    if ($canStore) $actsHtml .= '<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" data-dlg-open="dNew">'.I::ic('plus').' تصميم جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>';
    $form = old('_form');
@endphp
@section('title', 'تصميم كروت القطع')
@push('head') @include('v2.settings._sys-css') @endpush

@section('gk_bar')
@include('v2.settings._sys-nav', ['crumb' => 'تصميم كروت القطع', 'titleHtml' => '<span class="sr-only">تصميم كروت القطع</span> <span class="lst-count" id="cnt">'.$cardDesigns->count().' تصاميم</span>', 'actsHtml' => $actsHtml])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
  <section class="x-card"><h3>{!! I::ic('tag') !!}قائمة التصاميم</h3>
    <table class="ui-table lst-grid"><thead><tr><th>معاينة</th><th class="w">الاسم</th><th>المقاس (مم)</th><th>عناصر البطاقة</th><th>الحالة</th><th></th></tr></thead><tbody>
    @forelse ($cardDesigns as $d)
      @php $s = min(46 / max($d->width_mm, 1), 28 / max($d->height_mm, 1)); $n = count($d->elements()); @endphp
      <tr><td><span style="display:inline-grid;place-items:center;width:{{ round($d->width_mm * $s) }}px;height:{{ round($d->height_mm * $s) }}px;border:1px solid #8f9aab;background:{{ $d->background_color ?: '#fff' }};color:#8f9aab">{!! I::ic('bar', 12) !!}</span></td>
        <td class="w"><b>{{ $d->name }}</b>@if ($d->is_default) <span class="x-chip c-w">★ افتراضي</span>@endif</td>
        <td class="mono" dir="ltr">{{ $mm($d->width_mm) }} × {{ $mm($d->height_mm) }}</td><td>{{ $n }} {{ $n === 1 ? 'عنصر' : ($n >= 3 && $n <= 10 ? 'عناصر' : 'عنصرًا') }}</td>
        <td>@if ($d->is_active)<span class="x-chip c-ok">مفعّل</span>@else<span class="x-chip c-n">موقوف</span>@endif</td>
        <td><a class="x-lnk" href="{{ route('settings.card-designs.builder', $d) }}">المصمم</a>
          @if (current_employee_can_route('settings.card-designs.update')) · <button class="x-lnk" type="button" data-dlg-open="dEdit{{ $d->id }}">إعدادات</button>@endif
          @if (current_employee_can_route('settings.card-designs.destroy')) · <form method="POST" action="{{ route('settings.card-designs.destroy', $d) }}" style="display:inline" data-confirm="هل تريد حذف تصميم «{{ $d->name }}»؟" data-confirm-tone="danger">@csrf @method('DELETE')<button class="x-lnk dng" type="submit">حذف</button></form>@endif</td></tr>
    @empty
      <tr><td colspan="6" style="text-align:center;padding:22px 10px;color:#6b7893">لا توجد تصاميم بعد — أنشئ تصميمًا ليظهر في طباعة الكروت.</td></tr>
    @endforelse
    </tbody></table></section>
  <div class="x-ban">{!! I::ic('info', 15) !!}<span>يُنسخ التصميم المستدعى من الفرع الآخر بكل عناصره، ويمكن تعديله بعدها دون التأثير على الفرع المصدر. لطباعة الكروت: <a class="x-lnk" href="{{ route('settings.instructions') }}">راجع التعليمات</a>.</span></div>
</div>@include('v2.settings._rail')</div></div></div>

@php
    $designFields = function ($d, $prefix) use ($form, $mm) {
        $own = $form === $prefix;
        return [
            'name' => $own ? old('name') : ($d->name ?? ''),
            'w' => $own ? old('width_mm') : ($d ? $mm($d->width_mm) : '50'),
            'h' => $own ? old('height_mm') : ($d ? $mm($d->height_mm) : '25'),
            'bg' => $own ? old('background_color', '#ffffff') : ($d?->background_color ?: '#ffffff'),
            'def' => $own ? (bool) old('is_default') : (bool) ($d->is_default ?? false),
            'act' => $own ? (bool) old('is_active', true) : (bool) ($d->is_active ?? true),
        ];
    };
@endphp
@php $dialogs = collect([['id' => 'dNew', 'd' => null, 'pf' => 'new']])->concat($cardDesigns->map(fn ($d) => ['id' => 'dEdit'.$d->id, 'd' => $d, 'pf' => 'edit'.$d->id])); @endphp
@foreach ($dialogs as $dl)
  @php $v = $designFields($dl['d'], $dl['pf']); $d = $dl['d']; @endphp
  @if ($d || $canStore)
  <div class="ac-dlg" id="{{ $dl['id'] }}" hidden><form method="POST" action="{{ $d ? route('settings.card-designs.update', $d) : route('settings.card-designs.store') }}">@csrf @if ($d) @method('PUT') @endif<input type="hidden" name="_form" value="{{ $dl['pf'] }}">
    <h3>{{ $d ? 'تعديل: '.$d->name : 'تصميم جديد' }}</h3><div class="b">
      <div class="full x-f"><label class="x-l">اسم التصميم<i>*</i></label><input class="x-i" name="name" value="{{ $v['name'] }}" required maxlength="100" placeholder="مثال: تكت الذهب القياسي"></div>
      <div class="x-f"><label class="x-l">العرض (مم)</label><input class="x-i mono" dir="ltr" inputmode="decimal" name="width_mm" value="{{ $v['w'] }}" required></div>
      <div class="x-f"><label class="x-l">الطول (مم)</label><input class="x-i mono" dir="ltr" inputmode="decimal" name="height_mm" value="{{ $v['h'] }}" required></div>
      <div class="full x-f"><label class="x-l">لون الخلفية (اختياري)</label><input class="x-i" type="color" name="background_color" value="{{ $v['bg'] }}" style="padding:1px 2px"></div>
      <label class="x-ck"><input type="checkbox" name="is_default" value="1" @checked($v['def'])> التصميم الافتراضي</label>
      @if ($d)<label class="x-ck"><input type="checkbox" name="is_active" value="1" @checked($v['act'])> مفعّل</label>@endif
    </div><div class="a"><button class="ui-btn ui-btn--primary" type="submit">{{ $d ? 'حفظ' : 'إنشاء وفتح المصمم' }} <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-dlg-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
  @endif
@endforeach

@if ($otherBranches->isNotEmpty())
<div class="ac-dlg" id="dImp" hidden><form method="POST" action="{{ route('settings.card-designs.import') }}">@csrf
  <h3>استدعاء تصميم من فرع آخر</h3><div class="b">
    <div class="full x-f"><label class="x-l">الفرع والتصميم</label><select class="x-i" name="design_id" required>@foreach ($otherBranches as $br)<optgroup label="{{ $br->name }}">@foreach ($br->designs as $od)<option value="{{ $od->id }}">{{ $od->name }} — {{ $mm($od->width_mm) }} × {{ $mm($od->height_mm) }} مم · {{ count($od->elements()) }} عنصر</option>@endforeach</optgroup>@endforeach</select></div>
  </div><div class="a"><button class="ui-btn ui-btn--primary" type="submit">استدعاء <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-dlg-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
@endif
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ins</kbd> تصميم جديد</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
  SYS.onIns = function () { openDlg('dNew'); };
  @if ($errors->any() && $form) openDlg(@json($form === 'new' ? 'dNew' : 'dEdit'.(int) substr($form, 4))); @endif
  @if ($edit) openDlg('dEdit{{ $edit->id }}'); @endif
  if (location.hash === '#new') openDlg('dNew'); if (location.hash === '#import') openDlg('dImp');
});
</script>
@endpush
