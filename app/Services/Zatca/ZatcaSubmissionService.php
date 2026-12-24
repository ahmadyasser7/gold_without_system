<?php

namespace App\Services\Zatca;

use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\WorkspaceZatcaSetting;
use App\Support\WorkspaceContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Saleh7\Zatca\Exceptions\ZatcaApiException;
use Saleh7\Zatca\GeneratorInvoice;
use Saleh7\Zatca\Helpers\Certificate;
use Saleh7\Zatca\InvoiceSigner;
use Saleh7\Zatca\Mappers\InvoiceMapper;

/**
 * تدفق إرسال مستند بيع واحد إلى زاتكا (المرحلة الثانية) لمساحة عمل واحدة.
 *
 * سلامة ICV/PIH: صف إعدادات المساحة مقفل طوال المحاولة، ولا يتقدّم العدّاد ولا سلسلة PIH إلا عند قبول زاتكا
 * للمستند (داخل معاملة). الفشل يتراجع كله: لا فجوات في ICV ولا انكسار في سلسلة PIH. وعدّاد كل مساحة مستقل.
 *
 * المساحة غير المفعّلة (لا صف، أو غير مفعّل، أو بلا شهادة) تُعاد منها نتيجة skipped بلا أي لمس للمستند.
 */
class ZatcaSubmissionService
{
    public function __construct(private ZatcaPayloadBuilder $payloadBuilder) {}

    /** @return array{skipped: bool, status: ?string, warnings: array, reason?: string, message?: string, error?: string} */
    public function submitInvoice(int $invoiceId, int $workspaceId): array
    {
        return WorkspaceContext::run($workspaceId, function () use ($invoiceId, $workspaceId) {
            $setting = WorkspaceZatcaSetting::forWorkspace($workspaceId);
            if (! $setting || ! $setting->canSubmit()) {
                return $this->skipped('not_enabled', 'ربط زاتكا غير مفعّل لهذه المساحة.');
            }

            $invoice = SalesInvoice::find($invoiceId);
            if (! $invoice || $invoice->status !== 'posted') {
                return $this->skipped('not_posted', 'الفاتورة غير مرحّلة.');
            }
            if (in_array($invoice->zatca_status, ['reported', 'cleared'], true)) {
                return $this->skipped('already_accepted', null, $invoice->zatca_status);
            }
            if ($setting->excludes($invoice)) {
                return $this->outOfScope();
            }

            $this->markQueued($invoice);

            return $this->process($invoice, $setting, fn (SalesInvoice $fresh, WorkspaceZatcaSetting $locked, int $icv, string $pih) => $this->payloadBuilder
                ->buildInvoice($fresh->load(['lines.jewelryItem', 'lines.category', 'customer']), $locked, $icv, $pih));
        });
    }

    /** إشعار دائن (381) لمرتجع بيع مرحَّل. */
    public function submitReturn(int $returnId, int $workspaceId): array
    {
        return WorkspaceContext::run($workspaceId, function () use ($returnId, $workspaceId) {
            $setting = WorkspaceZatcaSetting::forWorkspace($workspaceId);
            if (! $setting || ! $setting->canSubmit()) {
                return $this->skipped('not_enabled', 'ربط زاتكا غير مفعّل لهذه المساحة.');
            }

            $return = SalesReturn::find($returnId);
            if (! $return || $return->status !== 'posted') {
                return $this->skipped('not_posted', 'المرتجع غير مرحّل.');
            }
            if (in_array($return->zatca_status, ['reported', 'cleared'], true)) {
                return $this->skipped('already_accepted', null, $return->zatca_status);
            }
            if ($setting->excludes($return)) {
                return $this->outOfScope();
            }

            $this->markQueued($return);

            return $this->process($return, $setting, fn (SalesReturn $fresh, WorkspaceZatcaSetting $locked, int $icv, string $pih) => $this->payloadBuilder
                ->buildCreditNote($fresh->load(['salesInvoice.customer', 'lines.salesInvoiceLine.jewelryItem', 'lines.salesInvoiceLine.category']), $locked, $icv, $pih));
        });
    }

