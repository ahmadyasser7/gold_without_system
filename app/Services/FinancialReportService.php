<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalEntryLine;
use App\Models\Asset;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FinancialReportService
{
    /**
     * ميزان المراجعة: شجرة كل الحسابات، كل حساب ورقي بمدين/دائن الفترة الفعليين،
     * وكل حساب مجموعة بمجموع (rollup) أرصدة كل أبنائه مهما كان عمق الشجرة.
     *
     * حسابات "مخزن الحيازة" لمستودعات العرض/الأمانة (Warehouse::offer_holding_account_id)
     * تظهر بالميزان كأي حساب، لأن قيد سند العرض يمدّنها ويدائن حساب التزام الطرف —
     * إخفاؤها كان يكسر توازن الميزان (الطرف المقابل يظهر وحده).
     *
     * @return array{childrenByParent: Collection, balances: array, totalDebit: float, totalCredit: float}
     */
    public function trialBalance(?string $from = null, ?string $to = null): array
    {
        $hiddenAccountIds = collect();

        $accounts = AccountingAccount::orderBy('code')->get();

        $query = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->whereIn('accounting_journal_entry_lines.accounting_account_id', $accounts->pluck('id'))
            ->where('e.status', 'posted');

        $this->applyDateRange($query, $from, $to, 'e.entry_date');

        $sumsByAccount = $query
            ->selectRaw('accounting_journal_entry_lines.accounting_account_id, COALESCE(SUM(debit),0) as debit, COALESCE(SUM(credit),0) as credit')
            ->groupBy('accounting_journal_entry_lines.accounting_account_id')
            ->get()
            ->keyBy('accounting_account_id');

        $childrenByParent = $accounts->groupBy(fn (AccountingAccount $account) => $account->parent_id ?: 0);

        $balances = [];
        $computeBalance = function (AccountingAccount $account) use (&$computeBalance, &$balances, $sumsByAccount, $childrenByParent) {
            if (isset($balances[$account->id])) {
                return $balances[$account->id];
            }

            if ($account->is_group) {
                $debit = 0.0;
                $credit = 0.0;
                foreach ($childrenByParent->get($account->id, collect()) as $child) {
                    $childBalance = $computeBalance($child);
                    $debit += $childBalance['debit'];
                    $credit += $childBalance['credit'];
                }
            } else {
                $row = $sumsByAccount->get($account->id);
                $debit = $row ? (float) $row->debit : 0.0;
                $credit = $row ? (float) $row->credit : 0.0;
            }

            $closing = $account->normal_balance === 'debit' ? $debit - $credit : $credit - $debit;

            return $balances[$account->id] = [
                'debit' => round($debit, 2),
                'credit' => round($credit, 2),
                'closing_balance' => round($closing, 2),
            ];
        };

        foreach ($accounts as $account) {
            $computeBalance($account);
        }

        $leaves = $accounts->where('is_group', false);
        $totalDebit = round($leaves->sum(fn (AccountingAccount $a) => $balances[$a->id]['debit']), 2);
        $totalCredit = round($leaves->sum(fn (AccountingAccount $a) => $balances[$a->id]['credit']), 2);
        $differenceDetails = abs($totalDebit - $totalCredit) > 0.01
            ? $this->trialBalanceDifferenceDetails($hiddenAccountIds, $from, $to)
            : ['hidden_accounts' => collect(), 'unbalanced_entries' => collect(), 'total' => 0.0];

        return [
            'childrenByParent' => $childrenByParent,
            'balances' => $balances,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'differenceDetails' => $differenceDetails,
        ];
    }

    /**
     * Explain a trial-balance difference using the two legitimate sources that
     * can make the visible report unbalanced: deliberately excluded holding
     * accounts and posted journal entries whose own lines are unbalanced.
     */
    private function trialBalanceDifferenceDetails(Collection $hiddenAccountIds, ?string $from, ?string $to): array
    {
        $hiddenSumsQuery = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->whereIn('accounting_journal_entry_lines.accounting_account_id', $hiddenAccountIds)
            ->where('e.status', 'posted');
        $this->applyDateRange($hiddenSumsQuery, $from, $to, 'e.entry_date');

        $hiddenSums = $hiddenSumsQuery
            ->selectRaw('accounting_journal_entry_lines.accounting_account_id, COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
            ->groupBy('accounting_journal_entry_lines.accounting_account_id')
            ->get()
            ->keyBy('accounting_account_id');

        $hiddenAccounts = AccountingAccount::query()
            ->whereIn('id', $hiddenAccountIds)
            ->orderBy('code')
            ->get()
            ->map(function (AccountingAccount $account) use ($hiddenSums) {
                $sum = $hiddenSums->get($account->id);
                $debit = round((float) ($sum->debit ?? 0), 2);
                $credit = round((float) ($sum->credit ?? 0), 2);

                return [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name_ar,
                    'debit' => $debit,
                    'credit' => $credit,
                    // Removing a debit lowers the visible difference; removing
                    // a credit raises it, hence credit minus debit.
                    'impact' => round($credit - $debit, 2),
                ];
            })
            ->filter(fn (array $row) => abs($row['debit']) > 0.01 || abs($row['credit']) > 0.01)
            ->values();

        $entrySumsQuery = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->where('e.status', 'posted');
        $this->applyDateRange($entrySumsQuery, $from, $to, 'e.entry_date');

        $entrySums = $entrySumsQuery
            ->selectRaw('journal_entry_id, COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
            ->groupBy('journal_entry_id')
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->journal_entry_id,
                'debit' => round((float) $row->debit, 2),
                'credit' => round((float) $row->credit, 2),
                'difference' => round((float) $row->debit - (float) $row->credit, 2),
            ])
            ->filter(fn (array $row) => abs($row['difference']) > 0.01)
            ->values();

        $entriesById = AccountingJournalEntry::query()
            ->whereIn('id', $entrySums->pluck('id'))
            ->get()
            ->keyBy('id');

        $unbalancedEntries = $entrySums
            ->map(function (array $sum) use ($entriesById) {
                $entry = $entriesById->get($sum['id']);
                if (! $entry) {
                    return null;
                }

                return $sum + [
                    'entry_no' => $entry->entry_no,
                    'entry_date' => $entry->entry_date,
                    'description' => $entry->description,
                    'is_approved_exception' => (bool) $entry->is_imbalance_exception,
                ];
            })
            ->filter()
            ->sortBy(fn (array $row) => $row['entry_date']?->format('Y-m-d'))
            ->values();

        return [
            'hidden_accounts' => $hiddenAccounts,
            'unbalanced_entries' => $unbalancedEntries,
            'total' => round($hiddenAccounts->sum('impact') + $unbalancedEntries->sum('difference'), 2),
        ];
    }

    /**
     * الميزانية العمومية: الأصول مقابل الالتزامات + حقوق الملكية + نتيجة السنة الحالية.
     */
    public function balanceSheet(?string $asOf = null): array
    {
        $asOf ??= now()->toDateString();

        $balances = fn (string $type) => $this->accountTypeBalance($type, null, $asOf);

        $assets = $balances('asset');
        $liabilities = $balances('liability');
        $equity = $balances('equity');
        $yearStart = Carbon::parse($asOf)->startOfYear()->toDateString();
        $netIncome = $this->incomeStatement($yearStart, $asOf)['net_profit'];
        $statement = $this->balanceSheetStatement($assets['rows'], $liabilities['rows'], $equity['rows'], $netIncome);
        $statement = $this->attachRegisteredAssetBreakdown($statement, $asOf);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'net_income' => round($netIncome, 2),
            'liabilities_and_equity_total' => round($liabilities['total'] + $equity['total'] + $netIncome, 2),
            'difference' => round($assets['total'] - ($liabilities['total'] + $equity['total'] + $netIncome), 2),
            'statement' => $statement,
        ];
    }

    /**
     * قائمة الدخل: إيرادات - تكلفة مبيعات = مجمل ربح، - مصروفات = ربح تشغيل، ± أخرى = صافي الربح.
     */
    public function incomeStatement(?string $from = null, ?string $to = null): array
    {
        $revenueData = $this->accountTypeBalance('revenue', $from, $to);
        $cogsData = $this->accountTypeBalance('cost_of_sales', $from, $to);
        $expenseData = $this->accountTypeBalance('expense', $from, $to);
        $otherIncomeData = $this->accountTypeBalance('other_income', $from, $to);
        $otherExpenseData = $this->accountTypeBalance('other_expense', $from, $to);

        $zakatRows = $expenseData['rows']->filter(fn ($row) => $this->rowPathContains($row, ['زكاة', 'الزكاة']))->values();
        $financeRows = $expenseData['rows']->filter(fn ($row) => $this->rowPathContains($row, ['تمويل', 'فوائد', 'فائدة']))->values();
        $adminRows = $expenseData['rows']
            ->reject(fn ($row) => $zakatRows->contains('account.id', $row['account']->id) || $financeRows->contains('account.id', $row['account']->id))
            ->filter(fn ($row) => $this->rowPathContains($row, ['عمومي', 'اداري', 'إداري', 'ادارة', 'إدارة']))
            ->values();
        $activityRows = $expenseData['rows']
            ->reject(fn ($row) => $zakatRows->contains('account.id', $row['account']->id)
                || $financeRows->contains('account.id', $row['account']->id)
                || $adminRows->contains('account.id', $row['account']->id))
            ->values();

        $otherFinanceRows = $otherExpenseData['rows']
            ->filter(fn ($row) => $this->rowPathContains($row, ['تمويل', 'فوائد', 'فائدة']))
            ->values();
        $otherExpenseRows = $otherExpenseData['rows']
            ->reject(fn ($row) => $otherFinanceRows->contains('account.id', $row['account']->id))
            ->values();

        $revenue = $revenueData['total'];
        $cogs = $cogsData['total'];
        $activityExpenses = round($activityRows->sum('balance'), 2);
        $adminExpenses = round($adminRows->sum('balance'), 2);
        $operatingExpenses = round($activityExpenses + $adminExpenses, 2);
        $otherIncome = $otherIncomeData['total'];
        $financeCosts = round($financeRows->sum('balance') + $otherFinanceRows->sum('balance'), 2);
        $otherExpense = round($otherExpenseRows->sum('balance'), 2);
        $zakat = round($zakatRows->sum('balance'), 2);

        $grossProfit = $revenue - $cogs;
        $operatingProfit = $grossProfit - $operatingExpenses;
        $profitBeforeZakat = $operatingProfit + $otherIncome - $financeCosts - $otherExpense;
        $netProfit = $profitBeforeZakat - $zakat;

        return [
            'revenue' => round($revenue, 2),
            'cost_of_sales' => round($cogs, 2),
            'gross_profit' => round($grossProfit, 2),
            'activity_expenses' => $activityExpenses,
            'administrative_expenses' => $adminExpenses,
            'expenses' => $operatingExpenses,
            'operating_profit' => round($operatingProfit, 2),
            'other_income' => round($otherIncome, 2),
            'finance_costs' => $financeCosts,
            'other_expense' => round($otherExpense, 2),
            'profit_before_zakat' => round($profitBeforeZakat, 2),
            'zakat' => $zakat,
            'net_profit' => round($netProfit, 2),
            'details' => [
                'revenue' => $revenueData['rows'],
                'cost_of_sales' => $cogsData['rows'],
                'activity_expenses' => $activityRows,
                'administrative_expenses' => $adminRows,
                'other_income' => $otherIncomeData['rows'],
                'finance_costs' => $financeRows->concat($otherFinanceRows)->values(),
                'other_expense' => $otherExpenseRows,
                'zakat' => $zakatRows,
            ],
        ];
    }

    /**
     * قائمة التدفقات النقدية (الطريقة المباشرة): كل سطر قيد مُرحّل يمسّ حسابًا نقديًا
     * (CashAccount.ledger_account_id — المرجع الموحّد لتعريف "نقد" بالنظام، نفس
     * المستخدم بـ DailyClosingService::cashLedgerAccountIds()) يُصنَّف لنشاط
     * تشغيلي/استثماري/تمويلي حسب classifyEntryActivity()، ويُجمَّع تحت اسم مصدره
     * (sourceLabel) داخل قسمه. تحويلات بين الصناديق (source_type=cash_transfer)
     * تُستبعد بالكامل من الأقسام — لا تغيّر إجمالي النقدية كمجموعة، لكنها تبقى
     * محسوبة ضمن cashBalanceAsOf() (تدين وتُدان نفس المجموعة فتتعادل تلقائيًا).
     */
    public function cashFlow(?string $from = null, ?string $to = null): array
    {
        $cashAccountIds = CashAccount::whereNotNull('ledger_account_id')->pluck('ledger_account_id');

        $query = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->whereIn('accounting_journal_entry_lines.accounting_account_id', $cashAccountIds)
            ->where('e.status', 'posted')
            ->where(function ($q) {
                $q->whereNull('e.source_type')->orWhere('e.source_type', '!=', 'cash_transfer');
            });
        $this->applyDateRange($query, $from, $to, 'e.entry_date');

        $movements = $query
            ->selectRaw('accounting_journal_entry_lines.journal_entry_id, COALESCE(SUM(debit),0) as debit, COALESCE(SUM(credit),0) as credit')
            ->groupBy('accounting_journal_entry_lines.journal_entry_id')
            ->get();

        $entries = AccountingJournalEntry::with('lines.account.parent.parent.parent')
            ->whereIn('id', $movements->pluck('journal_entry_id'))
            ->get()
            ->keyBy('id');

        $sections = ['operating' => [], 'investing' => [], 'financing' => []];

        foreach ($movements as $movement) {
            $entry = $entries->get($movement->journal_entry_id);
            $netCash = round((float) $movement->debit - (float) $movement->credit, 2);
            if (! $entry || abs($netCash) < 0.01) {
                continue;
            }

            $activity = $this->classifyEntryActivity($entry, $cashAccountIds);
            $label = $entry->sourceLabel();
            $sections[$activity][$label] = round(($sections[$activity][$label] ?? 0) + $netCash, 2);
        }

        $buildSection = fn (string $label, array $rows) => [
            'label' => $label,
            'rows' => collect($rows)->map(fn ($amount, $rowLabel) => ['label' => $rowLabel, 'amount' => $amount])->values(),
            'total' => round(array_sum($rows), 2),
        ];

        $operating = $buildSection('الأنشطة التشغيلية', $sections['operating']);
        $investing = $buildSection('الأنشطة الاستثمارية', $sections['investing']);
        $financing = $buildSection('الأنشطة التمويلية', $sections['financing']);
        $netChange = round($operating['total'] + $investing['total'] + $financing['total'], 2);

        $openingCash = $from ? $this->cashBalanceAsOf($cashAccountIds, Carbon::parse($from)->subDay()->toDateString()) : 0.0;
        $closingCashActual = $this->cashBalanceAsOf($cashAccountIds, $to ?? now()->toDateString());
        $closingCashComputed = round($openingCash + $netChange, 2);

        return [
            'operating' => $operating,
            'investing' => $investing,
            'financing' => $financing,
            'net_change' => $netChange,
            'opening_cash' => round($openingCash, 2),
            'closing_cash_actual' => round($closingCashActual, 2),
            'closing_cash_computed' => $closingCashComputed,
            'difference' => round($closingCashActual - $closingCashComputed, 2),
        ];
    }

    /**
     * يصنّف قيدًا يمسّ صندوقًا لنشاط تشغيلي/استثماري/تمويلي. المستندات ذات البنية
     * الثابتة (فواتير، رواتب، مصاريف معارض) يُوثق بها فورًا من source_type لأن الطرف
     * المقابل مضمون تشغيليًا ببنية الخدمة نفسها. سندات القبض/الصرف والقيود اليدوية
     * وحدها تحتاج فحص نوع الحساب المقابل الفعلي لأن مستخدمها يختاره يدويًا (قد يكون
     * رأس مال أو قرضًا) — بنفس أسلوب rowPathContains المستخدم بالميزانية العمومية.
     */
    private function classifyEntryActivity(AccountingJournalEntry $entry, Collection $cashAccountIds): string
    {
        if ($entry->source_type === 'asset') {
            return 'investing';
        }

        $operatingSources = [
            'sales_invoice', 'sales_return', 'purchase_invoice', 'purchase_return',
            'offer_voucher', 'offer_return', 'customer_payout', 'customer_payout_payment',
            'payroll_run', 'exhibition_sale', 'exhibition_return', 'exhibition_expense',
            'exhibition_expense_payment',
        ];
        if (in_array($entry->source_type, $operatingSources, true)) {
            return 'operating';
        }

        $counterLines = $entry->lines->reject(fn ($line) => $cashAccountIds->contains($line->accounting_account_id));

        foreach ($counterLines as $line) {
            $account = $line->account;
            if (! $account) {
                continue;
            }

            if ($account->account_type === 'equity') {
                return 'financing';
            }

            $row = ['account' => $account];
            if ($account->account_type === 'liability' && $this->rowPathContains($row, ['قرض', 'قروض', 'طويل الأجل', 'طويلة الأجل'])) {
                return 'financing';
            }

            if ($account->account_type === 'asset' && $this->rowPathContains($row, ['غير متداول', 'غير المتداول', 'الثابت', 'ثابتة'])) {
                return 'investing';
            }
        }

        return 'operating';
    }

    /**
     * رصيد إجمالي كل الحسابات النقدية مجتمعة حتى تاريخ معيّن — يشمل تحويلات الصناديق
     * عمدًا (تتعادل تلقائيًا لأن طرفيها ضمن نفس مجموعة الحسابات النقدية).
     */
    private function cashBalanceAsOf(Collection $cashAccountIds, string $date): float
    {
        $sums = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->whereIn('accounting_journal_entry_lines.accounting_account_id', $cashAccountIds)
            ->where('e.status', 'posted')
            ->whereDate('e.entry_date', '<=', $date)
            ->selectRaw('COALESCE(SUM(debit),0) as debit, COALESCE(SUM(credit),0) as credit')
            ->first();

        return (float) $sums->debit - (float) $sums->credit;
    }

    /**
     * دفتر الأستاذ لحساب واحد: رصيد افتتاحي + حركات الفترة + رصيد متحرك.
     */
    public function generalLedger(int $accountId, ?string $from = null, ?string $to = null): array
    {
        $account = AccountingAccount::findOrFail($accountId);

        $openingBalance = 0;
        if ($from) {
            $before = $this->rangeSums($accountId, null, Carbon::parse($from)->subDay()->toDateString());
            $openingBalance = $account->normal_balance === 'debit' ? $before['debit'] - $before['credit'] : $before['credit'] - $before['debit'];
        }

        $query = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->where('accounting_journal_entry_lines.accounting_account_id', $accountId)
            ->where('e.status', 'posted')
            ->select('accounting_journal_entry_lines.*', 'e.entry_no', 'e.entry_date', 'e.description as entry_description');

        $this->applyDateRange($query, $from, $to, 'e.entry_date');

        $lines = $query->orderBy('e.entry_date')->orderBy('e.entry_no')->get();

        $running = $openingBalance;
        $rows = $lines->map(function ($line) use (&$running, $account) {
            $running += $account->normal_balance === 'debit' ? ($line->debit - $line->credit) : ($line->credit - $line->debit);

            return [
                'date' => $line->entry_date,
                'entry_no' => $line->entry_no,
                'description' => $line->description ?: $line->entry_description,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
                'running_balance' => round($running, 2),
            ];
        });

        return [
            'account' => $account,
            'opening_balance' => round($openingBalance, 2),
            'rows' => $rows,
            // إجماليات حركات الفترة المفلترة (بعد الرصيد الافتتاحي، وبدونه).
            'total_debit' => round((float) $lines->sum('debit'), 2),
            'total_credit' => round((float) $lines->sum('credit'), 2),
            'closing_balance' => round($running, 2),
        ];
    }

    /**
     * أرصدة الأطراف (عملاء/موردين) — محسوبة من نفس مصدر كشف حساب الطرف (PartyLedgerService)
     * حتى تطابقه دائمًا: رصيد افتتاحي + سطور القيود الموسومة، مع استثناء دورة الأمانات والعربون.
     * الإشارة موحّدة للنوعين: مدين - دائن.
     */
    public function partyBalances(): Collection
    {
        $ledger = app(PartyLedgerService::class);

        $customerIds = $ledger->allCustomerIdsWithActivity();
        $supplierIds = $ledger->allSupplierIdsWithActivity();

        $customerNames = Customer::whereIn('id', $customerIds)->pluck('name', 'id');
        $supplierNames = Supplier::whereIn('id', $supplierIds)->pluck('name', 'id');

        $customers = $customerIds->map(fn ($id) => [
            'party_type' => 'customer',
            'party_id' => $id,
            'name' => $customerNames[$id] ?? '#'.$id,
            'balance' => $ledger->customerBalance((int) $id),
        ]);

        $suppliers = $supplierIds->map(fn ($id) => [
            'party_type' => 'supplier',
            'party_id' => $id,
            'name' => $supplierNames[$id] ?? '#'.$id,
            'balance' => 0 - $ledger->supplierBalance((int) $id),
        ]);

        return $customers->concat($suppliers)->values();
    }

    /**
     * تقرير مراقبة الحسابات: حسابات بدون ربط صناديق، قيود يتيمة.
     */
    public function controlReport(): array
    {
        $unmappedCashAccounts = CashAccount::whereNull('ledger_account_id')->where('is_active', true)->count();

        $manualEntriesCount = AccountingJournalEntry::whereNull('source_type')->where('status', 'posted')->count();

        $unbalancedEntryIds = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->where('e.status', 'posted')
            ->where('e.is_imbalance_exception', false)
            ->selectRaw('journal_entry_id')
            ->groupBy('journal_entry_id')
            ->havingRaw('ABS(SUM(debit) - SUM(credit)) > 0.01')
            ->pluck('journal_entry_id');

        $unbalancedEntries = AccountingJournalEntry::query()
            ->where('status', 'posted')
            ->whereIn('id', $unbalancedEntryIds)
            ->withSum('lines as total_debit', 'debit')
            ->withSum('lines as total_credit', 'credit')
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get()
            ->map(fn (AccountingJournalEntry $entry) => [
                'id' => $entry->id,
                'entry_no' => $entry->entry_no,
                'entry_date' => $entry->entry_date,
                'description' => $entry->description,
                'source_label' => $entry->sourceLabel(),
                'is_manual_entry' => $entry->isManualEntry(),
                'total_debit' => (float) $entry->total_debit,
                'total_credit' => (float) $entry->total_credit,
                'difference' => round((float) $entry->total_debit - (float) $entry->total_credit, 2),
            ])
            ->values();

        $unbalancedGroups = $unbalancedEntries->count();

        $approvedImbalanceExceptions = AccountingJournalEntry::query()
            ->where('status', 'posted')
            ->where('is_imbalance_exception', true)
            ->with(['imbalanceExceptionApprovedBy:id,name'])
            ->withSum('lines as total_debit', 'debit')
            ->withSum('lines as total_credit', 'credit')
            ->orderBy('imbalance_exception_approved_at')
            ->get()
            ->map(fn (AccountingJournalEntry $entry) => [
                'id' => $entry->id,
                'entry_no' => $entry->entry_no,
                'entry_date' => $entry->entry_date,
                'reason' => $entry->imbalance_exception_reason,
                'difference' => (float) $entry->imbalance_exception_difference,
                'approved_by' => $entry->imbalanceExceptionApprovedBy?->name,
                'approved_at' => $entry->imbalance_exception_approved_at,
                'total_debit' => (float) $entry->total_debit,
                'total_credit' => (float) $entry->total_credit,
            ])
            ->values();

        $incompleteWarehouses = $this->incompleteWarehouses();
        $postedGroupAccounts = $this->postedGroupAccounts();
        $inactiveLinkedAccounts = $this->inactiveLinkedAccounts();

        return [
            'unmapped_cash_accounts' => $unmappedCashAccounts,
            'manual_entries_count' => $manualEntriesCount,
            'unbalanced_entries' => $unbalancedGroups,
            'unbalanced_entry_rows' => $unbalancedEntries,
            'approved_imbalance_exceptions' => $approvedImbalanceExceptions,
            'incomplete_warehouses' => $incompleteWarehouses,
            'posted_group_accounts' => $postedGroupAccounts,
            'inactive_linked_accounts' => $inactiveLinkedAccounts,
            'health_score' => max(0, 100
                - ($unmappedCashAccounts * 8)
                - ($unbalancedGroups * 20)
                - ($incompleteWarehouses->count() * 15)
                - ($postedGroupAccounts->count() * 20)
                - ($inactiveLinkedAccounts->count() * 10)
            ),
        ];
    }

    /**
     * مستودعات ناقصة أحد حساباتها المطلوبة — عادي يحتاج 3 (مخزون/إيرادات/تكلفة مبيعات)،
     * عرض/أمانة يحتاج 5. ترحيل أول فاتورة/سند عليها يفشل بدونها.
     */
    private function incompleteWarehouses(): Collection
    {
        $requiredFields = [
            'inventory' => ['inventory_account_id', 'revenue_account_id', 'cost_of_sales_account_id'],
            'offer' => ['offer_holding_account_id', 'offer_cost_account_id', 'offer_revenue_account_id', 'offer_liability_customer_account_id', 'offer_liability_supplier_account_id'],
        ];

        return Warehouse::query()->get()
            ->filter(function (Warehouse $warehouse) use ($requiredFields) {
                $fields = $requiredFields[$warehouse->type] ?? $requiredFields['inventory'];

                return collect($fields)->contains(fn ($field) => ! $warehouse->{$field});
            })
            ->map(fn (Warehouse $warehouse) => ['id' => $warehouse->id, 'name' => $warehouse->name, 'type' => $warehouse->type])
            ->values();
    }

    /**
     * حسابات "مجموعة" (is_group) عليها قيود مُرحّلة مباشرة — ما يفترض يصير، المجموعات
     * لأغراض التصنيف/التجميع بس ومفروض ما تقبل ترحيل مباشر.
     */
    private function postedGroupAccounts(): Collection
    {
        return AccountingAccount::query()
            ->where('is_group', true)
            ->whereIn('id', AccountingJournalEntryLine::query()
                ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
                ->where('e.status', 'posted')
                ->distinct()
                ->pluck('accounting_journal_entry_lines.accounting_account_id'))
            ->get(['id', 'code', 'name_ar'])
            ->values();
    }

    /**
     * حسابات معطّلة (is_active=false) لسه مرتبطة بمستودع نشط أو صندوق نشط — ترحيل أي مستند
     * عليها بيفشل بصمت لحد ما حد يلاحظ ويفصلها يدويًا.
     */
    private function inactiveLinkedAccounts(): Collection
    {
        $warehouseAccountIds = Warehouse::query()
            ->get(['inventory_account_id', 'revenue_account_id', 'cost_of_sales_account_id', 'offer_holding_account_id', 'offer_cost_account_id', 'offer_revenue_account_id', 'offer_liability_customer_account_id', 'offer_liability_supplier_account_id'])
            ->flatMap(fn (Warehouse $w) => [$w->inventory_account_id, $w->revenue_account_id, $w->cost_of_sales_account_id, $w->offer_holding_account_id, $w->offer_cost_account_id, $w->offer_revenue_account_id, $w->offer_liability_customer_account_id, $w->offer_liability_supplier_account_id])
            ->filter()
            ->unique();

        $cashAccountIds = CashAccount::where('is_active', true)->whereNotNull('ledger_account_id')->pluck('ledger_account_id');

        return AccountingAccount::query()
            ->where('is_active', false)
            ->whereIn('id', $warehouseAccountIds->merge($cashAccountIds)->unique())
            ->get(['id', 'code', 'name_ar'])
            ->values();
    }

    private function accountTypeBalance(string $type, ?string $from, ?string $to): array
    {
        // نجمع الحركة المباشرة لكل الحسابات، بما فيها حسابات المجموعة. هذا يمنع سقوط أي
        // مبلغ تاريخي رُحّل بالخطأ على مجموعة، بدون مضاعفة أرصدة الأبناء لأننا لا نستخدم
        // أرصدة rollup هنا بل حركة كل حساب نفسه فقط.
        $accounts = AccountingAccount::with('parent.parent.parent')
            ->where('account_type', $type)
            ->get();

        $query = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->whereIn('accounting_journal_entry_lines.accounting_account_id', $accounts->pluck('id'))
            ->where('e.status', 'posted');
        $this->applyDateRange($query, $from, $to, 'e.entry_date');
        $sumsByAccount = $query
            ->selectRaw('accounting_journal_entry_lines.accounting_account_id, COALESCE(SUM(debit), 0) as debit, COALESCE(SUM(credit), 0) as credit')
            ->groupBy('accounting_journal_entry_lines.accounting_account_id')
            ->get()
            ->keyBy('accounting_account_id');

        $total = 0;
        $rows = collect();

        foreach ($accounts as $account) {
            $sums = $sumsByAccount->get($account->id);
            $debit = (float) ($sums?->debit ?? 0);
            $credit = (float) ($sums?->credit ?? 0);
            $balance = in_array($type, AccountingAccount::DEBIT_TYPES, true)
                ? $debit - $credit
                : $credit - $debit;

            if (abs($balance) > 0.001) {
                $rows->push(['account' => $account, 'balance' => round($balance, 2)]);
                $total += $balance;
            }
        }

        return ['rows' => $rows, 'total' => round($total, 2)];
    }

    /**
     * يبني الميزانية بنفس التسلسل الرأسي للقائمة المالية: متداول، غير متداول،
     * مطلوبات متداولة، غير متداولة، ثم حقوق الملكية.
     */
    private function balanceSheetStatement(Collection $assets, Collection $liabilities, Collection $equity, float $netIncome): array
    {
        $nonCurrentAssets = $assets->filter(fn ($row) => $this->rowPathContains($row, ['غير المتداول', 'غير متداول', 'الثابت', 'ثابتة']))->values();
        $currentAssets = $assets->reject(fn ($row) => $nonCurrentAssets->contains('account.id', $row['account']->id))->values();

        $nonCurrentLiabilities = $liabilities->filter(fn ($row) => $this->rowPathContains($row, ['غير المتداول', 'غير متداول', 'طويلة الأجل', 'طويل الاجل', 'قروض', 'قرض']))->values();
        $currentLiabilities = $liabilities->reject(fn ($row) => $nonCurrentLiabilities->contains('account.id', $row['account']->id))->values();

        $assetSections = [
            $this->statementSection('الموجودات المتداولة', $currentAssets, [
                ['label' => 'النقد وما في حكمه', 'terms' => ['النقد', 'صندوق']],
                ['label' => 'البنوك', 'terms' => ['بنك', 'البنك', 'بنوك', 'مصرف']],
                ['label' => 'العملاء', 'terms' => ['عميل', 'عملاء', 'الذمم المدينة']],
                ['label' => 'المخزون', 'terms' => ['مخزون', 'مستودع', 'بضاعة']],
                ['label' => 'مستحق من أطراف ذات علاقة', 'terms' => ['اطراف', 'أطراف', 'طرف ذي علاقة', 'ذات العلاقة']],
            ], 'مصاريف مدفوعة مقدمًا وأرصدة مدينة أخرى', 4),
            $this->statementSection('الموجودات غير المتداولة', $nonCurrentAssets, [
                ['label' => 'الأصول غير المتداولة الأخرى', 'terms' => ['اخرى', 'أخرى']],
            ], 'الأصول غير المتداولة', 0),
        ];

        $liabilitySections = [
            $this->statementSection('المطلوبات المتداولة', $currentLiabilities, [
                ['label' => 'الذمم الدائنة', 'terms' => ['ذمم دائنة', 'مورد', 'الموردين', 'عارض']],
            ], 'مصاريف مستحقة وأرصدة دائنة أخرى'),
            $this->statementSection('المطلوبات غير المتداولة', $nonCurrentLiabilities, [], 'خصوم غير متداولة أخرى'),
        ];

        $equitySection = $this->statementSection('حقوق الملكية', $equity, [
            ['label' => 'رأس المال', 'terms' => ['رأس المال', 'راس المال']],
            ['label' => 'الأرباح والخسائر المرحلة', 'terms' => ['ارباح', 'أرباح', 'خسائر', 'مرحلة', 'محتجزة']],
            ['label' => 'الاحتياطيات', 'terms' => ['احتياط']],
        ], 'حقوق ملكية أخرى');

        $equitySection['groups'][] = [
            'label' => 'نتيجة السنة الحالية',
            'total' => round($netIncome, 2),
            'rows' => collect(),
        ];
        $equitySection['total'] = round($equitySection['total'] + $netIncome, 2);

        return [
            'assets' => $assetSections,
            'assets_total' => round(collect($assetSections)->sum('total'), 2),
            'liabilities' => $liabilitySections,
            'liabilities_total' => round(collect($liabilitySections)->sum('total'), 2),
            'equity' => $equitySection,
            'liabilities_and_equity_total' => round(collect($liabilitySections)->sum('total') + $equitySection['total'], 2),
        ];
    }

    private function attachRegisteredAssetBreakdown(array $statement, string $asOf): array
    {
        $assets = Asset::with([
            'movements',
            'depreciations' => fn ($query) => $query->where('status', 'posted')->whereDate('depreciation_date', '<=', $asOf),
        ])->orderBy('purchase_date')->orderBy('id')->get();

        if ($assets->isEmpty()) {
            return $statement;
        }

        $breakdown = $assets->map(function (Asset $asset) use ($asOf) {
            $orderedMovements = $asset->movements
                ->sortBy([['movement_date', 'asc'], ['id', 'asc']])
                ->values();
            $latestMovement = $orderedMovements
                ->filter(fn ($movement) => $movement->movement_date->toDateString() <= $asOf)
                ->last(fn ($movement) => data_get($movement->new_values, 'cost') !== null);
            $laterMovement = $orderedMovements
                ->first(fn ($movement) => $movement->movement_date->toDateString() > $asOf && data_get($movement->old_values, 'cost') !== null);
            $snapshot = $latestMovement?->new_values ?? $laterMovement?->old_values ?? [];
            $purchaseDate = (string) data_get($snapshot, 'purchase_date', $asset->purchase_date->toDateString());

            if ($purchaseDate > $asOf) {
                return null;
            }

            $cost = (float) data_get($snapshot, 'cost', $asset->cost);
            $name = (string) data_get($snapshot, 'name', $asset->name);
            $assetAccountId = (int) data_get($snapshot, 'accounting_account_id', $asset->accounting_account_id);
            $accumulatedAccountId = (int) data_get($snapshot, 'accumulated_depreciation_account_id', $asset->accumulated_depreciation_account_id);
            $accumulated = round((float) $asset->depreciations->sum('amount'), 2);

            return [
                'asset_id' => $asset->id,
                'name' => $name,
                'cost' => round($cost, 2),
                'accumulated_depreciation' => $accumulated,
                'net_book_value' => round($cost - $accumulated, 2),
                'account_ids' => collect([$assetAccountId, $accumulatedAccountId])->filter()->unique()->values()->all(),
            ];
        })->filter()->values();

        if ($breakdown->isEmpty()) {
            return $statement;
        }

        $linkedIds = $breakdown->flatMap(fn ($row) => $row['account_ids'])->unique();
        $sectionIndex = collect($statement['assets'])->search(fn ($section) => str_contains($section['label'], 'غير المتداولة'));
        if ($sectionIndex === false) {
            return $statement;
        }

        $section = $statement['assets'][$sectionIndex];
        $remainingGroups = collect($section['groups'])->map(function ($group) use ($linkedIds) {
            $rows = $group['rows']->reject(fn ($row) => $linkedIds->contains($row['account']->id))->values();
            $group['rows'] = $rows;
            $group['total'] = round($rows->sum('balance'), 2);

            return $group;
        })->filter(fn ($group) => $group['rows']->isNotEmpty() || abs($group['total']) > 0.001)->values();

        $registeredTotal = round($breakdown->sum('net_book_value'), 2);
        $groups = collect([[
            'label' => 'الأصول الثابتة المسجلة',
            'total' => $registeredTotal,
            'rows' => collect(),
            'assets' => $breakdown,
        ]])->concat($remainingGroups);

        $difference = round((float) $section['total'] - $groups->sum('total'), 2);
        if (abs($difference) > 0.01) {
            $groups->push([
                'label' => 'أصول أخرى أو فروقات غير مربوطة بسجل أصل',
                'total' => $difference,
                'rows' => collect(),
            ]);
        }

        $section['groups'] = $groups->all();
        $statement['assets'][$sectionIndex] = $section;
        $statement['registered_assets'] = $breakdown;

        return $statement;
    }

    /**
     * يقسم سطور الحسابات على بنود قائمة ثابتة، ويضع ما لم يطابق أي بند في البند الأخير.
     */
    private function statementSection(string $label, Collection $rows, array $definitions, string $fallbackLabel, int $fallbackPosition = PHP_INT_MAX): array
    {
        $remaining = $rows->values();
        $groups = [];

        foreach ($definitions as $definition) {
            $matched = $remaining
                ->filter(fn ($row) => $this->rowPathContains($row, $definition['terms']))
                ->sortBy(fn ($row) => $row['account']->code)
                ->values();

            $groups[] = [
                'label' => $definition['label'],
                'total' => round($matched->sum('balance'), 2),
                'rows' => $matched,
            ];

            if ($matched->isNotEmpty()) {
                $matchedIds = $matched->pluck('account.id');
                $remaining = $remaining->reject(fn ($row) => $matchedIds->contains($row['account']->id))->values();
            }
        }

        $fallback = [[
            'label' => $fallbackLabel,
            'total' => round($remaining->sum('balance'), 2),
            'rows' => $remaining->sortBy(fn ($row) => $row['account']->code)->values(),
        ]];
        array_splice($groups, min($fallbackPosition, count($groups)), 0, $fallback);

        return [
            'label' => $label,
            'groups' => $groups,
            'total' => round($rows->sum('balance'), 2),
        ];
    }

    private function rowPathContains(array $row, array $terms): bool
    {
        $account = $row['account'];
        $parts = [];

        while ($account) {
            $parts[] = $account->name_ar;
            $parts[] = $account->code;
            $account = $account->parent;
        }

        $path = implode(' ', $parts);

        return collect($terms)->contains(fn ($term) => str_contains($path, $term));
    }

    private function rangeSums(int $accountId, ?string $from, ?string $to): array
    {
        $query = AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->where('accounting_journal_entry_lines.accounting_account_id', $accountId)
            ->where('e.status', 'posted');

        $this->applyDateRange($query, $from, $to, 'e.entry_date');

        $sums = $query->selectRaw('COALESCE(SUM(debit),0) as debit, COALESCE(SUM(credit),0) as credit')->first();

        return ['debit' => (float) $sums->debit, 'credit' => (float) $sums->credit];
    }

    private function applyDateRange($query, ?string $from, ?string $to, string $column): void
    {
        if ($from) {
            $query->whereDate($column, '>=', $from);
        }

        if ($to) {
            $query->whereDate($column, '<=', $to);
        }
    }
}
