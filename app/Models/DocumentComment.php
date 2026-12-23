<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** تعليق على مستند (فاتورة بيع حاليًا). غير قابل للتعديل بعد الإضافة. */
class DocumentComment extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['document_type', 'document_id', 'employee_id', 'body'];

    public function document(): MorphTo
    {
        return $this->morphTo('document', 'document_type', 'document_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
