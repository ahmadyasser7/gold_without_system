<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PaymentVoucher;
use App\Models\Setting;
use App\Services\EmployeeScopeService;
use App\Services\PartyLedgerService;
use Illuminate\Http\Request;

class EmployeeAdvanceController extends Controller
{
    public function index(Request $request, PartyLedgerService $ledger)
    {
        $employeeId = $request->input('employee_id');
        $from = $request->input('from');
        $to = $request->input('to');

        $employees = Employee::orderBy('name')->get();
        $employee = $employeeId ? $employees->firstWhere('id', (int) $employeeId) : null;

        // زر "إضافة سلفة سريعة" يحتاج الحساب المقابل المُعرَّف بالإعدادات (نفس حساب
        // "سلف وعهد الموظفين" اللي نظام الرواتب يخصم منه لاحقًا) — لو ما تعيّن بعد، نعطّل
        // الزر بدل ما ننشئ سند ما يقدر يترحّل أبدًا (paymentCounterAccountId يرفضه).
        $advancesAccountId = Setting::current()->employee_advances_account_id;
        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();

        $vouchersQuery = PaymentVoucher::query()
            ->where('payee_type', 'employee')
            ->where('employee_payment_type', 'advance')
            ->with('employee')
            ->when($employee, fn ($q) => $q->where('employee_id', $employee->id))
            ->when($from, fn ($q) => $q->whereDate('voucher_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('voucher_date', '<=', $to))
            ->orderByDesc('voucher_date');

        if ($employee) {
            $vouchers = $vouchersQuery->get();
            $balance = $ledger->employeeBalance($employee->id);

            return view('employees.advances', [
                'employees' => $employees,
                'employee' => $employee,
                'from' => $from,
                'to' => $to,
                'vouchers' => $vouchers,
                'balance' => $balance,
                'summary' => null,
                'cashAccounts' => $cashAccounts,
                'advancesAccountId' => $advancesAccountId,
            ]);
        }

        $vouchers = $vouchersQuery->get();

        $summary = $vouchers
            ->groupBy('employee_id')
            ->map(function ($rows) use ($ledger) {
                $emp = $rows->first()->employee;

                return [
                    'employee' => $emp,
                    'count' => $rows->count(),
                    'total_given' => $rows->where('status', 'posted')->sum('amount'),
                    'balance' => $emp ? $ledger->employeeBalance($emp->id) : 0.0,
                ];
            })
            ->filter(fn ($row) => $row['employee']);

        // موظف عنده رصيد افتتاحي بس بدون أي سند صرف فعلي (مستورد من نظام سابق مثلًا) ما
        // يظهر بالتجميع أعلاه لأنه مبني على سندات الصرف فقط — نضيفه يدويًا هنا.
        $missingIds = $ledger->allEmployeeIdsWithActivity()->diff($summary->keys());
        if ($missingIds->isNotEmpty()) {
            $missingEmployees = $employees->whereIn('id', $missingIds);
            foreach ($missingEmployees as $emp) {
                $summary->put($emp->id, [
                    'employee' => $emp,
                    'count' => 0,
                    'total_given' => 0.0,
                    'balance' => $ledger->employeeBalance($emp->id),
                ]);
            }
        }

        $summary = $summary->sortByDesc('balance')->values();

        return view('employees.advances', [
            'employees' => $employees,
            'employee' => null,
            'from' => $from,
            'to' => $to,
            'vouchers' => collect(),
            'balance' => null,
            'summary' => $summary,
            'cashAccounts' => $cashAccounts,
            'advancesAccountId' => $advancesAccountId,
        ]);
    }
}
