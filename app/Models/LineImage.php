<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\Concerns\BelongsToWorkspace;

class LineImage extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['lineable_type', 'lineable_id', 'path', 'sort_order'];

    public function lineable(): MorphTo
    {
        return $this->morphTo();
    }
}
