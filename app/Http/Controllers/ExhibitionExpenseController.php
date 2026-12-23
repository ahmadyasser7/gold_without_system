<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Exhibition;
use App\Models\ExhibitionExpense;
use App\Services\DailyClosingService;
use App\Services\EmployeeScopeService;
use App\Services\ExhibitionExpenseService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ExhibitionExpenseController extends Controller
{
    public function index(Request $request, Exhibition $exhibition)
    {
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true) ? $request->query('status') : 'all';

        $query = $exhibition->expenses();
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $expenses = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total' => $exhibition->expenses()->count(),
            'posted_total' => (float) $exhibition->expenses()->where('status', 'posted')->get()->sum(fn ($e) => $e->total()),
            'unpaid_remaining' => (float) $exhibition->expenses()->where('status', 'posted')->get()->sum(fn ($e) => $e->remaining()),
        ];

        return view('exhibitions.expenses.index', compact('exhibition', 'expenses', 'status', 'summary'));
    }

    public function create(Exhibition $exhibition)
    {
        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        // صندوق المعرض الخاص به تحديدًا (لو مفعّل) يُضاف يدويًا — مستثنى من القائمة العامة
        // أعلاه عمدًا (راجع EmployeeScopeService::cashAccounts).
        if ($exhibition->cashAccount && $exhibition->cashAccount->is_active) {
            $cashAccounts->push($exhibition->cashAccount);
        }

        return view('exhibitions.expenses.create', compact('exhibition', 'cashAccounts'));
    }

    public function store(Request $request, Exhibition $exhibition)
    {
        $validated = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(ExhibitionExpense::CATEGORY_LABELS))],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
            'cash_account_id' => ['nullable', TenantRule::exists('cash_accounts')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ((float) ($validated['paid_now'] ?? 0) > 0 && empty($validated['cash_account_id'])) {
            return back()->withInput()->withErrors(['cash_account_id' => 'اختر الصندوق المدفوع منه.']);
        }

        if ((float) ($validated['paid_now'] ?? 0) > 0) {
            app(DailyClosingService::class)->assertDateOpen($validated['expense_date'], 'expense_date');
        }

        $expense = $exhibition->expenses()->create([
            'category' => $validated['category'],
            'expense_date' => $validated['expense_date'],
            'amount' => $validated['amount'],
            'tax_amount' => $validated['tax_amount'] ?? 0,
            'accounting_account_id' => ExhibitionExpense::accountIdForCategory($validated['category']),
            'cash_account_id' => $validated['cash_account_id'] ?? null,
            'paid_now' => $validated['paid_now'] ?? 0,
            'notes' => $validated['notes'] ?? null,
            'created_by_employee_id' => current_employee()?->id,
        ]);

        return redirect()->route('exhibitions.expenses.show', [$exhibition, $expense])->with('status', 'تم حفظ المصروف كمسودة.');
    }

    public function edit(Exhibition $exhibition, ExhibitionExpense $expense)
    {
        if ($expense->status !== 'draft') {
            return redirect()->route('exhibitions.expenses.show', [$exhibition, $expense]);
        }

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        if ($exhibition->cashAccount && $exhibition->cashAccount->is_active) {
            $cashAccounts->push($exhibition->cashAccount);
        }

        return view('exhibitions.expenses.edit', compact('exhibition', 'expense', 'cashAccounts'));
    }

    public function update(Request $request, Exhibition $exhibition, ExhibitionExpense $expense)
    {
        $this->ensureDraft($expense);

        $validated = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(ExhibitionExpense::CATEGORY_LABELS))],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
            'cash_account_id' => ['nullable', TenantRule::exists('cash_accounts')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ((float) ($validated['paid_now'] ?? 0) > 0 && empty($validated['cash_account_id'])) {
            return back()->withInput()->withErrors(['cash_account_id' => 'اختر الصندوق المدفوع منه.']);
        }

        if ((float) ($validated['paid_now'] ?? 0) > 0) {
            app(DailyClosingService::class)->assertDateOpen($validated['expense_date'], 'expense_date');
        }

        $expense->update([
            'category' => $validated['category'],
            'expense_date' => $validated['expense_date'],
            'amount' => $validated['amount'],
            'tax_amount' => $validated['tax_amount'] ?? 0,
            'accounting_account_id' => ExhibitionExpense::accountIdForCategory($validated['category']),
            'cash_account_id' => $validated['cash_account_id'] ?? null,
            'paid_now' => $validated['paid_now'] ?? 0,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('exhibitions.expenses.show', [$exhibition, $expense])->with('status', 'تم تحديث المصروف.');
    }

    private function ensureDraft(ExhibitionExpense $expense): void
    {
        abort_if($expense->status !== 'draft', 422, 'لا يمكن التعديل على مصروف مُرحّل.');
    }

    public function show(Exhibition $exhibition, ExhibitionExpense $expense)
    {
        $expense->load('account', 'cashAccount', 'createdBy', 'journalEntry.lines.account', 'payments.cashAccount');
        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();

        return view('exhibitions.expenses.show', compact('exhibition', 'expense', 'cashAccounts'));
    }

    public function addPayment(Request $request, Exhibition $exhibition, ExhibitionExpense $expense, ExhibitionExpenseService $service)
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
        ]);

        try {
            app(DailyClosingService::class)->assertDateOpen($validated['payment_date'], 'payment_date');
            $service->addPayment($expense, $validated);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibitions.expenses.show', [$exhibition, $expense])->with('status', 'تم تسجيل الدفعة.');
    }

    public function cancel(Exhibition $exhibition, ExhibitionExpense $expense)
    {
        abort_if($expense->status !== 'draft', 422, 'لا يمكن إلغاء مصروف مُرحّل.');

        $expense->update(['status' => 'canceled']);

        return back()->with('status', 'تم إلغاء المصروف.');
    }
}
