<?php

namespace App\Http\Controllers;

use App\Services\EmployeeScopeService;
use App\Services\UnpaidDuesService;
use App\Support\ArabicSearch;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * «قطع مستحقة الدفع»: قطع دخلت عبر سند عرض وبيعت ولم يُصرف مستحق صاحبها بعد. تُعرض في جدول واحد متصل بعمود إجراءات،
 * مع بحث ذكي (كلمات متعددة، تطبيع عربي، مشغّلات مبلغ >،<،=) وفلاتر: نوع الطرف، الطرف، الصنف، حالة السداد، فترة البيع، نطاق المبلغ.
 */
class UnpaidItemController extends Controller
{
    private const SORTS = [
        'party' => 'حسب الطرف',
        'due_desc' => 'المبلغ الأعلى أولًا',
        'due_asc' => 'المبلغ الأقل أولًا',
        'sold_new' => 'الأحدث بيعًا',
        'sold_old' => 'الأقدم بيعًا',
        'code' => 'كود القطعة',
    ];

    public function index(Request $request, UnpaidDuesService $dues)
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        // صفوف المستحق (قطع سندات العرض + القطع القديمة المستوردة) من الخدمة المشتركة مع شاشة سند الصرف.
        $rows = $dues->rows($allowedWarehouseIds);

        // ───── فلاتر الطلب ─────
        $q = trim((string) $request->query('q', ''));
        $parsed = ArabicSearch::parse($q);
        $partyType = in_array($request->query('party_type'), ['customer', 'supplier'], true) ? $request->query('party_type') : 'all';
        $party = (string) $request->query('party', ''); // type-id
        $categoryId = $request->query('category_id') ? (int) $request->query('category_id') : null;
        $payoutStatus = in_array($request->query('payout_status'), ['unpaid', 'partial'], true) ? $request->query('payout_status') : 'all';
        $from = $request->query('from') ?: null;
        $to = $request->query('to') ?: null;
        $min = is_numeric($request->query('min')) ? (float) $request->query('min') : null;
        $max = is_numeric($request->query('max')) ? (float) $request->query('max') : null;
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'party';
        $perPage = in_array((int) $request->query('per_page'), [25, 50, 100, 200], true) ? (int) $request->query('per_page') : 50;

        $filtered = $rows
            ->when($parsed['terms'], fn ($c) => $c->filter(fn ($r) => ArabicSearch::matchesAll($r['haystack'], $parsed['terms'])))
            ->when($parsed['min'] !== null, fn ($c) => $c->filter(fn ($r) => $r['due'] > $parsed['min']))
            ->when($parsed['max'] !== null, fn ($c) => $c->filter(fn ($r) => $r['due'] < $parsed['max']))
            ->when($parsed['exact'] !== null, fn ($c) => $c->filter(fn ($r) => abs($r['due'] - $parsed['exact']) < 0.01))
            ->when($partyType !== 'all', fn ($c) => $c->where('party_type', $partyType))
            ->when($party !== '', fn ($c) => $c->filter(fn ($r) => $r['party_type'].'-'.$r['party_id'] === $party))
            ->when($categoryId, fn ($c) => $c->where('category_id', $categoryId))
            ->when($payoutStatus !== 'all', fn ($c) => $c->where('payout_status', $payoutStatus))
            ->when($from, fn ($c) => $c->filter(fn ($r) => $r['sold_at'] !== null && $r['sold_at'] >= $from))
            ->when($to, fn ($c) => $c->filter(fn ($r) => $r['sold_at'] !== null && $r['sold_at'] <= $to))
            ->when($min !== null, fn ($c) => $c->filter(fn ($r) => $r['due'] >= $min))
            ->when($max !== null, fn ($c) => $c->filter(fn ($r) => $r['due'] <= $max));

        $filtered = match ($sort) {
            'due_desc' => $filtered->sortByDesc('due'),
            'due_asc' => $filtered->sortBy('due'),
            'sold_new' => $filtered->sortByDesc(fn ($r) => $r['sold_at'] ?? ''),
            'sold_old' => $filtered->sortBy(fn ($r) => $r['sold_at'] ?? '9999'),
            'code' => $filtered->sortBy(fn ($r) => $r['item']->item_code),
            default => $filtered->sortBy([['party_name', 'asc'], ['due', 'desc']]),
        };
        $filtered = $filtered->values();

        $partyTotals = $filtered->groupBy(fn ($r) => $r['party_type'].'-'.$r['party_id'])
            ->map(fn ($group) => round($group->sum('due'), 2));

        $summary = [
            'parties' => $partyTotals->count(),
            'items' => $filtered->count(),
            'total' => round($filtered->sum('due'), 2),
            'all_items' => $rows->count(),
            'all_total' => round($rows->sum('due'), 2),
        ];

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(), $filtered->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $partyOptions = $rows->unique(fn ($r) => $r['party_type'].'-'.$r['party_id'])
            ->sortBy('party_name')
            ->map(fn ($r) => ['value' => $r['party_type'].'-'.$r['party_id'], 'label' => $r['party_name'].' — '.($r['party_type'] === 'customer' ? 'عميل' : 'مورد')])
            ->values();
        $categoryOptions = $rows->filter(fn ($r) => $r['category_id'])->unique('category_id')->sortBy('category')
            ->map(fn ($r) => ['value' => $r['category_id'], 'label' => $r['category']])->values();

        return view('unpaid-items.index', [
            'rows' => $paginator,
            'summary' => $summary,
            'partyTotals' => $partyTotals,
            'partyOptions' => $partyOptions,
            'categoryOptions' => $categoryOptions,
            'sorts' => self::SORTS,
            'f' => compact('q', 'partyType', 'party', 'categoryId', 'payoutStatus', 'from', 'to', 'min', 'max', 'sort', 'perPage'),
            'hasFilters' => $q !== '' || $partyType !== 'all' || $party !== '' || $categoryId || $payoutStatus !== 'all' || $from || $to || $min !== null || $max !== null,
        ]);
    }
}
