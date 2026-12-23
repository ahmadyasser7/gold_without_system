<?php

namespace App\Support;

/**
 * ربح سند الأمانة (Ctrl+Q): لكل قطعة، صافي البيع (قبل الضريبة) − تكلفة القطعة. نفس منطق تقرير المبيعات والأرباح
 * (SalesProfitReportService: الربح = المجموع الفرعي − تكلفة القطعة) ونفس حاسبة ضريبة سطر البيع (القطعة المستعملة
 * تُحسب ضريبتها على الهامش)، فيطابق ما سيظهر بالفاتورة بعد التحويل. مرجع الحساب بالخادم؛ والواجهة (شاشة الإنشاء/التعديل
 * قبل الحفظ) تعيد نفس المعادلة بالجافاسكربت للمعاينة فقط.
 */
class QuotationProfit
{
    /**
     * @param  iterable<array{code:string,name:?string,price:float,cost:float,condition:string}>  $lines
     * @return array{rows: array<int,array<string,mixed>>, totals: array<string,float|int>}
     */
    public static function compute(iterable $lines, string $taxMode): array
    {
        $rows = [];
        $t = ['count' => 0, 'price' => 0.0, 'cost' => 0.0, 'net' => 0.0, 'tax' => 0.0, 'profit' => 0.0];

        foreach ($lines as $l) {
            $calc = SalesLineTaxCalculator::calculate((float) $l['price'], (float) $l['cost'], (string) ($l['condition'] ?: 'new'), $taxMode);
            $net = $calc['subtotal'];
            $profit = round($net - (float) $l['cost'], 2);
            $rows[] = [
                'code' => $l['code'], 'name' => $l['name'], 'condition' => $l['condition'] ?: 'new',
                'price' => round((float) $l['price'], 2), 'cost' => round((float) $l['cost'], 2),
                'net' => $net, 'tax' => $calc['tax'], 'profit' => $profit,
                'margin' => $net > 0 ? round($profit / $net * 100, 1) : 0.0,
            ];
            $t['count']++;
            $t['price'] += (float) $l['price'];
            $t['cost'] += (float) $l['cost'];
            $t['net'] += $net;
            $t['tax'] += $calc['tax'];
            $t['profit'] += $profit;
        }

        foreach (['price', 'cost', 'net', 'tax', 'profit'] as $k) {
            $t[$k] = round($t[$k], 2);
        }
        $t['margin'] = $t['net'] > 0 ? round($t['profit'] / $t['net'] * 100, 1) : 0.0;

        return ['rows' => $rows, 'totals' => $t];
    }
}
