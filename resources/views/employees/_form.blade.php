@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم الكامل <span class="text-red-500">*</span></label>
        <input id="name" type="text" name="name" value="{{ old('name', $employee->name ?? '') }}" required
            placeholder="اسم الموظف" class="{{ $field }}">
        @error('name')
            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @php
        $codeLocked = isset($employee) && filled($employee->employee_code);
    @endphp
    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">
            رمز الموظف
            <span class="font-normal text-slate-400">(3 أرقام — يدخل به الموظف ويظهر في المسيّرات والتقارير)</span>
        </label>
        <div class="relative">
            <i data-lucide="hash" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input id="employee_code" type="text" name="employee_code" inputmode="numeric" pattern="\d{3}" maxlength="3" minlength="3"
                value="{{ old('employee_code', $employee->employee_code ?? '') }}" {{ $codeLocked ? 'readonly' : '' }}
                placeholder="مثال: 101" class="{{ $field }} ps-9 font-bold tracking-[0.25em] {{ $codeLocked ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}">
        </div>
        @if ($codeLocked)
            <p class="mt-1 text-[11px] text-slate-400">الرمز ثابت ولا يمكن تغييره بعد حفظه.</p>
        @endif
        @error('employee_code')
            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">
            البريد الإلكتروني <span class="font-normal text-slate-400">(اختياري إذا أدخلت الرمز)</span>
        </label>
        <div class="relative">
            <i data-lucide="mail" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input id="email" type="email" name="email" value="{{ old('email', isset($employee) ? $employee->displayEmail() : '') }}"
                placeholder="employee@company.com" class="{{ $field }} ps-9">
        </div>
        @error('email')
            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">
            كلمة المرور
            @if(isset($employee))
                <span class="font-normal text-slate-400">(اتركها فارغة لعدم التغيير)</span>
            @else
                <span class="text-red-500">*</span>
            @endif
        </label>
        <div class="relative">
            <i data-lucide="lock" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input id="password" type="password" name="password" {{ isset($employee) ? '' : 'required' }} minlength="8"
                placeholder="8 أحرف على الأقل" class="{{ $field }} ps-9 pe-9">
            <button type="button" onclick="toggleEmployeePassword('password')"
                class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 transition hover:text-slate-600">
                <i data-lucide="eye" class="h-4 w-4"></i>
            </button>
        </div>
        @error('password')
            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">
            تأكيد كلمة المرور @if(!isset($employee))<span class="text-red-500">*</span>@endif
        </label>
        <div class="relative">
            <i data-lucide="lock" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input id="password_confirmation" type="password" name="password_confirmation" {{ isset($employee) ? '' : 'required' }}
                class="{{ $field }} ps-9 pe-9">
            <button type="button" onclick="toggleEmployeePassword('password_confirmation')"
                class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 transition hover:text-slate-600">
                <i data-lucide="eye" class="h-4 w-4"></i>
            </button>
        </div>
    </div>

    <div>
        <x-search-select name="role_id" label="الدور"
            :selected="old('role_id', $employee->role_id ?? '')"
            :options="$roles->map(fn ($r) => ['id' => $r->id, 'label' => $r->name])"
            placeholder="— بدون دور —" searchPlaceholder="ابحث..." />
    </div>

    <div>
        <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5">
            <span class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                <i data-lucide="user-check" class="h-4 w-4 text-slate-400"></i>
                الحساب مفعّل
            </span>
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"
                {{ old('is_active', $employee->is_active ?? true) ? 'checked' : '' }}>
        </label>
    </div>

    <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-slate-50/40 p-4">
        <h3 class="flex items-center gap-2 text-sm font-bold text-slate-700">
            <i data-lucide="wallet" class="h-4 w-4 text-slate-400"></i>
            الراتب والبدلات
        </h3>
        <p class="mt-1 text-[11px] text-slate-400">تُستخدم تلقائيًا عند توليد مسيّر رواتب جديد لهذا الموظف.</p>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الراتب الأساسي</label>
                <input type="number" name="base_salary" step="0.01" min="0"
                    value="{{ old('base_salary', $employee->base_salary ?? 0) }}" class="{{ $field }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بدل سكن</label>
                <input type="number" name="housing_allowance" step="0.01" min="0"
                    value="{{ old('housing_allowance', $employee->housing_allowance ?? 0) }}" class="{{ $field }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بدل انتقال</label>
                <input type="number" name="transport_allowance" step="0.01" min="0"
                    value="{{ old('transport_allowance', $employee->transport_allowance ?? 0) }}" class="{{ $field }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بدل وجبة</label>
                <input type="number" name="meal_allowance" step="0.01" min="0"
                    value="{{ old('meal_allowance', $employee->meal_allowance ?? 0) }}" class="{{ $field }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بدل هاتف</label>
                <input type="number" name="phone_allowance" step="0.01" min="0"
                    value="{{ old('phone_allowance', $employee->phone_allowance ?? 0) }}" class="{{ $field }}">
            </div>
        </div>

        @php
            $gosiEnabled = old('gosi_enabled', $employee->gosi_enabled ?? false);
            $medicalEnabled = old('medical_insurance_enabled', $employee->medical_insurance_enabled ?? false);
        @endphp

        <div class="mt-4 border-t border-slate-200 pt-4">
            <label class="flex items-center justify-between gap-3" for="gosi_enabled">
                <span class="text-sm font-semibold text-slate-700">التأمينات الاجتماعية (GOSI)</span>
                <input type="hidden" name="gosi_enabled" value="0">
                <input type="checkbox" id="gosi_enabled" name="gosi_enabled" value="1" onchange="toggleEmployeePayrollFields()"
                    class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" {{ $gosiEnabled ? 'checked' : '' }}>
            </label>
            <div id="gosi-fields" class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2" style="display: {{ $gosiEnabled ? 'grid' : 'none' }};">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة خصم الموظف (%)</label>
                    <input type="number" name="gosi_employee_percent" step="0.01" min="0" max="100"
                        value="{{ old('gosi_employee_percent', $employee->gosi_employee_percent ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة تحمّل الشركة (%)</label>
                    <input type="number" name="gosi_company_percent" step="0.01" min="0" max="100"
                        value="{{ old('gosi_company_percent', $employee->gosi_company_percent ?? '') }}" class="{{ $field }}">
                </div>
            </div>
        </div>

        <div class="mt-4 border-t border-slate-200 pt-4">
            <label class="flex items-center justify-between gap-3" for="medical_insurance_enabled">
                <span class="text-sm font-semibold text-slate-700">تأمين طبي</span>
                <input type="hidden" name="medical_insurance_enabled" value="0">
                <input type="checkbox" id="medical_insurance_enabled" name="medical_insurance_enabled" value="1" onchange="toggleEmployeePayrollFields()"
                    class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" {{ $medicalEnabled ? 'checked' : '' }}>
            </label>
            <p class="mt-1 text-[11px] text-slate-400">مصروف تتحمّله الشركة بالكامل — ما يؤثر على صافي راتب الموظف.</p>
            <div id="medical-fields" class="mt-3" style="display: {{ $medicalEnabled ? 'block' : 'none' }};">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">التكلفة الشهرية</label>
                <input type="number" name="medical_insurance_monthly_cost" step="0.01" min="0"
                    value="{{ old('medical_insurance_monthly_cost', $employee->medical_insurance_monthly_cost ?? '') }}" class="{{ $field }}">
            </div>
        </div>
    </div>

    @php
        $commissionSetting = $employee->commissionSetting ?? null;
        $commissionEnabled = old('commission_enabled', $commissionSetting->enabled ?? false);
        $commissionMethod = old('commission_method', $commissionSetting->method ?? '');
        $variantDefinitions = $variantDefinitions ?? collect();
    @endphp
    <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-slate-50/40 p-4">
        <label class="flex items-center justify-between gap-3" for="commission_enabled">
            <span class="flex items-center gap-2 text-sm font-bold text-slate-700">
                <i data-lucide="percent" class="h-4 w-4 text-slate-400"></i>
                تفعيل العمولة لهذا الموظف
            </span>
            <input type="hidden" name="commission_enabled" value="0">
            <input type="checkbox" id="commission_enabled" name="commission_enabled" value="1" onchange="toggleCommissionFields()"
                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" {{ $commissionEnabled ? 'checked' : '' }}>
        </label>
        <p class="mt-1.5 text-[11px] text-slate-400">تُحتسب تلقائيًا وتُحفظ كسجل عمولة عند ترحيل فاتورة بيع محدد فيها هذا الموظف كبائع.</p>

        <div id="commission-fields" class="mt-4 space-y-4" style="display: {{ $commissionEnabled ? 'block' : 'none' }};">
            <div>
                <x-search-select id="commission_method" name="commission_method" label="طريقة الاحتساب" onchange="toggleCommissionMethod()"
                    :selected="$commissionMethod"
                    :options="collect(\App\Models\EmployeeCommissionSetting::METHODS)->map(fn ($label, $key) => ['id' => $key, 'label' => $label])->values()"
                    placeholder="اختر طريقة..." searchPlaceholder="ابحث..." />
            </div>

            <div class="commission-method-group grid grid-cols-1 gap-4 sm:grid-cols-2" data-method="invoice_percent" {{ $commissionMethod !== 'invoice_percent' ? 'hidden' : '' }}>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">النسبة من إجمالي الفاتورة (%)</label>
                    <input type="number" name="commission_invoice_percent" step="0.01" min="0" max="100"
                        value="{{ old('commission_invoice_percent', $commissionSetting->invoice_percent ?? '') }}" class="{{ $field }}">
                </div>
            </div>

            <div class="commission-method-group grid grid-cols-1 gap-4 sm:grid-cols-2" data-method="profit_percent" {{ $commissionMethod !== 'profit_percent' ? 'hidden' : '' }}>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">النسبة من الربح (%)</label>
                    <input type="number" name="commission_profit_percent" step="0.01" min="0" max="100"
                        value="{{ old('commission_profit_percent', $commissionSetting->profit_percent ?? '') }}" class="{{ $field }}">
                </div>
            </div>

            <div class="commission-method-group grid grid-cols-1 gap-4 sm:grid-cols-2" data-method="fixed_per_invoice" {{ $commissionMethod !== 'fixed_per_invoice' ? 'hidden' : '' }}>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ ثابت لكل فاتورة (ريال)</label>
                    <input type="number" name="commission_fixed_per_invoice" step="0.01" min="0"
                        value="{{ old('commission_fixed_per_invoice', $commissionSetting->fixed_per_invoice ?? '') }}" class="{{ $field }}">
                </div>
            </div>

            <div class="commission-method-group grid grid-cols-1 gap-4 sm:grid-cols-2" data-method="gem_rates" {{ $commissionMethod !== 'gem_rates' ? 'hidden' : '' }}>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">سعر جرام الذهب (ريال)</label>
                    <input type="number" name="commission_gold_rate" step="0.01" min="0"
                        value="{{ old('commission_gold_rate', $commissionSetting->gold_rate ?? '') }}" class="{{ $field }}">
                </div>
                @forelse ($variantDefinitions as $definition)
                    @php
                        $existingRate = optional(optional($commissionSetting)->variantRates?->firstWhere('variant_definition_id', $definition->id))->rate;
                    @endphp
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $definition->name }} @if($definition->unit)({{ $definition->unit }})@endif</label>
                        <input type="number" name="commission_variant_rates[{{ $definition->id }}]" step="0.01" min="0"
                            value="{{ old('commission_variant_rates.'.$definition->id, $existingRate) }}" class="{{ $field }}">
                    </div>
                @empty
                    <p class="sm:col-span-2 text-[11px] text-slate-400">لا توجد متغيرات أحجار رقمية معرّفة بعد — أضفها من صفحة <a href="{{ route('variant-definitions.index') }}" class="font-semibold text-[#7F1D2D] hover:underline">تعريفات المتغيرات</a>.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
    function toggleEmployeePayrollFields() {
        document.getElementById('gosi-fields').style.display = document.getElementById('gosi_enabled').checked ? 'grid' : 'none';
        document.getElementById('medical-fields').style.display = document.getElementById('medical_insurance_enabled').checked ? 'block' : 'none';
    }

    function toggleCommissionFields() {
        var enabled = document.getElementById('commission_enabled').checked;
        document.getElementById('commission-fields').style.display = enabled ? 'block' : 'none';
    }

    function toggleCommissionMethod() {
        var method = document.getElementById('commission_method').value;
        document.querySelectorAll('.commission-method-group').forEach(function (group) {
            group.hidden = group.dataset.method !== method;
        });
    }
</script>
