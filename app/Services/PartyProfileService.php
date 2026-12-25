<?php

namespace App\Services;

use App\Models\CountryRiskRating;
use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\CustomerReservation;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\SanctionsScreeningResult;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * بيانات ملف العميل/المورد في واجهة V2 (تبويبات بجدول وعدّاد لكل منها). كل الأرقام من PartyLedgerService
 * (لا حساب موازٍ): الرصيد والحركات والرصيد الجاري. التبويبات الخاصة بالقطع/العربون/الصرف تُخفى حسب نوع المساحة.
 */
class PartyProfileService
{
    public function __construct(private readonly PartyLedgerService $ledger) {}

    /** يرجع الرصيد الجاري لكل حركة + الافتتاحي قبل from. */
    public function statement(string $kind, int $id, ?string $from, ?string $to): array
    {
        $isC = $kind === 'customer';
        $entriesFn = fn ($f, $t) => $isC ? $this->ledger->customerEntries($id, $f, $t) : $this->ledger->supplierEntries($id, $f, $t);
        $sign = fn ($e) => $isC ? $e['debit'] - $e['credit'] : $e['credit'] - $e['debit'];

        $opening = 0.0;
        if ($from) {
            $opening = round($entriesFn(null, Carbon::parse($from)->subDay()->toDateString())->sum($sign), 2);
        }
        $run = $opening;
        $rows = $entriesFn($from, $to)->map(function ($e) use (&$run, $sign) {
            $run = round($run + $sign($e), 2);

            return $e + ['running' => $run];
        })->values();

        return ['opening' => $opening, 'rows' => $rows, 'debit' => round($rows->sum('debit'), 2), 'credit' => round($rows->sum('credit'), 2), 'closing' => $run];
    }

