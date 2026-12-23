<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class VariantPrice extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['variant_definition_id', 'price'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(ProductVariantDefinition::class, 'variant_definition_id');
    }
}
