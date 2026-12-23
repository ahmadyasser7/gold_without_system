# Design System — roae_erp

مرجع الأنماط البصرية الفعلية المستخدمة بالمشروع (Tailwind v4 utility classes). أي صفحة جديدة أو معاد تصميمها يجب تلتزم بهذي الأنماط بالضبط ما لم يطلب المستخدم خلاف ذلك صراحة.

## الألوان

| الاستخدام | القيمة |
|---|---|
| أساسي (Primary — عناوين، أزرار، حدود مميزة) | `#14213D` (كحلي داكن) |
| ثانوي (Secondary — تمييز، تفاصيل معدنية) | `#A8B0BB` (فضي بلاتيني) |
| خلفية التطبيق | `#F7F8FA` (أبيض لؤلؤي) |
| النص الأساسي | `#1F2937` (فحمي) |
| هيرو بانر خلفية | `bg-gradient-to-l from-[#14213D] to-[#0B1324]` |
| زر CTA رئيسي بالهيرو | `bg-[#A8B0BB] text-[#0D172B]` مع hover `bg-[#C3C9D1]` وrise خفيف `hover:-translate-y-0.5` |
| زر أساسي عادي | `bg-[#14213D] text-white hover:bg-[#101B32]` |
| نص/حدود خفيفة | `text-slate-500/600/700/800`, `border-slate-200/80` |
| حالة نجاح | خلفيات `emerald-50` مع نص/إجراء `#16856B` (زمردي) |
| حالة تحذير/مسودة | `amber-50/600/700` |
| حالة خطأ/إلغاء | `red-50/600/700` أو `slate-100/400/500` (للإلغاء المحايد) |

## الخطوط

- الخط الأساسي بالتطبيق: **Cairo**.
- بمصمم قوالب الطباعة فقط: خيار متعدد (Cairo, Tajawal, Almarai, IBM Plex Sans Arabic, Noto Kufi Arabic) — محمّل ديناميكيًا من Google Fonts حسب اختيار المستخدم بالقالب.
- الأحجام: عناوين رئيسية `text-xl`/`text-2xl font-extrabold`، عناوين فرعية `text-sm font-bold`، نص عادي `text-sm`، نص ثانوي `text-xs`/`text-[11px]` بـ `text-slate-400/500`.

## المسافات والزوايا

- بطاقات كبرى (أقسام الصفحة): `rounded-2xl`
- عناصر داخلية (حقول، أزرار صغيرة): `rounded-xl` أو `rounded-lg`
- حاوية الصفحة: `mx-auto max-w-[1400px]` (تقارير) أو `max-w-[1600px]` (قوائم بعمودين)
- تباعد بين الأقسام: `space-y-5`
- حشوة داخل البطاقات: `p-4 sm:p-5` أو `px-5 py-4` للرأس

## الأزرار

```html
<!-- CTA رئيسي (بالهيرو بانر) -->
<button class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#0D172B] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">

<!-- زر أساسي عادي (تطبيق فلاتر، حفظ) -->
<button class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#14213D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#101B32] focus:outline-none focus:ring-4 focus:ring-[#14213D]/15">

<!-- زر ثانوي/إعادة تعيين -->
<a class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">

<!-- زر إجراء بجدول (أيقونة فقط) -->
<button class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
```

## الحقول

```html
<input class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
```

- تسمية الحقل دائمًا فوقه: `mb-1.5 block text-xs font-semibold text-slate-600`
- checkbox داخل مربع: `<label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5">` مع hidden input بقيمة 0 قبل الـ checkbox لضمان إرسال false لما يكون غير محدد.

## حقول التواريخ (منتقي التواريخ)

كل `input[type=date|month|datetime-local]` يتحسّن تلقائيًا عند تحميل الصفحة بمنتقي موحّد (`resources/js/date-picker.js` + `resources/css/date-picker.css`)؛ لا حاجة لأي كلاس إضافي ولا تُكتب مكوّنات تاريخ أخرى.

