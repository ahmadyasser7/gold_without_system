<?php

namespace App\Support;

use App\Models\PriceQuote;
use App\Models\Setting;
use App\Models\WorkspaceZatcaSetting;

/**
 * رمز QR لعرض السعر بترميز المرحلة الأولى من الفوترة (TLV ثم Base64) كما طلبته الهيئة:
 * 1 اسم البائع، 2 الرقم الضريبي، 3 الوقت ISO 8601 بتوقيت الرياض، 4 الإجمالي شامل الضريبة، 5 مبلغ الضريبة.
 * ترميز فقط: عرض السعر لا يُرسل لزاتكا ولا يُنشئ قيدًا، وهذا الرمز لا يجعله فاتورة ضريبية.
 */
class PriceQuotePhaseOneQr
{
    public const TIMEZONE = 'Asia/Riyadh';

    /** اسم البائع والرقم الضريبي من إعداد زاتكا للمساحة إن وُجد، وإلا من ترويسة الشركة. */
    public static function payload(PriceQuote $quote): string
    {
        $zatca = WorkspaceZatcaSetting::forWorkspace((int) $quote->workspace_id);
        $setting = Setting::current();

        $seller = trim((string) ($zatca?->org_name_ar ?: $setting->company_name ?: $zatca?->org_name_en ?: $setting->company_name_en));
        $vat = trim((string) ($zatca?->vat_number ?: $setting->tax_number));
        // وقت الرياض كما يراه المستخدم (الصيغة المعتادة في رموز الفوترة السعودية: الوقت المحلي بنهاية Z).
        $when = ($quote->created_at ?? now())->copy()->setTimezone(self::TIMEZONE)->format('Y-m-d\TH:i:s\Z');

        return self::encode($seller, $vat, $when, (float) $quote->total, (float) $quote->tax);
    }

    public static function encode(string $seller, string $vat, string $timestamp, float $total, float $tax): string
    {
        $values = [
            1 => $seller,
            2 => $vat,
            3 => $timestamp,
            4 => number_format($total, 2, '.', ''),
            5 => number_format($tax, 2, '.', ''),
        ];

        $binary = '';
        foreach ($values as $tag => $value) {
            while (strlen($value) > 255) {
                $value = mb_substr($value, 0, mb_strlen($value) - 1);
            }
            $binary .= chr($tag).chr(strlen($value)).$value;
        }

        return base64_encode($binary);
    }
}
