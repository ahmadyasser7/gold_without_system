<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use Illuminate\Support\Collection;

/**
 * «كشف قطع العميل» (القطع المسجّلة تحت اسم العميل): كل قطعة ارتبطت بالعميل عبر مستند مُرحَّل —
 * فاتورة شراء منه (قطعة اشتريناها من العميل)، سند عرض (قطعة أمانة عنده/منه)، أو فاتورة مبيعات له — مع حالة القطعة الحالية
 * وحالة صرف مستحقاتها. الصرف مفهوم لقطع الأمانة والشراء فقط (المُودِع هو من يستحق)، فقطعة بيعت للعميل لا تُحسب «مباعة غير مسددة».
 *
 * الحالة الحالية للقطعة: available (متوفرة/بمعرض)، reserved (محجوزة)، returned (مُرجعة)، sold (مباعة)، other (تالفة/مفقودة).
 */
class CustomerItemsStatementService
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
     * كل صفوف (قطعة × مستند) للعملاء المطلوبين بعد فلاتر الفترة ونوع المستند، مجمّعة بمعرّف العميل.
     *
     * @param  array<int>|null  $customerIds  null = كل العملاء
     * @return Collection<int, Collection<int, array>>
     */
    public function rowsByCustomer(?array $customerIds, ?string $from, ?string $to, string $docType = 'all'): Collection
    {
        $rows = collect();

        if (in_array($docType, ['all', 'purchase'], true)) {
            PurchaseInvoice::query()
                ->where('status', 'posted')
                ->whereNotNull('customer_id')
                ->when($customerIds !== null, fn ($q) => $q->whereIn('customer_id', $customerIds))
                ->when($from, fn ($q) => $q->whereDate('posted_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('posted_at', '<=', $to))
                ->with(['lines.jewelryItem.images'])
                ->get()
                ->each(function (PurchaseInvoice $invoice) use ($rows) {
                    foreach ($invoice->lines as $line) {
                        if ($line->jewelryItem) {
                            $rows->push($this->row((int) $invoice->customer_id, 'purchase', 'فاتورة شراء', $invoice->invoice_no, $invoice->posted_at, $line->jewelryItem, true));
                        }
                    }
                });
        }

        if (in_array($docType, ['all', 'offer'], true)) {
            OfferVoucher::query()
                ->where('status', 'posted')
                ->where('party_type', 'customer')
                ->whereNotNull('customer_id')
                ->when($customerIds !== null, fn ($q) => $q->whereIn('customer_id', $customerIds))
                ->when($from, fn ($q) => $q->whereDate('posted_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('posted_at', '<=', $to))
                ->with(['lines.jewelryItem.images'])
                ->get()
                ->each(function (OfferVoucher $voucher) use ($rows) {
                    foreach ($voucher->lines as $line) {
                        if ($line->jewelryItem) {
                            $rows->push($this->row((int) $voucher->customer_id, 'offer', 'سند عرض', $voucher->voucher_no, $voucher->posted_at, $line->jewelryItem, true));
                        }
                    }
                });
        }

        if (in_array($docType, ['all', 'sales'], true)) {
            SalesInvoice::query()
                ->where('status', 'posted')
                ->whereNotNull('customer_id')
                ->when($customerIds !== null, fn ($q) => $q->whereIn('customer_id', $customerIds))
                ->when($from, fn ($q) => $q->whereDate('posted_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('posted_at', '<=', $to))
                ->with(['lines' => fn ($q) => $q->whereNotNull('jewelry_item_id'), 'lines.jewelryItem.images'])
                ->get()
                ->each(function (SalesInvoice $invoice) use ($rows) {
                    /** @var SalesInvoiceLine $line */
                    foreach ($invoice->lines as $line) {
                        if ($line->jewelryItem) {
                            $rows->push($this->row((int) $invoice->customer_id, 'sales', 'فاتورة مبيعات', $invoice->invoice_no, $invoice->posted_at, $line->jewelryItem, false));
                        }
                    }
                });
        }

        return $rows->groupBy('customer_id');
    }

    /**
     * ملخص قطع عميل واحد (قطع فريدة لا صفوف): قبل تصفية حالة القطعة والسداد، كي تبقى البطاقات ثابتة مهما كانت التصفية.
     */
    public function summary(Collection $customerRows): array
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

        foreach ($customerRows->groupBy('item_id') as $itemRows) {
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
     * تطبيق تصفية حالة القطعة والسداد على صفوف عميل واحد. الافتراضي (all) يُخفي المُرجعة كما في جواهر.
     */
    public function filter(Collection $customerRows, string $itemStatus = 'all', string $paymentStatus = 'all'): Collection
    {
        $rows = match ($itemStatus) {
            'available', 'reserved', 'returned', 'sold' => $customerRows->where('current_status', $itemStatus),
            default => $customerRows->reject(fn ($r) => $r['current_status'] === 'returned'),
        };

        $rows = match ($paymentStatus) {
            'paid' => $rows->filter(fn ($r) => $r['is_origin'] && $r['payout_status'] === 'paid'),
            'unpaid' => $rows->filter(fn ($r) => $r['is_origin'] && $r['current_status'] === 'sold' && $r['payout_status'] !== 'paid'),
            default => $rows,
        };

        return $rows->sortBy('date')->values();
    }

    /** العملاء المعروضون: المحددون بالاسم، أو كل عملاء مساحة العمل. */
    public function customers(?array $customerIds): Collection
    {
        return Customer::query()
            ->when($customerIds !== null, fn ($q) => $q->whereIn('id', $customerIds))
            ->orderBy('name')
            ->get();
    }

    private function row(int $customerId, string $docKey, string $docLabel, ?string $docNo, $date, JewelryItem $item, bool $isOrigin): array
    {
        $status = self::ITEM_STATUS_MAP[$item->status] ?? 'other';

        return [
            'customer_id' => $customerId,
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
