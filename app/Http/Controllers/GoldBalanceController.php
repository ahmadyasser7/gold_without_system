<?php

namespace App\Http\Controllers;

use App\Models\CategoryWeightBalance;
use App\Models\CategoryWeightMovement;
use App\Services\EmployeeScopeService;

/**
 * شاشة عرض مستقلة لأرصدة الذهب بالوزن (قائمة رئيسية) وسجل الحركة التفصيلي لكل
 * (تصنيف×مستودع) — عرض فقط، بدون أي منطق إنشاء/تعديل جديد. كل البيانات مصدرها
 * CategoryWeightBalance/CategoryWeightMovement الجاهزة أصلًا من مراحل ميزة
 * "الذهب بالوزن" (شراء/بيع/مرتجعات/أمانة). راجع weight-stocktakes (أداة جرد/مقارنة)
 * كمرجع نمط مشابه، وitems.show (سجل حركة القطعة المفردة) كمرجع تصميمي لسجل الحركة.
 */
class GoldBalanceController extends Controller
{
    public function index()
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        $balances = CategoryWeightBalance::with(['category', 'warehouse'])
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('warehouse_id', $allowedWarehouseIds))
            ->get()
            ->sortBy([
                fn ($b) => $b->category->name ?? '',
                fn ($b) => $b->warehouse->name ?? '',
            ])
            ->values();

        $categoryCount = $balances->pluck('product_category_id')->unique()->count();
        $totalWeight = $balances->sum(fn ($b) => (float) $b->weight_grams);
        $totalValue = $balances->sum(fn ($b) => (float) $b->total_cost);

        return view('gold-balances.index', compact('balances', 'categoryCount', 'totalWeight', 'totalValue'));
    }

    /** حركة رصيد ذهب بالوزن (تصنيف + مستودع) لنافذة F3 بفاتورة البيع V2 — قراءة فقط وبنفس نطاق المستودعات المسموح. */
    public function movements(\Illuminate\Http\Request $request)
    {
        $v = $request->validate(['category' => ['required', 'integer'], 'warehouse' => ['required', 'integer']]);
        $allowed = app(EmployeeScopeService::class)->allowedWarehouseIds();
        abort_if($allowed !== null && ! in_array((int) $v['warehouse'], $allowed, true), 403, 'المستودع خارج نطاق صلاحياتك.');

        $moves = CategoryWeightMovement::with('createdByEmployee:id,name')->where('product_category_id', $v['category'])->where('warehouse_id', $v['warehouse'])
            ->orderByDesc('moved_at')->orderByDesc('id')->limit(100)->get();

        return response()->json([
            'movements' => $moves->map(fn ($m) => [
                'date' => optional($m->moved_at)->format('Y/m/d H:i'), 'label' => CategoryWeightMovement::TYPE_LABELS[$m->movement_type][0] ?? $m->movement_type,
                'ref_no' => $m->ref_no, 'party' => $m->party_name, 'weight_g' => (float) $m->weight_g, 'amount' => $m->cost_amount !== null ? (float) $m->cost_amount : null,
                'by' => optional($m->createdByEmployee)->name,
            ])->values(),
        ]);
    }

    public function show(CategoryWeightBalance $balance)
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        abort_if(
            $allowedWarehouseIds !== null && ! in_array((int) $balance->warehouse_id, $allowedWarehouseIds, true),
            403,
            'المستودع خارج نطاق صلاحياتك.'
        );

        $balance->load(['category', 'warehouse']);

        $movements = CategoryWeightMovement::with('createdByEmployee')
            ->where('product_category_id', $balance->product_category_id)
            ->where('warehouse_id', $balance->warehouse_id)
            ->orderByDesc('moved_at')
            ->orderByDesc('id')
            ->get();

        return view('gold-balances.show', compact('balance', 'movements'));
    }
}
