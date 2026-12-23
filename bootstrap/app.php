<?php

use App\Http\Middleware\CheckPagePermission;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\ResolveApiWorkspace;
use App\Http\Middleware\ResolveWorkspace;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        // كوكي اختيار الواجهة (v1|v2) يُقرأ كنص عادي بدون تشفير.
        $middleware->encryptCookies(except: ['ui_version']);

        // يتجاهل الطلب المتطابق المكرر (ضغط متكرر على زر الإرسال) — راجع PreventDuplicateSubmit.
        $middleware->web(append: [
            \App\Http\Middleware\PreventDuplicateSubmit::class,
        ]);
        $middleware->alias([
            'subscription' => EnsureSubscriptionActive::class,
            'page-permission' => CheckPagePermission::class,
            'workspace' => ResolveWorkspace::class,
            'report-kind' => \App\Http\Middleware\EnsureWorkspaceReportKind::class,
            'no-stock-guard' => \App\Http\Middleware\BlockNoStockPages::class,
            'api-workspace' => ResolveApiWorkspace::class,
        ]);

        // حرج: ResolveWorkspace لازم يشتغل قبل SubstituteBindings (تحليل الراوت الضمني
        // زي {item}/{customer}) — وإلا الموديلات اللي تستخدم BelongsToWorkspace تُجلب من
        // قاعدة البيانات بدون فلترة workspace_id لأن CurrentWorkspace لسه فاضي وقت الجلب.
        // بدونه، الترتيب الافتراضي (SubstituteBindings مدمج بمجموعة 'web' بأولوية عالية)
        // يخلي الفلتر يشتغل متأخر جدًا — ثغرة IDOR بين مساحات العمل. راجع lessons-learned.md.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: ResolveWorkspace::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('app:expire-store-reservations')->everyFiveMinutes();
        $schedule->command('backup:run')->dailyAt('03:00')->timezone('Asia/Riyadh')->withoutOverlapping(180);
        $schedule->command('workspaces:purge-archived')->dailyAt('04:00')->withoutOverlapping();
    })
    ->create();
