{{-- V2 · حسابات الرواتب — من التصميم المعتمد docs/design-proposals/settings/payroll-accounts (SettingController::payrollAccounts).
     بقرار المالك: تُعرض الحقول كما هي الآن دون ربط إضافي بالترحيل. --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $favTitle = 'حسابات الرواتب';
    $ROWS = [
        ['payroll_expense_account_id', 'مصروف الرواتب والبدلات', 'حساب ثابت 6101 في الترحيل الحالي'],
        ['payroll_payable_account_id', 'رواتب مستحقة (التزام الصافي للموظفين)', null],
        ['gosi_company_expense_account_id', 'مصروف حصة الشركة بالتأمينات', null],
        ['gosi_payable_account_id', 'تأمينات اجتماعية مستحقة (GOSI)', null],
        ['employee_advances_account_id', 'سلف وعهد الموظفين', null],
        ['late_penalties_account_id', 'حساب غرامات التأخير', null],
        ['other_deductions_account_id', 'حساب الخصومات الأخرى', null],
    ];
@endphp

@section('title', 'حسابات الرواتب')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['حسابات الرواتب', null]],
    'titleHtml' => '<span class="sr-only">حسابات الرواتب</span>',
    'actsHtml' => '<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.S::ic('check').' حفظ التغييرات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<form id="sform" method="POST" action="{{ route('settings.payroll-accounts.update') }}" class="x-main" novalidate>
@csrf
@method('PUT')
<div class="x-ban">{!! S::ic('info', 15) !!}<span>الحسابات المحاسبية التي يُرحَّل عليها مسيّر الرواتب — تُهيَّأ مرة واحدة هنا بدل اختيارها في كل مسيّر.</span><span style="flex:1"></span><span class="x-chip c-w x-dirty">تغييرات غير محفوظة</span></div>
<section class="x-card"><h3>{!! S::ic('coins') !!}ربط الحسابات<span class="sp"></span><span class="x-n">{{ count($ROWS) }} حسابات</span></h3>
@foreach ($ROWS as [$name, $label, $hint])
<div class="x-row"><div><b>{{ $label }}</b>@if ($hint)<span class="d">{{ $hint }}</span>@endif @error($name)<p class="x-err">{{ $message }}</p>@enderror</div><div style="flex:0 0 340px"><select class="x-i" name="{{ $name }}" aria-label="{{ $label }}"><option value="">اختر حساب...</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected((int) old($name, $setting->{$name}) === (int) $a->id)>{{ $a->code }} — {{ $a->name_ar }}</option>@endforeach</select></div></div>
@endforeach
</section>
<div class="x-foot"><span>لا يُغيَّر ترحيل مسيّرات سابقة بتغيير هذه الحسابات.</span></div>
</form>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  $('#bSave').addEventListener('click', function () { SFORM.requestSubmit(); });
  GkNav.init({ root: '#sform', modal: dlgOpen });
});
</script>
@endpush
