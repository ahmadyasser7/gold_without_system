<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\DailyActivityReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DailyActivityReportController extends Controller
{
    public function index(Request $request, DailyActivityReportService $service)
    {
        return view('reports.daily-activity', ['report' => $service->build($this->date($request))]);
    }

    public function print(Request $request, DailyActivityReportService $service)
    {
        return view('reports.daily-activity-print', [
            'report' => $service->build($this->date($request)),
            'setting' => Setting::current(),
        ]);
    }

    public function export(Request $request, DailyActivityReportService $service)
    {
        $r = $service->build($this->date($request));
        $methods = DailyActivityReportService::METHOD_LABELS;

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('تقرير اليوم');

        $row = 1;
        $title = function (string $text) use ($sheet, &$row) {
            $sheet->setCellValue('A'.$row, $text);
            $sheet->getStyle('A'.$row)->getFont()->setBold(true)->setSize(12);
            $row++;
        };
        $write = function (array $cells, bool $bold = false) use ($sheet, &$row) {
            $sheet->fromArray($cells, null, 'A'.$row);
            if ($bold) {
                $sheet->getStyle('A'.$row.':F'.$row)->getFont()->setBold(true);
            }
            $row++;
        };

        $title('تقرير اليوم — '.$r['date']);
        $row++;
        $t = $r['totals'];
        $write(['المبيعات', $t['sales']]);
        $write(['مرتجعات المبيعات', $t['sales_returns']]);
        $write(['صافي المبيعات', $t['net_sales']], true);
        if ($r['with_purchases']) {
            $write(['المشتريات', $t['purchases']]);
        }
        $write(['المقبوض', $t['receipts']]);
        $write(['المصروف', $t['payments']]);
        $write(['صافي حركة النقد', $t['net_cash']], true);
        $row++;

        $title('المبيعات');
        $write(['الرقم', 'العميل', 'طريقة الدفع', 'قبل الضريبة', 'الضريبة', 'الإجمالي'], true);
        foreach ($r['sales'] as $x) {
            $write([$x->invoice_no, $x->partyName(), trim($x->report_payment['label'].' '.($x->report_payment['detail'] ? '('.$x->report_payment['detail'].')' : '')), (float) $x->subtotal, (float) $x->tax, (float) $x->total]);
        }
        $row++;

        if ($r['with_purchases']) {
            $title('المشتريات');
            $write(['الرقم', 'الجهة', 'طريقة الدفع', 'قبل الضريبة', 'الضريبة', 'الإجمالي'], true);
            foreach ($r['purchases'] as $x) {
                $write([$x->invoice_no, $x->partyName(), trim($x->report_payment['label'].' '.($x->report_payment['detail'] ? '('.$x->report_payment['detail'].')' : '')), (float) $x->subtotal, (float) $x->tax_amount, (float) $x->total]);
            }
            $row++;
        }

        foreach (['receipts' => 'سندات القبض', 'payments' => 'سندات الصرف'] as $key => $label) {
            $title($label);
            $write(['الرقم', 'الجهة', 'طريقة الدفع', 'المبلغ'], true);
            foreach ($r[$key] as $x) {
                $write([$x->voucher_no, DailyActivityReportService::voucherParty($x), $methods[$x->method] ?? $x->method, (float) $x->amount]);
            }
            $row++;
        }

        $sheet->getColumnDimension('A')->setWidth(24);
        $sheet->getColumnDimension('B')->setWidth(34);
        foreach (['C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setWidth($col === 'C' ? 30 : 16);
        }
        $sheet->getStyle('A1:F'.max($row - 1, 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $tmp = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);

        return response()->download($tmp, 'تقرير_اليوم_'.$r['date'].'.xlsx')->deleteFileAfterSend(true);
    }

    private function date(Request $request): string
    {
        $date = (string) $request->input('date', now()->toDateString());

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 && strtotime($date) !== false ? $date : now()->toDateString();
    }
}
