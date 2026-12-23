<?php

namespace App\Services;

use App\Models\CategoryWeightBalance;
use App\Models\CategoryWeightMovement;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturnLine;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * تقارير مساحات العمل من نوع «وزن»: كلها مبنية على رصيد الوزن المجمّع (category_weight_balances)
 * وسجل حركاته (category_weight_movements)، لا على القطع المفردة. كل تقرير يرجع نفس الشكل:
 * columns (مفتاح => عنوان)، rows، totals، حتى تخدمها شاشة وطباعة وتصدير واحد.
 */
class WeightReportsService
{
    public const REPORTS = [
        'balances' => ['title' => 'رصيد الأوزان', 'icon' => 'scale', 'description' => 'الرصيد الحالي بالجرام وقيمته بالتكلفة لكل تصنيف وعيار ومستودع.'],
        'purchases' => ['title' => 'المشتريات بالوزن', 'icon' => 'shopping-cart', 'description' => 'الوزن والتكلفة المُشتراة صافية من المرتجعات، لكل تصنيف وعيار خلال الفترة.'],
        'sales' => ['title' => 'المبيعات والأرباح بالوزن', 'icon' => 'trending-up', 'description' => 'الوزن المُباع والمبيعات (بدون ضريبة) وتكلفتها والربح، لكل تصنيف وعيار خلال الفترة.'],
        'offers' => ['title' => 'سندات العرض بالوزن', 'icon' => 'gift', 'description' => 'الأوزان المستلمة على سندات العرض والمرتجعة منها والمتبقية، لكل تصنيف وعيار خلال الفترة.'],
    ];

    /** ما يُجمع في صف الإجماليات لكل تقرير. */
    private const SUM_KEYS = [
        'balances' => ['weight', 'total_cost'],
        'purchases' => ['purchased_weight', 'returned_weight', 'net_weight', 'purchased_cost', 'returned_cost', 'net_cost'],
        'sales' => ['sold_weight', 'returned_weight', 'net_weight', 'revenue', 'cogs', 'profit'],
        'offers' => ['received_weight', 'returned_weight', 'remaining_weight', 'received_cost', 'returned_cost', 'remaining_cost'],
    ];

    private const COLUMNS = [
        'balances' => [
            'category' => 'التصنيف', 'karat' => 'العيار', 'warehouse' => 'المستودع',
            'weight' => 'الوزن (جم)', 'total_cost' => 'التكلفة', 'avg_cost' => 'متوسط تكلفة الجرام',
        ],
        'purchases' => [
            'category' => 'التصنيف', 'karat' => 'العيار',
            'purchased_weight' => 'الوزن المُشترى (جم)', 'returned_weight' => 'المرتجع (جم)', 'net_weight' => 'الصافي (جم)',
            'purchased_cost' => 'التكلفة', 'returned_cost' => 'تكلفة المرتجع', 'net_cost' => 'صافي التكلفة', 'avg_cost' => 'متوسط تكلفة الجرام',
        ],
        'sales' => [
            'category' => 'التصنيف', 'karat' => 'العيار',
            'sold_weight' => 'الوزن المُباع (جم)', 'returned_weight' => 'المرتجع (جم)', 'net_weight' => 'الصافي (جم)',
            'revenue' => 'صافي المبيعات', 'cogs' => 'التكلفة', 'profit' => 'الربح', 'avg_price' => 'متوسط سعر الجرام',
        ],
        'offers' => [
            'category' => 'التصنيف', 'karat' => 'العيار',
            'received_weight' => 'المستلم (جم)', 'returned_weight' => 'المرتجع (جم)', 'remaining_weight' => 'المتبقي (جم)',
            'received_cost' => 'قيمة المستلم', 'returned_cost' => 'قيمة المرتجع', 'remaining_cost' => 'قيمة المتبقي',
        ],
    ];

    /** أعمدة الوزن (3 خانات)؛ الباقي أرقام مالية بخانتين. */
    private const WEIGHT_KEYS = ['weight', 'purchased_weight', 'returned_weight', 'net_weight', 'sold_weight', 'received_weight', 'remaining_weight'];

