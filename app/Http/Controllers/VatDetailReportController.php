<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\VatPurchasesDetailReportService;
use App\Services\VatSalesDetailReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * كشفا ضريبة المبيعات والمشتريات التفصيليان — كل مساحة عمل ترى بياناتها فقط
 * (الموديلات تُقيَّد تلقائيًا بمساحة العمل عبر BelongsToWorkspace).
 */
class VatDetailReportController extends Controller
{
    public function sales(Request $request, VatSalesDetailReportService $service)
    {
        $filters = $this->salesFilters($request);
        $data = $service->build($filters);
        $customers = Customer::orderBy('name')->get(['id', 'name']);

        $types = $service->availableTypes();

        return view('reports.vat-sales-detail', compact('data', 'filters', 'customers', 'types'));
    }

    public function salesExport(Request $request, VatSalesDetailReportService $service)
    {
        $data = $service->build($this->salesFilters($request));

        return $this->download($service->exportExcel($data), 'كشف_ضريبة_المبيعات_التفصيلي');
    }

    public function salesPrint(Request $request, VatSalesDetailReportService $service)
    {
        $filters = $this->salesFilters($request);
        $data = $service->build($filters);
        $s = $data['summary'];

        return view('print.report', [
            'title' => 'كشف ضريبة المبيعات التفصيلي',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->meta($filters, 'sale_type', VatSalesDetailReportService::SALE_TYPES),
            'columns' => $this->printColumns(VatSalesDetailReportService::COLUMNS),
            'groups' => [[
                'title' => null,
                'rows' => $data['rows']->map(fn ($r) => $this->formatRow($r))->all(),
                'subtotal' => null,
                'grand_total' => $this->formatRow(['invoice_no' => 'الإجمالي'] + $s),
            ]],
            'totals' => [
                ['label' => 'عدد الفواتير', 'value' => number_format($s['invoices_count'])],
                ['label' => 'قيمة المبيعات', 'value' => number_format($s['sales_value'], 2)],
                ['label' => 'قيمة الربح', 'value' => number_format($s['profit'], 2)],
                ['label' => 'ضريبة القيمة المضافة', 'value' => number_format($s['vat'], 2)],
                ['label' => 'ضريبة المرتجع', 'value' => number_format($s['returned_vat'], 2)],
                ['label' => 'صافي الضريبة', 'value' => number_format($s['net_vat'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('vat_sales_detail_report'),
        ]);
    }

    public function purchases(Request $request, VatPurchasesDetailReportService $service)
    {
        $filters = $this->purchasesFilters($request);
        $data = $service->build($filters);
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        $types = $service->availableTypes();

        return view('reports.vat-purchases-detail', compact('data', 'filters', 'suppliers', 'types'));
    }

    public function purchasesExport(Request $request, VatPurchasesDetailReportService $service)
    {
        $data = $service->build($this->purchasesFilters($request));

        return $this->download($service->exportExcel($data), 'كشف_ضريبة_المشتريات_التفصيلي');
    }

    public function purchasesPrint(Request $request, VatPurchasesDetailReportService $service)
    {
        $filters = $this->purchasesFilters($request);
        $data = $service->build($filters);
        $s = $data['summary'];

        return view('print.report', [
            'title' => 'كشف ضريبة المشتريات التفصيلي',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $this->meta($filters, 'purchase_type', VatPurchasesDetailReportService::PURCHASE_TYPES),
            'columns' => $this->printColumns(VatPurchasesDetailReportService::COLUMNS),
            'groups' => [[
                'title' => null,
                'rows' => $data['rows']->map(fn ($r) => $this->formatRow($r))->all(),
                'subtotal' => null,
                'grand_total' => $this->formatRow(['invoice_no' => 'الإجمالي'] + $s),
            ]],
            'totals' => [
                ['label' => 'عدد الفواتير', 'value' => number_format($s['invoices_count'])],
                ['label' => 'قيمة المشتريات', 'value' => number_format($s['purchase_value'], 2)],
                ['label' => 'ضريبة القيمة المضافة', 'value' => number_format($s['vat'], 2)],
                ['label' => 'ضريبة المرتجع', 'value' => number_format($s['returned_vat'], 2)],
                ['label' => 'صافي الضريبة', 'value' => number_format($s['net_vat'], 2)],
            ],
            'notes' => null,
            ...$this->printContext('vat_purchases_detail_report'),
        ]);
    }

    private function salesFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'customer_id' => $request->query('customer_id') ?: null,
            'sale_type' => $request->query('sale_type') ?: null,
            'search' => $request->query('search', ''),
        ];
    }

    private function purchasesFilters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'supplier_id' => $request->query('supplier_id') ?: null,
            'purchase_type' => $request->query('purchase_type') ?: null,
            'search' => $request->query('search', ''),
        ];
    }

    private function meta(array $filters, string $typeKey, array $types): array
    {
        $meta = [];
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $meta[] = ['label' => 'الفترة', 'value' => ($filters['date_from'] ?: 'البداية').' → '.($filters['date_to'] ?: 'الآن')];
        }
        if (! empty($filters[$typeKey]) && isset($types[$filters[$typeKey]])) {
            $meta[] = ['label' => 'النوعية', 'value' => $types[$filters[$typeKey]]];
        }

        return $meta;
    }

    private function printColumns(array $columns): array
    {
        return collect($columns)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
    }

    /** الحقول الرقمية تُنسَّق للطباعة، والنصية تبقى كما هي. */
    private function formatRow(array $row): array
    {
        $out = [];
        foreach ($row as $key => $value) {
            $out[$key] = match (true) {
                $key === 'weight_g' => number_format((float) $value, 3),
                $key === 'qty' => number_format((int) $value),
                is_float($value) => number_format($value, 2),
                default => $value,
            };
        }

        return $out;
    }

    private function printContext(string $type): array
    {
        $template = PrintTemplate::resolveForType($type);

        return [
            'config' => PrintTemplateController::mergeConfigFor($type, $template->config ?? []),
            'setting' => Setting::current(),
        ];
    }

    private function download(Spreadsheet $spreadsheet, string $baseName)
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        return response()->download($tempFile, $baseName.'_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }
}