- **الحقل المعروض**: حقل بحد 12px وأيقونة تقويم أخضر وشارة يمين اللون (اسم اليوم، أو «اليوم» بخلفية خضراء فاتحة)، صيغة العرض الثابتة `2026/12/01` بأرقام غربية؛ يقبل الكتابة بـ`2026/12/25` أو `25/12/2026` وبالأرقام العربية.
- **الفتح بالضغط فقط** على الحقل (لا بالتبويب Tab)؛ السهم لأسفل/F4 يفتحانها للوحة المفاتيح.
- **نافذة التقويم**: الأسبوع يبدأ السبت، اليوم الحالي بإطار أخضر، المحدد أخضر `#14532D`، العطلة بخلفية رمادية خفيفة، أيام خارج min/max معطّلة بتخطيط مائل. على الجوال (≤640px) لوحة سفلية تملأ العرض مع أزرار 48px ثابتة (اليوم / مسح / إغلاق).
- **أزواج «من/إلى»** (`date_from/date_to`، `from/to`، `start_date/end_date`، `period_start/period_end` داخل نفس النموذج) تُربط تلقائيًا بنافذة مدى واحدة، ولها اختصارات: اليوم، أمس، آخر 7 أيام، آخر 30 يومًا، هذا الشهر، الشهر الماضي، هذا الربع، الربع الماضي، **السنة المالية** (من `data-dp-fiscal` على `<html>` الذي يضبطه `DatePickerContext`؛ وإن طابقت السنة الميلادية حلّت محل «هذه السنة»)، السنة الماضية. تعطيل الربط: `data-dp-range="off"`.
- **`month`**: لوحة أشهر فقط (القيمة `YYYY-MM`). **`datetime-local`**: تقويم + ساعة ودقيقة 24 ساعة بنص «الوقت»، يبقى مفتوحًا حتى «تم» (القيمة `YYYY-MM-DDTHH:mm`).
- **العقد مع بقية الكود**: الحقل الأصلي يبقى بنفس `name/id/required/min/max` وقيمته `Y-m-d` (مخفي)، و`.value` يعمل قراءة وكتابة، وعند الاختيار يُطلق `input` ثم `change` (bubbles). حقل الكتابة المعروض بلا `name` فلا يُرسل. الاستثناء: `data-datepicker="off"`.
- الأصناف المنسوخة من الحقل الأصلي للغلاف: العرض/الهامش/flex (`w-*`، `flex-1`، `mt-*`، `sm:block`...) فيبقى مكانه بالصف كما كان؛ بلا عرض صريح يأخذ عرضه الطبيعي (حد أدنى 160px).

## البطاقات (Cards)

```html
<!-- بطاقة إحصائية -->
<div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
    <div><p class="text-xs font-medium text-slate-500">التسمية</p><p class="mt-1 text-lg font-extrabold text-slate-800">القيمة</p></div>
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="..." class="h-4 w-4"></i></span>
</div>
```

## الهيرو بانر (Hero Banner)

```html
<section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#14213D] to-[#0B1324] px-5 py-6 text-white shadow-[0_14px_35px_rgba(13,23,43,.16)] sm:px-7">
    <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
    <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>
    <div class="relative">
        <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]"><i data-lucide="..." class="h-4 w-4"></i> اسم القسم</div>
        <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">عنوان الصفحة</h1>
        <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">وصف مختصر.</p>
    </div>
</section>
```

## الجداول

- رأس الجدول: `bg-slate-50/80 text-right text-xs font-bold text-slate-500`
- صفوف: `divide-y divide-slate-100`، hover: `hover:bg-[#A8B0BB]/[0.035]`
- شارة حالة: `inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1` + نقطة `h-1.5 w-1.5 rounded-full`
- حالة فارغة (empty state): أيقونة بدائرة رمادية `h-16 w-16 rounded-2xl bg-slate-100 text-slate-400` + عنوان `font-bold text-slate-700` + وصف `text-xs text-slate-400`

