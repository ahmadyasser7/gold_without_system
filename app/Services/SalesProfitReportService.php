<?php

namespace App\Services;

use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class SalesProfitReportService
{
    /**
     * @param  array{date_from?: ?string, date_to?: ?string, customer_id?: ?int, warehouse_id?: ?int, source_type?: ?string, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $customerId = $filters['customer_id'] ?? null;
        $warehouseId = $filters['warehouse_id'] ?? null;
        $sourceType = $filters['source_type'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $query = SalesInvoice::where('status', 'posted')
            ->with('customer', 'seller')
            ->with(['lines' => function ($query) use ($warehouseId) {
                $query->when($warehouseId, fn ($lineQuery) => $lineQuery->whereHas(
                    'jewelryItem',
                    fn ($itemQuery) => $itemQuery->where('warehouse_id', $warehouseId),
                ))->with(['jewelryItem.warehouse', 'jewelryItem.category']);
            }]);
        if ($dateFrom) {
            $query->whereDate('posted_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('posted_at', '<=', $dateTo);
        }
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }
        if ($warehouseId) {
            $query->whereHas('lines.jewelryItem', fn ($itemQuery) => $itemQuery->where('warehouse_id', $warehouseId));
        }
        if ($sourceType) {
            $query->where('source_type', $sourceType);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('invoice_no', 'like', "%{$search}%")
                ->orWhere('walk_in_name', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
        }

        $invoices = $query->orderBy('posted_at')->orderBy('id')->get();
        $invoiceIds = $invoices->pluck('id');

        $returnsByInvoice = SalesReturn::where('status', 'posted')
            ->whereIn('sales_invoice_id', $invoiceIds)
            ->with(['lines' => function ($query) use ($warehouseId) {
                $query->when($warehouseId, fn ($lineQuery) => $lineQuery->whereHas(
                    'salesInvoiceLine.jewelryItem',
                    fn ($itemQuery) => $itemQuery->where('warehouse_id', $warehouseId),
                ))->with('salesInvoiceLine.jewelryItem.category');
            }])
            ->get()
            ->groupBy('sales_invoice_id');

        $rows = $invoices->map(function ($invoice) use ($returnsByInvoice) {
            $cost = round((float) $invoice->lines->sum(fn ($l) => (float) optional($l->jewelryItem)->cost), 2);
            $tax = round((float) $invoice->lines->sum('line_tax'), 2);
            $lineValue = round((float) $invoice->lines->sum('line_total'), 2);
            // وضع كل سطر (مساحات «وزن» قد تجمع شامل الضريبة وبدونها بفاتورة واحدة)؛ NULL = وضع الفاتورة.
            $inclusiveTax = round((float) $invoice->lines->filter(fn ($l) => ($l->tax_mode ?? $invoice->tax_mode) === 'inclusive')->sum('line_tax'), 2);
            $exclusiveTax = round((float) $invoice->lines->filter(fn ($l) => ($l->tax_mode ?? $invoice->tax_mode) === 'exclusive')->sum('line_tax'), 2);
            $subtotal = round($lineValue - $inclusiveTax, 2);
            $total = round($lineValue + $exclusiveTax, 2);
            $grossProfit = round($subtotal - $cost, 2);
            $margin = $subtotal > 0 ? round($grossProfit / $subtotal * 100, 1) : 0.0;

            // القطع المستعملة تُحتسب بنظام هامش الربح (ضريبة على الفرق بين البيع والتكلفة لا كامل السعر) —
            // نفصلها عن الضريبة العادية لأن إقرار ضريبة القيمة المضافة يطلب الفصل بخانتين منفصلتين.
            $usedLines = $invoice->lines->where('item_condition', 'used');
            $marginTax = round((float) $usedLines->sum('line_tax'), 2);
            $standardTax = round($tax - $marginTax, 2);

            $returns = $returnsByInvoice->get($invoice->id, collect());
            $returnedValue = round((float) $returns->flatMap->lines->sum(fn ($rl) => $rl->salesInvoiceLine ? $rl->salesInvoiceLine->netAmount($invoice->tax_mode) : 0.0), 2);
            $returnedCost = round((float) $returns->flatMap->lines->sum(fn ($rl) => (float) optional($rl->salesInvoiceLine?->jewelryItem)->cost), 2);
            $netProfit = round($grossProfit - ($returnedValue - $returnedCost), 2);

            return [
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'invoice_no' => $invoice->invoice_no,
                'date' => $invoice->posted_at?->format('Y/m/d') ?? $invoice->created_at->format('Y/m/d'),
                'party' => $invoice->partyName(),
                'seller' => $invoice->seller?->label() ?? '—',
                'warehouse' => $invoice->lines->pluck('jewelryItem.warehouse.name')->filter()->unique()->implode('، ') ?: '—',
                'source_type' => $invoice->source_type === 'quotation' ? 'من سند أمانة' : 'مباشر',
                'items_count' => $invoice->lines->count(),
                'used_items_count' => $usedLines->count(),
                'cost' => $cost,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'standard_tax' => $standardTax,
                'margin_tax' => $marginTax,
                'total' => $total,
                'gross_profit' => $grossProfit,
                'margin_percent' => $margin,
                'returned_value' => $returnedValue,
                'returned_cost' => $returnedCost,
                'net_profit' => $netProfit,
            ];
        });

        $dailyMovement = $rows->groupBy('date')
            ->map(fn ($group, $date) => [
                'date' => $date,
                'invoices_count' => $group->count(),
                'subtotal' => round((float) $group->sum('subtotal'), 2),
                'gross_profit' => round((float) $group->sum('gross_profit'), 2),
                'net_profit' => round((float) $group->sum('net_profit'), 2),
            ])
            ->sortKeys()
            ->values();

        $summary = [
            'invoices_count' => $rows->count(),
            'items_count' => (int) $rows->sum('items_count'),
            'used_items_count' => (int) $rows->sum('used_items_count'),
            'subtotal' => round((float) $rows->sum('subtotal'), 2),
            'tax' => round((float) $rows->sum('tax'), 2),
            'standard_tax' => round((float) $rows->sum('standard_tax'), 2),
            'margin_tax' => round((float) $rows->sum('margin_tax'), 2),
            'total' => round((float) $rows->sum('total'), 2),
            'cost' => round((float) $rows->sum('cost'), 2),
            'gross_profit' => round((float) $rows->sum('gross_profit'), 2),
            'returned_value' => round((float) $rows->sum('returned_value'), 2),
            'net_profit' => round((float) $rows->sum('net_profit'), 2),
        ];
        $summary['margin_percent'] = $summary['subtotal'] > 0 ? round($summary['gross_profit'] / $summary['subtotal'] * 100, 1) : 0.0;

        $returns = $this->buildReturns($filters);

        return [
            'summary' => $summary,
            'rows' => $rows,
            'by_category' => $this->categoryBreakdown($invoices, $returnsByInvoice),
            'daily_movement' => $dailyMovement,
            'returns' => $returns['rows'],
            'returns_summary' => $returns['summary'],
        ];
    }

    /**
     * تجميع المبيعات حسب تصنيف القطعة (إضافة لواجهة V2 فقط؛ لا يغيّر أي رقم آخر): نفس تعريف المجموع الفرعي/التكلفة/المرتجع
     * المستخدم بصفوف الفواتير، موزَّعًا على أسطرها، فمجاميعه تساوي مجاميع `summary`.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function categoryBreakdown($invoices, $returnsByInvoice)
    {
        $agg = [];
        $blank = fn (string $name) => ['name' => $name, 'invoices' => [], 'items_count' => 0, 'subtotal' => 0.0, 'cost' => 0.0, 'returned_value' => 0.0, 'returned_cost' => 0.0];
        foreach ($invoices as $invoice) {
            foreach ($invoice->lines as $line) {
                $name = $line->jewelryItem?->category?->name ?: 'بدون تصنيف';
                $inclusive = (($line->tax_mode ?? $invoice->tax_mode) === 'inclusive') ? (float) $line->line_tax : 0.0;
                $agg[$name] ??= $blank($name);
                $agg[$name]['invoices'][$invoice->id] = true;
                $agg[$name]['items_count']++;
                $agg[$name]['subtotal'] += (float) $line->line_total - $inclusive;
                $agg[$name]['cost'] += (float) optional($line->jewelryItem)->cost;
            }
            foreach ($returnsByInvoice->get($invoice->id, collect())->flatMap->lines as $returnLine) {
                $saleLine = $returnLine->salesInvoiceLine;
                if (! $saleLine) {
                    continue;
                }
                $name = $saleLine->jewelryItem?->category?->name ?: 'بدون تصنيف';
                $agg[$name] ??= $blank($name);
                $agg[$name]['returned_value'] += (float) $saleLine->netAmount($invoice->tax_mode);
                $agg[$name]['returned_cost'] += (float) optional($saleLine->jewelryItem)->cost;
            }
        }

        return collect($agg)->map(fn ($a) => [
            'name' => $a['name'],
            'invoices_count' => count($a['invoices']),
            'items_count' => $a['items_count'],
            'subtotal' => round($a['subtotal'], 2),
            'cost' => round($a['cost'], 2),
            'returned_value' => round($a['returned_value'], 2),
            'returned_cost' => round($a['returned_cost'], 2),
        ])->values();
    }

    public const SETTLEMENT_LABELS = [
        'cash_refund' => 'رد نقدي / بنكي',
        'customer_credit' => 'رصيد دائن للعميل',
        'receivable_reversal' => 'عكس ذمة العميل',
        'reopen_reservation' => 'إعادة فتح الحجز',
    ];

    /**
     * مرتجعات المبيعات المُرحّلة، بتاريخ المرتجع نفسه (لا تاريخ الفاتورة الأصلية).
     *
     * @return array{rows: \Illuminate\Support\Collection, summary: array<string, float|int>}
     */
    private function buildReturns(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $customerId = $filters['customer_id'] ?? null;
        $warehouseId = $filters['warehouse_id'] ?? null;
        $sourceType = $filters['source_type'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $returns = SalesReturn::where('status', 'posted')
            ->with(['salesInvoice.customer', 'lines' => function ($query) use ($warehouseId) {
                $query->when($warehouseId, fn ($lineQuery) => $lineQuery->whereHas(
                    'salesInvoiceLine.jewelryItem',
                    fn ($itemQuery) => $itemQuery->where('warehouse_id', $warehouseId),
                ))->with(['salesInvoiceLine.jewelryItem.warehouse']);
            }])
            ->when($dateFrom, fn ($q) => $q->whereDate('return_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('return_date', '<=', $dateTo))
            ->when($customerId, fn ($q) => $q->whereHas('salesInvoice', fn ($i) => $i->where('customer_id', $customerId)))
            ->when($sourceType, fn ($q) => $q->whereHas('salesInvoice', fn ($i) => $i->where('source_type', $sourceType)))
            ->when($warehouseId, fn ($q) => $q->whereHas('lines.salesInvoiceLine.jewelryItem', fn ($i) => $i->where('warehouse_id', $warehouseId)))
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq->where('return_no', 'like', "%{$search}%")
                ->orWhereHas('salesInvoice', fn ($i) => $i->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('walk_in_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")))))
            ->orderBy('return_date')->orderBy('id')
            ->get();

        $rows = $returns->map(function (SalesReturn $return) {
            $invoice = $return->salesInvoice;
            $lines = $return->lines->filter(fn ($l) => $l->salesInvoiceLine);
            $value = round((float) $lines->sum(fn ($l) => $l->salesInvoiceLine->netAmount($invoice?->tax_mode)), 2);
            $tax = round((float) $lines->sum(fn ($l) => (float) $l->salesInvoiceLine->line_tax), 2);
            $cost = round((float) $lines->sum(fn ($l) => (float) optional($l->salesInvoiceLine->jewelryItem)->cost), 2);

            return [
                'return_id' => $return->id,
                'return_no' => $return->return_no,
                'date' => $return->return_date?->format('Y/m/d') ?? '—',
                'invoice_no' => $invoice?->invoice_no ?? '—',
                'party' => $invoice?->partyName() ?? '—',
                'warehouse' => $lines->pluck('salesInvoiceLine.jewelryItem.warehouse.name')->filter()->unique()->implode('، ') ?: '—',
                'items_count' => $lines->count(),
                'settlement' => self::SETTLEMENT_LABELS[$return->settlement_type] ?? (string) $return->settlement_type,
                'reason' => $lines->pluck('reason')->filter()->unique()->implode('، ') ?: '—',
                'value' => $value,
                'tax' => $tax,
                'cost' => $cost,
                // الربح المعكوس: ما فقدناه من الربح بسبب هذا المرتجع (قيمة الإرجاع − تكلفة القطع المُعادة)
                'profit_reversed' => round($value - $cost, 2),
            ];
        })->values();

        return [
            'rows' => $rows,
            'summary' => [
                'returns_count' => $rows->count(),
                'items_count' => (int) $rows->sum('items_count'),
                'value' => round((float) $rows->sum('value'), 2),
                'tax' => round((float) $rows->sum('tax'), 2),
                'cost' => round((float) $rows->sum('cost'), 2),
                'profit_reversed' => round((float) $rows->sum('profit_reversed'), 2),
            ],
        ];
    }

    public const INVOICES_COLUMNS = [
        'invoice_no' => 'رقم الفاتورة',
        'date' => 'التاريخ',
        'party' => 'العميل',
        'warehouse' => 'المستودع',
        'source_type' => 'المصدر',
        'items_count' => 'عدد القطع',
        'used_items_count' => 'عدد القطع المستعملة',
        'cost' => 'التكلفة',
        'subtotal' => 'المجموع الفرعي',
        'tax' => 'الضريبة',
        'standard_tax' => 'ضريبة القطع الجديدة',
        'margin_tax' => 'ضريبة هامش المستعمل',
        'total' => 'الإجمالي',
        'gross_profit' => 'مجمل الربح',
        'margin_percent' => 'الهامش %',
        'returned_value' => 'قيمة المرتجع',
        'net_profit' => 'صافي الربح',
    ];

    /**
     * @param  ?array<int, string>  $sections  أقسام: overview, invoices, daily
     * @param  ?array<int, string>  $columns  أعمدة ورقة "الفواتير" فقط
     */
    public function exportExcel(array $data, ?array $sections = null, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        if (ReportExcelHelper::sectionEnabled($sections, 'overview')) {
            $overview = $spreadsheet->createSheet();
            $overview->setRightToLeft(true);
            $overview->setTitle('نظرة عامة');
            $summary = $data['summary'];
            ReportExcelHelper::writeSheet($overview, ['البند', 'القيمة'], [
                ['عدد الفواتير', $summary['invoices_count']],
                ['عدد القطع', $summary['items_count']],
                ['المجموع الفرعي', $summary['subtotal']],
                ['الضريبة', $summary['tax']],
                ['ضريبة القطع الجديدة', $summary['standard_tax']],
                ['ضريبة هامش المستعمل', $summary['margin_tax']],
                ['الإجمالي', $summary['total']],
                ['التكلفة', $summary['cost']],
                ['مجمل الربح', $summary['gross_profit']],
                ['قيمة المرتجعات', $summary['returned_value']],
                ['صافي الربح', $summary['net_profit']],
                ['هامش الربح %', $summary['margin_percent']],
            ]);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'invoices')) {
            $invoicesSheet = $spreadsheet->createSheet();
            $invoicesSheet->setRightToLeft(true);
            $invoicesSheet->setTitle('الفواتير');
            ReportExcelHelper::writeFilteredSheet($invoicesSheet, self::INVOICES_COLUMNS, $data['rows'], $columns);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'daily')) {
            $dailySheet = $spreadsheet->createSheet();
            $dailySheet->setRightToLeft(true);
            $dailySheet->setTitle('الحركة اليومية');
            ReportExcelHelper::writeSheet($dailySheet, ['التاريخ', 'عدد الفواتير', 'المجموع الفرعي', 'مجمل الربح', 'صافي الربح'],
                $data['daily_movement']->map(fn ($d) => [$d['date'], $d['invoices_count'], $d['subtotal'], $d['gross_profit'], $d['net_profit']])->all());
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'returns')) {
            $returnsSheet = $spreadsheet->createSheet();
            $returnsSheet->setRightToLeft(true);
            $returnsSheet->setTitle('المرتجعات');
            ReportExcelHelper::writeSheet($returnsSheet,
                ['رقم المرتجع', 'التاريخ', 'الفاتورة', 'العميل', 'المستودع', 'عدد القطع', 'طريقة التسوية', 'السبب', 'قيمة المرتجع', 'الضريبة', 'التكلفة', 'الربح المعكوس'],
                ($data['returns'] ?? collect())->map(fn ($r) => [$r['return_no'], $r['date'], $r['invoice_no'], $r['party'], $r['warehouse'], $r['items_count'], $r['settlement'], $r['reason'], $r['value'], $r['tax'], $r['cost'], $r['profit_reversed']])->all());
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
