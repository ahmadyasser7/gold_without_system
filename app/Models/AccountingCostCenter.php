<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class AccountingCostCenter extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['code', 'name', 'exhibition_id', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public static function forExhibition(Exhibition $exhibition): self
    {
        return static::firstOrCreate(
            ['exhibition_id' => $exhibition->id],
            ['code' => 'CC-'.$exhibition->code, 'name' => 'مركز تكلفة - '.$exhibition->name, 'is_active' => true]
        );
    }
}
