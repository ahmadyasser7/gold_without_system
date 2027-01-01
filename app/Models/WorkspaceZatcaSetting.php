<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * ربط زاتكا (المرحلة الثانية) لمساحة عمل واحدة = جهاز EGS مستقل (شهادة ومفاتيح وICV وPIH خاصة بها).
 * المساحة بلا صف مفعّل = لا إرسال إطلاقًا ولا تغيير في سلوكها.
 */
class WorkspaceZatcaSetting extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'workspace_id', 'is_active', 'environment', 'vat_number', 'serial_number',
        'org_name_ar', 'org_name_en', 'commercial_register',
        'address_street', 'address_building_no', 'address_district', 'address_city', 'address_postal_code',
        'csr', 'private_key', 'public_key',
        'compliance_request_id', 'compliance_csid', 'compliance_secret',
        'production_csid', 'production_secret',
        'last_compliance_test_at', 'compliance_checks_passed_at', 'compliance_check_results',
        'last_onboarding_steps', 'onboarded_at', 'icv_counter', 'pih', 'submit_from', 'submit_mode',
    ];

    protected $hidden = ['private_key', 'compliance_secret', 'production_secret'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_compliance_test_at' => 'datetime',
            'compliance_checks_passed_at' => 'datetime',
            'compliance_check_results' => 'array',
            'last_onboarding_steps' => 'array',
            'onboarded_at' => 'datetime',
            'submit_from' => 'datetime',
            'private_key' => 'encrypted',
            'compliance_secret' => 'encrypted',
            'production_secret' => 'encrypted',
        ];
    }

    /** صف المساحة بغض النظر عن مساحة العمل الحالية (للأوامر والطوابير). */
    public static function forWorkspace(int $workspaceId): ?self
    {
        return static::withoutGlobalScopes()->where('workspace_id', $workspaceId)->first();
    }

    /** ساعات من وقت إصدار المستند يبدأ بعدها الإرسال التلقائي في الوضع اليدوي (الهيئة تشترط الإبلاغ خلال 24 ساعة، فنرسل قبلها بساعة). */
    public const MANUAL_AUTO_AFTER_HOURS = 23;

    /** الوضع اليدوي: لا إرسال عند الترحيل، الزر أو الجدولة المتأخرة فقط. */
    public function isManual(): bool
    {
        return $this->submit_mode === 'manual';
    }

    /** هل المساحة مفعّلة للإرسال (مفعّل + شهادة وسر كاملان)؟ */
    public function canSubmit(): bool
    {
        return $this->is_active && $this->hasCredentials();
    }

    public function hasCredentials(): bool
    {
        return filled($this->private_key) && (
            (filled($this->production_csid) && filled($this->production_secret))
            || (filled($this->compliance_csid) && filled($this->compliance_secret))
        );
    }

    public function hasComplianceCsid(): bool
    {
        return filled($this->compliance_csid);
    }

    public function hasPassedComplianceChecks(): bool
    {
        return $this->compliance_checks_passed_at !== null;
    }

    public function hasProductionCsid(): bool
    {
        return filled($this->production_csid);
    }

    /** البيئة بصيغة مكتبة saleh7 (sandbox|simulation|production). */
    public function sdkEnvironment(): string
    {
        return in_array($this->environment, ['simulation', 'production'], true) ? $this->environment : 'sandbox';
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return $this->hasProductionCsid() ? 'موقوف' : 'غير مفعّل';
        }

        return 'مفعّل — '.match ($this->sdkEnvironment()) {
            'production' => 'إنتاج',
            'simulation' => 'محاكاة',
            default => 'تجريبي (sandbox)',
        };
    }

    /**
     * هل المستند خارج النطاق (منقول من نظام سابق)؟ المعتبر تاريخ المستند نفسه لا تاريخ الترحيل.
     * submit_from = null يعني بلا قطع.
     */
    public function excludes(SalesInvoice|SalesReturn $document): bool
    {
        if ($this->submit_from === null) {
            return false;
        }

        $at = static::documentDate($document);

        // بالوقت الكامل لا بالتاريخ فقط: فاتورة رُحِّلت قبل لحظة الربط بساعة ولو في اليوم نفسه تُستثنى.
        return $at !== null && $at->lt($this->submit_from);
    }

    public static function documentDate(SalesInvoice|SalesReturn $document): ?Carbon
    {
        $raw = $document instanceof SalesReturn
            ? ($document->posted_at ?? $document->return_date ?? $document->created_at)
            : ($document->posted_at ?? $document->created_at);

        return $raw === null ? null : Carbon::parse($raw);
    }

    /** معلومات شهادة الـCSID الحالية للعرض. */
    public function parseCertificateInfo(): array
    {
        $cert = $this->hasProductionCsid() ? $this->production_csid : $this->compliance_csid;
        $empty = ['valid_from' => null, 'valid_to' => null, 'expired' => false];
        if (! filled($cert)) {
            return $empty;
        }

        try {
            $pem = "-----BEGIN CERTIFICATE-----\n".chunk_split(trim($cert), 64, "\n").'-----END CERTIFICATE-----';
            $parsed = openssl_x509_parse($pem);
            if (! $parsed) {
                return $empty;
            }
            $to = $parsed['validTo_time_t'] ?? null;
            $from = $parsed['validFrom_time_t'] ?? null;

            return [
                'valid_from' => $from ? date('Y-m-d', $from) : null,
                'valid_to' => $to ? date('Y-m-d', $to) : null,
                'expired' => $to ? $to < time() : false,
            ];
        } catch (\Throwable) {
            return $empty;
        }
    }
}
