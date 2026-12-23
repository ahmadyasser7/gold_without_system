<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\EmployeeReportsService;
use App\Services\ReportExcelHelper;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EmployeeReportsController extends Controller
{
    public function index(Request $request, EmployeeReportsService $reports)
    {
        $isMainReport = $request->routeIs('main.employees.reports');
        $filters = $this->filters($request, $isMainReport);
        $data = $reports->build($filters, $isMainReport);

        return view('reports.employees', compact('filters') + $data);
    }

    public function print(Request $request, EmployeeReportsService $reports)
    {
        $isMainReport = $request->routeIs('main.employees.reports.print');
        $filters = $this->filters($request, $isMainReport);
        $data = $reports->build($filters, $isMainReport);
        $includeDetails = $request->boolean('include_details');

        $columns = $isMainReport
            ? [['key' => 'branch', 'label' => 'الفرع']]
            : [];

        $columns = array_merge($columns, [
            ['key' => 'code', 'label' => 'الرمز'],
            ['key' => 'name', 'label' => 'الموظف'],
            ['key' => 'email', 'label' => 'البريد'],
            ['key' => 'role', 'label' => 'الدور'],
            ['key' => 'status', 'label' => 'الحالة'],
            ['key' => 'monthly_cost', 'label' => 'التكلفة الشهرية', 'align' => 'left'],
        ]);

        if ($includeDetails) {
            $columns = array_merge($columns, [
                ['key' => 'base_salary', 'label' => 'الراتب الأساسي', 'align' => 'left'],
                ['key' => 'housing_allowance', 'label' => 'السكن', 'align' => 'left'],
                ['key' => 'transport_allowance', 'label' => 'النقل', 'align' => 'left'],
                ['key' => 'meal_allowance', 'label' => 'الوجبة', 'align' => 'left'],
                ['key' => 'phone_allowance', 'label' => 'الهاتف', 'align' => 'left'],
            ]);
        }

        $money = fn ($value) => number_format((float) $value, 2);
        $rows = $data['employees']->map(function ($employee) use ($isMainReport, $includeDetails, $money) {
            $row = $isMainReport ? ['branch' => $employee->workspace_name] : [];

            $row += [
                'code' => $employee->employee_code ?: '—',
                'name' => $employee->name,
                'email' => str_ends_with((string) $employee->email, Employee::PLACEHOLDER_EMAIL_DOMAIN) ? '' : $employee->email,
                'role' => $employee->role_name ?: 'بدون دور',
                'status' => $employee->is_active ? 'نشط' : 'غير نشط',
                'monthly_cost' => $money($employee->monthly_cost),
            ];

            if ($includeDetails) {
                $row += [
                    'base_salary' => $money($employee->base_salary),
                    'housing_allowance' => $money($employee->housing_allowance),
                    'transport_allowance' => $money($employee->transport_allowance),
                    'meal_allowance' => $money($employee->meal_allowance),
                    'phone_allowance' => $money($employee->phone_allowance),
                ];
            }

            return $row;
        })->all();

        $template = PrintTemplate::resolveForType('employee_reports_report');

        return view('print.report', [
            'title' => $isMainReport ? 'تقرير موظفي الفروع' : 'تقرير الموظفين',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [
                ['label' => 'نطاق العرض', 'value' => $isMainReport
                    ? ($data['selectedBranches']->isEmpty() ? 'كل الفروع' : $data['selectedBranches']->pluck('name')->join('، '))
                    : 'الفرع الحالي'],
                ['label' => 'الحالة', 'value' => match ($filters['status']) {
                    'active' => 'نشط',
                    'inactive' => 'غير نشط',
                    default => 'كل الحالات',
                }],
                ['label' => 'نتائج التقرير', 'value' => number_format($data['employees']->count()).' موظف'],
            ],
            'columns' => $columns,
            'groups' => [['title' => 'قائمة الموظفين', 'rows' => $rows]],
            'totals' => [
                ['label' => 'إجمالي الموظفين', 'value' => number_format($data['summary']['filtered'])],
                ['label' => 'نشط', 'value' => number_format($data['summary']['active'])],
                ['label' => 'التكلفة الشهرية', 'value' => $money($data['summary']['payroll_total'])],
            ],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('employee_reports_report', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    /** تصدير Excel لقائمة التقرير (إضافة لواجهة V2: يطابق أعمدة الجدول ويحترم نفس الفلاتر). */
    public function export(Request $request, EmployeeReportsService $reports)
    {
        $isMainReport = $request->routeIs('main.employees.reports.export');
        $data = $reports->build($this->filters($request, $isMainReport), $isMainReport);

        $headers = array_merge($isMainReport ? ['الفرع'] : [], ['الرمز', 'الموظف', 'البريد', 'الدور', 'الحالة', 'التكلفة الشهرية']);
        $rows = $data['employees']->map(fn ($e) => array_merge($isMainReport ? [$e->workspace_name] : [], [
            $e->employee_code ?: '—',
            $e->name,
            str_ends_with((string) $e->email, Employee::PLACEHOLDER_EMAIL_DOMAIN) ? '' : $e->email,
            $e->role_name ?: 'بدون دور',
            $e->is_active ? 'نشط' : 'غير نشط',
            round((float) $e->monthly_cost, 2),
        ]))->all();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('الموظفون');
        ReportExcelHelper::writeSheet($sheet, $headers, $rows);

        $tempFile = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        return response()->download($tempFile, ($isMainReport ? 'تقرير_موظفي_الفروع_' : 'تقرير_الموظفين_').now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }

    private function filters(Request $request, bool $isMainReport): array
    {
        return [
            'status' => in_array($request->query('status'), ['all', 'active', 'inactive'], true)
                ? $request->query('status')
                : 'all',
            'role_id' => (string) $request->query('role_id', ''),
            'q' => trim((string) $request->query('q', '')),
            'branch_ids' => $isMainReport ? MainWorkspaceBranchFilter::idsFromRequest($request) : [],
        ];
    }
}
