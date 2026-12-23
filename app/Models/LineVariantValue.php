<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\Concerns\BelongsToWorkspace;

class LineVariantValue extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['lineable_type', 'lineable_id', 'variant_definition_id', 'value'];

    public function lineable(): MorphTo
    {
        return $this->morphTo();
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(ProductVariantDefinition::class, 'variant_definition_id');
    }
}
