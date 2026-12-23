<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class EmployeePagePermission extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'employee_id',
        'page_key',
        'actions',
    ];

    protected function casts(): array
    {
        return [
            'actions' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
