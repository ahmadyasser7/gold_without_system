<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\WorkspaceZatcaSetting;
use Carbon\CarbonInterface;

/**
 * رمز المرحلة الأولى (TLV ثم Base64) لفاتورة بيع أو مرتجعها يُطبع قبل أن يصدر رمز المرحلة الثانية من زاتكا
 * (الإرسال يتم بعد الترحيل بلحظات). عند صدور zatca_qr يُطبع هو بدل هذا.
 * يرجع null إن غاب اسم البائع أو الرقم الضريبي فيبقى الرمز النصي القديم.
 */
class DocumentPhaseOneQr
{
    public static function payload(int $workspaceId, ?CarbonInterface $when, float $total, float $tax): ?string
    {
        $zatca = WorkspaceZatcaSetting::forWorkspace($workspaceId);
        $setting = Setting::current();

        // المرحلة الأولى موقوفة من «إعدادات زاتكا» → الرمز النصي القديم. (رمز المرحلة الثانية zatca_qr يُطبع بمعزل عن هذا.)
        if (! $setting->zatcaPhaseOneEnabled()) {
            return null;
        }

        $seller = trim((string) ($zatca?->org_name_ar ?: $setting->company_name ?: $zatca?->org_name_en ?: $setting->company_name_en));
        $vat = trim((string) ($zatca?->vat_number ?: $setting->tax_number));

        if ($seller === '' || $vat === '') {
            return null;
        }

        $time = ($when ?? now())->copy()->setTimezone(PriceQuotePhaseOneQr::TIMEZONE)->format('Y-m-d\TH:i:s\Z');

        return PriceQuotePhaseOneQr::encode($seller, $vat, $time, $total, $tax);
    }
}
