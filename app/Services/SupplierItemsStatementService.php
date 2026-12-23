<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\PurchaseInvoice;
use Illuminate\Support\Collection;

/**
 * «كشف قطع المورد» (القطع المسجّلة تحت اسم المورد): كل قطعة ارتبطت بالمورد عبر مستند مُرحَّل —
 * فاتورة شراء منه أو سند عرض (قطعة أمانة منه) — مع حالة القطعة الحالية وحالة صرف مستحقاتها.
 *
 * الحالة الحالية للقطعة: available (متوفرة/بمعرض)، reserved (محجوزة)، returned (مُرجعة)، sold (مباعة)، other (تالفة/مفقودة).
 */
class SupplierItemsStatementService
{
    public const STATUS_LABELS = [
        'available' => 'متوفرة',
        'reserved' => 'محجوزة',
        'returned' => 'مُرجعة',
        'sold' => 'مباعة',
        'other' => 'أخرى',
    ];

    private const ITEM_STATUS_MAP = [
        'in_stock' => 'available',
        'in_exhibition' => 'available',
        'reserved' => 'reserved',
        'store_reserved' => 'reserved',
        'returned' => 'returned',
        'purchase_return' => 'returned',
        'sold' => 'sold',
    ];

    /**
     * كل صفوف (قطعة × مستند) للعملاء المطلوبين بعد فلاتر الفترة ونوع المستند، مجمّعة بمعرّف المورد.
     *
     * @param  array<int>|null  $supplierIds  null = كل الموردين
     * @return Collection<int, Collection<int, array>>
     */
    public function rowsBySupplier(?array $supplierIds, ?string $from, ?string $to, string $docType = 'all'): Collection
    {
        $rows = collect();

        if (in_array($docType, ['all', 'purchase'], true)) {
            PurchaseInvoice::query()
                ->where('status', 'posted')
                ->whereNotNull('supplier_id')
                ->when($supplierIds !== null, fn ($q) => $q->whereIn('supplier_id', $supplierIds))
                ->when($from, fn ($q) => $q->whereDate('posted_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('posted_at', '<=', $to))
                ->with(['lines.jewelryItem.images'])
                ->get()
                ->each(function (PurchaseInvoice $invoice) use ($rows) {
                    foreach ($invoice->lines as $line) {
                        if ($line->jewelryItem) {
                            $rows->push($this->row((int) $invoice->supplier_id, 'purchase', 'فاتورة شراء', $invoice->invoice_no, $invoice->posted_at, $line->jewelryItem, true));
                        }
                    }
                });
        }

        if (in_array($docType, ['all', 'offer'], true)) {
            OfferVoucher::query()
                ->where('status', 'posted')
                ->where('party_type', 'supplier')
                ->whereNotNull('supplier_id')
                ->when($supplierIds !== null, fn ($q) => $q->whereIn('supplier_id', $supplierIds))
                ->when($from, fn ($q) => $q->whereDate('posted_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('posted_at', '<=', $to))
                ->with(['lines.jewelryItem.images'])
                ->get()
                ->each(function (OfferVoucher $voucher) use ($rows) {
                    foreach ($voucher->lines as $line) {
                        if ($line->jewelryItem) {
                            $rows->push($this->row((int) $voucher->supplier_id, 'offer', 'سند عرض', $voucher->voucher_no, $voucher->posted_at, $line->jewelryItem, true));
                        }
                    }
                });
        }

        return $rows->groupBy('supplier_id');
    }

    /**
     * ملخص قطع مورد واحد (قطع فريدة لا صفوف): قبل تصفية حالة القطعة والسداد، كي تبقى البطاقات ثابتة مهما كانت التصفية.
     */
    public function summary(Collection $supplierRows): array
    {
        $summary = [
            'total_count' => 0, 'total_cost' => 0.0,
            'count_available' => 0, 'cost_available' => 0.0,
            'count_reserved' => 0, 'cost_reserved' => 0.0,
            'count_returned' => 0, 'cost_returned' => 0.0,
            'count_sold' => 0, 'cost_sold' => 0.0,
            'count_paid_out' => 0, 'cost_paid_out' => 0.0,
            'count_sold_unpaid' => 0, 'cost_sold_unpaid' => 0.0,
        ];

        foreach ($supplierRows->groupBy('item_id') as $itemRows) {
            $first = $itemRows->first();
            $status = $first['current_status'];
            $cost = (float) $first['cost'];
            $isOrigin = $itemRows->contains('is_origin', true);

            $summary['total_count']++;
            $summary['total_cost'] += $cost;
            if (isset(self::STATUS_LABELS[$status]) && $status !== 'other') {
                $summary['count_'.$status]++;
                $summary['cost_'.$status] += $cost;
            }
            if ($isOrigin && $first['payout_status'] === 'paid') {
                $summary['count_paid_out']++;
                $summary['cost_paid_out'] += $cost;
            }
            if ($isOrigin && $status === 'sold' && $first['payout_status'] !== 'paid') {
                $summary['count_sold_unpaid']++;
                $summary['cost_sold_unpaid'] += $cost;
            }
        }

        return array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $summary);
    }

    /**
     * تطبيق تصفية حالة القطعة والسداد على صفوف مورد واحد. الافتراضي (all) يُخفي المُرجعة كما في جواهر.
     */
    public function filter(Collection $supplierRows, string $itemStatus = 'all', string $paymentStatus = 'all'): Collection
    {
        $rows = match ($itemStatus) {
            'available', 'reserved', 'returned', 'sold' => $supplierRows->where('current_status', $itemStatus),
            default => $supplierRows->reject(fn ($r) => $r['current_status'] === 'returned'),
        };

        $rows = match ($paymentStatus) {
            'paid' => $rows->filter(fn ($r) => $r['is_origin'] && $r['payout_status'] === 'paid'),
            'unpaid' => $rows->filter(fn ($r) => $r['is_origin'] && $r['current_status'] === 'sold' && $r['payout_status'] !== 'paid'),
            default => $rows,
        };

        return $rows->sortBy('date')->values();
    }

    /** الموردون المعروضون: المحددون بالاسم، أو كل موردي مساحة العمل. */
    public function suppliers(?array $supplierIds): Collection
    {
        return Supplier::query()
            ->when($supplierIds !== null, fn ($q) => $q->whereIn('id', $supplierIds))
            ->orderBy('name')
            ->get();
    }

    private function row(int $supplierId, string $docKey, string $docLabel, ?string $docNo, $date, JewelryItem $item, bool $isOrigin): array
    {
        $status = self::ITEM_STATUS_MAP[$item->status] ?? 'other';

        return [
            'supplier_id' => $supplierId,
            'item_id' => $item->id,
            'date' => $date?->format('Y-m-d'),
            'doc_type_key' => $docKey,
            'doc_type' => $docLabel,
            'doc_no' => $docNo,
            'item_code' => $item->item_code,
            'item_name' => $item->name,
            'karat' => $item->karat,
            'weight_g' => (float) $item->weight_g,
            'cost' => (float) $item->cost,
            'current_status' => $status,
            'status_label' => self::STATUS_LABELS[$status],
            'payout_status' => $item->payout_status,
            'is_origin' => $isOrigin,
            'image' => $item->images->first()?->path,
        ];
    }
}
