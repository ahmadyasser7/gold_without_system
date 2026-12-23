<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class OfferReturn extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'return_no', 'offer_voucher_id', 'return_date', 'status', 'notes',
        'created_by_employee_id', 'posted_at', 'journal_entry_id',
        'posted_by_employee_id', 'canceled_by_employee_id', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'posted_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function offerVoucher(): BelongsTo
    {
        return $this->belongsTo(OfferVoucher::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'posted_by_employee_id');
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
        return $this->hasMany(OfferReturnLine::class);
    }

    /** قيمة سطر المرتجع بالتكلفة المتفق عليها (للوزن: تكلفة السطر الأصلي بنسبة الوزن المرتجع) — يتوقع تحميل offerVoucherLine. */
    public static function lineValue(OfferReturnLine $line): float
    {
        $src = $line->offerVoucherLine;
        if (! $src) {
            return 0.0;
        }
        if ($line->line_type === 'weight_pool') {
            $w = (float) $src->weight_g;

            return $w > 0 ? round((float) $src->cost * ((float) $line->weight_g_returned / $w), 2) : 0.0;
        }

        return round((float) $src->cost, 2);
    }

    public function totalValue(): float
    {
        return round($this->lines->sum(fn ($l) => static::lineValue($l)), 2);
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('offer_return', 'OR'), now()->year);
        $max = static::where('return_no', 'like', $prefix.'%')->max('return_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
