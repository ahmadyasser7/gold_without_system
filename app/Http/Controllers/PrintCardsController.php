<?php

namespace App\Http\Controllers;

use App\Models\CardDesign;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\Printer;
use App\Models\ProductVariantDefinition;
use App\Models\PurchaseInvoice;
use App\Services\ZplLabelGenerator;
use App\Support\CardDesignFields;
use App\Support\JewelryItemPayload;
use App\Support\TenantRule;
use Endroid\QrCode\Builder\Builder as QrBuilder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorSVG;

class PrintCardsController extends Controller
{
    public function index(Request $request)
    {
        $cardDesigns = CardDesign::where('is_active', true)->orderBy('name')->get();
        $defaultDesignId = optional($cardDesigns->firstWhere('is_default', true) ?? $cardDesigns->first())->id;

        $printers = Printer::where('is_active', true)->orderBy('name')->get();
        $defaultPrinterId = optional($printers->firstWhere('is_default', true) ?? $printers->first())->id;

        // قطع مُعبّأة مسبقًا (زر "طباعة كروت القطع" بفاتورة شراء أو سند عرض) — تُفتح الشاشة
        // وقائمتها جاهزة، ويظل بإمكان المستخدم حذف قطعة أو إضافة غيرها قبل الطباعة.
        $preselectedItems = $this->preselectedItems($request);

        return view('print-cards.index', compact(
            'cardDesigns', 'defaultDesignId', 'printers', 'defaultPrinterId', 'preselectedItems'
        ));
    }

    /**
     * مستندات تحمل قطعًا للطباعة منها (فواتير شراء + سندات عرض مرحّلة) مع عدد قطع كل مستند —
     * يملأ قسم "اختيار القطع من الفواتير" بصفحة الطباعة. آخر 40 مستندًا (الأحدث أولًا)، والبحث للأقدم.
     */
    public function documents(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $limit = 1000;

        $invoices = PurchaseInvoice::query()
            ->where('status', 'posted')
            ->with(['customer', 'supplier'])
            ->when($term !== '', fn ($query) => $query->where(function ($w) use ($term) {
                $w->where('invoice_no', 'like', "%{$term}%")
                    ->orWhere('walk_in_name', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$term}%"));
            }))
            ->orderByDesc('invoice_date')->orderByDesc('id')
            ->limit($limit)->get();

        $vouchers = OfferVoucher::query()
            ->where('status', 'posted')
            ->with(['customer', 'supplier'])
            ->when($term !== '', fn ($query) => $query->where(function ($w) use ($term) {
                $w->where('voucher_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$term}%"));
            }))
            ->orderByDesc('voucher_date')->orderByDesc('id')
            ->limit($limit)->get();

        $invoiceCounts = $this->itemCounts('purchase_invoice_lines', 'purchase_invoice_line_id', 'purchase_invoice_id', $invoices->pluck('id'));
        $voucherCounts = $this->itemCounts('offer_voucher_lines', 'offer_voucher_line_id', 'offer_voucher_id', $vouchers->pluck('id'));

        $rows = $invoices->map(fn (PurchaseInvoice $i) => [
            'type' => 'invoice',
            'type_label' => 'فاتورة شراء',
            'id' => $i->id,
            'number' => $i->invoice_no,
            'date' => $i->invoice_date?->toDateString(),
            'party' => $i->partyName(),
            'total' => (int) ($invoiceCounts[$i->id]->total ?? 0),
            'in_stock' => (int) ($invoiceCounts[$i->id]->in_stock ?? 0),
        ])->concat($vouchers->map(fn (OfferVoucher $v) => [
            'type' => 'offer',
            'type_label' => 'سند عرض',
            'id' => $v->id,
            'number' => $v->voucher_no,
            'date' => $v->voucher_date?->toDateString(),
            'party' => $v->partyName(),
            'total' => (int) ($voucherCounts[$v->id]->total ?? 0),
            'in_stock' => (int) ($voucherCounts[$v->id]->in_stock ?? 0),
        ]))
            ->filter(fn (array $row) => $row['total'] > 0)
            ->sortByDesc(fn (array $row) => ($row['date'] ?? '').'|'.str_pad((string) $row['id'], 10, '0', STR_PAD_LEFT))
            ->values()
            ->take($limit)
            ->all();

        return response()->json($rows);
    }

    /**
     * قطع المستندات المحددة بصيغة JewelryItemPayload (نفس شكل البحث) لإضافتها لقائمة الطباعة.
     * POST لا GET: عشرات المستندات = مئات القطع، ومعرّفاتها قد تتجاوز حدّ طول الرابط.
     */
    public function documentItems(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => ['nullable', 'array'],
            'invoice_ids.*' => ['integer', TenantRule::exists('purchase_invoices')],
            'offer_ids' => ['nullable', 'array'],
            'offer_ids.*' => ['integer', TenantRule::exists('offer_vouchers')],
            'only_in_stock' => ['nullable', 'boolean'],
        ]);

