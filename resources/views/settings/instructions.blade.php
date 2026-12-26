@extends('layouts.app')

@section('title', 'التعليمات')

@section('content')
<div class="mx-auto max-w-[1000px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('settings.card-designs.index') }}" class="mb-2 inline-flex items-center gap-1.5 text-xs font-semibold text-[#D7DCE2] hover:underline">
                <i data-lucide="chevron-right" class="h-3.5 w-3.5"></i>
                تصميم كروت القطع
            </a>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">التعليمات — تجهيز طباعة كروت القطع</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">دليل خطوة بخطوة لتجهيز كرت جديد وطباعته على طابعة ليبل حرارية (زيبرا) — من ضبط المقاس بالنظام، لإعدادات الكمبيوتر، لتفعيل الطباعة المباشرة.</p>
        </div>
    </section>

    {{-- الخطوة ١ --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-sm font-extrabold text-[#D1D6DD]">١</span>
            <div>
                <h2 class="font-bold text-slate-800">اضبط مقاس الكرت بالنظام</h2>
                <p class="mt-0.5 text-xs text-slate-400">مرة وحدة لكل تصميم، أو كل ما تغيّرت اللاصقة الفعلية</p>
            </div>
        </div>
        <div class="space-y-3 px-5 py-4 text-sm leading-7 text-slate-600">
            <ol class="list-decimal space-y-1.5 pr-5">
                <li>اذهب إلى <a href="{{ route('settings.card-designs.index') }}" class="font-bold text-[#7F1D2D] hover:underline">الإعدادات ← تصميم كروت القطع</a>.</li>
                <li>اضغط أيقونة القلم <i data-lucide="pencil" class="inline h-3.5 w-3.5 align-[-2px]"></i> بجانب التصميم اللي تبي تعدّله.</li>
                <li>غيّر حقلي <b>العرض (مم)</b> و<b>الطول (مم)</b> ليطابقا مقاس اللاصقة الحقيقي المُحمَّل بالطابعة بالضبط (مثال: لاصقة 14×75 مم تحتاج تدخل نفس الرقمين هنا).</li>
                <li>احفظ. لو التصميم ما فيه عناصر بعد (٠ عنصر بالجدول)، افتح المُصمِّم <i data-lucide="pencil-ruler" class="inline h-3.5 w-3.5 align-[-2px]"></i> وأضف الحقول اللي تبي تظهر بالكرت (كود القطعة، السعر، باركود...).</li>
            </ol>
            <p class="rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">هذا المقاس يُستخدم تلقائيًا بمسارَي الطباعة الاثنين (HTML والطباعة المباشرة Zebra) — تعدّله مرة وحدة بس هنا.</p>
        </div>
    </section>

    {{-- الخطوة ٢ --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-sm font-extrabold text-[#D1D6DD]">٢</span>
            <div>
                <h2 class="font-bold text-slate-800">إعدادات الكمبيوتر (ويندوز)</h2>
                <p class="mt-0.5 text-xs text-slate-400">مرة وحدة لكل طابعة/جهاز</p>
            </div>
        </div>
        <div class="space-y-4 px-5 py-4 text-sm leading-7 text-slate-600">
            <div>
                <p class="mb-1.5 font-bold text-slate-700">أ) تثبيت تعريف الطابعة (Driver) — أول خطوة، لازمة لكل الطابعة</p>
                <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB]">
                            <i data-lucide="printer" class="h-5 w-5"></i>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-slate-800">تعريف طابعة ZDesigner (GK420T)</p>
                            <p class="text-xs text-slate-400">من زيبرا الرسمية — يسجّل الطابعة عند ويندوز عشان تقدر تطبع منها أصلًا</p>
                        </div>
                    </div>
                    <a href="{{ asset('downloads/ZebraPrinterDriver-Setup.exe') }}" download
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        تنزيل
                    </a>
                </div>
                <p class="mt-2 text-xs text-slate-400">شغّل الملف وثبّته عادي (Next ← Next ← Finish) — وصّل الطابعة بالـUSB بعد التثبيت (لا قبله) لتفادي مشاكل التعرّف عليها.</p>
            </div>

            <div>
                <p class="mb-1.5 font-bold text-slate-700">ب) مقاس ورق مخصص — يلزم فقط لو راح تستخدم زر "طباعة الكروت" العادي (Ctrl+P)</p>
                <ol class="list-decimal space-y-1 pr-5">
                    <li>Windows Settings ← Bluetooth &amp; devices ← Printers &amp; scanners ← اختر طابعتك ← Printer properties ← Printing preferences.</li>
                    <li>اضبط "Custom paper size" بنفس مقاس الخطوة ١ بالضبط.</li>
                    <li>فعّل "Print background graphics/colors" (يختلف مكانها حسب التعريف).</li>
                    <li>عند الطباعة الفعلية من نافذة المتصفح: More settings ← عطّل Headers and footers.</li>
                </ol>
                <p class="mt-2 rounded-xl bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800">لو راح تستخدم "طباعة مباشرة (Zebra)" بند ٣ بالأسفل، تقدر تتجاوز هذي الخطوة كليًا — المقاس يُرسل تلقائيًا مع كل طباعة بدون أي إعداد بويندوز.</p>
            </div>

            <div>
                <p class="mb-1.5 font-bold text-slate-700">ج) معايرة اللاصقات (Calibration) — تصير مرة كل ما تغيّر رول اللاصقات</p>
                <p>الطابعة لازم "تتعرّف" على حجم فجوة القص بين اللاصقات الفعلية المحمّلة بيها:</p>
                <ul class="list-disc space-y-1 pr-5">
                    <li>الطريقة اليدوية: أطفي الطابعة، اضغط زر التغذية (Feed) واستمر ضاغط وشغّلها، خليها تسحب كم لاصقة تلقائيًا لين تتعرف عليها.</li>
                    <li>أو ببرنامج Zebra المجاني <b>Zebra Setup Utilities</b> — فيه زر "Calibrate" مباشر وأسهل.</li>
                </ul>
            </div>

            <div>
                <p class="mb-1.5 font-bold text-slate-700">د) تسمية الطابعة باسم واضح وحيد</p>
                <p>لو ظهرت أكثر من نسخة بنفس الاسم تقريبًا (مثل "GK420T" و"GK420T (Copy 1)") بقائمة الطابعات بويندوز، هذا تسجيل مكرّر بالخطأ. تأكد أيهما المتصلة فعليًا (Printer properties ← Ports، أو جرّب "Print a test page")، واحذف المكرّرة، وغيّر اسم الصحيحة لاسم واضح من "Additional printer settings ← Rename" — نفس هذا الاسم بيبان لاحقًا بأداة Browser Print.</p>
            </div>
        </div>
    </section>

    {{-- الخطوة ٣ --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-sm font-extrabold text-[#D1D6DD]">٣</span>
            <div>
                <h2 class="font-bold text-slate-800">تفعيل الطباعة المباشرة (Zebra) — اختياري لكن أدق وأسرع</h2>
                <p class="mt-0.5 text-xs text-slate-400">مرة وحدة لكل جهاز يطبع منه</p>
            </div>
        </div>
        <div class="space-y-3 px-5 py-4 text-sm leading-7 text-slate-600">
            <p class="rounded-xl bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
                <b>تنبيه مهم — انتبه ما تلخبط بين البرامج:</b> "Zebra Setup Utilities" و"Zebra Font Downloader" برامج مختلفة، ما تكفي وحدها. الأداة المطلوبة تحديدًا لهذي الميزة اسمها <b>Zebra Browser Print</b> — لو ضغطت زر "طباعة مباشرة (Zebra)" وطلعت لك رسالة "الأداة غير مثبّتة"، فهذا يعني إنها فعلًا مو مثبّتة على هذا الجهاز بعد، حتى لو عندك برامج زيبرا ثانية مثبّتة أصلًا.
            </p>
            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB]">
                        <i data-lucide="zap" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-slate-800">برنامج Zebra Browser Print (لويندوز)</p>
                        <p class="text-xs text-slate-400">نزّله وثبّته على جهاز الويندوز المتصل بالطابعة — هو اللي يفعّل زر "طباعة مباشرة"</p>
                    </div>
                </div>
                <a href="{{ asset('downloads/ZebraBrowserPrint-Setup.exe') }}" download
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="download" class="h-4 w-4"></i>
                    تنزيل
                </a>
            </div>
            <ol class="list-decimal space-y-1.5 pr-5">
                <li>شغّل الملف بعد التنزيل وثبّته عادي (Next ← Next ← Finish) على جهاز الويندوز المتصل بالطابعة فعليًا.</li>
                <li>اذهب إلى <a href="{{ route('settings.printers.index') }}" class="font-bold text-[#7F1D2D] hover:underline">الإعدادات ← الطابعات</a> وأضف طابعتك بالنظام (اسم + دقة DPI — القيمة الافتراضية 203 تناسب أغلب طابعات زيبرا المكتبية زي GK420T).</li>
                <li>روح لصفحة <a href="{{ route('print-cards.index') }}" class="font-bold text-[#7F1D2D] hover:underline">طباعة باركود</a>، ابحث عن قطعة أو أكثر وأضفها، واضغط زر <b>"طباعة مباشرة (Zebra)"</b>.</li>
            </ol>
            <p class="rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                <b>ملاحظتان مهمتان:</b> طابعات الليبل الحرارية (زي GK420T) تطبع أبيض/أسود فقط — أي ألوان بالتصميم تُتجاهل. والخط المدمج بالطابعة لاتيني فقط، فحقول عربية (اسم القطعة، الوصف) قد ما تظهر بشكل صحيح بهذا المسار تحديدًا — الحقول الرقمية (الكود، الوزن، السعر) تطبع سليمة دائمًا.
            </p>
        </div>
    </section>

    {{-- ملخص سريع --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">أي مسار طباعة أختار؟</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3"></th>
                        <th class="px-5 py-3">طباعة الكروت (HTML / Ctrl+P)</th>
                        <th class="px-5 py-3">طباعة مباشرة (Zebra)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-600">
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-700">يحتاج تثبيت برنامج؟</td>
                        <td class="px-5 py-3">لا</td>
                        <td class="px-5 py-3">نعم — Zebra Browser Print</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-700">يحتاج ضبط مقاس بويندوز؟</td>
                        <td class="px-5 py-3">نعم، كل طابعة/مقاس جديد</td>
                        <td class="px-5 py-3">لا — تلقائي من التصميم</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-700">يشتغل مع أي طابعة؟</td>
                        <td class="px-5 py-3">نعم</td>
                        <td class="px-5 py-3">طابعات زيبرا (ZPL) فقط</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
