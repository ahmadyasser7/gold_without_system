<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class StoreReservationLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'store_reservation_id', 'jewelry_item_id', 'qty', 'unit_price', 'line_total', 'released_at',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'released_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(StoreReservation::class, 'store_reservation_id');
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }

    // نفس أسلوب QuotationLine — اقتراض (proxy) من القطعة المرتبطة لتمكين إعادة استخدام partials._document-lines-viewer
    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->name);
    }

    protected function category(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->category);
    }

    protected function karat(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->karat);
    }

    protected function weightG(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->weight_g);
    }

    protected function extraNumber(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->extra_number);
    }

    protected function modelNumber(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->model_number);
    }

    protected function condition(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->condition);
    }

    protected function cost(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->cost);
    }

    protected function additionalCost(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->additional_cost);
    }

    protected function cardPrice(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->card_price);
    }

    protected function sellPrice(): Attribute
    {
        return Attribute::get(fn () => $this->unit_price);
    }

    protected function warehouse(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->warehouse);
    }

    protected function variantValues(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->variantValues ?? collect());
    }

    protected function images(): Attribute
    {
        return Attribute::get(fn () => $this->jewelryItem?->images ?? collect());
    }
}
