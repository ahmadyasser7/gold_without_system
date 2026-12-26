@extends('layouts.app')

@section('title', 'تعديل معرض '.$exhibition->code)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-edit-basics", "title": "بيانات المعرض الأساسية", "description": "اسم المعرض إلزامي. أما المدينة والموقع/القاعة وجهة التنظيم فكلها اختيارية. كود المعرض ثابت ولا يتغير بعد الإنشاء."},
    {"id": "exhibition-edit-dates", "title": "مدة المعرض", "description": "تاريخ البداية وتاريخ النهاية كلاهما إلزامي، ويجب ألا يسبق تاريخ النهاية تاريخ البداية."},
    {"id": "exhibition-edit-accounts", "title": "الحسابات المحاسبية", "description": "اختيارية كلها: حساب الإيراد، وتكلفة المبيعات، وأمانات موردي القطع الخارجية، وذمم العملاء. تُستخدم فقط لو اخترت ترحيل قيود المعرض عند إقفاله، فحدّدها قبل الإقفال لو تريد الترحيل."},
    {"id": "exhibition-edit-templates", "title": "قوالب الطباعة", "description": "اختيارية: قالب فاتورة البيع، والمرتجع، وسند النقل (عادي ومصوّر). لو تركتها بلا اختيار تُستخدم القوالب الافتراضية العامة من الإعدادات."},
    {"id": "exhibition-edit-actions", "title": "حفظ التعديلات", "description": "بعد التأكد من الحقول الإلزامية (الاسم والتاريخان) اضغط \"حفظ التعديلات\" وسترجع لصفحة المعرض."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[900px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.show', $exhibition),
        'title' => 'تعديل معرض '.$exhibition->code,
    ])

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('exhibitions.update', $exhibition) }}">
        @csrf
        @method('PUT')
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                    <i data-lucide="building-2" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">بيانات المعرض</h2>
                    <p class="text-[11px] text-slate-400">كود المعرض {{ $exhibition->code }} لا يتغير بعد الإنشاء</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div class="sm:col-span-2" data-onboarding-id="exhibition-edit-basics">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المعرض <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $exhibition->name) }}" required class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المدينة</label>
                    <input type="text" name="city" value="{{ old('city', $exhibition->city) }}" class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الموقع / القاعة</label>
                    <input type="text" name="location" value="{{ old('location', $exhibition->location) }}" class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">جهة التنظيم</label>
                    <input type="text" name="organizer_name" value="{{ old('organizer_name', $exhibition->organizer_name) }}" class="{{ $field }}">
                </div>

                <div></div>

                <div data-onboarding-id="exhibition-edit-dates">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ البداية <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="start_date" value="{{ old('start_date', $exhibition->start_date->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ النهاية <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="end_date" value="{{ old('end_date', $exhibition->end_date->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 px-5 py-4">
                <h3 class="mb-1 text-sm font-bold text-slate-800">صندوق نقدية المعرض</h3>
                @if ($cashBox)
                    <p class="text-xs leading-6 text-slate-500">
                        مفعّل — <span class="font-bold text-slate-700">{{ $cashBox->name }}</span>.
                        @if (! $cashBox->is_active)
                            <span class="font-bold text-red-600">مُعطَّل (تمت تسويته وإقفاله).</span>
                        @endif
                        لا يمكن تعطيله من هنا — يُعطَّل تلقائيًا عند إقفال المعرض بعد تسوية رصيده.
                    </p>
                @else
                    <p class="mb-4 text-xs leading-6 text-slate-500">اختياري — صندوق منفصل لمبيعات ومصاريف المعرض النقدية، رصيده تشغيلي أثناء نشاط المعرض ويُسوَّى لصندوق شركة حقيقي عند الإقفال. يُفعَّل مرة واحدة فقط.</p>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-[#A8B0BB] has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-[#7F1D2D]/[0.04]">
                        <input type="checkbox" id="enable_cash_box" name="enable_cash_box" value="1" class="mt-0.5" {{ old('enable_cash_box') ? 'checked' : '' }}>
                        <span>
                            <span class="block text-sm font-bold text-slate-800">تفعيل صندوق نقدية مستقل لهذا المعرض</span>
                        </span>
                    </label>
                    <div id="cash_box_opening_balance_wrap" class="mt-3 max-w-xs {{ old('enable_cash_box') ? '' : 'hidden' }}">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">الرصيد الافتتاحي (اختياري)</label>
                        <input type="number" step="0.01" min="0" name="cash_box_opening_balance" value="{{ old('cash_box_opening_balance', 0) }}" inputmode="decimal" placeholder="0.00" class="{{ $field }}">
                    </div>
                @endif
            </div>

            <div class="border-t border-slate-100 px-5 py-4" data-onboarding-id="exhibition-edit-accounts">
                <h3 class="mb-1 text-sm font-bold text-slate-800">الحسابات المحاسبية</h3>
                <p class="mb-4 text-xs leading-6 text-slate-500">تُستخدم فقط لو رحّلت قيود هذا المعرض عند إقفاله — لازم تحددها قبل الإقفال لو تبي ترحّل.</p>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">حساب إيراد مبيعات المعرض</label>
                        <x-search-select name="revenue_account_id" label="حساب الإيراد" :hideLabel="true"
                            :selected="old('revenue_account_id', $exhibition->revenue_account_id)"
                            :options="$revenueAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->code.' — '.$a->name_ar])"
                            placeholder="اختر حساب..." searchPlaceholder="ابحث..." />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">حساب تكلفة مبيعات المعرض</label>
                        <x-search-select name="cost_of_sales_account_id" label="حساب التكلفة" :hideLabel="true"
                            :selected="old('cost_of_sales_account_id', $exhibition->cost_of_sales_account_id)"
                            :options="$costOfSalesAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->code.' — '.$a->name_ar])"
                            placeholder="اختر حساب..." searchPlaceholder="ابحث..." />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">حساب أمانات موردي القطع الخارجية</label>
                        <x-search-select name="external_supplier_payable_account_id" label="حساب الأمانات" :hideLabel="true"
                            :selected="old('external_supplier_payable_account_id', $exhibition->external_supplier_payable_account_id)"
                            :options="$liabilityAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->code.' — '.$a->name_ar])"
                            placeholder="اختر حساب..." searchPlaceholder="ابحث..." />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">حساب ذمم عملاء المعارض</label>
                        <x-search-select name="customer_receivable_account_id" label="حساب الذمم" :hideLabel="true"
                            :selected="old('customer_receivable_account_id', $exhibition->customer_receivable_account_id)"
                            :options="$assetAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->code.' — '.$a->name_ar])"
                            placeholder="اختر حساب..." searchPlaceholder="ابحث..." />
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 px-5 py-4" data-onboarding-id="exhibition-edit-templates">
                <h3 class="mb-1 text-sm font-bold text-slate-800">قوالب الطباعة</h3>
                <p class="mb-4 text-xs leading-6 text-slate-500">اختياري — لو ما حددت شي، تُستخدم القوالب الافتراضية العامة (الإعدادات ← الطباعة).</p>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">قالب فاتورة البيع</label>
                        <select name="sale_template_id" class="{{ $field }}">
                            <option value="">القالب الافتراضي العام</option>
                            @foreach ($saleTemplates as $template)
                                <option value="{{ $template->id }}" {{ old('sale_template_id', $exhibition->sale_template_id) == $template->id ? 'selected' : '' }}>{{ $template->name }}{{ $template->is_default ? ' (افتراضي عام)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">قالب المرتجع</label>
                        <select name="return_template_id" class="{{ $field }}">
                            <option value="">القالب الافتراضي العام</option>
                            @foreach ($returnTemplates as $template)
                                <option value="{{ $template->id }}" {{ old('return_template_id', $exhibition->return_template_id) == $template->id ? 'selected' : '' }}>{{ $template->name }}{{ $template->is_default ? ' (افتراضي عام)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if ($saleTemplates->isEmpty())
                    <p class="mt-3 text-xs text-slate-400">ما فيه قوالب مخصصة بعد لفواتير المعرض — <a href="{{ route('print-templates.create', ['type' => 'exhibition_sale_invoice']) }}" class="font-bold text-[#7F1D2D] hover:underline">أنشئ واحد من هنا</a>.</p>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4" data-onboarding-id="exhibition-edit-actions">
                <a href="{{ route('exhibitions.show', $exhibition) }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ التعديلات
                </button>
            </div>
        </div>
    </form>
</div>
<script>
    (function () {
        var checkbox = document.getElementById('enable_cash_box');
        var wrap = document.getElementById('cash_box_opening_balance_wrap');
        if (!checkbox || !wrap) return;
        checkbox.addEventListener('change', function () { wrap.classList.toggle('hidden', !checkbox.checked); });
    })();
</script>
@endsection
