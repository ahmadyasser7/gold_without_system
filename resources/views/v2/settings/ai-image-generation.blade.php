{{-- V2 · توليد الصور بالذكاء الاصطناعي — من docs/design-proposals/settings/ai-images (A-1-ai-images).
     مسارات حالية: settings.ai-image-generation.keys / category-model-image. المفاتيح تُخزَّن مشفّرة أصلًا (cast encrypted في Setting) ولا تُعرض.
     المتغيرات: $setting, $categories, $usage, $recentGenerations. --}}
@extends('v2.layouts.gk')
@php
    use App\Support\V2SysIcons as I;
    use Illuminate\Support\Facades\Storage;
    $favTitle = 'توليد الصور بالذكاء الاصطناعي';
    $hasA = (bool) $setting->anthropic_api_key; $hasO = (bool) $setting->openai_api_key;
    $tokens = $usage['claude_input_tokens'] + $usage['claude_output_tokens'] + $usage['openai_input_tokens'] + $usage['openai_output_tokens'];
    $canSave = current_employee_can_route('settings.ai-image-generation.keys');
    $canUp = current_employee_can_route('settings.ai-image-generation.category-model-image');
@endphp
@section('title', 'توليد الصور بالذكاء الاصطناعي')
@push('head') @include('v2.settings._sys-css') @endpush

