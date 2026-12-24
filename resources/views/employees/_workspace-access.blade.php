{{-- قسم «الوصول لمساحات عمل أخرى» — داخل نموذج تعديل الموظف، يُحفظ بنفس زر الحفظ. --}}
@php
    $wsField = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp
<div class="border-t border-slate-100" id="workspace-access-section">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#14532D]/[0.08] text-[#14532D]">
            <i data-lucide="building-2" class="h-4 w-4"></i>
        </span>
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-slate-800">الوصول لمساحات عمل أخرى</h2>
            <p class="text-[11px] text-slate-400">فعّل مساحة لإضافته إليها بدور خاص بها، أو اختر «بدون دور» ليظهر في المساحة ومسيّر رواتبها فقط دون أن يدخلها. صلاحياته هناك مستقلة تمامًا عن صلاحياته هنا، وراتبه وبدلاته وتأميناته لكل مساحة مستقلة وتُضبط من هنا. أما العمولة فتُضبط من داخل المساحة نفسها.</p>
        </div>
    </div>

    @error('workspace_access')
        <div class="mx-5 mt-4 rounded-xl bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">{{ $message }}</div>
    @enderror

    <div class="space-y-3 p-5">
        @foreach ($workspaceAccess as $ws)
            @php
                $wid = $ws['id'];
                $enabled = (bool) old("workspace_access.$wid.enabled", $ws['enabled']);
                $roleValue = (string) old("workspace_access.$wid.role", $ws['role']);
                $activeValue = (bool) old("workspace_access.$wid.active", $ws['active']);
                $locked = $ws['is_owner'];
                $roleError = $errors->first("workspace_access.$wid.role");
            @endphp
            <div class="rounded-xl border border-slate-200 bg-white" data-ws-card data-ws-id="{{ $wid }}"
                data-roles-url="{{ route('employees.workspace-access.roles', $wid) }}">
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-800">{{ $ws['name'] }}</p>
                        @if ($locked)
                            <p class="text-[11px] text-slate-400">مالك هذه المساحة — لا يُدار وصوله من هنا.</p>
                        @elseif ($ws['linked'])
                            <p class="text-[11px] text-[#16856B]">لديه وصول حاليًا</p>
                        @elseif ($ws['payroll_only'] ?? false)
                            <p class="text-[11px] text-amber-700">في المساحة للرواتب فقط — بلا دور ولا دخول</p>
                        @else
                            <p class="text-[11px] text-slate-400">لا وصول</p>
                        @endif
                    </div>
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center {{ $locked ? 'opacity-50' : '' }}">
                        <input type="hidden" name="workspace_access[{{ $wid }}][enabled]" value="0" {{ $locked ? 'disabled' : '' }}>
                        <input type="checkbox" name="workspace_access[{{ $wid }}][enabled]" value="1" class="peer sr-only" data-ws-toggle
                            {{ $enabled ? 'checked' : '' }} {{ $locked ? 'disabled' : '' }} aria-label="تفعيل الوصول لمساحة {{ $ws['name'] }}">
                        <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-[#16856B] peer-focus-visible:ring-4 peer-focus-visible:ring-[#A8B0BB]/30"></span>
                        <span class="absolute right-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:-translate-x-5"></span>
                    </label>
                </div>

                @unless ($locked)
                    <div class="hidden space-y-3 border-t border-slate-100 bg-slate-50/50 px-4 py-4" data-ws-panel>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الدور في «{{ $ws['name'] }}»</label>
                                <select name="workspace_access[{{ $wid }}][role]" class="{{ $wsField }}" data-ws-role>
                                    <option value="">— اختر —</option>
                                    <option value="none" {{ $roleValue === 'none' ? 'selected' : '' }}>بدون دور (للرواتب فقط — لا يدخل المساحة)</option>
                                    <option value="admin" {{ $roleValue === 'admin' ? 'selected' : '' }}>مدير كامل</option>
                                    @foreach ($ws['roles'] as $r)
                                        <option value="{{ $r['id'] }}" {{ $roleValue === (string) $r['id'] ? 'selected' : '' }}>{{ $r['name'] }}</option>
                                    @endforeach
                                </select>
                                @if ($roleError)
                                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $roleError }}</p>
                                @endif
                            </div>
                            <div class="flex items-end" data-ws-active-wrap>
                                <label class="flex items-center gap-2.5 text-sm font-semibold text-slate-700">
                                    <input type="hidden" name="workspace_access[{{ $wid }}][active]" value="0">
                                    <input type="checkbox" name="workspace_access[{{ $wid }}][active]" value="1" {{ $activeValue ? 'checked' : '' }}
                                        class="h-4 w-4 rounded border-slate-300 text-[#14532D] focus:ring-[#A8B0BB]">
                                    نشط في هذه المساحة
                                </label>
                            </div>
                        </div>

                        @php
                            $pf = fn (string $key) => "workspace_access.$wid.payroll.$key";
                            $pv = fn (string $key, $default = '') => old($pf($key), $ws['payroll'][$key] ?? $default);
                            $pn = fn (string $key) => "workspace_access[$wid][payroll][$key]";
                            $pAmounts = [
                                'base_salary' => 'الراتب الأساسي', 'housing_allowance' => 'بدل سكن', 'transport_allowance' => 'بدل انتقال',
                                'meal_allowance' => 'بدل وجبة', 'phone_allowance' => 'بدل هاتف',
                            ];
                            $gosiOn = (bool) old($pf('gosi_enabled'), $ws['payroll']['gosi_enabled'] ?? false);
                            $medOn = (bool) old($pf('medical_insurance_enabled'), $ws['payroll']['medical_insurance_enabled'] ?? false);
                        @endphp
                        <div class="rounded-xl border border-slate-200 bg-white p-4" data-ws-payroll>
                            <h3 class="flex items-center gap-2 text-sm font-bold text-slate-700">
                                <i data-lucide="wallet" class="h-4 w-4 text-slate-400"></i>
                                الراتب والبدلات في «{{ $ws['name'] }}»
                            </h3>
                            <p class="mt-1 text-[11px] text-slate-400">مستقل عن رواتبه في بقية المساحات، ويُستخدم عند توليد مسيّر رواتب «{{ $ws['name'] }}».</p>

                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                @foreach ($pAmounts as $key => $label)
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $label }}</label>
                                        <input type="number" name="{{ $pn($key) }}" step="0.01" min="0" value="{{ $pv($key, 0) }}" class="{{ $wsField }}">
                                        @if ($errors->has($pf($key)))
                                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $errors->first($pf($key)) }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-3 border-t border-slate-200 pt-3">
                                <label class="flex items-center justify-between gap-3">
                                    <span class="text-sm font-semibold text-slate-700">التأمينات الاجتماعية (GOSI)</span>
                                    <input type="hidden" name="{{ $pn('gosi_enabled') }}" value="0">
                                    <input type="checkbox" name="{{ $pn('gosi_enabled') }}" value="1" data-ws-pay-toggle="gosi"
                                        class="h-4 w-4 rounded border-slate-300 text-[#14532D] focus:ring-[#A8B0BB]" {{ $gosiOn ? 'checked' : '' }}>
                                </label>
                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $gosiOn ? '' : 'hidden' }}" data-ws-pay-fields="gosi">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة خصم الموظف (%)</label>
                                        <input type="number" name="{{ $pn('gosi_employee_percent') }}" step="0.01" min="0" max="100" value="{{ $pv('gosi_employee_percent') }}" class="{{ $wsField }}">
                                        @if ($errors->has($pf('gosi_employee_percent')))
                                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $errors->first($pf('gosi_employee_percent')) }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة تحمّل الشركة (%)</label>
                                        <input type="number" name="{{ $pn('gosi_company_percent') }}" step="0.01" min="0" max="100" value="{{ $pv('gosi_company_percent') }}" class="{{ $wsField }}">
                                        @if ($errors->has($pf('gosi_company_percent')))
                                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $errors->first($pf('gosi_company_percent')) }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 border-t border-slate-200 pt-3">
                                <label class="flex items-center justify-between gap-3">
                                    <span class="text-sm font-semibold text-slate-700">تأمين طبي</span>
                                    <input type="hidden" name="{{ $pn('medical_insurance_enabled') }}" value="0">
                                    <input type="checkbox" name="{{ $pn('medical_insurance_enabled') }}" value="1" data-ws-pay-toggle="medical"
                                        class="h-4 w-4 rounded border-slate-300 text-[#14532D] focus:ring-[#A8B0BB]" {{ $medOn ? 'checked' : '' }}>
                                </label>
                                <div class="mt-3 {{ $medOn ? '' : 'hidden' }}" data-ws-pay-fields="medical">
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">التكلفة الشهرية</label>
                                    <input type="number" name="{{ $pn('medical_insurance_monthly_cost') }}" step="0.01" min="0" value="{{ $pv('medical_insurance_monthly_cost') }}" class="{{ $wsField }}">
                                    @if ($errors->has($pf('medical_insurance_monthly_cost')))
                                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $errors->first($pf('medical_insurance_monthly_cost')) }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-3" data-ws-preview aria-live="polite">
                            <p class="text-xs text-slate-400">اختر دورًا لمعاينة ما يستطيع فعله في هذه المساحة.</p>
                        </div>

                        <p class="text-[11px] text-slate-400">تعديل صلاحيات هذا الدور يتم من داخل مساحة «{{ $ws['name'] }}» نفسها (الأدوار والصلاحيات)؛ لا يمكن فتحه من هنا دون تبديل المساحة.</p>
                    </div>
                @endunless
            </div>
        @endforeach
    </div>
