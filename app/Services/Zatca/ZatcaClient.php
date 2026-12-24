<?php

namespace App\Services\Zatca;

use App\Models\WorkspaceZatcaSetting;
use GuzzleHttp\ClientInterface;
use RuntimeException;
use Saleh7\Zatca\ZatcaAPI;

/**
 * غلاف رفيع حول عميل saleh7 ZatcaAPI: يربط بيئة المساحة ببوابة زاتكا، ويوحّد صيغة بيانات الاعتماد.
 *
 * عرف التخزين: compliance_csid / production_csid = الشهادة المفكوكة (base64 لـDER) كما يعيدها getCertificate().
 */
class ZatcaClient
{
    /** اختبارات فقط: يحقن عميل Guzzle مزيفًا (MockHandler) بدل الاتصال ببوابة زاتكا الحقيقية. */
    public static ?\Closure $httpClientResolver = null;

    public static function for(WorkspaceZatcaSetting $setting): ZatcaAPI
    {
        $client = static::$httpClientResolver ? (static::$httpClientResolver)($setting) : null;

        return new ZatcaAPI($setting->sdkEnvironment(), $client instanceof ClientInterface ? $client : null);
    }

    /**
     * بيانات التوقيع والإرسال: شهادة الإنتاج مفضّلة وإلا شهادة الامتثال (sandbox قبل اكتمال الربط).
     *
     * @return array{cert: string, key: string, secret: string}
     */
    public static function credentials(WorkspaceZatcaSetting $setting, bool $preferProduction = true): array
    {
        $useProduction = $preferProduction && filled($setting->production_csid);

        $cert = $useProduction ? $setting->production_csid : $setting->compliance_csid;
        $secret = $useProduction ? $setting->production_secret : $setting->compliance_secret;

        if (! filled($cert) || ! filled($secret) || ! filled($setting->private_key)) {
            throw new RuntimeException('بيانات الربط مع زاتكا غير مكتملة (CSID أو المفتاح الخاص مفقود).');
        }

        return ['cert' => trim($cert), 'key' => self::cleanPrivateKey($setting->private_key), 'secret' => trim($secret)];
    }

    /** @return array{cert: string, key: string, secret: string} */
    public static function complianceCredentials(WorkspaceZatcaSetting $setting): array
    {
        if (! filled($setting->compliance_csid) || ! filled($setting->compliance_secret) || ! filled($setting->private_key)) {
            throw new RuntimeException('يجب الحصول على Compliance CSID أولاً (أرسل OTP).');
        }

        return [
            'cert' => trim($setting->compliance_csid),
            'key' => self::cleanPrivateKey($setting->private_key),
            'secret' => trim($setting->compliance_secret),
        ];
    }

    /** المكتبة (phpseclib) تتوقع جسم المفتاح base64 بلا ترويسات PEM. */
    public static function cleanPrivateKey(string $privateKeyPem): string
    {
        return trim(preg_replace('/-----(?:BEGIN|END)(?: EC)? PRIVATE KEY-----/', '', $privateKeyPem));
    }

    public static function wrap(\Throwable $e, string $context): RuntimeException
    {
        return new RuntimeException("{$context}: ".$e->getMessage(), previous: $e);
    }
}
