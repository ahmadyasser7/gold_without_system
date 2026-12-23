<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class AiImageGeneration extends Model
{
    use BelongsToWorkspace;

    public const STATUS_LABELS = [
        'pending' => 'بانتظار البدء',
        'analyzing' => 'محلل الصورة — يفحص الصورة المرجعية...',
        'prompting' => 'مهندس البرومبت — يجهّز تعليمات التوليد...',
        'generating' => 'منفذ الصورة — يولّد الصورة الجديدة...',
        'reviewing' => 'مراقب الجودة — يراجع النتيجة...',
        'completed' => 'اكتمل التوليد',
        'rejected' => 'رفضت المراجعة النتيجة',
        'failed' => 'فشل التوليد',
    ];

    protected $fillable = [
        'jewelry_item_id',
        'reference_image_id',
        'requested_by_employee_id',
        'status',
        'analysis_text',
        'generation_prompt',
        'generated_image_path',
        'review_accepted',
        'review_notes',
        'error_message',
        'attempt_count',
        'claude_input_tokens',
        'claude_output_tokens',
        'openai_input_tokens',
        'openai_output_tokens',
        'estimated_cost_usd',
    ];

    protected function casts(): array
    {
        return [
            'review_accepted' => 'boolean',
            'attempt_count' => 'integer',
            'claude_input_tokens' => 'integer',
            'claude_output_tokens' => 'integer',
            'openai_input_tokens' => 'integer',
            'openai_output_tokens' => 'integer',
            'estimated_cost_usd' => 'decimal:4',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class, 'jewelry_item_id');
    }

    public function referenceImage(): BelongsTo
    {
        return $this->belongsTo(JewelryItemImage::class, 'reference_image_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'rejected', 'failed'], true);
    }
}
