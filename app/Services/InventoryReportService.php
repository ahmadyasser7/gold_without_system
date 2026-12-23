<?php

namespace App\Services;

use App\Models\JewelryItem;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class InventoryReportService
{
    /**
     * @param  array{category_id?: ?int, warehouse_id?: ?int, status?: ?string, search?: ?string, per_page?: ?int, allowed_warehouse_ids?: ?array}  $filters
     */
    public function build(array $filters): array
    {
        $categoryId = $filters['category_id'] ?? null;
        $warehouseId = $filters['warehouse_id'] ?? null;
        $status = $filters['status'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));
        $allowedWarehouseIds = $filters['allowed_warehouse_ids'] ?? null;
        $perPage = in_array((int) ($filters['per_page'] ?? 0), [20, 50, 75, 100, 150, 200], true)
            ? (int) $filters['per_page']
            : 20;

        $query = JewelryItem::with('category', 'warehouse', 'images', 'variantValues.definition');
        if ($allowedWarehouseIds !== null) {
            $query->whereIn('warehouse_id', $allowedWarehouseIds);
        }
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('item_code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('extra_number', 'like', "%{$search}%")
                ->orWhere('model_number', 'like', "%{$search}%"));
        }

        $allItems = (clone $query)->orderBy('id')->get();

        $totalCostValue = round((float) $allItems->sum('cost'), 2);
        $totalSellValue = round((float) $allItems->sum('sell_price'), 2);
        $expectedProfit = round($totalSellValue - $totalCostValue, 2);

        $statusBreakdown = $allItems->groupBy('status')
            ->map(fn ($group, $key) => ['status' => $key, 'label' => $group->first()->statusLabel(), 'count' => $group->count(), 'value' => round((float) $group->sum('cost'), 2)])
            ->values();

        $categoryBreakdown = $allItems->groupBy(fn ($i) => optional($i->category)->name ?? '—')
            ->map(fn ($group, $name) => ['name' => $name, 'count' => $group->count(), 'value' => round((float) $group->sum('cost'), 2)])
            ->sortByDesc('value')
            ->values();

        $warehouseBreakdown = $allItems->groupBy(fn ($i) => optional($i->warehouse)->name ?? '—')
            ->map(fn ($group, $name) => ['name' => $name, 'count' => $group->count(), 'value' => round((float) $group->sum('cost'), 2)])
            ->sortByDesc('value')
            ->values();

        $noPriceIssues = $allItems->filter(fn ($i) => (float) $i->sell_price <= 0)->values();
        $belowCostIssues = $allItems->filter(fn ($i) => (float) $i->sell_price > 0 && (float) $i->sell_price < (float) $i->cost)->values();

        $items = $query->orderBy('id')->paginate($perPage)->withQueryString();

        return [
            'summary' => [
                'total_items' => $allItems->count(),
                'total_cost_value' => $totalCostValue,
                'total_sell_value' => $totalSellValue,
                'expected_profit' => $expectedProfit,
                'expected_margin_percent' => $totalSellValue > 0 ? round($expectedProfit / $totalSellValue * 100, 1) : 0.0,
                'total_weight_g' => round((float) $allItems->sum('weight_g'), 3),
            ],
            'status_breakdown' => $statusBreakdown,
            'category_breakdown' => $categoryBreakdown,
            'warehouse_breakdown' => $warehouseBreakdown,
            'no_price_issues' => $noPriceIssues,
            'below_cost_issues' => $belowCostIssues,
            'items' => $items,
            'items_all' => $allItems,
        ];
    }

    public const ITEMS_COLUMNS = [
        'item_code' => 'كود القطعة',
        'name' => 'الاسم',
        'category' => 'الصنف',
        'warehouse' => 'المستودع',
        'karat' => 'العيار',
        'weight_g' => 'الوزن',
        'cost' => 'التكلفة',
        'sell_price' => 'سعر البيع',
        'status' => 'الحالة',
    ];

    /** أعمدة ورقة/طباعة «القطع»: بلا «سعر البيع» (يُعرض التكلفة وحدها) في مساحات العمل عدا الرئيسية. */
    public static function itemsColumns(): array
    {
        return hide_sell_price()
            ? array_diff_key(self::ITEMS_COLUMNS, ['sell_price' => true])
            : self::ITEMS_COLUMNS;
    }

    /**
     * @param  ?array<int, string>  $sections  أقسام: overview, items, status_breakdown, issues
     * @param  ?array<int, string>  $columns  أعمدة ورقة "القطع" فقط
     */
    public function exportExcel(array $data, ?array $sections = null, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        if (ReportExcelHelper::sectionEnabled($sections, 'overview')) {
            $overview = $spreadsheet->createSheet();
            $overview->setRightToLeft(true);
            $overview->setTitle('نظرة عامة');
            $summary = $data['summary'];
            ReportExcelHelper::writeSheet($overview, ['البند', 'القيمة'], [
                ['إجمالي عدد القطع', $summary['total_items']],
                ['إجمالي قيمة التكلفة', $summary['total_cost_value']],
                ...(hide_sell_price() ? [] : [
                    ['إجمالي قيمة البيع المتوقعة', $summary['total_sell_value']],
                    ['الربح المتوقع', $summary['expected_profit']],
                    ['هامش الربح المتوقع %', $summary['expected_margin_percent']],
                ]),
                ['إجمالي الوزن (جم)', $summary['total_weight_g']],
            ]);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'items')) {
            $itemsSheet = $spreadsheet->createSheet();
            $itemsSheet->setRightToLeft(true);
            $itemsSheet->setTitle('القطع');
            $itemRows = $data['items_all']->map(fn ($i) => [
                'item_code' => $i->item_code,
                'name' => $i->name,
                'category' => optional($i->category)->name,
                'warehouse' => optional($i->warehouse)->name,
                'karat' => $i->karat,
                'weight_g' => (float) $i->weight_g,
                'cost' => (float) $i->cost,
                'sell_price' => (float) $i->sell_price,
                'status' => $i->statusLabel(),
            ]);
            ReportExcelHelper::writeFilteredSheet($itemsSheet, self::itemsColumns(), $itemRows, $columns);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'status_breakdown')) {
            $statusSheet = $spreadsheet->createSheet();
            $statusSheet->setRightToLeft(true);
            $statusSheet->setTitle('حسب الحالة');
            ReportExcelHelper::writeSheet($statusSheet, ['الحالة', 'العدد', 'القيمة'],
                collect($data['status_breakdown'])->map(fn ($s) => [$s['label'], $s['count'], $s['value']])->all());
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'issues')) {
            $issuesSheet = $spreadsheet->createSheet();
            $issuesSheet->setRightToLeft(true);
            $issuesSheet->setTitle('مشاكل التسعير');
            $issueRows = collect($data['no_price_issues'])->map(fn ($i) => [$i->item_code, $i->name, 'بدون سعر بيع'])
                ->concat(collect($data['below_cost_issues'])->map(fn ($i) => [$i->item_code, $i->name, 'سعر البيع أقل من التكلفة']));
            ReportExcelHelper::writeSheet($issuesSheet, ['كود القطعة', 'الاسم', 'المشكلة'], $issueRows->all());
        }

        if ($spreadsheet->getSheetCount() === 0) {
            $empty = $spreadsheet->createSheet();
            $empty->setRightToLeft(true);
            $empty->setTitle('لا توجد بيانات');
            ReportExcelHelper::writeSheet($empty, ['ملاحظة'], [['لم يتم اختيار أي قسم للتصدير']]);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
