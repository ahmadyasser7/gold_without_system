{{-- V2 · الإعدادات العامة — من التصميم المعتمد docs/design-proposals/settings/general. يُقدَّم عبر V2ViewFinder (SettingController::general). --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $favTitle = 'الإعدادات العامة';
    $v = fn ($k) => old($k, $setting->{$k});
    $err = fn ($k) => $errors->has($k) ? '<p class="x-err">'.e($errors->first($k)).'</p>' : '';
@endphp

@section('title', 'الإعدادات العامة')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['الإعدادات العامة', null]],
    'titleHtml' => '<span class="sr-only">الإعدادات العامة</span>',
    'actsHtml' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bReset">'.S::ic('undo').' استعادة الافتراضي</button><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.S::ic('check').' حفظ التغييرات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<form id="sform" method="POST" action="{{ route('settings.general.update') }}" enctype="multipart/form-data" class="x-main" novalidate>
@csrf
@method('PUT')
<div class="x-ban">{!! S::ic('info', 15) !!}<span>بيانات الشركة تظهر في ترويسة المطبوعات والتقارير. سعر الذهب ونسبة الضريبة <b>مرجعيان للعرض</b> ولا يرتبطان بحسابات الفواتير حاليًا.</span><span style="flex:1"></span><span class="x-chip c-w x-dirty">تغييرات غير محفوظة</span></div>
<div class="x-g" style="--c:2;align-items:start">
 <section class="x-card"><h3>{!! S::ic('building') !!}بيانات الشركة<span class="sp"></span></h3><div class="x-pad"><div class="x-g">
  <div class="x-f"><label class="x-l" for="company_name">اسم الشركة</label><input class="x-i" id="company_name" name="company_name" value="{{ $v('company_name') }}">{!! $err('company_name') !!}</div>
  <div class="x-f"><label class="x-l" for="tax_number">الرقم الضريبي</label><input class="x-i mono" id="tax_number" name="tax_number" value="{{ $v('tax_number') }}">{!! $err('tax_number') !!}</div>
  <div class="x-f"><label class="x-l" for="commercial_register">السجل التجاري</label><input class="x-i mono" id="commercial_register" name="commercial_register" inputmode="numeric" value="{{ $v('commercial_register') }}">{!! $err('commercial_register') !!}</div>
  <div class="x-f"><label class="x-l" for="currency">العملة</label><input class="x-i" id="currency" name="currency" value="{{ $v('currency') }}">{!! $err('currency') !!}</div>
  <div class="x-f full"><label class="x-l" for="company_address">العنوان</label><input class="x-i" id="company_address" name="company_address" value="{{ $v('company_address') }}">{!! $err('company_address') !!}</div>
  <div class="x-f full"><label class="x-l">شعار الشركة</label><div style="display:flex;gap:10px;align-items:center">
   <span id="logoBox" style="width:56px;height:56px;border:1px dashed #8f9aab;display:grid;place-items:center;color:#8f9aab;background:#f7f8fa;overflow:hidden">@if ($setting->company_logo)<img src="{{ \Illuminate\Support\Facades\Storage::url($setting->company_logo) }}" alt="" style="max-width:100%;max-height:100%;object-fit:contain">@else{!! S::ic('image', 22) !!}@endif</span>
   <div><button class="ui-btn ui-btn--soft" type="button" id="bLogo">{!! S::ic('upload') !!} رفع شعار</button><input type="file" name="company_logo" id="logoIn" accept="image/*" hidden><p class="x-h">PNG أو JPG — حتى 2MB — يظهر في الطباعة والترويسة.</p>{!! $err('company_logo') !!}</div></div></div>
 </div></div></section>
 <section class="x-card"><h3>{!! S::ic('coins') !!}الأسعار والضرائب<span class="sp"></span></h3><div class="x-pad"><div class="x-g">
  <div class="x-f"><label class="x-l" for="gold_price_per_gram">سعر جرام الذهب (ر.س)</label><input class="x-i mono" dir="ltr" type="text" inputmode="decimal" id="gold_price_per_gram" name="gold_price_per_gram" value="{{ $v('gold_price_per_gram') }}"><p class="x-h">مرجعي للعرض فقط</p>{!! $err('gold_price_per_gram') !!}</div>
  <div class="x-f"><label class="x-l" for="tax_rate">نسبة الضريبة (%)</label><input class="x-i mono" dir="ltr" type="text" inputmode="decimal" id="tax_rate" name="tax_rate" value="{{ $v('tax_rate') }}">{!! $err('tax_rate') !!}</div>
  <div class="x-f full"><label class="x-l" for="cash_transaction_threshold">حد المعاملة النقدية (ر.س)</label><input class="x-i mono" dir="ltr" type="text" inputmode="decimal" id="cash_transaction_threshold" name="cash_transaction_threshold" value="{{ $v('cash_transaction_threshold') }}" placeholder="اتركه فارغًا لتعطيل التحقق"><p class="x-h">فوقه تُطلب بيانات الهوية في فاتورة العميل النقدي (اتركه فارغًا لتعطيل التحقق).</p>{!! $err('cash_transaction_threshold') !!}</div>
 </div><div class="x-ban warn">{!! S::ic('warn', 14) !!}<span>تغيير نسبة الضريبة لا يعيد حساب الفواتير القائمة.</span></div></div></section>
</div>
 <section class="x-card"><h3>{!! S::ic('lang') !!}بيانات الشركة بالإنجليزية<span class="sp"></span><span class="x-chip c-i">مرتبطة بترويسة الطباعة</span></h3><div class="x-pad"><div class="x-g" dir="ltr">
  <div class="x-f"><label class="x-l" for="company_name_en">Company Name</label><input class="x-i ltr" dir="ltr" id="company_name_en" name="company_name_en" value="{{ $v('company_name_en') }}">{!! $err('company_name_en') !!}</div>
  <div class="x-f"><label class="x-l" for="company_address_en">Company Address</label><input class="x-i ltr" dir="ltr" id="company_address_en" name="company_address_en" value="{{ $v('company_address_en') }}">{!! $err('company_address_en') !!}</div>
 </div><p class="x-h">تُستخدم تلقائيًا في الجهة الإنجليزية من ترويسة التقارير عند تفعيلها في قالب الطباعة.</p></div></section>
</form>
{{-- «الثيم»: اختيار شخصي لكل مستخدم (AccountThemeController)؛ نموذج مستقل، ويُرسل للنافذة العليا لأن الثيم يغيّر المضيف نفسه --}}
@php $currentTheme = auth()->user()?->usesClassicTheme() ? 'classic' : 'modern'; @endphp
<form id="tform" method="POST" action="{{ route('account.theme') }}" target="_top">
@csrf
@method('PUT')
 <section class="x-card"><h3>{!! S::ic('eye') !!}الثيم<span class="sp"></span><span class="x-chip c-i">اختيار شخصي لك وحدك</span></h3><div class="x-pad">
  <div class="x-g">
  @foreach (\App\Models\Account::THEMES as $key => $label)
   <label class="x-f" style="flex-direction:row;align-items:center;gap:8px;cursor:pointer;border:1px solid {{ $currentTheme === $key ? 'var(--c-brand,#0b7285)' : '#b9c0cb' }};padding:8px 10px">
    <input type="radio" name="theme" value="{{ $key }}" @checked($currentTheme === $key)>
    <span><b>{{ $label }}</b><span class="x-h" style="display:block;margin:0">{{ $key === 'modern' ? 'التصميم الحالي للنظام (الافتراضي)' : 'التصميم الجديد بنمط النوافذ' }}</span></span>
   </label>
  @endforeach
  </div>
  <p class="x-h">يتبعك في كل مساحات العمل. «العصري» يرجعك للتصميم السابق.</p>
  <div style="display:flex;justify-content:flex-end"><button type="submit" class="ui-btn ui-btn--primary">{!! S::ic('check') !!} تطبيق الثيم</button></div>
 </div></section>
</form>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  $('#bSave').addEventListener('click', function () { SFORM.requestSubmit(); });
  $('#bReset').addEventListener('click', function () { SFORM.reset(); $('#ac').classList.remove('dirty'); GkUi.toast('أُعيدت القيم المحفوظة'); });
  $('#bLogo').addEventListener('click', function () { $('#logoIn').click(); });
  $('#logoIn').addEventListener('change', function () { var f = this.files[0]; if (!f) return; $('#logoBox').innerHTML = '<img src="' + URL.createObjectURL(f) + '" alt="" style="max-width:100%;max-height:100%;object-fit:contain">'; markDirty(); });
  GkNav.init({ root: '#sform', modal: dlgOpen });
});
</script>
@endpush
