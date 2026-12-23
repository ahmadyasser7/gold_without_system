<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class Role extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'name',
    ];

    public function pagePermissions(): HasMany
    {
        return $this->hasMany(RolePagePermission::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
