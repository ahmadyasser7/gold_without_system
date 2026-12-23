<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntryLine;
use App\Models\CashAccount;
use App\Models\Warehouse;
use App\Support\TenantRule;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountingAccountController extends Controller
{
    public function index(Request $request)
    {
        $allAccounts = AccountingAccount::orderBy('code')->get();
        $isEmpty = $allAccounts->isEmpty();
        $groupAccounts = $allAccounts->where('is_group', true)->values();

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => (string) $request->query('type', ''),
            'active' => (string) $request->query('active', ''),
        ];
        $hasFilters = $filters['q'] !== '' || $filters['type'] !== '' || $filters['active'] !== '';

        $matchingIds = $allAccounts
            ->filter(function (AccountingAccount $account) use ($filters) {
                $matchesSearch = $filters['q'] === ''
                    || str_contains(mb_strtolower($account->code), mb_strtolower($filters['q']))
                    || str_contains(mb_strtolower($account->name_ar), mb_strtolower($filters['q']))
                    || str_contains(mb_strtolower((string) $account->name_en), mb_strtolower($filters['q']));
                $matchesType = $filters['type'] === '' || $account->account_type === $filters['type'];
                $matchesStatus = $filters['active'] === ''
                    || $account->is_active === filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN);

                return $matchesSearch && $matchesType && $matchesStatus;
            })
            ->pluck('id');

        $visibleIds = $this->includeAncestorIds($allAccounts, $matchingIds);
        $childrenByParent = $allAccounts->groupBy(fn (AccountingAccount $account) => $account->parent_id ?: 0);

        $stats = [
            'total' => $allAccounts->count(),
            'groups' => $allAccounts->where('is_group', true)->count(),
            'active' => $allAccounts->where('is_active', true)->count(),
            'custom' => $allAccounts->where('is_system', false)->count(),
            'postable' => $allAccounts->where('is_group', false)->count(),
        ];

        $accountNetBalances = $this->accountNetBalances();
        // أرصدة مجمَّعة (الفروع داخل المجموعات) بإشارة طبيعة الحساب + إجمالي المدين/الدائن الكلي للقيود المرحّلة
        $accountTotals = $this->rolledUpBalances($allAccounts, $accountNetBalances);
        $ledgerTotals = [
            'debit' => round((float) AccountingJournalEntryLine::query()->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')->where('e.status', 'posted')->sum('debit'), 2),
            'credit' => round((float) AccountingJournalEntryLine::query()->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')->where('e.status', 'posted')->sum('credit'), 2),
        ];

        return view('accounting.accounts.index', compact(
            'isEmpty', 'groupAccounts', 'stats', 'filters', 'hasFilters', 'visibleIds', 'childrenByParent', 'accountNetBalances', 'accountTotals', 'ledgerTotals'
        ));
    }

    /** رصيد كل حساب مجمَّعًا مع فروعه، بإشارة طبيعته (مدين: م-د، دائن: د-م). */
    private function rolledUpBalances($accounts, array $net): array
    {
        $byParent = $accounts->groupBy(fn ($a) => $a->parent_id ?: 0);
        $raw = [];
        $walk = function ($a) use (&$walk, &$raw, $byParent, $net) {
            $sum = (float) ($net[$a->id] ?? 0);
            foreach ($byParent->get($a->id, collect()) as $c) {
                $sum += $walk($c);
            }

            return $raw[$a->id] = $sum;
        };
        foreach ($byParent->get(0, collect()) as $root) {
            $walk($root);
        }

        return $accounts->mapWithKeys(fn ($a) => [$a->id => round($a->normal_balance === 'debit' ? ($raw[$a->id] ?? 0) : -($raw[$a->id] ?? 0), 2)])->all();
    }

    /**
     * صافي رصيد كل حساب (مدين - دائن) من كل القيود المُرحّلة — تُستخدم لتحديد
     * لو حساب "صفري" وقت الحذف (لعرض تحذير أشد لو كان رصيده غير صفري).
     */
    private function accountNetBalances(): array
    {
        return AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->where('e.status', 'posted')
            ->selectRaw('accounting_journal_entry_lines.accounting_account_id, COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')
            ->groupBy('accounting_journal_entry_lines.accounting_account_id')
            ->pluck('net', 'accounting_account_id')
            ->map(fn ($net) => round((float) $net, 2))
            ->all();
    }

    /**
     * يضيف لمجموعة النتائج المطابقة كل آباء كل حساب مطابق، عشان الشجرة تفضل متصلة
     * ولا تختفي حسابات مجموعة وسيطة بين الجذر والحساب المطابق للفلتر.
     */
    private function includeAncestorIds($accounts, $matchingIds): array
    {
        $accountsById = $accounts->keyBy('id');
        $visibleIds = $matchingIds->mapWithKeys(fn ($id) => [(int) $id => true])->all();

        foreach ($matchingIds as $matchingId) {
            $parentId = $accountsById->get($matchingId)?->parent_id;
            while ($parentId && ! isset($visibleIds[$parentId])) {
                $visibleIds[$parentId] = true;
                $parentId = $accountsById->get($parentId)?->parent_id;
            }
        }

        return $visibleIds;
    }

    /**
     * اقتراح كود الحساب التالي بناءً على الحساب الأب — لتعبئة حقل الكود تلقائيًا وقت
     * الإضافة (يبقى قابل للتعديل يدويًا). يتبع نفس نمط الترقيم المستخدم بشجرة الحسابات:
     * كل مستوى يضيف رقمين لكود أبيه، ما عدا المستوى الأول (بدون أب) اللي يزيد رقم واحد.
     */
    public function nextCode(Request $request)
    {
        $parentId = $request->query('parent_id');

        if (! $parentId) {
            $maxTopLevel = AccountingAccount::whereNull('parent_id')->pluck('code')
                ->filter(fn ($code) => ctype_digit($code))
                ->map(fn ($code) => (int) $code)
                ->max();

            return response()->json(['code' => (string) (($maxTopLevel ?? 0) + 1)]);
        }

        $parent = AccountingAccount::find($parentId);
        if (! $parent) {
            return response()->json(['code' => '']);
        }

        $siblingCodes = AccountingAccount::where('parent_id', $parent->id)->pluck('code');
        $parentLength = strlen($parent->code);

        $maxSuffix = $siblingCodes
            ->filter(fn ($code) => str_starts_with($code, $parent->code) && ctype_digit(substr($code, $parentLength)))
            ->map(fn ($code) => (int) substr($code, $parentLength))
            ->max();

        $suffixLength = $siblingCodes->isNotEmpty() ? max(strlen($siblingCodes->first()) - $parentLength, 2) : 2;

        $code = $parent->code.str_pad((string) (($maxSuffix ?? 0) + 1), $suffixLength, '0', STR_PAD_LEFT);

        return response()->json(['code' => $code]);
    }

    public function initialize()
    {
        if (AccountingAccount::query()->exists()) {
            return back()->with('error', 'شجرة الحسابات معبّأة بالفعل.');
        }

        (new AccountingAccountSeeder)->run();

        return back()->with('status', 'تم تهيئة شجرة الحسابات الافتراضية.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'code' => ['required', 'string', 'max:20', Rule::unique('accounting_accounts', 'code')->where('workspace_id', current_workspace()->id)],
            'name_ar' => ['required', 'string', 'max:150'],
            // نوع الحساب إلزامي بس لو ما فيه أب — لو فيه أب، الحقل نفسه يختفي بالواجهة (JS) لأن
            // النوع يُورَّث من الأب مباشرة (راجع أسفل)، فما يُرسَل بالفورم أصلًا.
            'account_type' => ['required_without:parent_id', 'nullable', Rule::in(array_keys(AccountingAccount::TYPES))],
            'normal_balance' => ['required', 'in:debit,credit'],
            'is_group' => ['nullable', 'boolean'],
            'allow_manual_entries' => ['nullable', 'boolean'],
        ]);

        $parent = $validated['parent_id'] ? AccountingAccount::findOrFail($validated['parent_id']) : null;

        AccountingAccount::create([
            'parent_id' => $parent?->id,
            'code' => $validated['code'],
            'name_ar' => $validated['name_ar'],
            'account_type' => $parent?->account_type ?? $validated['account_type'],
            'normal_balance' => $validated['normal_balance'],
            'is_group' => $request->boolean('is_group'),
            'allow_manual_entries' => $request->boolean('is_group') ? false : $request->boolean('allow_manual_entries', true),
            'level' => $parent ? $parent->level + 1 : 1,
            'is_active' => true,
        ]);

        return redirect()->route('accounting.accounts.index')->with('status', 'تمت إضافة الحساب.');
    }

    public function update(Request $request, AccountingAccount $account)
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'allow_manual_entries' => ['nullable', 'boolean'],
        ]);

        // الحسابات النظامية يُسمح بإعادة تسميتها بس (تجميلي وآمن) — تفعيلها/تعطيلها أو
        // منع القيود اليدوية عنها ممنوع لأنها مرتبطة مباشرة بمنطق ترحيل الفواتير والسندات
        // بالكود (accountId($code) وwarehouseAccountId())، وتعطيلها بالغلط يكسر الترحيل مستقبلاً.
        $updates = ['name_ar' => $validated['name_ar']];
        if (! $account->is_system) {
            $updates['is_active'] = $request->boolean('is_active', true);
            $updates['allow_manual_entries'] = $account->is_group ? false : $request->boolean('allow_manual_entries', true);
        }

        $account->update($updates);

        return back()->with('status', 'تم تحديث الحساب.');
    }

    public function destroy(AccountingAccount $account)
    {
        if ($account->is_system) {
            return back()->with('error', 'لا يمكن حذف حساب نظامي — مرتبط مباشرة بمنطق ترحيل الفواتير والسندات بالنظام.');
        }

        if ($account->is_group && AccountingAccount::where('parent_id', $account->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف مجموعة فيها حسابات فرعية — احذف أو انقل الحسابات الفرعية أولاً.');
        }

        $linkedToWarehouse = Warehouse::query()
            ->where('inventory_account_id', $account->id)
            ->orWhere('revenue_account_id', $account->id)
            ->orWhere('cost_of_sales_account_id', $account->id)
            ->orWhere('offer_holding_account_id', $account->id)
            ->orWhere('offer_cost_account_id', $account->id)
            ->orWhere('offer_revenue_account_id', $account->id)
            ->orWhere('offer_liability_customer_account_id', $account->id)
            ->orWhere('offer_liability_supplier_account_id', $account->id)
            ->exists();
        if ($linkedToWarehouse) {
            return back()->with('error', 'هذا الحساب مرتبط بمستودع حاليًا — افصله من صفحة المستودعات قبل الحذف.');
        }

        if (CashAccount::where('ledger_account_id', $account->id)->exists()) {
            return back()->with('error', 'هذا الحساب مرتبط بصندوق حاليًا — افصله من صفحة الصناديق قبل الحذف.');
        }

        try {
            DB::transaction(function () use ($account) {
                // بطلب صريح: يُحذف سطر هذا الحساب بس من كل قيد يظهر فيه (مو القيد كامل) —
                // حتى لو رصيده غير صفري. هذا يفكّك توازن الطرف التاني بهاك القيد عمدًا.
                AccountingJournalEntryLine::where('accounting_account_id', $account->id)->delete();
                $account->delete();
            });
        } catch (QueryException $e) {
            return back()->with('error', 'تعذر حذف الحساب — لسه مرتبط بمكان آخر بالنظام.');
        }

        return back()->with('status', 'تم حذف الحساب.');
    }
}
