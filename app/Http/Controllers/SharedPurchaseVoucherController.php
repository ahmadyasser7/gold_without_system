<?php

namespace App\Http\Controllers;

use App\Models\PurchaseVoucher;
use App\Models\PurchaseVoucherImage;
use App\Models\Setting;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

/**
 * رابط المشاركة العام لسند الشراء — خارج auth بالكامل. السند يُحدَّد بـshare_token فقط
 * (48 حرفًا عشوائيًا، غير قابل للتخمين) ولا يعرض أي بيانات غيره.
 *
 * البوابة: لا شيء من السند يظهر (ولا صورة واحدة) قبل إدخال رمز المشاركة (share_pin) الصحيح —
 * الرابط يعرض صفحة إدخال رمز فقط، والكشف يُحفظ بالجلسة. وبعد فتح البوابة تبقى صورة الهوية
 * مموّهة أو تظهر بوضوح حسب خيار صاحب السند (purchase_vouchers.share_blur_id، افتراضه التمويه).
 *
 * بلا مدة انتهاء؛ الإيقاف الوحيد هو إعادة التوليد من داخل النظام (regenerateShare).
 */
class SharedPurchaseVoucherController extends Controller
{
    private const SESSION_KEY = 'shared_purchase_vouchers_unlocked';

    private const PIN_MAX_ATTEMPTS = 5;

    private const PIN_DECAY_SECONDS = 900;

    public function show(Request $request, string $token)
    {
        $voucher = $this->resolve($token);

        // لا يُعرض أي شيء من السند قبل الرمز — بوابة إدخال فقط، باسم الشركة وشعارها لا أكثر.
        if (! $this->isUnlocked($request, $token)) {
            return $this->noIndex(response()->view('purchase-vouchers.share-gate', [
                'setting' => Setting::current(),
                'token' => $token,
                'pinLockedSeconds' => $this->lockedSeconds($voucher),
            ]));
        }

        $voucher->load(['customer', 'items.images', 'items.category', 'items.variantValues.definition', 'idImages']);

        return $this->noIndex(response()->view('purchase-vouchers.document', [
            'voucher' => $voucher,
            'setting' => Setting::current(),
            'mode' => 'shared',
            // بعد فتح البوابة: صورة الهوية تبقى مموّهة أو تظهر بوضوح حسب خيار صاحب السند
            'idRevealed' => ! $voucher->share_blur_id,
            'token' => $token,
            'imageUrl' => fn (PurchaseVoucherImage $image) => route('shared.purchase-vouchers.image', [$token, $image->id]),
        ]));
    }

    public function unlock(Request $request, string $token)
    {
        $voucher = $this->resolve($token);
        $key = $this->limiterKey($voucher);

        if (RateLimiter::tooManyAttempts($key, self::PIN_MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return redirect()->route('shared.purchase-vouchers.show', $token)
                ->with('pin_error', "تم تجاوز عدد المحاولات. حاول بعد {$minutes} دقيقة.");
        }

        $pin = preg_replace('/\D/', '', (string) $request->input('pin', ''));

        if ($pin === '' || ! hash_equals((string) $voucher->share_pin, $pin)) {
            RateLimiter::hit($key, self::PIN_DECAY_SECONDS);

            return redirect()->route('shared.purchase-vouchers.show', $token)
                ->with('pin_error', 'رمز المشاركة غير صحيح.');
        }

        RateLimiter::clear($key);
        $unlocked = (array) $request->session()->get(self::SESSION_KEY, []);
        $unlocked[] = $token;
        $request->session()->put(self::SESSION_KEY, array_values(array_unique($unlocked)));

        return redirect()->route('shared.purchase-vouchers.show', $token);
    }

    public function image(Request $request, string $token, int $image)
    {
        $voucher = $this->resolve($token);
        // ولا صورة قبل الرمز — البوابة تحجب المستند كله وليس الهوية وحدها
        abort_unless($this->isUnlocked($request, $token), 404);

        $image = PurchaseVoucherImage::where('purchase_voucher_id', $voucher->id)->findOrFail($image);

        $path = $image->path;
        if ($image->kind === PurchaseVoucherImage::KIND_ID && $voucher->share_blur_id) {
            // لا رجوع للأصل أبدًا لو ما فيه نسخة مموّهة
            $path = $image->blurred_path;
        }

        abort_unless($path && Storage::disk(PurchaseVoucherImage::DISK)->exists($path), 404);

        return $this->noIndex(Storage::disk(PurchaseVoucherImage::DISK)->response($path, null, [
            'Cache-Control' => 'private, no-store',
        ]));
    }

    private function resolve(string $token): PurchaseVoucher
    {
        abort_unless(preg_match('/^[a-z0-9]{48}$/', $token) === 1, 404);

        $voucher = PurchaseVoucher::withoutGlobalScopes()
            ->where('share_token', $token)
            ->where('share_expires_at', '>', now())
            ->whereNull('deleted_at')
            ->firstOrFail();

        $workspace = Workspace::where('id', $voucher->workspace_id)
            ->where('is_active', true)
            ->whereNull('archived_at')
            ->first();
        abort_unless($workspace, 404);

        // يضبط سياق مساحة العمل حتى تتفلتر العلاقات والإعدادات على شركة السند فقط
        CurrentWorkspace::set($workspace);

        return $voucher;
    }

    private function isUnlocked(Request $request, string $token): bool
    {
        return in_array($token, (array) $request->session()->get(self::SESSION_KEY, []), true);
    }

    private function lockedSeconds(PurchaseVoucher $voucher): int
    {
        return RateLimiter::tooManyAttempts($this->limiterKey($voucher), self::PIN_MAX_ATTEMPTS)
            ? RateLimiter::availableIn($this->limiterKey($voucher))
            : 0;
    }

    private function limiterKey(PurchaseVoucher $voucher): string
    {
        return 'shared-purchase-voucher-pin:'.$voucher->id;
    }

    private function noIndex($response)
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