        $invoiceIds = collect($validated['invoice_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $offerIds = collect($validated['offer_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        abort_if($invoiceIds->isEmpty() && $offerIds->isEmpty(), 422, 'حدّد مستندًا واحدًا على الأقل.');

        $onlyInStock = (bool) ($validated['only_in_stock'] ?? true);
        $cap = 3000;

        $query = JewelryItem::query()
            ->where(function ($w) use ($invoiceIds, $offerIds) {
                if ($invoiceIds->isNotEmpty()) {
                    $w->whereHas('purchaseInvoiceLine', fn ($l) => $l->whereIn('purchase_invoice_id', $invoiceIds));
                }
                if ($offerIds->isNotEmpty()) {
                    $method = $invoiceIds->isNotEmpty() ? 'orWhereHas' : 'whereHas';
                    $w->{$method}('offerVoucherLine', fn ($l) => $l->whereIn('offer_voucher_id', $offerIds));
                }
            })
            ->when($onlyInStock, fn ($q) => $q->where('status', 'in_stock'));

        $total = (clone $query)->count();

        $items = $query
            ->with(array_merge(JewelryItemPayload::RELATIONS, JewelryItemPayload::PARTY_RELATIONS))
            ->orderBy('id')
            ->limit($cap)
            ->get()
            // ترتيب مجموعات القطع بترتيب اختيار المستندات (ثم تسلسل القطعة) بدل ترتيب القاعدة
            ->sortBy(function (JewelryItem $item) use ($invoiceIds, $offerIds) {
                $position = $item->purchaseInvoiceLine
                    ? $invoiceIds->search((int) $item->purchaseInvoiceLine->purchase_invoice_id)
                    : 1000 + (int) $offerIds->search((int) optional($item->offerVoucherLine)->offer_voucher_id);

                return sprintf('%06d-%010d', (int) $position, $item->id);
            })
            ->values()
            ->map(fn (JewelryItem $item) => JewelryItemPayload::from($item));

        return response()->json([
            'items' => $items,
            'count' => $items->count(),
            'total' => $total,
            'truncated' => $total > $cap,
        ]);
    }

    /**
     * عدد قطع كل مستند (الكلي والمتاح بالمخزون) — استعلام واحد مجمّع بدل استعلام لكل مستند.
     */
    private function itemCounts(string $lineTable, string $itemLineColumn, string $documentColumn, $documentIds)
    {
        if ($documentIds->isEmpty()) {
            return collect();
        }

        return JewelryItem::query()
            ->join($lineTable.' as l', 'l.id', '=', 'jewelry_items.'.$itemLineColumn)
            ->whereIn('l.'.$documentColumn, $documentIds)
            ->selectRaw('l.'.$documentColumn.' as doc_id, COUNT(*) as total, SUM(CASE WHEN jewelry_items.status = ? THEN 1 ELSE 0 END) as in_stock', ['in_stock'])
            ->groupBy('l.'.$documentColumn)
            ->get()
            ->keyBy('doc_id');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function preselectedItems(Request $request): Collection
    {
        $ids = collect($request->query('item_ids', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        // JewelryItem مقيّد تلقائيًا بمساحة العمل الحالية (BelongsToWorkspace)، فمعرّف قطعة من شركة أخرى لا يظهر
        return JewelryItem::whereIn('id', $ids)
            ->with(array_merge(JewelryItemPayload::RELATIONS, JewelryItemPayload::PARTY_RELATIONS))
            ->get()
            ->sortBy(fn ($item) => $ids->search($item->id))
            ->values()
            ->map(fn ($item) => JewelryItemPayload::from($item));
    }

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'design_id' => ['required', TenantRule::exists('card_designs')],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', TenantRule::exists('jewelry_items')],
        ]);

        $design = CardDesign::findOrFail($validated['design_id']);
        $items = JewelryItem::whereIn('id', $validated['item_ids'])
            ->with('category', 'warehouse', 'variantValues.definition')
            ->get()
            ->sortBy(fn ($item) => array_search($item->id, $validated['item_ids']))
            ->values();

        $elements = collect($design->elements())->sortBy('z_index')->values();
        $variantDefinitions = ProductVariantDefinition::all();
        $itemFieldValues = $items->mapWithKeys(fn ($item) => [$item->id => CardDesignFields::valuesFor($item, $variantDefinitions)]);
        $codeImages = $this->generateCodeImages($items, $elements, $itemFieldValues);

        return view('print.card-tags', compact('design', 'items', 'elements', 'itemFieldValues', 'codeImages'));
    }

    /**
     * يبني نص ZPL خام لطباعة مباشرة عبر Zebra Browser Print (بدل مربع طباعة المتصفح) —
     * يُستهلك من جافاسكربت بصفحة print-cards.index عبر fetch() ثم device.send().
     */
    public function zpl(Request $request, ZplLabelGenerator $generator)
    {
        $validated = $request->validate([
            'design_id' => ['required', TenantRule::exists('card_designs')],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', TenantRule::exists('jewelry_items')],
            'printer_id' => ['nullable', TenantRule::exists('printers')],
        ]);

        $design = CardDesign::findOrFail($validated['design_id']);
        $items = JewelryItem::whereIn('id', $validated['item_ids'])
            ->with('category', 'warehouse', 'variantValues.definition')
            ->get()
            ->sortBy(fn ($item) => array_search($item->id, $validated['item_ids']))
            ->values();

        $printer = isset($validated['printer_id'])
            ? Printer::find($validated['printer_id'])
            : (Printer::where('is_default', true)->first() ?? Printer::where('is_active', true)->orderBy('id')->first());
        $dpi = $printer->dpi ?? 203;

        $elements = collect($design->elements())->sortBy('z_index')->values()->all();
        $variantDefinitions = ProductVariantDefinition::all();
        $itemFieldValues = $items->mapWithKeys(fn ($item) => [$item->id => CardDesignFields::valuesFor($item, $variantDefinitions)])->all();

        $zpl = $generator->generateBatch($design, $elements, $items, $itemFieldValues, $dpi);

        return response($zpl)->header('Content-Type', 'text/plain; charset=utf-8');
    }

    /**
     * @return array<string, string> مفتاحها "{item_id}_{element_id}"، وقيمتها SVG (باركود) أو data URI (QR)
     */
    private function generateCodeImages($items, $elements, $itemFieldValues): array
    {
        $barcodeGenerator = new BarcodeGeneratorSVG();
        $images = [];

        foreach ($elements as $element) {
            if (! in_array($element['type'], ['barcode', 'qr_code'], true)) {
                continue;
            }

            $fieldKey = $element['props']['field_key'] ?? null;
            if (! $fieldKey) {
                continue;
            }

            foreach ($items as $item) {
                $value = $itemFieldValues[$item->id][$fieldKey] ?? '';
                if ($value === '') {
                    continue;
                }

                $cacheKey = $item->id.'_'.$element['id'];

                if ($element['type'] === 'barcode') {
                    $svg = $barcodeGenerator->getBarcode($value, BarcodeGenerator::TYPE_CODE_128, 1.4, 22);
                    // مكتبة Picqer تُصدر <svg width="X" height="22" ...> بأبعاد بكسل ثابتة على
                    // وسم الـsvg نفسه (مو بس داخل viewBox) — العنصر بالتصميم (card-tags.blade.php)
                    // يُغلَّف بـ<div style="height:{{ $el['height'] }}mm">، لكن ده كان بيأثر على
                    // صندوق الـdiv بس، والـsvg جواه يفضل ثابت 22px بصرف النظر عن ارتفاع العنصر
                    // المُعدَّل بالمصمم — فمهما زاد المستخدم "الطول" بالتصميم، الباركود الفعلي
                    // ما يتحرك. نستبدل width/height الوسم الجذري لـ100% مع إبقاء viewBox كما هو،
                    // فيتمدد تلقائيًا ليملأ حاوية الـdiv (اللي هي فعليًا اللي بتاخد ارتفاع التصميم).
                    // preserveAspectRatio="none" ضروري هنا: بدونه، SVG يحافظ على نسبة العرض
                    // للطول الأصلية (172.2×22) ويحصر الشكل داخل الصندوق بمسافة فاضية حوله بدل
                    // ما يمدّه — يعني تكبير ارتفاع العنصر بالتصميم كان بيزيد فراغ فوق/تحت
                    // الباركود مو طول الأعمدة نفسها. الباركود (بعكس صورة/شعار) بياناته مُشفَّرة
                    // بعرض كل عمود بس، فتمديده رأسيًا بأمان تام بدون ما يفسد قراءته بالسكانر.
                    $images[$cacheKey] = preg_replace('/<svg\s+width="[^"]*"\s+height="[^"]*"/', '<svg width="100%" height="100%" preserveAspectRatio="none"', $svg, 1);
                } else {
                    $images[$cacheKey] = (new QrBuilder(writer: new SvgWriter(), data: $value, size: 300, margin: 4))->build()->getDataUri();
                }
            }
        }

        return $images;
    }
}
