<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\DailyClosingService;
use App\Services\EmployeeScopeService;
use App\Services\ExpensePostingService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** المصروفات (وحدة «المصروفات» — «وزن بدون مخزون»، تحت قسم «الحسابات»). */
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true) ? $request->query('status') : 'all';
        $accountId = (int) $request->query('account') ?: null;
        $from = $request->query('date_from') ?: null;
        $to = $request->query('date_to') ?: null;

        $expenses = Expense::with(['cashAccount', 'expenseAccount'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('expense_no', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('vendor_name', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($accountId, fn ($q) => $q->where('expense_account_id', $accountId))
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to))
            ->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        $posted = Expense::where('status', 'posted')
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to));
        $summary = [
            'total' => Expense::count(),
            'draft' => Expense::where('status', 'draft')->count(),
            'posted_amount' => (float) (clone $posted)->sum('amount'),
            'posted_vat' => (float) (clone $posted)->sum('vat_amount'),
            'posted_total' => (float) (clone $posted)->sum('total'),
        ];

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        $expenseAccounts = ExpensePostingService::expenseAccounts();
        $filters = ['search' => $search, 'status' => $status, 'account' => $accountId, 'date_from' => $from, 'date_to' => $to];

        return view('accounting.expenses.index', compact('expenses', 'search', 'status', 'summary', 'cashAccounts', 'expenseAccounts', 'filters'));
    }

    public function store(Request $request, ExpensePostingService $posting)
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'expense_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'description' => ['required', 'string', 'max:255'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'vendor_vat_number' => ['nullable', 'string', 'max:20'],
            'reference' => ['nullable', 'string', 'max:100'],
            'tax_mode' => ['required', Rule::in(array_keys(Expense::TAX_MODES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! in_array((int) $validated['cash_account_id'], app(EmployeeScopeService::class)->cashAccounts()->pluck('id')->all(), true)) {
            return back()->withInput()->with('error', 'لا تملك صلاحية على هذا الصندوق.');
        }
        if (! ExpensePostingService::expenseAccounts()->contains('id', (int) $validated['expense_account_id'])) {
            return back()->withInput()->withErrors(['expense_account_id' => 'اختر حساب مصروفات فرعيًا.']);
        }

        try {
            app(DailyClosingService::class)->assertDateOpen($validated['expense_date'], 'expense_date');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        [$net, $vat, $total] = Expense::split((float) $validated['amount'], $validated['tax_mode']);
        $expense = Expense::create(array_merge($validated, [
            'expense_no' => Expense::nextNumber(),
            'amount' => $net,
            'vat_amount' => $vat,
            'total' => $total,
            'status' => 'draft',
            'created_by_employee_id' => current_employee()?->id,
        ]));

        if ($request->boolean('post_now')) {
            try {
                $posting->post($expense);
            } catch (ValidationException $e) {
                return redirect()->route('accounting.expenses.index')->with('error', 'حُفظ المصروف '.$expense->expense_no.' كمسودة ولم يُرحّل: '.collect($e->errors())->flatten()->first());
            }

            return redirect()->route('accounting.expenses.index')->with('status', 'تم حفظ وترحيل المصروف '.$expense->expense_no.'.');
        }

        return redirect()->route('accounting.expenses.index')->with('status', 'تم حفظ المصروف '.$expense->expense_no.' كمسودة.');
    }

    public function post(Expense $expense, ExpensePostingService $posting)
    {
        try {
            $posting->post($expense);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('status', 'تم ترحيل المصروف '.$expense->expense_no.'.');
    }

    public function cancel(Expense $expense, ExpensePostingService $posting)
    {
        try {
            $wasPosted = $expense->status === 'posted';
            $posting->cancel($expense);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('status', $wasPosted ? 'تم إلغاء المصروف بقيد عكسي.' : 'تم إلغاء المسودة.');
    }
}
