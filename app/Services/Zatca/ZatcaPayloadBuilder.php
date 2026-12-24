<?php

namespace App\Services\Zatca;

use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\WorkspaceZatcaSetting;
use Illuminate\Support\Carbon;

/**
 * يحوّل فاتورة البيع/مرتجعها إلى مصفوفة InvoiceMapper (UBL 2.1 عبر مكتبة saleh7).
 *
 *  - عميل بلا رقم ضريبي (نقدي أو مسجّل)  → فاتورة مبسطة 388 / Reporting
 *  - عميل برقم ضريبي                      → فاتورة قياسية 380 / Clearance
 *  - مرتجع البيع                           → إشعار دائن 381 مع BillingReference للفاتورة الأصلية
 *
 * مصدر الأرقام: أسطر الفاتورة (line_total / line_tax / tax_mode) كما تُخزَّن في العالمية:
 * line_total شامل الضريبة في وضع inclusive وصافٍ في غيره، والسطر قد يحمل وضعه الخاص (مساحات «وزن»: عيار 24 بلا ضريبة).
 * سطر المرتجع لا يحمل مبالغ؛ تؤخذ من سطر الفاتورة الأصلي، وسطر الوزن الجزئي يُنسَب بوزنه المرتجع.
 * القطعة المستعملة (ضريبة هامش): يُفصل سطران — التكلفة بفئة O (خارج النطاق) والهامش بفئة S ونسبة 15% — وإلا
 * أُرسلت نسبة هامشية (مثل 0.79%) فرفضها زاتكا (BR-KSA-84).
 */
class ZatcaPayloadBuilder
{
    /** بيانات البائع: من إعدادات زاتكا للمساحة، وعند غيابها من الإعدادات العامة (Setting). */
    public static function supplierFor(WorkspaceZatcaSetting $z): array
    {
        $general = static::generalSetting($z->workspace_id);

        $name = $z->org_name_ar ?: ($general?->company_name ?: $z->org_name_en ?: $general?->company_name_en);
        $cr = $z->commercial_register ?: $general?->commercial_register;

        return [
            'registrationName' => static::sanitize((string) $name) ?: 'Company',
            'taxId' => $z->vat_number ?: $general?->tax_number,
            'identificationId' => preg_replace('/\D/', '', (string) $cr) ?: '1010010000',
            'identificationType' => 'CRN',
            'address' => [
                'street' => static::sanitize((string) $z->address_street) ?: 'Main St',
                'buildingNumber' => $z->address_building_no ?: '1234',
                'subdivision' => static::sanitize((string) $z->address_district) ?: 'District',
                'city' => static::sanitize((string) $z->address_city) ?: 'Riyadh',
                'postalZone' => $z->address_postal_code ?: '12345',
                'country' => 'SA',
            ],
        ];
    }

    private static function generalSetting(int $workspaceId): ?Setting
    {
        return Setting::withoutGlobalScopes()->where('workspace_id', $workspaceId)->first();
    }

    /** هل المستند قياسي (B2B)؟ أي أن للمشتري رقمًا ضريبيًا. */
    public static function isB2B(SalesInvoice $invoice): bool
    {
        return filled(static::buyer($invoice)['tax']);
    }

    /** رقم المشتري الضريبي صالح عند زاتكا: 15 رقمًا يبدأ وينتهي بـ 3 (BR-KSA-44). */
    public static function validBuyerTax(?string $tax): bool
    {
        return $tax !== null && preg_match('/^3\d{13}3$/', $tax) === 1;
    }

    /** @return array{name: ?string, tax: ?string, address: ?string} */
    public static function buyer(SalesInvoice $invoice): array
    {
        if ($invoice->customer) {
            return [
                'name' => $invoice->customer->name,
                'tax' => static::digits($invoice->customer->tax_number),
                'address' => $invoice->customer->address,
            ];
        }

        return [
            'name' => $invoice->walk_in_name,
            'tax' => $invoice->walk_in_has_tax_number ? static::digits($invoice->walk_in_tax_number) : null,
            'address' => $invoice->walk_in_national_address,
        ];
    }

