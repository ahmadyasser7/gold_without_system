<?php

namespace App\Services\Zatca;

use App\Models\WorkspaceZatcaSetting;
use Illuminate\Support\Str;
use Saleh7\Zatca\GeneratorInvoice;
use Saleh7\Zatca\Helpers\Certificate;
use Saleh7\Zatca\InvoiceSigner;
use Saleh7\Zatca\Mappers\InvoiceMapper;

/**
 * ربط جهاز EGS لمساحة عمل واحدة بسلسلة من ست خطوات، وفحص الامتثال (6 مستندات تجريبية
 * قياسي/مبسط × فاتورة/دائن/مدين) المطلوب قبل إصدار Production CSID.
 * يجب أن تُستدعى داخل سياق المساحة (WorkspaceContext::run) أو من طلب ويب عادي.
 */
class ZatcaOnboardingService
{
    public const INITIAL_PIH = 'NWZlY2VlNjZmZmM4NmYzOGQ5NTI3ODZjNmQ2OTZjNzljMmRiYzIzOWRkNGU5MWI0NjcyOWQ3M2EyN2ZiNTdlOQ==';

    /**
     * الربط السريع: رقم تسلسلي ← مفاتيح/CSR ← Compliance CSID (OTP) ← 6 فحوص ← Production CSID ← تفعيل.
     * OTP يُستعمل في الذاكرة فقط ولا يُخزَّن ولا يُسجَّل.
     *
     * @param  array  $input  vat_number, otp, environment, org_name_ar, org_name_en, commercial_register, address_*
     * @return array{success: bool, steps: array<int, array{label: string, status: string, detail?: string, results?: array}>}
     */
    public function completeOnboarding(int $workspaceId, array $input, string $branchName = ''): array
    {
        $steps = [];

        $setting = WorkspaceZatcaSetting::withoutGlobalScopes()->firstOrCreate(['workspace_id' => $workspaceId]);

        // تُحفظ بيانات المنشأة والعنوان قبل أي اتصال، ويبقى الإرسال معطّلًا حتى اكتمال الخطوة 6.
        $setting->update([
            'is_active' => false,
            'environment' => $input['environment'],
            'vat_number' => $input['vat_number'],
            'org_name_ar' => $input['org_name_ar'] ?? null,
            'org_name_en' => $input['org_name_en'] ?? null,
            'commercial_register' => $input['commercial_register'] ?? null,
            'address_street' => $input['address_street'] ?? null,
            'address_building_no' => $input['address_building_no'] ?? null,
            'address_district' => $input['address_district'] ?? null,
            'address_city' => $input['address_city'] ?? null,
            'address_postal_code' => $input['address_postal_code'] ?? null,
        ]);

        $finish = function (bool $success) use (&$steps, $setting) {
            $setting->update(['last_onboarding_steps' => $steps]);

            return ['success' => $success, 'steps' => $steps];
        };

        // 1. الرقم التسلسلي (يُولَّد مرة ويُقفل)
        try {
            $serial = $this->ensureSerial($setting, $workspaceId);
            $steps[] = ['label' => 'الرقم التسلسلي للجهاز', 'status' => 'ok', 'detail' => $serial];
        } catch (\Throwable $e) {
            $steps[] = ['label' => 'الرقم التسلسلي للجهاز', 'status' => 'failed', 'detail' => $e->getMessage()];

            return $finish(false);
        }

        // 2. مفاتيح جديدة + CSR (دائمًا: قد تتغير البيئة أو الرقم الضريبي)
        try {
            $csrName = $setting->org_name_en ?: $setting->org_name_ar;
            $generated = (new ZatcaCertificateService)->generate([
                'organization' => $csrName,
                'branch_name' => $branchName ?: ($setting->org_name_ar ?: $csrName),
                'vat_number' => $input['vat_number'],
                'serial_number' => $setting->serial_number,
                'invoice_type' => '1100',
                'address' => trim(implode(' ', array_filter([$setting->address_street, $setting->address_district, $setting->address_city]))),
            ], $input['environment']);

            $setting->update([
                'private_key' => $generated['private_key'],
                'public_key' => $generated['public_key'],
                'csr' => $generated['csr'],
                'compliance_request_id' => null,
                'compliance_csid' => null,
                'compliance_secret' => null,
                'production_csid' => null,
                'production_secret' => null,
                'compliance_checks_passed_at' => null,
                'compliance_check_results' => null,
                'onboarded_at' => null,
            ]);

            $steps[] = ['label' => 'توليد مفاتيح التشفير والـ CSR', 'status' => 'ok'];
        } catch (\Throwable $e) {
            $steps[] = ['label' => 'توليد مفاتيح التشفير والـ CSR', 'status' => 'failed', 'detail' => $e->getMessage()];

            return $finish(false);
        }

        // 3. Compliance CSID (يستهلك OTP)
        try {
            $setting->refresh();
            $result = ZatcaClient::for($setting)->requestComplianceCertificate($setting->csr, $input['otp']);

            $setting->update([
                'compliance_request_id' => $result->getRequestId(),
                'compliance_csid' => $result->getCertificate(),
                'compliance_secret' => $result->getSecret(),
                'last_compliance_test_at' => now(),
            ]);

            $steps[] = ['label' => 'الحصول على Compliance CSID', 'status' => 'ok'];
        } catch (\Throwable $e) {
            $steps[] = ['label' => 'الحصول على Compliance CSID', 'status' => 'failed', 'detail' => $e->getMessage()];

            return $finish(false);
        }

        // 4. فحص الامتثال
        try {
            $setting->refresh();
            $outcome = $this->runComplianceChecks($setting);

            $steps[] = [
                'label' => 'فحص الامتثال (6 فواتير تجريبية)',
                'status' => $outcome['passed'] ? 'ok' : 'failed',
                'results' => $outcome['results'],
            ];

            if (! $outcome['passed']) {
                return $finish(false);
            }
        } catch (\Throwable $e) {
            $steps[] = ['label' => 'فحص الامتثال (6 فواتير تجريبية)', 'status' => 'failed', 'detail' => $e->getMessage()];

            return $finish(false);
        }

        // 5. Production CSID
        try {
            $setting->refresh();
            $prod = ZatcaClient::for($setting)->requestProductionCertificate(
                $setting->compliance_csid,
                $setting->compliance_secret,
                $setting->compliance_request_id
            );

            $setting->update([
                'production_csid' => $prod->getCertificate(),
                'production_secret' => $prod->getSecret(),
                'onboarded_at' => now(),
            ]);

            $steps[] = ['label' => 'الحصول على Production CSID', 'status' => 'ok'];
        } catch (\Throwable $e) {
            $steps[] = ['label' => 'الحصول على Production CSID', 'status' => 'failed', 'detail' => $e->getMessage()];

            return $finish(false);
        }

        // 6. التفعيل. submit_from = لحظة التفعيل: ما رُحِّل قبله لا يُرسل (تاريخ المستند يُقارَن به كتاريخ).
        $setting->update(['is_active' => true, 'submit_from' => $setting->submit_from ?? now()]);
        $steps[] = ['label' => 'تفعيل المرحلة الثانية', 'status' => 'ok'];

        return $finish(true);
    }

