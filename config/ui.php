<?php

return [
    // true = كل المستخدمين يأخذون واجهة V2 (التحويل النهائي) ويُتجاهل الكوكي.
    'v2_all' => (bool) env('UI_V2_ALL', false),

    // مساحات العمل (ids مفصولة بفواصل) التي تعمل بواجهة V2 فقط، والبقية تبقى على القديمة.
    'v2_workspaces' => array_values(array_filter(array_map('intval', explode(',', (string) env('UI_V2_WORKSPACES', ''))))),

    // السماح بفرض v1/v2 يدويًا عبر /ui/v1 و /ui/v2 (للاختبار). false = المسار يرجع 404.
    'cookie_override' => (bool) env('UI_V2_COOKIE', true),
];
