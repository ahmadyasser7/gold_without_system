<?php

namespace App\Http\Controllers;

use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\ScrapReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** تقرير الكسر (وحدة «تقرير الكسر» — «وزن بدون مخزون» فقط، وتُفعَّل من الإعدادات › الوحدات). قراءة فقط. */
class ScrapReportController extends Controller
{
    public function index(Request $request, ScrapReportService $service)
    {
        $filters = $this->filters($request);
        $data = $service->build($filters);
        $karats = $service->karats();

        return view('reports.scrap', compact('data', 'filters', 'karats'));
    }

    public function export(Request $request, ScrapReportService $service)
    {
        $file = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        (new Xlsx($service->exportExcel($service->build($this->filters($request)))))->save($file);

        return response()->download($file, 'تقرير_الكسر_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }

    public function print(Request $request, ScrapReportService $service)
    {
        $filters = $this->filters($request);
        $data = $service->build($filters);
        $s = $data['summary'];
        $fmt = fn (array $r) => array_merge($r, [
            'weight_g' => is_numeric($r['weight_g']) ? number_format((float) $r['weight_g'], 3) : $r['weight_g'],
            'pure_g' => is_numeric($r['pure_g']) ? number_format((float) $r['pure_g'], 3) : $r['pure_g'],
            'amount' => is_numeric($r['amount']) ? number_format((float) $r['amount'], 2) : $r['amount'],
            'price_per_g' => is_numeric($r['price_per_g']) ? number_format((float) $r['price_per_g'], 2) : $r['price_per_g'],
        ]);

        $meta = [];
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $meta[] = ['label' => 'الفترة', 'value' => ($filters['date_from'] ?: 'البداية').' → '.($filters['date_to'] ?: 'الآن')];
        }
        if (! empty($filters['karat'])) {
            $meta[] = ['label' => 'العيار', 'value' => (string) $filters['karat']];
        }

        $template = PrintTemplate::resolveForType('scrap_report');

        return view('print.report', [
            'title' => 'تقرير الكسر',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $meta,
            'columns' => collect(ScrapReportService::COLUMNS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'groups' => [[
                'title' => null,
                'rows' => $data['rows']->map($fmt)->all(),
                'subtotal' => null,
                'grand_total' => $fmt(array_merge(array_fill_keys(array_keys(ScrapReportService::COLUMNS), ''), [
                    'voucher_no' => 'الإجمالي ('.$s['vouchers_count'].' سند)',
                    'weight_g' => $s['weight_g'], 'pure_g' => $s['pure_g'], 'amount' => $s['amount'], 'price_per_g' => $s['price_per_g'],
                ])),
            ]],
            'totals' => array_merge([
                ['label' => 'عدد السندات', 'value' => number_format($s['vouchers_count'])],
                ['label' => 'الوزن (جم)', 'value' => number_format($s['weight_g'], 3)],
                ['label' => 'مكافئ عيار 24 (جم)', 'value' => number_format($s['pure_g'], 3)],
                ['label' => 'المبلغ', 'value' => number_format($s['amount'], 2)],
            ], collect($s['by_karat'])->map(fn ($v, $k) => ['label' => ($k ? 'عيار '.$k : 'بدون عيار'), 'value' => number_format($v['weight_g'], 3).' جم · '.number_format($v['amount'], 2)])->values()->all()),
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('scrap_report', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    private function filters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'karat' => (int) $request->query('karat') ?: null,
            'search' => (string) $request->query('search', ''),
        ];
    }
}