    /** إعادة ضبط الربط: يمسح الشهادات ويوقف الإرسال ويبقي الرقم التسلسلي وبيانات المنشأة (ICV/PIH تبقى لسلسلة الجهاز). */
    public function resetBinding(WorkspaceZatcaSetting $setting): void
    {
        $setting->update([
            'is_active' => false,
            'csr' => null,
            'private_key' => null,
            'public_key' => null,
            'compliance_request_id' => null,
            'compliance_csid' => null,
            'compliance_secret' => null,
            'production_csid' => null,
            'production_secret' => null,
            'last_compliance_test_at' => null,
            'compliance_checks_passed_at' => null,
            'compliance_check_results' => null,
            'last_onboarding_steps' => null,
            'onboarded_at' => null,
        ]);
    }

    /** الرقم التسلسلي: 1-{ws}|2-SA|3-{10 hex} فريد عالميًا، يُولَّد مرة ويبقى. */
    private function ensureSerial(WorkspaceZatcaSetting $setting, int $workspaceId): string
    {
        if (filled($setting->serial_number)) {
            return $setting->serial_number;
        }

        $pad = str_pad((string) $workspaceId, 5, '0', STR_PAD_LEFT);

        for ($attempts = 0; $attempts < 5; $attempts++) {
            $candidate = '1-'.$pad.'|2-SA|3-'.strtoupper(bin2hex(random_bytes(5)));

            if (! WorkspaceZatcaSetting::withoutGlobalScopes()->where('serial_number', $candidate)->exists()) {
                $setting->update(['serial_number' => $candidate]);

                return $candidate;
            }
        }

        throw new \RuntimeException('فشل توليد رقم تسلسلي فريد، حاول مرة أخرى.');
    }