    public function buildInvoice(SalesInvoice $invoice, WorkspaceZatcaSetting $setting, int $icv, string $pih): array
    {
        $rows = $this->invoiceRows($invoice);

        return $this->assemble(
            $invoice, $setting, $icv, $pih, $rows,
            docNo: $invoice->invoice_no ?? (string) $invoice->id,
            uuid: $invoice->zatca_uuid,
            type: 'invoice',
            issuedAt: $invoice->posted_at ?? $invoice->created_at ?? now(),
            headerTax: (float) $invoice->tax,
            billingRef: null,
        );
    }

    public function buildCreditNote(SalesReturn $return, WorkspaceZatcaSetting $setting, int $icv, string $pih): array
    {
        $invoice = $return->salesInvoice;

        return $this->assemble(
            $invoice, $setting, $icv, $pih, $this->returnRows($return),
            docNo: $return->return_no ?? (string) $return->id,
            uuid: $return->zatca_uuid,
            type: 'credit',
            issuedAt: $return->posted_at ?? $return->created_at ?? now(),
            headerTax: null,
            billingRef: $invoice->invoice_no,
        );
    }

    // ── التجميع ───────────────────────────────────────────────────────────────

    private function assemble(SalesInvoice $invoice, WorkspaceZatcaSetting $setting, int $icv, string $pih, array $rows, string $docNo, ?string $uuid, string $type, $issuedAt, ?float $headerTax, ?string $billingRef): array
    {
        $buyer = static::buyer($invoice);
        $isB2B = filled($buyer['tax']);
        $at = Carbon::parse($issuedAt)->timezone('Asia/Riyadh');

        $lines = $this->toZatcaLines($this->reconcileTax($rows, $headerTax));
        $subTotals = $this->groupTaxSubTotals($lines);

        $lineSum = round(array_sum(array_column($lines, 'lineExtensionAmount')), 2);
        $taxAmount = round(array_sum(array_map(fn ($l) => $l['taxTotal']['taxAmount'], $lines)), 2);
        $inclusive = round($lineSum + $taxAmount, 2);

        $paymentMeans = ['code' => '10'];
        if ($type === 'credit') {
            // سبب الإشعار الدائن — إلزامي لأنواع credit/debit
            $paymentMeans['note'] = 'CANCELLATION_OR_TERMINATION';
        }

        $data = [
            'uuid' => $uuid,
            'id' => $docNo,
            'issueDate' => $at->format('Y-m-d'),
            'issueTime' => $at->format('H:i:s'),
            'currencyCode' => 'SAR',
            'taxCurrencyCode' => 'SAR',
            'invoiceType' => [
                'invoice' => $isB2B ? 'standard' : 'simplified',
                'type' => $type,
                'isThirdParty' => false,
                'isNominal' => false,
                'isExport' => false,
                'isSummary' => false,
                'isSelfBilled' => false,
            ],
            'additionalDocuments' => [
                ['id' => 'ICV', 'uuid' => (string) $icv],
                ['id' => 'PIH', 'attachment' => ['content' => $pih]],
            ],
            'supplier' => static::supplierFor($setting),
            'paymentMeans' => $paymentMeans,
            'taxTotal' => ['taxAmount' => $taxAmount, 'subTotals' => $subTotals],
            'legalMonetaryTotal' => [
                'lineExtensionAmount' => $lineSum,
                'taxExclusiveAmount' => $lineSum,
                'taxInclusiveAmount' => $inclusive,
                'prepaidAmount' => 0,
                'payableAmount' => $inclusive,
                'allowanceTotalAmount' => 0,
            ],
            'invoiceLines' => $lines,
        ];

        if (filled($billingRef)) {
            $data['billingReferences'] = [['id' => $billingRef]];
        }

        if ($isB2B) {
            $data['customer'] = $this->buildCustomer($buyer['name'], $buyer['tax'], $buyer['address']);
            $data['delivery'] = ['actualDeliveryDate' => $at->format('Y-m-d')];
        }

        return $data;
    }

    private function buildCustomer(?string $name, ?string $taxNumber, ?string $address): array
    {
        return [
            'registrationName' => $this->sanitize((string) $name) ?: 'Customer',
            'taxId' => trim((string) $taxNumber),
            'address' => [
                'street' => $this->sanitize((string) $address) ?: 'NA',
                'buildingNumber' => '0000',
                'subdivision' => 'District',
                'city' => 'Riyadh',
                'postalZone' => '00000',
                'country' => 'SA',
            ],
        ];
    }

