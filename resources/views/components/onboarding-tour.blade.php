{{--
    جولة التعريف بالميزات (Onboarding Tour) — مرحلة صفر: البنية التحتية العامة فقط.
    زر عائم واحد بكل صفحة، يبدأ جولة spotlight+tooltip بالصفحة الحالية فقط عند الضغط عليه
    (لا تشغيل تلقائي عند الدخول). كل ضغطة = جولة جديدة من الصفر، بدون أي حفظ حالة
    (لا localStorage ولا جلسة سيرفر). المنطق الكامل بـ resources/js/onboarding.js.

    كل صفحة تسجّل خطواتها عبر:
        @push('onboarding-steps')
            <script type="application/json">
                [{"id": "معرّف-دلالي", "title": "عنوان", "description": "وصف"}]
            </script>
        @endpush
    والعنصر المستهدف بكل خطوة يُشار له بـ data-onboarding-id="معرّف-دلالي" بنفس الصفحة.

    الزر يظهر فقط لو الصفحة الحالية سجّلت خطوات فعليًا (فحص @stack قبل الطباعة) — التصفية
    الدفاعية الإضافية (عنصر غير موجود/مخفي) تتم بـ JS عند تحميل الصفحة قبل إظهار الزر أيضًا.
--}}
@php
    $onboardingStepsJson = trim($__env->yieldPushContent('onboarding-steps'));
@endphp

@if ($onboardingStepsJson !== '')
    <button id="onboardingTourBtn" type="button" aria-label="بدء جولة تعريفية"
        class="fixed left-6 z-[950] flex h-12 w-12 items-center justify-center rounded-full bg-[#14213D] text-white shadow-[0_10px_28px_rgba(20,33,61,.35)] transition hover:-translate-y-0.5 hover:bg-[#101B32] hover:shadow-[0_14px_34px_rgba(20,33,61,.42)] focus:outline-none focus:ring-4 focus:ring-[#14213D]/15 active:translate-y-0 print:hidden"
        style="bottom: calc(1.5rem + env(safe-area-inset-bottom));">
        <i data-lucide="circle-help" class="h-5 w-5"></i>
        <span class="pointer-events-none absolute inset-0 rounded-full ring-2 ring-[#A8B0BB]/70 [animation:onboarding-fab-pulse_1.8s_ease-out_3]"></span>
    </button>

    {{-- بيانات الخطوات المسجَّلة بهذي الصفحة — عنصر مخفي، يُقرأ مرة واحدة بـJS عند تحميل الصفحة --}}
    <div id="onboardingStepsData" class="hidden" aria-hidden="true">
        @stack('onboarding-steps')
    </div>

    {{-- fixed inset-0 عمدًا: يُنشئ containing block ثابت بموضع الـviewport (0,0) بغض النظر عن
        السكرول، بحيث عنصر الـtooltip بداخله (position:absolute) يتموضع بنفس إحداثيات
        getBoundingClientRect() مباشرة بدون أي تعويض يدوي لقيمة scrollY/scrollX. pointer-events-none
        على الغلاف نفسه — كل عنصر يحتاج التقاط تفاعل يُفعّله صراحة (pointer-events-auto) بمفرده. --}}
    <div id="onboardingOverlay" class="fixed inset-0 z-[1398] hidden pointer-events-none print:hidden">
        {{-- الأضلاع الأربعة القابضة (تمنع التفاعل مع بقية الصفحة دون تغطية فتحة الهدف) --}}
        <div id="onboardingCaptureTop" class="onboarding-capture-bar"></div>
        <div id="onboardingCaptureBottom" class="onboarding-capture-bar"></div>
        <div id="onboardingCaptureLeft" class="onboarding-capture-bar"></div>
        <div id="onboardingCaptureRight" class="onboarding-capture-bar"></div>

        <div id="onboardingSpotlight" class="onboarding-spotlight"></div>

        {{-- صندوق الشرح — نسخة ديسكتوب/تابلت كبير (من xl فما فوق) --}}
        <div class="onboarding-tooltip pointer-events-auto absolute z-[1401] hidden w-[340px] max-w-[calc(100vw-2rem)] rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_20px_50px_rgba(15,23,42,.25)] xl:block">
            <span class="onboarding-tooltip-arrow absolute h-3 w-3 rotate-45 border border-slate-200/80 bg-white"></span>
            <div class="mb-2 flex items-start justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#14213D]/[0.06] text-xs font-extrabold text-[#14213D]" data-onboarding-step-number></span>
                    <h3 class="text-sm font-bold text-slate-800" data-onboarding-title></h3>
                </div>
                <button type="button" aria-label="إغلاق الجولة" data-onboarding-close class="-m-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-50 hover:text-slate-600">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <p class="text-sm leading-6 text-slate-600" data-onboarding-description></p>
            <div class="mt-4 flex items-center gap-1.5" data-onboarding-progress-dots></div>
            <p class="mt-1.5 text-[11px] font-semibold text-slate-400" data-onboarding-progress-text></p>
            <div class="mt-4 flex items-center justify-between gap-2">
                <button type="button" data-onboarding-prev class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                    <i data-lucide="chevron-right" class="h-3.5 w-3.5"></i> السابق
                </button>
                <button type="button" data-onboarding-next class="inline-flex items-center gap-1.5 rounded-xl bg-[#14213D] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#101B32] focus:outline-none focus:ring-4 focus:ring-[#14213D]/15">
                    التالي <i data-lucide="chevron-left" class="h-3.5 w-3.5"></i>
                </button>
            </div>
        </div>

        {{-- Bottom Sheet — نسخة جوال/تابلت (تحت xl فقط) --}}
        <div class="onboarding-sheet pointer-events-auto fixed inset-x-0 bottom-0 z-[1401] max-h-[70vh] translate-y-full overflow-y-auto rounded-t-2xl border-t border-slate-200 bg-white pb-[calc(1rem+env(safe-area-inset-bottom))] shadow-[0_-12px_40px_rgba(15,23,42,.18)] transition-transform duration-300 ease-out xl:hidden">
            <div class="mx-auto mt-2 h-1.5 w-10 rounded-full bg-slate-200"></div>
            <div class="mx-auto max-w-xl px-5 pt-3">
                <div class="mb-2 flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#14213D]/[0.06] text-xs font-extrabold text-[#14213D]" data-onboarding-step-number-mobile></span>
                        <h3 class="text-sm font-bold text-slate-800" data-onboarding-title-mobile></h3>
                    </div>
                    <button type="button" aria-label="إغلاق الجولة" data-onboarding-close-mobile class="-m-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-50 hover:text-slate-600">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
                <p class="text-sm leading-6 text-slate-600" data-onboarding-description-mobile></p>
                <div class="mt-4 flex items-center gap-1.5" data-onboarding-progress-dots-mobile></div>
                <p class="mt-1.5 text-[11px] font-semibold text-slate-400" data-onboarding-progress-text-mobile></p>
                <div class="mt-5 flex items-center gap-2">
                    <button type="button" data-onboarding-prev-mobile class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-3 text-sm font-bold text-slate-500">
                        <i data-lucide="chevron-right" class="h-4 w-4"></i> السابق
                    </button>
                    <button type="button" data-onboarding-next-mobile class="inline-flex flex-[2] items-center justify-center gap-1.5 rounded-xl bg-[#14213D] px-4 py-3 text-sm font-bold text-white">
                        التالي <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
