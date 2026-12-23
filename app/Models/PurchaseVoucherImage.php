<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * صورة بسند شراء: إما صورة قطعة (kind=item + purchase_voucher_item_id) أو صورة هوية
 * (kind=id، ولها نسخة مموّهة blurred_path تُعرض برابط المشاركة قبل إدخال الرمز).
 * الملفات بالقرص الخاص (local) — تُقدَّم فقط عبر كنترولر يتحقق من الصلاحية أو الرمز.
 */
class PurchaseVoucherImage extends Model
{
    use BelongsToWorkspace;

    public const KIND_ITEM = 'item';

    public const KIND_ID = 'id';

    public const DISK = 'local';

    protected $fillable = ['purchase_voucher_id', 'purchase_voucher_item_id', 'kind', 'path', 'blurred_path', 'sort_order'];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(PurchaseVoucher::class, 'purchase_voucher_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PurchaseVoucherItem::class, 'purchase_voucher_item_id');
    }
}
