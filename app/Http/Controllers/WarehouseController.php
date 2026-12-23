<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Support\DepositAccountOptions;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = Warehouse::withCount('items')->orderBy('name')->get();

        $editingWarehouse = $request->filled('edit')
            ? Warehouse::find($request->query('edit'))
            : null;

        $valuations = app(\App\Services\WarehouseValuationService::class)->forWarehouses($warehouses);

        return view('warehouses.index', array_merge(compact('warehouses', 'editingWarehouse', 'valuations'), $this->accountOptions()));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        Warehouse::create($validated);

        return redirect()->route('warehouses.index')->with('status', 'تمت إضافة المستودع.');
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $this->validated($request, $warehouse);

        $warehouse->update($validated);

        return redirect()->route('warehouses.index')->with('status', 'تم تحديث المستودع.');
    }

    public function destroy(Warehouse $warehouse)
    {
        if ($warehouse->items()->exists()) {
            return back()->with('error', 'لا يمكن حذف مستودع فيه قطع مخزون.');
        }

        $warehouse->delete();

        return back()->with('status', 'تم حذف المستودع.');
    }

    public function salesDefaults()
    {
        $warehouses = Warehouse::where('type', 'inventory')->orderBy('name')->get();
        $cashAccounts = CashAccount::where('is_active', true)->whereNotNull('ledger_account_id')->orderBy('name')->get();
        $inventoryAccounts = $this->accountsFor('asset', 'debit');
        $revenueAccounts = $this->accountsFor('revenue', 'credit');
        $costOfSalesAccounts = $this->accountsFor('cost_of_sales', 'debit');

        $paymentDefaults = Setting::current();

        return view('settings.sales-defaults', compact(
            'warehouses', 'cashAccounts', 'inventoryAccounts', 'revenueAccounts', 'costOfSalesAccounts', 'paymentDefaults'
        ));
    }

    /** الافتراضي العام لحساب الاستلام حسب طريقة الدفع على مستوى مساحة العمل (فواتير البيع وسندات القبض والصرف). */
    public function updatePaymentDefaults(Request $request)
    {
        $cashRule = Rule::exists('cash_accounts', 'id')->where('workspace_id', current_workspace()->id)->where('is_active', true)->whereNotNull('ledger_account_id');
        $validated = $request->validate([
            'default_cash_account_id' => ['nullable', $cashRule],
            'default_transfer_account_id' => ['nullable', $cashRule],
            'default_card_account_id' => ['nullable', $cashRule],
        ]);

        Setting::current()->update([
            'default_cash_account_id' => $validated['default_cash_account_id'] ?? null,
            'default_transfer_account_id' => $validated['default_transfer_account_id'] ?? null,
            'default_card_account_id' => $validated['default_card_account_id'] ?? null,
        ]);

        return back()->with('status', 'تم حفظ حسابات الاستلام الافتراضية لمساحة العمل.');
    }

    public function updateSalesDefaults(Request $request)
    {
        $workspaceId = current_workspace()->id;
        $cashRule = Rule::exists('cash_accounts', 'id')->where('workspace_id', $workspaceId);
        $accountRule = Rule::exists('accounting_accounts', 'id')->where('workspace_id', $workspaceId);
        $validated = $request->validate([
            'warehouses' => ['required', 'array'],
            'warehouses.*.inventory_account_id' => ['nullable', $accountRule],
            'warehouses.*.revenue_account_id' => ['nullable', $accountRule],
            'warehouses.*.cost_of_sales_account_id' => ['nullable', $accountRule],
            'warehouses.*.default_cash_account_id' => ['nullable', $cashRule],
            'warehouses.*.default_transfer_account_id' => ['nullable', $cashRule],
            'warehouses.*.default_card_account_id' => ['nullable', $cashRule],
        ]);

        $warehouseIds = collect(array_keys($validated['warehouses']))->map(fn ($id) => (int) $id);
        $warehouses = Warehouse::where('type', 'inventory')->whereIn('id', $warehouseIds)->get()->keyBy('id');
        if ($warehouses->count() !== $warehouseIds->unique()->count()) {
            throw ValidationException::withMessages(['warehouses' => 'أحد المستودعات المحددة غير صالح لهذه الإعدادات.']);
        }

        $cashAccountIds = collect($validated['warehouses'])->flatMap(fn ($row) => [
            $row['default_cash_account_id'] ?? null,
            $row['default_transfer_account_id'] ?? null,
            $row['default_card_account_id'] ?? null,
        ])->filter()->unique();
        if (CashAccount::whereIn('id', $cashAccountIds)->where(function ($query) {
            $query->where('is_active', false)->orWhereNull('ledger_account_id');
        })->exists()) {
            throw ValidationException::withMessages(['warehouses' => 'حسابات الدفع الافتراضية يجب أن تكون نشطة ومربوطة بشجرة الحسابات.']);
        }

        DB::transaction(function () use ($validated, $warehouses) {
            foreach ($validated['warehouses'] as $warehouseId => $defaults) {
                $warehouses->get((int) $warehouseId)->update($defaults);
            }
        });

        return back()->with('status', 'تم حفظ إعدادات البيع والحسابات والدفع الافتراضية لكل مستودع.');
    }

    private function validated(Request $request, ?Warehouse $warehouse = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'regex:/^[A-Za-z0-9]{1,10}$/', Rule::unique('warehouses', 'code')->ignore($warehouse?->id)->where('workspace_id', current_workspace()->id)],
            'type' => ['required', Rule::in(Warehouse::TYPES)],
            'inventory_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'revenue_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'cost_of_sales_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'manufacturing_revenue_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'deposit_account_id' => ['nullable', Rule::in(DepositAccountOptions::ids()->all())],
            'offer_holding_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'offer_cost_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'offer_revenue_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'offer_liability_customer_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'offer_liability_supplier_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
        ]);

        // الحقول المرتبطة بالنوع الغير مختار تُصفّر دايمًا، بغض النظر عمّا وصل بالطلب
        if ($validated['type'] === 'offer') {
            $validated['inventory_account_id'] = null;
            $validated['revenue_account_id'] = null;
            $validated['cost_of_sales_account_id'] = null;
            $validated['manufacturing_revenue_account_id'] = null;
        } else {
            $validated['offer_holding_account_id'] = null;
            $validated['offer_cost_account_id'] = null;
            $validated['offer_revenue_account_id'] = null;
            $validated['offer_liability_customer_account_id'] = null;
            $validated['offer_liability_supplier_account_id'] = null;
        }

        return $validated;
    }

    private function accountOptions(): array
    {
        return [
            'inventoryAccounts' => $this->accountsFor('asset', 'debit'),
            'revenueAccounts' => $this->accountsFor('revenue', 'credit'),
            'costOfSalesAccounts' => $this->accountsFor('cost_of_sales', 'debit'),
            'liabilityAccounts' => $this->accountsFor('liability', 'credit'),
            'depositAccounts' => DepositAccountOptions::accounts(),
        ];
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
}
