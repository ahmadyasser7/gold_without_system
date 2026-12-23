<?php

namespace App\Services;

use App\Models\Exhibition;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ExhibitionReportService
{
    /**
     * @param  array{date_from?: ?string, date_to?: ?string, status?: ?string, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $status = $filters['status'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Exhibition::with('products', 'sales', 'expenses');
        if ($dateFrom) {
            $query->whereDate('start_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('start_date', '<=', $dateTo);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%"));
        }

        $exhibitions = $query->orderBy('start_date')->orderBy('id')->get();

        $rows = $exhibitions->map(function (Exhibition $ex) {
            $itemsSent = (int) $ex->products->sum('quantity');
            $itemsSold = (int) $ex->products->sum('sold_quantity');
            $itemsReturned = (int) $ex->products->sum('returned_quantity');
            $costSold = round((float) $ex->products->sum(fn ($p) => (float) $p->cost_price * (int) $p->sold_quantity), 2);
            $revenue = round((float) $ex->sales->where('status', 'posted')->sum('total'), 2);
            $expenses = round((float) $ex->expenses->where('status', 'posted')->sum(fn ($e) => $e->total()), 2);

            return [
                'id' => $ex->id,
                'code' => $ex->code,
                'name' => $ex->name,
                'city' => $ex->city,
                'start_date' => optional($ex->start_date)->format('Y-m-d'),
                'end_date' => optional($ex->end_date)->format('Y-m-d'),
                'status' => $ex->statusLabel(),
                'items_sent' => $itemsSent,
                'items_sold' => $itemsSold,
                'items_returned' => $itemsReturned,
                'items_remaining' => max(0, $itemsSent - $itemsSold - $itemsReturned),
                'revenue' => $revenue,
                'cost_sold' => $costSold,
                'expenses' => $expenses,
                'profit' => round($revenue - $costSold - $expenses, 2),
            ];
        })->values();

        $summary = [
            'exhibitions_count' => $rows->count(),
            'items_sent' => (int) $rows->sum('items_sent'),
            'items_sold' => (int) $rows->sum('items_sold'),
            'revenue' => round((float) $rows->sum('revenue'), 2),
            'cost_sold' => round((float) $rows->sum('cost_sold'), 2),
            'expenses' => round((float) $rows->sum('expenses'), 2),
            'profit' => round((float) $rows->sum('profit'), 2),
        ];

        return ['summary' => $summary, 'rows' => $rows];
    }

    public const ROWS_COLUMNS = [
        'code' => 'الكود',
        'name' => 'اسم المعرض',
        'city' => 'المدينة',
        'start_date' => 'تاريخ البداية',
        'end_date' => 'تاريخ النهاية',
        'status' => 'الحالة',
        'items_sent' => 'قطع مرسلة',
        'items_sold' => 'قطع مباعة',
        'items_returned' => 'قطع مرتجعة',
        'items_remaining' => 'قطع متبقية',
        'revenue' => 'المبيعات',
        'cost_sold' => 'تكلفة المباع',
        'expenses' => 'المصاريف',
        'profit' => 'صافي الربح',
    ];

    /**
     * @param  ?array<int, string>  $columns
     */
    public function exportExcel(array $data, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('تقرير المعارض');

        ReportExcelHelper::writeFilteredSheet($sheet, self::ROWS_COLUMNS, $data['rows'], $columns);

        return $spreadsheet;
    }
}
