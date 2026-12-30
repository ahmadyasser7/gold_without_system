{{-- V2 · المميزات — من التصميم المعتمد docs/design-proposals/settings/features (SettingController::features، للمالك/المشرف). --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $favTitle = 'المميزات';
    $editFeatures = collect($featureDefs)->reject(fn ($d) => in_array($d[0], ['display', 'cash', 'posting'], true));
    $postingFeatures = collect($featureDefs)->filter(fn ($d) => $d[0] === 'posting');
    $cashFeatures = collect($featureDefs)->filter(fn ($d) => $d[0] === 'cash');
    $displayFeatures = collect($featureDefs)->filter(fn ($d) => $d[0] === 'display');
    $noStock = $noStockHidden ?? false; // «وزن بدون مخزون»: تُخفى البطاقات التي لا علاقة لها بالمساحة
    $row = function ($key, $def) use ($features) {
        $on = (bool) ($features[$key] ?? $def[2]);
        $d = 'الافتراضي: '.($def[2] ? 'مفعّل' : 'معطّل').($def[1] === 'posted' ? ' — يعكس القيد والمخزون ثم يعيد الترحيل' : '');
        return '<div class="x-row"><label for="feature-'.$key.'" style="flex:1;min-width:0;cursor:pointer"><b>'.e($def[3]).'</b><span class="d">'.e($d).'</span></label><input type="hidden" name="'.$key.'" value="0"><input type="checkbox" class="x-tg" id="feature-'.$key.'" name="'.$key.'" value="1" role="switch"'.($on ? ' checked' : '').'></div>';
    };
@endphp

@section('title', 'المميزات')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['المميزات', null]],
    'titleHtml' => '<span class="sr-only">المميزات</span>',
    'actsHtml' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bReset">'.S::ic('undo').' استعادة الافتراضي</button><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.S::ic('check').' حفظ التغييرات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<form id="sform" method="POST" action="{{ route('settings.features.update') }}" class="x-main" novalidate>
@csrf
@method('PUT')
<div class="x-ban">{!! S::ic('shield', 15) !!}<span>هذه الصفحة للمالك والمشرف. الصلاحيات الفردية للموظفين (صلاحية «تعديل» على الصفحة) تبقى مطلوبة فوق هذه المفاتيح.</span><span style="flex:1"></span><span class="x-chip c-w x-dirty">تغييرات غير محفوظة</span></div>
@if ($editFeatures->isNotEmpty())<section class="x-card"><h3>{!! S::ic('toggle') !!}تعديل مستندات الشراء والعرض<span class="sp"></span></h3>
@foreach ($editFeatures as $key => $def){!! $row($key, $def) !!}@endforeach
<div style="padding:5px 10px;background:#fafbfc;border-top:1px solid #e4e7ec" class="x-h">المفتاح يعني «السماح بالتعديل». المستند الملغى لا يُعدَّل أبدًا مهما كانت المفاتيح.</div></section>@endif
@if ($postingFeatures->isNotEmpty())<section class="x-card" data-testid="skip-draft-features"><h3>{!! S::ic('toggle') !!}تخطي المسودة<span class="sp"></span></h3>
@foreach ($postingFeatures as $key => $def){!! $row($key, $def) !!}@endforeach
<div style="padding:5px 10px;background:#fafbfc;border-top:1px solid #e4e7ec" class="x-h">عند التفعيل «حفظ» يرحّل المستند مباشرة (يحتاج صلاحية الترحيل، وإلا يُحفظ مسودة). إن تعذّر الترحيل يبقى مسودة ويظهر السبب.</div></section>@endif
<section class="x-card"><h3>{!! S::ic('eye') !!}{{ $noStock ? 'إظهار وإخفاء الحقول' : 'إظهار وإخفاء الحقول وتعديل التكلفة' }}<span class="sp"></span></h3>
@foreach ($displayFeatures as $key => $def){!! $row($key, $def) !!}@endforeach</section>
@if ($cashFeatures->isNotEmpty())<section class="x-card"><h3>{!! S::ic('toggle') !!}الصناديق<span class="sp"></span></h3>
@foreach ($cashFeatures as $key => $def){!! $row($key, $def) !!}@endforeach</section>@endif
@unless ($noStock)<div class="x-g" style="--c:2;align-items:start">
 <section class="x-card" data-testid="default-weight-warehouse"><h3>{!! S::ic('cube') !!}مستودع الذهب الافتراضي<span class="sp"></span></h3><div class="x-pad">
  <input type="hidden" name="default_weight_warehouse_present" value="1">
  <div class="x-f"><label class="x-l" for="dww">المستودع</label>
   <select class="x-i" id="dww" name="default_weight_warehouse_id"><option value="">— بدون افتراضي —</option>@foreach ($inventoryWarehouses as $wh)<option value="{{ $wh->id }}" @selected((int) old('default_weight_warehouse_id', $defaultWeightWarehouseId) === (int) $wh->id)>{{ $wh->name }}</option>@endforeach</select>
   <p class="x-h">يُختار مسبقًا لأسطر الذهب بالوزن في فاتورة البيع وسند العرض وفاتورة الشراء. اتركه فارغًا لإلغاء الافتراضي.</p>
   @error('default_weight_warehouse_id')<p class="x-err">{{ $message }}</p>@enderror</div></div></section>
 <section class="x-card"><h3>{!! S::ic('tag') !!}تثبيت المتغيرات الديناميكية<span class="sp"></span></h3><div class="x-pad">
  <input type="hidden" name="pinned_variants_present" value="1">
  <p class="x-h" style="margin:0">المحدَّد يظهر تلقائيًا في كل بند جديد بفاتورة الشراء وسند العرض.</p>
  @if ($variantDefinitions->isEmpty())<p class="x-h">لا توجد متغيرات ديناميكية معرّفة بعد.</p>@else
  <div style="display:flex;gap:6px;flex-wrap:wrap">@foreach ($variantDefinitions as $vd)@php $pin = in_array($vd->id, $pinnedVariantIds, true); @endphp<label class="x-chip {{ $pin ? 'c-i' : 'c-n' }} pinchip" style="display:inline-flex;gap:5px;align-items:center;padding:3px 9px;font-size:12px;cursor:pointer;border:1px solid {{ $pin ? '#a9c0f5' : '#d0d4da' }}"><input type="checkbox" name="pinned_variant_ids[]" value="{{ $vd->id }}" @checked($pin)> {{ $vd->name }}</label>@endforeach</div>@endif
 </div></section>
</div>@endunless
</form>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  $('#bSave').addEventListener('click', function () { SFORM.requestSubmit(); });
  $('#bReset').addEventListener('click', function () { SFORM.reset(); $$('.pinchip').forEach(paintChip); $('#ac').classList.remove('dirty'); GkUi.toast('أُعيدت القيم المحفوظة'); });
  function paintChip(l) { var on = l.querySelector('input').checked; l.classList.toggle('c-i', on); l.classList.toggle('c-n', !on); l.style.borderColor = on ? '#a9c0f5' : '#d0d4da'; }
  $$('.pinchip').forEach(function (l) { l.addEventListener('change', function () { paintChip(l); }); });
  GkNav.init({ root: '#sform', modal: dlgOpen });
});
</script>
@endpush
