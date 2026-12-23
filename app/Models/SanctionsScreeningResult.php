<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * نتيجة فحص عقوبات فعلية — خاصة بكل شركة (BelongsToWorkspace) رغم إن قائمة
 * sanctions_list_entries المرجعية مشتركة، لأن النتيجة مرتبطة بعميل/كيان
 * شركة معيّنة. تُنشأ/تُحدَّث عبر SanctionsScreeningService::screenAndStore()
 * (المرحلة 5 من ميزة "سجل مخاطر العميل" — راجع customer_risk_record_design_approved.md).
 * أي تطابق = "يحتاج مراجعة يدوية" فقط، ليس حظرًا تلقائيًا أبدًا.
 */
class SanctionsScreeningResult extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'screenable_type',
        'screenable_id',
        'matched_name',
        'sanctions_list_entry_id',
        'similarity_score',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'similarity_score' => 'float',
            'reviewed_at' => 'datetime',
        ];
    }

    public function screenable(): MorphTo
    {
        return $this->morphTo();
    }

    public function sanctionsListEntry(): BelongsTo
    {
        return $this->belongsTo(SanctionsListEntry::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewed_by');
    }
}