    // ── الأسطر ────────────────────────────────────────────────────────────────

    /** @return array<int, array{name: string, qty: float, net: float, tax: float, used: bool}> */
    private function invoiceRows(SalesInvoice $invoice): array
    {
        return $invoice->lines->values()->map(fn ($line) => [
            'name' => $this->lineName($line),
            'qty' => $line->line_type === 'weight_pool' ? 1.0 : max(1.0, (float) $line->qty),
            'net' => round($line->netAmount($invoice->tax_mode), 2),
            'tax' => round((float) $line->line_tax, 2),
            'used' => $line->line_type !== 'weight_pool' && $line->item_condition === 'used',
            'qualifying_metal' => $this->isQualifyingMetal($line),
        ])->all();
    }

    /** @return array<int, array{name: string, qty: float, net: float, tax: float, used: bool}> */
    private function returnRows(SalesReturn $return): array
    {
        $invoice = $return->salesInvoice;

        return $return->lines->values()->map(function ($rline) use ($invoice) {
            $origin = $rline->salesInvoiceLine;
            $isWeight = $rline->line_type === 'weight_pool';
            // سطر الوزن مرتجع جزئي بنسبة الوزن؛ القطعة المفردة تُرجَع كاملة دائمًا.
            $ratio = $isWeight && (float) $origin->weight_g > 0
                ? min(1.0, (float) $rline->weight_g_returned / (float) $origin->weight_g)
                : 1.0;

            return [
                'name' => $this->lineName($origin),
                'qty' => $isWeight ? 1.0 : max(1.0, (float) $origin->qty),
                'net' => round($origin->netAmount($invoice->tax_mode) * $ratio, 2),
                'tax' => round((float) $origin->line_tax * $ratio, 2),
                'used' => ! $isWeight && $origin->item_condition === 'used',
                'qualifying_metal' => $this->isQualifyingMetal($origin),
            ];
        })->all();
    }

    /** ذهب استثماري (عيار 24، نقاء ≥ 99%) بالوزن: توريده بنسبة صفر وتُرسل الفئة Z برمز VATEX-SA-36 (معادن مؤهلة). */
    private function isQualifyingMetal($line): bool
    {
        return $line->line_type === 'weight_pool' && (int) ($line->category?->karat ?? 0) >= 24;
    }

    private function lineName($line): string
    {
        $name = $line->description
            ?: ($line->line_type === 'weight_pool'
                ? ($line->category?->name ? $line->category->name.' - '.rtrim(rtrim(number_format((float) $line->weight_g, 3, '.', ''), '0'), '.').' g' : 'Gold')
                : ($line->jewelryItem?->name ?: $line->jewelryItem?->item_code));

        return $this->sanitize((string) $name) ?: 'Item';
    }

    /**
     * ضرائب الأسطر المخزّنة تُعتمد إن طابق مجموعها ضريبة الرأس؛ وإلا (صفوف قديمة بلا line_tax) تُوزَّع ضريبة الرأس
     * بالتناسب مع المبالغ. المرتجع بلا رأس مخزَّن فيعتمد ضرائب الأسطر كما هي.
     */
    private function reconcileTax(array $rows, ?float $headerTax): array
    {
        if ($headerTax === null || $rows === []) {
            return $rows;
        }

        $headerTax = round($headerTax, 2);
        $stored = array_sum(array_column($rows, 'tax'));

        if (abs($stored - $headerTax) <= 0.05) {
            return $rows;
        }

        $nets = array_column($rows, 'net');
        $base = array_sum($nets);
        if ($base <= 0 || $headerTax == 0.0) {
            return array_map(fn ($r) => ['tax' => 0.0] + $r, $rows);
        }

        $shares = array_map(fn ($n) => round($headerTax * $n / $base, 2), $nets);
        $shares[count($shares) - 1] = round($shares[count($shares) - 1] + ($headerTax - array_sum($shares)), 2);

        foreach ($rows as $i => &$row) {
            $row['tax'] = $shares[$i];
        }

        return $rows;
    }

