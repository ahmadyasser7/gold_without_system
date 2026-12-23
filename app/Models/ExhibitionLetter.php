<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExhibitionLetter extends Model
{
    use BelongsToWorkspace;

    public const STAGE_LABELS = [
        'departure' => 'خروج (تصدير مؤقت)',
        'return' => 'رجوع',
    ];

    public const TYPE_LABELS = [
        'customs' => 'جمارك',
        'investigations' => 'مباحث',
    ];

    protected $fillable = [
        'exhibition_id', 'letter_no', 'stage', 'letter_type', 'port_name', 'status',
        'data', 'snapshot', 'content', 'created_by_employee_id', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'snapshot' => 'array',
            'issued_at' => 'datetime',
        ];
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function stageLabel(): string
    {
        return self::STAGE_LABELS[$this->stage] ?? $this->stage;
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->letter_type] ?? $this->letter_type;
    }

    public function recipientLine(): string
    {
        $authority = $this->letter_type === 'customs' ? 'جمرك' : 'مباحث';

        return 'مدير '.$authority.' '.$this->port_name;
    }

    public static function nextNumber(Exhibition $exhibition, string $stage, string $letterType): string
    {
        $prefix = sprintf('%s-LET-%s-%s-', $exhibition->code, strtoupper(substr($stage, 0, 3)), strtoupper(substr($letterType, 0, 3)));
        $max = static::where('exhibition_id', $exhibition->id)->where('letter_no', 'like', $prefix.'%')->max('letter_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%03d', $next);
    }
}
