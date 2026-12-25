<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** «عرض سعر»: ذهب بالوزن بيد العميل بسعر معروض، بلا قيد ولا مخزون. */
class PriceQuote extends Model
{
    use BelongsToWorkspace;

    /** هامش مقارنة الأوزان (أقل من ملّيغرام). */
    public const EPSILON = 0.0005;

    public const STATUSES = ['open' => 'مفتوح', 'partial' => 'جزئي', 'closed' => 'مغلق'];

    protected $fillable = [
        'quote_no', 'quote_date', 'customer_id', 'walk_in_name', 'walk_in_phone', 'walk_in_has_tax_number',
        'walk_in_identity_type', 'walk_in_identity_number', 'walk_in_national_address', 'walk_in_tax_number', 'walk_in_commercial_register',
        'subtotal', 'tax', 'total', 'notes', 'payment_method', 'created_by_employee_id', 'posted_at', 'posted_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'quote_date' => 'date',
            'posted_at' => 'datetime',
            'walk_in_has_tax_number' => 'boolean',
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PriceQuoteLine::class)->orderBy('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PriceQuoteReturn::class);
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentComment::class, 'document', 'document_type', 'document_id');
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'document', 'document_type', 'document_id');
    }

    public function partyName(): string
    {
        return $this->customer?->name ?: (string) ($this->walk_in_name ?: 'عميل نقدي');
    }

    /** فلترة الحالة المشتقة (مفتوح/جزئي/مغلق) من المباع والمرتجع. */
    public function scopeWithProgressStatus(Builder $query, string $status): Builder
    {
        $quoted = '(select coalesce(sum(l.weight_g), 0) from price_quote_lines l where l.price_quote_id = price_quotes.id)';
        $sold = "(select coalesce(sum(s.weight_g), 0) from sales_invoice_lines s
            join sales_invoices i on i.id = s.sales_invoice_id and i.status != 'canceled'
            join price_quote_lines l on l.id = s.price_quote_line_id where l.price_quote_id = price_quotes.id)";
        $returned = "(select coalesce(sum(rl.weight_g), 0) from price_quote_return_lines rl
            join price_quote_returns r on r.id = rl.price_quote_return_id and r.status = 'active'
            where r.price_quote_id = price_quotes.id)";
        $moved = "($sold + $returned)";

        return match ($status) {
            'open' => $query->whereRaw("$moved <= ".self::EPSILON),
            'partial' => $query->whereRaw("$moved > ".self::EPSILON)->whereRaw("$quoted - $moved > ".self::EPSILON),
            'closed' => $query->whereRaw("$quoted - $moved <= ".self::EPSILON),
            default => $query,
        };
    }

    /** عروض بقي منها وزن قابل للإرجاع: المعروض − المباع بفواتير مرحّلة − المرتجع (المسودات لا تحجب الإرجاع). */
    public function scopeWithReturnableWeight(Builder $query): Builder
    {
        $quoted = '(select coalesce(sum(l.weight_g), 0) from price_quote_lines l where l.price_quote_id = price_quotes.id)';
        $sold = "(select coalesce(sum(s.weight_g), 0) from sales_invoice_lines s
            join sales_invoices i on i.id = s.sales_invoice_id and i.status = 'posted'
            join price_quote_lines l on l.id = s.price_quote_line_id where l.price_quote_id = price_quotes.id)";
        $returned = "(select coalesce(sum(rl.weight_g), 0) from price_quote_return_lines rl
            join price_quote_returns r on r.id = rl.price_quote_return_id and r.status = 'active'
            where r.price_quote_id = price_quotes.id)";

        return $query->whereRaw("$quoted - $sold - $returned > ".self::EPSILON);
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('price_quote', 'PQ'), now()->year);
        $max = static::where('quote_no', 'like', $prefix.'%')->max('quote_no');

        return $prefix.sprintf('%06d', $max ? ((int) substr($max, strlen($prefix))) + 1 : 1);
    }
}
