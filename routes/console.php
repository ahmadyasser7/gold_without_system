<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// فروع (مساحات عمل) جديدة تُربط بالمتجر تلقائيًا: توكن + إشعارات، دون تدخل يدوي.
Schedule::command('store:link-workspaces')->everyFiveMinutes()->withoutOverlapping(10);
