<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CashAccountController extends Controller
{
    public function index()
    {
        $exhibitionBoxes = app(\App\Services\ExhibitionCashBoxService::class);

        $accounts = CashAccount::with('ledgerAccount')->orderBy('name')->get()->map(function (CashAccount $account) use ($exhibitionBoxes) {
            $ledger = null;
            if ($account->ledger_account_id) {
                $sums = \App\Models\AccountingJournalEntryLine::query()
                    ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
                    ->where('accounting_account_id', $account->ledger_account_id)
                    ->where('e.status', 'posted')
                    ->selectRaw('COALESCE(SUM(debit),0) as d, COALESCE(SUM(credit),0) as c')
                    ->first();
                $ledger = round((float) $sums->d - (float) $sums->c, 2);
            }

            // الصندوق العادي المربوط بحساب محاسبي: كل حركاته (فواتير بيع/شراء، مرتجعات، تحويلات، سندات، قيود…) تدخل دفتر الأستاذ،
            // فرصيده الفعلي هو رصيد الدفتر (كما يعتمده فحص السيولة في CashDocumentPostingService). أما حساب «السندات فقط»
            // فكان ينقص كل ما لا يمر عبر سندات قبض/صرف فيظهر «فرق» وهمي.
            // صندوق المعرض: ترحيله المحاسبي مؤجل لحين الإقفال، فرصيده التشغيلي من مستنداته (ExhibitionCashBoxService)
            // وقد يختلف عن الدفتر وهذا مقصود حتى الإقفال. غير المربوط بحساب: تبقى السندات فقط مع تنبيه «غير مربوط».
            if ($account->exhibition_id) {
                $operational = $exhibitionBoxes->operationalBalance($account);
                $distinct = true;
            } elseif (! is_null($ledger)) {
                $operational = $ledger;
                $distinct = false;
            } else {
                $operational = $account->opening_balance
                    + ReceiptVoucher::where('cash_account_id', $account->id)->where('status', 'posted')->sum('amount')
                    - PaymentVoucher::where('cash_account_id', $account->id)->where('status', 'posted')->sum('amount');
                $distinct = true;
            }

            $account->operational_balance = round((float) $operational, 2);
            $account->ledger_balance = $ledger;
            $account->balances_distinct = $distinct;

            return $account;
        });

        $summary = [
            'total' => $accounts->count(),
            'total_balance' => round($accounts->sum('operational_balance'), 2),
            'issues' => $accounts->filter(fn ($a) => is_null($a->ledger_balance) || ($a->balances_distinct && abs($a->operational_balance - $a->ledger_balance) > 0.01))->count(),
        ];

        $defaults = \App\Models\Setting::current();
        $defaultLabels = [];
        foreach ([[$defaults->default_cash_account_id, 'افتراضي النقد'], [$defaults->default_card_account_id, 'افتراضي الشبكة'], [$defaults->default_transfer_account_id, 'افتراضي التحويل']] as [$id, $label]) {
            if ($id) {
                $defaultLabels[$id][] = $label;
            }
        }

        $ledgerAccounts = AccountingAccount::where('account_type', 'asset')->where('normal_balance', 'debit')
            ->where('is_group', false)->where('is_active', true)->orderBy('code')->get();

        return view('accounting.cash-accounts.index', compact('accounts', 'summary', 'defaultLabels', 'ledgerAccounts'));
    }

    public function create()
    {
        $ledgerAccounts = AccountingAccount::where('account_type', 'asset')->where('normal_balance', 'debit')
            ->where('is_group', false)->where('is_active', true)->orderBy('code')->get();

        return view('accounting.cash-accounts.create', compact('ledgerAccounts'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $account = CashAccount::create($validated);
        $this->syncDefaults($request, $account);

        return redirect()->route('accounting.cash-accounts.index')->with('status', 'تمت إضافة الصندوق.');
    }

    public function edit(CashAccount $cashAccount)
    {
        $ledgerAccounts = AccountingAccount::where('account_type', 'asset')->where('normal_balance', 'debit')
            ->where('is_group', false)->where('is_active', true)->orderBy('code')->get();

        return view('accounting.cash-accounts.edit', compact('cashAccount', 'ledgerAccounts'));
    }

    public function update(Request $request, CashAccount $cashAccount)
    {
        $validated = $this->validated($request, $cashAccount);

        $cashAccount->update($validated);
        $this->syncDefaults($request, $cashAccount);

        return redirect()->route('accounting.cash-accounts.index')->with('status', 'تم تحديث الصندوق.');
    }

    /**
     * علامات «افتراضي للنقد/الشبكة/التحويل» تُخزَّن في حقول افتراضيات المبيعات (Setting) نفسها فتبقى الصفحتان متزامنتين.
     * النقد لصندوق من نوع «نقدي»، والشبكة والتحويل لنوع «بنكي»؛ كل طريقة لها افتراضي واحد (الجديد ينزع القديم).
     */
    private function syncDefaults(Request $request, CashAccount $account): void
    {
        $setting = \App\Models\Setting::current();
        $map = [
            'cash' => ['default_cash_account_id', 'default_for_cash', 'cash'],
            'card' => ['default_card_account_id', 'default_for_card', 'bank'],
            'transfer' => ['default_transfer_account_id', 'default_for_transfer', 'bank'],
        ];
        foreach ($map as [$column, $input, $type]) {
            if ($request->boolean($input) && $account->type === $type && $account->is_active) {
                $setting->{$column} = $account->id;
            } elseif ((int) $setting->{$column} === (int) $account->id) {
                $setting->{$column} = null;
            }
        }
        $setting->save();
    }

    private function validated(Request $request, ?CashAccount $current = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,bank'],
            'ledger_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'opening_balance' => ['nullable', 'numeric'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['ledger_account_id'])) {
            $account = AccountingAccount::findOrFail($validated['ledger_account_id']);
            if (! $account->canAcceptPostings() || $account->account_type !== 'asset' || $account->normal_balance !== 'debit') {
                throw ValidationException::withMessages(['ledger_account_id' => 'يجب ربط الصندوق بحساب أصول مدين نشط وقابل للترحيل.']);
            }
            if (CashAccount::where('ledger_account_id', $account->id)->when($current, fn ($q) => $q->whereKeyNot($current->id))->exists()) {
                throw ValidationException::withMessages(['ledger_account_id' => 'هذا الحساب المحاسبي مرتبط بصندوق آخر؛ اختر حسابًا غير مستخدم.']);
            }
        }

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        return $validated;
    }
}