    private function toZatcaLines(array $rows): array
    {
        $lines = [];

        foreach ($rows as $row) {
            $net = $row['net'];
            $tax = $row['tax'];

            if ($row['used'] && $tax > 0) {
                // ضريبة هامش: الهامش الخاضع (الضريبة ÷ 15%) بفئة S، والباقي (تكلفة القطعة) خارج النطاق O.
                $margin = min($net, round($tax / 0.15, 2));
                $cost = round($net - $margin, 2);

                if ($cost > 0) {
                    $lines[] = $this->makeLine(count($lines) + 1, $cost, 0.0, 0.0, $row['name'].' - non-taxable cost', 'O');
                }
                if ($margin > 0) {
                    $lines[] = $this->makeLine(count($lines) + 1, $margin, $tax, 15.0, $row['name'].' - taxable margin', 'S');
                }

                continue;
            }

            $qty = $row['qty'];
            $lines[] = $this->makeLine(
                count($lines) + 1,
                $net,
                $tax,
                $this->effectivePercent($net, $tax),
                $row['name'],
                $tax > 0 ? 'S' : (($row['qualifying_metal'] ?? false) ? 'Z' : 'O'),
                $qty,
                $qty > 0 ? round($net / $qty, 2) : $net
            );
        }

        return $lines;
    }

    private function makeLine(int $id, float $net, float $tax, float $percent, string $name, string $category, float $qty = 1.0, ?float $unit = null): array
    {
        $unit ??= $qty > 0 ? round($net / $qty, 2) : $net;

        $taxCategory = ['id' => $category, 'percent' => $percent, 'taxScheme' => ['id' => 'VAT']];

        if ($category === 'Z') {
            $taxCategory['reasonCode'] = 'VATEX-SA-36';
            $taxCategory['reason'] = 'Qualifying metals';
        }

        if ($category === 'O') {
            $taxCategory['reasonCode'] = 'VATEX-SA-OOS';
            $taxCategory['reason'] = 'Outside scope of VAT';
        }

        return [
            'id' => $id,
            'unitCode' => 'PCE',
            'quantity' => $qty,
            'lineExtensionAmount' => $net,
            'item' => ['name' => $name ?: 'Item', 'classifiedTaxCategory' => [$taxCategory]],
            'price' => ['amount' => $unit, 'unitCode' => 'PCE'],
            'taxTotal' => ['taxAmount' => $tax, 'roundingAmount' => round($net + $tax, 2)],
        ];
    }

    /** إجمالي فرعي لكل (فئة، نسبة). */
    private function groupTaxSubTotals(array $lines): array
    {
        $groups = [];

        foreach ($lines as $line) {
            $category = $line['item']['classifiedTaxCategory'][0];
            $key = ($category['id'] ?? '').'|'.(string) $category['percent'];

            $groups[$key]['category'] = $category;
            $groups[$key]['taxableAmount'] = round(($groups[$key]['taxableAmount'] ?? 0) + $line['lineExtensionAmount'], 2);
            $groups[$key]['taxAmount'] = round(($groups[$key]['taxAmount'] ?? 0) + $line['taxTotal']['taxAmount'], 2);
        }

        return array_values(array_map(fn ($g) => [
            'taxableAmount' => $g['taxableAmount'],
            'taxAmount' => $g['taxAmount'],
            'taxCategory' => $g['category'],
        ], $groups));
    }

    /** نسبة الضريبة الفعلية للسطر، تُثبَّت على 15% عند القرب (تفادي 14.99/15.01). */
    private function effectivePercent(float $net, float $tax): float
    {
        if ($net <= 0) {
            return $tax > 0 ? 15.0 : 0.0;
        }

        $percent = round($tax / $net * 100, 2);

        return abs($percent - 15.0) <= 0.5 ? 15.0 : $percent;
    }

    private static function digits(?string $value): ?string
    {
        // أرقام عربية/فارسية (٠-٩ و۰-۹) تُحوَّل لأرقام لاتينية قبل التنظيف، وإلا اختفت وصار الرقم الضريبي فارغًا.
        $latin = strtr((string) $value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $digits = preg_replace('/\D/', '', $latin);

        return $digits === '' ? null : $digits;
    }

    private static function sanitize(string $value): string
    {
        return trim(preg_replace('/[^\x20-\x7E\s\p{Arabic}]/u', '', $value) ?? '');
    }
}
