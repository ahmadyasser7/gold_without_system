@extends('layouts.app')

@section('title', 'الربط مع زاتكا')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $lastSteps = $zatca?->last_onboarding_steps ?? [];
    $linked = $zatca?->hasProductionCsid();
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#0F1D30] px-5 py-6 text-white shadow-[0_14px_35px_rgba(22,42,68,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="settings" class="h-4 w-4"></i>
                إعدادات النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الربط مع زاتكا</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">المرحلة الأولى (الإصدار: رمز QR على الفواتير) والمرحلة الثانية (الربط والإرسال للهيئة) تُشغَّل كل واحدة منهما بشكل منفصل لمساحة العمل «{{ current_workspace()->name }}».</p>
        </div>
    </section>

    @include('settings._general-tabs')

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    {{-- المرحلتان منفصلتان: تاب لكل مرحلة، ولكل واحدة تشغيلها الخاص --}}
    @php
        $phaseTabs = [
            1 => ['qr-code', 'المرحلة الأولى', 'الإصدار — رمز QR بترميز الهيئة على الفواتير', $phaseOne['enabled'] ? 'مفعّلة' : 'موقوفة', $phaseOne['enabled']],
            2 => ['shield-check', 'المرحلة الثانية', 'الربط مع زاتكا وإرسال الفواتير للهيئة', $zatca?->statusLabel() ?? 'غير مفعّلة', (bool) $zatca?->is_active],
        ];
    @endphp
    <nav class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-testid="zatca-phase-tabs">
        @foreach ($phaseTabs as $no => [$tabIcon, $tabTitle, $tabDesc, $tabStatus, $tabOn])
            <a href="{{ route('settings.zatca', ['phase' => $no]) }}" data-zatca-phase-tab="{{ $no }}" @if ($phase === $no) aria-current="page" @endif
                class="group flex items-center gap-3 rounded-2xl border bg-white p-4 shadow-sm transition {{ $phase === $no ? 'border-[#1E3A5F] ring-4 ring-[#1E3A5F]/10' : 'border-slate-200/80 hover:border-slate-300' }}">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $phase === $no ? 'bg-[#1E3A5F] text-white' : 'bg-[#1E3A5F]/[0.08] text-[#1E3A5F]' }}"><i data-lucide="{{ $tabIcon }}" class="h-5 w-5"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-extrabold text-slate-800">{{ $tabTitle }}</span>
                    <span class="mt-0.5 block truncate text-xs text-slate-500">{{ $tabDesc }}</span>
                </span>
                <span class="shrink-0 rounded-lg px-2.5 py-1 text-[11px] font-bold {{ $tabOn ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $tabStatus }}</span>
            </a>
        @endforeach
    </nav>

    @if ($phase === 1)
    {{-- المرحلة الأولى: الإصدار (رمز QR) — لا يرسل شيئًا للهيئة --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-testid="zatca-phase-one">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-2xl">
                <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="qr-code" class="h-4 w-4"></i></span>
                    المرحلة الأولى — الإصدار والحفظ
                </h2>
                <p class="mt-2 text-xs leading-6 text-slate-500">عند التشغيل تُطبع فواتير البيع ومرتجعاتها برمز QR بترميز الهيئة (TLV): اسم البائع، الرقم الضريبي، وقت الإصدار، الإجمالي شامل الضريبة، ومبلغ الضريبة. لا يُرسل أي شيء للهيئة في هذه المرحلة، ولا تحتاج ربطًا ولا OTP.</p>
            </div>
            <form method="POST" action="{{ route('settings.zatca.phase-one.toggle') }}">
                @csrf
                <button type="submit" role="switch" aria-checked="{{ $phaseOne['enabled'] ? 'true' : 'false' }}" data-testid="zatca-phase-one-toggle"
                    class="inline-flex items-center gap-3 rounded-xl border px-4 py-2.5 text-xs font-bold transition {{ $phaseOne['enabled'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition {{ $phaseOne['enabled'] ? 'bg-emerald-500' : 'bg-slate-300' }}">
                        <span class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $phaseOne['enabled'] ? 'right-0.5' : 'right-[1.125rem]' }}"></span>
                    </span>
                    {{ $phaseOne['enabled'] ? 'مفعّلة — اضغط للإيقاف' : 'موقوفة — اضغط للتشغيل' }}
                </button>
            </form>
        </div>

        <dl class="mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-3">
            <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-slate-400">اسم البائع في الرمز</dt><dd class="mt-0.5 font-bold text-slate-700">{{ $phaseOne['seller'] ?: '—' }}</dd></div>
            <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-slate-400">الرقم الضريبي في الرمز</dt><dd class="mt-0.5 font-mono font-bold text-slate-700" dir="ltr">{{ $phaseOne['vat'] ?: '—' }}</dd></div>
            <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-slate-400">يُطبع على</dt><dd class="mt-0.5 font-bold text-slate-700">فواتير البيع ومرتجعات البيع</dd></div>
        </dl>

        @if ($phaseOne['enabled'] && ($phaseOne['seller'] === '' || $phaseOne['vat'] === ''))
            <p class="mt-3 flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800"><i data-lucide="circle-alert" class="h-4 w-4 shrink-0"></i> أكمل اسم الشركة والرقم الضريبي في «البيانات العامة» — بدونهما يُطبع الرمز النصي العادي بدل رمز الهيئة.</p>
        @endif
        <p class="mt-3 flex items-center gap-2 text-[11px] text-slate-400"><i data-lucide="info" class="h-3.5 w-3.5 shrink-0"></i> المرحلة الثانية مستقلة: الفاتورة التي تُرسل لزاتكا يُطبع عليها رمز الهيئة الصادر من زاتكا دائمًا، سواء كانت المرحلة الأولى مفعّلة أو موقوفة.</p>
    </section>
    @else

    {{-- الحالة الحالية --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="shield-check" class="h-4 w-4"></i></span>
                حالة الربط
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <span id="zatca-status-chip" class="rounded-lg px-3 py-1 text-xs font-bold {{ $zatca?->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $zatca?->statusLabel() ?? 'غير مفعّل' }}</span>
                <a href="{{ route('reports.zatca') }}" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-bold text-slate-600 hover:bg-slate-50">تقرير حالات زاتكا</a>
            </div>
        </div>

        @if ($zatca)
            <dl class="mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-slate-400">الرقم التسلسلي للجهاز</dt><dd class="mt-0.5 break-all font-mono font-bold text-slate-700" dir="ltr">{{ $zatca->serial_number ?: '—' }}</dd></div>
                <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-slate-400">آخر ICV مقبول</dt><dd class="mt-0.5 font-bold text-slate-700">{{ number_format($zatca->icv_counter) }}</dd></div>
                <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-slate-400">صلاحية الشهادة</dt><dd class="mt-0.5 font-bold {{ ($certificate['expired'] ?? false) ? 'text-red-600' : 'text-slate-700' }}">{{ $certificate['valid_to'] ?? '—' }}{{ ($certificate['expired'] ?? false) ? ' (منتهية)' : '' }}</dd></div>
                <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-slate-400">تاريخ الربط</dt><dd class="mt-0.5 font-bold text-slate-700">{{ $zatca->onboarded_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
            </dl>

            <div class="mt-4 flex flex-wrap items-end gap-3">
                @if ($linked)
                    <form method="POST" action="{{ route('settings.zatca.toggle') }}">
                        @csrf
                        <button type="submit" class="rounded-xl border px-4 py-2 text-xs font-bold {{ $zatca->is_active ? 'border-amber-300 text-amber-700 hover:bg-amber-50' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' }}">
                            {{ $zatca->is_active ? 'إيقاف الإرسال مؤقتًا' : 'استئناف الإرسال' }}
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ route('settings.zatca.mode') }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">وضع الإرسال</label>
                        <select name="submit_mode" class="{{ $field }} !py-2 text-xs">
                            <option value="auto" @selected(($zatca->submit_mode ?? 'auto') === 'auto')>تلقائي — فور الترحيل</option>
                            <option value="manual" @selected(($zatca->submit_mode ?? 'auto') === 'manual')>يدوي — زر إرسال + تلقائي بعد 23 ساعة</option>
                        </select>
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-700">حفظ</button>
                </form>
                <form method="POST" action="{{ route('settings.zatca.update') }}" class="flex flex-wrap items-end gap-2">
                    @csrf @method('PUT')
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">تاريخ بدء الإرسال (ما قبله لا يُرسل)</label>
                        <input type="date" name="submit_from" value="{{ old('submit_from', $zatca->submit_from?->toDateString()) }}" class="{{ $field }} !py-2 text-xs">
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-700">حفظ</button>
                </form>
                <form method="POST" action="{{ route('settings.zatca.reset') }}" onsubmit="return confirm('سيُمسح الربط (الشهادات والمفاتيح) ويتوقف الإرسال حتى تُعيد الربط بـ OTP جديد. متابعة؟');">
                    @csrf
                    <button type="submit" class="rounded-xl border border-red-200 px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50">إعادة ضبط الربط</button>
                </form>
            </div>
        @else
            <p class="mt-3 text-sm text-slate-500">هذه المساحة غير مربوطة بزاتكا. لن تُرسل أي فاتورة إلى الهيئة حتى يكتمل الربط أدناه.</p>
        @endif
    </section>

    {{-- الربط السريع --}}
    <form id="zatca-onboard-form" class="space-y-5" autocomplete="off">
        @csrf
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F]"><i data-lucide="zap" class="h-4 w-4"></i></span>
                {{ $linked ? 'إعادة الربط' : 'الربط السريع' }}
            </h2>
            <p class="mb-4 text-xs leading-6 text-slate-500">تُشغَّل الخطوات الست بضغطة واحدة: الرقم التسلسلي ← المفاتيح وطلب الشهادة ← Compliance CSID ← فحص الامتثال (6 فواتير تجريبية) ← Production CSID ← التفعيل. رمز OTP لا يُحفظ.</p>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الرقم الضريبي (15 رقمًا)</label>
                    <input type="text" name="vat_number" value="{{ $form['vat_number'] }}" maxlength="15" inputmode="numeric" dir="ltr" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">السجل التجاري (10 أرقام)</label>
                    <input type="text" name="commercial_register" value="{{ $form['commercial_register'] }}" maxlength="10" inputmode="numeric" dir="ltr" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">البيئة</label>
                    <select name="environment" class="{{ $field }}">
                        <option value="sandbox" @selected($form['environment'] === 'sandbox')>تجريبية (sandbox) — OTP: 123456</option>
                        <option value="simulation" @selected($form['environment'] === 'simulation')>محاكاة (simulation)</option>
                        <option value="production" @selected($form['environment'] === 'production')>إنتاج (production)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المنشأة (عربي)</label>
                    <input type="text" name="org_name_ar" value="{{ $form['org_name_ar'] }}" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Establishment name (English)</label>
                    <input type="text" name="org_name_en" value="{{ $form['org_name_en'] }}" dir="ltr" class="{{ $field }} text-left" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رمز OTP من بوابة فاتورة</label>
                    <input type="text" name="otp" inputmode="numeric" maxlength="20" dir="ltr" class="{{ $field }}" required>
                </div>
            </div>

            <h3 class="mb-3 mt-5 text-xs font-bold text-slate-700">العنوان الوطني</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الشارع</label>
                    <input type="text" name="address_street" value="{{ $form['address_street'] }}" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم المبنى (4 أرقام)</label>
                    <input type="text" name="address_building_no" value="{{ $form['address_building_no'] }}" maxlength="4" inputmode="numeric" dir="ltr" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الحي</label>
                    <input type="text" name="address_district" value="{{ $form['address_district'] }}" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المدينة</label>
                    <input type="text" name="address_city" value="{{ $form['address_city'] }}" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الرمز البريدي (5 أرقام)</label>
                    <input type="text" name="address_postal_code" value="{{ $form['address_postal_code'] }}" maxlength="5" inputmode="numeric" dir="ltr" class="{{ $field }}" required>
                </div>
            </div>

            <div class="mt-5 flex items-center gap-3">
                <button type="submit" id="zatca-onboard-btn" class="inline-flex items-center gap-2 rounded-xl bg-[#1E3A5F] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#19304E] disabled:opacity-60">
                    <i data-lucide="link" class="h-4 w-4"></i>
                    <span>{{ $linked ? 'إعادة الربط' : 'ربط الجهاز' }}</span>
                </button>
                <span id="zatca-onboard-msg" class="text-xs font-semibold text-slate-500"></span>
            </div>
        </section>
    </form>

    {{-- نتيجة كل خطوة --}}
    <section id="zatca-steps-card" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm {{ $lastSteps ? '' : 'hidden' }}">
        <h2 class="mb-3 text-sm font-bold text-slate-800">نتيجة آخر ربط</h2>
        <ol id="zatca-steps" class="space-y-2 text-sm"></ol>
    </section>
    @endif
