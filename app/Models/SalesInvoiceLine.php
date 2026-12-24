<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class SalesInvoiceLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'sales_invoice_id', 'jewelry_item_id', 'item_condition', 'qty',
        'unit_price', 'line_total', 'line_tax', 'tax_mode',
        'line_type', 'product_category_id', 'warehouse_id', 'description', 'weight_g', 'stones_weight_g',
        'gold_price_per_gram', 'manufacturing_fee', 'cogs_locked', 'price_quote_line_id',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'line_tax' => 'decimal:2',
            'weight_g' => 'decimal:3',
            'stones_weight_g' => 'decimal:3',
            'gold_price_per_gram' => 'decimal:2',
            'manufacturing_fee' => 'decimal:2',
            'cogs_locked' => 'decimal:2',
        ];
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    /**
     * قيمة السطر بلا ضريبة. `line_total` يُخزَّن بالسعر كما أُدخل، فهو شامل الضريبة في وضع «الضريبة شاملة»
     * (inclusive) وصافٍ في الوضعين الآخرين. المرتجع والتقارير تستعمل هذه الدالة كي لا تُضاف الضريبة مرتين.
     */
    public function netAmount(?string $taxMode = null): float
    {
        // وضع السطر نفسه (مساحات «وزن») يغلب وضع الفاتورة؛ NULL = السطر يتبع الفاتورة كما قبل.
        return \App\Support\ConsignmentProfitShare::netSaleAmount($this, $this->tax_mode ?? $taxMode ?? (string) ($this->salesInvoice?->tax_mode ?? 'exclusive'));
    }

    /** قيمة السطر شاملة الضريبة = الصافي + الضريبة (ما يُرَدّ فعليًا للعميل). */
    public function grossAmount(?string $taxMode = null): float
    {
        return round($this->netAmount($taxMode) + (float) $this->line_tax, 2);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
