<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Exhibition;
use App\Models\ExhibitionExpense;
use App\Models\ExhibitionSale;
use App\Models\PrintTemplate;
use App\Models\Supplier;
use App\Services\ExhibitionCashBoxService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExhibitionController extends Controller
{
    public function index(Request $request)
    {
        $exhibitions = Exhibition::orderByDesc('start_date')->get();

        $counts = [
            'all' => $exhibitions->count(),
            'draft' => $exhibitions->where('status', 'draft')->count(),
            'active' => $exhibitions->where('status', 'active')->count(),
            'closed' => $exhibitions->where('status', 'closed')->count(),
            'archived' => $exhibitions->where('status', 'archived')->count(),
        ];

        return view('exhibitions.index', compact('exhibitions', 'counts'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $exhibitions = Exhibition::query()
            ->where(fn ($q) => $q->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"))
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($e) => ['id' => $e->id, 'number' => $e->code, 'name' => $e->name]);

        return response()->json($exhibitions);
    }

    public function create()
    {
        return view('exhibitions.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'organizer_name' => ['nullable', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'enable_cash_box' => ['nullable', 'boolean'],
            'cash_box_opening_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $exhibition = Exhibition::create([
            'name' => $validated['name'],
            'location' => $validated['location'] ?? null,
            'city' => $validated['city'] ?? null,
            'organizer_name' => $validated['organizer_name'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'code' => Exhibition::nextCode($validated['city'] ?? null),
            'status' => 'draft',
            'created_by_employee_id' => current_employee()?->id,
        ]);

        if ($request->boolean('enable_cash_box')) {
            CashAccount::forExhibition($exhibition, (float) ($validated['cash_box_opening_balance'] ?? 0));
        }

        return redirect()->route('exhibitions.show', $exhibition)->with('status', 'تم إنشاء المعرض — '.$exhibition->code);
    }

    public function edit(Exhibition $exhibition)
    {
        abort_if(in_array($exhibition->status, ['closed', 'archived'], true), 422, 'لا يمكن تعديل معرض مُقفل.');

        $revenueAccounts = $this->accountsFor('revenue', 'credit');
        $costOfSalesAccounts = $this->accountsFor('cost_of_sales', 'debit');
        $liabilityAccounts = $this->accountsFor('liability', 'credit');
        $assetAccounts = $this->accountsFor('asset', 'debit');
        $saleTemplates = PrintTemplate::forType('exhibition_sale_invoice')->orderBy('name')->get();
        $returnTemplates = PrintTemplate::forType('exhibition_sale_return')->orderBy('name')->get();
        $cashBox = $exhibition->cashAccount;

        return view('exhibitions.edit', compact('exhibition', 'revenueAccounts', 'costOfSalesAccounts', 'liabilityAccounts', 'assetAccounts', 'saleTemplates', 'returnTemplates', 'cashBox'));
    }

    public function update(Request $request, Exhibition $exhibition)
    {
        abort_if(in_array($exhibition->status, ['closed', 'archived'], true), 422, 'لا يمكن تعديل معرض مُقفل.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'organizer_name' => ['nullable', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'revenue_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'cost_of_sales_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'external_supplier_payable_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'customer_receivable_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'sale_template_id' => ['nullable', TenantRule::exists('print_templates')],
            'return_template_id' => ['nullable', TenantRule::exists('print_templates')],
            'enable_cash_box' => ['nullable', 'boolean'],
            'cash_box_opening_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $exhibition->update(collect($validated)->except(['enable_cash_box', 'cash_box_opening_balance'])->all());

        // يُفعَّل الصندوق مرة واحدة فقط — لو عنده صندوق بالفعل نتجاهل الحقلين (forExhibition
        // idempotent أصلاً، لكن ما فيه داعي لإعادة قراءة رصيد افتتاحي بعد أول تفعيل).
        if ($request->boolean('enable_cash_box') && ! $exhibition->cashAccount) {
            CashAccount::forExhibition($exhibition, (float) ($validated['cash_box_opening_balance'] ?? 0));
        }

        return redirect()->route('exhibitions.show', $exhibition)->with('status', 'تم تحديث بيانات المعرض.');
    }

    private function accountsFor(string $type, string $normalBalance)
    {
        return AccountingAccount::where('is_active', true)
            ->where('is_group', false)
            ->where('account_type', $type)
            ->where('normal_balance', $normalBalance)
            ->orderBy('code')
            ->get(['id', 'code', 'name_ar']);
    }

    public function show(Exhibition $exhibition)
    {
        $exhibition->load(['createdBy', 'costCenter', 'closingReport', 'cashAccount']);

        $summary = [
            'products_total' => $exhibition->products()->count(),
            'products_available' => $exhibition->products()->where('status', 'available')->count(),
            'products_remaining_qty' => (int) $exhibition->products()->sum('remaining_quantity'),
            'sales_count' => ExhibitionSale::where('exhibition_id', $exhibition->id)->where('status', 'posted')->count(),
            'sales_total' => (float) ExhibitionSale::where('exhibition_id', $exhibition->id)->where('status', 'posted')->sum('total'),
            // كل مصروف مسجَّل (مسودة أو مُرحّل) — الترحيل المحاسبي مؤجَّل لوقت الإقفال، فما فيه
            // داعي ينتظر المستخدم لين يقفل المعرض عشان يشوف مصاريفه الفعلية بلوحة المعرض.
            'expenses_total' => (float) ExhibitionExpense::where('exhibition_id', $exhibition->id)->where('status', '!=', 'canceled')->get()->sum(fn ($e) => $e->total()),
        ];
        $summary['net_after_expenses'] = round($summary['sales_total'] - $summary['expenses_total'], 2);

        $recentSales = ExhibitionSale::where('exhibition_id', $exhibition->id)->latest()->limit(8)->get();
        $recentExpenses = ExhibitionExpense::where('exhibition_id', $exhibition->id)->latest()->limit(8)->get();

        $cashBox = $exhibition->cashAccount;
        $cashBoxBalance = null;
        $cashBoxFormData = [];
        if ($cashBox && $cashBox->is_active) {
            $cashBoxBalance = app(ExhibitionCashBoxService::class)->operationalBalance($cashBox);
            $cashBoxFormData = [
                'cashAccounts' => collect([$cashBox]),
                'customers' => Customer::orderBy('name')->get(),
                'suppliers' => Supplier::orderBy('name')->get(),
                'employees' => Employee::where('is_active', true)->orderBy('name')->get(),
                'accounts' => AccountingAccount::where('is_group', false)->where('is_active', true)->orderBy('code')->get(),
            ];
        }

        return view('exhibitions.show', compact('exhibition', 'summary', 'recentSales', 'recentExpenses', 'cashBox', 'cashBoxBalance', 'cashBoxFormData'));
    }

    public function activate(Exhibition $exhibition)
    {
        abort_if($exhibition->status !== 'draft', 422, 'لا يمكن تفعيل هذا المعرض بحالته الحالية.');

        $exhibition->update(['status' => 'active']);

        return back()->with('status', 'تم تفعيل المعرض — البيع والمصاريف متاحة الآن.');
    }
}
