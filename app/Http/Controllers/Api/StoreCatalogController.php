<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JewelryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoreCatalogController extends Controller
{
    /**
     * كتالوج القطع المعروضة بالمتجر الإلكتروني فقط (بدون أي حقول تكلفة داخلية حساسة).
     */
    public function index()
    {
        $items = JewelryItem::with(['category', 'images', 'variantValues.definition'])
            ->where('show_in_store', true)
            ->where('is_private', false)
            ->where('status', 'in_stock')
            ->orderByDesc('id')
            ->paginate(50);

        return response()->json($items->through(fn (JewelryItem $item) => $this->payload($item)));
    }

    /**
     * بحث للقراءة فقط عن قطعة بنظام الفرع (رقم الصنف أو الاسم أو الرقم الإضافي) لشاشة «إضافة منتج» بالمتجر.
     * يُرجع القطع غير الخاصة والموجودة بالمخزون، مع `show_in_store` ليعرف المتجر هل القطعة معلّمة للعرض.
     * ما يُعلَّم للمتجر يُعلَّم من نظام الشركة فقط (لا كتابة من هنا).
     */
    public function search(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json(['data' => []]);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $items = JewelryItem::with(['category', 'images', 'variantValues.definition'])
            ->where('is_private', false)
            ->where('status', 'in_stock')
            ->where(fn ($q) => $q
                ->where('item_code', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('extra_number', 'like', $like))
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return response()->json([
            // القطعة غير المعلّمة للمتجر لا يحتاج المتجر منها إلا ما يعرضه للتنبيه: نمنع خروج التكلفة والوزن والوصف والصور.
            'data' => $items->map(function (JewelryItem $item) {
                $row = $this->payload($item) + ['show_in_store' => (bool) $item->show_in_store];

                return $item->show_in_store
                    ? $row
                    : array_intersect_key($row, array_flip(['id', 'item_code', 'extra_number', 'name', 'category', 'sell_price', 'show_in_store']));
            })->values(),
        ]);
    }

    /**
     * تصفّح «منتجات النظام» للوحة المتجر: كل قطعة متوفرة بالمخزون وغير خاصة (معلّمة للمتجر أو لا)، للقراءة فقط.
     * تتضمن التكلفة (cost_floor) لمدير المتجر وحده؛ المتجر يخفيها عن العميل ولا يعدّلها. اختياريًا q للبحث بالكود/الاسم/الرقم الإضافي.
     */
    public function browse(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        $query = JewelryItem::with(['category', 'images', 'variantValues.definition'])
            ->where('is_private', false)
            ->where('status', 'in_stock');

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(fn ($q) => $q
                ->where('item_code', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('extra_number', 'like', $like));
        }

        $items = $query->orderByDesc('id')->paginate(24);

        return response()->json($items->through(fn (JewelryItem $item) => $this->payload($item) + ['show_in_store' => (bool) $item->show_in_store]));
    }

    /**
     * حالة قطع محددة (بمعرّفاتها) لمزامنة قطع المتجر: هل ما زالت متوفرة، وتكلفتها ورقمها الإضافي الحاليان.
     * القطعة غير الموجودة بالنتيجة محذوفة من النظام. حد أقصى 200 معرّف بالطلب.
     */
    public function state(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->take(200)->values();

        $rows = JewelryItem::whereIn('id', $ids)->get()->map(fn (JewelryItem $item) => [
            'id' => $item->id,
            'available' => $item->status === 'in_stock' && ! $item->is_private,
            'status' => $item->status,
            'cost_floor' => (float) $item->total_cost,
            'extra_number' => $item->extra_number,
        ]);

        return response()->json(['data' => $rows->values()]);
    }

    private function payload(JewelryItem $item): array
    {
        return [
            'id' => $item->id,
            'item_code' => $item->item_code,
            // الرقم الإضافي: نص حر داخلي يعرضه المتجر باللوحة فقط بجانب كود القطعة (لا يُعرض للعميل).
            'extra_number' => $item->extra_number,
            'name' => $item->name ?: optional($item->category)->name,
            'category' => optional($item->category)->name,
            'sell_price' => (float) $item->sell_price,
            // الحد الأدنى لأي خصم بالمتجر = تكلفة القطعة (التكلفة + التكلفة الإضافية). لا يُعرض للعميل أبدًا؛
            // يستعمله المتجر داخليًا لمنع أي عرض يبيع القطعة بأقل من تكلفتها.
            'cost_floor' => (float) $item->total_cost,
            'karat' => $item->karat,
            'weight_g' => $item->weight_g !== null ? (float) $item->weight_g : null,
            'is_featured' => (bool) $item->is_featured,
            'description' => $item->description,
            'variants' => $item->variantValues
                ->map(fn ($v) => ['label' => optional($v->definition)->name, 'value' => $v->value])
                ->filter(fn ($v) => $v['label'])
                ->values(),
            'images' => $item->images->map(fn ($i) => Storage::disk('public')->url($i->path))->values(),
        ];
    }
}
