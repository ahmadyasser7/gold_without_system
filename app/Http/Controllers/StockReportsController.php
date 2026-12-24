<?php

namespace App\Http\Controllers;

use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Services\EmployeeScopeService;
use App\Support\V2StockReports;
use Illuminate\Http\Request;

/** صفحات قراءة فقط لقسم المخزون: أرصدة المخزون، حركة القطع، دوران المخزون. لا تكتب شيئًا. */
class StockReportsController extends Controller
{
    private function allowedWarehouseIds(): ?array
    {
        return app(EmployeeScopeService::class)->allowedWarehouseIds();
    }

    public function balances(Request $request)
    {
        abort_unless(ui_v2(), 404); // لا نسخة قديمة لهذه الصفحة
        $warehouses = app(EmployeeScopeService::class)->warehouses();
        $f = ['warehouse_id' => $request->query('warehouse_id'), 'category_id' => $request->query('category_id')];

        $rows = JewelryItem::query()->where('status', 'in_stock')
            ->when($this->allowedWarehouseIds() !== null, fn ($q) => $q->whereIn('warehouse_id', $this->allowedWarehouseIds()))
            ->when($f['warehouse_id'], fn ($q, $v) => $q->where('warehouse_id', $v))
            ->when($f['category_id'], fn ($q, $v) => $q->where('category_id', $v))
            ->selectRaw('warehouse_id, category_id, COUNT(*) as cnt, COALESCE(SUM(weight_g),0) as weight, COALESCE(SUM(cost),0) as cost, COALESCE(SUM(sell_price),0) as sell')
            ->groupBy('warehouse_id', 'category_id')->get();

        $rep = V2StockReports::balances($rows, $warehouses->pluck('name', 'id'), ProductCategory::pluck('name', 'id'), $f, $warehouses);

        return view('v2.reports.stock-balances', compact('rep'));
    }

    public function movements(Request $request)
    {
        abort_unless(ui_v2(), 404); // لا نسخة قديمة لهذه الصفحة
        $f = [
            'from' => $request->query('from', now()->subDays(30)->toDateString()), 'to' => $request->query('to', now()->toDateString()),
            'type' => $request->query('type'), 'warehouse_id' => $request->query('warehouse_id'), 'q' => trim((string) $request->query('q', '')),
        ];
        $ids = $this->allowedWarehouseIds();
        $query = ItemMovement::query()->with(['item:id,item_code,name,warehouse_id,category_id', 'item.category:id,name'])
            ->whereDate('moved_at', '>=', $f['from'])->whereDate('moved_at', '<=', $f['to'])
            ->when($f['type'], fn ($q, $v) => $q->where('movement_type', $v))
            ->when($ids !== null || $f['warehouse_id'], fn ($q) => $q->whereHas('item', function ($i) use ($ids, $f) {
                if ($ids !== null) {
                    $i->whereIn('warehouse_id', $ids);
                }
                if ($f['warehouse_id']) {
                    $i->where('warehouse_id', $f['warehouse_id']);
                }
            }))
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('ref_no', 'like', '%'.$f['q'].'%')->orWhere('party_name', 'like', '%'.$f['q'].'%')
                ->orWhereHas('item', fn ($i) => $i->where('item_code', 'like', '%'.$f['q'].'%')->orWhere('name', 'like', '%'.$f['q'].'%'))));

        $paginator = $query->orderByDesc('moved_at')->orderByDesc('id')->paginate(50)->withQueryString();
        $rep = V2StockReports::movements($paginator, $f, app(EmployeeScopeService::class)->warehouses());

        return view('v2.reports.item-movements', compact('rep'));
    }

    public function turnover(Request $request)
    {
        abort_unless(ui_v2(), 404); // لا نسخة قديمة لهذه الصفحة
        $f = ['from' => $request->query('from', now()->subDays(90)->toDateString()), 'to' => $request->query('to', now()->toDateString())];
        $ids = $this->allowedWarehouseIds();

        $sold = ItemMovement::query()->whereIn('movement_type', ['sale_out', 'exhibition_sale_out'])
            ->whereDate('moved_at', '>=', $f['from'])->whereDate('moved_at', '<=', $f['to'])
            ->whereHas('item', fn ($i) => $ids !== null ? $i->whereIn('warehouse_id', $ids) : $i)
            ->with('item:id,category_id,cost')->get(['id', 'jewelry_item_id'])
            ->groupBy(fn ($m) => (int) optional($m->item)->category_id);

        $stock = JewelryItem::query()->where('status', 'in_stock')->when($ids !== null, fn ($q) => $q->whereIn('warehouse_id', $ids))
            ->selectRaw('category_id, COUNT(*) as cnt, COALESCE(SUM(cost),0) as cost')->groupBy('category_id')->get()->keyBy('category_id');

        $rep = V2StockReports::turnover($sold, $stock, ProductCategory::pluck('name', 'id'), $f);

        return view('v2.reports.stock-turnover', compact('rep'));
    }
}
