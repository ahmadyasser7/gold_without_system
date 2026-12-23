<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * قائمة العملاء/الموردين لواجهة V2: بحث وتبويب نشط/أرشيف وفلتر رصيد وترتيب وترقيم من قاعدة البيانات،
 * وأرصدة الصفحة والإجماليات من PartyLedgerService::balancesByParty (تجميع SQL) بدل حساب كل طرف على حدة بالذاكرة.
 * الأرقام مطابقة لـ PartyLedgerService::customerBalance/supplierBalance (يغطيها PartyBalancesAggregationTest).
 */
class PartyDirectoryService
{
    public const PER_PAGE = [20, 25, 50, 100];

    public function __construct(private readonly PartyLedgerService $ledger) {}

    /** @return class-string<Customer|Supplier> */
    public static function modelFor(string $kind): string
    {
        return $kind === 'supplier' ? Supplier::class : Customer::class;
    }

    /**
     * @param  'customer'|'supplier'  $kind
     * @return array{parties: LengthAwarePaginator, tab: string, counts: array<string,int>, summary: array<string,float|int>, filters: array<string,mixed>}
     */
    public function listing(string $kind, Request $request): array
    {
        $model = self::modelFor($kind);
        $tab = $request->query('status') === 'archived' ? 'archived' : 'active';
        $search = trim((string) $request->query('search', ''));
        $balanceFilter = in_array($request->query('balance'), ['debit', 'credit', 'zero'], true) ? (string) $request->query('balance') : '';
        $sort = in_array($request->query('sort'), ['number', 'name', 'newest'], true) ? (string) $request->query('sort') : 'number';
        $per = in_array((int) $request->query('per'), self::PER_PAGE, true) ? (int) $request->query('per') : 20;

        $balances = $this->ledger->balancesByParty($kind);

        $query = $tab === 'archived' ? $model::onlyTrashed() : $model::query();
        $this->applySearch($query, $search);

        if ($balanceFilter !== '') {
            $nonZero = collect($balances)->filter(fn ($b) => abs($b) >= 0.005);
            match ($balanceFilter) {
                'debit' => $query->whereIntegerInRaw('id', $nonZero->filter(fn ($b) => $b > 0)->keys()->all()),
                'credit' => $query->whereIntegerInRaw('id', $nonZero->filter(fn ($b) => $b < 0)->keys()->all()),
                default => $query->whereIntegerNotInRaw('id', $nonZero->keys()->all()),
            };
        }

        // الإجماليات على المجموعة المصفّاة كلها (لا الصفحة فقط): أعمدة id فقط ثم الجمع من خريطة الأرصدة.
        $ids = (clone $query)->pluck('id');
        $debit = 0.0;
        $credit = 0.0;
        foreach ($ids as $id) {
            $b = $balances[$id] ?? 0.0;
            $b > 0 ? $debit += $b : $credit += -$b;
        }
        $summary = ['count' => $ids->count(), 'debit' => round($debit, 2), 'credit' => round($credit, 2)];

        match ($sort) {
            'newest' => $query->orderByDesc('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderBy('number')->orderBy('id'),
        };

        $with = $kind === 'customer' ? ['accountingAccount:id,code', 'payableAccountingAccount:id,code'] : ['accountingAccount:id,code'];
        $parties = $query->with($with)->paginate($per)->withQueryString();
        $parties->getCollection()->transform(function ($party) use ($balances, $kind) {
            $party->balance = round((float) ($balances[$party->id] ?? 0.0), 2);
            $party->over_limit = $kind === 'customer' && $party->credit_limit !== null && (float) $party->credit_limit > 0 && $party->balance > (float) $party->credit_limit;

            return $party;
        });

        if ($kind === 'supplier') {
            $invoiceCounts = \App\Models\PurchaseInvoice::query()->where('status', 'posted')->whereIn('supplier_id', $parties->getCollection()->pluck('id'))
                ->selectRaw('supplier_id, count(*) as c')->groupBy('supplier_id')->pluck('c', 'supplier_id');
            $parties->getCollection()->each(fn ($p) => $p->invoices_count = (int) ($invoiceCounts[$p->id] ?? 0));
        }

        $counts = ['active' => $model::query()->count(), 'archived' => $model::onlyTrashed()->count()];

        return [
            'parties' => $parties,
            'tab' => $tab,
            'counts' => $counts,
            'summary' => $summary,
            'filters' => ['search' => $search, 'balance' => $balanceFilter, 'sort' => $sort, 'per' => $per],
        ];
    }

    private function applySearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('number', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('commercial_register', 'like', "%{$search}%")
                ->orWhere('tax_number', 'like', "%{$search}%");
            if (ctype_digit($search)) {
                $q->orWhere('id', (int) $search);
            }
        });
    }
}