    /** أعمار الذمة التقريبية: توزيع الرصيد الحالي على فئات عمر آخر حركات (FIFO مبسّط على الفواتير غير المسددة بالحركات المدينة). */
    private function aging(string $kind, int $id): array
    {
        $isC = $kind === 'customer';
        $entries = $isC ? $this->ledger->customerEntries($id) : $this->ledger->supplierEntries($id);
        $balance = round($entries->sum(fn ($e) => $isC ? $e['debit'] - $e['credit'] : $e['credit'] - $e['debit']), 2);
        $buckets = ['0-30' => 0.0, '31-60' => 0.0, '61-90' => 0.0, '90+' => 0.0];
        if ($balance <= 0) {
            return ['balance' => $balance, 'buckets' => $buckets];
        }
        $remaining = $balance;
        foreach ($entries->filter(fn ($e) => ($isC ? $e['debit'] : $e['credit']) > 0)->sortByDesc('date') as $e) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, $isC ? $e['debit'] : $e['credit']);
            $days = $e['date'] ? (int) Carbon::parse($e['date'])->diffInDays(now()) : 0;
            $buckets[$days <= 30 ? '0-30' : ($days <= 60 ? '31-60' : ($days <= 90 ? '61-90' : '90+'))] += $take;
            $remaining -= $take;
        }

        return ['balance' => $balance, 'buckets' => array_map(fn ($v) => round($v, 2), $buckets)];
    }

    public const STATEMENT_ALL_CAP = 200;

    /**
     * صفحة كشف الحساب V2 (عميل/مورد، اختيار متعدد أو «كل الأطراف ذوي النشاط» بحد أقصى صريح).
     * الأرقام من PartyLedgerService عبر statement() — نفس منطق الكشف القديم (الافتتاحي قبل from + الحركات + الرصيد الجاري).
     */
    public function statementPage(string $kind, Request $request): array
    {
        $isC = $kind === 'customer';
        $model = $isC ? Customer::class : Supplier::class;
        $param = $isC ? 'customer_id' : 'supplier_id';
        $from = $this->date($request->input('from'));
        $to = $this->date($request->input('to'));
        $all = $request->boolean('all');

        if ($all) {
            $ids = $isC ? $this->ledger->allCustomerIdsWithActivity() : $this->ledger->allSupplierIdsWithActivity();
        } else {
            $raw = $request->input($param, []);
            $ids = collect(is_array($raw) ? $raw : [$raw])->filter(fn ($v) => is_scalar($v) && ctype_digit((string) $v))->map(fn ($v) => (int) $v)->unique()->values();
        }
        $totalIds = $ids->count();
        $parties = $totalIds ? $model::query()->whereIn('id', $ids)->orderBy('name')->limit(self::STATEMENT_ALL_CAP)->get() : collect();
        $capped = $totalIds > $parties->count();

        $blocks = $parties->map(fn ($p) => ['party' => $p, 'st' => $this->statement($kind, $p->id, $from, $to)]);

        return [
            'partyType' => $kind, 'blocks' => $blocks, 'from' => $from, 'to' => $to, 'all' => $all, 'capped' => $capped, 'totalIds' => $totalIds,
            'cap' => self::STATEMENT_ALL_CAP, 'picked' => $all ? collect() : $parties->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'number' => $p->number])->values(),
            'grand' => [
                'opening' => round($blocks->sum(fn ($b) => $b['st']['opening']), 2), 'debit' => round($blocks->sum(fn ($b) => $b['st']['debit']), 2),
                'credit' => round($blocks->sum(fn ($b) => $b['st']['credit']), 2), 'closing' => round($blocks->sum(fn ($b) => $b['st']['closing']), 2),
                'moves' => $blocks->sum(fn ($b) => $b['st']['rows']->count()),
            ],
        ];
    }

    /** تصدير CSV (UTF-8 BOM) لنفس بيانات صفحة الكشف. */
    public function statementCsv(string $kind, Request $request)
    {
        $d = $this->statementPage($kind, $request);
        $isC = $kind === 'customer';

        return response()->streamDownload(function () use ($d, $isC) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [$isC ? 'العميل' : 'المورد', 'الرقم', 'التاريخ', 'المرجع', 'النوع', 'البيان', 'مدين', 'دائن', 'الرصيد']);
            foreach ($d['blocks'] as $b) {
                if ($d['from']) {
                    fputcsv($out, [$b['party']->name, $b['party']->number, $d['from'], '', 'رصيد مُرحّل من فترة سابقة', '', '', '', $b['st']['opening']]);
                }
                foreach ($b['st']['rows'] as $r) {
                    fputcsv($out, [$b['party']->name, $b['party']->number, $r['date'], $r['ref_no'], $r['type'], $r['note'] ?? '', $r['debit'] ?: '', $r['credit'] ?: '', $r['running']]);
                }
            }
            fclose($out);
        }, ($isC ? 'customer' : 'supplier').'-statement-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function customer(Customer $customer, Request $request): array
    {
        $modules = \App\Support\WorkspaceModules::class;
        $noStock = current_workspace_is_no_stock();
        $pieces = ! $noStock && ! current_workspace_is_weight();
        $allTabs = [
            'sum' => 'الملخص', 'st' => 'كشف الحساب والعمليات', 'dep' => 'حجوزات العربون', 'pv' => 'سندات الصرف',
            'due' => 'القطع المستحقة', 'items' => 'قطع العميل', 'kyc' => 'الهوية والمخاطر', 'sanc' => 'العقوبات', 'nt' => 'ملاحظات',
        ];
        $hidden = array_merge($modules::enabled('reservations') ? [] : ['dep'], $modules::enabled('offers') ? [] : ['pv'], $pieces ? [] : ['due', 'items']);
        $tabs = array_diff_key($allTabs, array_flip($hidden));
        $tab = array_key_exists((string) $request->query('tab'), $tabs) ? (string) $request->query('tab') : 'sum';

        $customer->load(['nationalityCountry', 'residenceCountry', 'accountingAccount:id,code', 'payableAccountingAccount:id,code']);
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));
        $st = $this->statement('customer', $customer->id, $from, $to);
        $balance = round((float) ($this->ledger->balancesByParty('customer', [$customer->id])[$customer->id] ?? 0.0), 2);

        $posted = SalesInvoice::query()->where('customer_id', $customer->id)->where('status', 'posted');
        $limit = $customer->credit_limit !== null && (float) $customer->credit_limit > 0 ? (float) $customer->credit_limit : null;

        $riskService = app(CustomerRiskService::class);
        $indicators = $riskService->indicators($customer);
        $sanctions = SanctionsScreeningResult::query()->where('screenable_type', Customer::class)->where('screenable_id', $customer->id)
            ->with('sanctionsListEntry', 'reviewedBy')->orderByDesc('similarity_score')->get();

        $reservations = ! $modules::enabled('reservations') ? collect() : CustomerReservation::query()->where('customer_id', $customer->id)->with('jewelryItem:id,item_code,name')->latest('id')->get();
        $payouts = ! $modules::enabled('offers') ? collect() : CustomerPayout::query()->where('party_type', 'customer')->where('customer_id', $customer->id)->latest('id')->get();
        $dues = $pieces ? app(UnpaidDuesService::class)->rows(app(EmployeeScopeService::class)->allowedWarehouseIds(), 'customer', $customer->id) : collect();
        $itemRows = collect();
        $itemSummary = null;
        if ($pieces) {
            $svc = app(CustomerItemsStatementService::class);
            $all = $svc->rowsByCustomer([$customer->id], null, null)->get($customer->id, collect());
            $itemSummary = $svc->summary($all);
            $itemRows = $svc->filter($all)->values();
        }

        return [
            'customer' => $customer, 'tab' => $tab, 'tabs' => $tabs, 'from' => $from, 'to' => $to, 'st' => $st, 'balance' => $balance,
            'invoiceCount' => (clone $posted)->count(), 'totalSales' => round((float) (clone $posted)->sum('total'), 2),
            'lastActivity' => $st['rows']->max('date') ?? ($from || $to ? $this->ledger->customerEntries($customer->id)->max('date') : null),
            'limit' => $limit, 'overLimit' => $limit !== null && $balance > $limit,
            'aging' => $this->aging('customer', $customer->id),
            'indicators' => $indicators, 'overallRisk' => $riskService->overallLevel($indicators), 'sanctions' => $sanctions,
            'reservations' => $reservations, 'payouts' => $payouts, 'dues' => $dues, 'itemRows' => $itemRows, 'itemSummary' => $itemSummary,
            'comments' => $customer->comments()->with('employee:id,name')->get(),
            'parent' => $customer->parent_customer_id ? Customer::find($customer->parent_customer_id, ['id', 'name']) : null,
            'children' => Customer::query()->where('parent_customer_id', $customer->id)->get(['id', 'name']),
            'countries' => CountryRiskRating::query()->orderBy('country_name_ar')->get(['id', 'country_name_ar']),
            'counts' => [
                'st' => $st['rows']->count(), 'dep' => $reservations->count(), 'pv' => $payouts->count(), 'due' => $dues->count(),
                'items' => $itemSummary['total_count'] ?? 0, 'kyc' => count($indicators), 'sanc' => $sanctions->count(), 'nt' => $customer->comments()->count(),
            ],
            'noStock' => $noStock,
        ];
    }

    public function supplier(Supplier $supplier, Request $request): array
    {
        $noStock = ! \App\Support\WorkspaceModules::enabled('purchases');
        $tabs = ['sum' => 'الملخص'] + ($noStock ? [] : ['inv' => 'فواتير الشراء']) + ['st' => 'كشف الحساب', 'nt' => 'ملاحظات'];
        $tab = array_key_exists((string) $request->query('tab'), $tabs) ? (string) $request->query('tab') : 'sum';

        $supplier->load('accountingAccount:id,code');
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));
        $st = $this->statement('supplier', $supplier->id, $from, $to);
        $all = $this->ledger->supplierEntries($supplier->id);
        $balance = round((float) ($this->ledger->balancesByParty('supplier', [$supplier->id])[$supplier->id] ?? 0.0), 2);
        $invoices = $noStock ? collect() : PurchaseInvoice::query()->where('supplier_id', $supplier->id)->latest('invoice_date')->latest('id')->limit(200)->get();

        return [
            'supplier' => $supplier, 'tab' => $tab, 'tabs' => $tabs, 'from' => $from, 'to' => $to, 'st' => $st, 'balance' => $balance,
            'totalDebit' => round($all->sum('debit'), 2), 'totalCredit' => round($all->sum('credit'), 2),
            'lastPayment' => $all->filter(fn ($e) => $e['debit'] > 0)->sortByDesc('date')->first(),
            'aging' => $this->aging('supplier', $supplier->id), 'invoices' => $invoices,
            'comments' => $supplier->comments()->with('employee:id,name')->get(),
            'counts' => ['inv' => $invoices->count(), 'st' => $st['rows']->count(), 'nt' => $supplier->comments()->count()],
        ];
    }

    private function date(mixed $v): ?string
    {
        $v = str_replace('/', '-', (string) $v);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
