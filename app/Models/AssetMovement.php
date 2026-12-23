<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMovement extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'asset_id', 'movement_date', 'movement_type', 'amount', 'old_values', 'new_values',
        'journal_entry_ids', 'reason', 'created_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'amount' => 'decimal:2',
            'old_values' => 'array',
            'new_values' => 'array',
            'journal_entry_ids' => 'array',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function typeLabel(): string
    {
        return [
            'created' => 'إنشاء الأصل',
            'corrected' => 'تعديل بيانات الأصل',
            'value_increase' => 'زيادة قيمة الأصل',
            'value_decrease' => 'تخفيض قيمة الأصل',
            'depreciation_draft' => 'إنشاء مسودة إهلاك',
            'depreciation_posted' => 'ترحيل الإهلاك',
        ][$this->movement_type] ?? $this->movement_type;
    }
}
