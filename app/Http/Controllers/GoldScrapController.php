<?php

namespace App\Http\Controllers;

use App\Models\CategoryWeightBalance;
use App\Models\CashAccount;
use App\Models\GoldScrap;
use App\Models\PaymentVoucher;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Services\AccountingPostingService;
use App\Services\CashDocumentPostingService;
use App\Services\PartyAccountProvisioningService;
use App\Services\EmployeeScopeService;
use App\Support\CurrentWorkspace;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * إتلاف الذهب (مساحة «وزن» فقط): يحوّل وزنًا من رصيد عيار أقل (18/21/22…) إلى رصيد عيار 24 بالمستودع نفسه.
 * الوزن الناتج = الوزن × العيار ÷ 24 ويُحسب بالخادم دائمًا (الشاشة تعرضه فوريًا فقط)، والفرق بين الوزنين
 * هو «فرق العيار». التكلفة تنتقل كاملة (متوسط التكلفة المرجّح للمصدر × الوزن) إلى رصيد 24، ومعها «المصنعية»
 * (مبلغ بالريال اختياري) تُضاف لتكلفة رصيد 24 وتُرحَّل محاسبيًا: مدين حساب مخزون المستودع، ودائن الصندوق/البنك
 * (سند صرف) أو المورد (آجل).
 */
class GoldScrapController extends Controller
{
    public function index()
    {
        $scraps = GoldScrap::with(['sourceCategory', 'targetCategory', 'warehouse', 'createdByEmployee'])
            ->orderByDesc('scrap_date')->orderByDesc('id')->limit(100)->get();

        return view('gold-scraps.index', compact('scraps'));
    }

    public function create()
    {
        $allowed = app(EmployeeScopeService::class)->allowedWarehouseIds();

        $balances = CategoryWeightBalance::with(['category', 'warehouse'])
            ->where('weight_grams', '>', 0)
            ->when($allowed !== null, fn ($q) => $q->whereIn('warehouse_id', $allowed))
            ->get()
            ->filter(fn ($b) => $b->category && (int) $b->category->karat > 0 && (int) $b->category->karat < GoldScrap::TARGET_KARAT)
            ->sortBy([fn ($b) => $b->category->karat, fn ($b) => $b->warehouse->name ?? ''])
            ->values();

        $targets = $this->targetCategories();

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        return view('gold-scraps.create', compact('balances', 'targets', 'cashAccounts', 'suppliers'));
    }

