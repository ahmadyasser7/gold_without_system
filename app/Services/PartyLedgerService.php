<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntryLine;
use App\Models\OpeningEntry;
use App\Models\OpeningEntryLine;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * يبني حركات كشف حساب العميل/المورد من المستندات الفعلية المُرحّلة فقط
 * (وليس من شجرة الحسابات مباشرة)، بترتيب زمني، لحساب رصيد متحرك.
 *
 * المصادر: الرصيد الافتتاحي (opening_entries) + أي سطر قيد محاسبي مُرحّل
 * موسوم بنفس الطرف (party_type/party_id) — فواتير الشراء، مرتجعاتها،
 * سندات صرف العملاء/الموردين، وأي مصدر لاحق يتّبع نفس النمط.
 *
 * **دورة الأمانات مستثناة من كشف الطرف**: سندات العرض ومرتجعاتها ودفعات صرف مستحقاتها
 * ونصيب الربح كلها موسومة بالطرف، لكنها تُرحَّل على حسابات سندات الأمانات المربوطة
 * بمستودعات العرض (2208xxxx) — والقطعة أمانة بحوزة المحل لا معاملة تجارية على ذمة مالكها،
 * فما يصحّ أن تحرّك رصيده بالكشف ولا بتقرير الأعمار. الاستبعاد بالحساب لا بمصدر القيد،
 * فيشمل الدورة كاملة دفعة واحدة: لو استُبعد السند وحده لبقيت مدينات المرتجع والصرف بلا
 * دائنها وطلع رصيد وهمي. متابعة الأمانات محلّها شاشات سندات العرض والصرف وحسابات 2208
 * بميزان المراجعة.
 */
class PartyLedgerService
{
    /**
     * حركات كشف حساب عميل، مرتبة زمنيًا.
     */
    public function customerEntries(int $customerId, ?string $from = null, ?string $to = null): Collection
    {
        $rows = collect();

        $this->appendOpeningEntries($rows, 'customers', 'customer_id', $customerId, $from, $to);
        $this->appendJournalEntryLines($rows, 'customer', $customerId, $from, $to);

        return $rows->sortBy([['date', 'asc'], ['priority', 'asc'], ['ref_no', 'asc'], ['sequence', 'asc']])->values();
    }

    /**
     * حركات كشف حساب مورد، مرتبة زمنيًا.
     */
    public function supplierEntries(int $supplierId, ?string $from = null, ?string $to = null): Collection
    {
        $rows = collect();

        $this->appendOpeningEntries($rows, 'suppliers', 'supplier_id', $supplierId, $from, $to);
        $this->appendJournalEntryLines($rows, 'supplier', $supplierId, $from, $to);

        return $rows->sortBy([['date', 'asc'], ['priority', 'asc'], ['ref_no', 'asc'], ['sequence', 'asc']])->values();
    }

    /**
     * حركات كشف حساب موظف، مرتبة زمنيًا.
     */
    public function employeeEntries(int $employeeId, ?string $from = null, ?string $to = null): Collection
    {
        $rows = collect();

        $this->appendOpeningEntries($rows, 'employees', 'employee_id', $employeeId, $from, $to);
        $this->appendJournalEntryLines($rows, 'employee', $employeeId, $from, $to);

        return $rows->sortBy([['date', 'asc'], ['priority', 'asc'], ['ref_no', 'asc'], ['sequence', 'asc']])->values();
    }

    public function employeeBalance(int $employeeId, ?string $from = null, ?string $to = null): float
    {
        $entries = $this->employeeEntries($employeeId, $from, $to);

        return round((float) $entries->sum('debit') - (float) $entries->sum('credit'), 2);
    }

    public function allEmployeeIdsWithActivity(): Collection
    {
        return $this->allPartyIdsWithActivity('employee', 'employees', 'employee_id');
    }

    /**
     * الرصيد = مجموع المدين - مجموع الدائن (للعميل)، أو العكس (للمورد يُحسب بالمتصل).
     */
    public function customerBalance(int $customerId, ?string $from = null, ?string $to = null): float
    {
        $entries = $this->customerEntries($customerId, $from, $to);

        return round((float) $entries->sum('debit') - (float) $entries->sum('credit'), 2);
    }

