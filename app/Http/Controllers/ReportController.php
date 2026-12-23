<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CommissionReportService;
use App\Services\ConsignmentReportService;
use App\Services\EmployeeScopeService;
use App\Services\ExhibitionReportService;
use App\Services\FinancialReportService;
use App\Services\GoldWeightReportService;
use App\Services\InventoryReportService;
use App\Services\OfferVoucherReportService;
use App\Services\PartyLedgerService;
use App\Services\PurchaseReportService;
use App\Services\ReportExcelHelper;
use App\Services\SalesProfitReportService;
use App\Services\VatReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    /** أقسام تقرير أعمار الديون — المفتاح يُستخدم كقيمة فلتر الطباعة/التصدير. */
    private const AGING_SECTIONS = [
        'suppliers' => 'الموردون',
        'customer_credits' => 'دائنون سندات العرض',
        'customer_debits' => 'مدينون',
    ];

    public function consignment(Request $request, ConsignmentReportService $service)
    {
        $filters = $this->consignmentFilters($request);
        $data = $service->build($filters);
        $customers = Customer::orderBy('name')->get();

        return view('reports.consignment', compact('data', 'filters', 'customers'));
    }

    public function consignmentExport(Request $request, ConsignmentReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'overdue', 'all_vouchers'], true)
            ? $request->query('mode')
            : 'items';

        $data = $service->build($this->consignmentFilters($request));

        return match ($mode) {
            'overview' => $this->consignmentOverviewExport($data),
            'overdue' => $this->consignmentOverdueExport($request, $data),
            'all_vouchers' => $this->download($service->exportExcel($data, ['quotations']), 'تقرير_سندات_الأمانة_سجل_كامل'),
            default => $this->download($service->exportExcel($data, $request->query('sections'), $request->query('columns')), 'تقرير_سندات_الأمانة'),
        };
    }

    private function consignmentOverviewExport(array $data)
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $agingSheet = $spreadsheet->createSheet();
        $agingSheet->setRightToLeft(true);
        $agingSheet->setTitle('حسب الفئة العمرية');
        ReportExcelHelper::writeSheet($agingSheet, ['الفئة العمرية', 'عدد القطع'],
            collect($data['aging_buckets'])->map(fn ($count, $bucket) => [$bucket, $count])->values()->all());

        $statusSheet = $spreadsheet->createSheet();
        $statusSheet->setRightToLeft(true);
        $statusSheet->setTitle('حسب حالة السند');
        ReportExcelHelper::writeSheet($statusSheet, ['الحالة', 'العدد', 'القيمة'],
            collect($data['status_breakdown'])->map(fn ($r) => [$r['label'], $r['count'], $r['value']])->all());

        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_سندات_الأمانة_نظرة_عامة');
    }

    private function consignmentOverdueExport(Request $request, array $data)
    {
        $days = max(1, (int) ($request->query('days') ?: 60));

        $rows = collect($data['open_items'])
            ->filter(fn ($r) => ($r['days_open'] ?? 0) >= $days)
            ->sortByDesc('days_open')
            ->map(fn ($r) => [
                'رقم السند' => $r['quotation_no'],
                'العميل' => $r['customer'],
                'كود القطعة' => $r['item_code'],
                'اسم القطعة' => $r['item_name'],
                'القيمة' => $r['unit_price'],
                'تاريخ الإصدار' => $r['issued_at'],
                'أيام الحجز' => $r['days_open'],
                'المتغيرات' => $r['variants'] ?? '—',
            ])
            ->values();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('القطع المتأخرة');
        ReportExcelHelper::writeSheet($sheet, $rows->isNotEmpty() ? array_keys($rows->first()) : ['لا توجد قطع متأخرة'], $rows->map(fn ($r) => array_values($r))->all());
        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_سندات_الأمانة_المتأخرة');
    }

    public function consignmentPrint(Request $request, ConsignmentReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'overdue', 'all_vouchers'], true)
            ? $request->query('mode')
            : 'items';

        $filters = $this->consignmentFilters($request);
        $data = $service->build($filters);

        return match ($mode) {
            'overview' => $this->consignmentOverviewPrint($filters, $data),
            'overdue' => $this->consignmentOverduePrint($request, $filters, $data),
            'all_vouchers' => $this->consignmentAllVouchersPrint($filters, $data),
            default => $this->consignmentItemsPrint($filters, $data),
        };
    }

    private function consignmentItemsPrint(array $filters, array $data)
    {
        $context = $this->printContext('consignment_report');

        $columns = collect(ConsignmentReportService::OPEN_ITEMS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $rows = collect($data['open_items'])->map(fn ($row) => $row + [
            '_highlight' => $this->agingHighlightFromBucket($row['aging_bucket'] ?? null),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير سندات الأمانة — القطع المحجوزة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد القطع المحجوزة', 'value' => number_format($summary['open_count'])],
                ['label' => 'قيمة القطع المحجوزة', 'value' => number_format($summary['open_value'], 2)],
                ['label' => 'عدد العملاء', 'value' => number_format($summary['customers_with_open'])],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function consignmentOverviewPrint(array $filters, array $data)
    {
        $columns = [
            ['key' => 'label', 'label' => 'البند'],
            ['key' => 'count', 'label' => 'العدد'],
            ['key' => 'value', 'label' => 'القيمة'],
        ];

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير سندات الأمانة — نظرة عامة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [
                ['title' => 'حسب الفئة العمرية', 'rows' => collect($data['aging_buckets'])->map(fn ($count, $bucket) => ['label' => $bucket, 'count' => number_format($count), 'value' => '—'])->values()->all(), 'subtotal' => null],
                ['title' => 'حسب حالة السند', 'rows' => collect($data['status_breakdown'])->map(fn ($r) => ['label' => $r['label'], 'count' => number_format($r['count']), 'value' => number_format($r['value'], 2)])->all(), 'subtotal' => null],
            ],
            'totals' => [
                ['label' => 'عدد السندات', 'value' => number_format($summary['issued_count'])],
                ['label' => 'قيمة الصادر', 'value' => number_format($summary['items_issued_value'], 2)],
                ['label' => 'قيمة المُرجع', 'value' => number_format($summary['items_returned_value'], 2)],
                ['label' => 'محجوز حاليًا', 'value' => number_format($summary['open_value'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('consignment_report_overview'),
        ]);
    }

    private function consignmentOverduePrint(Request $request, array $filters, array $data)
    {
        $days = max(1, (int) ($request->query('days') ?: 60));
        $context = $this->printContext('consignment_report_overdue');

        $columns = collect(ConsignmentReportService::OPEN_ITEMS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $overdueItems = collect($data['open_items'])->filter(fn ($r) => ($r['days_open'] ?? 0) >= $days);

        $rows = $overdueItems
            ->sortByDesc('days_open')
            ->map(fn ($row) => $row + ['_highlight' => $this->agingHighlightFromBucket($row['aging_bucket'] ?? null) ?? 'warning'])
            ->values()
            ->all();

        return view('print.report', [
            'title' => 'تقرير سندات الأمانة — القطع المتأخرة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => array_merge($this->rangeMeta($filters), [['label' => 'العتبة', 'value' => $days.' يوم فأكثر']]),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد القطع المتأخرة', 'value' => number_format($overdueItems->count())],
                ['label' => 'القيمة', 'value' => number_format($overdueItems->sum('unit_price'), 2)],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function consignmentAllVouchersPrint(array $filters, array $data)
    {
        $columns = [
            ['key' => 'quotation_no', 'label' => 'رقم السند'],
            ['key' => 'customer', 'label' => 'العميل'],
            ['key' => 'date', 'label' => 'التاريخ'],
            ['key' => 'items_count', 'label' => 'عدد القطع'],
            ['key' => 'total', 'label' => 'الإجمالي'],
            ['key' => 'status', 'label' => 'الحالة'],
        ];

        $rows = $data['quotations']->map(fn ($q) => [
            'quotation_no' => $q->quotation_no,
            'customer' => $q->customer->name,
            'date' => $q->created_at->format('Y-m-d'),
            'items_count' => $q->lines_count,
            'total' => number_format((float) $q->total, 2),
            'status' => ConsignmentReportService::QUOTATION_STATUS_LABELS[$q->status] ?? $q->status,
        ])->values()->all();

        return view('print.report', [
            'title' => 'تقرير سندات الأمانة — سجل كل السندات',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد السندات', 'value' => number_format($data['quotations']->count())],
                ['label' => 'الإجمالي', 'value' => number_format($data['quotations']->sum('total'), 2)],
            ],
            'notes' => null,
            ...$this->printContext('consignment_report_all_vouchers'),
        ]);
    }

    public function salesProfit(Request $request, SalesProfitReportService $service)
    {
        $filters = $this->salesProfitFilters($request);
        $data = $service->build($filters);
        $customers = Customer::orderBy('name')->get();
        $warehouses = app(EmployeeScopeService::class)->warehouses();

        return view('reports.sales-profit', compact('data', 'filters', 'customers', 'warehouses'));
    }

    public function salesProfitExport(Request $request, SalesProfitReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'losses'], true)
            ? $request->query('mode')
            : 'items';

        $data = $service->build($this->salesProfitFilters($request));

        return match ($mode) {
            'overview' => $this->download($service->exportExcel($data, ['overview', 'daily']), 'تقرير_المبيعات_نظرة_عامة'),
            'losses' => $this->salesProfitLossesExport($data),
            default => $this->download($service->exportExcel($data, $request->query('sections'), $request->query('columns')), 'تقرير_المبيعات_والأرباح'),
        };
    }

    private function salesProfitLossesExport(array $data)
    {
        $rows = $data['rows']->filter(fn ($row) => (float) ($row['net_profit'] ?? 0) < 0)->values();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('الفواتير الخاسرة');
        ReportExcelHelper::writeFilteredSheet($sheet, SalesProfitReportService::INVOICES_COLUMNS, $rows, null);
        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_المبيعات_الفواتير_الخاسرة');
    }

    public function salesProfitPrint(Request $request, SalesProfitReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'losses'], true)
            ? $request->query('mode')
            : 'items';

        $filters = $this->salesProfitFilters($request);
        $data = $service->build($filters);

        return match ($mode) {
            'overview' => $this->salesProfitOverviewPrint($filters, $data),
            'losses' => $this->salesProfitLossesPrint($filters, $data),
            default => $this->salesProfitItemsPrint($filters, $data),
        };
    }

    private function salesProfitItemsPrint(array $filters, array $data)
    {
        $columns = collect(SalesProfitReportService::INVOICES_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();

        $rows = $data['rows']->map(fn ($row) => $row + [
            '_highlight' => (float) ($row['net_profit'] ?? 0) < 0 ? 'danger' : null,
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير المبيعات والأرباح',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد الفواتير', 'value' => number_format($summary['invoices_count'])],
                ['label' => 'الإجمالي', 'value' => number_format($summary['total'], 2)],
                ['label' => 'مجمل الربح', 'value' => number_format($summary['gross_profit'], 2)],
                ['label' => 'صافي الربح', 'value' => number_format($summary['net_profit'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('sales_profit_report'),
        ]);
    }

    private function salesProfitOverviewPrint(array $filters, array $data)
    {
        $columns = [
            ['key' => 'date', 'label' => 'التاريخ'],
            ['key' => 'invoices_count', 'label' => 'عدد الفواتير'],
            ['key' => 'subtotal', 'label' => 'المجموع الفرعي'],
            ['key' => 'gross_profit', 'label' => 'مجمل الربح'],
            ['key' => 'net_profit', 'label' => 'صافي الربح'],
        ];

        $rows = $data['daily_movement']->map(fn ($d) => [
            'date' => $d['date'],
            'invoices_count' => number_format($d['invoices_count']),
            'subtotal' => number_format($d['subtotal'], 2),
            'gross_profit' => number_format($d['gross_profit'], 2),
            'net_profit' => number_format($d['net_profit'], 2),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير المبيعات والأرباح — نظرة عامة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => 'الحركة اليومية', 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد الفواتير', 'value' => number_format($summary['invoices_count'])],
                ['label' => 'الإجمالي', 'value' => number_format($summary['total'], 2)],
                ['label' => 'مجمل الربح ('.$summary['margin_percent'].'%)', 'value' => number_format($summary['gross_profit'], 2)],
                ['label' => 'صافي الربح', 'value' => number_format($summary['net_profit'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('sales_profit_report_overview'),
        ]);
    }

    private function salesProfitLossesPrint(array $filters, array $data)
    {
        $columns = collect(SalesProfitReportService::INVOICES_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();

        $losses = $data['rows']->filter(fn ($row) => (float) ($row['net_profit'] ?? 0) < 0)->values();
        $rows = $losses->map(fn ($row) => $row + ['_highlight' => 'danger'])->all();

        return view('print.report', [
            'title' => 'تقرير المبيعات والأرباح — الفواتير الخاسرة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد الفواتير الخاسرة', 'value' => number_format($losses->count())],
                ['label' => 'إجمالي الخسارة', 'value' => number_format($losses->sum('net_profit'), 2)],
            ],
            'notes' => null,
            ...$this->printContext('sales_profit_report_losses'),
        ]);
    }

    public function inventory(Request $request, InventoryReportService $service)
    {
        $filters = $this->inventoryFilters($request);
        $data = $service->build($filters);
        $categories = ProductCategory::where('is_active', true)->orderBy('name')->get();
        $warehouses = app(EmployeeScopeService::class)->warehouses();
        $customers = Customer::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('reports.inventory', compact('data', 'filters', 'categories', 'warehouses', 'customers', 'suppliers'));
    }

    public function inventoryExport(Request $request, InventoryReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'pricing_issues', 'stagnant', 'source', 'party'], true)
            ? $request->query('mode')
            : 'items';

        $data = $service->build($this->inventoryFilters($request));

        return match ($mode) {
            'overview' => $this->inventoryOverviewExport($data),
            'pricing_issues' => $this->download($service->exportExcel($data, ['issues']), 'تقرير_المخزون_مشاكل_التسعير'),
            'stagnant' => $this->inventoryStagnantExport($request, $data),
            'source' => $this->inventorySourceExport($request, $data),
            'party' => $this->inventoryPartyExport($request, $data),
            default => $this->download($service->exportExcel($data), 'تقرير_المخزون'),
        };
    }

    private function inventoryOverviewExport(array $data)
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $statusSheet = $spreadsheet->createSheet();
        $statusSheet->setRightToLeft(true);
        $statusSheet->setTitle('حسب الحالة');
        ReportExcelHelper::writeSheet($statusSheet, ['الحالة', 'العدد', 'القيمة'],
            collect($data['status_breakdown'])->map(fn ($r) => [$r['label'], $r['count'], $r['value']])->all());

        $categorySheet = $spreadsheet->createSheet();
        $categorySheet->setRightToLeft(true);
        $categorySheet->setTitle('حسب التصنيف');
        ReportExcelHelper::writeSheet($categorySheet, ['التصنيف', 'العدد', 'القيمة'],
            collect($data['category_breakdown'])->map(fn ($r) => [$r['name'], $r['count'], $r['value']])->all());

        $warehouseSheet = $spreadsheet->createSheet();
        $warehouseSheet->setRightToLeft(true);
        $warehouseSheet->setTitle('حسب المستودع');
        ReportExcelHelper::writeSheet($warehouseSheet, ['المستودع', 'العدد', 'القيمة'],
            collect($data['warehouse_breakdown'])->map(fn ($r) => [$r['name'], $r['count'], $r['value']])->all());

        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_المخزون_نظرة_عامة');
    }

    private function inventoryStagnantExport(Request $request, array $data)
    {
        $days = max(1, (int) ($request->query('days') ?: 90));

        $rows = $data['items_all']
            ->filter(fn ($i) => $i->created_at->diffInDays(now()) >= $days)
            ->sortByDesc(fn ($i) => $i->created_at->diffInDays(now()))
            ->map(fn ($i) => [
                'كود القطعة' => $i->item_code,
                'الاسم' => $i->name,
                'الصنف' => optional($i->category)->name,
                'المستودع' => optional($i->warehouse)->name,
                'العيار' => $i->karat,
                'الوزن' => (float) $i->weight_g,
                'التكلفة' => (float) $i->cost,
                ...(hide_sell_price() ? [] : ['سعر البيع' => (float) $i->sell_price]),
                'الحالة' => $i->statusLabel(),
                'عمر المخزون (يوم)' => (int) $i->created_at->diffInDays(now()),
                'المتغيرات' => $i->variantsSummary(),
            ])
            ->values();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('القطع الراكدة');
        ReportExcelHelper::writeSheet($sheet, $rows->isNotEmpty() ? array_keys($rows->first()) : ['لا توجد قطع راكدة'], $rows->map(fn ($r) => array_values($r))->all());
        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_المخزون_الراكد');
    }

    private function inventorySourceExport(Request $request, array $data)
    {
        $source = $request->query('source') === 'consignment' ? 'consignment' : 'purchased';

        $filtered = $data['items_all']->filter(fn ($i) => $source === 'purchased'
            ? $i->purchase_invoice_line_id !== null
            : $i->offer_voucher_line_id !== null);
        $filtered->load(['purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher']);

        $rows = $filtered->map(function ($i) use ($source) {
            $doc = $source === 'purchased' ? optional($i->purchaseInvoiceLine)->purchaseInvoice : optional($i->offerVoucherLine)->offerVoucher;

            return [
                'كود القطعة' => $i->item_code,
                'الاسم' => $i->name,
                'الصنف' => optional($i->category)->name,
                'المستودع' => optional($i->warehouse)->name,
                'التكلفة' => (float) $i->cost,
                ...(hide_sell_price() ? [] : ['سعر البيع' => (float) $i->sell_price]),
                'الحالة' => $i->statusLabel(),
                ($source === 'purchased' ? 'رقم فاتورة الشراء' : 'رقم سند العرض') => $doc?->invoice_no ?? $doc?->voucher_no ?? '—',
                'الطرف' => $doc?->partyName() ?? '—',
                'المتغيرات' => $i->variantsSummary(),
            ];
        })->values();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle($source === 'purchased' ? 'قطع مُشتراة' : 'قطع أمانة');
        ReportExcelHelper::writeSheet($sheet, $rows->isNotEmpty() ? array_keys($rows->first()) : ['لا توجد قطع'], $rows->map(fn ($r) => array_values($r))->all());
        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_المخزون_حسب_المصدر');
    }

    private function inventoryPartyExport(Request $request, array $data)
    {
        $partyType = in_array($request->query('party_type'), ['customer', 'supplier'], true)
            ? $request->query('party_type')
            : 'customer';
        $partyId = (int) $request->query('party_id');
        $partyField = $partyType.'_id';

        $items = $data['items_all'];
        $items->load(['purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher']);

        $filtered = $items->filter(function ($i) use ($partyType, $partyId, $partyField) {
            $purchaseInvoice = optional($i->purchaseInvoiceLine)->purchaseInvoice;
            $offerVoucher = optional($i->offerVoucherLine)->offerVoucher;

            $matchesPurchase = $purchaseInvoice && $purchaseInvoice->party_type === $partyType && (int) $purchaseInvoice->$partyField === $partyId;
            $matchesOffer = $offerVoucher && $offerVoucher->party_type === $partyType && (int) $offerVoucher->$partyField === $partyId;

            return $matchesPurchase || $matchesOffer;
        });

        $rows = $filtered->map(function ($i) {
            $isPurchased = $i->purchase_invoice_line_id !== null;
            $doc = $isPurchased ? optional($i->purchaseInvoiceLine)->purchaseInvoice : optional($i->offerVoucherLine)->offerVoucher;

            return [
                'كود القطعة' => $i->item_code,
                'الاسم' => $i->name,
                'الصنف' => optional($i->category)->name,
                'المستودع' => optional($i->warehouse)->name,
                'التكلفة' => (float) $i->cost,
                ...(hide_sell_price() ? [] : ['سعر البيع' => (float) $i->sell_price]),
                'الحالة' => $i->statusLabel(),
                'المصدر' => $isPurchased ? 'فاتورة شراء' : 'سند عرض',
                'رقم المستند' => $doc?->invoice_no ?? $doc?->voucher_no ?? '—',
                'المتغيرات' => $i->variantsSummary(),
            ];
        })->values();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('قطع الطرف');
        ReportExcelHelper::writeSheet($sheet, $rows->isNotEmpty() ? array_keys($rows->first()) : ['لا توجد قطع'], $rows->map(fn ($r) => array_values($r))->all());
        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_المخزون_حسب_الطرف');
    }

    public function inventoryPrint(Request $request, InventoryReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'pricing_issues', 'stagnant', 'source', 'party'], true)
            ? $request->query('mode')
            : 'items';

        $data = $service->build($this->inventoryFilters($request));

        return match ($mode) {
            'overview' => $this->inventoryOverviewPrint($data),
            'pricing_issues' => $this->inventoryPricingIssuesPrint($data),
            'stagnant' => $this->inventoryStagnantPrint($request, $data),
            'source' => $this->inventorySourcePrint($request, $data),
            'party' => $this->inventoryPartyPrint($request, $data),
            default => $this->inventoryItemsPrint($data),
        };
    }

    private function inventoryItemsPrint(array $data)
    {
        $context = $this->printContext('inventory_report');

        $columns = collect(InventoryReportService::itemsColumns())
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $columns[] = ['key' => 'age_days', 'label' => 'عمر المخزون (يوم)'];
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $groups = $data['items_all']
            ->groupBy(fn ($i) => $i->statusLabel())
            ->map(fn ($items, $statusLabel) => [
                'title' => $statusLabel,
                'rows' => $items->map(fn ($i) => [
                    'item_code' => $i->item_code,
                    'name' => $i->name,
                    'category' => optional($i->category)->name,
                    'warehouse' => optional($i->warehouse)->name,
                    'karat' => $i->karat,
                    'weight_g' => number_format((float) $i->weight_g, 2),
                    'cost' => number_format((float) $i->cost, 2),
                    'sell_price' => number_format((float) $i->sell_price, 2),
                    'status' => $statusLabel,
                    'age_days' => number_format((int) $i->created_at->diffInDays(now())),
                    'variants' => $i->variantsSummary(),
                ])->all(),
                'subtotal' => null,
            ])
            ->values()
            ->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير المخزون',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [],
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [
                ['label' => 'عدد القطع', 'value' => number_format($summary['total_items'])],
                ['label' => 'قيمة التكلفة', 'value' => number_format($summary['total_cost_value'], 2)],
                ...(hide_sell_price() ? [] : [
                    ['label' => 'قيمة البيع المتوقعة', 'value' => number_format($summary['total_sell_value'], 2)],
                    ['label' => 'الربح المتوقع', 'value' => number_format($summary['expected_profit'], 2)],
                ]),
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function inventoryOverviewPrint(array $data)
    {
        $columns = [
            ['key' => 'label', 'label' => 'البند'],
            ['key' => 'count', 'label' => 'العدد'],
            ['key' => 'value', 'label' => 'القيمة'],
        ];

        $toRows = fn ($breakdown, $labelKey) => collect($breakdown)->map(fn ($row) => [
            'label' => $row[$labelKey],
            'count' => number_format($row['count']),
            'value' => number_format($row['value'], 2),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير المخزون — نظرة عامة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [],
            'columns' => $columns,
            'groups' => [
                ['title' => 'حسب الحالة', 'rows' => $toRows($data['status_breakdown'], 'label'), 'subtotal' => null],
                ['title' => 'حسب التصنيف', 'rows' => $toRows($data['category_breakdown'], 'name'), 'subtotal' => null],
                ['title' => 'حسب المستودع', 'rows' => $toRows($data['warehouse_breakdown'], 'name'), 'subtotal' => null],
            ],
            'totals' => [
                ['label' => 'عدد القطع', 'value' => number_format($summary['total_items'])],
                ['label' => 'قيمة التكلفة', 'value' => number_format($summary['total_cost_value'], 2)],
                ...(hide_sell_price() ? [] : [
                    ['label' => 'قيمة البيع المتوقعة', 'value' => number_format($summary['total_sell_value'], 2)],
                    ['label' => 'الربح المتوقع ('.$summary['expected_margin_percent'].'%)', 'value' => number_format($summary['expected_profit'], 2)],
                ]),
            ],
            'notes' => null,
            ...$this->printContext('inventory_report_overview'),
        ]);
    }

    private function inventoryPricingIssuesPrint(array $data)
    {
        $context = $this->printContext('inventory_report_pricing_issues');

        $columns = [
            ['key' => 'item_code', 'label' => 'كود القطعة'],
            ['key' => 'name', 'label' => 'الاسم'],
            ['key' => 'category', 'label' => 'الصنف'],
            ['key' => 'warehouse', 'label' => 'المستودع'],
            ['key' => 'cost', 'label' => 'التكلفة'],
            ...(hide_sell_price() ? [] : [['key' => 'sell_price', 'label' => 'سعر البيع']]),
        ];
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $toRows = fn ($items) => $items->map(fn ($i) => [
            'item_code' => $i->item_code,
            'name' => $i->name,
            'category' => optional($i->category)->name,
            'warehouse' => optional($i->warehouse)->name,
            'cost' => number_format((float) $i->cost, 2),
            'sell_price' => number_format((float) $i->sell_price, 2),
            'variants' => $i->variantsSummary(),
            '_highlight' => 'danger',
        ])->all();

        return view('print.report', [
            'title' => 'تقرير المخزون — مشاكل التسعير',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [],
            'columns' => $columns,
            'groups' => [
                ['title' => 'بدون سعر بيع', 'rows' => $toRows($data['no_price_issues']), 'subtotal' => null],
                ['title' => 'سعر البيع أقل من التكلفة', 'rows' => $toRows($data['below_cost_issues']), 'subtotal' => null],
            ],
            'totals' => [
                ['label' => 'بدون سعر بيع', 'value' => number_format($data['no_price_issues']->count())],
                ['label' => 'سعر أقل من التكلفة', 'value' => number_format($data['below_cost_issues']->count())],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function inventoryStagnantPrint(Request $request, array $data)
    {
        $days = max(1, (int) ($request->query('days') ?: 90));
        $context = $this->printContext('inventory_report_stagnant');

        $columns = collect(InventoryReportService::itemsColumns())
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $columns[] = ['key' => 'age_days', 'label' => 'عمر المخزون (يوم)'];
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $stagnantItems = $data['items_all']->filter(fn ($i) => $i->created_at->diffInDays(now()) >= $days);

        $rows = $stagnantItems
            ->sortByDesc(fn ($i) => $i->created_at->diffInDays(now()))
            ->map(function ($i) use ($days) {
                $age = (int) $i->created_at->diffInDays(now());

                return [
                    'item_code' => $i->item_code,
                    'name' => $i->name,
                    'category' => optional($i->category)->name,
                    'warehouse' => optional($i->warehouse)->name,
                    'karat' => $i->karat,
                    'weight_g' => number_format((float) $i->weight_g, 2),
                    'cost' => number_format((float) $i->cost, 2),
                    'sell_price' => number_format((float) $i->sell_price, 2),
                    'status' => $i->statusLabel(),
                    'age_days' => number_format($age),
                    'variants' => $i->variantsSummary(),
                    '_highlight' => $age >= $days * 2 ? 'danger' : 'warning',
                ];
            })
            ->values()
            ->all();

        return view('print.report', [
            'title' => 'تقرير المخزون — القطع الراكدة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [['label' => 'العتبة', 'value' => $days.' يوم فأكثر']],
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد القطع الراكدة', 'value' => number_format($stagnantItems->count())],
                ['label' => 'قيمة التكلفة', 'value' => number_format($stagnantItems->sum('cost'), 2)],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function inventorySourcePrint(Request $request, array $data)
    {
        $source = $request->query('source') === 'consignment' ? 'consignment' : 'purchased';
        $context = $this->printContext('inventory_report_source');

        $filtered = $data['items_all']->filter(fn ($i) => $source === 'purchased'
            ? $i->purchase_invoice_line_id !== null
            : $i->offer_voucher_line_id !== null);
        $filtered->load(['purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher']);

        $columns = [
            ['key' => 'item_code', 'label' => 'كود القطعة'],
            ['key' => 'name', 'label' => 'الاسم'],
            ['key' => 'category', 'label' => 'الصنف'],
            ['key' => 'warehouse', 'label' => 'المستودع'],
            ['key' => 'cost', 'label' => 'التكلفة'],
            ...(hide_sell_price() ? [] : [['key' => 'sell_price', 'label' => 'سعر البيع']]),
            ['key' => 'status', 'label' => 'الحالة'],
            ['key' => 'source_doc', 'label' => $source === 'purchased' ? 'رقم فاتورة الشراء' : 'رقم سند العرض'],
            ['key' => 'source_party', 'label' => 'الطرف'],
        ];
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $rows = $filtered->map(function ($i) use ($source) {
            $doc = $source === 'purchased' ? optional($i->purchaseInvoiceLine)->purchaseInvoice : optional($i->offerVoucherLine)->offerVoucher;

            return [
                'item_code' => $i->item_code,
                'name' => $i->name,
                'category' => optional($i->category)->name,
                'warehouse' => optional($i->warehouse)->name,
                'cost' => number_format((float) $i->cost, 2),
                'sell_price' => number_format((float) $i->sell_price, 2),
                'status' => $i->statusLabel(),
                'source_doc' => $doc?->invoice_no ?? $doc?->voucher_no ?? '—',
                'source_party' => $doc?->partyName() ?? '—',
                'variants' => $i->variantsSummary(),
            ];
        })->values()->all();

        return view('print.report', [
            'title' => 'تقرير المخزون — '.($source === 'purchased' ? 'القطع المُشتراة' : 'قطع الأمانة (سندات العرض)'),
            'docNo' => null,
            'docDate' => now(),
            'meta' => [],
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد القطع', 'value' => number_format($filtered->count())],
                ['label' => 'قيمة التكلفة', 'value' => number_format($filtered->sum('cost'), 2)],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function inventoryPartyPrint(Request $request, array $data)
    {
        $partyType = in_array($request->query('party_type'), ['customer', 'supplier'], true)
            ? $request->query('party_type')
            : 'customer';
        $partyId = (int) $request->query('party_id');
        $partyField = $partyType.'_id';

        $party = $partyType === 'customer' ? Customer::find($partyId) : Supplier::find($partyId);
        $context = $this->printContext('inventory_report_party');

        $items = $data['items_all'];
        $items->load(['purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher']);

        $filtered = $items->filter(function ($i) use ($partyType, $partyId, $partyField) {
            $purchaseInvoice = optional($i->purchaseInvoiceLine)->purchaseInvoice;
            $offerVoucher = optional($i->offerVoucherLine)->offerVoucher;

            $matchesPurchase = $purchaseInvoice && $purchaseInvoice->party_type === $partyType && (int) $purchaseInvoice->$partyField === $partyId;
            $matchesOffer = $offerVoucher && $offerVoucher->party_type === $partyType && (int) $offerVoucher->$partyField === $partyId;

            return $matchesPurchase || $matchesOffer;
        });

        $columns = [
            ['key' => 'item_code', 'label' => 'كود القطعة'],
            ['key' => 'name', 'label' => 'الاسم'],
            ['key' => 'category', 'label' => 'الصنف'],
            ['key' => 'warehouse', 'label' => 'المستودع'],
            ['key' => 'cost', 'label' => 'التكلفة'],
            ...(hide_sell_price() ? [] : [['key' => 'sell_price', 'label' => 'سعر البيع']]),
            ['key' => 'status', 'label' => 'الحالة'],
            ['key' => 'source', 'label' => 'المصدر'],
            ['key' => 'source_doc', 'label' => 'رقم المستند'],
        ];
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $rows = $filtered->map(function ($i) {
            $isPurchased = $i->purchase_invoice_line_id !== null;
            $doc = $isPurchased ? optional($i->purchaseInvoiceLine)->purchaseInvoice : optional($i->offerVoucherLine)->offerVoucher;

            return [
                'item_code' => $i->item_code,
                'name' => $i->name,
                'category' => optional($i->category)->name,
                'warehouse' => optional($i->warehouse)->name,
                'cost' => number_format((float) $i->cost, 2),
                'sell_price' => number_format((float) $i->sell_price, 2),
                'status' => $i->statusLabel(),
                'source' => $isPurchased ? 'فاتورة شراء' : 'سند عرض',
                'source_doc' => $doc?->invoice_no ?? $doc?->voucher_no ?? '—',
                'variants' => $i->variantsSummary(),
            ];
        })->values()->all();

        return view('print.report', [
            'title' => 'تقرير المخزون — قطع '.($partyType === 'customer' ? 'العميل' : 'المورد').' '.(optional($party)->name ?? ''),
            'docNo' => null,
            'docDate' => now(),
            'meta' => [
                ['label' => $partyType === 'customer' ? 'العميل' : 'المورد', 'value' => optional($party)->name ?? '—'],
            ],
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد القطع', 'value' => number_format($filtered->count())],
                ['label' => 'قيمة التكلفة', 'value' => number_format($filtered->sum('cost'), 2)],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    public function offerVouchers(Request $request, OfferVoucherReportService $service)
    {
        $filters = $this->offerVoucherFilters($request);
        $data = $service->build($filters);
        $customers = Customer::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('reports.offer-vouchers', compact('data', 'filters', 'customers', 'suppliers'));
    }

    public function offerVouchersExport(Request $request, OfferVoucherReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'unpaid', 'party', 'all_vouchers'], true)
            ? $request->query('mode')
            : 'items';

        $data = $service->build($this->offerVoucherFilters($request));

        return match ($mode) {
            'overview' => $this->download($service->exportExcel($data, ['overview', 'parties']), 'تقرير_سندات_العرض_نظرة_عامة'),
            'unpaid' => $this->download($service->exportExcel($data, ['unpaid_items']), 'تقرير_سندات_العرض_المستحق'),
            'party' => $this->offerVouchersPartyExport($request, $data),
            'all_vouchers' => $this->download($service->exportExcel($data, ['vouchers']), 'تقرير_سندات_العرض_سجل_كامل'),
            default => $this->download($service->exportExcel($data, $request->query('sections'), $request->query('columns')), 'تقرير_سندات_العرض'),
        };
    }

    private function offerVouchersPartyExport(Request $request, array $data)
    {
        $partyType = in_array($request->query('party_type_specific'), ['customer', 'supplier'], true) ? $request->query('party_type_specific') : 'customer';
        $partyId = (int) $request->query('party_id');

        $rows = collect($data['items'])
            ->filter(fn ($r) => $r['party_type'] === $partyType && (int) $r['party_id'] === $partyId)
            ->values();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('قطع الطرف');
        ReportExcelHelper::writeFilteredSheet($sheet, OfferVoucherReportService::ITEMS_COLUMNS, $rows, null);
        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_سندات_العرض_حسب_الطرف');
    }

    public function offerVouchersPrint(Request $request, OfferVoucherReportService $service)
    {
        $mode = in_array($request->query('mode'), ['items', 'overview', 'unpaid', 'party', 'all_vouchers'], true)
            ? $request->query('mode')
            : 'items';

        $filters = $this->offerVoucherFilters($request);
        $data = $service->build($filters);

        return match ($mode) {
            'overview' => $this->offerVouchersOverviewPrint($filters, $data),
            'unpaid' => $this->offerVouchersUnpaidPrint($filters, $data),
            'party' => $this->offerVouchersPartyPrint($request, $filters, $data),
            'all_vouchers' => $this->offerVouchersAllVouchersPrint($filters, $data),
            default => $this->offerVouchersItemsPrint($filters, $data),
        };
    }

    private function offerVouchersItemsPrint(array $filters, array $data)
    {
        $context = $this->printContext('offer_vouchers_report');

        $columns = collect(OfferVoucherReportService::ITEMS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $rows = collect($data['items'])->map(fn ($row) => [
            ...$row,
            'days_open' => $row['days_open'] !== null ? $row['days_open'].' يوم' : null,
            '_highlight' => $this->agingHighlightFromDays($row['days_open'] ?? null),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير سندات العرض',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد السندات', 'value' => number_format($summary['issued_count'])],
                ['label' => 'قيمة القطع المستلمة', 'value' => number_format($summary['items_issued_value'], 2)],
                ['label' => 'المدفوع', 'value' => number_format($summary['items_paid_value'], 2)],
                ['label' => 'المتبقي', 'value' => number_format($summary['payable_value'], 2)],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function offerVouchersOverviewPrint(array $filters, array $data)
    {
        $columns = [
            ['key' => 'party', 'label' => 'الطرف'],
            ['key' => 'party_type', 'label' => 'النوع'],
            ['key' => 'count', 'label' => 'عدد القطع'],
            ['key' => 'paid', 'label' => 'المدفوع'],
            ['key' => 'value', 'label' => 'المتبقي'],
        ];

        $rows = collect($data['parties_open'])->map(fn ($p) => [
            'party' => $p['party'],
            'party_type' => $p['party_type'],
            'count' => number_format($p['count']),
            'paid' => number_format($p['paid'], 2),
            'value' => number_format($p['value'], 2),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير سندات العرض — نظرة عامة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => 'الأطراف صاحبة أرصدة مفتوحة', 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد السندات', 'value' => number_format($summary['issued_count'])],
                ['label' => 'قيمة القطع المستلمة', 'value' => number_format($summary['items_issued_value'], 2)],
                ['label' => 'قيمة المسدّد', 'value' => number_format($summary['items_paid_value'], 2)],
                ['label' => 'المتبقي للسداد', 'value' => number_format($summary['payable_value'], 2)],
                ['label' => 'مسدد جزئيًا', 'value' => number_format($summary['items_partial_count']).' قطعة'],
            ],
            'notes' => null,
            ...$this->printContext('offer_vouchers_report_overview'),
        ]);
    }

    private function offerVouchersUnpaidPrint(array $filters, array $data)
    {
        $context = $this->printContext('offer_vouchers_report_unpaid');

        $columns = collect(OfferVoucherReportService::UNPAID_ITEMS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $rows = collect($data['unpaid_items'])->map(fn ($row) => $row + [
            '_highlight' => $this->agingHighlightFromBucket($row['aging_bucket'] ?? null),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير سندات العرض — الأرصدة المتبقية',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد القطع المستحقة', 'value' => number_format($summary['payable_count'])],
                ['label' => 'المدفوع', 'value' => number_format($summary['items_paid_value'], 2)],
                ['label' => 'المتبقي', 'value' => number_format($summary['payable_value'], 2)],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function offerVouchersPartyPrint(Request $request, array $filters, array $data)
    {
        $partyType = in_array($request->query('party_type_specific'), ['customer', 'supplier'], true)
            ? $request->query('party_type_specific')
            : 'customer';
        $partyId = (int) $request->query('party_id');
        $party = $partyType === 'customer' ? Customer::find($partyId) : Supplier::find($partyId);
        $context = $this->printContext('offer_vouchers_report_party');

        $columns = collect(OfferVoucherReportService::ITEMS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $columns = $this->withVariantsColumn($columns, $context['config']);

        $filtered = collect($data['items'])->filter(fn ($r) => $r['party_type'] === $partyType && (int) $r['party_id'] === $partyId);
        $rows = $filtered->map(fn ($row) => [
            ...$row,
            'days_open' => $row['days_open'] !== null ? $row['days_open'].' يوم' : null,
            '_highlight' => $this->agingHighlightFromDays($row['days_open'] ?? null),
        ])->values()->all();

        return view('print.report', [
            'title' => 'تقرير سندات العرض — قطع '.($partyType === 'customer' ? 'العميل' : 'المورد').' '.(optional($party)->name ?? ''),
            'docNo' => null,
            'docDate' => now(),
            'meta' => array_merge($this->rangeMeta($filters), [
                ['label' => $partyType === 'customer' ? 'العميل' : 'المورد', 'value' => optional($party)->name ?? '—'],
            ]),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد القطع', 'value' => number_format($filtered->count())],
                ['label' => 'إجمالي الاستحقاق', 'value' => number_format($filtered->sum('total_due'), 2)],
                ['label' => 'المدفوع', 'value' => number_format($filtered->sum('paid_amount'), 2)],
                ['label' => 'المتبقي', 'value' => number_format($filtered->sum('remaining_amount'), 2)],
            ],
            'notes' => null,
            ...$context,
        ]);
    }

    private function offerVouchersAllVouchersPrint(array $filters, array $data)
    {
        $columns = [
            ['key' => 'voucher_no', 'label' => 'الرقم'],
            ['key' => 'party', 'label' => 'الطرف'],
            ['key' => 'date', 'label' => 'التاريخ'],
            ['key' => 'timing', 'label' => 'التوقيت'],
            ['key' => 'items_count', 'label' => 'عدد القطع'],
            ['key' => 'total', 'label' => 'الإجمالي'],
            ['key' => 'status', 'label' => 'الحالة'],
        ];

        $rows = $data['vouchers']->map(fn ($v) => [
            'voucher_no' => $v->voucher_no,
            'party' => $v->partyName(),
            'date' => $v->voucher_date->format('Y-m-d'),
            'timing' => OfferVoucherReportService::VOUCHER_PAYMENT_TIMING_LABELS[$v->payment_timing] ?? $v->payment_timing,
            'items_count' => $v->lines_count,
            'total' => number_format((float) $v->subtotal, 2),
            'status' => OfferVoucherReportService::VOUCHER_STATUS_LABELS[$v->status] ?? $v->status,
        ])->values()->all();

        return view('print.report', [
            'title' => 'تقرير سندات العرض — سجل كل السندات',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد السندات', 'value' => number_format($data['vouchers']->count())],
                ['label' => 'الإجمالي', 'value' => number_format($data['vouchers']->sum('subtotal'), 2)],
            ],
            'notes' => null,
            ...$this->printContext('offer_vouchers_report_all_vouchers'),
        ]);
    }

    public function agingReport(Request $request, PartyLedgerService $ledger)
    {
        $asOf = $request->query('as_of') ?: null;
        [$suppliers, $customerCredits, $customerDebits, $summary] = $this->buildAgingReport($ledger, $asOf);

        return view('reports.aging', compact('suppliers', 'customerCredits', 'customerDebits', 'summary', 'asOf'));
    }

    public function agingReportPrint(Request $request, PartyLedgerService $ledger)
    {
        $asOf = $request->query('as_of') ?: null;
        $sections = $this->agingSelectedSections($request);
        [$suppliers, $customerCredits, $customerDebits, $summary] = $this->buildAgingReport($ledger, $asOf);

        $columns = [
            ['key' => 'name', 'label' => 'الاسم'],
            ['key' => 'balance', 'label' => 'الرصيد'],
            ['key' => 'last_activity', 'label' => 'آخر حركة'],
            ['key' => 'days_since', 'label' => 'أيام منذ آخر حركة'],
            ['key' => 'bucket', 'label' => 'الفئة العمرية'],
        ];

        $toRows = fn ($rows) => $rows->map(fn ($r) => [
            'name' => $r['name'],
            'balance' => number_format($r['balance'], 2),
            'last_activity' => $r['last_activity'] ?? '—',
            'days_since' => $r['days_since'] !== null ? $r['days_since'].' يوم' : '—',
            'bucket' => $r['bucket'],
            '_highlight' => $this->agingHighlightFromDaysSince($r['days_since']),
        ])->all();

        $data = [
            'suppliers' => $suppliers,
            'customer_credits' => $customerCredits,
            'customer_debits' => $customerDebits,
        ];

        $groups = [];
        $totals = [];

        foreach ($sections as $key) {
            $groups[] = [
                'title' => self::AGING_SECTIONS[$key],
                'rows' => $toRows($data[$key]),
                'subtotal' => null,
            ];
            $totals[] = ['label' => 'عدد '.self::AGING_SECTIONS[$key], 'value' => number_format($summary[$key.'_count'])];
            $totals[] = ['label' => 'إجمالي '.self::AGING_SECTIONS[$key], 'value' => number_format($summary[$key.'_total'], 2)];
        }

        $meta = $asOf ? [['label' => 'حتى تاريخ', 'value' => $asOf]] : [];

        if (count($sections) < count(self::AGING_SECTIONS)) {
            $meta[] = [
                'label' => 'الأقسام المطبوعة',
                'value' => collect($sections)->map(fn ($key) => self::AGING_SECTIONS[$key])->implode('، '),
            ];
        }

        return view('print.report', [
            'title' => 'تقرير أعمار الديون',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $meta,
            'columns' => $columns,
            'groups' => $groups,
            'totals' => $totals,
            'notes' => null,
            ...$this->printContext('aging_report'),
        ]);
    }

    public function agingReportExport(Request $request, PartyLedgerService $ledger)
    {
        $asOf = $request->query('as_of') ?: null;
        $sections = $this->agingSelectedSections($request);
        [$suppliers, $customerCredits, $customerDebits] = $this->buildAgingReport($ledger, $asOf);

        $data = [
            'suppliers' => $suppliers,
            'customer_credits' => $customerCredits,
            'customer_debits' => $customerDebits,
        ];

        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $headers = ['الاسم', 'الرصيد', 'آخر حركة', 'أيام منذ آخر حركة', 'الفئة العمرية'];
        $toRows = fn ($rows) => $rows->map(fn ($r) => [$r['name'], $r['balance'], $r['last_activity'], $r['days_since'], $r['bucket']])->all();

        foreach ($sections as $key) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setRightToLeft(true);
            $sheet->setTitle(self::AGING_SECTIONS[$key]);
            ReportExcelHelper::writeSheet($sheet, $headers, $toRows($data[$key]));
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'تقرير_أعمار_الديون');
    }

    /**
     * أقسام التقرير المختارة للطباعة/التصدير — الافتراضي كل الأقسام إن لم يُرسل فلتر
     * صالح (أو أُرسل فارغًا)، حتى لا يخرج مستند بلا بيانات.
     */
    private function agingSelectedSections(Request $request): array
    {
        $requested = (array) $request->query('sections', []);
        $selected = array_values(array_intersect(array_keys(self::AGING_SECTIONS), $requested));

        return $selected ?: array_keys(self::AGING_SECTIONS);
    }

    /**
     * يبني ثلاث قوائم مستقلة: أرصدة الموردين، والعملاء أصحاب الأرصدة الدائنة (دائنون سندات
     * العرض — لهم رصيد لدينا)، والعملاء أصحاب الأرصدة المدينة (مدينون — عليهم رصيد لنا).
     * الأرصدة تُعرض بالقيمة المطلقة، ويُميَّز المورد ذو الرصيد المدين (دفعنا له أكثر من
     * مستحقاته) بعلامة داخل قائمة الموردين.
     */
    private function buildAgingReport(PartyLedgerService $ledger, ?string $asOf): array
    {
        $customerRows = $ledger->customersAging($asOf);
        $supplierRows = $ledger->suppliersAging($asOf);

        $customerNames = Customer::whereIn('id', $customerRows->pluck('id'))->pluck('name', 'id');
        $supplierNames = Supplier::whereIn('id', $supplierRows->pluck('id'))->pluck('name', 'id');

        $decorate = fn ($r, $type, $name) => [
            ...$r,
            'type' => $type,
            'name' => $name,
            'is_reversed' => $r['balance'] < 0,
            'balance' => abs($r['balance']),
            'bucket' => $this->agingBucket($r['days_since']),
        ];

        $suppliers = $supplierRows
            ->map(fn ($r) => $decorate($r, 'supplier', $supplierNames->get($r['id'], '—')))
            ->sortByDesc('balance')->values();

        $customers = $customerRows->map(fn ($r) => $decorate($r, 'customer', $customerNames->get($r['id'], '—')));

        $customerCredits = $customers->filter(fn ($r) => $r['is_reversed'])->sortByDesc('balance')->values();
        $customerDebits = $customers->reject(fn ($r) => $r['is_reversed'])->sortByDesc('balance')->values();

        $summary = [
            'suppliers_count' => $suppliers->count(),
            'suppliers_total' => round((float) $suppliers->sum('balance'), 2),
            'customer_credits_count' => $customerCredits->count(),
            'customer_credits_total' => round((float) $customerCredits->sum('balance'), 2),
            'customer_debits_count' => $customerDebits->count(),
            'customer_debits_total' => round((float) $customerDebits->sum('balance'), 2),
        ];

        return [$suppliers, $customerCredits, $customerDebits, $summary];
    }

    private function agingBucket(?int $days): string
    {
        return match (true) {
            $days === null => 'بدون تاريخ',
            $days <= 30 => '0-30 يوم',
            $days <= 60 => '31-60 يوم',
            $days <= 90 => '61-90 يوم',
            default => 'أكثر من 90 يوم',
        };
    }

    private function agingHighlightFromDaysSince(?int $days): ?string
    {
        return match (true) {
            $days === null => null,
            $days > 90 => 'danger',
            $days > 60 => 'warning',
            default => null,
        };
    }

    public function purchases(Request $request, PurchaseReportService $service)
    {
        $filters = $this->purchaseFilters($request);
        $data = $service->build($filters);
        $suppliers = Supplier::orderBy('name')->get();

        return view('reports.purchases', compact('data', 'filters', 'suppliers'));
    }

    public function purchasesExport(Request $request, PurchaseReportService $service)
    {
        $data = $service->build($this->purchaseFilters($request));
        $spreadsheet = $service->exportExcel($data, $request->query('sections'), $request->query('columns'));

        return $this->download($spreadsheet, 'تقرير_المشتريات');
    }

    public function purchasesPrint(Request $request, PurchaseReportService $service)
    {
        $filters = $this->purchaseFilters($request);
        $data = $service->build($filters);

        $columns = collect(PurchaseReportService::INVOICES_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();

        $rows = $data['rows']->map(fn ($row) => [
            'invoice_no' => $row['invoice_no'],
            'date' => $row['date'],
            'party' => $row['party'],
            'items_count' => number_format($row['items_count']),
            'weight_g' => number_format($row['weight_g'], 3),
            'subtotal' => number_format($row['subtotal'], 2),
            'tax' => number_format($row['tax'], 2),
            'total' => number_format($row['total'], 2),
            'returned_value' => number_format($row['returned_value'], 2),
            'net_total' => number_format($row['net_total'], 2),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير المشتريات',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد الفواتير', 'value' => number_format($summary['invoices_count'])],
                ['label' => 'الإجمالي', 'value' => number_format($summary['total'], 2)],
                ['label' => 'قيمة المرتجعات', 'value' => number_format($summary['returned_value'], 2)],
                ['label' => 'الصافي', 'value' => number_format($summary['net_total'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('purchases_report'),
        ]);
    }

    private function purchaseFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'supplier_id' => $request->query('supplier_id') ?: null,
            'search' => $request->query('search', ''),
        ];
    }

    public function vat(Request $request, VatReportService $service)
    {
        $filters = $this->vatFilters($request);
        $data = $service->build($filters);

        return view('reports.vat', compact('data', 'filters'));
    }

    public function vatExport(Request $request, VatReportService $service)
    {
        $data = $service->build($this->vatFilters($request));
        $spreadsheet = $service->exportExcel($data);

        return $this->download($spreadsheet, 'تقرير_ضريبة_القيمة_المضافة');
    }

    public function vatPrint(Request $request, VatReportService $service)
    {
        $filters = $this->vatFilters($request);
        $data = $service->build($filters);
        $summary = $data['summary'];

        $columns = collect(VatReportService::COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();

        $format = fn ($rows) => $rows->map(fn ($row) => [
            'date' => $row['date'],
            'entry_no' => $row['entry_no'],
            'description' => $row['description'],
            'debit' => number_format($row['debit'], 2),
            'credit' => number_format($row['credit'], 2),
        ])->all();

        return view('print.report', [
            'title' => 'تقرير ضريبة القيمة المضافة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [
                ['title' => 'ضريبة المبيعات (مخرجات)', 'rows' => $format($data['sales_rows']), 'subtotal' => null],
                ['title' => 'ضريبة المشتريات (مدخلات)', 'rows' => $format($data['purchase_rows']), 'subtotal' => null],
            ],
            'totals' => [
                ['label' => 'ضريبة المبيعات (مخرجات)', 'value' => number_format($summary['output_vat'], 2)],
                ['label' => 'ضريبة المشتريات (مدخلات)', 'value' => number_format($summary['input_vat'], 2)],
                ['label' => 'صافي الضريبة المستحقة', 'value' => number_format($summary['net_vat'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('vat_report'),
        ]);
    }

    private function vatFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];
    }

    public function exhibitionsReport(Request $request, ExhibitionReportService $service)
    {
        $filters = $this->exhibitionReportFilters($request);
        $data = $service->build($filters);

        return view('reports.exhibitions', compact('data', 'filters'));
    }

    public function exhibitionsReportExport(Request $request, ExhibitionReportService $service)
    {
        $data = $service->build($this->exhibitionReportFilters($request));
        $spreadsheet = $service->exportExcel($data, $request->query('columns'));

        return $this->download($spreadsheet, 'تقرير_المعارض');
    }

    public function exhibitionsReportPrint(Request $request, ExhibitionReportService $service)
    {
        $filters = $this->exhibitionReportFilters($request);
        $data = $service->build($filters);

        $columns = collect(ExhibitionReportService::ROWS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();

        $rows = $data['rows']->map(fn ($row) => [
            'code' => $row['code'],
            'name' => $row['name'],
            'city' => $row['city'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'status' => $row['status'],
            'items_sent' => number_format($row['items_sent']),
            'items_sold' => number_format($row['items_sold']),
            'items_returned' => number_format($row['items_returned']),
            'items_remaining' => number_format($row['items_remaining']),
            'revenue' => number_format($row['revenue'], 2),
            'cost_sold' => number_format($row['cost_sold'], 2),
            'expenses' => number_format($row['expenses'], 2),
            'profit' => number_format($row['profit'], 2),
            '_highlight' => $row['profit'] < 0 ? 'danger' : null,
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير المعارض',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد المعارض', 'value' => number_format($summary['exhibitions_count'])],
                ['label' => 'المبيعات', 'value' => number_format($summary['revenue'], 2)],
                ['label' => 'المصاريف', 'value' => number_format($summary['expenses'], 2)],
                ['label' => 'صافي الربح', 'value' => number_format($summary['profit'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('exhibitions_report'),
        ]);
    }

    private function exhibitionReportFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'status' => $request->query('status') ?: null,
            'search' => $request->query('search', ''),
        ];
    }

    public function commissionsReport(Request $request, CommissionReportService $service)
    {
        $filters = $this->commissionFilters($request);
        $data = $service->build($filters);
        $employees = Employee::where('is_active', true)->orderBy('name')->get();

        return view('reports.commissions', compact('data', 'filters', 'employees'));
    }

    public function commissionsReportExport(Request $request, CommissionReportService $service)
    {
        $data = $service->build($this->commissionFilters($request));
        $spreadsheet = $service->exportExcel($data, $request->query('sections'), $request->query('columns'));

        return $this->download($spreadsheet, 'تقرير_عمولات_المبيعات');
    }

    public function commissionsReportPrint(Request $request, CommissionReportService $service)
    {
        $filters = $this->commissionFilters($request);
        $data = $service->build($filters);

        $columns = collect(CommissionReportService::ROWS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();

        $rows = $data['rows']->map(fn ($row) => [
            'employee' => $row['employee'],
            'invoice_no' => $row['invoice_no'],
            'date' => $row['date'],
            'method' => $row['method'],
            'invoice_total' => number_format($row['invoice_total'], 2),
            'amount' => number_format($row['amount'], 2),
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير عمولات المبيعات',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد الفواتير', 'value' => number_format($summary['entries_count'])],
                ['label' => 'عدد الموظفين', 'value' => number_format($summary['employees_count'])],
                ['label' => 'إجمالي العمولات', 'value' => number_format($summary['total_commission'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('commissions_report'),
        ]);
    }

    private function commissionFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'employee_id' => $request->query('employee_id') ?: null,
        ];
    }

    public function goldWeightReport(Request $request, GoldWeightReportService $service)
    {
        $filters = $this->goldWeightFilters($request);
        $data = $service->build($filters);

        return view('reports.gold-weight', compact('data', 'filters'));
    }

    public function goldWeightReportExport(Request $request, GoldWeightReportService $service)
    {
        $data = $service->build($this->goldWeightFilters($request));
        $spreadsheet = $service->exportExcel($data, $request->query('columns'));

        return $this->download($spreadsheet, 'تقرير_حركة_الوزن');
    }

    public function goldWeightReportPrint(Request $request, GoldWeightReportService $service)
    {
        $filters = $this->goldWeightFilters($request);
        $data = $service->build($filters);

        $columns = collect(GoldWeightReportService::ROWS_COLUMNS)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();

        $rows = $data['rows']->map(fn ($row) => [
            'karat' => $row['karat'] !== null ? $row['karat'].' عيار' : 'غير محدد',
            'stock_weight' => number_format($row['stock_weight'], 3),
            'stock_items' => number_format($row['stock_items']),
            'purchased_weight' => number_format($row['purchased_weight'], 3),
            'sold_weight' => number_format($row['sold_weight'], 3),
            'net_weight' => number_format($row['net_weight'], 3),
            '_highlight' => $row['net_weight'] < 0 ? 'warning' : null,
        ])->all();

        $summary = $data['summary'];

        return view('print.report', [
            'title' => 'تقرير حركة الوزن',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->rangeMeta($filters),
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'الرصيد الحالي (جم)', 'value' => number_format($summary['stock_weight'], 3)],
                ['label' => 'مشتريات الفترة (جم)', 'value' => number_format($summary['purchased_weight'], 3)],
                ['label' => 'مبيعات الفترة (جم)', 'value' => number_format($summary['sold_weight'], 3)],
                ['label' => 'صافي الحركة (جم)', 'value' => number_format($summary['net_weight'], 3)],
            ],
            'notes' => null,
            ...$this->printContext('gold_weight_report'),
        ]);
    }

    private function goldWeightFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];
    }

    private function offerVoucherFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'party_type' => $request->query('party_type') ?: null,
            'payout_status' => $request->query('payout_status') ?: null,
            'search' => $request->query('search', ''),
        ];
    }

    private function consignmentFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'customer_id' => $request->query('customer_id') ?: null,
            'search' => $request->query('search', ''),
        ];
    }

    private function salesProfitFilters(Request $request): array
    {
        $warehouseId = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        abort_if($warehouseId && ! app(EmployeeScopeService::class)->canUseWarehouse($warehouseId), 403);
        $warehouse = $warehouseId ? Warehouse::findOrFail($warehouseId) : null;

        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'customer_id' => $request->query('customer_id') ?: null,
            'warehouse_id' => $warehouseId,
            'warehouse_name' => $warehouse?->name,
            'source_type' => in_array($request->query('source_type'), ['direct', 'quotation'], true) ? $request->query('source_type') : null,
            'search' => $request->query('search', ''),
        ];
    }

    private function inventoryFilters(Request $request): array
    {
        return [
            'category_id' => $request->query('category_id') ?: null,
            'warehouse_id' => $request->query('warehouse_id') ?: null,
            'status' => $request->query('status') ?: null,
            'search' => $request->query('search', ''),
            'per_page' => $request->query('per_page') ?: null,
            'allowed_warehouse_ids' => app(EmployeeScopeService::class)->allowedWarehouseIds(),
        ];
    }

    private function printContext(string $type): array
    {
        $template = PrintTemplate::resolveForType($type);

        return [
            'config' => PrintTemplateController::mergeConfigFor($type, $template->config ?? []),
            'setting' => Setting::current(),
        ];
    }

    private function withVariantsColumn(array $columns, array $config): array
    {
        if ($config['show_variants'] ?? false) {
            $columns[] = ['key' => 'variants', 'label' => 'المتغيرات'];
        }

        return $columns;
    }

    private function agingHighlightFromBucket(?string $bucket): ?string
    {
        return match ($bucket) {
            'أكثر من 60 يوم' => 'danger',
            '31-60 يوم' => 'warning',
            default => null,
        };
    }

    private function agingHighlightFromDays(?int $days): ?string
    {
        if ($days === null) {
            return null;
        }

        return match (true) {
            $days > 60 => 'danger',
            $days > 30 => 'warning',
            default => null,
        };
    }

    private function rangeMeta(array $filters): array
    {
        $meta = [];
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $meta[] = ['label' => 'الفترة', 'value' => ($filters['date_from'] ?: 'البداية').' → '.($filters['date_to'] ?: 'الآن')];
        }
        if (! empty($filters['warehouse_name'])) {
            $meta[] = ['label' => 'المستودع', 'value' => $filters['warehouse_name']];
        }

        return $meta;
    }

    private function download(Spreadsheet $spreadsheet, string $baseName)
    {
        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        $writer->save($tempFile);

        return response()->download($tempFile, $baseName.'_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * تقرير الموقف اليومي: تجميع تشغيلي (مو تصنيف محاسبي رسمي) لثمانية مجموعات محدَّدة من
     * دليل الحسابات — مطابقة بالاسم بالضبط لأسماء الحسابات الفعلية بالإنتاج (زي كل مجموعات
     * "جارى الفروع"/"المدينون المتنوعون" سابقًا، ترقيم/تسمية دليل حسابات هذا العميل مخصّص وما
     * يُفترض تطابقه محليًا). لو اسم حساب اتغيّر مستقبلًا، القسم المرتبط يختفي من التقرير
     * بصمت — $missing يبلّغ الصفحة بأي اسم ما انلقى عشان يظهر تحذير واضح بدل اختفاء صامت.
     */
    private const DAILY_POSITION_DEBTOR_NAMES = ['المخزون', 'النقد ومافى حكمه', 'رقابة العملاء', 'الاطراف زات العلاقة', 'الحسابات الجارية بالبنوك', 'المصروفات التشغيلية'];

    private const DAILY_POSITION_CREDITOR_NAMES = ['الموردين', 'دائنون', 'الإيرادات'];

    public function dailyPosition(Request $request, FinancialReportService $reports)
    {
        $asOf = $request->input('as_of', now()->toDateString());
        [$debtorAccounts, $creditorAccounts, $missing, $data] = $this->resolveDailyPosition($reports, $asOf);
        $hasBalance = $this->dailyPositionHasBalance($data['balances']);

        return view('reports.daily-position', [
            'debtorAccounts' => $debtorAccounts,
            'creditorAccounts' => $creditorAccounts,
            'missing' => $missing,
            'childrenByParent' => $data['childrenByParent'],
            'balances' => $data['balances'],
            'hasBalance' => $hasBalance,
            'totalDebtors' => $debtorAccounts->sum(fn ($a) => $data['balances'][$a->id]['closing_balance'] ?? 0),
            'totalCreditors' => $creditorAccounts->sum(fn ($a) => $data['balances'][$a->id]['closing_balance'] ?? 0),
            'asOf' => $asOf,
        ]);
    }

    public function dailyPositionExport(Request $request, FinancialReportService $reports)
    {
        $asOf = $request->input('as_of', now()->toDateString());
        [$debtorAccounts, $creditorAccounts, , $data] = $this->resolveDailyPosition($reports, $asOf);
        $hasBalance = $this->dailyPositionHasBalance($data['balances']);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('الموقف اليومي');

        $row = 1;
        $writeSection = function (string $label, Collection $accounts) use ($sheet, &$row, $data, $hasBalance) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->getStyle('A'.$row)->getFont()->setBold(true)->setSize(13);
            $row++;

            foreach ($accounts as $account) {
                foreach ($this->flattenDailyPositionRows(collect([$account]), $data['childrenByParent'], $data['balances'], $hasBalance) as $r) {
                    $sheet->fromArray([$r['name'], $r['balance']], null, 'A'.$row);
                    $row++;
                }
            }
            $row++;
        };

        $writeSection('مدينون', $debtorAccounts);
        $writeSection('دائنون', $creditorAccounts);

        $sheet->getColumnDimension('A')->setWidth(50);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getStyle('A1:B'.max($row - 1, 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return $this->download($spreadsheet, 'تقرير_الموقف_اليومي');
    }

    public function dailyPositionPrint(Request $request, FinancialReportService $reports)
    {
        $asOf = $request->input('as_of', now()->toDateString());
        [$debtorAccounts, $creditorAccounts, , $data] = $this->resolveDailyPosition($reports, $asOf);
        $hasBalance = $this->dailyPositionHasBalance($data['balances']);

        $toGroups = fn (Collection $accounts, string $sectionLabel) => $accounts->map(fn ($account) => [
            'title' => $sectionLabel.' — '.$account->name_ar,
            'rows' => $this->flattenDailyPositionRows(collect([$account]), $data['childrenByParent'], $data['balances'], $hasBalance),
            'subtotal' => null,
        ])->all();

        $groups = array_merge($toGroups($debtorAccounts, 'مدينون'), $toGroups($creditorAccounts, 'دائنون'));

        $template = PrintTemplate::resolveForType('daily_position_report');

        return view('print.report', [
            'title' => 'تقرير الموقف اليومي',
            'docNo' => null,
            'docDate' => Carbon::parse($asOf),
            'meta' => [['label' => 'كما بتاريخ', 'value' => $asOf]],
            'columns' => [
                ['key' => 'name', 'label' => 'الحساب'],
                ['key' => 'balance', 'label' => 'الرصيد'],
            ],
            'groups' => $groups,
            'totals' => [
                ['label' => 'إجمالي مدينون', 'value' => number_format($debtorAccounts->sum(fn ($a) => $data['balances'][$a->id]['closing_balance'] ?? 0), 2)],
                ['label' => 'إجمالي دائنون', 'value' => number_format($creditorAccounts->sum(fn ($a) => $data['balances'][$a->id]['closing_balance'] ?? 0), 2)],
            ],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('daily_position_report', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    private function resolveDailyPosition(FinancialReportService $reports, ?string $asOf): array
    {
        $data = $reports->trialBalance(null, $asOf);

        $findByName = fn (string $name) => AccountingAccount::where('name_ar', $name)->where('is_group', true)->first();

        $debtorAccounts = collect(self::DAILY_POSITION_DEBTOR_NAMES)->map($findByName)->filter()->values();
        $creditorAccounts = collect(self::DAILY_POSITION_CREDITOR_NAMES)->map($findByName)->filter()->values();

        $missing = collect(self::DAILY_POSITION_DEBTOR_NAMES)->merge(self::DAILY_POSITION_CREDITOR_NAMES)
            ->reject(fn ($name) => $findByName($name))
            ->values();

        return [$debtorAccounts, $creditorAccounts, $missing, $data];
    }

    private function dailyPositionHasBalance(array $balances): \Closure
    {
        return fn ($account) => abs($balances[$account->id]['closing_balance'] ?? 0) > 0.01;
    }

    /**
     * نفس فكرة flattenTrialBalanceRows بـFinancialReportController، بمعيار مختلف: هنا نستبعد
     * الأبناء براصدهم الحالية (position) لا حركتهم المدين/دائن الفترية — تقرير موقف، مو ميزان
     * مراجعة. حساب "الفئة" الجذر (level=0) يظهر دائمًا حتى لو صفري، حتى تبقى الأقسام الثمانية
     * ظاهرة دومًا بنفس البنية بغض النظر عن الأرصدة.
     */
    private function flattenDailyPositionRows(Collection $accounts, Collection $childrenByParent, array $balances, \Closure $hasBalance, int $level = 0): array
    {
        $rows = [];

        foreach ($accounts as $account) {
            $balance = $balances[$account->id] ?? ['debit' => 0, 'credit' => 0, 'closing_balance' => 0];

            $rows[] = [
                'name' => str_repeat('— ', $level).$account->name_ar,
                'balance' => number_format($balance['closing_balance'], 2),
            ];

            $children = $childrenByParent->get($account->id, collect())->filter($hasBalance);
            $rows = array_merge($rows, $this->flattenDailyPositionRows($children, $childrenByParent, $balances, $hasBalance, $level + 1));
        }

        return $rows;
    }
}
