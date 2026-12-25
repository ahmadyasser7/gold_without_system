<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * سند شراء — مستند توثيق فقط (لا قيد ولا مخزون). راجع decisions.md.
 */
class PurchaseVoucher extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    public const TYPE_REGISTERED = 'registered';

    public const TYPE_CASH = 'cash';

    protected $fillable = [
        'voucher_no', 'voucher_date', 'customer_type', 'customer_id', 'supplier_id',
        'customer_name', 'customer_phone', 'customer_id_number', 'customer_nationality_country_id', 'customer_birth_date', 'notes',
        'share_token', 'share_pin', 'share_blur_id', 'share_expires_at', 'locked_at', 'locked_by_employee_id', 'created_by_employee_id',
        'purchase_invoice_id',
    ];

    protected $hidden = ['share_pin'];

    protected function casts(): array
    {
        return [
            'voucher_date' => 'date',
            'customer_birth_date' => 'date',
            'locked_at' => 'datetime',
            'share_expires_at' => 'datetime',
            'share_pin' => 'encrypted',
            'share_blur_id' => 'boolean',
        ];
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(CountryRiskRating::class, 'customer_nationality_country_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function isSupplier(): bool
    {
        return ! $this->isCash() && $this->supplier_id !== null;
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseVoucherItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PurchaseVoucherImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function idImages(): HasMany
    {
        return $this->images()->where('kind', PurchaseVoucherImage::KIND_ID);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'locked_by_employee_id');
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    /** يمكن إنشاء فاتورة شراء منه: غير مرتبط، أو فاتورته المرتبطة أُلغيت. */
    public function canCreatePurchaseInvoice(): bool
    {
        return ! $this->purchase_invoice_id || $this->purchaseInvoice?->status === 'canceled';
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function isCash(): bool
    {
        return $this->customer_type === self::TYPE_CASH;
    }

    public function partyName(): string
    {
        if ($this->isSupplier()) {
            return (string) $this->supplier?->name;
        }

        return $this->isCash() ? (string) $this->customer_name : (string) $this->customer?->name;
    }

    public function partyPhone(): ?string
    {
        if ($this->isSupplier()) {
            return $this->supplier?->phone;
        }

        return $this->isCash() ? $this->customer_phone : $this->customer?->phone;
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('purchase_voucher', 'PV'), now()->year);
        $max = static::withTrashed()->where('voucher_no', 'like', $prefix.'%')->max('voucher_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }

    public static function newShareToken(): string
    {
        do {
            $token = Str::lower(Str::random(48));
        } while (static::withoutGlobalScopes()->where('share_token', $token)->exists());

        return $token;
    }

    public static function newSharePin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function newShareExpiration(): \Illuminate\Support\Carbon
    {
        return now()->addDays(30);
    }
}