    public function supplierBalance(int $supplierId, ?string $from = null, ?string $to = null): float
    {
        $entries = $this->supplierEntries($supplierId, $from, $to);

        return round((float) $entries->sum('credit') - (float) $entries->sum('debit'), 2);
    }

    /**
     * أرصدة الأطراف دفعة واحدة بتجميع SQL (بدل تحميل حركات كل طرف بالذاكرة) — لقوائم V2.
     * نفس مصادر واستثناءات customerBalance/supplierBalance حرفيًا (رصيد افتتاحي مُرحَّل + سطور قيود مُرحّلة موسومة بالطرف
     * مع استبعاد سندات العرض ومرتجعاتها وحسابات العربون 2204 للعميل)، والإشارة: العميل مدين-دائن، المورد دائن-مدين.
     * يرجع [partyId => balance] للأطراف ذات الحركة فقط (غيرهم رصيدهم 0.0).
     *
     * @param  'customer'|'supplier'  $partyType
     * @param  array<int,int>|null  $ids  تقييد بمعرّفات معيّنة (null = كل الأطراف)
     * @return array<int,float>
     */
    public function balancesByParty(string $partyType, ?array $ids = null): array
    {
        $isCustomer = $partyType === 'customer';
        $fk = $isCustomer ? 'customer_id' : 'supplier_id';
        $entryType = $isCustomer ? 'customers' : 'suppliers';

        $journal = AccountingJournalEntryLine::query()
            ->where('party_type', $partyType)
            ->whereNotNull('party_id')
            ->tap(fn ($q) => $this->excludeOfferReceiptDocuments($q))
            ->tap(fn ($q) => $this->excludeCustomerDeposits($q, $partyType))
            ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted'))
            ->when($ids !== null, fn ($q) => $q->whereIntegerInRaw('party_id', $ids))
            ->selectRaw('party_id, sum(debit) as d, sum(credit) as c')
            ->groupBy('party_id')
            ->get();

        $opening = OpeningEntryLine::query()
            ->whereNotNull($fk)
            ->whereHas('openingEntry', fn ($q) => $q->where('entry_type', $entryType)->where('status', 'posted'))
            ->when($ids !== null, fn ($q) => $q->whereIntegerInRaw($fk, $ids))
            ->selectRaw("{$fk} as party_id, sum(debit) as d, sum(credit) as c")
            ->groupBy($fk)
            ->get();

        $debit = [];
        $credit = [];
        foreach ([$journal, $opening] as $set) {
            foreach ($set as $row) {
                $id = (int) $row->party_id;
                $debit[$id] = ($debit[$id] ?? 0.0) + (float) $row->d;
                $credit[$id] = ($credit[$id] ?? 0.0) + (float) $row->c;
            }
        }

        $balances = [];
        foreach ($debit as $id => $d) {
            $balances[$id] = round($isCustomer ? $d - $credit[$id] : $credit[$id] - $d, 2);
        }

        return $balances;
    }

    /**
     * كل معرّفات العملاء الذين لهم أي حركة مُرحّلة (قيود يدوية أو رصيد افتتاحي)، بغض النظر عن الفترة.
     */
    public function allCustomerIdsWithActivity(): Collection
    {
        return $this->allPartyIdsWithActivity('customer', 'customers', 'customer_id');
    }

    /**
     * كل معرّفات الموردين الذين لهم أي حركة مُرحّلة (قيود يدوية أو رصيد افتتاحي)، بغض النظر عن الفترة.
     */
    public function allSupplierIdsWithActivity(): Collection
    {
        return $this->allPartyIdsWithActivity('supplier', 'suppliers', 'supplier_id');
    }

    /**
     * أرصدة كل العملاء غير الصفرية، مع تاريخ آخر حركة وعدد الأيام منذ ذاك التاريخ — مؤشر تقريبي
     * لعمر الرصيد (بناءً على آخر نشاط بالحساب)، وليس تتبّع FIFO دقيق يربط كل دفعة بفاتورتها.
     */
    public function customersAging(?string $asOf = null): Collection
    {
        return $this->partiesAging($this->allCustomerIdsWithActivity(), fn ($id) => $this->customerEntries($id, null, $asOf), true);
    }

    /**
     * نفس الفكرة لأرصدة الموردين.
     */
    public function suppliersAging(?string $asOf = null): Collection
    {
        return $this->partiesAging($this->allSupplierIdsWithActivity(), fn ($id) => $this->supplierEntries($id, null, $asOf), false);
    }

