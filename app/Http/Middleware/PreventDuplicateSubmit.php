<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * يمنع تنفيذ نفس الطلب مرتين عند الضغط المتكرر على زر الإرسال (إنشاء فاتورة/سند/عميل/استدعاء تصميم
 * ... مكررًا). الطلب الثاني المتطابق (نفس الجلسة + المستخدم + الفرع + الطريقة + المسار + البيانات)
 * خلال نافذة قصيرة يُتجاهل برد 204 (بدون تنقّل) فتبقى الصفحة تنتظر نتيجة الطلب الأول الحقيقي.
 *
 * - يُطبَّق على إرسال النماذج العادية فقط (POST/PUT/PATCH/DELETE غير AJAX/JSON): طلبات AJAX
 *   (مسح باركود الجرد، الإضافة السريعة...) لها أزرار محمية بنفسها وتكرارها المتعمّد وارد.
 * - القفل يدوم طوال معالجة الطلب الأول (حتى 120 ثانية)، وبعد نجاحه تبقى نافذة قصيرة (DUPLICATE_SUBMIT_WINDOW).
 * - لو فشل الطلب الأول (خطأ تحقق أو 4xx/5xx أو استثناء) يُفرَج عن القفل فيُسمح بإعادة المحاولة فورًا.
 * - مغلق تلقائيًا لو النافذة 0 (DUPLICATE_SUBMIT_WINDOW=0)، وفاشل-مفتوح لو الكاش غير متاح.
 */
class PreventDuplicateSubmit
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    private const MAX_PROCESSING_SECONDS = 120;

    public function handle(Request $request, Closure $next): Response
    {
        $window = (int) config('submission.duplicate_window', 8);

        if ($window <= 0
            || in_array($request->method(), self::SAFE_METHODS, true)
            || $request->expectsJson()
            || $request->ajax()
            || $request->boolean('_allow_duplicate')
            || ! $request->hasSession()) {
            return $next($request);
        }

        $key = $this->key($request);

        try {
            // نجح طلب مطابق قبل لحظات؟ (النافذة القصيرة بعد النجاح)
            if (Cache::has($key.':done')) {
                return response('', 204);
            }

            // القفل يدوم طوال معالجة الطلب (حتى 120 ثانية) حتى لا يمر تكرار لو طالت المعالجة أكثر من النافذة
            $lock = Cache::lock($key, self::MAX_PROCESSING_SECONDS);
            $acquired = $lock->get();
        } catch (Throwable $e) {
            return $next($request); // الكاش تعطّل: لا نمنع عمل المستخدم
        }

        if (! $acquired) {
            return response('', 204);
        }

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $this->release($lock);

            throw $e;
        }

        $session = $request->hasSession() ? $request->session() : null;
        $failed = $response->getStatusCode() >= 400
            || ($session && ($session->has('errors') || $session->has('error')));

        if (! $failed) {
            try {
                Cache::put($key.':done', true, $window);
            } catch (Throwable $e) {
                // لا شيء
            }
        }

        // نجاحًا أو فشلًا يُفرَج عن القفل: الفشل يسمح بإعادة المحاولة فورًا، والنجاح تحميه علامة :done
        $this->release($lock);

        return $response;
    }

    private function key(Request $request): string
    {
        $session = $request->session();
        $files = collect($request->allFiles())->flatten()->map(
            fn ($file) => $file instanceof \Illuminate\Http\UploadedFile
                ? $file->getClientOriginalName().':'.$file->getSize()
                : ''
        )->all();

        $fingerprint = [
            $session->getId(),
            (string) $request->user()?->getAuthIdentifier(),
            (string) $session->get('current_workspace_id'),
            $request->method(),
            $request->path(),
            $request->getQueryString(),
            $request->request->all(),
            $files,
        ];

        // _token و_method يتغيّران/يتكرران بين الإرسالين ولا يمثّلان بيانات المستخدم
        $fingerprint[6] = array_diff_key($fingerprint[6], ['_token' => 1, '_method' => 1]);

        return 'dup-submit:'.sha1(json_encode($fingerprint, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    private function release($lock): void
    {
        try {
            $lock->release();
        } catch (Throwable $e) {
            // لا شيء: ينتهي القفل تلقائيًا بانتهاء النافذة
        }
    }
}
