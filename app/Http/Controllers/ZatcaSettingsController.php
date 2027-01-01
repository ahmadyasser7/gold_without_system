<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\WorkspaceZatcaSetting;
use App\Services\Zatca\ZatcaOnboardingService;
use Illuminate\Http\Request;

/**
 * تاب «الربط مع زاتكا» في الإعدادات: كل مساحة عمل = جهاز EGS مستقل. للمالك/الأدمن فقط (يمس شهادات وأسرار).
 * OTP لا يُخزَّن ولا يُسجَّل؛ الأسرار مشفّرة في النموذج ولا تُعرض في أي استجابة.
 */
class ZatcaSettingsController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(zatca_settings_allowed(), 403, 'ليس لديك صلاحية للوصول لهذه الصفحة.');
        abort_if(current_workspace()?->isMain(), 404);
    }

    private function setting(): ?WorkspaceZatcaSetting
    {
        return WorkspaceZatcaSetting::forWorkspace((int) current_workspace()->id);
    }

    public function show()
    {
        $this->authorizeAdmin();

        $zatca = $this->setting();
        $general = Setting::current();

        // قيم النموذج: ما حُفظ سابقًا وإلا الإعدادات العامة للمساحة (الرقم الضريبي والسجل التجاري واسم الشركة).
        $form = [
            'vat_number' => $zatca?->vat_number ?: $general->tax_number,
            'environment' => $zatca?->environment ?: 'sandbox',
            'org_name_ar' => $zatca?->org_name_ar ?: $general->company_name,
            'org_name_en' => $zatca?->org_name_en ?: $general->company_name_en,
            'commercial_register' => $zatca?->commercial_register ?: $general->commercial_register,
            'address_street' => $zatca?->address_street,
            'address_building_no' => $zatca?->address_building_no,
            'address_district' => $zatca?->address_district,
            'address_city' => $zatca?->address_city,
            'address_postal_code' => $zatca?->address_postal_code,
        ];

        $certificate = $zatca?->parseCertificateInfo();

        // المرحلتان منفصلتان: تاب لكل مرحلة بتشغيل مستقل (?phase=1 الإصدار و QR، ?phase=2 الربط والإرسال).
        $phase = request()->query('phase') === '2' ? 2 : 1;
        $phaseOne = [
            'enabled' => $general->zatcaPhaseOneEnabled(),
            'seller' => trim((string) ($zatca?->org_name_ar ?: $general->company_name ?: $zatca?->org_name_en ?: $general->company_name_en)),
            'vat' => trim((string) ($zatca?->vat_number ?: $general->tax_number)),
        ];

        return view('settings.zatca', compact('zatca', 'form', 'certificate', 'phase', 'phaseOne'));
    }

    /** تشغيل/إيقاف المرحلة الأولى (رمز QR بترميز الهيئة على فواتير البيع ومرتجعاتها) — لا يمس المرحلة الثانية. */
    public function togglePhaseOne()
    {
        $this->authorizeAdmin();

        $setting = Setting::current();
        $setting->update(['zatca_phase_one_enabled' => ! $setting->zatcaPhaseOneEnabled()]);

        return redirect()->route('settings.zatca', ['phase' => 1])->with('status', $setting->zatcaPhaseOneEnabled()
            ? 'تم تشغيل المرحلة الأولى: تُطبع الفواتير برمز QR بترميز الهيئة.'
            : 'تم إيقاف المرحلة الأولى: لن يُطبع رمز الهيئة على الفواتير غير المرسلة لزاتكا.');
    }

    /** ربط سريع: كل الخطوات الست بطلب واحد، وتُعاد نتيجة كل خطوة. AJAX → JSON. */
    public function quickOnboard(Request $request)
    {
        $this->authorizeAdmin();

        $request->merge([
            'vat_number' => $this->latinDigits($request->input('vat_number')),
            'commercial_register' => $this->latinDigits($request->input('commercial_register')),
            'address_building_no' => $this->latinDigits($request->input('address_building_no')),
            'address_postal_code' => $this->latinDigits($request->input('address_postal_code')),
            'otp' => $this->latinDigits($request->input('otp')),
        ]);

        $validated = $request->validate([
            'vat_number' => ['required', 'string', 'regex:/^3\d{13}3$/'],
            'otp' => ['required', 'string', 'max:20'],
            'environment' => ['required', 'in:sandbox,simulation,production'],
            'org_name_ar' => ['required', 'string', 'max:200'],
            'org_name_en' => ['required', 'string', 'max:200'],
            'commercial_register' => ['required', 'digits:10'],
            'address_street' => ['required', 'string', 'max:200'],
            'address_building_no' => ['required', 'digits:4'],
            'address_district' => ['required', 'string', 'max:120'],
            'address_city' => ['required', 'string', 'max:120'],
            'address_postal_code' => ['required', 'digits:5'],
        ], [
            'vat_number.regex' => 'الرقم الضريبي يجب أن يكون 15 رقمًا يبدأ بـ 3 وينتهي بـ 3.',
            'commercial_register.digits' => 'السجل التجاري يجب أن يكون 10 أرقام.',
            'address_building_no.digits' => 'رقم المبنى يجب أن يكون 4 أرقام.',
            'address_postal_code.digits' => 'الرمز البريدي يجب أن يكون 5 أرقام.',
        ]);

        // الربط يقوم بحوالي 9 طلبات لزاتكا؛ لا تقطعه مهلة PHP الافتراضية.
        set_time_limit(240);

        try {
            $outcome = app(ZatcaOnboardingService::class)->completeOnboarding(
                (int) current_workspace()->id,
                $validated,
                (string) current_workspace()->name,
            );
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'فشل الربط: '.$e->getMessage(), 'steps' => []], 422);
        }

        return response()->json([
            'success' => $outcome['success'],
            'message' => $outcome['success']
                ? 'تم الربط مع زاتكا بنجاح — المرحلة الثانية مفعّلة لهذه المساحة.'
                : 'توقف الربط عند إحدى الخطوات — راجع التفاصيل.',
            'steps' => $outcome['steps'],
        ], $outcome['success'] ? 200 : 422);
    }

    /** تاريخ بدء الإرسال: مستندات بتاريخ أقدم منه لا تُرسل (منقولة). */
    public function update(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate(['submit_from' => ['nullable', 'date']]);
        $zatca = $this->setting();

        if (! $zatca) {
            return back()->with('error', 'لا يوجد ربط لهذه المساحة بعد.');
        }

        $zatca->update(['submit_from' => $validated['submit_from'] ?? null]);

        return back()->with('status', 'تم حفظ تاريخ بدء الإرسال.');
    }

    /** وضع الإرسال: تلقائي عند الترحيل، أو يدوي (زر بالمستند + إرسال تلقائي قبل انتهاء 24 ساعة بساعة). */
    public function setMode(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate(['submit_mode' => ['required', 'in:auto,manual']]);
        $zatca = $this->setting();

        if (! $zatca) {
            return back()->with('error', 'لا يوجد ربط لهذه المساحة بعد.');
        }

        $zatca->update(['submit_mode' => $validated['submit_mode']]);

        return back()->with('status', $validated['submit_mode'] === 'manual'
            ? 'وضع الإرسال: يدوي — تُرسل الفاتورة بزر «إرسال للهيئة»، وتلقائيًا بعد 23 ساعة من إصدارها إن لم تُرسل.'
            : 'وضع الإرسال: تلقائي — تُرسل الفاتورة فور ترحيلها.');
    }

    /** إيقاف/استئناف الإرسال دون مسح الشهادة. */
    public function toggle()
    {
        $this->authorizeAdmin();

        $zatca = $this->setting();

        if (! $zatca || ! $zatca->hasProductionCsid()) {
            return back()->with('error', 'أكمل الربط أولًا قبل التفعيل.');
        }

        $zatca->update(['is_active' => ! $zatca->is_active]);

        return back()->with('status', $zatca->is_active ? 'تم استئناف الإرسال إلى زاتكا.' : 'تم إيقاف الإرسال إلى زاتكا. المستندات الجديدة لن تُرسل.');
    }

    /** إعادة الربط: يمسح الشهادات ويوقف الإرسال، ثم تُدخل OTP جديدًا من بوابة فاتورة. */
    public function reset()
    {
        $this->authorizeAdmin();

        $zatca = $this->setting();

        if (! $zatca) {
            return back()->with('error', 'لا يوجد ربط لهذه المساحة.');
        }

        app(ZatcaOnboardingService::class)->resetBinding($zatca);

        return back()->with('status', 'تمت إعادة ضبط الربط وإيقاف الإرسال. أدخل OTP جديدًا لإعادة الربط.');
    }

    private function latinDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim(strtr($value, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
    }
}
