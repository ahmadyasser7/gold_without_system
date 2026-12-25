<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Workspace extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'name',
        'slug',
        'type',
        'sub_kind',
        'ui_v2',
        'enabled_modules',
        'is_active',
        'archived_at',
        'purge_after',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'ui_v2' => 'boolean',
            'enabled_modules' => 'array',
            'archived_at' => 'datetime',
            'purge_after' => 'datetime',
        ];
    }

    public function accounts(): BelongsToMany
    {
        return $this->belongsToMany(Account::class, 'account_workspace')
            ->withPivot('is_owner')
            ->withTimestamps();
    }

    public function isMain(): bool
    {
        return $this->type === 'main';
    }

    public function isSub(): bool
    {
        return $this->type === 'sub';
    }

    /**
     * مساحة فرعية «وزن»: السندات والمشتريات والبيع تفتح على اختيار الأوزان افتراضيًا
     * (القطع المفردة تبقى متاحة). النوع يُحدَّد عند الإنشاء ولا يتغير.
     */
    public function isWeightKind(): bool
    {
        return $this->isSub() && in_array($this->sub_kind, ['weight', 'weight_no_stock'], true);
    }

    /** «وزن بدون مخزون»: ترث سلوك «وزن» لكن بلا مشتريات ولا رصيد ولا تكلفة. */
    public function isNoStockKind(): bool
    {
        return $this->isSub() && $this->sub_kind === 'weight_no_stock';
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workspace';
        $slug = $base;
        $i = 1;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
