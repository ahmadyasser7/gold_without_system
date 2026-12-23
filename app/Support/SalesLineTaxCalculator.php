<?php

namespace App\Support;

class SalesLineTaxCalculator
{
    /**
     * قطعة جديدة: الضريبة على كامل سعر البيع. قطعة مستعملة: الضريبة على الهامش فقط
     * (سعر البيع − التكلفة)، بحد أدنى صفر (نظام هامش الربح).
     *
     * @return array{subtotal: float, tax: float, total: float}
     */
    public static function calculate(float $unitPrice, float $cost, string $condition, string $taxMode): array
    {
        $unitPrice = round($unitPrice, 2);
        $cost = round($cost, 2);
        $taxableBase = $condition === 'used'
            ? max(0, $unitPrice - $cost)
            : $unitPrice;

        if ($taxMode === 'none') {
            return ['subtotal' => $unitPrice, 'tax' => 0.0, 'total' => $unitPrice];
        }

        if ($taxMode === 'inclusive') {
            $netTaxableBase = round($taxableBase / 1.15, 2);
            $tax = round($taxableBase - $netTaxableBase, 2);

            return ['subtotal' => round($unitPrice - $tax, 2), 'tax' => $tax, 'total' => $unitPrice];
        }

        $tax = round($taxableBase * 0.15, 2);

        return ['subtotal' => $unitPrice, 'tax' => $tax, 'total' => round($unitPrice + $tax, 2)];
    }
}
