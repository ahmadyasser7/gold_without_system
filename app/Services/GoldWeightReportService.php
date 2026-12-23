<?php

namespace App\Services;

use App\Models\CategoryWeightBalance;
use App\Models\CategoryWeightMovement;
use App\Models\JewelryItem;
use App\Models\PurchaseInvoiceLine;
use App\Models\SalesInvoiceLine;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * حركة الوزن (الذهب/الفضة) حسب العيار: الرصيد الحالي بالمخزون (حالة in_stock فقط)،
 * والوزن المُشترى والمُباع خلال فترة، وصافي الحركة بينهما.
 *
 * يجمع مصدرين: القطع المفردة (JewelryItem وأسطر الفواتير)، ورصيد «الذهب بالوزن» المجمّع
 * (CategoryWeightBalance وحركاته CategoryWeightMovement) الذي تعمل به مساحات الوزن ولا تظهر فيه قطع مفردة.
 */
class GoldWeightReportService
{
    /**
     * @param  array{date_from?: ?string, date_to?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $stockByKarat = JewelryItem::where('status', 'in_stock')
            ->select('karat')
            ->selectRaw('SUM(weight_g) as total_weight')
            ->selectRaw('COUNT(*) as items_count')
            ->groupBy('karat')
            ->get()
            ->keyBy('karat');

        $purchasedByKarat = PurchaseInvoiceLine::whereHas('purchaseInvoice', function ($q) use ($dateFrom, $dateTo) {
            $q->where('status', 'posted');
            if ($dateFrom) {
                $q->whereDate('posted_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $q->whereDate('posted_at', '<=', $dateTo);
            }
        })
            ->select('karat')
            ->selectRaw('SUM(weight_g) as total_weight')
            ->groupBy('karat')
            ->get()
            ->keyBy('karat');

        $soldByKarat = SalesInvoiceLine::whereHas('salesInvoice', function ($q) use ($dateFrom, $dateTo) {
            $q->where('status', 'posted');
            if ($dateFrom) {
                $q->whereDate('posted_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $q->whereDate('posted_at', '<=', $dateTo);
            }
        })
            ->with('jewelryItem')
            ->get()
            ->groupBy(fn ($l) => optional($l->jewelryItem)->karat)
            ->filter(fn ($group, $karat) => $karat !== null)
            ->map(fn ($group) => round((float) $group->sum(fn ($l) => (float) optional($l->jewelryItem)->weight_g), 3));

        $pool = $this->weightPoolByKarat($dateFrom, $dateTo);

        $karats = collect()
            ->merge($stockByKarat->keys())
            ->merge($purchasedByKarat->keys())
            ->merge($soldByKarat->keys())
            ->merge(array_keys($pool['stock']))
            ->merge(array_keys($pool['purchased']))
            ->merge(array_keys($pool['sold']))
            ->unique()
            ->filter(fn ($k) => $k !== null)
            ->sortDesc()
            ->values();

        $rows = $karats->map(function ($karat) use ($stockByKarat, $purchasedByKarat, $soldByKarat, $pool) {
            $stock = $stockByKarat->get($karat);
            $purchasedWeight = round((float) ($purchasedByKarat->get($karat)->total_weight ?? 0) + ($pool['purchased'][$karat] ?? 0), 3);
            $soldWeight = round((float) ($soldByKarat->get($karat) ?? 0) + ($pool['sold'][$karat] ?? 0), 3);

            return [
                'karat' => $karat,
                'stock_weight' => round((float) ($stock->total_weight ?? 0) + ($pool['stock'][$karat] ?? 0), 3),
                'stock_items' => (int) ($stock->items_count ?? 0),
                'purchased_weight' => $purchasedWeight,
                'sold_weight' => $soldWeight,
                'net_weight' => round($purchasedWeight - $soldWeight, 3),
            ];
        })
            // لا نعرض عيارًا بلا أي رصيد أو حركة (مثل «غير محدد» الفارغ).
            ->filter(fn (array $r) => $r['stock_weight'] != 0.0 || $r['stock_items'] > 0 || $r['purchased_weight'] != 0.0 || $r['sold_weight'] != 0.0)
            ->values();

        $summary = [
            'stock_weight' => round((float) $rows->sum('stock_weight'), 3),
            'stock_items' => (int) $rows->sum('stock_items'),
            'purchased_weight' => round((float) $rows->sum('purchased_weight'), 3),
            'sold_weight' => round((float) $rows->sum('sold_weight'), 3),
            'net_weight' => round((float) $rows->sum('net_weight'), 3),
        ];

        return ['summary' => $summary, 'rows' => $rows];
    }

    /**
     * «الذهب بالوزن»: الرصيد الحالي لكل عيار من category_weight_balances، والمُشترى = دخول الشراء − مرتجع الشراء،
     * والمُباع = خروج البيع − مرتجع البيع، ضمن الفترة (moved_at). الرصيد الافتتاحي ضمن الرصيد الحالي وليس ضمن مشتريات الفترة.
     *
     * @return array{stock: array<int, float>, purchased: array<int, float>, sold: array<int, float>}
     */
    private function weightPoolByKarat(?string $dateFrom, ?string $dateTo): array
    {
        $stock = [];
        foreach (CategoryWeightBalance::with('category')->get() as $balance) {
            $karat = $balance->category?->karat;
            if ($karat === null) {
                continue;
            }
            $stock[$karat] = round(($stock[$karat] ?? 0) + (float) $balance->weight_grams, 3);
        }

        $query = CategoryWeightMovement::query()
            ->whereIn('movement_type', ['purchase_in', 'purchase_return_out', 'sale_out', 'sales_return_in'])
            ->with('category');
        if ($dateFrom) {
            $query->whereDate('moved_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('moved_at', '<=', $dateTo);
        }

        $purchased = [];
        $sold = [];
        foreach ($query->get() as $movement) {
            $karat = $movement->category?->karat;
            if ($karat === null) {
                continue;
            }
            $w = (float) $movement->weight_g;
            match ($movement->movement_type) {
                'purchase_in' => $purchased[$karat] = ($purchased[$karat] ?? 0) + $w,
                'purchase_return_out' => $purchased[$karat] = ($purchased[$karat] ?? 0) - $w,
                'sale_out' => $sold[$karat] = ($sold[$karat] ?? 0) + $w,
                'sales_return_in' => $sold[$karat] = ($sold[$karat] ?? 0) - $w,
            };
        }

        return ['stock' => $stock, 'purchased' => $purchased, 'sold' => $sold];
    }

    public const ROWS_COLUMNS = [
        'karat' => 'العيار',
        'stock_weight' => 'الرصيد الحالي (جم)',
        'stock_items' => 'عدد القطع بالمخزون',
        'purchased_weight' => 'مشتريات الفترة (جم)',
        'sold_weight' => 'مبيعات الفترة (جم)',
        'net_weight' => 'صافي الحركة (جم)',
    ];

    /**
     * @param  ?array<int, string>  $columns
     */
    public function exportExcel(array $data, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('حركة الوزن');

        ReportExcelHelper::writeFilteredSheet($sheet, self::ROWS_COLUMNS, $data['rows'], $columns);

        return $spreadsheet;
    }
}
