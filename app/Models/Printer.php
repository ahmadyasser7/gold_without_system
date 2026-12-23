<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToWorkspace;

class Printer extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['name', 'dpi', 'is_default', 'is_active'];

    protected function casts(): array
    {
        return [
            'dpi' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
