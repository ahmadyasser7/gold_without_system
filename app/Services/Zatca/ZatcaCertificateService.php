<?php

namespace App\Services\Zatca;

use RuntimeException;
use Saleh7\Zatca\CertificateBuilder;

/**
 * يولّد زوج مفاتيح الجهاز (EGS) وطلب الشهادة CSR عبر CertificateBuilder:
 * ECDSA secp256k1 + SHA-256 وقالب الشهادة حسب البيئة (TSTZATCA / PREZATCA / ZATCA-Code-Signing).
 */
class ZatcaCertificateService
{
    /**
     * @param  array  $data  organization, branch_name, vat_number, serial_number ("1-x|2-SA|3-y"), invoice_type, address, business_category
     * @return array{csr: string, private_key: string, public_key: string}
     */
    public function generate(array $data, string $environment): array
    {
        [$solution, $model, $device] = $this->parseSerial($data['serial_number'] ?? '');

        $builder = (new CertificateBuilder)
            ->setOrganizationIdentifier(trim($data['vat_number'] ?? ''))
            ->setSerialNumber($solution, $model, $device)
            ->setCommonName(trim($data['serial_number']))
            ->setCountryName('SA')
            ->setOrganizationName(trim($data['organization'] ?? ''))
            ->setOrganizationalUnitName(trim($data['branch_name'] ?? $data['organization'] ?? ''))
            ->setAddress(trim($data['address'] ?? '') ?: 'Riyadh')
            ->setInvoiceType($data['invoice_type'] ?? '1100')
            ->setBusinessCategory(trim($data['business_category'] ?? '') ?: 'Jewelry')
            ->setEnvironment($this->builderEnvironment($environment));

        $builder->generate();

        // المكتبة تكشف المفتاح عبر التصدير لملف فقط.
        $keyPath = tempnam(sys_get_temp_dir(), 'zatca_key_');

        try {
            $builder->savePrivateKey($keyPath);
            $privateKeyPem = file_get_contents($keyPath);

            if (! $privateKeyPem) {
                throw new RuntimeException('فشل قراءة المفتاح الخاص المولّد.');
            }

            return [
                'csr' => $builder->getCsr(),
                'private_key' => $privateKeyPem,
                'public_key' => $this->derivePublicKey($privateKeyPem),
            ];
        } finally {
            @unlink($keyPath);
        }
    }

    private function parseSerial(string $serial): array
    {
        if (! preg_match('/^1-(.+)\|2-(.+)\|3-(.+)$/', trim($serial), $m)) {
            throw new RuntimeException('صيغة الرقم التسلسلي غير صحيحة — ولّد الرقم التسلسلي أولاً.');
        }

        return [$m[1], $m[2], $m[3]];
    }

    private function builderEnvironment(string $environment): string
    {
        return match ($environment) {
            'production' => CertificateBuilder::ENV_PRODUCTION,
            'simulation' => CertificateBuilder::ENV_SIMULATION,
            default => CertificateBuilder::ENV_NONPROD,
        };
    }

    private function derivePublicKey(string $privateKeyPem): string
    {
        $key = openssl_pkey_get_private($privateKeyPem);

        if (! $key) {
            throw new RuntimeException('المفتاح الخاص المولّد غير صالح: '.openssl_error_string());
        }

        return openssl_pkey_get_details($key)['key'] ?? '';
    }
}
