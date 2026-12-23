<?php

namespace App\Http\Controllers;

use App\Services\PagePermissionService;
use Illuminate\Support\Collection;

abstract class Controller
{
    /**
     * معرّفات القطع المؤهّلة لزر "طباعة كروت القطع" داخل تفاصيل مستند (فاتورة شراء، سند عرض).
     * تُرجع فارغة لمن لا يملك صفحة طباعة الكروت، وللمسودات لأن القطع ما تُنشأ إلا بالترحيل.
     *
     * القرار نفسه الذي يفرضه middleware CheckPagePermission على راوت الشاشة (canAccessRoute)،
     * حتى لا يُعرض زر يفتح 403.
     *
     * @param  Collection<int, object>  $lines  أسطر المستند (لها jewelry_item_id)
     * @return array<int, int>
     */
    protected function cardPrintItemIds(Collection $lines): array
    {
        if (! app(PagePermissionService::class)->canAccessRoute(current_employee(), 'print-cards.index')) {
            return [];
        }

        return $lines->pluck('jewelry_item_id')->filter()->map(fn ($id) => (int) $id)->values()->all();
    }
}
