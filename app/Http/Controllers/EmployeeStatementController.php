<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\PartyLedgerService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EmployeeStatementController extends Controller
{
    public function show(Request $request, PartyLedgerService $ledger)
    {
        [$statements, $from, $to, $all] = $this->resolveStatements($request, $ledger);

        return view('statements.employee', compact('statements', 'from', 'to', 'all'));
    }

    public function print(Request $request, PartyLedgerService $ledger)
    {
        [$statements, $from, $to] = $this->resolveStatements($request, $ledger);

        $columns = [
            ['key' => 'date', 'label' => 'التاريخ'],
            ['key' => 'ref_no', 'label' => 'المرجع'],
            ['key' => 'type', 'label' => 'النوع'],
            ['key' => 'debit', 'label' => 'مدين'],
            ['key' => 'credit', 'label' => 'دائن'],
            ['key' => 'balance', 'label' => 'الرصيد'],
        ];

        $groups = $statements->map(function ($statement) use ($from) {
            $employee = $statement['employee'];
            $running = $statement['openingBalance'];
            $totalDebit = 0.0;
            $totalCredit = 0.0;
            $rows = [];

            if ($from) {
                $rows[] = ['date' => $from, 'ref_no' => '—', 'type' => 'رصيد مُرحّل من فترة سابقة', 'debit' => '', 'credit' => '', 'balance' => number_format($running, 2)];
            }

            foreach ($statement['entries'] as $entry) {
                // كما في الأستاذ العام: مدين/دائن بلا عكس، والرصيد = مدين − دائن (الموجب = مستحق على الموظف).
                $displayDebit = (float) $entry['debit'];
                $displayCredit = (float) $entry['credit'];
                $totalDebit += $displayDebit;
                $totalCredit += $displayCredit;
                $running += $displayDebit - $displayCredit;
                $rows[] = [
                    'date' => $entry['date'], 'ref_no' => $entry['ref_no'], 'type' => $entry['type'],
                    'debit' => $displayDebit ? number_format($displayDebit, 2) : '', 'credit' => $displayCredit ? number_format($displayCredit, 2) : '',
                    'balance' => number_format($running, 2),
                ];
            }

            return [
                'title' => $employee->label(),
                'rows' => $rows,
                'subtotal' => [
                    'date' => '',
                    'ref_no' => '',
                    'type' => 'الإجمالي / Total',
                    'debit' => number_format($totalDebit, 2),
                    'credit' => number_format($totalCredit, 2),
                    'balance' => number_format($running, 2),
                ],
            ];
        })->all();

        $template = PrintTemplate::resolveForType('employee_statement');

        return view('print.report', [
            'title' => 'كشف حساب موظف',
            'docNo' => null,
            'docDate' => now(),
            'meta' => ($from || $to) ? [['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')]] : [],
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('employee_statement', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    public function export(Request $request, PartyLedgerService $ledger)
    {
        [$statements, $from, $to] = $this->resolveStatements($request, $ledger);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('كشف حساب موظفين');

        $headers = ['الموظف', 'البريد الإلكتروني', 'التاريخ', 'المرجع', 'النوع', 'مدين', 'دائن', 'الرصيد', 'ملاحظة'];
        $row = 1;
        $sheet->fromArray($headers, null, 'A'.$row);
        $sheet->getStyle([1, $row, count($headers), $row])->getFont()->setBold(true);
        $sheet->getStyle([1, $row, count($headers), $row])->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        $row++;

        foreach ($statements as $statement) {
            $employee = $statement['employee'];
            $running = $statement['openingBalance'];

            if ($from) {
                $sheet->fromArray([$employee->label(), $employee->displayEmail(), '', '', 'رصيد مُرحّل من فترة سابقة', '', '', round($running, 2), ''], null, 'A'.$row);
                $row++;
            }

            foreach ($statement['entries'] as $entry) {
                $displayDebit = (float) $entry['debit'];
                $displayCredit = (float) $entry['credit'];
                $running += $displayDebit - $displayCredit;
                $sheet->fromArray([
                    $employee->label(), $employee->displayEmail(), $entry['date'], $entry['ref_no'], $entry['type'],
                    $displayDebit ?: null, $displayCredit ?: null, round($running, 2), $entry['note'] ?? '',
                ], null, 'A'.$row);
                $row++;
            }

            $sheet->getStyle([1, $row - 1, count($headers), $row - 1])->getFont()->setBold(true);
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle([1, 1, count($headers), max($row - 1, 1)])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'كشف-حساب-موظفين-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function resolveStatements(Request $request, PartyLedgerService $ledger): array
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $all = $request->boolean('all');

        if ($all) {
            $employeeIds = $ledger->allEmployeeIdsWithActivity();
        } else {
            $rawIds = $request->input('employee_id', []);
            if (! is_array($rawIds)) {
                $rawIds = [$rawIds];
            }
            $employeeIds = collect($rawIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        }

        $employeesById = $employeeIds->isNotEmpty()
            ? Employee::whereIn('id', $employeeIds)->orderBy('name')->get()->keyBy('id')
            : collect();

        $statements = $employeeIds
            ->map(function ($id) use ($employeesById, $from, $to, $ledger) {
                $employee = $employeesById->get($id);
                if (! $employee) {
                    return null;
                }

                $openingBalance = $from
                    ? $ledger->employeeBalance($id, null, \Carbon\Carbon::parse($from)->subDay()->toDateString())
                    : 0.0;

                return [
                    'employee' => $employee,
                    'openingBalance' => $openingBalance,
                    'entries' => $ledger->employeeEntries($id, $from, $to),
                ];
            })
            ->filter()
            ->sortBy(fn ($s) => $s['employee']->name)
            ->values();

        return [$statements, $from, $to, $all];
    }
}