    /** يعطي المستند UUID وحالة pending فور الترحيل ليظهر في التقرير قبل أن ينتهي عامل الطوابير. */
    public function markQueued(SalesInvoice|SalesReturn $doc): void
    {
        $updates = [];
        if (! $doc->zatca_uuid) {
            $updates['zatca_uuid'] = Str::uuid()->toString();
        }
        if (! filled($doc->zatca_status)) {
            $updates['zatca_status'] = 'pending';
        }
        if ($updates) {
            $doc->forceFill($updates)->save();
        }
    }

    // ── التدفق الأساسي ────────────────────────────────────────────────────────

    private function process(SalesInvoice|SalesReturn $doc, WorkspaceZatcaSetting $setting, \Closure $buildPayload): array
    {
        try {
            return DB::transaction(function () use ($doc, $setting, $buildPayload) {
                $locked = WorkspaceZatcaSetting::withoutGlobalScopes()->lockForUpdate()->find($setting->id);

                // إعادة قراءة المستند تحت القفل: محاولة متزامنة قد تكون قبلته للتو فلا يُرسل مرتين.
                $fresh = $doc::query()->lockForUpdate()->find($doc->id);
                if (in_array($fresh->zatca_status, ['reported', 'cleared'], true)) {
                    return $this->skipped('already_accepted', null, $fresh->zatca_status);
                }
                $isB2B = $fresh instanceof SalesInvoice
                    ? ZatcaPayloadBuilder::isB2B($fresh->loadMissing('customer'))
                    : ZatcaPayloadBuilder::isB2B($fresh->loadMissing('salesInvoice.customer')->salesInvoice);

                // رقم المشتري الضريبي غير الصالح يُرفض عند زاتكا؛ نوقف المستند برسالة واضحة قبل الإرسال دون استهلاك ICV،
                // ويُعاد إرساله من التقرير بعد تصحيح الرقم عند العميل.
                if ($isB2B) {
                    $invoiceForBuyer = $fresh instanceof SalesInvoice ? $fresh : $fresh->salesInvoice;
                    $buyerTax = ZatcaPayloadBuilder::buyer($invoiceForBuyer)['tax'];
                    if (! ZatcaPayloadBuilder::validBuyerTax($buyerTax)) {
                        $fresh->forceFill([
                            'zatca_status' => 'rejected',
                            'zatca_response' => json_encode(['error' => 'الرقم الضريبي للمشتري ('.$buyerTax.') غير صالح: يجب أن يكون 15 رقمًا يبدأ وينتهي بالرقم 3. صحّحه في بيانات العميل ثم أعد الإرسال من تقرير زاتكا.'], JSON_UNESCAPED_UNICODE),
                        ])->save();

                        return ['skipped' => false, 'status' => 'rejected', 'warnings' => []];
                    }
                }

                $icv = (int) $locked->icv_counter + 1;
                $pih = $locked->pih ?: ZatcaOnboardingService::INITIAL_PIH;

                $data = $buildPayload($fresh, $locked, $icv, $pih);
                $xml = GeneratorInvoice::invoice((new InvoiceMapper)->mapToInvoice($data))->getXml();

                $cred = ZatcaClient::credentials($locked);
                $signer = InvoiceSigner::signInvoice($xml, new Certificate($cred['cert'], $cred['key'], $cred['secret']));

                $api = ZatcaClient::for($locked);
                $result = $isB2B
                    ? $api->submitClearanceInvoice($cred['cert'], $cred['secret'], $signer->getInvoice(), $signer->getHash(), $fresh->zatca_uuid)
                    : $api->submitReportingInvoice($cred['cert'], $cred['secret'], $signer->getInvoice(), $signer->getHash(), $fresh->zatca_uuid);

                $apiStatus = ($isB2B ? $result->getClearanceStatus() : $result->getReportingStatus()) ?? 'UNKNOWN';
                $status = $this->resolveStatus($apiStatus, $isB2B);
                $warnings = $result->getWarningMessages() ?? [];

                $clearedXml = $isB2B && method_exists($result, 'getDecodedClearedInvoice')
                    ? $result->getDecodedClearedInvoice()
                    : null;

                $fresh->forceFill([
                    'zatca_icv' => $icv,
                    'zatca_status' => $status,
                    'zatca_invoice_hash' => $signer->getHash(),
                    'zatca_qr' => $signer->getQRCode(),
                    'zatca_cleared_xml' => $clearedXml,
                    'zatca_submitted_at' => now(),
                    'zatca_response' => json_encode([
                        'status' => $apiStatus,
                        'warnings' => $warnings,
                        'errors' => $result->getErrorMessages() ?? [],
                    ], JSON_UNESCAPED_UNICODE),
                ])->save();

                // السلسلة تتقدّم بعد القبول فقط.
                if (in_array($status, ['reported', 'cleared'], true)) {
                    $locked->forceFill(['icv_counter' => $icv, 'pih' => $signer->getHash()])->save();
                }

                return ['skipped' => false, 'status' => $status, 'warnings' => $warnings];
            });
        } catch (\Throwable $e) {
            // تراجعت المعاملة: ICV/PIH كما كانا، وإعادة المحاولة تأخذ ICV نفسه.
            return $this->handleFailure($doc, $e);
        }
    }

