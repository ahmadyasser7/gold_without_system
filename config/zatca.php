<?php

return [
    /*
    | حسابات المطوّر المسموح لها فقط بتاب «الربط مع زاتكا» (الإعداد وإعادة الربط والتفعيل)، بالبريد، مفصولة بفواصل.
    | الباقون، ولو مدراء، لا يرون التاب ولا يفتحون مساراته (403).
    */
    'settings_emails' => array_values(array_filter(array_map(
        fn ($email) => strtolower(trim($email)),
        explode(',', (string) env('ZATCA_SETTINGS_EMAILS', 'dev@app.com'))
    ))),
];
