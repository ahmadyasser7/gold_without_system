<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class SalesReturnLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'sales_return_id', 'sales_invoice_line_id', 'jewelry_item_id', 'reason',
        'line_type', 'weight_g_returned',
    ];

    protected function casts(): array
    {
        return [
            'weight_g_returned' => 'decimal:3',
        ];
    }

    /**
     * مبلغ السطر المرتجَع (صافي بلا ضريبة + ضريبته) — مصدر وحيد للترحيل والمعاينة والعرض فلا تتباعد.
     * القطعة المسلسلة تُرجَع كاملة بسعر الفاتورة؛ سطر الوزن بنسبة الوزن المرتجع من وزن السطر الأصلي.
     *
     * @return array{subtotal: float, tax: float}
     */
    public function amounts(string $taxMode): array
    {
        $source = $this->salesInvoiceLine;
        if (! $source) {
            return ['subtotal' => 0.0, 'tax' => 0.0];
        }
        if ($this->line_type === 'weight_pool') {
            $ratio = (float) $source->weight_g > 0 ? (float) $this->weight_g_returned / (float) $source->weight_g : 0.0;

            return [
                'subtotal' => round($source->netAmount($taxMode) * $ratio, 2),
                'tax' => round((float) $source->line_tax * $ratio, 2),
            ];
        }

        return ['subtotal' => (float) $source->netAmount($taxMode), 'tax' => (float) $source->line_tax];
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function salesInvoiceLine(): BelongsTo
    {
        return $this->belongsTo(SalesInvoiceLine::class);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }
}
