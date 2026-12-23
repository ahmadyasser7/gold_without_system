<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** محل (مبنى) في الإدارة العامة: له مخطط مرسوم وأفرع مملوكة أو مؤجَّرة. */
class Shop extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    protected $fillable = ['name', 'city', 'address', 'area', 'notes'];

    protected function casts(): array
    {
        return ['area' => 'decimal:2'];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(ShopBranch::class)->orderBy('id');
    }
}
