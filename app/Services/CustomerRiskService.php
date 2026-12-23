<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\SanctionsScreeningResult;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * طبقة حذر داخلية إضافية فقط (ليست التزامًا رسميًا بساما أو أي جهة رقابية)
 * — تحسب مؤشرات مخاطر فردية للعميل المسجّل من بيانات KYC والنشاط الفعلي،
 * بالإضافة لمؤشر فحص قوائم العقوبات (المرحلة 5 — SanctionsScreeningService).
 * راجع customer_risk_record_design_approved.md.
 */
class CustomerRiskService
{
    private const LEVEL_WEIGHT = ['none' => 0, 'low' => 1, 'medium' => 2, 'high' => 3];

    /**
     * مصفوفة مؤشرات فردية: كل مؤشر [key, label, level, detail].
     * المؤشر الوحيد المشروط بوجوده هو تجاوز الحد النقدي (فقط لو الحد مُعرَّف بالإعدادات).
     */
    public function indicators(Customer $customer): array
    {
        return array_values(array_filter([
            $this->nationalityIndicator($customer),
            $this->residenceIndicator($customer),
            $this->identityExpiryIndicator($customer),
            $this->pepIndicator($customer),
            $this->cashThresholdIndicator($customer),
            $this->sanctionsIndicator($customer),
        ]));
    }

    /**
     * أعلى مستوى فردي ظاهر بمصفوفة المؤشرات — قاعدة تجميع بسيطة، ليست نموذج تصنيف معقّد.
     */
    public function overallLevel(array $indicators): string
    {
        $overall = 'none';

        foreach ($indicators as $indicator) {
            $level = $indicator['level'] ?? 'none';
            if ((self::LEVEL_WEIGHT[$level] ?? 0) > (self::LEVEL_WEIGHT[$overall] ?? 0)) {
                $overall = $level;
            }
        }

        return $overall;
    }

    private function nationalityIndicator(Customer $customer): array
    {
        $country = $customer->nationalityCountry;

        return [
            'key' => 'nationality_country',
            'label' => 'دولة الجنسية',
            'level' => $country?->risk_level ?? 'none',
            'detail' => $country
                ? $country->country_name_ar.' — مستوى الخطر: '.$this->levelLabel($country->risk_level)
                : 'لم تُسجَّل جنسية العميل بعد.',
        ];
    }

    private function residenceIndicator(Customer $customer): array
    {
        $country = $customer->residenceCountry;

        if (! $country) {
            return [
                'key' => 'residence_country',
                'label' => 'دولة الإقامة',
                'level' => 'none',
                'detail' => 'لم تُسجَّل دولة إقامة العميل بعد.',
            ];
        }

        if ($customer->residence_country_id === $customer->nationality_country_id) {
            return [
                'key' => 'residence_country',
                'label' => 'دولة الإقامة',
                'level' => 'none',
                'detail' => 'دولة الإقامة نفس دولة الجنسية ('.$country->country_name_ar.').',
            ];
        }

        return [
            'key' => 'residence_country',
            'label' => 'دولة الإقامة',
            'level' => $country->risk_level,
            'detail' => $country->country_name_ar.' — مستوى الخطر: '.$this->levelLabel($country->risk_level),
        ];
    }

    private function identityExpiryIndicator(Customer $customer): array
    {
        $expiry = $customer->identity_expiry_date;

        if (! $expiry) {
            return [
                'key' => 'identity_expiry',
                'label' => 'انتهاء الهوية',
                'level' => 'none',
                'detail' => 'لم يُسجَّل تاريخ انتهاء الهوية.',
            ];
        }

        $today = Carbon::today();

        if ($expiry->lt($today)) {
            return [
                'key' => 'identity_expiry',
                'label' => 'انتهاء الهوية',
                'level' => 'high',
                'detail' => 'الهوية منتهية منذ '.$expiry->format('Y-m-d').'.',
            ];
        }

        if ($expiry->lte($today->copy()->addDays(30))) {
            return [
                'key' => 'identity_expiry',
                'label' => 'انتهاء الهوية',
                'level' => 'medium',
                'detail' => 'الهوية تنتهي بتاريخ '.$expiry->format('Y-m-d').' (خلال 30 يوم).',
            ];
        }

        return [
            'key' => 'identity_expiry',
            'label' => 'انتهاء الهوية',
            'level' => 'none',
            'detail' => 'الهوية سارية حتى '.$expiry->format('Y-m-d').'.',
        ];
    }

