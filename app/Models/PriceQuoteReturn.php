<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceQuoteReturn extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['return_no', 'price_quote_id', 'return_date', 'status', 'notes', 'created_by_employee_id', 'canceled_by_employee_id', 'canceled_at'];

    protected function casts(): array
    {
        return ['return_date' => 'date', 'canceled_at' => 'datetime'];
    }

    public function priceQuote(): BelongsTo
    {
        return $this->belongsTo(PriceQuote::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'canceled_by_employee_id');
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentComment::class, 'document', 'document_type', 'document_id');
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'document', 'document_type', 'document_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PriceQuoteReturnLine::class)->orderBy('id');
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('price_quote_return', 'PQR'), now()->year);
        $max = static::where('return_no', 'like', $prefix.'%')->max('return_no');

        return $prefix.sprintf('%06d', $max ? ((int) substr($max, strlen($prefix))) + 1 : 1);
    }
}
