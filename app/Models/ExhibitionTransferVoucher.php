<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExhibitionTransferVoucher extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['exhibition_id', 'voucher_type', 'source_kind', 'origin', 'voucher_no', 'voucher_date', 'notes', 'created_by_employee_id'];

    protected function casts(): array
    {
        return [
            'voucher_date' => 'date',
        ];
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ExhibitionTransferVoucherItem::class);
    }

    public function printSnapshots(): HasMany
    {
        return $this->hasMany(ExhibitionPrintSnapshot::class, 'exhibition_transfer_voucher_id');
    }

    public const FAMILY_LABELS = [
        'transfer' => 'نقل قبل المعرض',
        'stocktake' => 'جرد بعد المعرض',
        'return' => 'مرتجع',
    ];

    public const ORIGIN_LABELS = [
        'saudi' => 'من السعودية',
        'exhibition' => 'استُلمت بالمعرض',
    ];

    /** اسم السند الكامل حسب العائلة والمصدر — السندات القديمة (بدون source_kind) تُعامل كمخزون. */
    private const TYPE_LABELS = [
        'transfer' => ['inventory' => 'سند نقل من المخزون', 'external' => 'سند نقل قطع خارجية', 'default' => 'سند نقل للمعرض'],
        'stocktake' => ['inventory' => 'سند جرد بعد المعرض — مخزون', 'external' => 'سند جرد بعد المعرض — قطع خارجية', 'default' => 'سند جرد بعد المعرض'],
        'return' => ['inventory' => 'سند مرتجع للمخزون', 'external' => 'سند مرتجع للمورد', 'default' => 'سند مرتجع للمخزون'],
    ];

    public function typeLabel(): string
    {
        $labels = self::TYPE_LABELS[$this->voucher_type] ?? null;
        if (! $labels) {
            return (string) $this->voucher_type;
        }

        $kind = $this->source_kind ?: ($this->voucher_type === 'return' ? 'inventory' : 'default');

        return $labels[$kind] ?? $labels['default'];
    }

    public function familyLabel(): string
    {
        return self::FAMILY_LABELS[$this->voucher_type] ?? (string) $this->voucher_type;
    }

    public function originLabel(): string
    {
        return self::ORIGIN_LABELS[$this->origin] ?? (string) $this->origin;
    }

    public function isReturn(): bool
    {
        return $this->voucher_type === 'return';
    }

    public function isStocktake(): bool
    {
        return $this->voucher_type === 'stocktake';
    }

    public function isTransfer(): bool
    {
        return $this->voucher_type === 'transfer';
    }


    public static function nextNumber(Exhibition $exhibition, string $type = 'transfer'): string
    {
        [$key, $default] = match ($type) {
            'return' => ['exhibition_return_voucher', 'RV'],
            'stocktake' => ['exhibition_stocktake_voucher', 'ST'],
            default => ['exhibition_transfer_voucher', 'TV'],
        };
        $prefix = sprintf('%s-%s-', $exhibition->code, Setting::documentPrefix($key, $default));
        $max = static::where('exhibition_id', $exhibition->id)->where('voucher_type', $type)->where('voucher_no', 'like', $prefix.'%')->max('voucher_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%04d', $next);
    }
}