    public function store(Request $request)
    {
        $allowed = app(EmployeeScopeService::class)->allowedWarehouseIds();

        $validated = $request->validate([
            'scrap_date' => ['required', 'date'],
            'balance_id' => ['required', 'integer', TenantRule::exists('category_weight_balances')],
            'target_category_id' => ['required', 'integer', TenantRule::exists('product_categories')],
            'weight_g' => ['required', 'numeric', 'gt:0'],
            'manufacturing_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'fee_payment_type' => [Rule::requiredIf(fn () => (float) $request->input('manufacturing_fee') > 0), 'nullable', Rule::in(['cash', 'supplier'])],
            'fee_cash_account_id' => ['nullable', 'required_if:fee_payment_type,cash', 'integer', TenantRule::exists('cash_accounts')],
            'fee_supplier_id' => ['nullable', 'required_if:fee_payment_type,supplier', 'integer', TenantRule::exists('suppliers')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $weight = round((float) $validated['weight_g'], 3);
        $fee = round((float) ($validated['manufacturing_fee'] ?? 0), 2);

        $scrap = DB::transaction(function () use ($validated, $weight, $fee, $allowed) {
            $workspaceId = (int) CurrentWorkspace::id();
            $source = CategoryWeightBalance::with(['category', 'warehouse'])->findOrFail($validated['balance_id']);
            $target = ProductCategory::findOrFail($validated['target_category_id']);

            if ($allowed !== null && ! in_array((int) $source->warehouse_id, $allowed, true)) {
                abort(403, 'المستودع "'.($source->warehouse->name ?? '').'" خارج نطاق صلاحياتك.');
            }

            $karat = (int) ($source->category->karat ?? 0);
            if (! $source->category?->isWeightPool() || $karat <= 0 || $karat >= GoldScrap::TARGET_KARAT) {
                throw ValidationException::withMessages(['balance_id' => 'اختر رصيدًا بعيار أقل من 24 للتحويل منه.']);
            }
            if (! $target->isWeightPool() || (int) $target->karat !== GoldScrap::TARGET_KARAT || ! $target->is_active) {
                throw ValidationException::withMessages(['target_category_id' => 'التصنيف الهدف يجب أن يكون تصنيف ذهب بالوزن عيار 24.']);
            }

            $employeeId = current_employee()?->id;
            $number = GoldScrap::nextNumber();
            $pure = GoldScrap::pureWeight($weight, $karat);

            $scrap = GoldScrap::create([
                'scrap_no' => $number,
                'scrap_date' => $validated['scrap_date'],
                'warehouse_id' => $source->warehouse_id,
                'source_category_id' => $source->product_category_id,
                'target_category_id' => $target->id,
                'source_karat' => $karat,
                'source_weight_g' => $weight,
                'target_weight_g' => $pure,
                'karat_diff_g' => round($weight - $pure, 3),
                'cost_amount' => 0,
                'manufacturing_fee' => $fee,
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => $employeeId,
            ]);

            $meta = [
                'ref_type' => 'gold_scrap', 'ref_id' => $scrap->id, 'ref_no' => $number,
                'created_by_employee_id' => $employeeId, 'moved_at' => now(),
            ];

            // يخصم من العيار المصدر (يرفض إن لم يكفِ الرصيد) ثم يُدخل نفس التكلفة كاملة + المصنعية على عيار 24
            $out = CategoryWeightBalance::deduct($source->product_category_id, $source->warehouse_id, $workspaceId, $weight, $meta + ['movement_type' => 'scrap_out']);
            CategoryWeightBalance::receive($target->id, $source->warehouse_id, $workspaceId, $pure, round((float) $out['cogs'] + $fee, 2), $meta + ['movement_type' => 'scrap_in']);

            $scrap->update(['cost_amount' => $out['cogs']]);

            if ($fee > 0) {
                $this->postFee($scrap, $source, $validated, $fee);
            }

            return $scrap;
        });

        return redirect()->route('gold-scraps.show', $scrap)->with('status', 'تم حفظ إتلاف الذهب وتحويل الوزن إلى عيار 24.');
    }

    /**
     * ترحيل المصنعية: مدين حساب مخزون المستودع (يرتفع بقيمة المصنعية فيطابق تكلفة رصيد 24)،
     * ودائن الصندوق/البنك بسند صرف، أو المورد (ذمة آجلة).
     */
    private function postFee(GoldScrap $scrap, CategoryWeightBalance $source, array $validated, float $fee): void
    {
        $inventoryAccountId = $source->warehouse?->inventory_account_id;
        if (! $inventoryAccountId) {
            throw ValidationException::withMessages([
                'manufacturing_fee' => 'حدّد «حساب المخزون» لمستودع "'.($source->warehouse->name ?? '').'" من إعدادات المستودعات قبل تسجيل مصنعية.',
            ]);
        }

        $employeeId = current_employee()?->id;

        if ($validated['fee_payment_type'] === 'cash') {
            $cash = CashAccount::findOrFail($validated['fee_cash_account_id']);
            if (! app(EmployeeScopeService::class)->canUseCashAccount((int) $cash->id)) {
                throw ValidationException::withMessages(['fee_cash_account_id' => 'الحساب المالي المحدد غير مسموح لك باستخدامه.']);
            }

            $voucher = PaymentVoucher::create([
                'voucher_no' => PaymentVoucher::nextNumber(),
                'cash_account_id' => $cash->id,
                'counter_account_id' => $inventoryAccountId,
                'voucher_date' => $scrap->scrap_date->toDateString(),
                'payee_type' => 'other',
                'payee_name' => 'مصنعية إتلاف ذهب',
                'amount' => $fee,
                'method' => $cash->type === 'bank' ? 'transfer' : 'cash',
                'reference' => $scrap->scrap_no,
                'status' => 'draft',
                'notes' => 'مصنعية إتلاف الذهب '.$scrap->scrap_no,
                'created_by_employee_id' => $employeeId,
            ]);
            app(CashDocumentPostingService::class)->postPayment($voucher);
            $scrap->update(['fee_payment_type' => 'cash', 'fee_payment_voucher_id' => $voucher->id]);

            return;
        }

        $supplier = Supplier::findOrFail($validated['fee_supplier_id']);
        $posting = app(AccountingPostingService::class);
        $entry = $posting->createDraft(
            'مصنعية إتلاف الذهب '.$scrap->scrap_no.' — '.$supplier->name,
            [
                ['accounting_account_id' => $inventoryAccountId, 'debit' => $fee, 'description' => 'مصنعية إتلاف ذهب '.$scrap->scrap_no],
                ['accounting_account_id' => app(PartyAccountProvisioningService::class)->supplierAccountId($supplier), 'credit' => $fee,
                    'party_type' => 'supplier', 'party_id' => $supplier->id, 'description' => 'مصنعية إتلاف ذهب '.$scrap->scrap_no],
            ],
            entryDate: $scrap->scrap_date->toDateString(),
            sourceType: 'gold_scrap',
            sourceId: $scrap->id,
        );
        $posting->post($entry);
        $scrap->update(['fee_payment_type' => 'supplier', 'fee_supplier_id' => $supplier->id, 'fee_journal_entry_id' => $entry->id]);
    }

    public function show(GoldScrap $goldScrap)
    {
        $goldScrap->load(['sourceCategory', 'targetCategory', 'warehouse', 'createdByEmployee', 'feePaymentVoucher', 'feeSupplier']);

        return view('gold-scraps.show', ['scrap' => $goldScrap]);
    }

    private function targetCategories()
    {
        return ProductCategory::where('tracking_mode', 'weight_pool')
            ->where('karat', GoldScrap::TARGET_KARAT)->where('is_active', true)->orderBy('name')->get();
    }
}
