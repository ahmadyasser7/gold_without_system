<?php

namespace App\Support;

final class CustomerPayoutAllocation
{
    /**
     * @return array{cost: float, profit_share: float, total: float}
     */
    public static function calculate(
        float $availablePayment,
        float $lineRemaining,
        float $costRemaining,
        float $profitShareRemaining,
    ): array {
        $availablePayment = round(max($availablePayment, 0), 2);
        $lineRemaining = round(max($lineRemaining, 0), 2);
        $target = min($availablePayment, $lineRemaining);

        $cost = round(min(max($costRemaining, 0), $target), 2);
        $profitShare = round(min(max($profitShareRemaining, 0), $target - $cost), 2);
        $total = round($cost + $profitShare, 2);

        // يغطي فرق التقريب أو السجلات القديمة التي لا تساوي مكوناتها إجمالي السطر تمامًا.
        if ($total < $target - 0.001) {
            $cost = round($cost + ($target - $total), 2);
            $total = $target;
        }

        return ['cost' => $cost, 'profit_share' => $profitShare, 'total' => $total];
    }
}
