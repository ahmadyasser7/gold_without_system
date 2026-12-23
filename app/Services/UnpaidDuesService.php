<?php

namespace App\Services;

use App\Models\CustomerPayoutPaymentAllocation;
use App\Models\JewelryItem;
use App\Models\SalesInvoiceLine;
use App\Support\ArabicSearch;
use Illuminate\Support\Collection;

/**
 * المصدر الوحيد لأرقام «القطع مستحقة الدفع» — تستهلكه صفحة القطع المستحقة (UnpaidItemController) وبحث القطع المستحقة
 * بشاشة سند الصرف (PaymentVoucherController::dueItems) وتخصيص السند (PaymentVoucherDueService)، فلا يختلف رقم بين شاشتين.
 *
 * صفوف المستحق نوعان (لا تتداخل، فالقطعة إما لها سطر سند عرض أو لا):
 *  - قطعة سند عرض: المستحق = تفكيك الاستحقاق (التكلفة + نصيب الربح) ما لم يكن لها سطر في سند صرف مُرحَّل،
 *    وعندها المستحق = مبلغ السطر ناقص ما وُزّع عليه من دفعات مرحّلة. القطعة التي سطرها الوحيد في سند مسودة تُستبعد كما كان.
 *  - قطعة قديمة مستوردة (عميل مباشر بلا سند عرض) لها سطر في سند صرف مُرحَّل: نفس المعادلة.
 */
class UnpaidDuesService
{
    public function __construct(private readonly CustomerPayoutEntitlementService $entitlements) {}

