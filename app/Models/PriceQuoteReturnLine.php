<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceQuoteReturnLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['price_quote_return_id', 'price_quote_line_id', 'weight_g'];

    protected function casts(): array
    {
        return ['weight_g' => 'decimal:3'];
    }

    public function quoteLine(): BelongsTo
    {
        return $this->belongsTo(PriceQuoteLine::class, 'price_quote_line_id');
    }
}
