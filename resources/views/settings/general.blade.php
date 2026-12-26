@extends('layouts.app')

@section('title', 'الإعدادات العامة')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="settings" class="h-4 w-4"></i>
                إعدادات النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الإعدادات العامة</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">إدارة بيانات الشركة والشعار والأسعار والضرائب الافتراضية المستخدمة بالنظام.</p>
        </div>
    </section>

    @include('settings._general-tabs')

    <form method="POST" action="{{ route('settings.general.update') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="building-2" class="h-4 w-4"></i></span>
                    بيانات الشركة
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الشركة</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $setting->company_name) }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">الرقم الضريبي</label>
                        <input type="text" name="tax_number" value="{{ old('tax_number', $setting->tax_number) }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">السجل التجاري</label>
                        <input type="text" name="commercial_register" value="{{ old('commercial_register', $setting->commercial_register) }}" inputmode="numeric" class="{{ $field }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">العنوان</label>
                        <input type="text" name="company_address" value="{{ old('company_address', $setting->company_address) }}" class="{{ $field }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">شعار الشركة</label>
                        <div class="flex items-center gap-4">
                            @if ($setting->company_logo)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($setting->company_logo) }}" class="h-16 w-16 rounded-xl border border-slate-200 object-contain bg-white p-1">
                            @else
                                <span class="flex h-16 w-16 items-center justify-center rounded-xl border border-dashed border-slate-300 text-slate-300"><i data-lucide="image" class="h-6 w-6"></i></span>
                            @endif
                            <input type="file" name="company_logo" accept="image/*" class="{{ $field }} max-w-xs">
                        </div>
                        @error('company_logo')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="coins" class="h-4 w-4"></i></span>
                    الأسعار والضرائب
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">سعر جرام الذهب</label>
                        <input type="number" step="0.01" min="0" name="gold_price_per_gram" value="{{ old('gold_price_per_gram', $setting->gold_price_per_gram) }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة الضريبة (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ old('tax_rate', $setting->tax_rate) }}" class="{{ $field }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">العملة</label>
                        <input type="text" name="currency" value="{{ old('currency', $setting->currency) }}" class="{{ $field }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">حد المعاملة النقدية (ر.س)</label>
                        <input type="number" step="0.01" min="0" name="cash_transaction_threshold" value="{{ old('cash_transaction_threshold', $setting->cash_transaction_threshold) }}" class="{{ $field }}" placeholder="اتركه فارغًا لتعطيل التحقق">
                        @error('cash_transaction_threshold')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-[11px] leading-5 text-slate-400">عند تعبئته: أي فاتورة بيع لزبون نقدي يتجاوز مبلغها هذا الحد تطلب بيانات هوية إضافية قبل الحفظ (طبقة حذر داخلية لمكافحة غسيل الأموال — راجع صفحة العميل). اتركه فارغًا لتعطيل هذا التحقق تمامًا.</p>
                    </div>
                </div>

                <p class="mt-4 rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-700">
                    <i data-lucide="triangle-alert" class="inline h-3.5 w-3.5 align-text-bottom"></i>
                    سعر الذهب ونسبة الضريبة مرجعيان للعرض فقط حاليًا، ولا يرتبطان بعد تلقائيًا بحسابات الفواتير. حد المعاملة النقدية مستثنى من هذا — يُطبَّق فعليًا بفاتورة البيع فور تعبئته.
                </p>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-2">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="languages" class="h-4 w-4"></i></span>
                        بيانات الشركة بالإنجليزية
                    </h2>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">مرتبطة بهيدر طباعة التقارير</span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" dir="ltr">
                    <div>
                        <label class="mb-1.5 block text-left text-xs font-semibold text-slate-600">Company Name</label>
                        <input type="text" name="company_name_en" value="{{ old('company_name_en', $setting->company_name_en) }}" class="{{ $field }} text-left" placeholder="Company name in English">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-left text-xs font-semibold text-slate-600">Company Address</label>
                        <input type="text" name="company_address_en" value="{{ old('company_address_en', $setting->company_address_en) }}" class="{{ $field }} text-left" placeholder="Company address in English">
                    </div>
                </div>
                <p class="mt-3 text-xs leading-5 text-slate-400">تُستخدم هذه البيانات تلقائيًا في الجهة الإنجليزية من هيدر التقارير عند تفعيل خيار الهيدر الثنائي من تخصيص الطباعة.</p>
            </section>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ الإعدادات
            </button>
        </div>
    </form>

    @include('settings._theme')
</div>
@endsection
