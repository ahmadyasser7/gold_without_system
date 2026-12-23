<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Gold Prices — مزوّد سعر الذهب اليومي
    |--------------------------------------------------------------------------
    |
    | يُستخدم بخدمة GoldPriceService (سعر مقترح قابل للتعديل لسطور "ذهب بالوزن").
    | نفس مزوّد gold-api.com المستخدم بمشروع Jewellery System — استلهام بنية فقط.
    |
    */

    'source_url' => env('GOLD_PRICES_SOURCE_URL', 'https://api.gold-api.com/price/XAU'),

    // سعر صرف الدولار إلى الريال — يُستخدم لتحويل سعر الأونصة (دولار) لسعر الجرام (ريال).
    'exchange_rate' => (float) env('GOLD_PRICES_EXCHANGE_RATE', 3.75),

    'cache_ttl_minutes' => (int) env('GOLD_PRICES_CACHE_TTL_MINUTES', 10),

];
