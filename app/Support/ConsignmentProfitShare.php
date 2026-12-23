<?php

namespace App\Support;

use App\Models\JewelryItem;
use App\Models\SalesInvoiceLine;

final class ConsignmentProfitShare
{
    public static function netSaleAmount(SalesInvoiceLine $line, string $taxMode): float
    {
        $saleAmount = (float) $line->line_total;
        if (($line->tax_mode ?? $taxMode) === 'inclusive') {
            $saleAmount -= (float) $line->line_tax;
        }

        return round($saleAmount, 2);
    }

    /**
     * @return array{cost: float, sale: float, profit: float, percent: ?float, share: float, total_due: float}
     */
    public static function calculate(JewelryItem $item, float $saleAmount): array
    {
        $voucherLine = $item->offerVoucherLine;
        $percent = $voucherLine?->profit_share_percent;
        $percent = $percent === null ? null : (float) $percent;
        $cost = round((float) $item->cost, 2);
        $sale = round($saleAmount, 2);
        $profit = round(max($sale - $cost, 0), 2);
        $share = $percent === null ? 0.0 : round($profit * $percent / 100, 2);
        $costDue = $voucherLine?->offerVoucher?->payment_timing === 'immediate' ? 0.0 : $cost;

        return [
            'cost' => $costDue,
            'sale' => $sale,
            'profit' => $profit,
            'percent' => $percent,
            'share' => $share,
            'total_due' => round($costDue + $share, 2),
        ];
    }
}
