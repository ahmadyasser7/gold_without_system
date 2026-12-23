<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class PurchaseReturnLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'purchase_return_id', 'purchase_invoice_line_id', 'jewelry_item_id', 'reason',
        'line_type', 'weight_g_returned',
    ];

    protected function casts(): array
    {
        return [
            'weight_g_returned' => 'decimal:3',
        ];
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function purchaseInvoiceLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoiceLine::class);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }
}
