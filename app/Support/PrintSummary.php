<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * ملخّص موحّد لأي مستند قابل للطباعة (فاتورة/سند/مرتجع) — يبنيه كل كنترولر بمنطقه
 * الخاص (مباشرة من حقوله، أو بجمع قيم الأسطر لو المستند مرتجع بدون إجمالي خاص به)،
 * حتى تقدر partials.print.document تتعامل مع كل الأنواع بشكل موحّد.
 */
class PrintSummary
{
    public function __construct(
        public readonly string $docNo,
        public readonly Carbon $docDate,
        public readonly string $status,
        public readonly string $partyName,
        public readonly float $subtotal,
        public readonly float $tax,
        public readonly float $total,
        public readonly ?string $notes = null,
        public readonly ?string $taxMode = null,
        public readonly ?string $paymentMethod = null,
        public readonly ?string $partyPhone = null,
        public readonly ?string $partyAddress = null,
        public readonly ?string $partyTaxNumber = null,
        public readonly ?string $partyCommercialRegister = null,
        public readonly ?string $sellerName = null,
        /** @var array<int, array{label: string, value: string}> */
        public readonly array $extraTotals = [],
        public readonly ?string $partyCode = null,
        /** true = مورد، false = عميل، null = غير محدد (يحدد تسمية رمز الطرف بالطباعة) */
        public readonly ?bool $partyIsSupplier = null,
        public readonly ?string $partyDocument = null,
    ) {}
}