    /**
     * @param  array{date_from?: ?string, date_to?: ?string}  $filters
     * @return array{columns: array<string,string>, rows: Collection, totals: array<string,float>}
     */
    public function build(string $report, array $filters): array
    {
        // «وزن بدون مخزون»: لا حركات وزن ولا تكلفة، فتُبنى المبيعات من أسطر الفواتير المرحّلة.
        $noStockSales = $report === 'sales' && current_workspace_is_no_stock();

        $rows = match ($noStockSales ? 'sales_no_stock' : $report) {
            'sales_no_stock' => $this->salesFromLines($filters),
            'balances' => $this->balances(),
            'purchases' => $this->purchases($filters),
            'sales' => $this->sales($filters),
            'offers' => $this->offers($filters),
        };

        $totals = [];
        foreach (self::SUM_KEYS[$report] as $key) {
            $totals[$key] = round((float) $rows->sum($key), $this->isWeightKey($key) ? 3 : 2);
        }

        $columns = self::COLUMNS[$report];
        if ($noStockSales) {
            unset($columns['cogs'], $columns['profit'], $totals['cogs'], $totals['profit']);
        }

        return ['columns' => $columns, 'rows' => $rows->values(), 'totals' => $totals];
    }

    public function isWeightKey(string $key): bool
    {
        return in_array($key, self::WEIGHT_KEYS, true);
    }

    private function balances(): Collection
    {
        return CategoryWeightBalance::with(['category', 'warehouse'])->get()
            ->filter(fn ($b) => (float) $b->weight_grams != 0.0 || (float) $b->total_cost != 0.0)
            ->map(fn ($b) => [
                'category' => $b->category?->name ?? '—',
                'karat' => $b->category?->karat,
                'warehouse' => $b->warehouse?->name ?? '—',
                'weight' => round((float) $b->weight_grams, 3),
                'total_cost' => round((float) $b->total_cost, 2),
                'avg_cost' => (float) $b->weight_grams > 0 ? round((float) $b->total_cost / (float) $b->weight_grams, 2) : 0.0,
            ])
            ->sortBy([['karat', 'desc'], ['category', 'asc'], ['warehouse', 'asc']]);
    }

    /** أعمدة الطباعة التفصيلية لرصيد الأوزان: حركة بحركة مع رصيد تراكمي. */
    public const DETAILED_BALANCE_COLUMNS = [
        ['key' => 'date', 'label' => 'التاريخ', 'align' => 'center'],
        ['key' => 'movement', 'label' => 'الحركة', 'align' => 'right'],
        ['key' => 'ref_no', 'label' => 'المرجع', 'align' => 'center'],
        ['key' => 'party', 'label' => 'الطرف', 'align' => 'right'],
        ['key' => 'in_weight', 'label' => 'وارد (جم)', 'align' => 'left'],
        ['key' => 'out_weight', 'label' => 'صادر (جم)', 'align' => 'left'],
        ['key' => 'value', 'label' => 'القيمة', 'align' => 'left'],
        ['key' => 'balance', 'label' => 'الرصيد (جم)', 'align' => 'left'],
    ];

    /**
     * رصيد الأوزان التفصيلي: مجموعة لكل (تصنيف/عيار × مستودع) تحوي كل حركاتها بالترتيب الزمني
     * (الرصيد الافتتاحي، الشراء، سند العرض، البيع، المرتجعات…) مع رصيد تراكمي وإجمالي فرعي.
     * اتجاه الحركة (وارد/صادر) من CategoryWeightMovement::TYPE_LABELS.
     *
     * @return array<int, array{title: string, rows: array, subtotal: array}>
     */
    public function balancesDetailedGroups(): array
    {
        $movements = CategoryWeightMovement::query()
            ->orderBy('moved_at')->orderBy('id')->get()
            ->groupBy(fn ($m) => $m->product_category_id.'-'.$m->warehouse_id);

        $groups = [];
        foreach ($this->balancesWithMovementsOrBalance() as $balance) {
            $moves = $movements->get($balance->product_category_id.'-'.$balance->warehouse_id, collect());
            if ($moves->isEmpty() && (float) $balance->weight_grams == 0.0 && (float) $balance->total_cost == 0.0) {
                continue;
            }

            $running = 0.0;
            $sumIn = $sumOut = $net = 0.0;
            $rows = [];
            foreach ($moves as $m) {
                $isIn = $m->direction() !== 'out';
                $w = (float) $m->weight_g;
                $v = (float) $m->cost_amount;
                $running = round($running + ($isIn ? $w : -$w), 3);
                $sumIn += $isIn ? $w : 0;
                $sumOut += $isIn ? 0 : $w;
                $net += $isIn ? $v : -$v;
                $rows[] = [
                    'date' => $m->moved_at?->format('Y-m-d') ?? '—',
                    'movement' => $m->label(),
                    'ref_no' => $m->ref_no ?: '—',
                    'party' => $m->party_name ?: '—',
                    'in_weight' => $isIn ? number_format($w, 3) : '',
                    'out_weight' => $isIn ? '' : number_format($w, 3),
                    'value' => number_format($isIn ? $v : -$v, 2),
                    'balance' => number_format($running, 3),
                ];
            }

            $category = $balance->category;
            $karat = $category?->karat;
            // اسم الصنف قد يكون العيار نفسه («18»): لا نكرره بجانب «عيار 18».
            $categoryLabel = ($karat && trim((string) $category?->name) === (string) $karat)
                ? 'عيار '.$karat
                : ($category?->name ?? '—').($karat ? ' — عيار '.$karat : '');
            $groups[] = [
                'title' => $categoryLabel.' — المستودع: '.($balance->warehouse?->name ?? '—'),
                'rows' => $rows,
                'subtotal' => [
                    'date' => 'الإجمالي',
                    'in_weight' => number_format($sumIn, 3),
                    'out_weight' => number_format($sumOut, 3),
                    'value' => number_format($net, 2),
                    'balance' => number_format((float) $balance->weight_grams, 3),
                ],
            ];
        }

        return $groups;
    }

