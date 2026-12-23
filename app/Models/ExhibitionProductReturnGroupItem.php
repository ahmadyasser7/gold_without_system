<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionProductReturnGroupItem extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['exhibition_product_return_group_id', 'exhibition_product_id'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ExhibitionProductReturnGroup::class, 'exhibition_product_return_group_id');
    }

    public function exhibitionProduct(): BelongsTo
    {
        return $this->belongsTo(ExhibitionProduct::class);
    }
}
