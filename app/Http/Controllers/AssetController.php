<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Asset;
use App\Models\AssetDepreciation;
use App\Services\AccountingPostingService;
use App\Services\AssetAccountProvisioningService;
use App\Services\AssetDepreciationService;
use App\Services\DailyClosingService;
use App\Services\EmployeeScopeService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $assets = Asset::with(['accountingAccount', 'depreciations'])->orderByDesc('purchase_date')->get();

        $summary = [
            'count' => $assets->count(),
            'total_cost' => $assets->sum('cost'),
            'total_book_value' => $assets->sum(fn (Asset $asset) => $asset->netBookValue()),
        ];

        $editingAsset = $request->filled('edit') ? Asset::find($request->query('edit')) : null;

        return view('assets.index', compact('assets', 'summary', 'editingAsset') + $this->formData());
    }

    public function show(Asset $asset)
    {
        $asset->load([
            'accountingAccount', 'accumulatedDepreciationAccount', 'depreciationExpenseAccount',
            'cashAccount', 'journalEntry',
            'depreciations.journalEntry', 'depreciations.createdBy', 'depreciations.postedBy',
            'movements.createdBy',
        ]);
        $movementJournalEntries = AccountingJournalEntry::whereIn(
            'id',
            $asset->movements->flatMap(fn ($movement) => $movement->journal_entry_ids ?? [])->unique()
        )->get()->keyBy('id');

        return view('assets.show', compact('asset', 'movementJournalEntries'));
    }

    public function store(Request $request, AccountingPostingService $posting)
    {
        $validated = $this->validated($request);

        $asset = DB::transaction(function () use ($validated, $posting) {
            $asset = Asset::create($validated + ['created_by_employee_id' => current_employee()?->id]);

            $cashAccount = $asset->cashAccount;
            if (! $cashAccount->ledger_account_id) {
                throw ValidationException::withMessages([
                    'cash_account_id' => 'الصندوق "'.$cashAccount->name.'" غير مربوط بحساب بشجرة الحسابات بعد.',
                ]);
            }

            $entry = $posting->createDraft(
                'شراء أصل: '.$asset->name,
                [
                    ['accounting_account_id' => $asset->accounting_account_id, 'debit' => $asset->cost],
                    ['accounting_account_id' => $cashAccount->ledger_account_id, 'credit' => $asset->cost],
                ],
                entryDate: $asset->purchase_date->toDateString(),
                sourceType: 'asset',
                sourceId: $asset->id,
            );
            $posting->post($entry);

            $asset->update(['journal_entry_id' => $entry->id]);
            $asset->movements()->create([
                'movement_date' => $asset->purchase_date,
                'movement_type' => 'created',
                'amount' => $asset->cost,
                'new_values' => $this->snapshot($asset),
                'journal_entry_ids' => [$entry->id],
                'reason' => 'إنشاء الأصل وترحيل قيد الشراء',
                'created_by_employee_id' => current_employee()?->id,
            ]);

            return $asset;
        });

        return redirect()->route('assets.index')->with('status', 'تمت إضافة الأصل "'.$asset->name.'" وترحيل قيده المحاسبي.');
    }

    public function update(Request $request, Asset $asset, AccountingPostingService $posting, AssetDepreciationService $depreciationService)
    {
        $request->merge(collect(['cost', 'residual_value', 'useful_life_years', 'depreciation_rate'])
            ->mapWithKeys(fn (string $field) => [$field => $this->englishNumber($request->input($field))])
            ->all());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'accounting_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'accumulated_depreciation_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'depreciation_expense_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'purchase_date' => ['required', 'date'],
            'cost' => ['required', 'numeric', 'min:0.01'],
            'residual_value' => ['required', 'numeric', 'min:0', 'lt:cost'],
            'useful_life_years' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'depreciation_rate' => ['required', 'numeric', 'gt:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'adjustment_date' => ['required', 'date'],
            'correction_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        if (! $this->fixedAssetAccounts()->contains('id', (int) $validated['accounting_account_id'])) {
            throw ValidationException::withMessages([
                'accounting_account_id' => 'اختر حساب أصل ثابت نشطًا من قسم الأصول غير المتداولة.',
            ]);
        }
        $this->validateDepreciationAccounts($validated);

        $earliestDepreciationDate = $asset->depreciations()->min('depreciation_date');
        if ($earliestDepreciationDate && $validated['purchase_date'] > $earliestDepreciationDate) {
            throw ValidationException::withMessages([
                'purchase_date' => 'تاريخ الشراء لا يمكن أن يكون بعد أول حركة إهلاك مسجلة.',
            ]);
        }
        if ($validated['adjustment_date'] < $validated['purchase_date']) {
            throw ValidationException::withMessages([
                'adjustment_date' => 'تاريخ سريان التعديل لا يمكن أن يسبق تاريخ شراء الأصل.',
            ]);
        }

        $accumulated = $asset->accumulatedDepreciation();
        if ((float) $validated['cost'] - (float) $validated['residual_value'] + 0.01 < $accumulated) {
            throw ValidationException::withMessages([
                'cost' => 'القيمة القابلة للإهلاك بعد التعديل أقل من مجمع الإهلاك المرحّل ('.number_format($accumulated, 2).' ر.س).',
            ]);
        }

        $cashAccount = \App\Models\CashAccount::findOrFail($validated['cash_account_id']);
        if (! $cashAccount->ledger_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'الصندوق أو البنك المختار غير مربوط بحساب محاسبي.']);
        }

        DB::transaction(function () use ($asset, $validated, $posting, $depreciationService, $cashAccount, $accumulated) {
            $asset = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $before = $this->snapshot($asset);
            $journalIds = [];

            $purchaseClassificationChanged = (int) $asset->accounting_account_id !== (int) $validated['accounting_account_id']
                || (int) $asset->cash_account_id !== (int) $validated['cash_account_id']
                || abs((float) $asset->cost - (float) $validated['cost']) > 0.001;
            $purchaseDateChanged = $asset->purchase_date->toDateString() !== $validated['purchase_date'];

            if ($purchaseDateChanged) {
                if (! $asset->journalEntry) {
                    throw ValidationException::withMessages(['asset' => 'قيد شراء الأصل غير موجود؛ لا يمكن تعديل البيانات المالية قبل إصلاح الربط.']);
                }

                $originalLines = $asset->journalEntry->lines()->get()->map(fn ($line) => [
                    'line_id' => $line->id,
                    'accounting_account_id' => $line->accounting_account_id,
                    'description' => $line->description,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                ])->all();
                $entry = $posting->updateEntry($asset->journalEntry, [
                    'entry_date' => $validated['purchase_date'],
                    'description' => $asset->journalEntry->description,
                    'correction_reason' => $validated['correction_reason'],
                ], $originalLines);
                $journalIds[] = $entry->id;
            }

            $oldAccumulatedAccountId = (int) $asset->accumulated_depreciation_account_id;
            $newAccumulatedAccountId = (int) $validated['accumulated_depreciation_account_id'];
            $oldCashAccount = \App\Models\CashAccount::findOrFail($asset->cash_account_id);
            if (! $oldCashAccount->ledger_account_id) {
                throw ValidationException::withMessages(['cash_account_id' => 'حساب الدفع السابق غير مربوط بحساب محاسبي.']);
            }
            $asset->update(collect($validated)->only([
                'name', 'accounting_account_id', 'accumulated_depreciation_account_id',
                'depreciation_expense_account_id', 'cash_account_id', 'purchase_date', 'cost',
                'residual_value', 'useful_life_years', 'depreciation_rate', 'notes',
            ])->all());

            $movementType = (float) $validated['cost'] > (float) $before['cost']
                ? 'value_increase'
                : ((float) $validated['cost'] < (float) $before['cost'] ? 'value_decrease' : 'corrected');
            $movement = $asset->movements()->create([
                'movement_date' => $validated['adjustment_date'],
                'movement_type' => $movementType,
                'amount' => abs((float) $validated['cost'] - (float) $before['cost']),
                'old_values' => $before,
                'new_values' => $this->snapshot($asset),
                'journal_entry_ids' => $journalIds,
                'reason' => $validated['correction_reason'],
                'created_by_employee_id' => current_employee()?->id,
            ]);

            if ($purchaseClassificationChanged) {
                $adjustment = $posting->createDraft(
                    'تسوية تعديل الأصل: '.$asset->name,
                    [
                        ['accounting_account_id' => (int) $oldCashAccount->ledger_account_id, 'debit' => (float) $before['cost'], 'description' => 'عكس مصدر الدفع السابق'],
                        ['accounting_account_id' => (int) $before['accounting_account_id'], 'credit' => (float) $before['cost'], 'description' => 'عكس قيمة الأصل السابقة'],
                        ['accounting_account_id' => (int) $validated['accounting_account_id'], 'debit' => (float) $validated['cost'], 'description' => 'إثبات قيمة الأصل المعدلة'],
                        ['accounting_account_id' => (int) $cashAccount->ledger_account_id, 'credit' => (float) $validated['cost'], 'description' => 'إثبات مصدر الدفع المعدل'],
                    ],
                    entryDate: $validated['adjustment_date'],
                    sourceType: 'asset_adjustment',
                    sourceId: $movement->id,
                );
                $posting->post($adjustment);
                $journalIds[] = $adjustment->id;
            }

            if ($oldAccumulatedAccountId !== $newAccumulatedAccountId && $accumulated > 0) {
                $transfer = $posting->createDraft(
                    'نقل مجمع إهلاك الأصل: '.$asset->name,
                    [
                        ['accounting_account_id' => $oldAccumulatedAccountId, 'debit' => $accumulated],
                        ['accounting_account_id' => $newAccumulatedAccountId, 'credit' => $accumulated],
                    ],
                    entryDate: $validated['adjustment_date'],
                    sourceType: 'asset_adjustment',
                    sourceId: $movement->id,
                );
                $posting->post($transfer);
                $journalIds[] = $transfer->id;
            }

            $movement->update(['journal_entry_ids' => $journalIds]);

            $depreciationService->refreshDrafts($asset->fresh());
        });

        return redirect()->route('assets.show', $asset)->with('status', 'تم تحديث الأصل وتسجيل الحركة والقيد المحاسبي المرتبط بها.');
    }

    public function quickStoreAccount(Request $request, AssetAccountProvisioningService $accounts)
    {
        $validated = $request->validate([
            'kind' => ['required', 'in:asset,accumulated,expense'],
            'parent_id' => ['required', TenantRule::exists('accounting_accounts')],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $account = $accounts->createAccount($validated['kind'], (int) $validated['parent_id'], $validated['name']);

        return response()->json(['id' => $account->id, 'label' => $account->name_ar, 'sublabel' => $account->code]);
    }

    public function quickStoreCashAccount(Request $request, AssetAccountProvisioningService $accounts)
    {
        $validated = $request->validate([
            'parent_id' => ['required', TenantRule::exists('accounting_accounts')],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,bank'],
        ]);

        $cash = $accounts->createCashAccount((int) $validated['parent_id'], $validated['name'], $validated['type']);

        return response()->json(['id' => $cash->id, 'label' => $cash->name]);
    }

    public function destroy(Asset $asset, AccountingPostingService $posting)
    {
        if ($asset->depreciations()->exists()) {
            throw ValidationException::withMessages([
                'asset' => 'لا يمكن حذف أصل لديه سجل إهلاك. يجب الحفاظ على السجل المحاسبي المرتبط به.',
            ]);
        }

        DB::transaction(function () use ($asset, $posting) {
            if ($asset->journalEntry) {
                $posting->reverse($asset->journalEntry, 'عكس قيد شراء الأصل: '.$asset->name.' (تم حذف الأصل)');
            }

            $asset->delete();
        });

        return back()->with('status', 'تم حذف الأصل وعكس أثره المحاسبي.');
    }

    public function storeDepreciation(Request $request, Asset $asset, AssetDepreciationService $service)
    {
        $validated = $request->validate([
            'depreciation_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $depreciation = $service->createDraft($asset, $validated['depreciation_date'], $validated['notes'] ?? null);

        return redirect()->route('assets.show', $asset)
            ->with('status', 'تم إنشاء مسودة إهلاك بمبلغ '.number_format((float) $depreciation->amount, 2).' ر.س. راجعها ثم رحّلها يدويًا.');
    }

    public function postDepreciation(Asset $asset, AssetDepreciation $assetDepreciation, AssetDepreciationService $service)
    {
        abort_unless((int) $assetDepreciation->asset_id === (int) $asset->id, 404);

        $service->post($assetDepreciation);

        return redirect()->route('assets.show', $asset)->with('status', 'تم ترحيل إهلاك الأصل وتحديث مجمع الإهلاك وصافي القيمة الدفترية.');
    }

    private function validated(Request $request): array
    {
        $request->merge(collect(['cost', 'residual_value', 'useful_life_years', 'depreciation_rate'])
            ->mapWithKeys(fn (string $field) => [$field => $this->englishNumber($request->input($field))])
            ->all());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'accounting_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'accumulated_depreciation_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'depreciation_expense_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'purchase_date' => ['required', 'date'],
            'cost' => ['required', 'numeric', 'min:0.01'],
            'residual_value' => ['required', 'numeric', 'min:0', 'lt:cost'],
            'useful_life_years' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'depreciation_rate' => ['required', 'numeric', 'gt:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $this->fixedAssetAccounts()->contains('id', (int) $validated['accounting_account_id'])) {
            throw ValidationException::withMessages([
                'accounting_account_id' => 'اختر حساب أصل ثابت نشطًا من قسم الأصول غير المتداولة.',
            ]);
        }

        $this->validateDepreciationAccounts($validated);

        app(DailyClosingService::class)->assertDateOpen($validated['purchase_date'], 'purchase_date');

        return $validated;
    }

    private function englishNumber(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return strtr(trim($value), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٫' => '.', '٬' => '', ',' => '', ' ' => '',
        ]);
    }

    private function formData(): array
    {
        $provisioning = app(AssetAccountProvisioningService::class);

        return [
            'accounts' => $this->fixedAssetAccounts(),
            'accumulatedDepreciationAccounts' => $this->accumulatedDepreciationAccounts(),
            'depreciationExpenseAccounts' => $this->depreciationExpenseAccounts(),
            'cashAccounts' => app(EmployeeScopeService::class)->cashAccounts(),
            'quickAccountParents' => [
                'asset' => $provisioning->parentOptions('asset'),
                'accumulated' => $provisioning->parentOptions('accumulated'),
                'expense' => $provisioning->parentOptions('expense'),
                'cash' => $provisioning->parentOptions('cash'),
            ],
        ];
    }

    private function snapshot(Asset $asset): array
    {
        return [
            'name' => $asset->name,
            'accounting_account_id' => (int) $asset->accounting_account_id,
            'accumulated_depreciation_account_id' => (int) $asset->accumulated_depreciation_account_id,
            'depreciation_expense_account_id' => (int) $asset->depreciation_expense_account_id,
            'cash_account_id' => (int) $asset->cash_account_id,
            'purchase_date' => $asset->purchase_date->toDateString(),
            'cost' => (float) $asset->cost,
            'residual_value' => (float) $asset->residual_value,
            'useful_life_years' => (float) $asset->useful_life_years,
            'depreciation_rate' => (float) $asset->depreciation_rate,
            'notes' => $asset->notes,
        ];
    }

    /**
     * حسابات الأصول الثابتة قد تكون تحت 11 أو 12 حسب نسخة شجرة الحسابات، وقد يوجد
     * بينها مستوى مجموعة إضافي. لذلك نعتمد مسار الحساب واسمه بدل كود أب ثابت.
     */
    private function fixedAssetAccounts(): Collection
    {
        return AccountingAccount::with('parent.parent.parent.parent')
            ->where('account_type', 'asset')
            ->where('is_group', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->filter(function (AccountingAccount $account) {
                $path = [];
                $current = $account;

                while ($current) {
                    $path[] = $current->name_ar;
                    $current = $current->parent;
                }

                $pathText = implode(' ', $path);
                $belongsToFixedAssets = str_contains($pathText, 'غير المتداول')
                    || str_contains($pathText, 'الثابت')
                    || str_contains($pathText, 'ثابتة');
                $isAccumulatedDepreciation = str_contains($pathText, 'مجمع')
                    && (str_contains($pathText, 'اهلاك') || str_contains($pathText, 'إهلاك'));

                return $belongsToFixedAssets
                    && ! $isAccumulatedDepreciation
                    && $account->normal_balance === 'debit';
            })
            ->values();
    }

    private function accumulatedDepreciationAccounts(): Collection
    {
        return $this->postingAccounts(['asset'])
            ->filter(fn (AccountingAccount $account) => $this->isDepreciationPath($account, true))
            ->values();
    }

    private function depreciationExpenseAccounts(): Collection
    {
        return $this->postingAccounts(['expense', 'other_expense'])
            ->filter(fn (AccountingAccount $account) => $this->isDepreciationPath($account))
            ->values();
    }

    private function postingAccounts(array $types): Collection
    {
        return AccountingAccount::with('parent.parent.parent.parent')
            ->whereIn('account_type', $types)
            ->where('is_group', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    private function isDepreciationPath(AccountingAccount $account, bool $requiresAccumulated = false): bool
    {
        $path = [];
        $current = $account;

        while ($current) {
            $path[] = $current->name_ar;
            $current = $current->parent;
        }

        $pathText = implode(' ', $path);
        $hasDepreciation = str_contains($pathText, 'اهلاك')
            || str_contains($pathText, 'إهلاك')
            || str_contains($pathText, 'استهلاك');

        return $hasDepreciation && (! $requiresAccumulated || str_contains($pathText, 'مجمع'));
    }

    private function validateDepreciationAccounts(array $validated): void
    {
        if (! $this->accumulatedDepreciationAccounts()->contains('id', (int) $validated['accumulated_depreciation_account_id'])) {
            throw ValidationException::withMessages([
                'accumulated_depreciation_account_id' => 'اختر حساب مجمع إهلاك نشطًا يقبل الترحيل.',
            ]);
        }

        if (! $this->depreciationExpenseAccounts()->contains('id', (int) $validated['depreciation_expense_account_id'])) {
            throw ValidationException::withMessages([
                'depreciation_expense_account_id' => 'اختر حساب مصروف إهلاك نشطًا يقبل الترحيل.',
            ]);
        }
    }
}
