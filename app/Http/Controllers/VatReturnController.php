<?php

namespace App\Http\Controllers;

use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\VatReturnService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** الإقرار الضريبي (وحدة «الإقرار الضريبي» — «وزن بدون مخزون»). قراءة فقط. */
class VatReturnController extends Controller
{
    public function index(Request $request, VatReturnService $service)
    {
        [$from, $to, $preset] = $this->period($request);
        $data = $service->build($from, $to);
        $boxes = VatReturnService::boxes($data);

        return view('reports.vat-return', compact('data', 'boxes', 'from', 'to', 'preset'));
    }

    public function export(Request $request, VatReturnService $service)
    {
        [$from, $to] = $this->period($request);
        $file = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        (new Xlsx($service->exportExcel($service->build($from, $to))))->save($file);

        return response()->download($file, 'الإقرار_الضريبي_'.$from.'_'.$to.'.xlsx')->deleteFileAfterSend(true);
    }

    public function print(Request $request, VatReturnService $service)
    {
        [$from, $to] = $this->period($request);
        $data = $service->build($from, $to);
        $boxes = VatReturnService::boxes($data);
        $n = fn ($v) => $v === null ? '' : number_format((float) $v, 2);
        $map = fn (array $rows) => array_map(fn ($b) => ['no' => $b['no'], 'label' => $b['label'], 'amount' => isset($b['amount']) ? $n($b['amount']) : '', 'adjust' => isset($b['adjust']) ? $n($b['adjust']) : '', 'vat' => $n($b['vat'])], $rows);
        $template = PrintTemplate::resolveForType('vat_return');

        return view('print.report', [
            'title' => 'الإقرار الضريبي',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [['label' => 'الفترة', 'value' => $from.' → '.$to]],
            'columns' => [['key' => 'no', 'label' => 'الخانة'], ['key' => 'label', 'label' => 'البيان'], ['key' => 'amount', 'label' => 'المبلغ (ر.س)'], ['key' => 'adjust', 'label' => 'التعديلات (ر.س)'], ['key' => 'vat', 'label' => 'ضريبة القيمة المضافة (ر.س)']],
            'groups' => [
                ['title' => 'المبيعات', 'rows' => $map($boxes['sales']), 'subtotal' => null],
                ['title' => 'المشتريات', 'rows' => $map($boxes['purchases']), 'subtotal' => null],
                ['title' => 'صافي الضريبة', 'rows' => $map($boxes['net']), 'subtotal' => null],
            ],
            'totals' => [
                ['label' => 'ضريبة المبيعات', 'value' => $n($data['sales_vat'])],
                ['label' => 'ضريبة المشتريات', 'value' => $n($data['purchases_vat'])],
                ['label' => $data['net_vat'] >= 0 ? 'صافي الضريبة المستحقة' : 'صافي الضريبة المستردة', 'value' => $n(abs($data['net_vat']))],
            ],
            'notes' => 'محسوب من فواتير البيع ومرتجعاتها وفواتير الشراء والمصروفات المرحّلة بالفترة. خانات الاستيراد والصادرات والمعفاة والتصحيحات لا يسجّلها النظام وتظهر صفرًا.',
            'config' => PrintTemplateController::mergeConfigFor('vat_return', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    /** @return array{0: string, 1: string, 2: ?string} */
    private function period(Request $request): array
    {
        $preset = in_array($request->query('preset'), ['this_month', 'last_month', 'this_quarter', 'last_quarter'], true) ? $request->query('preset') : null;
        $from = $request->query('date_from');
        $to = $request->query('date_to');
        if (! $preset && ! $from && ! $to) {
            $preset = 'this_month';
        }
        [$f, $t] = VatReturnService::period($preset, $from ?: null, $to ?: null);
        if ($f > $t) {
            [$f, $t] = [$t, $f];
        }

        return [$f, $t, $preset];
    }
}
