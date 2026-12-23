<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** مرفق مستند: الملف بالقرص الخاص ويُقدَّم عبر راوت يتحقق من الصلاحية. */
class DocumentAttachment extends Model
{
    use BelongsToWorkspace;

    public const DISK = 'local';

    public const MAX_KB = 5120;

    public const MIMES = 'pdf,jpg,jpeg,png,webp,xlsx,xls,docx,doc,csv,txt';

    protected $fillable = ['document_type', 'document_id', 'employee_id', 'original_name', 'path', 'mime', 'size'];

    public function document(): MorphTo
    {
        return $this->morphTo('document', 'document_type', 'document_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
