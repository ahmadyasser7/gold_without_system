<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToWorkspace;

class ProductVariantDefinition extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['name', 'unit', 'value_type', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