## النوافذ (مودالات)

نمطان معتمدان حسب تعقيد الفورم:

1. **`<dialog>` أصلي** (فورم بسيط، حقول قليلة) — مثال: `variant-definitions/index.blade.php`. يُفتح بـ `.showModal()`، يُغلق بـ `.close()`، خلفية شفافة تلقائية من المتصفح.
2. **`fixed inset-0` overlay يدوي** (فورم أعقد، جداول أسطر ديناميكية) — مثال: `journal-entries/index.blade.php`. `class="fixed inset-0 z-50 hidden items-center justify-center p-4"` + `data-modal-backdrop` منفصل + JS toggle لـ `hidden`/`flex`.

كلاهما: عند فشل التحقق (`$errors->any()`) يُعاد فتح المودال **الصحيح تلقائيًا** (وليس أول مودال بالصفحة) عبر تمرير معرّف العنصر قيد التعديل بحقل مخفي (مثل `_variant_id`) والتحقق منه بـ Blade.

## النافبار المتجاوب

- نقطة التوقف: **`xl` (1280px)**. تحتها → زر همبرغر + لوحة مسطّحة. من `xl` وفوق → الصف الأفقي الكامل كالمعتاد.
- زر الهمبرغر: نفس شكل أزرار الهيدر الدائرية (`h-10 w-10 rounded-[10px] border border-slate-200 bg-slate-50 text-slate-500`)، أيقونة `menu`، ظاهر بس `xl:hidden`، بجانب الشعار مباشرة (`data-mobile-nav-toggle`).
- اللوحة (`#mobileNavPanel`): `position:absolute` تحت الهيدر (`<header>` نفسه `fixed`)، **مسطّحة بدون طي متداخل** — عناوين أقسام غير قابلة للنقر (`text-[11px] font-bold uppercase tracking-wide text-slate-400`) تتبعها روابط بنفس تنسيق `.tb-dd-link` الحالي (إعادة استخدام، مو كلاس جديد للروابط نفسها).
- كلاس التحريك: `.mobile-nav-panel` (منفصل عمدًا عن `.tb-dropdown`/`.tb-dd-menu`) — `opacity`/`visibility`/`transform` بكلاس `.open`، مع `display:none!important` صريح من `1280px` فما فوق كضمان إضافي.
- `<body>` padding-top يتبع نفس النقطة: `pt-[66px] xl:pt-[120px]` (يساوي ارتفاع صف واحد فقط تحت `xl`، صفّين فوقها).
- **قاعدة صيانة**: أي رابط/قسم جديد بالصف الأفقي الأصلي يجب يُضاف بالتوازي للوحة المسطّحة — راجع `decisions.md` لتفاصيل القرار.

## شريط تقدّم التنقّل بين الصفحات

- عنصر واحد بكل الصفحات (`#page-progress` بـ`layouts/app.blade.php`، أعلى الصفحة تمامًا، `z-[1000]`): `h-[3px] bg-gradient-to-l from-[#A8B0BB] to-[#E8EBEF]` — نفس هوية الفضي البلاتيني المستخدم بالـCTA وتفاصيل الهيرو.
- المنطق بـ`app.js` (`bindPageProgress()`) — يبدأ فورًا عند نقر أي رابط داخلي أو إرسال أي فورم (تجربة استخدام سريعة الاستجابة)، ويكتمل وقت حدث `load` بالصفحة الجديدة. النظام Blade MPA بحت (بلا توجيه من جهة العميل)، فهذا محاكاة تقدّم (نمط NProgress) لا قياس فعلي.
- استثناء رابط من الشريط: أضف `data-no-progress` على الـ`<a>`/الفورم (مفيد لروابط تنزيل ملفات لا تسبب تنقّل حقيقي، رغم وجود مهلة أمان 8 ثواني تلقائية تمنع تعليقه للأبد بأي حال).
- لا يظهر بقوالب الطباعة المستقلة (`print:hidden`) ولا بأي صفحة لا تحمّل `app.js`.

