<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class QuotationReturnLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['quotation_return_id', 'quotation_line_id', 'jewelry_item_id', 'reason'];

    public function quotationReturn(): BelongsTo
    {
        return $this->belongsTo(QuotationReturn::class);
    }

    public function quotationLine(): BelongsTo
    {
        return $this->belongsTo(QuotationLine::class);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }
}
