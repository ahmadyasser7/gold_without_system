<?php

namespace App\Services;

use App\Models\CommissionEntry;
use App\Models\EmployeeCommissionSetting;
use App\Models\SalesReturn;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class CommissionReportService
{
    /**
     * @param  array{date_from?: ?string, date_to?: ?string, employee_id?: ?int}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $employeeId = $filters['employee_id'] ?? null;

        $query = CommissionEntry::with('employee', 'salesInvoice');
        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }
        if ($dateFrom || $dateTo) {
            $query->whereHas('salesInvoice', function ($q) use ($dateFrom, $dateTo) {
                if ($dateFrom) {
                    $q->whereDate('posted_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('posted_at', '<=', $dateTo);
                }
            });
        }

        $entries = $query->get();

        $rows = $entries->map(fn (CommissionEntry $e) => [
            'employee_id' => $e->employee_id,
            'employee' => $e->employee?->label() ?? '—',
            'invoice_no' => $e->salesInvoice?->invoice_no ?? '—',
            'date' => $e->salesInvoice?->posted_at?->format('Y/m/d') ?? $e->created_at->format('Y/m/d'),
            'method' => EmployeeCommissionSetting::METHODS[$e->method] ?? $e->method,
            'invoice_total' => (float) optional($e->salesInvoice)->total,
            'amount' => (float) $e->amount,
        ]);

        $reversals = SalesReturn::with('salesInvoice.seller')
            ->where('status', 'posted')
            ->where('commission_reversed', '>', 0)
            ->when($employeeId, fn ($q) => $q->whereHas('salesInvoice', fn ($sq) => $sq->where('seller_id', $employeeId)))
            ->when($dateFrom, fn ($q) => $q->whereDate('posted_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('posted_at', '<=', $dateTo))
            ->get()
            ->map(fn (SalesReturn $return) => [
                'employee_id' => $return->salesInvoice?->seller_id,
                'employee' => $return->salesInvoice?->seller?->label() ?? '—',
                'invoice_no' => ($return->salesInvoice?->invoice_no ?? '—').' / '.$return->return_no,
                'date' => $return->posted_at?->format('Y/m/d') ?? $return->return_date->format('Y/m/d'),
                'method' => 'عكس عمولة مرتجع بيع',
                'invoice_total' => (float) optional($return->salesInvoice)->total,
                'amount' => -1 * (float) $return->commission_reversed,
            ]);

        $rows = $rows->concat($reversals)->sortBy('date')->values();

        $employeeBreakdown = $rows->groupBy('employee_id')
            ->filter(fn ($group, $id) => $id !== null)
            ->map(fn ($group) => [
                'employee' => $group->first()['employee'],
                'invoices_count' => $group->count(),
                'total' => round((float) $group->sum('amount'), 2),
            ])
            ->sortByDesc('total')
            ->values();

        $summary = [
            'entries_count' => $rows->count(),
            'employees_count' => $employeeBreakdown->count(),
            'total_commission' => round((float) $rows->sum('amount'), 2),
        ];

        return ['summary' => $summary, 'rows' => $rows, 'employee_breakdown' => $employeeBreakdown];
    }

    public const ROWS_COLUMNS = [
        'employee' => 'الموظف',
        'invoice_no' => 'رقم الفاتورة',
        'date' => 'التاريخ',
        'method' => 'طريقة الاحتساب',
        'invoice_total' => 'إجمالي الفاتورة',
        'amount' => 'العمولة',
    ];

    /**
     * @param  ?array<int, string>  $sections  أقسام: entries, employees
     * @param  ?array<int, string>  $columns  أعمدة ورقة "العمولات" فقط
     */
    public function exportExcel(array $data, ?array $sections = null, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        if (ReportExcelHelper::sectionEnabled($sections, 'entries')) {
            $entriesSheet = $spreadsheet->createSheet();
            $entriesSheet->setRightToLeft(true);
            $entriesSheet->setTitle('العمولات');
            ReportExcelHelper::writeFilteredSheet($entriesSheet, self::ROWS_COLUMNS, $data['rows'], $columns);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'employees')) {
            $employeesSheet = $spreadsheet->createSheet();
            $employeesSheet->setRightToLeft(true);
            $employeesSheet->setTitle('حسب الموظف');
            ReportExcelHelper::writeSheet($employeesSheet, ['الموظف', 'عدد الفواتير', 'إجمالي العمولة'],
                $data['employee_breakdown']->map(fn ($e) => [$e['employee'], $e['invoices_count'], $e['total']])->all());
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