    private function balancesWithMovementsOrBalance(): Collection
    {
        return CategoryWeightBalance::with(['category', 'warehouse'])->get()
            ->sortBy([
                fn ($a, $b) => ($b->category?->karat ?? 0) <=> ($a->category?->karat ?? 0),
                fn ($a, $b) => ($a->category?->name ?? '') <=> ($b->category?->name ?? ''),
                fn ($a, $b) => ($a->warehouse?->name ?? '') <=> ($b->warehouse?->name ?? ''),
            ])->values();
    }

    /** حركات الوزن لكل تصنيف ضمن الفترة، للأنواع المطلوبة فقط. */
    private function movementsByCategory(array $types, array $filters): Collection
    {
        $query = CategoryWeightMovement::query()->whereIn('movement_type', $types)->with('category');
        $this->dateRange($query, 'moved_at', $filters);

        return $query->get()->groupBy('product_category_id');
    }

    /** @return array{0: string, 1: ?int} */
    private function categoryLabel(Collection $group): array
    {
        $category = $group->first()->category;

        return [$category?->name ?? '—', $category?->karat];
    }

    private function sumType(Collection $group, string $type, string $field): float
    {
        return (float) $group->where('movement_type', $type)->sum($field);
    }

    private function purchases(array $filters): Collection
    {
        return $this->movementsByCategory(['purchase_in', 'purchase_return_out'], $filters)->map(function ($group) {
            [$name, $karat] = $this->categoryLabel($group);
            $in = $this->sumType($group, 'purchase_in', 'weight_g');
            $out = $this->sumType($group, 'purchase_return_out', 'weight_g');
            $inCost = $this->sumType($group, 'purchase_in', 'cost_amount');
            $outCost = $this->sumType($group, 'purchase_return_out', 'cost_amount');
            $net = $in - $out;
            $netCost = $inCost - $outCost;

            return [
                'category' => $name, 'karat' => $karat,
                'purchased_weight' => round($in, 3), 'returned_weight' => round($out, 3), 'net_weight' => round($net, 3),
                'purchased_cost' => round($inCost, 2), 'returned_cost' => round($outCost, 2), 'net_cost' => round($netCost, 2),
                'avg_cost' => $net > 0 ? round($netCost / $net, 2) : 0.0,
            ];
        })->sortBy([['karat', 'desc'], ['category', 'asc']]);
    }

    private function offers(array $filters): Collection
    {
        return $this->movementsByCategory(['offer_in', 'offer_return_out'], $filters)->map(function ($group) {
            [$name, $karat] = $this->categoryLabel($group);
            $in = $this->sumType($group, 'offer_in', 'weight_g');
            $out = $this->sumType($group, 'offer_return_out', 'weight_g');
            $inCost = $this->sumType($group, 'offer_in', 'cost_amount');
            $outCost = $this->sumType($group, 'offer_return_out', 'cost_amount');

            return [
                'category' => $name, 'karat' => $karat,
                'received_weight' => round($in, 3), 'returned_weight' => round($out, 3), 'remaining_weight' => round($in - $out, 3),
                'received_cost' => round($inCost, 2), 'returned_cost' => round($outCost, 2), 'remaining_cost' => round($inCost - $outCost, 2),
            ];
        })->sortBy([['karat', 'desc'], ['category', 'asc']]);
    }

