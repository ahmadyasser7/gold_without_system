<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class RolePagePermission extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'role_id',
        'page_key',
        'actions',
    ];

    protected function casts(): array
    {
        return [
            'actions' => 'array',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