    /** يحفظ الفشل على المستند خارج المعاملة المتراجعة دون أن يكسر مسار الترحيل. */
    private function handleFailure(SalesInvoice|SalesReturn $doc, \Throwable $e): array
    {
        $status = 'pending';
        $response = ['error' => $e->getMessage()];

        // رفض زاتكا (4xx بأخطاء تحقق) يختلف عن فشل الاتصال/المصادقة (يبقى pending لإعادة المحاولة).
        if ($e instanceof ZatcaApiException) {
            $context = $e->getContext();
            $httpCode = (int) ($context['statusCode'] ?? 0);
            $body = $context['response'] ?? [];

            if ($httpCode >= 400 && $httpCode < 500 && $httpCode !== 401) {
                $status = 'rejected';
            }

            $response['errors'] = $body['validationResults']['errorMessages'] ?? [];
            $response['warnings'] = $body['validationResults']['warningMessages'] ?? [];
            $response['httpCode'] = $httpCode;
        }

        Log::error('ZATCA submission failed', ['doc' => class_basename($doc).'#'.$doc->id, 'status' => $status, 'error' => $e->getMessage()]);

        $doc::query()->whereKey($doc->id)->update([
            'zatca_status' => $status,
            'zatca_response' => json_encode($response, JSON_UNESCAPED_UNICODE),
        ]);

        return ['skipped' => false, 'status' => $status, 'warnings' => [], 'error' => $e->getMessage()];
    }

    // ── مساعدات ───────────────────────────────────────────────────────────────

    private function skipped(string $reason, ?string $message = null, ?string $status = null): array
    {
        return ['skipped' => true, 'status' => $status, 'warnings' => [], 'reason' => $reason] + ($message ? ['message' => $message] : []);
    }

    private function outOfScope(): array
    {
        return $this->skipped('out_of_scope', 'خارج نطاق زاتكا (منقولة): تاريخ المستند قبل تاريخ بدء الإرسال لزاتكا.');
    }

    private function resolveStatus(string $apiStatus, bool $isB2B): string
    {
        return match (strtoupper($apiStatus)) {
            'REPORTED' => 'reported',
            'CLEARED' => 'cleared',
            'NOT_REPORTED', 'NOT_CLEARED' => 'rejected',
            default => $isB2B ? 'cleared' : 'reported',
        };
    }
}
