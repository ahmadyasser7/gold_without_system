@extends('layouts.app')

@section('title', 'حسابات الرواتب')

@section('content')
@php
    $accountOptions = $accounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name_ar, 'sublabel' => $a->code]);
@endphp
<div class="mx-auto max-w-[900px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="wallet" class="h-4 w-4"></i>
                إعدادات النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">حسابات الرواتب</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">الحسابات المحاسبية اللي يترحّل عليها ترحيل مسيّر الرواتب — هيّئها مرة وحدة هنا بدل ما تُختار كل مسيّر.</p>
        </div>
    </section>

    <form method="POST" action="{{ route('settings.payroll-accounts.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="link-2" class="h-4 w-4"></i></span>
                ربط الحسابات
            </h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-search-select name="payroll_expense_account_id" label="مصروف الرواتب والبدلات" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    :selected="old('payroll_expense_account_id', $setting->payroll_expense_account_id)"
                    :options="$accountOptions" />

                <x-search-select name="payroll_payable_account_id" label="رواتب مستحقة (التزام الصافي للموظفين)" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    :selected="old('payroll_payable_account_id', $setting->payroll_payable_account_id)"
                    :options="$accountOptions" />

                <x-search-select name="gosi_company_expense_account_id" label="مصروف حصة الشركة بالتأمينات" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    :selected="old('gosi_company_expense_account_id', $setting->gosi_company_expense_account_id)"
                    :options="$accountOptions" />

                <x-search-select name="gosi_payable_account_id" label="تأمينات اجتماعية مستحقة (GOSI)" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    :selected="old('gosi_payable_account_id', $setting->gosi_payable_account_id)"
                    :options="$accountOptions" />

                <x-search-select name="employee_advances_account_id" label="سلف وعهد الموظفين" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    :selected="old('employee_advances_account_id', $setting->employee_advances_account_id)"
                    :options="$accountOptions" />

                <x-search-select name="late_penalties_account_id" label="حساب غرامات التأخير" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    :selected="old('late_penalties_account_id', $setting->late_penalties_account_id)"
                    :options="$accountOptions" />

                <x-search-select name="other_deductions_account_id" label="حساب الخصومات الأخرى" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    :selected="old('other_deductions_account_id', $setting->other_deductions_account_id)"
                    :options="$accountOptions" />
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ الإعدادات
            </button>
        </div>
    </form>
</div>
@endsection
