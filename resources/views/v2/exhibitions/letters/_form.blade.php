{{-- نموذج خطاب معرض (إنشاء/تعديل). إنشاء: $exhibition $stage $letterType $products $lastLetter — تعديل: $letter $products --}}
@php
    $edit = isset($letter); $ex = $edit ? $letter->exhibition : $exhibition;
    $last = $edit ? ($letter->data ?? []) : ($lastLetter?->data ?? []);
    $stageV = $edit ? $letter->stage : old('stage', $stage);
    $dep = [['duration', 'مدة العرض', 'أسبوعين'], ['exhibition_country', 'الدولة المقام فيها المعرض', ''], ['escort_name', 'اسم المرافق للشحنة', ''], ['escort_nationality', 'جنسية المرافق', ''], ['escort_residency_no', 'رقم إقامة المرافق', ''], ['escort_job', 'وظيفة المرافق', ''], ['editor_name', 'اسم المحرر', ''], ['editor_title', 'صفة المحرر', ''], ['currency_label', 'عملة القيمة', 'دولار أمريكي']];
    $ret = [['receipt_no', 'رقم إيصال المحجوزات', ''], ['receipt_date', 'تاريخ الإيصال (هجري)', ''], ['escort_name', 'اسم المرافق للشحنة', ''], ['escort_residency_no', 'رقم إقامة المرافق', ''], ['escort_job', 'وظيفة المرافق', ''], ['package_description', 'وصف التغليف', 'كيس جمركي كبير'], ['exhibition_country', 'مكان إقامة المعرض', ''], ['statement_no', 'رقم بيان الصادر (اختياري)', ''], ['statement_date', 'تاريخ بيان الصادر (اختياري)', ''], ['currency_label', 'عملة القيمة', 'دولار أمريكي']];
    $sel = old('product_ids');
    $field = function ($k, $l, $def, $dis = false) use ($last, $edit) { $val = old('data.'.$k, $last[$k] ?? $def); return '<div class="xf-f"><label>'.e($l).'</label><input type="text" name="data['.$k.']" value="'.e($val).'"'.($dis ? ' disabled' : '').'></div>'; };
@endphp
@include('v2.partials._xf')
@section('title', $edit ? 'تعديل خطاب '.$letter->letter_no : 'إنشاء خطاب — '.$ex->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ $edit ? route('exhibitions.letters.show', $letter) : route('exhibitions.show', $ex).'#letters' }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fL" class="ui-btn ui-btn--primary fsa-act lst-b">{{ $edit ? 'حفظ التعديلات' : 'إنشاء الخطاب (مسودة)' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); $cr = [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['الخطابات', route('exhibitions.letters.index', $ex)]]; if ($edit) { $cr[] = [$letter->letter_no, route('exhibitions.letters.show', $letter)]; } $cr[] = [$edit ? 'تعديل' : 'خطاب جديد']; @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => $cr, 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any() || session('error'))<div class="xf-err">{{ session('error') ?: 'يوجد أخطاء بالنموذج.' }}@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fL" method="POST" action="{{ $edit ? route('exhibitions.letters.update', $letter) : route('exhibitions.letters.store', $ex) }}" style="display:contents">@csrf @if ($edit) @method('PUT') @endif
    <section class="xf-card"><h2>{{ $edit ? $letter->stageLabel().' — '.$letter->typeLabel() : 'نوع الخطاب' }}</h2>@if ($edit)<p class="xf-h">المرحلة والجهة ثابتتان بعد الإنشاء.</p>@endif
      <div class="xf-g">
        @unless ($edit)
          <div class="xf-f"><label>المرحلة</label><select name="stage" id="stg"><option value="departure" @selected($stageV === 'departure')>خروج (تصدير مؤقت)</option><option value="return" @selected($stageV === 'return')>رجوع</option></select></div>
          <div class="xf-f"><label>الجهة</label><select name="letter_type"><option value="customs" @selected(old('letter_type', $letterType) === 'customs')>جمارك</option><option value="investigations" @selected(old('letter_type', $letterType) === 'investigations')>مباحث</option></select></div>
        @endunless
        <div class="xf-f full"><label>اسم المنفذ (مطار/ميناء) <b>*</b></label><input type="text" name="port_name" required placeholder="مثال: مطار الملك خالد الدولي" value="{{ old('port_name', $edit ? $letter->port_name : $lastLetter?->port_name) }}"></div>
      </div></section>
    @if (! $edit || $letter->stage === 'departure')
    <section class="xf-card" id="depF"><h2>بيانات خطاب الخروج</h2><div class="xf-g">@foreach ($dep as [$k, $l, $d]){!! $field($k, $l, $d) !!}@endforeach</div></section>
    @endif
    @if (! $edit || $letter->stage === 'return')
    <section class="xf-card" id="retF"><h2>بيانات خطاب الرجوع</h2><div class="xf-g">@foreach ($ret as [$k, $l, $d]){!! $field($k, $l, $d) !!}@endforeach</div></section>
    @endif
    <section class="xf-card"><h2>القطع المشمولة بالخطاب <span class="xf-h" style="margin-inline-start:6px">{{ $products->count() }} قطعة بالمعرض</span></h2>
      <label class="xf-ck"><input type="checkbox" id="all" @checked(! $sel)> استخدام كل قطع المعرض الحالية ({{ $products->count() }} قطعة)</label>
      <div id="man" style="margin-top:6px;max-height:260px;overflow:auto">@foreach ($products as $p)<label class="xf-ck" style="padding:2px 0"><input type="checkbox" name="product_ids[]" value="{{ $p->id }}" @checked($sel && in_array($p->id, $sel))><span><span class="mono">{{ $p->item_code }}</span> — {{ $p->name }} ({{ $p->karat }} عيار، {{ number_format($p->weight_g, 2) }} جم)</span></label>@endforeach</div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, f = $('#fL'), all = $('#all'), man = $('#man'), stg = $('#stg');
  function pr() { man.hidden = all.checked; man.querySelectorAll('input').forEach(function (c) { c.disabled = all.checked; }); } all.addEventListener('change', pr); pr();
  function st() { if (!stg) return; var d = stg.value === 'departure'; $('#depF').hidden = !d; $('#retF').hidden = d; $('#depF').querySelectorAll('input').forEach(function (i) { i.disabled = !d; }); $('#retF').querySelectorAll('input').forEach(function (i) { i.disabled = d; }); } if (stg) { stg.addEventListener('change', st); st(); }
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape') location.href = $('#bBack').href; });
});
</script>
@endpush
