@extends('layouts.app')

@section('title', 'تفاصيل العميل - '.$customer->name)

@php
    $levelMeta = [
        'high' => ['label' => 'مرتفع', 'badge' => 'bg-red-50 text-red-700 ring-1 ring-red-200'],
        'medium' => ['label' => 'متوسط', 'badge' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200'],
        'low' => ['label' => 'منخفض', 'badge' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200'],
        'none' => ['label' => 'لا يوجد', 'badge' => 'bg-slate-100 text-slate-500 ring-1 ring-slate-200'],
    ];
    $countryOptions = $countries->map(fn ($country) => [
        'id' => $country->id,
        'label' => $country->country_name_ar.' — '.($levelMeta[$country->risk_level]['label'] ?? $country->risk_level),
    ])->all();
@endphp

@section('content')
<div class="mx-auto max-w-[1500px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-white/20 to-white/5 text-lg font-extrabold text-white shadow-sm ring-1 ring-white/15">
                    {{ mb_substr($customer->name, 0, 1) }}
                </span>
                <div>
                    <div class="mb-1.5 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="users-round" class="h-4 w-4"></i>
                        العملاء / تفاصيل العميل
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ $customer->name }}</h1>
                    <p class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-white/65">
                        <span class="rounded-lg bg-white/10 px-2 py-1 font-mono font-bold">#{{ $customer->number }}</span>
                        @if ($customer->phone)
                            <span class="flex items-center gap-1" dir="ltr"><i data-lucide="phone" class="h-3.5 w-3.5"></i>{{ $customer->phone }}</span>
                        @endif
                        <span>عميل منذ {{ $customer->created_at->format('Y-m-d') }}</span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" id="openCustomerEditModal" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="pencil" class="h-4 w-4"></i> تعديل البيانات الأساسية
                </button>
                <a href="{{ route('customer-statement.print', ['customer_id' => [$customer->id]]) }}" target="_blank"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="printer" class="h-4 w-4"></i> طباعة كشف الحساب
                </a>
                <a href="{{ route('sales-invoices.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] transition hover:bg-[#C3C9D1]">
                    <i data-lucide="plus" class="h-4 w-4"></i> فاتورة بيع جديدة
                </a>
                <a href="{{ route('customers.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="arrow-right" class="h-4 w-4"></i> قائمة العملاء
                </a>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">الرصيد الحالي</p>
                    <p class="mt-1 text-lg font-extrabold {{ $balance > 0 ? 'text-[#7F1D2D]' : ($balance < 0 ? 'text-[#16856B]' : 'text-slate-700') }}">
                        {{ number_format(abs($balance), 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س {{ $balance > 0 ? 'مدين' : ($balance < 0 ? 'دائن' : '') }}</span>
                    </p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-[#7F1D2D]"><i data-lucide="wallet" class="h-4 w-4"></i></span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">إجمالي المبيعات</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totalSales, 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B]"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">عدد الفواتير</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($invoiceCount) }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><i data-lucide="file-text" class="h-4 w-4"></i></span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">آخر عملية</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $lastActivityDate ?: '—' }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700"><i data-lucide="clock" class="h-4 w-4"></i></span>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="contact" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="font-extrabold text-slate-800">بيانات التعريف (KYC)</h2>
                    <p class="mt-0.5 text-xs text-slate-400">طبقة حذر داخلية إضافية — ليست التزامًا رسميًا بأي جهة رقابية.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('customers.update', $customer) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-search-select name="identity_type" label="نوع الهوية"
                            :selected="old('identity_type', $customer->identity_type)"
                            :options="collect(\App\Support\IdentityTypes::labels())->map(fn ($label, $id) => ['id' => $id, 'label' => $label])->values()->all()"
                            placeholder="اختر النوع..." searchPlaceholder="ابحث..." />
                        @error('identity_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الهوية</label>
                        <input type="text" name="identity_number" value="{{ old('identity_number', $customer->identity_number) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        @error('identity_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ انتهاء الهوية</label>
                        <input type="date" name="identity_expiry_date" value="{{ old('identity_expiry_date', optional($customer->identity_expiry_date)->format('Y-m-d')) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        @error('identity_expiry_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">المهنة</label>
                        <input type="text" name="profession" value="{{ old('profession', $customer->profession) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        @error('profession') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-search-select name="nationality_country_id" label="الجنسية"
                            :selected="old('nationality_country_id', $customer->nationality_country_id)"
                            :options="$countryOptions"
                            placeholder="اختر الدولة..." searchPlaceholder="ابحث عن دولة..." />
                        @error('nationality_country_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-search-select name="residence_country_id" label="بلد الإقامة"
                            :selected="old('residence_country_id', $customer->residence_country_id)"
                            :options="$countryOptions"
                            placeholder="اختر الدولة..." searchPlaceholder="ابحث عن دولة..." />
                        @error('residence_country_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                        <i data-lucide="check" class="h-4 w-4"></i> حفظ بيانات التعريف
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="shield-check" class="h-5 w-5"></i></span>
                    <div>
                        <h2 class="font-extrabold text-slate-800">سجل المخاطر</h2>
                        <p class="mt-0.5 text-xs text-slate-400">مؤشرات فردية توعوية، وليست حكمًا نهائيًا على العميل.</p>
                    </div>
                </div>
                <span class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-extrabold {{ $levelMeta[$overallRiskLevel]['badge'] }}">
                    المؤشر الإجمالي: {{ $levelMeta[$overallRiskLevel]['label'] }}
                </span>
            </div>

            <div class="space-y-2">
                @foreach ($indicators as $indicator)
                    <div class="flex items-start justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-700">{{ $indicator['label'] }}</p>
                            <p class="mt-0.5 text-xs leading-5 text-slate-500">{{ $indicator['detail'] }}</p>
                        </div>
                        <span class="shrink-0 rounded-lg px-2.5 py-1 text-[11px] font-extrabold {{ $levelMeta[$indicator['level']]['badge'] }}">
                            {{ $levelMeta[$indicator['level']]['label'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            {{-- المرحلة 5 من ميزة "سجل مخاطر العميل": فحص قوائم العقوبات المجانية (UN/OFAC) --}}
            <div class="mt-4 border-t border-slate-100 pt-4">
                <div class="mb-2 flex items-center gap-2">
                    <i data-lucide="search-check" class="h-4 w-4 text-slate-500"></i>
                    <h3 class="text-sm font-extrabold text-slate-700">فحص قوائم العقوبات (UN/OFAC)</h3>
                </div>
                <p class="mb-3 flex items-start gap-1.5 rounded-lg bg-amber-50 px-3 py-2 text-[11px] leading-5 text-amber-800 ring-1 ring-amber-200">
                    <i data-lucide="triangle-alert" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                    هذا فحص تقريبي آلي مبني على قوائم عقوبات عامة مجانية (UN Security Council وOFAC SDN)، وليس بديلًا عن فحص احترافي (مثل Refinitiv أو ComplyAdvantage) أو التزامًا رسميًا لدى أي جهة رقابية (مثل goAML). أي تطابق يحتاج مراجعة يدوية من موظف مخوَّل قبل اتخاذ أي إجراء، وقد يكون تطابقًا خاطئًا.
                </p>

                @if ($sanctionsResults->isEmpty())
                    <p class="text-xs text-slate-400">لم يُسجَّل أي تطابق محتمل لاسم هذا العميل بعد ضمن آخر فحص.</p>
                @else
                    @php
                        $sanctionsStatusMeta = [
                            'needs_review' => ['label' => 'يحتاج مراجعة', 'badge' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200'],
                            'confirmed' => ['label' => 'تطابق مؤكَّد', 'badge' => 'bg-red-50 text-red-700 ring-1 ring-red-200'],
                            'dismissed' => ['label' => 'ليس تطابقًا', 'badge' => 'bg-slate-100 text-slate-500 ring-1 ring-slate-200'],
                        ];
                    @endphp
                    <div class="space-y-2">
                        @foreach ($sanctionsResults as $result)
                            <div class="rounded-xl border p-3 {{ $result->status === 'needs_review' ? 'border-amber-200 bg-amber-50/50' : 'border-slate-100 bg-slate-50/60' }}">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-slate-700">{{ $result->matched_name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            نسبة التشابه: {{ number_format((float) $result->similarity_score, 1) }}%
                                            — المصدر: {{ $result->sanctionsListEntry ? strtoupper($result->sanctionsListEntry->source) : '—' }}
                                        </p>
                                        @if ($result->reviewed_at)
                                            <p class="mt-0.5 text-[11px] text-slate-400">راجعها {{ $result->reviewedBy->name ?? '—' }} بتاريخ {{ $result->reviewed_at->format('Y-m-d') }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 rounded-lg px-2.5 py-1 text-[11px] font-extrabold {{ $sanctionsStatusMeta[$result->status]['badge'] }}">
                                        {{ $sanctionsStatusMeta[$result->status]['label'] }}
                                    </span>
                                </div>

                                @if ($result->status === 'needs_review')
                                    <div class="mt-2 flex gap-2">
                                        <form method="POST" action="{{ route('customers.sanctions-results.review', [$customer, $result]) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-red-600 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-red-700">
                                                <i data-lucide="check" class="h-3 w-3"></i> تأكيد
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('customers.sanctions-results.review', [$customer, $result]) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="dismissed">
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50">
                                                <i data-lucide="x" class="h-3 w-3"></i> ليس تطابقًا
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('customers.update', $customer) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="is_pep" value="0">

                <label class="flex cursor-pointer items-center gap-2 text-sm font-bold text-slate-700">
                    <input type="checkbox" name="is_pep" value="1" {{ old('is_pep', $customer->is_pep) ? 'checked' : '' }}
                        class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                    تصنيف يدوي: شخص مُعرَّض سياسيًا (PEP)
                </label>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظة حرة عن المخاطر</label>
                    <textarea name="risk_note" rows="2"
                        class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('risk_note', $customer->risk_note) }}</textarea>
                    @error('risk_note') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                        <i data-lucide="check" class="h-4 w-4"></i> حفظ سجل المخاطر
                    </button>
                </div>
            </form>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="history" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="font-extrabold text-slate-800">كل العمليات</h2>
                    <p class="mt-0.5 text-xs text-slate-400">كل حركات العميل المُرحّلة — نفس بيانات كشف الحساب بالضبط.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('customers.show', $customer) }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                    <input type="date" name="from" value="{{ $from }}"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                    <input type="date" name="to" value="{{ $to }}"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i> تطبيق
                </button>
                @if ($from || $to)
                    <a href="{{ route('customers.show', $customer) }}" title="إعادة تعيين" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2 text-slate-500 transition hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
                <a href="{{ route('customer-statement', ['customer_id' => [$customer->id], 'from' => $from, 'to' => $to]) }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="file-text" class="h-4 w-4"></i> فتح كشف الحساب الكامل
                </a>
            </form>
        </div>

        @include('statements._customer-ledger-table', ['entries' => $entries, 'openingBalance' => $openingBalance, 'from' => $from])
    </section>

    @php($legacyItems = $customer->legacyItems()->orderBy('item_code')->get())
    @if ($legacyItems->isNotEmpty())
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-testid="customer-legacy-items">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                <div>
                    <h2 class="font-extrabold text-slate-800">قطع العميل المسجلة</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $legacyItems->count() }} قطعة — قطع قديمة سبقت الأرصدة الافتتاحية، للتوثيق فقط بلا أثر مالي</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">رقم القطعة</th>
                            <th class="px-5 py-3">البيان</th>
                            <th class="px-5 py-3">الوزن (جم)</th>
                            <th class="px-5 py-3">القيمة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($legacyItems as $legacy)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs font-bold"><a class="text-[#7F1D2D] hover:underline" href="{{ route('items.show', $legacy) }}">{{ $legacy->item_code }}</a></td>
                                <td class="px-5 py-3 text-slate-700">{{ $legacy->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-slate-600">{{ number_format((float) $legacy->weight_g, 3) }}</td>
                                <td class="px-5 py-3 tabular-nums text-slate-700">{{ number_format((float) $legacy->cost, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-slate-100 bg-slate-50/60 font-extrabold text-slate-900">
                            <td class="px-5 py-3" colspan="2">الإجمالي</td>
                            <td class="px-5 py-3 tabular-nums">{{ number_format((float) $legacyItems->sum('weight_g'), 3) }}</td>
                            <td class="px-5 py-3 tabular-nums">{{ number_format((float) $legacyItems->sum('cost'), 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    @endif
</div>

<dialog id="customerEditModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any()) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="pencil" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تعديل بيانات العميل الأساسية</h2>
                <p class="mt-0.5 text-xs text-slate-400">الاسم والتواصل والبيانات الضريبية</p>
            </div>
        </div>
        <button type="button" id="closeCustomerEditModal" aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route('customers.update', $customer) }}" class="max-h-[calc(100vh-9rem)] overflow-y-auto px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')
        @include('customers._form', ['isModal' => true, 'customer' => $customer])
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('customerEditModal');
        var openBtn = document.getElementById('openCustomerEditModal');
        var closeBtn = document.getElementById('closeCustomerEditModal');
        if (!modal || !openBtn) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }
        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        openBtn.addEventListener('click', openModal);
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        // زر "إلغاء" داخل customers._form (نفس partial الفورم المستخدم بمودال الإضافة
        // بصفحة القائمة) يحمل data-close-customer-modal — نربطه هنا لنفس مودال هذي الصفحة.
        modal.querySelectorAll('[data-close-customer-modal]').forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });
        modal.addEventListener('cancel', function () { document.body.classList.remove('overflow-hidden'); });
        modal.addEventListener('click', function (event) {
            var rect = modal.getBoundingClientRect();
            var isBackdrop = event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom;
            if (isBackdrop) closeModal();
        });

        if (modal.hasAttribute('data-open-on-load')) openModal();
    });
</script>
@endsection