    /** @return array{passed: bool, results: array<int, array{label: string, passed: bool, status: string, errors: array}>} */
    public function runComplianceChecks(WorkspaceZatcaSetting $setting): array
    {
        $cred = ZatcaClient::complianceCredentials($setting);
        $api = ZatcaClient::for($setting);
        $supplier = ZatcaPayloadBuilder::supplierFor($setting);

        $documents = [
            ['label' => 'فاتورة قياسية (B2B)', 'type' => 'standard', 'subtype' => 'invoice'],
            ['label' => 'إشعار دائن قياسي', 'type' => 'standard', 'subtype' => 'credit', 'billingRef' => 'SME00001'],
            ['label' => 'إشعار مدين قياسي', 'type' => 'standard', 'subtype' => 'debit', 'billingRef' => 'SME00001'],
            ['label' => 'فاتورة مبسطة (B2C)', 'type' => 'simplified', 'subtype' => 'invoice'],
            ['label' => 'إشعار دائن مبسط', 'type' => 'simplified', 'subtype' => 'credit', 'billingRef' => 'SME00004'],
            ['label' => 'إشعار مدين مبسط', 'type' => 'simplified', 'subtype' => 'debit', 'billingRef' => 'SME00004'],
        ];

        $results = [];
        $allPassed = true;

        foreach ($documents as $i => $doc) {
            $icv = $i + 1;

            try {
                $data = $this->buildTestInvoice($supplier, $doc, $icv, 'SME'.str_pad((string) $icv, 5, '0', STR_PAD_LEFT));

                $xml = GeneratorInvoice::invoice((new InvoiceMapper)->mapToInvoice($data))->getXml();
                $signer = InvoiceSigner::signInvoice($xml, new Certificate($cred['cert'], $cred['key'], $cred['secret']));

                $result = $api->validateInvoiceCompliance($cred['cert'], $cred['secret'], $signer->getInvoice(), $signer->getHash(), $data['uuid']);

                $passed = $result->isSuccess() || $result->getStatusCode() === 202;

                $results[] = [
                    'label' => $doc['label'],
                    'passed' => $passed,
                    'status' => $result->getValidationStatus() ?? 'UNKNOWN',
                    'errors' => array_map(
                        fn ($e) => is_array($e) ? ($e['message'] ?? json_encode($e, JSON_UNESCAPED_UNICODE)) : (string) $e,
                        $result->getErrorMessages() ?? []
                    ),
                ];

                $allPassed = $allPassed && $passed;
            } catch (\Throwable $e) {
                $results[] = ['label' => $doc['label'], 'passed' => false, 'status' => 'ERROR', 'errors' => [$e->getMessage()]];
                $allPassed = false;
            }
        }

        $setting->update([
            'compliance_check_results' => $results,
            'compliance_checks_passed_at' => $allPassed ? now() : null,
            'last_compliance_test_at' => now(),
        ]);

        return ['passed' => $allPassed, 'results' => $results];
    }

    /** مستند فحص امتثال تركيبي ثابت (10.00 + 15% = 11.50) ببنية مثبتة أمام تحقق زاتكا. */
    private function buildTestInvoice(array $supplier, array $opts, int $icv, string $docId): array
    {
        $now = now()->timezone('Asia/Riyadh');

        $inv = [
            'uuid' => Str::uuid()->toString(),
            'id' => $docId,
            'issueDate' => $now->format('Y-m-d'),
            'issueTime' => $now->format('H:i:s'),
            'currencyCode' => 'SAR',
            'taxCurrencyCode' => 'SAR',
            'invoiceType' => [
                'invoice' => $opts['type'],
                'type' => $opts['subtype'],
                'isThirdParty' => false,
                'isNominal' => false,
                'isExport' => false,
                'isSummary' => false,
                'isSelfBilled' => false,
            ],
            'additionalDocuments' => [
                ['id' => 'ICV', 'uuid' => (string) $icv],
                ['id' => 'PIH', 'attachment' => ['content' => self::INITIAL_PIH]],
            ],
            'supplier' => $supplier,
            'paymentMeans' => ['code' => '10'],
            'allowanceCharges' => [[
                'isCharge' => false, 'reason' => 'discount', 'amount' => 0.00,
                'taxCategories' => [['percent' => 15, 'taxScheme' => ['id' => 'VAT']]],
            ]],
            'taxTotal' => [
                'taxAmount' => 1.50,
                'subTotals' => [[
                    'taxableAmount' => 10.00,
                    'taxAmount' => 1.50,
                    'taxCategory' => ['percent' => 15, 'taxScheme' => ['id' => 'VAT']],
                ]],
            ],
            'legalMonetaryTotal' => [
                'lineExtensionAmount' => 10.00,
                'taxExclusiveAmount' => 10.00,
                'taxInclusiveAmount' => 11.50,
                'prepaidAmount' => 0,
                'payableAmount' => 11.50,
                'allowanceTotalAmount' => 0,
            ],
            'invoiceLines' => [[
                'id' => 1, 'unitCode' => 'PCE', 'quantity' => 1, 'lineExtensionAmount' => 10.00,
                'item' => [
                    'name' => 'Test Item',
                    'classifiedTaxCategory' => [['percent' => 15, 'taxScheme' => ['id' => 'VAT']]],
                ],
                'price' => ['amount' => 10.00, 'unitCode' => 'UNIT'],
                'taxTotal' => ['taxAmount' => 1.50, 'roundingAmount' => 11.50],
            ]],
        ];

        if (! empty($opts['billingRef'])) {
            $inv['billingReferences'] = [['id' => $opts['billingRef']]];
        }

        if (in_array($opts['subtype'], ['credit', 'debit'], true)) {
            $inv['paymentMeans']['note'] = 'CANCELLATION_OR_TERMINATION';
        }

        if ($opts['type'] === 'standard') {
            $inv['customer'] = [
                'registrationName' => 'Test Customer Ltd',
                'taxId' => '399999999800003',
                'address' => [
                    'street' => 'Customer St',
                    'buildingNumber' => '1111',
                    'subdivision' => 'District',
                    'city' => 'Riyadh',
                    'postalZone' => '12222',
                    'country' => 'SA',
                ],
            ];
            $inv['delivery'] = ['actualDeliveryDate' => $now->format('Y-m-d')];
        }

        return $inv;
    }
}
