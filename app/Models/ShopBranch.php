<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShopBranch extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    public const TYPE_OWNED = 'owned';

    public const TYPE_RENTED = 'rented';

    protected $fillable = ['shop_id', 'name', 'type', 'area', 'x', 'y', 'w', 'h', 'linked_workspace_id'];

    protected function casts(): array
    {
        return ['area' => 'decimal:2'];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(ShopLease::class)->orderByDesc('start_date');
    }

    /** العقد الساري اليوم (أو أحدث عقد إن لم يوجد ساري). */
    public function currentLease(): ?ShopLease
    {
        $leases = $this->relationLoaded('leases') ? $this->leases : $this->leases()->get();

        return $leases->first(fn (ShopLease $l) => $l->isActive()) ?? $leases->first();
    }

    public function isRented(): bool
    {
        return $this->type === self::TYPE_RENTED;
    }
}