@section('gk_bar')
@include('v2.settings._sys-nav', ['crumb' => 'توليد الصور بالذكاء الاصطناعي', 'titleHtml' => '<span class="sr-only">توليد الصور بالذكاء الاصطناعي</span>',
  'actsHtml' => $canSave ? '<button type="submit" form="keysForm" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.I::ic('check').' حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>' : ''])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
@if (! $hasA || ! $hasO)
<div class="x-ban warn">{!! I::ic('key', 15) !!}<span>لازم تعبّي مفتاحَي المزوّدين أدناه قبل ما تقدر تستخدم ميزة توليد صور القطع. المفاتيح محفوظة مشفّرة ولا تُعرض كاملة.</span><span style="flex:1"></span><span class="x-chip c-w x-dirty">تغييرات غير محفوظة</span></div>
@endif
<div class="x-2c" style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;align-items:start">
<section class="x-card"><h3>{!! I::ic('key') !!}مفاتيح الربط<span class="sp"></span><span class="x-chip {{ $hasA ? 'c-ok' : 'c-n' }}">Anthropic {{ $hasA ? 'مُعدّ' : 'غير مُعدّ' }}</span> <span class="x-chip {{ $hasO ? 'c-ok' : 'c-n' }}">OpenAI {{ $hasO ? 'مُعدّ' : 'غير مُعدّ' }}</span></h3>
  <form method="POST" action="{{ route('settings.ai-image-generation.keys') }}" id="keysForm" class="x-pad" autocomplete="off">@csrf @method('PUT')
    <div class="x-f"><label class="x-l">مفتاح Anthropic</label><input class="x-i ltr" dir="ltr" type="password" name="anthropic_api_key" autocomplete="new-password" placeholder="{{ $hasA ? 'مُعدّ حاليًا — اكتب مفتاحًا جديدًا لاستبداله فقط' : 'sk-ant-...' }}" @disabled(! $canSave)><p class="x-h">للتحليل وكتابة البرومبت ومراجعة الجودة</p>@error('anthropic_api_key')<p class="x-err">{{ $message }}</p>@enderror</div>
    <div class="x-f"><label class="x-l">مفتاح OpenAI</label><input class="x-i ltr" dir="ltr" type="password" name="openai_api_key" autocomplete="new-password" placeholder="{{ $hasO ? 'مُعدّ حاليًا — اكتب مفتاحًا جديدًا لاستبداله فقط' : 'sk-proj-...' }}" @disabled(! $canSave)><p class="x-h">لتوليد الصورة الفعلي</p>@error('openai_api_key')<p class="x-err">{{ $message }}</p>@enderror</div>
    <p class="x-h">اترك الحقل فارغًا إن لم ترد تغيير المفتاح الحالي.</p></form></section>
<section class="x-card"><h3>{!! I::ic('spark') !!}استهلاك التوليد (تقديري)</h3><div class="x-pad"><div class="x-g" style="--c:4">
  @foreach ([['إجمالي المحاولات', number_format($usage['total_generations'])], ['ناجحة', number_format($usage['completed'])], ['تكلفة هذا الشهر', '$ '.number_format($usage['month_cost'], 2)], ['التكلفة الكلية', '$ '.number_format($usage['total_cost'], 2)]] as [$l, $v])
    <div style="border:1px solid #e4e7ec;padding:5px 8px"><small class="lst-dim">{{ $l }}</small><div style="font-size:15px;font-weight:700" class="mono">{{ $v }}</div></div>
  @endforeach</div>
  <p class="x-h">إجمالي التوكن (Claude + OpenAI): <b class="mono">{{ number_format($tokens) }}</b> — تقدير مبني على أسعار المزوّدين وقت بناء الميزة، راجع فوترة حسابيك للرقم الدقيق.</p></div></section></div>
<section class="x-card"><h3>{!! I::ic('history') !!}آخر المحاولات</h3>
  <table class="ui-table lst-grid"><thead><tr><th class="w">القطعة</th><th>الحالة</th><th>التكلفة</th><th>التاريخ</th></tr></thead><tbody>
  @forelse ($recentGenerations as $g)
    <tr><td class="w">{{ $g->item->item_code ?? '#'.$g->jewelry_item_id }}@if ($g->item?->name) {{ $g->item->name }}@endif</td><td><span class="x-chip {{ $g->status === 'completed' ? 'c-ok' : ($g->status === 'failed' ? 'c-b' : 'c-n') }}">{{ $g->statusLabel() }}</span></td><td class="mono">$ {{ number_format((float) $g->estimated_cost_usd, 3) }}</td><td class="mono" dir="ltr">{{ $g->created_at->format('Y/m/d H:i') }}</td></tr>
  @empty
    <tr><td colspan="4" style="text-align:center;padding:16px 10px;color:#6b7893">لا توجد محاولات توليد بعد.</td></tr>
  @endforelse</tbody></table></section>
<section class="x-card"><h3>{!! I::ic('image') !!}صور الموديل حسب الصنف</h3><div class="x-pad">
  <p class="x-h" style="margin:0">صورة ثابتة لكل صنف (يد للخواتم، أذن للحلقان) تُستخدم مرجعًا للخلفية والإضاءة عند توليد أي صورة. أي صنف جديد يظهر هنا تلقائيًا.</p>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px">
  @foreach ($categories as $c)
    <div style="border:1px solid #b9c0cb;background:#fff"><div style="height:74px;display:grid;place-items:center;background:{{ $c->model_image ? '#eef1f6' : '#f7f8fa' }};color:#98a6bf;overflow:hidden">@if ($c->model_image)<img src="{{ Storage::url($c->model_image) }}" alt="" style="width:100%;height:100%;object-fit:cover">@else<span style="font-size:11px">لا توجد صورة موديل</span>@endif</div>
      <div style="display:flex;align-items:center;gap:6px;padding:4px 8px"><b style="flex:1">{{ $c->name }}</b>
        @if ($canUp)<form method="POST" action="{{ route('settings.ai-image-generation.category-model-image', $c) }}" enctype="multipart/form-data" style="display:inline">@csrf<input type="file" name="model_image" accept="image/*" hidden class="mi"><button class="x-lnk mib" type="button">{{ $c->model_image ? 'استبدال' : 'رفع' }}</button></form>@endif</div></div>
  @endforeach</div></div></section>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ المفاتيح</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
  var kf = $('#keysForm'); if (kf) { kf.addEventListener('input', dirty); SYS.onSave = function () { kf.submit(); }; }
  $$('.mib').forEach(function (b) { var f = b.form, i = f.querySelector('.mi'); b.addEventListener('click', function () { i.click(); }); i.addEventListener('change', function () { if (i.files.length) f.submit(); }); });
});
</script>
@endpush
