<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class Quotation extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'quotation_no', 'customer_id', 'status', 'valid_until', 'gold_rate_sar', 'pricing_data',
        'tax_mode', 'subtotal', 'tax', 'total', 'notes', 'created_by_employee_id',
        'canceled_by_employee_id', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'canceled_at' => 'datetime',
            'gold_rate_sar' => 'decimal:2',
            'pricing_data' => 'array',
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
        return $this->hasMany(QuotationLine::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(QuotationReturn::class);
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('quotation', 'Q'), now()->year);
        $max = static::where('quotation_no', 'like', $prefix.'%')->max('quotation_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
