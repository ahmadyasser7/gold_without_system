<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class BackupController extends Controller
{
    public function index(DatabaseBackupService $service)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $backups = $service->list();
        $isMysql = $service->isMysql();
        $isAvailable = $service->isAvailable();

        return view('settings.backups', compact('backups', 'isMysql', 'isAvailable'));
    }

    public function store(DatabaseBackupService $service)
    {
        abort_unless(current_employee()?->is_admin, 403);

        if (! $service->isAvailable()) {
            return back()->with('error', 'النسخ الاحتياطي يحتاج قاعدة MySQL وإضافة ZIP مفعّلة على السيرفر.');
        }

        set_time_limit(900);

        try {
            $filename = $service->create('manual');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "تم إنشاء نسخة كاملة لقاعدة البيانات والملفات: {$filename}");
    }

    public function download(string $filename, DatabaseBackupService $service)
    {
        abort_unless(current_employee()?->is_admin, 403);

        try {
            $path = $service->pathFor($filename);
        } catch (RuntimeException $e) {
            abort(404);
        }

        abort_unless(is_file($path), 404);

        return response()->download($path);
    }

    public function restore(Request $request, string $filename, DatabaseBackupService $service)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $validated = $request->validate([
            'confirm' => ['required', 'string'],
        ]);

        if ($validated['confirm'] !== 'استرجاع') {
            return back()->with('error', 'كلمة التأكيد غير صحيحة — اكتب "استرجاع" بالضبط.');
        }

        if (! $service->isMysql()) {
            return back()->with('error', 'الاسترجاع مدعوم فقط على قاعدة بيانات MySQL.');
        }

        set_time_limit(900);

        try {
            $safety = $service->restore($filename);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'تعذّر استرجاع النسخة: '.$exception->getMessage());
        }

        return redirect()->route('settings.backups')->with('status', "تم الاسترجاع بنجاح. نسخة أمان بالحالة السابقة قبل الاسترجاع: {$safety}");
    }

    public function destroy(string $filename, DatabaseBackupService $service)
    {
        abort_unless(current_employee()?->is_admin, 403);

        try {
            $service->delete($filename);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'تم حذف النسخة الاحتياطية.');
    }
}
