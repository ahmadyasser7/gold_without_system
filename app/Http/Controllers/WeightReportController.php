<?php

namespace App\Http\Controllers;

use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\WeightReportsService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * تقارير مساحات العمل من نوع «وزن» (رصيد الأوزان، المشتريات، المبيعات والأرباح، سندات العرض).
 * الراوتات تمرّر مفتاح التقرير؛ والـmiddleware report-kind:weight يحصرها بمساحة الوزن.
 */
class WeightReportController extends Controller
{
    public function show(Request $request, string $report, WeightReportsService $service)
    {
        $filters = $this->filters($request);

        return view('reports.weight.show', [
            'report' => $report,
            'meta' => WeightReportsService::REPORTS[$report],
            'data' => $service->build($report, $filters),
            'filters' => $filters,
            'service' => $service,
        ]);
    }

    public function export(Request $request, string $report, WeightReportsService $service)
    {
        $data = $service->build($report, $this->filters($request));
        $spreadsheet = $service->exportExcel($report, $data, $request->query('columns'));

        $tempFile = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        return response()->download($tempFile, 'تقرير_'.str_replace(' ', '_', WeightReportsService::REPORTS[$report]['title']).'_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }

    public function print(Request $request, string $report, WeightReportsService $service)
    {
        $filters = $this->filters($request);
        $data = $service->build($report, $filters);
        $title = 'تقرير '.WeightReportsService::REPORTS[$report]['title'];

        $format = fn (string $key, mixed $value): string => match (true) {
            $key === 'karat' => $value ? $value.' عيار' : '—',
            in_array($key, ['category', 'warehouse'], true) => (string) $value,
            default => number_format((float) $value, $service->isWeightKey($key) ? 3 : 2),
        };

        $rows = $data['rows']->map(fn (array $row) => collect($data['columns'])->mapWithKeys(fn ($label, $key) => [$key => $format($key, $row[$key] ?? null)])->all())->all();
        $columns = collect($data['columns'])->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
        $totals = collect($data['totals'])->map(fn ($value, $key) => ['label' => $data['columns'][$key], 'value' => $format($key, $value)])->values()->all();

        $meta = [];
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $meta[] = ['label' => 'الفترة', 'value' => ($filters['date_from'] ?: 'البداية').' → '.($filters['date_to'] ?: 'الآن')];
        }

        $groups = [['title' => null, 'rows' => $rows, 'subtotal' => null]];

        // رصيد الأوزان: الطباعة إمّا إجمالية (الافتراضي) أو تفصيلية (حركة بحركة لكل مستودع/عيار).
        if ($report === 'balances' && $request->query('mode') === 'detailed') {
            $title .= ' — تفصيلي';
            $columns = WeightReportsService::DETAILED_BALANCE_COLUMNS;
            $groups = $service->balancesDetailedGroups();
            $meta[] = ['label' => 'نوع الطباعة', 'value' => 'تفصيلي'];
        }

        $template = PrintTemplate::resolveForType('gold_weight_report');

        return view('print.report', [
            'title' => $title,
            'docNo' => null,
            'docDate' => now(),
            'meta' => $meta,
            'columns' => $columns,
            'groups' => $groups,
            'totals' => $totals,
            'notes' => null,
            // نوع غير مسجَّل بـPrintColumnRegistry: أعمدة كل تقرير وزن تُطبع كما هي بدل أعمدة «حركة الوزن».
            'config' => ['_document_type' => 'weight_report'] + PrintTemplateController::mergeConfigFor('gold_weight_report', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    private function filters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];
    }
}
