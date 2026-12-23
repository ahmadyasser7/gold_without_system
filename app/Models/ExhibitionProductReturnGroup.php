<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionProductReturnGroup extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['exhibition_id', 'exhibition_supplier_id', 'return_no', 'return_date', 'notes', 'created_by_employee_id'];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
        ];
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function exhibitionSupplier(): BelongsTo
    {
        return $this->belongsTo(ExhibitionSupplier::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ExhibitionProductReturnGroupItem::class);
    }

    public static function nextNumber(Exhibition $exhibition): string
    {
        $prefix = sprintf('%s-%s-', $exhibition->code, Setting::documentPrefix('exhibition_bulk_return', 'BR'));
        $max = static::where('exhibition_id', $exhibition->id)->where('return_no', 'like', $prefix.'%')->max('return_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%04d', $next);
    }
}
