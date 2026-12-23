<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionReturnItem extends Model
{
    use BelongsToWorkspace;

    public const RETURN_TO_LABELS = [
        'exhibition_stock' => 'تبقى بالمعرض',
        'main_inventory' => 'ترجع للمخزون الرئيسي',
        'damaged' => 'تالفة',
        'excluded' => 'مُستبعدة نهائيًا',
    ];

    protected $fillable = ['exhibition_return_id', 'exhibition_sale_item_id', 'exhibition_product_id', 'qty', 'return_to'];

    public function exhibitionReturn(): BelongsTo
    {
        return $this->belongsTo(ExhibitionReturn::class);
    }

    public function exhibitionSaleItem(): BelongsTo
    {
        return $this->belongsTo(ExhibitionSaleItem::class);
    }

    public function exhibitionProduct(): BelongsTo
    {
        return $this->belongsTo(ExhibitionProduct::class);
    }

    public function returnToLabel(): string
    {
        return self::RETURN_TO_LABELS[$this->return_to] ?? $this->return_to;
    }
}