## مقاسات الأيقونات

- أيقونة داخل زر عادي: `h-4 w-4`
- أيقونة برأس قسم/بطاقة: `h-[17px] w-[17px]` أو `h-5 w-5`
- أيقونة بحالة فارغة كبيرة: `h-7 w-7`

## اختيار نوع تصميم الطباعة ومحرر الأعمدة

- شاشة إنشاء تصميم الطباعة تعرض العائلات كبطاقات أقسام بيضاء أسفل هيرو كحلي؛ داخل كل قسم شبكة أنواع مستندات، ولا تفتح المحرر قبل اختيار النوع.
- محرر أعمدة التقرير يعرض فقط أعمدة التقرير الحالي. كل سطر يحتوي: تفعيل، اسم مطبوع، عرض نسبي، محاذاة، ومقبض/زري ترتيب.
- سطر العمود: `rounded-xl border border-slate-200 bg-slate-50/60 p-2`. حالة السحب تستخدم خفض الشفافية فقط بدون لون دلالي جديد.
- إخفاء عمود ثم تفعيله مرة أخرى هو سلوك «إزالة/إضافة» داخل التصميم؛ لا توجد قائمة أعمدة عامة تسمح بإدخال مفتاح حر.

## بطاقة سطر الشراء

- داخل بطاقة القطعة، يُقسّم المحتوى إلى ثلاثة أعمدة مستقلة ومتساوية (معلومات القطعة، المتغيرات الديناميكية، التكلفة والتسعير) **بعرض البطاقة نفسها لا بعرض الشاشة** — container queries في Tailwind v4: `.line-card-body` هو `@container` والشبكة `@5xl:grid-cols-3`؛ حقول المعلومات `@sm:grid-cols-2`؛ بطاقات الأسعار `@xl:grid-cols-2`. السبب: البطاقة مشتركة بين صفحات بعروض مختلفة (فاتورة الشراء بعرض 1500، معالج سند الشراء بعرض 1000)، والتقسيم بمقاسات الشاشة كان يضغط الأعمدة ويُخرج الحاسبة السريعة خارج البطاقة. الحاسبة السريعة `flex-wrap` دائمًا.
- معلومات القطعة تستخدم بطاقة داخلية محايدة `bg-slate-50/50`، والمتغيرات بطاقة بيضاء مستقلة، بينما يستخدم التسعير تمييزًا خفيفًا `border-[#A8B0BB]/30` مع تدرّج فضي هادئ؛ الهدف فصل المجموعات وظيفيًا دون زيادة الألوان.
- حقول التكلفة والأسعار تُعرض كبطاقات صغيرة، وتوضع الحاسبة السريعة أسفل حقل السعر بدل محاذاتها في صف العنوان حتى لا تتزاحم في العروض المتوسطة.
- صور المنتج قسم مستقل بعرض بطاقة السطر كاملًا أسفل العمودين، مع منطقة رفع واضحة تدعم السحب والإفلات والاختيار المتعدد.

## صفحة تفاصيل الأصل الثابت

- هيرو مختصر بهوية النظام مع أزرار العودة والتعديل، يليه خمس بطاقات مالية: التكلفة، القيمة المتبقية، القابل للإهلاك، المجمع المرحّل، وصافي القيمة الدفترية.
- الحسابات الثلاثة تُعرض في بطاقات مقروءة بالاسم والكود، ومسودة الإهلاك في بطاقة إجراء منفصلة توضّح صراحة أنها لا تؤثر قبل الترحيل.
- سجل الإهلاكات جدول مستقل بشارات `draft`/`posted` وزر الترحيل داخل صف المسودة فقط؛ على الشاشات الضيقة يُسمح بتمرير الجدول أفقيًا دون ضغط الأعمدة.
