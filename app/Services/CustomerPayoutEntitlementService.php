<?php

namespace App\Services;

use App\Models\JewelryItem;
use App\Models\SalesInvoiceLine;
use App\Support\ConsignmentProfitShare;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CustomerPayoutEntitlementService
{
    public function breakdowns(Collection $items): Collection
    {
        $saleLines = SalesInvoiceLine::query()
            ->whereIn('jewelry_item_id', $items->pluck('id'))
            ->whereHas('salesInvoice', fn ($query) => $query->where('status', 'posted'))
            ->with('salesInvoice:id,tax_mode')
            ->orderByDesc('id')
            ->get()
            ->unique('jewelry_item_id')
            ->keyBy('jewelry_item_id');

        return $items->mapWithKeys(function (JewelryItem $item) use ($saleLines) {
            $saleLine = $saleLines->get($item->id);
            $saleAmount = $saleLine
                ? ConsignmentProfitShare::netSaleAmount($saleLine, $saleLine->salesInvoice->tax_mode)
                : null;

            if ($saleAmount === null && $item->offerVoucherLine?->profit_share_percent !== null) {
                throw ValidationException::withMessages([
                    'lines' => 'تعذّر تحديد سعر البيع الفعلي للقطعة "'.$item->item_code.'"، لذلك لا يمكن حساب تقسيم الربح.',
                ]);
            }

            return [$item->id => ConsignmentProfitShare::calculate($item, (float) ($saleAmount ?? $item->sell_price))];
        });
    }
}