    /**
     * @param  array<int>|null  $allowedWarehouseIds  null = بلا تقييد مستودعات
     * @param  array<int>|null  $itemIds  حصر الصفوف بقطع محددة
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(?array $allowedWarehouseIds, ?string $partyType = null, ?int $partyId = null, ?array $itemIds = null): Collection
    {
        return $this->offerRows($allowedWarehouseIds, $partyType, $partyId, $itemIds)
            ->concat($this->legacyRows($allowedWarehouseIds, $partyType, $partyId, $itemIds))
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function offerRows(?array $allowedWarehouseIds, ?string $partyType, ?int $partyId, ?array $itemIds): Collection
    {
        $items = JewelryItem::query()
            ->whereIn('payout_status', ['unpaid', 'partial'])
            ->where('status', 'sold')
            ->when($allowedWarehouseIds !== null, fn ($query) => $query->whereIn('warehouse_id', $allowedWarehouseIds))
            ->when($itemIds !== null, fn ($query) => $query->whereIn('id', $itemIds))
            ->whereHas('offerVoucherLine.offerVoucher', function ($q) use ($partyType, $partyId) {
                if ($partyType === null) {
                    return;
                }
                $q->where('party_type', $partyType);
                $partyType === 'customer' ? $q->where('customer_id', $partyId) : $q->where('supplier_id', $partyId);
            })
            ->with([
                'category', 'offerVoucherLine.offerVoucher.customer', 'offerVoucherLine.offerVoucher.supplier',
                'customerPayoutLines.customerPayout',
            ])
            ->get()
            ->filter(fn ($item) => $item->offerVoucherLine?->offerVoucher);

        // سطر السند المُرحَّل (إن وُجد) لكل قطعة؛ القطعة التي لها سند غير ملغى كله مسودة تُستبعد، ومن لا سند لها تُحسب من تفكيك الاستحقاق.
        $lineOf = [];
        $fresh = collect();
        foreach ($items as $item) {
            $live = $item->customerPayoutLines->filter(fn ($line) => $line->customerPayout && $line->customerPayout->status !== 'canceled');
            $posted = $live->first(fn ($line) => $line->customerPayout->status === 'posted');
            if ($posted) {
                $lineOf[$item->id] = $posted;
            } elseif ($live->isEmpty()) {
                $fresh->push($item);
            }
        }
        $items = $items->filter(fn ($item) => isset($lineOf[$item->id]) || $fresh->contains('id', $item->id))->values();

        $breakdowns = $this->entitlements->breakdowns($fresh);
        $paid = $this->paidByLine(collect($lineOf)->pluck('id')->all());
        $saleLines = $this->saleLines($items->pluck('id'));

        return $items->map(function (JewelryItem $item) use ($lineOf, $breakdowns, $paid, $saleLines) {
            $voucher = $item->offerVoucherLine->offerVoucher;
            $line = $lineOf[$item->id] ?? null;
            $sale = $saleLines->get($item->id)?->salesInvoice;
            $partyType = $voucher->party_type;

            if ($line) {
                $due = round(max((float) $line->amount - (float) ($paid[$line->id] ?? 0), 0), 2);
                $share = (float) $line->profit_share_amount;
                $breakdown = null;
            } else {
                $breakdown = $breakdowns->get($item->id);
                $due = (float) $breakdown['total_due'];
                $share = (float) $breakdown['share'];
            }

            return $this->row($item, [
                'voucher' => $voucher,
                'payout' => $line?->customerPayout,
                'line' => $line,
                'breakdown' => $breakdown,
                'is_legacy' => false,
                'party_type' => $partyType,
                'party_id' => $partyType === 'customer' ? $voucher->customer_id : $voucher->supplier_id,
                'party_name' => (string) $voucher->partyName(),
                'due' => $due,
                'share' => $share,
            ], $sale, $voucher->voucher_no);
        })->filter(fn ($row) => $row['line'] === null || $row['due'] > 0.009)->values();
    }

    /**
     * قطع قديمة مرتبطة بالعميل مباشرة (بدون سند عرض) وعلى سند صرفها مبلغ متبقٍ.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function legacyRows(?array $allowedWarehouseIds, ?string $partyType, ?int $partyId, ?array $itemIds): Collection
    {
        if ($partyType === 'supplier') {
            return collect();
        }

        $items = JewelryItem::query()
            ->whereIn('payout_status', ['unpaid', 'partial'])
            ->where('status', 'sold')
            ->whereNotNull('customer_id')
            ->whereDoesntHave('offerVoucherLine')
            ->when($partyId !== null, fn ($query) => $query->where('customer_id', $partyId))
            ->when($allowedWarehouseIds !== null, fn ($query) => $query->whereIn('warehouse_id', $allowedWarehouseIds))
            ->when($itemIds !== null, fn ($query) => $query->whereIn('id', $itemIds))
            ->with(['category', 'customer', 'customerPayoutLines' => fn ($q) => $q->whereHas('customerPayout', fn ($p) => $p->where('status', 'posted')), 'customerPayoutLines.customerPayout'])
            ->get()
            ->filter(fn (JewelryItem $item) => $item->customer && $item->customerPayoutLines->isNotEmpty());

        $paid = $this->paidByLine($items->flatMap(fn ($item) => $item->customerPayoutLines->pluck('id'))->all());
        $saleLines = $this->saleLines($items->pluck('id'));

        return $items->map(function (JewelryItem $item) use ($paid, $saleLines) {
            $line = $item->customerPayoutLines->first();
            $customer = $item->customer;

            return $this->row($item, [
                'voucher' => null,
                'payout' => $line->customerPayout,
                'line' => $line,
                'breakdown' => null,
                'is_legacy' => true,
                'party_type' => 'customer',
                'party_id' => $customer->id,
                'party_name' => (string) $customer->name,
                'due' => round(max((float) $line->amount - (float) ($paid[$line->id] ?? 0), 0), 2),
                'share' => 0.0,
            ], $saleLines->get($item->id)?->salesInvoice, null);
        })->filter(fn ($row) => $row['due'] > 0.009)->values();
    }

    /**
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    private function row(JewelryItem $item, array $base, $sale, ?string $voucherNo): array
    {
        $row = $base + [
            'item' => $item,
            'category_id' => $item->category_id,
            'category' => $item->category?->name,
            'payout_status' => $item->payout_status,
            'sold_at' => $sale?->posted_at?->format('Y-m-d'),
            'sale_no' => $sale?->invoice_no,
        ];

        $row['haystack'] = ArabicSearch::normalize(implode(' ', array_filter([
            $row['party_name'], $row['party_type'] === 'customer' ? 'عميل' : 'مورد', $item->item_code, $item->name, $row['category'],
            $item->extra_number, $item->model_number, $item->karat, $voucherNo, $row['payout']?->payout_no, $row['sale_no'],
            number_format($row['due'], 2, '.', ''),
        ], fn ($v) => $v !== null && $v !== '')));

        return $row;
    }

    /** @param  array<int>  $lineIds */
    private function paidByLine(array $lineIds): Collection
    {
        if ($lineIds === []) {
            return collect();
        }

        return CustomerPayoutPaymentAllocation::query()
            ->whereIn('customer_payout_line_id', $lineIds)
            ->whereHas('payment', fn ($q) => $q->where('status', 'posted'))
            ->selectRaw('customer_payout_line_id, SUM(amount) as paid')
            ->groupBy('customer_payout_line_id')
            ->pluck('paid', 'customer_payout_line_id');
    }

    /** آخر فاتورة بيع مُرحَّلة لكل قطعة: تاريخ ورقم البيع (للعرض والفلترة). */
    private function saleLines(Collection $itemIds): Collection
    {
        if ($itemIds->isEmpty()) {
            return collect();
        }

        return SalesInvoiceLine::query()
            ->whereIn('jewelry_item_id', $itemIds)
            ->whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted'))
            ->with('salesInvoice:id,invoice_no,posted_at')
            ->orderByDesc('id')
            ->get()
            ->unique('jewelry_item_id')
            ->keyBy('jewelry_item_id');
    }
}
