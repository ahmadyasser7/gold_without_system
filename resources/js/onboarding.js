// جولة التعريف بالميزات (Onboarding Tour) — مرحلة صفر: البنية التحتية العامة فقط.
// زر عائم واحد بكل صفحة يبدأ جولة spotlight+tooltip بالصفحة الحالية فقط عند الضغط عليه
// (لا تشغيل تلقائي، لا حفظ حالة بأي شكل — لا localStorage ولا سيرفر). كل ضغطة = جولة جديدة
// من الصفر. الترميز (HTML) بـ resources/views/components/onboarding-tour.blade.php.
export function bindOnboardingTour() {
    var launchBtn = document.getElementById('onboardingTourBtn');
    if (!launchBtn) return; // الصفحة الحالية ما سجّلت أي خطوة onboarding — المكوّن أصلًا ما طبع شي

    var stepsData = document.getElementById('onboardingStepsData');
    var overlay = document.getElementById('onboardingOverlay');
    var spotlight = document.getElementById('onboardingSpotlight');
    var captureTop = document.getElementById('onboardingCaptureTop');
    var captureBottom = document.getElementById('onboardingCaptureBottom');
    var captureLeft = document.getElementById('onboardingCaptureLeft');
    var captureRight = document.getElementById('onboardingCaptureRight');
    var tooltip = overlay ? overlay.querySelector('.onboarding-tooltip') : null;
    var tooltipArrow = tooltip ? tooltip.querySelector('.onboarding-tooltip-arrow') : null;
    var sheet = overlay ? overlay.querySelector('.onboarding-sheet') : null;

    if (!overlay || !spotlight || !tooltip || !sheet) return;

    var rawSteps = parseSteps(stepsData);
    var activeSteps = [];
    var currentIndex = 0;
    var tourOpen = false;

    function prefersReducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    // كل <script type="application/json"> داخل #onboardingStepsData يمثّل جزء Blade منفصل
    // سجّل خطواته بـ @push('onboarding-steps') — قد يكون فيه أكثر من واحد لو الصفحة مقسّمة
    // لأجزاء (partials)؛ نجمعها بالترتيب. أي جزء JSON غير صالح يُتجاهل بصمت (لا يوقف الباقي).
    function parseSteps(container) {
        if (!container) return [];
        var scripts = container.querySelectorAll('script[type="application/json"]');
        var steps = [];
        scripts.forEach(function (scriptEl) {
            try {
                var parsed = JSON.parse(scriptEl.textContent);
                if (Array.isArray(parsed)) steps = steps.concat(parsed);
            } catch (err) {
                /* خطوة بصيغة JSON غير صالحة — تُستبعد بصمت بدل كسر الجولة كاملة */
            }
        });
        return steps;
    }

    function targetElementFor(step) {
        if (!step || !step.id) return null;
        return document.querySelector('[data-onboarding-id="' + step.id + '"]');
    }

    // تصفية دفاعية إلزامية: أي خطوة هدفها غير موجود بالـDOM أو مخفي (offsetParent === null)
    // تُستبعد بصمت — لا تُعرض كخطوة فارغة ولا توقف الجولة بخطأ.
    function computeActiveSteps() {
        return rawSteps.filter(function (step) {
            var el = targetElementFor(step);
            return !!(el && el.offsetParent !== null);
        });
    }

    // فحص ظهور الزر يصير عند تحميل الصفحة (قبل أي ضغطة) — لو القائمة الفعلية فاضية تمامًا
    // بعد التصفية، الزر لا يظهر أصلًا.
    function refreshButtonVisibility() {
        activeSteps = computeActiveSteps();
        launchBtn.hidden = activeSteps.length === 0;
    }

    refreshButtonVisibility();
    if (launchBtn.hidden) return; // ما فيه أي هدف فعلي بهذي الصفحة — لا داعي نربط بقية المنطق

    function setInsetAuto(el) {
        el.style.top = 'auto';
        el.style.left = 'auto';
        el.style.right = 'auto';
        el.style.bottom = 'auto';
    }

    // تصفير الأطراف الأربعة صراحة بكل إعادة تموضع (درس #25 بـlessons-learned.md) قبل تعيين
    // القيم الفعلية — المشروع RTL بالكامل وأي طرف ما يُصفَّر يدويًا يبقى مفروضًا من افتراضي آخر.
    function positionCaptureBars(rect) {
        var vw = window.innerWidth;
        var vh = window.innerHeight;

        setInsetAuto(captureTop);
        captureTop.style.top = '0px';
        captureTop.style.left = '0px';
        captureTop.style.width = vw + 'px';
        captureTop.style.height = Math.max(rect.top, 0) + 'px';

        setInsetAuto(captureBottom);
        captureBottom.style.top = Math.max(rect.bottom, 0) + 'px';
        captureBottom.style.left = '0px';
        captureBottom.style.width = vw + 'px';
        captureBottom.style.height = Math.max(vh - rect.bottom, 0) + 'px';

        setInsetAuto(captureLeft);
        captureLeft.style.top = rect.top + 'px';
        captureLeft.style.left = '0px';
        captureLeft.style.width = Math.max(rect.left, 0) + 'px';
        captureLeft.style.height = rect.height + 'px';

        setInsetAuto(captureRight);
        captureRight.style.top = rect.top + 'px';
        captureRight.style.left = Math.max(rect.right, 0) + 'px';
        captureRight.style.width = Math.max(vw - rect.right, 0) + 'px';
        captureRight.style.height = rect.height + 'px';
    }

    // يرجّع مستطيل الـspotlight الفعلي (بعد إضافة الـpadding البصري حول الهدف) بإحداثيات viewport.
    function positionSpotlight(target) {
        var rect = target.getBoundingClientRect();
        var isSmall = rect.width <= 60 && rect.height <= 60;
        var pad = isSmall ? 6 : 9;

        var top = rect.top - pad;
        var left = rect.left - pad;
        var width = rect.width + pad * 2;
        var height = rect.height + pad * 2;

        setInsetAuto(spotlight);
        spotlight.style.top = top + 'px';
        spotlight.style.left = left + 'px';
        spotlight.style.width = width + 'px';
        spotlight.style.height = height + 'px';

        // زوايا الـspotlight تتبع زوايا العنصر الهدف نفسه فعليًا (rounded-2xl لبطاقة، rounded-xl
        // لزر، rounded-full لزر دائري...) بدل جدول تخمين ثابت.
        var computedRadius = window.getComputedStyle(target).borderRadius;
        spotlight.style.borderRadius = computedRadius && computedRadius !== '0px' ? computedRadius : '12px';

        var spotRect = { top: top, left: left, width: width, height: height, bottom: top + height, right: left + width };
        positionCaptureBars(spotRect);
        return spotRect;
    }

    function buildProgressDots(container, total, index) {
        if (!container) return;
        container.innerHTML = '';
        for (var i = 0; i < total; i++) {
            var dot = document.createElement('span');
            dot.className = i <= index
                ? 'h-1.5 w-6 rounded-full bg-gradient-to-l from-[#A8B0BB] to-[#14213D]'
                : 'h-1.5 w-1.5 rounded-full bg-slate-200';
            container.appendChild(dot);
        }
    }

    // يملأ نسخة الديسكتوب ونسخة الجوال بنفس البيانات دائمًا (بدل تفرّع منطقي حسب العرض) —
    // الإظهار/الإخفاء بينهما يعتمد كليًا على كلاسات xl:block/xl:hidden بالـBlade.
    function fillStepContent(step, index) {
        var total = activeSteps.length;
        var isFirst = index === 0;
        var isLast = index === total - 1;
        var progressText = (index + 1) + ' من ' + total;

        var stepNumberEl = tooltip.querySelector('[data-onboarding-step-number]');
        var titleEl = tooltip.querySelector('[data-onboarding-title]');
        var descEl = tooltip.querySelector('[data-onboarding-description]');
        var dotsEl = tooltip.querySelector('[data-onboarding-progress-dots]');
        var textEl = tooltip.querySelector('[data-onboarding-progress-text]');
        var prevBtn = tooltip.querySelector('[data-onboarding-prev]');
        var nextBtn = tooltip.querySelector('[data-onboarding-next]');

        if (stepNumberEl) stepNumberEl.textContent = String(index + 1);
        if (titleEl) titleEl.textContent = step.title || '';
        if (descEl) descEl.textContent = step.description || '';
        if (textEl) textEl.textContent = progressText;
        buildProgressDots(dotsEl, total, index);
        // أول خطوة: زر "السابق" لا يُطبع إطلاقًا (مو disabled فقط).
        if (prevBtn) prevBtn.style.display = isFirst ? 'none' : '';
        if (nextBtn) {
            nextBtn.innerHTML = isLast
                ? 'إنهاء'
                : 'التالي <i data-lucide="chevron-left" class="h-3.5 w-3.5"></i>';
        }

        var stepNumberElM = sheet.querySelector('[data-onboarding-step-number-mobile]');
        var titleElM = sheet.querySelector('[data-onboarding-title-mobile]');
        var descElM = sheet.querySelector('[data-onboarding-description-mobile]');
        var dotsElM = sheet.querySelector('[data-onboarding-progress-dots-mobile]');
        var textElM = sheet.querySelector('[data-onboarding-progress-text-mobile]');
        var prevBtnM = sheet.querySelector('[data-onboarding-prev-mobile]');
        var nextBtnM = sheet.querySelector('[data-onboarding-next-mobile]');

        if (stepNumberElM) stepNumberElM.textContent = String(index + 1);
        if (titleElM) titleElM.textContent = step.title || '';
        if (descElM) descElM.textContent = step.description || '';
        if (textElM) textElM.textContent = progressText;
        buildProgressDots(dotsElM, total, index);
        if (prevBtnM) prevBtnM.style.display = isFirst ? 'none' : '';
        if (nextBtnM) {
            nextBtnM.innerHTML = isLast
                ? 'إنهاء'
                : 'التالي <i data-lucide="chevron-left" class="h-4 w-4"></i>';
        }

        if (window.lucide) window.lucide.createIcons();
    }

    // يموضع صندوق الشرح (ديسكتوب) حول مستطيل الـspotlight: أسفل الهدف محاذيًا ليمينه افتراضيًا،
    // يقلب رأسيًا/أفقيًا لو المساحة غير كافية، ويحرّك السهم فقط (لا الصندوق) لو ثبّت بهامش أمان.
    function positionTooltip(spotRect) {
        // تصفير الأطراف الأربعة + قياس الأبعاد الفعلية بعد الإدراج/العرض (offsetWidth/Height)
        // لا قبله — نفس مبدأ درس #25/#24.
        setInsetAuto(tooltip);
        // visibility (لا display) لتفادي الوميض بموضع خاطئ لحظة القياس — إظهار/إخفاء الصندوق
        // فعليًا حسب حجم الشاشة مسؤولية كلاسات hidden/xl:block الثابتة بالـBlade وحدها (لا JS)،
        // وظهور/اختفاء الجولة كاملة مسؤولية كلاس hidden على #onboardingOverlay نفسه.
        tooltip.style.visibility = 'hidden';

        var margin = 12;
        var edgeSafety = 16;
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var boxWidth = tooltip.offsetWidth;
        var boxHeight = tooltip.offsetHeight;

        var spaceBelow = vh - spotRect.bottom;
        var spaceAbove = spotRect.top;
        var openAbove = spaceBelow < boxHeight + margin && spaceAbove > spaceBelow;

        // الموضع الافتراضي: محاذٍ ليمين الهدف (بداية الصندوق = حافة يمين الـspotlight).
        var idealLeft = spotRect.right - boxWidth;
        var left = idealLeft;
        if (left < edgeSafety) left = edgeSafety;
        if (left + boxWidth > vw - edgeSafety) left = vw - edgeSafety - boxWidth;

        var top;
        if (openAbove) {
            top = spotRect.top - margin - boxHeight;
        } else {
            top = spotRect.bottom + margin;
        }
        if (top < edgeSafety) top = edgeSafety;
        if (top + boxHeight > vh - edgeSafety) top = Math.max(edgeSafety, vh - edgeSafety - boxHeight);

        tooltip.style.left = left + 'px';
        tooltip.style.top = top + 'px';
        tooltip.style.visibility = 'visible';

        // السهم: يشاور دائمًا لمركز الهدف الفعلي أفقيًا، حتى لو الصندوق تحرّك بهامش الأمان.
        var targetCenterX = spotRect.left + spotRect.width / 2;
        var arrowLeft = targetCenterX - left - 6; // نصف عرض السهم (h-3 w-3 = 12px)
        var minArrowLeft = 12;
        var maxArrowLeft = boxWidth - 12 - 12;
        if (arrowLeft < minArrowLeft) arrowLeft = minArrowLeft;
        if (arrowLeft > maxArrowLeft) arrowLeft = maxArrowLeft;

        if (tooltipArrow) {
            tooltipArrow.style.top = 'auto';
            tooltipArrow.style.bottom = 'auto';
            tooltipArrow.style.right = 'auto';
            tooltipArrow.style.left = arrowLeft + 'px';

            if (openAbove) {
                // الصندوق أعلى الهدف — السهم بأسفل الصندوق يشاور للأسفل.
                tooltipArrow.className = 'onboarding-tooltip-arrow absolute -bottom-1.5 h-3 w-3 rotate-45 border-t-0 border-l-0 bg-white border-slate-200/80';
            } else {
                // الصندوق أسفل الهدف — السهم بأعلى الصندوق يشاور للأعلى.
                tooltipArrow.className = 'onboarding-tooltip-arrow absolute -top-1.5 h-3 w-3 rotate-45 border-b-0 border-r-0 bg-white border-slate-200/80';
            }
        }
    }

    function openSheet() {
        sheet.classList.remove('translate-y-full');
        sheet.classList.add('translate-y-0');
    }

    function closeSheetVisual() {
        sheet.classList.add('translate-y-full');
        sheet.classList.remove('translate-y-0');
    }

    function isMobileViewport() {
        return window.innerWidth < 1280;
    }

    function renderCurrentStep(opts) {
        var step = activeSteps[currentIndex];
        var target = targetElementFor(step);
        if (!target) {
            // الهدف اختفى بين لحظة فتح الجولة ولحظة عرض هذي الخطوة (حالة نادرة) — أقفل الجولة
            // بدل ما نعرض spotlight فارغ بلا هدف.
            closeTour();
            return;
        }

        if (isMobileViewport() && target.scrollIntoView) {
            target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: (opts && opts.silent) || prefersReducedMotion() ? 'auto' : 'smooth' });
        }

        // scrollIntoView قد يكون سلسًا (async)، فنؤجل قياس المستطيل خطوة تالية بالـframe لضمان
        // انتهاء التمرير قبل حساب موضع الـspotlight/tooltip بدقة.
        window.requestAnimationFrame(function () {
            var spotRect = positionSpotlight(target);
            fillStepContent(step, currentIndex);
            positionTooltip(spotRect);
            openSheet();
        });
    }

    function openTour() {
        // كل ضغطة = جولة جديدة من الصفر — نعيد حساب الخطوات الفعلية فورًا (بدون الاعتماد على
        // آخر فحص عند تحميل الصفحة) لضمان تطابقها مع حالة الـDOM الحالية.
        activeSteps = computeActiveSteps();
        if (activeSteps.length === 0) return;

        currentIndex = 0;
        tourOpen = true;
        launchBtn.hidden = true;
        overlay.classList.remove('hidden');
        renderCurrentStep({ silent: true });

        window.addEventListener('resize', handleReposition);
        window.addEventListener('scroll', handleReposition, true);
    }

    function closeTour() {
        tourOpen = false;
        overlay.classList.add('hidden');
        closeSheetVisual();
        launchBtn.hidden = activeSteps.length === 0;

        window.removeEventListener('resize', handleReposition);
        window.removeEventListener('scroll', handleReposition, true);
    }

    function handleReposition() {
        if (!tourOpen) return;
        renderCurrentStep({ silent: true });
    }

    function goNext() {
        if (currentIndex >= activeSteps.length - 1) {
            closeTour();
            return;
        }
        currentIndex += 1;
        renderCurrentStep();
    }

    function goPrev() {
        if (currentIndex <= 0) return;
        currentIndex -= 1;
        renderCurrentStep();
    }

    launchBtn.addEventListener('click', openTour);

    overlay.querySelectorAll('[data-onboarding-close], [data-onboarding-close-mobile]').forEach(function (btn) {
        btn.addEventListener('click', closeTour);
    });
    overlay.querySelectorAll('[data-onboarding-next], [data-onboarding-next-mobile]').forEach(function (btn) {
        btn.addEventListener('click', goNext);
    });
    overlay.querySelectorAll('[data-onboarding-prev], [data-onboarding-prev-mobile]').forEach(function (btn) {
        btn.addEventListener('click', goPrev);
    });

    document.addEventListener('keydown', function (e) {
        if (tourOpen && e.key === 'Escape') closeTour();
    });
}
