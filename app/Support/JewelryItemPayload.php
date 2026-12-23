<?php

namespace App\Support;

use App\Models\JewelryItem;
use Illuminate\Support\Facades\Storage;

/**
 * تمثيل القطعة المُستهلَك من جافاسكربت (بحث القطع، وقائمة طباعة الكروت المُعبّأة مسبقًا من
 * فاتورة شراء/سند عرض). مصدر واحد للشكل حتى لا تنحرف حقول شاشة عن الأخرى.
 */
class JewelryItemPayload
{
    /** العلاقات اللازمة لبناء التمثيل بلا استعلام لكل قطعة (N+1). */
    public const RELATIONS = ['category', 'images', 'variantValues.definition'];

    /** علاقات مصدر القطعة — تلزم فقط عند الحاجة لاسم الطرف. */
    public const PARTY_RELATIONS = ['purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher'];

    /** @return array<string, mixed> */
    public static function from(JewelryItem $item): array
    {
        $image = $item->images->first();
        $party = optional($item->purchaseInvoiceLine?->purchaseInvoice)->partyName()
            ?? optional($item->offerVoucherLine?->offerVoucher)->partyName();

        return [
            'id' => $item->id,
            'warehouse_id' => $item->warehouse_id,
            'item_code' => $item->item_code,
            'name' => $item->name ?: optional($item->category)->name,
            'category' => optional($item->category)->name,
            'sell_price' => (float) $item->sell_price,
            'cost' => (float) $item->cost,
            'condition' => $item->condition,
            'card_price' => $item->card_price !== null ? (float) $item->card_price : null,
            'status' => $item->statusLabel(),
            'status_key' => $item->status,
            'image' => $image ? Storage::url($image->path) : null,
            'extra_number' => $item->extra_number,
            'model_number' => $item->model_number,
            'karat' => $item->karat,
            'weight_g' => $item->weight_g ? number_format($item->weight_g, 3) : null,
            'party_name' => $party,
            'variants' => $item->variantValues
                ->map(fn ($v) => ['label' => optional($v->definition)->name, 'value' => $v->value])
                ->filter(fn ($v) => $v['label'])
                ->values(),
        ];
    }
}
