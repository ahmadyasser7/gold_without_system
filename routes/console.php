<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// فروع (مساحات عمل) جديدة تُربط بالمتجر تلقائيًا: توكن + إشعارات، دون تدخل يدوي.
Schedule::command('store:link-workspaces')->everyFiveMinutes()->withoutOverlapping(10);

// إرسال فواتير البيع ومرتجعاتها المنتظرة إلى زاتكا (المساحات المفعّلة فقط؛ كل مساحة جهاز مستقل بعدّاد ICV خاص).
Schedule::command('zatca:auto-submit --limit=50')->everyFiveMinutes()->withoutOverlapping(10);