    private function partiesAging(Collection $ids, callable $entriesFn, bool $debitIncreasesBalance): Collection
    {
        return $ids->map(function ($id) use ($entriesFn, $debitIncreasesBalance) {
            $entries = $entriesFn($id);
            if ($entries->isEmpty()) {
                return null;
            }

            $balance = $debitIncreasesBalance
                ? round((float) $entries->sum('debit') - (float) $entries->sum('credit'), 2)
                : round((float) $entries->sum('credit') - (float) $entries->sum('debit'), 2);

            if (abs($balance) < 0.01) {
                return null;
            }

            $lastActivity = $entries->max('date');
            $daysSince = $lastActivity ? (int) Carbon::parse($lastActivity)->diffInDays(now()) : null;

            return ['id' => $id, 'balance' => $balance, 'last_activity' => $lastActivity, 'days_since' => $daysSince];
        })->filter()->values();
    }

    private function allPartyIdsWithActivity(string $partyType, string $openingEntryType, string $fkColumn): Collection
    {
        $fromJournal = AccountingJournalEntryLine::query()
            ->where('party_type', $partyType)
            ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted'))
            ->tap(fn ($q) => $this->excludeOfferReceiptDocuments($q))
            ->tap(fn ($q) => $this->excludeCustomerDeposits($q, $partyType))
            ->distinct()
            ->pluck('party_id');

        $fromOpening = OpeningEntryLine::query()
            ->whereNotNull($fkColumn)
            ->whereHas('openingEntry', fn ($q) => $q->where('entry_type', $openingEntryType)->where('status', 'posted'))
            ->distinct()
            ->pluck($fkColumn);

        return $fromJournal->merge($fromOpening)->unique()->values();
    }

    /**
     * كل حركات الطرف (عميل أو مورد) لدفتر الأستاذ: الأرصدة الافتتاحية + كل سطور القيود الموسومة به
     * في أي حساب (بما فيها سندات العرض والعربون التي يستثنيها كشف الحساب)، مرتبة من الأقدم.
     * لا رصيد جاري هنا؛ يحسبه المستدعي. كل سطر فيه حساب القيد.
     */
    public function allMovements(string $partyType, int $partyId, ?string $from = null, ?string $to = null): Collection
    {
        $rows = collect();

        $partyType === 'customer'
            ? $this->appendOpeningEntries($rows, 'customers', 'customer_id', $partyId, $from, $to)
            : $this->appendOpeningEntries($rows, 'suppliers', 'supplier_id', $partyId, $from, $to);

        $lines = AccountingJournalEntryLine::query()
            ->where('party_type', $partyType)
            ->where('party_id', $partyId)
            ->whereHas('journalEntry', function ($q) use ($from, $to) {
                $q->where('status', 'posted');
                if ($from) {
                    $q->whereDate('entry_date', '>=', $from);
                }
                if ($to) {
                    $q->whereDate('entry_date', '<=', $to);
                }
            })
            ->with(['journalEntry', 'account'])
            ->get();

        foreach ($lines as $line) {
            $entry = $line->journalEntry;
            $rows->push([
                'date' => optional($entry->entry_date)->toDateString(),
                'ref_no' => $entry->entry_no,
                'type' => $entry->sourceLabel(),
                'account' => $line->account ? $line->account->code.' — '.$line->account->name_ar : '—',
                'debit' => round((float) $line->debit, 2),
                'credit' => round((float) $line->credit, 2),
                'note' => $line->description,
                'sequence' => $line->line_no,
            ]);
        }

        return $rows->sortBy([['date', 'asc'], ['ref_no', 'asc'], ['sequence', 'asc']])->values();
    }

