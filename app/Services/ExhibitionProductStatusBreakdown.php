<?php

namespace App\Services;

use App\Models\Exhibition;
use App\Models\ExhibitionProduct;
use Illuminate\Support\Collection;

/**
 * تصنيف قطع المعرض لأغراض الطباعة وخطابات الجمارك:
 *  - received:  قطع "استُلمت بالمعرض" — ما مرّت بالسعودية، خارج كل أرقام السعودية.
 *  - remaining: قطع "من السعودية" رجعت/متبقية — جُردت بسند جرد، أو رجعت (سند مرتجع، أو سحب/إقفال
 *               للمخزون لقطع المخزون، أو إرجاع للمورد لقطع خارجية من السعودية).
 *  - absent:    باقي قطع "من السعودية" (مباعة أو تالفة أو ضائعة أو ما جُردت) بكتلة واحدة.
 */
class ExhibitionProductStatusBreakdown
{
    public const RECEIVED = 'received';

    public const REMAINING = 'remaining';

    public const ABSENT = 'absent';

    /**
     * @return array{remaining: Collection, absent: Collection, received: Collection}
     */
    public function forExhibition(Exhibition $exhibition, ?Collection $products = null): array
    {
        $products ??= $exhibition->products()->with(['voucherItems.voucher', 'jewelryItem'])->get();
        $products->loadMissing(['voucherItems.voucher', 'jewelryItem']);

        $groups = $products->groupBy(fn (ExhibitionProduct $product) => $this->classify($product));

        return [
            'remaining' => $groups->get(self::REMAINING, collect())->values(),
            'absent' => $groups->get(self::ABSENT, collect())->values(),
            'received' => $groups->get(self::RECEIVED, collect())->values(),
        ];
    }

    public function classify(ExhibitionProduct $product): string
    {
        if ($product->origin === 'exhibition') {
            return self::RECEIVED;
        }

        $vouchers = $product->voucherItems->map(fn ($item) => $item->voucher)->filter();
        if ($vouchers->contains(fn ($voucher) => in_array($voucher->voucher_type, ['stocktake', 'return'], true))) {
            return self::REMAINING;
        }

        if ($product->source_type === 'inventory') {
            $backInStock = $product->jewelryItem?->status === 'in_stock';

            return $backInStock && in_array($product->status, ['archived', 'returned'], true) ? self::REMAINING : self::ABSENT;
        }

        return $product->status === 'returned' ? self::REMAINING : self::ABSENT;
    }
}