    private function pepIndicator(Customer $customer): array
    {
        return [
            'key' => 'pep',
            'label' => 'شخص مُعرَّض سياسيًا (PEP)',
            'level' => $customer->is_pep ? 'high' : 'none',
            'detail' => $customer->is_pep
                ? 'مُصنَّف يدويًا (تقدير الموظف) كشخص مُعرَّض سياسيًا.'
                : 'غير مُصنَّف كشخص مُعرَّض سياسيًا.',
        ];
    }

    /**
     * فقط لو حد المعاملة النقدية مُعرَّف بالإعدادات — تجاوز الحد مؤشر إضافي (medium)،
     * وليس حكمًا على وجود مخالفة.
     */
    private function cashThresholdIndicator(Customer $customer): ?array
    {
        $threshold = Setting::current()->cash_transaction_threshold;

        if ($threshold === null || $threshold === '') {
            return null;
        }

        $cashSalesTotal = (float) SalesInvoice::query()
            ->where('customer_id', $customer->id)
            ->where('status', 'posted')
            ->where('payment_method', 'cash')
            ->where('posted_at', '>=', Carbon::now()->subDays(30))
            ->sum('total');

        $threshold = (float) $threshold;

        if ($cashSalesTotal <= $threshold) {
            return [
                'key' => 'cash_threshold',
                'label' => 'تجاوز حد المعاملات النقدية',
                'level' => 'none',
                'detail' => 'إجمالي المبيعات النقدية آخر 30 يوم '.number_format($cashSalesTotal, 2).' ر.س، دون الحد المحدد '.number_format($threshold, 2).' ر.س.',
            ];
        }

        return [
            'key' => 'cash_threshold',
            'label' => 'تجاوز حد المعاملات النقدية',
            'level' => 'medium',
            'detail' => 'إجمالي المبيعات النقدية آخر 30 يوم '.number_format($cashSalesTotal, 2).' ر.س تجاوز الحد المحدد '.number_format($threshold, 2).' ر.س — مجرد تجاوز حد، وليس دليلًا على مخالفة.',
        ];
    }

    /**
     * مؤشر "medium" (وليس "high") لو فيه أي نتيجة فحص عقوبات needs_review غير مُراجَعة بعد —
     * تطابق تقريبي فقط (similar_text)، مو دليلًا قاطعًا، ما يستاهل تصنيف "مرتفع" تلقائيًا
     * لوحده (قرار معتمد صراحة بالذاكرة). نتائج confirmed/dismissed لا تُحتسب هنا: المُراجَعة
     * يدويًا بالفعل (مؤكَّدة تستاهل مؤشر PEP/يدوي منفصل لو لزم لاحقًا، ومرفوضة ليست خطرًا).
     */
    private function sanctionsIndicator(Customer $customer): array
    {
        $needsReview = SanctionsScreeningResult::query()
            ->where('screenable_type', Customer::class)
            ->where('screenable_id', $customer->id)
            ->where('status', 'needs_review')
            ->exists();

        if (! $needsReview) {
            return [
                'key' => 'sanctions_screening',
                'label' => 'فحص قوائم العقوبات (UN/OFAC)',
                'level' => 'none',
                'detail' => 'لا يوجد تطابق يحتاج مراجعة حاليًا ضمن آخر فحص لاسم العميل — فحص تقريبي مبني على قوائم عامة، راجع قسم "فحص قوائم العقوبات" أدناه.',
            ];
        }

        return [
            'key' => 'sanctions_screening',
            'label' => 'فحص قوائم العقوبات (UN/OFAC)',
            'level' => 'medium',
            'detail' => 'يوجد تطابق تقريبي محتمل باسم العميل ضد قوائم عقوبات مجانية يحتاج مراجعة يدوية — راجع قسم "فحص قوائم العقوبات" أدناه لتفاصيل التطابق واتخاذ إجراء.',
        ];
    }

    private function levelLabel(string $level): string
    {
        return match ($level) {
            'high' => 'مرتفع',
            'medium' => 'متوسط',
            'low' => 'منخفض',
            default => 'غير محدد',
        };
    }
}
