{{-- V2 · افتراضيات البيع والدفع — من التصميم المعتمد docs/design-proposals/settings/sales-defaults.
     نموذجان بنفس الراوتات القديمة: الافتراضيات العامة (settings.payment-defaults.update) وحسابات المستودعات (settings.sales-defaults.update)؛ زر الحفظ يرسل الأول بالخلفية ثم الثاني. --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $favTitle = 'افتراضيات البيع والدفع';
    $cashSel = function (string $name, $selected, string $ph, ?string $form = null) use ($cashAccounts) {
        $o = '<select class="x-i" name="'.$name.'"'.($form ? ' form="'.$form.'"' : '').'><option value="">'.e($ph).'</option>';
        foreach ($cashAccounts as $a) { $o .= '<option value="'.$a->id.'"'.((int) $selected === (int) $a->id ? ' selected' : '').'>'.e($a->name).' — '.($a->type === 'bank' ? 'بنك' : 'صندوق').'</option>'; }
        return $o.'</select>';
    };
    $accSel = function (string $name, $selected, string $ph, $accounts) {
        $o = '<select class="x-i" name="'.$name.'"><option value="">'.e($ph).'</option>';
        foreach ($accounts as $a) { $o .= '<option value="'.$a->id.'"'.((int) $selected === (int) $a->id ? ' selected' : '').'>'.e($a->code).' — '.e($a->name_ar).'</option>'; }
        return $o.'</select>';
    };
    $PAY = [['default_cash_account_id', 'عند الدفع نقدًا', 'استلام: الدفع نقدًا'], ['default_transfer_account_id', 'عند التحويل البنكي', 'استلام: التحويل البنكي'], ['default_card_account_id', 'عند الدفع بالشبكة', 'استلام: الدفع بالشبكة']];
@endphp

@section('title', 'افتراضيات البيع والدفع')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['افتراضيات البيع والدفع', null]],
    'titleHtml' => '<span class="sr-only">افتراضيات البيع والدفع</span>',
    'actsHtml' => '<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.S::ic('check').' حفظ التغييرات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
@if ($errors->any())<div class="x-ban bad">{!! S::ic('warn', 14) !!}<span>{{ $errors->first() }}</span></div>@endif
<div class="x-ban">{!! S::ic('info', 15) !!}<span>عند اختيار قطع من مستودع واحد في فاتورة البيع أو حجز العربون يختار النظام حساب الاستلام حسب طريقة الدفع، ويمكن تغييره في المستند قبل الحفظ. <b>إعداد المستودع له الأولوية على الإعداد العام.</b></span><span style="flex:1"></span><span class="x-chip c-w x-dirty">تغييرات غير محفوظة</span></div>
<form id="fPay" style="display:none" method="POST" action="{{ route('settings.payment-defaults.update') }}" novalidate>@csrf @method('PUT')</form>
<section class="x-card"><h3>{!! S::ic('wallet') !!}حسابات الاستلام الافتراضية لكل طريقة دفع (عامة)<span class="sp"></span></h3><div class="x-pad"><div class="x-g" style="--c:3">
@foreach ($PAY as [$n, $l])<div class="x-f"><label class="x-l">{{ $l }}</label>{!! $cashSel($n, old($n, $paymentDefaults->{$n}), 'بدون حساب افتراضي...', 'fPay') !!}</div>@endforeach
@if (current_workspace_is_no_stock())@php $dt = in_array($paymentDefaults->sales_default_tax_mode, ['inclusive', 'exclusive'], true) ? $paymentDefaults->sales_default_tax_mode : 'inclusive'; @endphp<div class="x-f"><label class="x-l">طريقة الضريبة الافتراضية في فاتورة البيع</label><select class="x-i" name="sales_default_tax_mode" form="fPay"><option value="inclusive" @selected($dt === 'inclusive')>شامل الضريبة</option><option value="exclusive" @selected($dt === 'exclusive')>مضافة للقيمة (+15%)</option></select></div>@endif
</div><p class="x-h">تُستخدم في فواتير البيع وسندات القبض والصرف تلقائيًا عند اختيار طريقة الدفع.</p></div></section>
<form id="sform" method="POST" action="{{ route('settings.sales-defaults.update') }}" class="x-main" novalidate>
@csrf
@method('PUT')
@php $ns = ! \App\Support\WorkspaceModules::enabled('inventory'); @endphp
@forelse ($warehouses as $w)
<section class="x-card"><h3>{!! S::ic('cube') !!}{{ $w->name }} <span class="x-n">· رمز {{ $w->code }} · {{ $ns ? 'مستودع مبيعات الوزن' : 'مستودع مخزون' }}</span><span class="sp"></span></h3><div class="x-pad">
 <div class="x-g" style="--c:3">
  @unless ($ns)<div class="x-f"><label class="x-l">حساب المخزون</label>{!! $accSel('warehouses['.$w->id.'][inventory_account_id]', old('warehouses.'.$w->id.'.inventory_account_id', $w->inventory_account_id), 'اختر حساب المخزون...', $inventoryAccounts) !!}</div>@endunless
  <div class="x-f"><label class="x-l">حساب إيرادات المبيعات</label>{!! $accSel('warehouses['.$w->id.'][revenue_account_id]', old('warehouses.'.$w->id.'.revenue_account_id', $w->revenue_account_id), 'اختر حساب الإيرادات...', $revenueAccounts) !!}</div>
  @unless ($ns)<div class="x-f"><label class="x-l">حساب تكلفة المبيعات</label>{!! $accSel('warehouses['.$w->id.'][cost_of_sales_account_id]', old('warehouses.'.$w->id.'.cost_of_sales_account_id', $w->cost_of_sales_account_id), 'اختر حساب التكلفة...', $costOfSalesAccounts) !!}</div>@endunless
 </div>
 <div class="x-g" style="--c:3">
 @foreach ($PAY as [$n, $l, $pl])<div class="x-f"><label class="x-l">{{ $pl }}</label>{!! $cashSel('warehouses['.$w->id.']['.$n.']', old('warehouses.'.$w->id.'.'.$n, $w->{$n}), 'بدون حساب افتراضي...') !!}</div>@endforeach
 </div></div></section>
@empty
<div class="x-ban warn">{!! S::ic('warn', 14) !!}<span>لا توجد مستودعات مخزون. أنشئ مستودعًا أولًا ثم عد إلى هذه الصفحة.</span></div>
@endforelse
</form>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  var FPAY = $('#fPay'), HAS_WH = {{ $warehouses->isNotEmpty() ? 'true' : 'false' }};
  FPAY.addEventListener('input', markDirty); FPAY.addEventListener('change', markDirty);
  $$('[form=fPay]').forEach(function (e) { e.addEventListener('change', markDirty); });
  $('#bSave').addEventListener('click', function () {
    if (!HAS_WH) { FPAY.requestSubmit(); return; }
    var btn = this; btn.disabled = true;
    fetch(FPAY.action, { method: 'POST', body: new FormData(FPAY), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok && r.status !== 302) throw 0; SFORM.requestSubmit(); })
      .catch(function () { btn.disabled = false; GkUi.toast('تعذّر حفظ الافتراضيات العامة', 3200); });
  });
  GkNav.init({ root: '#page', modal: dlgOpen });
});
</script>
@endpush
