<?php

namespace App\Observers;

use App\Jobs\SendStoreWebhookJob;
use App\Models\JewelryItem;

class JewelryItemObserver
{
    private const STORE_RELEVANT_FIELDS = [
        'show_in_store', 'is_private', 'is_featured', 'sell_price', 'status', 'name', 'description',
    ];

    public function created(JewelryItem $item): void
    {
        if ($item->show_in_store) {
            $this->dispatch('item.created', $item);
        }
    }

    public function updated(JewelryItem $item): void
    {
        $wasInStore = (bool) $item->getOriginal('show_in_store');
        if (! $item->show_in_store && ! $wasInStore) {
            return; // القطعة ما لها علاقة بالمتجر لا قبل ولا بعد التعديل
        }

        if (empty(array_intersect(self::STORE_RELEVANT_FIELDS, array_keys($item->getChanges())))) {
            return;
        }

        $this->dispatch('item.updated', $item);
    }

    public function deleted(JewelryItem $item): void
    {
        if ($item->show_in_store) {
            $this->dispatch('item.deleted', $item);
        }
    }

    private function dispatch(string $event, JewelryItem $item): void
    {
        SendStoreWebhookJob::dispatch($event, [
            'id' => $item->id,
            'item_code' => $item->item_code,
            'status' => $item->status,
            'show_in_store' => (bool) $item->show_in_store,
            'sell_price' => (float) $item->sell_price,
        ]);
    }
}
