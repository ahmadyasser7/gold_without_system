<?php

namespace App\Http\Controllers;

use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Stocktake;
use App\Models\Warehouse;
use App\Services\EmployeeScopeService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StocktakeController extends Controller
{
    private const EXPORT_COLUMNS = [
        'item_code' => 'كود القطعة',
        'name' => 'اسم القطعة',
        'category' => 'التصنيف',
        'model_number' => 'الموديل',
        'extra_number' => 'الرقم الإضافي',
        'variants' => 'ملخص المتغيرات',
        'karat' => 'العيار',
        'weight_g' => 'الوزن (جم)',
        'cost' => 'التكلفة',
        'image' => 'صورة القطعة',
        'duplicate_count' => 'عدد مرات التكرار',
    ];

    private const DEFAULT_EXPORT_COLUMNS = [
        'item_code', 'name', 'model_number', 'extra_number', 'variants', 'karat', 'weight_g', 'duplicate_count',
    ];

    public function index()
    {
        $stocktakes = Stocktake::with('warehouse')->withCount('lines')->orderByDesc('created_at')->get();

        return view('stocktakes.index', compact('stocktakes'));
    }

    public function create()
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        $warehouses = Warehouse::withCount(['items as in_stock_items_count' => fn ($q) => $q->where('status', 'in_stock')])
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('id', $allowedWarehouseIds))
            ->orderBy('name')
            ->get();

        $mode = request('mode') === 'checklist' ? 'checklist' : 'manual';

        return view('stocktakes.create', compact('warehouses', 'mode'));
    }

    public function pickableItems(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', TenantRule::exists('warehouses')],
        ]);

        abort_unless(app(EmployeeScopeService::class)->canUseWarehouse((int) $validated['warehouse_id']), 403, 'هذا المستودع خارج نطاق صلاحياتك.');

        $items = JewelryItem::where('warehouse_id', $validated['warehouse_id'])
            ->where('status', 'in_stock')
            ->with(['category', 'images', 'variantValues.definition'])
            ->orderBy('item_code')
            ->get()
            ->map(function ($item) {
                $image = $item->images->first();

                return [
                    'id' => $item->id,
                    'item_code' => $item->item_code,
                    'extra_number' => $item->extra_number,
                    'model_number' => $item->model_number,
                    'name' => $item->name ?: optional($item->category)->name,
                    'karat' => $item->karat,
                    'weight_g' => (float) $item->weight_g,
                    'cost' => (float) $item->cost,
                    'image' => $image ? Storage::url($image->path) : null,
                    'variants' => $item->variantValues
                        ->filter(fn ($v) => optional($v->definition)->name)
                        ->map(fn ($v) => [
                            'label' => $v->definition->name,
                            'value' => $v->value.($v->definition->unit ? ' '.$v->definition->unit : ''),
                        ])->values(),
                ];
            });

        return response()->json(['items' => $items]);
    }

    public function compare(Request $request)
    {
        [$stocktakes, $warehouse, $foundItems, $missingItems, $variantDefs] = $this->resolveComparison($request);

        $dynamicVariantColumns = $variantDefs->mapWithKeys(
            fn ($def) => ['variant:'.$def->id => $def->name.($def->unit ? ' ('.$def->unit.')' : '')]
        );

        return view('stocktakes.compare', compact('stocktakes', 'warehouse', 'foundItems', 'missingItems') + [
            'exportColumns' => self::EXPORT_COLUMNS,
            'defaultExportColumns' => self::DEFAULT_EXPORT_COLUMNS,
            'dynamicVariantColumns' => $dynamicVariantColumns,
        ]);
    }

    public function compareExport(Request $request)
    {
        [, $warehouse, $foundItems, $missingItems, $variantDefs] = $this->resolveComparison($request);

        $dynamicVariantColumns = $variantDefs->mapWithKeys(
            fn ($def) => ['variant:'.$def->id => $def->name.($def->unit ? ' ('.$def->unit.')' : '')]
        )->all();
        $columnLabels = self::EXPORT_COLUMNS + $dynamicVariantColumns;

        $columns = array_values(array_intersect(
            array_keys($columnLabels),
            (array) $request->query('columns', self::DEFAULT_EXPORT_COLUMNS)
        ));
        if (empty($columns)) {
            $columns = self::DEFAULT_EXPORT_COLUMNS;
        }
        $missingColumns = array_values(array_diff($columns, ['duplicate_count']));

        $spreadsheet = new Spreadsheet();

        $this->fillComparisonSheet($spreadsheet->getActiveSheet(), 'القطع المسجلة', $foundItems, $columns, $columnLabels);
        $missingSheet = $spreadsheet->createSheet();
        $this->fillComparisonSheet($missingSheet, 'القطع غير المسجلة', $missingItems->map(fn ($item) => ['item' => $item, 'count' => null]), $missingColumns, $columnLabels);

        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'مقارنة-جرد-'.$warehouse->name.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function resolveComparison(Request $request): array
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', TenantRule::exists('stocktakes')],
        ]);

        $stocktakes = Stocktake::with([
            'warehouse',
            'lines.item.category',
            'lines.item.images',
            'lines.item.variantValues.definition',
        ])->whereIn('id', $validated['ids'])->orderBy('stocktake_no')->get();

        $warehouseIds = $stocktakes->pluck('warehouse_id')->unique();
        abort_if($warehouseIds->count() > 1, 422, 'لا يمكن مقارنة سندات جرد تخص مستودعات مختلفة — اختر سندات لنفس المستودع.');

        $warehouse = $stocktakes->first()->warehouse;

        $grouped = $stocktakes->flatMap->lines->groupBy('jewelry_item_id');

        $foundItems = $grouped
            ->map(fn ($lines) => ['item' => $lines->first()->item, 'count' => $lines->count()])
            ->sortBy(fn ($row) => $row['item']->item_code)
            ->values();

        $missingItems = JewelryItem::where('warehouse_id', $warehouse->id)
            ->where('status', 'in_stock')
            ->whereNotIn('id', $grouped->keys())
            ->with(['category', 'images', 'variantValues.definition'])
            ->orderBy('item_code')
            ->get();

        $variantDefs = $foundItems->pluck('item')->merge($missingItems)
            ->flatMap(fn ($item) => $item->variantValues)
            ->filter(fn ($v) => $v->definition)
            ->pluck('definition')
            ->unique('id')
            ->sortBy('sort_order')
            ->values();

        return [$stocktakes, $warehouse, $foundItems, $missingItems, $variantDefs];
    }

    private function fillComparisonSheet(Worksheet $sheet, string $title, $rows, array $columns, array $columnLabels): void
    {
        $sheet->setRightToLeft(true);
        $sheet->setTitle($title);

        foreach ($columns as $col => $key) {
            $sheet->setCellValue([$col + 1, 1], $columnLabels[$key] ?? $key);
        }
        $sheet->getStyle([1, 1, count($columns), 1])->getFont()->setBold(true);

        $hasImageColumn = in_array('image', $columns, true);

        $rowNum = 2;
        foreach ($rows as $row) {
            foreach ($columns as $col => $key) {
                if ($key === 'image') {
                    $this->embedItemImage($sheet, $row['item'], $col + 1, $rowNum);

                    continue;
                }
                $sheet->setCellValue([$col + 1, $rowNum], $this->resolveExportColumnValue($key, $row['item'], $row['count'] ?? null));
            }
            if ($hasImageColumn) {
                $sheet->getRowDimension($rowNum)->setRowHeight(40);
            }
            $rowNum++;
        }

        foreach ($columns as $col => $key) {
            if ($key === 'image') {
                $sheet->getColumnDimensionByColumn($col + 1)->setWidth(12);

                continue;
            }
            $sheet->getColumnDimensionByColumn($col + 1)->setAutoSize(true);
        }
    }

    private function embedItemImage(Worksheet $sheet, JewelryItem $item, int $col, int $row): void
    {
        $image = $item->images->first();
        if (! $image) {
            return;
        }

        $path = Storage::disk('public')->path($image->path);
        if (! is_file($path)) {
            return;
        }

        $drawing = new Drawing();
        $drawing->setPath($path);
        $drawing->setHeight(36);
        $drawing->setOffsetX(2);
        $drawing->setOffsetY(2);
        $drawing->setCoordinates(Coordinate::stringFromColumnIndex($col).$row);
        $drawing->setWorksheet($sheet);
    }

    private function resolveExportColumnValue(string $key, JewelryItem $item, ?int $duplicateCount)
    {
        if (str_starts_with($key, 'variant:')) {
            $definitionId = (int) substr($key, strlen('variant:'));
            $value = $item->variantValues->first(fn ($v) => $v->variant_definition_id === $definitionId);

            return $value ? $value->value.(optional($value->definition)->unit ? ' '.$value->definition->unit : '') : null;
        }

        return match ($key) {
            'item_code' => $item->item_code,
            'name' => $item->name ?: optional($item->category)->name,
            'category' => optional($item->category)->name,
            'model_number' => $item->model_number,
            'extra_number' => $item->extra_number,
            'variants' => $item->variantValues
                ->filter(fn ($v) => optional($v->definition)->name)
                ->map(fn ($v) => $v->definition->name.': '.$v->value.($v->definition->unit ? ' '.$v->definition->unit : ''))
                ->implode('، '),
            'karat' => $item->karat,
            'weight_g' => (float) $item->weight_g,
            'cost' => (float) $item->cost,
            'duplicate_count' => $duplicateCount,
            default => null,
        };
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', TenantRule::exists('warehouses')],
            'stocktake_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['required', 'integer', TenantRule::exists('jewelry_items')],
        ]);

        $items = JewelryItem::whereIn('id', $validated['item_ids'])->get();

        foreach ($items as $item) {
            abort_if(
                (int) $item->warehouse_id !== (int) $validated['warehouse_id'] || $item->status !== 'in_stock',
                422,
                'القطعة "'.$item->item_code.'" لا تنتمي لهذا المستودع أو لم تعد متوفرة بالمخزون.'
            );
        }

        $stocktake = DB::transaction(function () use ($validated, $items) {
            $stocktake = Stocktake::create([
                'stocktake_no' => Stocktake::nextNumber(),
                'warehouse_id' => $validated['warehouse_id'],
                'stocktake_date' => $validated['stocktake_date'],
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($items as $item) {
                $stocktake->lines()->create(['jewelry_item_id' => $item->id, 'found' => true]);
            }

            return $stocktake;
        });

        return redirect()->route('stocktakes.show', $stocktake)->with('status', 'تم إنشاء الجرد بـ'.$stocktake->lines()->count().' قطعة.');
    }

    public function show(Request $request, Stocktake $stocktake)
    {
        [$lines, $filters] = $this->filteredLines($request, $stocktake);

        $stocktake->load('warehouse');
        $categories = ProductCategory::orderBy('name')->get(['id', 'name']);
        $karats = $stocktake->lines()->join('jewelry_items', 'jewelry_items.id', '=', 'stocktake_lines.jewelry_item_id')
            ->whereNotNull('jewelry_items.karat')->distinct()->orderBy('jewelry_items.karat')->pluck('jewelry_items.karat');
        $totalLines = $stocktake->lines()->count();

        return view('stocktakes.show', compact('stocktake', 'lines', 'filters', 'categories', 'karats', 'totalLines'));
    }

    public function printPreview(Request $request, Stocktake $stocktake)
    {
        [$lines, $filters] = $this->filteredLines($request, $stocktake);
        $stocktake->load('warehouse');

        $columnLabels = self::EXPORT_COLUMNS;
        unset($columnLabels['duplicate_count']);

        return view('stocktakes.print', [
            'stocktake' => $stocktake,
            'rows' => $lines->map(function ($line) use ($columnLabels) {
                $values = [];
                foreach (array_keys($columnLabels) as $key) {
                    $values[$key] = $key === 'image' ? null : $this->resolveExportColumnValue($key, $line->item, null);
                }
                $image = $line->item->images->first();
                $values['image'] = $image ? Storage::url($image->path) : null;

                return $values;
            }),
            'totalWeight' => (float) $lines->sum(fn ($l) => (float) $l->item->weight_g),
            'filters' => $filters,
            'setting' => \App\Models\Setting::current(),
            'columnLabels' => $columnLabels,
            'defaultColumns' => ['item_code', 'name', 'model_number', 'extra_number', 'karat', 'weight_g'],
            'categoryName' => $filters['category_id'] ? ProductCategory::whereKey($filters['category_id'])->value('name') : null,
        ]);
    }

    public function export(Request $request, Stocktake $stocktake)
    {
        [$lines] = $this->filteredLines($request, $stocktake);

        $columnLabels = self::EXPORT_COLUMNS;
        unset($columnLabels['duplicate_count']);
        $columns = array_keys($columnLabels);

        $spreadsheet = new Spreadsheet();
        $this->fillComparisonSheet(
            $spreadsheet->getActiveSheet(),
            'القطع المجرودة',
            $lines->map(fn ($line) => ['item' => $line->item, 'count' => null]),
            $columns,
            $columnLabels
        );
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'جرد-'.$stocktake->stocktake_no.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function filteredLines(Request $request, Stocktake $stocktake): array
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category_id' => $request->query('category_id'),
            'karat' => $request->query('karat'),
        ];

        $lines = $stocktake->lines()
            ->with(['item.category', 'item.images', 'item.variantValues.definition'])
            ->whereHas('item', function ($q) use ($filters) {
                if ($filters['q'] !== '') {
                    $term = '%'.$filters['q'].'%';
                    $q->where(fn ($w) => $w->where('item_code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('model_number', 'like', $term)
                        ->orWhere('extra_number', 'like', $term));
                }
                if ($filters['category_id']) {
                    $q->where('category_id', $filters['category_id']);
                }
                if ($filters['karat']) {
                    $q->where('karat', $filters['karat']);
                }
            })
            ->get()
            ->sortBy(fn ($line) => $line->item->item_code)
            ->values();

        return [$lines, $filters];
    }

    public function addLines(Request $request, Stocktake $stocktake)
    {
        abort_if($stocktake->status !== 'draft', 422, 'هذا الجرد مُرحّل بالفعل.');

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['required', 'integer', TenantRule::exists('jewelry_items')],
        ]);

        $existingIds = $stocktake->lines()->pluck('jewelry_item_id')->all();
        $items = JewelryItem::whereIn('id', $validated['item_ids'])->get();

        foreach ($items as $item) {
            abort_if(
                (int) $item->warehouse_id !== (int) $stocktake->warehouse_id || $item->status !== 'in_stock',
                422,
                'القطعة "'.$item->item_code.'" لا تنتمي لهذا المستودع أو لم تعد متوفرة بالمخزون.'
            );
            abort_if(
                in_array($item->id, $existingIds, true),
                422,
                'القطعة "'.$item->item_code.'" مضافة بالفعل لهذا الجرد.'
            );
        }

        foreach ($items as $item) {
            $stocktake->lines()->create(['jewelry_item_id' => $item->id, 'found' => true]);
        }

        return back()->with('status', 'تمت إضافة '.$items->count().' قطعة للجرد.');
    }

    public function post(Stocktake $stocktake)
    {
        if ($stocktake->status !== 'draft') {
            return back()->with('error', 'هذا الجرد مُرحّل بالفعل.');
        }

        $stocktake->update(['status' => 'posted', 'posted_at' => now()]);

        return redirect()->route('stocktakes.index')->with('status', 'تم ترحيل الجرد.');
    }

    public function cancel(Stocktake $stocktake)
    {
        if ($stocktake->status !== 'draft') {
            return back()->with('error', 'لا يمكن إلغاء جرد مُرحّل.');
        }

        $stocktake->update(['status' => 'canceled']);

        return redirect()->route('stocktakes.index')->with('status', 'تم إلغاء الجرد.');
    }
}
