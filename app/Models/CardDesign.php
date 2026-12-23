<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class CardDesign extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'name', 'width_mm', 'height_mm', 'background_color',
        'layout_json', 'is_default', 'is_active', 'created_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'width_mm' => 'decimal:2',
            'height_mm' => 'decimal:2',
            'layout_json' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function elements(): array
    {
        return $this->layout_json['elements'] ?? [];
    }
}
