<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\GoldSalesReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * تقارير المبيعات (وحدة «تقارير المبيعات» — مساحات «وزن بدون مخزون» فقط، وتُفعَّل من الإعدادات › الوحدات):
 * الصفرية / المشغول / نقد وشبكة وتحويل. قراءة فقط.
 */
class GoldSalesReportController extends Controller
{
    public function index(Request $request, GoldSalesReportService $service)
    {
        $filters = $this->filters($request);
        $data = $service->build($filters);
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $tab = $this->tab($request);

        return view('reports.gold-sales', compact('data', 'filters', 'customers', 'tab'));
    }

    public function export(Request $request, GoldSalesReportService $service)
    {
        $spreadsheet = $service->exportExcel($service->build($this->filters($request)));
        $file = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        (new Xlsx($spreadsheet))->save($file);

        return response()->download($file, 'تقارير_المبيعات_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }

    public function print(Request $request, GoldSalesReportService $service)
    {
        $filters = $this->filters($request);
        $tab = $this->tab($request);
        $part = $service->build($filters)[$tab];
        $s = $part['summary'];
        $isPayments = $tab === 'payments';
        $columns = $isPayments ? GoldSalesReportService::PAYMENT_COLUMNS : GoldSalesReportService::CLASS_COLUMNS;
        $type = $isPayments ? 'gold_sales_report_payments' : 'gold_sales_report';

        $totals = $isPayments
            ? [
                ['label' => 'عدد الفواتير', 'value' => number_format($s['invoices_count'])],
                ['label' => 'نقدًا', 'value' => number_format($s['cash'], 2)],
                ['label' => 'شبكة', 'value' => number_format($s['card'], 2)],
                ['label' => 'تحويل بنكي', 'value' => number_format($s['transfer'], 2)],
                ['label' => 'آجل', 'value' => number_format($s['credit'], 2)],
                ['label' => 'العربون', 'value' => number_format($s['deposit'], 2)],
            ]
            : [
                ['label' => 'عدد الفواتير', 'value' => number_format($s['invoices_count'])],
                ['label' => 'الوزن (جم)', 'value' => number_format($s['weight_g'], 3)],
                ['label' => 'صافي المبيعات', 'value' => number_format($s['net_sales'], 2)],
                ['label' => 'صافي الضريبة', 'value' => number_format($s['net_vat'], 2)],
            ];

        $meta = [];
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $meta[] = ['label' => 'الفترة', 'value' => ($filters['date_from'] ?: 'البداية').' → '.($filters['date_to'] ?: 'الآن')];
        }

        $template = PrintTemplate::resolveForType($type);

        return view('print.report', [
            'title' => GoldSalesReportService::TABS[$tab],
            'docNo' => null,
            'docDate' => now(),
            'meta' => $meta,
            'columns' => collect($columns)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'groups' => [[
                'title' => null,
                'rows' => $part['rows']->map(fn ($r) => $this->format(array_intersect_key($r, $columns)))->all(),
                'subtotal' => null,
                'grand_total' => $this->format(array_intersect_key(['invoice_no' => 'الإجمالي ('.$s['invoices_count'].')'] + $s, $columns)),
            ]],
            'totals' => $totals,
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor($type, $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    private function filters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'customer_id' => $request->query('customer_id') ?: null,
            'search' => (string) $request->query('search', ''),
        ];
    }

    private function tab(Request $request): string
    {
        $tab = (string) $request->query('tab', 'zero');

        return array_key_exists($tab, GoldSalesReportService::TABS) ? $tab : 'zero';
    }

    private function format(array $row): array
    {
        foreach ($row as $key => $value) {
            if ($key === 'weight_g') {
                $row[$key] = number_format((float) $value, 3);
            } elseif (is_float($value) || is_int($value) && $key !== 'invoices_count') {
                $row[$key] = number_format((float) $value, 2);
            }
        }

        return $row;
    }
}
