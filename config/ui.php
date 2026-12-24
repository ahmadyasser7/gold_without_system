<?php

// تفعيل التصميم الجديد محليًا للاختبار/القياس: ضع في .env  UI_V2_WORKSPACES=<id مساحة العمل> (مثلًا 1 أو 1,2) ثم  php artisan config:clear
// وادخل تلك المساحة من صفحة اختيار المساحات. (لا كوكي ولا رابط؛ ?nohost=1 يعمل كما كان.) المعرّفات: جدول workspaces.
return [
    // مساحات العمل (ids مفصولة بفواصل) التي تعمل بواجهة V2. الدخول للتصميم الجديد يتم حصرًا باختيار
    // مساحة عمل موسومة هنا؛ أي مساحة غير مذكورة تبقى على التصميم القديم بالكامل (بلا أي أصول V2).
    // الإيقاف الفوري: اترك القيمة فارغة ثم php artisan config:clear.
    'v2_workspaces' => array_values(array_unique(array_filter(array_map('intval', explode(',', (string) env('UI_V2_WORKSPACES', '')))))),

    // صفحة اختيار مساحة العمل (قبل اختيار مساحة) تبقى بالتصميم القديم ما لم تُفعَّل صراحة هنا.
    'v2_chooser' => (bool) env('UI_V2_CHOOSER', false),

    // نوافذ V2 (مضيف + iframe لكل نافذة): false = كل صفحة تُحمَّل كاملة بلا مضيف (للطوارئ أو لسكربتات الاختبار الآلي).
    'v2_windows' => (bool) env('UI_V2_WINDOWS', true),

    // للاختبارات الآلية فقط (يُقرأ فقط حين app()->runningUnitTests()): قبول كوكي ui_version=v2 لتجهيز طلبات اختبار V2.
    'test_cookie' => true,

    // للاختبارات الآلية فقط (يُقرأ فقط حين app()->runningUnitTests()): فرض V2 على كل المساحات بما فيها المُنشأة داخل الاختبار.
    'test_force_v2' => false,
];