    private function sales(array $filters): Collection
    {
        $movements = $this->movementsByCategory(['sale_out', 'sales_return_in'], $filters);
        $revenue = $this->salesRevenueByCategory($filters);

        return $movements->map(function ($group, $categoryId) use ($revenue) {
            [$name, $karat] = $this->categoryLabel($group);
            $sold = $this->sumType($group, 'sale_out', 'weight_g');
            $returned = $this->sumType($group, 'sales_return_in', 'weight_g');
            $cogs = $this->sumType($group, 'sale_out', 'cost_amount') - $this->sumType($group, 'sales_return_in', 'cost_amount');
            $net = $sold - $returned;
            $netRevenue = (float) ($revenue->get($categoryId) ?? 0);

            return [
                'category' => $name, 'karat' => $karat,
                'sold_weight' => round($sold, 3), 'returned_weight' => round($returned, 3), 'net_weight' => round($net, 3),
                'revenue' => round($netRevenue, 2), 'cogs' => round($cogs, 2), 'profit' => round($netRevenue - $cogs, 2),
                'avg_price' => $net > 0 ? round($netRevenue / $net, 2) : 0.0,
            ];
        })->sortBy([['karat', 'desc'], ['category', 'asc']]);
    }

    private function salesFromLines(array $filters): Collection
    {
        $sold = SalesInvoiceLine::query()->where('line_type', 'weight_pool')
            ->whereHas('salesInvoice', function ($q) use ($filters) {
                $q->where('status', 'posted');
                $this->dateRange($q, 'posted_at', $filters);
            })
            ->with('category')->get()->groupBy('product_category_id');

        $returned = SalesReturnLine::query()->where('line_type', 'weight_pool')
            ->whereHas('salesReturn', function ($q) use ($filters) {
                $q->where('status', 'posted');
                $this->dateRange($q, 'posted_at', $filters);
            })
            ->with('salesInvoiceLine.category')->get()->groupBy(fn ($line) => $line->salesInvoiceLine?->product_category_id);

        $revenue = $this->salesRevenueByCategory($filters);

        return $sold->keys()->merge($returned->keys())->unique()->map(function ($categoryId) use ($sold, $returned, $revenue) {
            $category = $sold->get($categoryId)?->first()?->category
                ?? $returned->get($categoryId)?->first()?->salesInvoiceLine?->category;
            $soldWeight = (float) ($sold->get($categoryId)?->sum('weight_g') ?? 0);
            $returnedWeight = (float) ($returned->get($categoryId)?->sum('weight_g_returned') ?? 0);
            $net = $soldWeight - $returnedWeight;
            $netRevenue = (float) ($revenue->get($categoryId) ?? 0);

            return [
                'category' => $category?->name ?? '—', 'karat' => $category?->karat,
                'sold_weight' => round($soldWeight, 3), 'returned_weight' => round($returnedWeight, 3), 'net_weight' => round($net, 3),
                'revenue' => round($netRevenue, 2),
                'avg_price' => $net > 0 ? round($netRevenue / $net, 2) : 0.0,
            ];
        })->sortBy([['karat', 'desc'], ['category', 'asc']]);
    }

    /**
     * صافي مبيعات أسطر الوزن (بدون الضريبة) لكل تصنيف، مطروحًا منه المرتجع بنسبة وزنه من السطر الأصلي.
     *
     * @return Collection<int|string, float>
     */
    private function salesRevenueByCategory(array $filters): Collection
    {
        $net = fn ($line) => (float) $line->line_total - (($line->tax_mode ?? $line->salesInvoice?->tax_mode) === 'inclusive' ? (float) $line->line_tax : 0.0);

        $sold = SalesInvoiceLine::query()->where('line_type', 'weight_pool')
            ->whereHas('salesInvoice', function ($q) use ($filters) {
                $q->where('status', 'posted');
                $this->dateRange($q, 'posted_at', $filters);
            })
            ->with('salesInvoice')->get()
            ->groupBy('product_category_id')
            ->map(fn ($lines) => $lines->sum($net));

        $returned = SalesReturnLine::query()->where('line_type', 'weight_pool')
            ->whereHas('salesReturn', function ($q) use ($filters) {
                $q->where('status', 'posted');
                $this->dateRange($q, 'posted_at', $filters);
            })
            ->with('salesInvoiceLine.salesInvoice')->get()
            ->groupBy(fn ($line) => $line->salesInvoiceLine?->product_category_id)
            ->map(fn ($lines) => $lines->sum(function ($line) use ($net) {
                $original = $line->salesInvoiceLine;
                $weight = (float) ($original?->weight_g ?? 0);

                return $weight > 0 ? $net($original) * ((float) $line->weight_g_returned / $weight) : 0.0;
            }));

        return $sold->keys()->merge($returned->keys())->unique()
            ->mapWithKeys(fn ($id) => [$id => (float) ($sold->get($id) ?? 0) - (float) ($returned->get($id) ?? 0)]);
    }

    private function dateRange($query, string $column, array $filters): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }
    }

    public function exportExcel(string $report, array $data, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle(mb_substr(self::REPORTS[$report]['title'], 0, 30));

        ReportExcelHelper::writeFilteredSheet($sheet, $data['columns'], $data['rows'], $columns);

        return $spreadsheet;
    }
}