</div>

<script>
(() => {
    const form = document.getElementById('zatca-onboard-form');
    if (!form) return; // تاب المرحلة الأولى: لا نموذج ربط
    const btn = document.getElementById('zatca-onboard-btn');
    const msg = document.getElementById('zatca-onboard-msg');
    const card = document.getElementById('zatca-steps-card');
    const list = document.getElementById('zatca-steps');

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const icon = {ok: '✔', failed: '✘', skipped: '—'};
    const tone = {ok: 'text-emerald-700 bg-emerald-50 border-emerald-200', failed: 'text-red-700 bg-red-50 border-red-200', skipped: 'text-slate-500 bg-slate-50 border-slate-200'};

    function render(steps) {
        card.classList.toggle('hidden', !steps || !steps.length);
        list.innerHTML = (steps || []).map((s, i) => {
            let extra = '';
            if (s.detail) extra += `<div class="mt-1 break-words text-xs opacity-80" dir="auto">${esc(s.detail)}</div>`;
            if (s.results) extra += '<ul class="mt-2 space-y-1 text-xs">' + s.results.map((r) =>
                `<li>${r.passed ? '✔' : '✘'} ${esc(r.label)} — ${esc(r.status)}${(r.errors || []).length ? ': ' + esc(r.errors.join(' | ')) : ''}</li>`).join('') + '</ul>';
            return `<li class="rounded-xl border px-3 py-2 ${tone[s.status] || tone.skipped}"><span class="font-bold">${i + 1}. ${icon[s.status] || ''} ${esc(s.label)}</span>${extra}</li>`;
        }).join('');
    }

    render(@json($lastSteps));

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        btn.disabled = true;
        msg.textContent = 'جارٍ الربط… قد يستغرق دقيقة، لا تغلق الصفحة.';
        msg.className = 'text-xs font-semibold text-slate-500';
        try {
            const res = await fetch(@json(route('settings.zatca.quick-onboard')), {
                method: 'POST',
                headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content},
                body: new FormData(form),
            });
            const data = await res.json().catch(() => ({}));
            if (res.status === 422 && data.errors) {
                msg.textContent = Object.values(data.errors).flat().join(' — ');
                msg.className = 'text-xs font-semibold text-red-600';
            } else {
                msg.textContent = data.message || 'تعذّر إكمال الطلب.';
                msg.className = 'text-xs font-semibold ' + (data.success ? 'text-emerald-700' : 'text-red-600');
                render(data.steps || []);
                if (data.success) setTimeout(() => location.reload(), 2500);
            }
        } catch (err) {
            msg.textContent = 'تعذّر الاتصال بالخادم.';
            msg.className = 'text-xs font-semibold text-red-600';
        } finally {
            form.querySelector('[name=otp]').value = '';
            btn.disabled = false;
        }
    });
})();
</script>
@endsection
