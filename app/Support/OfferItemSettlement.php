<?php

namespace App\Support;

use App\Models\JewelryItem;

final class OfferItemSettlement
{
    /**
     * @return array{total_due: float, paid: float, remaining: float, status: string, status_label: string}
     */
    public static function calculate(float $cost, float $profitShare, float $upfrontPaid, float $installmentPaid): array
    {
        $totalDue = round(max($cost, 0) + max($profitShare, 0), 2);
        $paid = round(min(max($upfrontPaid, 0) + max($installmentPaid, 0), $totalDue), 2);
        $remaining = round(max($totalDue - $paid, 0), 2);
        $status = self::status($paid, $remaining);

        return [
            'total_due' => $totalDue,
            'paid' => $paid,
            'remaining' => $remaining,
            'status' => $status,
            'status_label' => JewelryItem::PAYOUT_STATUS_LABELS[$status],
        ];
    }

    public static function status(float $paid, float $remaining): string
    {
        if ($remaining <= 0.009) {
            return 'paid';
        }

        return $paid > 0.001 ? 'partial' : 'unpaid';
    }
}