    private function appendOpeningEntries(Collection $rows, string $entryType, string $fkColumn, int $partyId, ?string $from, ?string $to): void
    {
        $query = OpeningEntry::query()
            ->where('entry_type', $entryType)
            ->where('status', 'posted')
            ->whereHas('lines', fn ($q) => $q->where($fkColumn, $partyId))
            ->with(['lines' => fn ($q) => $q->where($fkColumn, $partyId)]);

        if ($from) {
            $query->whereDate('posted_at', '>=', $from);
        }

        if ($to) {
            $query->whereDate('posted_at', '<=', $to);
        }

        foreach ($query->get() as $entry) {
            foreach ($entry->lines as $line) {
                $rows->push([
                    'date' => optional($entry->posted_at)->toDateString(),
                    'ref_no' => $entry->entry_no,
                    'type' => 'رصيد افتتاحي',
                    'debit' => round((float) $line->debit, 2),
                    'credit' => round((float) $line->credit, 2),
                    'note' => $line->note,
                    // يضمن تصدّر الرصيد الافتتاحي أي حركة أخرى بنفس التاريخ، بصرف النظر عن الترتيب الأبجدي لأرقام المراجع (OBC تأتي أبجديًا بعد JE مثلًا)
                    'priority' => 0,
                    'sequence' => $line->id,
                ]);
            }
        }
    }

    private function appendJournalEntryLines(Collection $rows, string $partyType, int $partyId, ?string $from, ?string $to): void
    {
        $query = AccountingJournalEntryLine::query()
            ->where('party_type', $partyType)
            ->where('party_id', $partyId)
            ->tap(fn ($q) => $this->excludeOfferReceiptDocuments($q))
            ->tap(fn ($q) => $this->excludeCustomerDeposits($q, $partyType))
            ->tap(fn ($q) => $this->excludePayrollRuns($q, $partyType))
            ->whereHas('journalEntry', function ($q) use ($from, $to) {
                $q->where('status', 'posted');
                if ($from) {
                    $q->whereDate('entry_date', '>=', $from);
                }
                if ($to) {
                    $q->whereDate('entry_date', '<=', $to);
                }
            })
            ->with('journalEntry');

        foreach ($query->get() as $line) {
            $entry = $line->journalEntry;
            $rows->push([
                'date' => optional($entry->entry_date)->toDateString(),
                'ref_no' => $entry->entry_no,
                'type' => $entry->sourceLabel(),
                'debit' => round((float) $line->debit, 2),
                'credit' => round((float) $line->credit, 2),
                'note' => $line->description,
                'priority' => 1,
                'sequence' => $line->line_no,
            ]);
        }
    }

    /**
     * كشف حساب الموظف: السلف والقبوضات من الموظف نفسه فقط — لا تظهر قيود «مسيرات الرواتب» (صافي الراتب المستحق).
     * يسري على كل مساحات العمل عدا الرئيسية (التي لا سندات قبض ولا سلف فيها).
     */
    private function excludePayrollRuns($query, string $partyType): void
    {
        if ($partyType !== 'employee' || (current_workspace()?->isMain() ?? false)) {
            return;
        }

        // قيد المسيّر يبقى مستبعدًا إلا سطر «سلفة مخصومة من الراتب» (على حساب سلف الموظفين) فهو سداد للسلفة.
        $advancesAccountId = Setting::current()->employee_advances_account_id;

        $query->where(function ($q) use ($advancesAccountId) {
            $q->whereHas('journalEntry', fn ($entryQuery) => $entryQuery->where('source_type', '!=', 'payroll_run'));
            if ($advancesAccountId) {
                $q->orWhere('accounting_account_id', $advancesAccountId);
            }
        });
    }

    private function excludeOfferReceiptDocuments($query): void
    {
        $query->whereHas('journalEntry', function ($entryQuery) {
            $entryQuery->whereNotIn('source_type', ['offer_voucher', 'offer_return']);
        });
    }

    /**
     * العربون التزام مستقل تحت 2204، وليس مديونية مبيعات ولا رصيدًا دائنًا تجاريًا.
     * يبقى ظاهرًا في حساب العربون وتقارير الحجوزات، ولا يُصفّى داخل كشف ذمة العميل.
     */
    private function excludeCustomerDeposits($query, string $partyType): void
    {
        if ($partyType !== 'customer') {
            return;
        }

        $ids = $this->customerDepositAccountIds();
        if ($ids !== []) {
            $query->whereNotIn('accounting_account_id', $ids);
        }
    }

    private ?array $customerDepositAccountIds = null;

    private function customerDepositAccountIds(): array
    {
        return $this->customerDepositAccountIds ??= AccountingAccount::query()
            ->where(function ($query) {
                $query->where('code', '2204')->orWhere('code', 'like', '2204%');
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
