@extends('layouts.app')

@section('title', 'افتراضيات البيع والدفع')

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <section class="overflow-hidden rounded-3xl bg-gradient-to-l from-[#1E3A5F] to-[#0F1D30] p-7 text-white shadow-xl">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div><p class="mb-2 text-xs font-bold text-[#CDD3DA]">إعدادات النظام</p><h1 class="text-2xl font-black">افتراضيات البيع والحسابات والدفع</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-white/65">حدد حسابات المخزون والمبيعات والتكلفة وحساب الاستلام الافتراضي لكل طريقة دفع، بشكل مستقل لكل مستودع.</p></div>
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10"><i data-lucide="wallet-cards" class="h-7 w-7"></i></span>
        </div>
    </section>

    @if ($errors->any())<div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"><ul class="list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-6 text-amber-900"><i data-lucide="info" class="me-1 inline h-4 w-4"></i>عند اختيار قطع من مستودع واحد في فاتورة البيع أو حجز العربون، يختار النظام حساب الاستلام الافتراضي حسب طريقة الدفع. يمكن للموظف تغييره في المستند قبل الحفظ.</div>

    @php
        $cashOptionsGeneral = $cashAccounts->map(fn($account) => ['id'=>$account->id,'label'=>$account->name,'sublabel'=>$account->type==='bank'?'بنك':'صندوق']);
    @endphp
    <form method="POST" action="{{ route('settings.payment-defaults.update') }}" class="overflow-visible rounded-2xl border border-slate-200 bg-white shadow-sm">@csrf @method('PUT')
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/70 px-5 py-4"><div><h2 class="font-extrabold text-slate-800">حسابات الاستلام الافتراضية لكل طريقة دفع (عامة)</h2><p class="text-xs text-slate-400">تُستخدم في فواتير البيع وسندات القبض والصرف تلقائيًا عند اختيار طريقة الدفع، ويمكن تغييرها داخل المستند. إعداد المستودع أدناه (إن وُجد) له الأولوية في فاتورة البيع.</p></div></div>
        <div class="grid gap-4 p-5 lg:grid-cols-3">
            <x-search-select name="default_cash_account_id" label="عند الدفع نقدًا" :selected="old('default_cash_account_id',$paymentDefaults->default_cash_account_id)" :options="$cashOptionsGeneral" placeholder="بدون حساب افتراضي..." />
            <x-search-select name="default_transfer_account_id" label="عند التحويل البنكي" :selected="old('default_transfer_account_id',$paymentDefaults->default_transfer_account_id)" :options="$cashOptionsGeneral" placeholder="بدون حساب افتراضي..." />
            @if (current_workspace_is_no_stock())
            @php $dt = in_array($paymentDefaults->sales_default_tax_mode, ['inclusive', 'exclusive'], true) ? $paymentDefaults->sales_default_tax_mode : 'inclusive'; @endphp
            <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">طريقة الضريبة الافتراضية في فاتورة البيع</label>
                <select name="sales_default_tax_mode" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm"><option value="inclusive" @selected($dt === 'inclusive')>شامل الضريبة</option><option value="exclusive" @selected($dt === 'exclusive')>مضافة للقيمة (+15%)</option></select></div>
            @endif
            <x-search-select name="default_card_account_id" label="عند الدفع بالشبكة" :selected="old('default_card_account_id',$paymentDefaults->default_card_account_id)" :options="$cashOptionsGeneral" placeholder="بدون حساب افتراضي..." />
        </div>
        <div class="flex justify-end border-t border-slate-100 px-5 py-3"><button class="inline-flex items-center gap-2 rounded-xl bg-[#1E3A5F] px-5 py-2.5 text-sm font-extrabold text-white hover:bg-[#19304E]"><i data-lucide="save" class="h-4 w-4"></i>حفظ الافتراضيات العامة</button></div>
    </form>

    <form method="POST" action="{{ route('settings.sales-defaults.update') }}" class="space-y-5">@csrf @method('PUT')
        @forelse($warehouses as $warehouse)
            @php
                $accountOptions = fn($accounts) => $accounts->map(fn($account) => ['id'=>$account->id,'label'=>$account->code.' — '.$account->name_ar]);
                $cashOptions = $cashAccounts->map(fn($account) => ['id'=>$account->id,'label'=>$account->name,'sublabel'=>$account->type==='bank'?'بنك':'صندوق']);
            @endphp
            <section class="overflow-visible rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/70 px-5 py-4"><div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#1E3A5F]/10 text-[#1E3A5F]"><i data-lucide="warehouse" class="h-5 w-5"></i></span><div><h2 class="font-extrabold text-slate-800">{{ $warehouse->name }}</h2><p class="text-xs text-slate-400">رمز المستودع: {{ $warehouse->code }}</p></div></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">مستودع مخزون</span></div>
                <div class="grid gap-6 p-5 lg:grid-cols-2">
                    <div><div class="mb-4"><h3 class="text-sm font-extrabold text-slate-800">الحسابات المحاسبية للبيع</h3><p class="text-xs text-slate-400">الحسابات المستخدمة تلقائيًا عند ترحيل مبيعات قطع المستودع.</p></div><div class="space-y-4">
                        <x-search-select name="warehouses[{{ $warehouse->id }}][inventory_account_id]" label="حساب المخزون" :selected="old('warehouses.'.$warehouse->id.'.inventory_account_id',$warehouse->inventory_account_id)" :options="$accountOptions($inventoryAccounts)" placeholder="اختر حساب المخزون..." />
                        <x-search-select name="warehouses[{{ $warehouse->id }}][revenue_account_id]" label="حساب إيرادات المبيعات" :selected="old('warehouses.'.$warehouse->id.'.revenue_account_id',$warehouse->revenue_account_id)" :options="$accountOptions($revenueAccounts)" placeholder="اختر حساب الإيرادات..." />
                        <x-search-select name="warehouses[{{ $warehouse->id }}][cost_of_sales_account_id]" label="حساب تكلفة المبيعات" :selected="old('warehouses.'.$warehouse->id.'.cost_of_sales_account_id',$warehouse->cost_of_sales_account_id)" :options="$accountOptions($costOfSalesAccounts)" placeholder="اختر حساب التكلفة..." />
                    </div></div>
                    <div><div class="mb-4"><h3 class="text-sm font-extrabold text-slate-800">حسابات استلام الدفع الافتراضية</h3><p class="text-xs text-slate-400">تظهر تلقائيًا حسب طريقة الدفع ويمكن تغييرها داخل الفاتورة.</p></div><div class="space-y-4">
                        <x-search-select name="warehouses[{{ $warehouse->id }}][default_cash_account_id]" label="عند الدفع نقدًا" :selected="old('warehouses.'.$warehouse->id.'.default_cash_account_id',$warehouse->default_cash_account_id)" :options="$cashOptions" placeholder="بدون حساب افتراضي..." />
                        <x-search-select name="warehouses[{{ $warehouse->id }}][default_transfer_account_id]" label="عند التحويل البنكي" :selected="old('warehouses.'.$warehouse->id.'.default_transfer_account_id',$warehouse->default_transfer_account_id)" :options="$cashOptions" placeholder="بدون حساب افتراضي..." />
                        <x-search-select name="warehouses[{{ $warehouse->id }}][default_card_account_id]" label="عند الدفع بالشبكة" :selected="old('warehouses.'.$warehouse->id.'.default_card_account_id',$warehouse->default_card_account_id)" :options="$cashOptions" placeholder="بدون حساب افتراضي..." />
                    </div></div>
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">لا توجد مستودعات مخزون. أنشئ مستودعًا أولًا ثم عد إلى هذه الصفحة.</div>
        @endforelse
        @if($warehouses->isNotEmpty())<div class="sticky bottom-4 z-20 flex justify-end"><button class="inline-flex items-center gap-2 rounded-xl bg-[#1E3A5F] px-6 py-3 text-sm font-extrabold text-white shadow-xl hover:bg-[#19304E]"><i data-lucide="save" class="h-4 w-4"></i>حفظ جميع الافتراضيات</button></div>@endif
    </form>
</div>
@endsection