</div>

<script>
    (function () {
        var section = document.getElementById('workspace-access-section');
        if (!section) return;
        var cache = {};

        function loadRoles(card) {
            var url = card.getAttribute('data-roles-url');
            if (!cache[url]) {
                cache[url] = fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
                    .then(function (d) { var map = {}; (d.roles || []).forEach(function (r) { map[String(r.id)] = r; }); return map; });
            }
            return cache[url];
        }

        function el(tag, cls, text) {
            var n = document.createElement(tag);
            if (cls) n.className = cls;
            if (text !== undefined) n.textContent = text;
            return n;
        }

        function renderPreview(card) {
            var box = card.querySelector('[data-ws-preview]');
            var value = card.querySelector('[data-ws-role]').value;
            box.textContent = '';

            if (!value) {
                box.appendChild(el('p', 'text-xs text-slate-400', 'اختر دورًا لمعاينة ما يستطيع فعله في هذه المساحة.'));
                return;
            }
            if (value === 'none') {
                box.appendChild(el('p', 'text-xs font-semibold text-slate-700', 'بدون دور: يظهر في قائمة موظفي هذه المساحة وفي مسيّر رواتبها بالراتب المضبوط أعلاه، ولا يستطيع دخولها ولا يملك أي صلاحية فيها. يمكنك لاحقًا تغييره إلى دور فيستطيع الدخول.'));
                return;
            }
            if (value === 'admin') {
                box.appendChild(el('p', 'text-xs font-semibold text-slate-700', 'مدير كامل: صلاحيات غير مقيّدة على كل صفحات المساحة وإجراءاتها، بما فيها إدارة الموظفين والأدوار.'));
                return;
            }

            box.appendChild(el('p', 'text-xs text-slate-400', 'جارٍ تحميل الصلاحيات…'));
            loadRoles(card).then(function (map) {
                if (card.querySelector('[data-ws-role]').value !== value) return;
                var role = map[value];
                box.textContent = '';
                if (!role) { box.appendChild(el('p', 'text-xs text-red-600', 'تعذّر العثور على الدور.')); return; }
                if (!role.summary.length) {
                    box.appendChild(el('p', 'text-xs font-semibold text-amber-700', 'هذا الدور بلا أي صلاحيات؛ لن يستطيع الموظف فتح أي صفحة في هذه المساحة.'));
                    return;
                }
                box.appendChild(el('p', 'mb-2 text-xs font-bold text-slate-700', 'يستطيع في هذه المساحة (' + role.pages_count + ' صفحة):'));
                role.summary.forEach(function (g) {
                    var wrap = el('div', 'mb-2');
                    wrap.appendChild(el('p', 'text-[11px] font-bold text-[#14532D]', g.group));
                    g.pages.forEach(function (p) {
                        var line = el('p', 'text-xs text-slate-600');
                        line.appendChild(el('span', 'font-semibold text-slate-700', p.label));
                        line.appendChild(document.createTextNode(' — ' + p.actions.join('، ')));
                        wrap.appendChild(line);
                    });
                    box.appendChild(wrap);
                });
            }).catch(function () {
                box.textContent = '';
                box.appendChild(el('p', 'text-xs text-red-600', 'تعذّر تحميل معاينة الصلاحيات.'));
            });
        }

        section.querySelectorAll('[data-ws-card]').forEach(function (card) {
            var toggle = card.querySelector('[data-ws-toggle]');
            var panel = card.querySelector('[data-ws-panel]');
            var role = card.querySelector('[data-ws-role]');
            if (!toggle || !panel) return;

            function syncActive() {
                // «بدون دور»: النشاط مفروض (إيقاف الإضافة يتم من مفتاح المساحة)، فنخفي خانته.
                var wrap = card.querySelector('[data-ws-active-wrap]');
                if (wrap) wrap.classList.toggle('hidden', role.value === 'none');
            }

            function sync() {
                panel.classList.toggle('hidden', !toggle.checked);
                syncActive();
                if (toggle.checked) renderPreview(card);
            }
            toggle.addEventListener('change', sync);
            role.addEventListener('change', function () { syncActive(); renderPreview(card); });
            card.querySelectorAll('[data-ws-pay-toggle]').forEach(function (box) {
                box.addEventListener('change', function () {
                    var target = card.querySelector('[data-ws-pay-fields="' + box.getAttribute('data-ws-pay-toggle') + '"]');
                    if (target) target.classList.toggle('hidden', !box.checked);
                });
            });
            sync();
        });
    })();
</script>
