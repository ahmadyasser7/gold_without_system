<?php

namespace App\Http\Controllers;

use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\MainWorkspaceReportsService;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Http\Request;

class MainReportsController extends Controller
{
    public function index(Request $request, MainWorkspaceReportsService $reports)
    {
        $filters = $this->filters($request);
        $data = $reports->build($filters);

        return view('workspaces.main-reports', compact('filters') + $data);
    }

    public function print(Request $request, MainWorkspaceReportsService $reports)
    {
        $filters = $this->filters($request);
        $data = $reports->build($filters);
        $reportType = $filters['report_type'];

        [$columns, $groups, $totals, $title, $printType] = $this->printPayload($data, $reportType);
        $context = $this->printContext($printType);

        return view('print.report', [
            'title' => $title,
            'docNo' => null,
            'docDate' => now(),
            'columns' => $columns,
            'groups' => $groups,
            'totals' => $totals,
            'meta' => [
                ['label' => 'نطاق العرض', 'value' => $data['selectedBranches']->isEmpty() ? 'كل الفروع' : $data['selectedBranches']->pluck('name')->join('، ')],
                ['label' => 'من تاريخ', 'value' => $filters['date_from']],
                ['label' => 'إلى تاريخ', 'value' => $filters['date_to']],
            ],
            'notes' => null,
        ] + $context);
    }

    private function filters(Request $request): array
    {
        $period = in_array($request->query('period'), ['today', 'this_month', 'last_month', 'custom'], true)
            ? $request->query('period')
            : 'this_month';

        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if ($period === 'today') {
            $dateFrom = now()->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($period === 'this_month') {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($period === 'last_month') {
            $dateFrom = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
            $dateTo = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
        } else {
            $dateFrom = $dateFrom ?: now()->startOfMonth()->toDateString();
            $dateTo = $dateTo ?: now()->toDateString();
        }

        $reportSection = in_array($request->query('report_section'), ['overview', 'operations', 'financial', 'resources'], true)
            ? $request->query('report_section')
            : 'overview';
        $reportSubsection = trim((string) $request->query('report_subsection', ''));
        $reportType = in_array($request->query('report_type'), ['branch_comparison', 'trial_balance', 'balance_sheet', 'income_statement'], true)
            ? $request->query('report_type')
            : 'branch_comparison';

        if ($reportSection === 'financial' && in_array($reportSubsection, ['trial_balance', 'balance_sheet', 'income_statement'], true)) {
            $reportType = $reportSubsection;
        }

        return [
            'branch_ids' => MainWorkspaceBranchFilter::idsFromRequest($request),
            'period' => $period,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'activity' => $this->activityFilter($request, $reportSection, $reportSubsection),
            'only_with_activity' => $request->boolean('only_with_activity'),
            'sort_by' => in_array($request->query('sort_by'), ['branch', 'sales_total', 'returned_value', 'purchases_total', 'cash_balance', 'inventory_cost', 'net_profit'], true)
                ? $request->query('sort_by')
                : 'branch',
            'sort_direction' => $request->query('sort_direction') === 'desc' ? 'desc' : 'asc',
            'report_type' => $reportType,
            'report_section' => $reportSection,
            'report_subsection' => $reportSubsection,
            'account_level_scope' => in_array($request->query('account_level_scope'), ['all', '1', '2', '3', '4'], true)
                ? $request->query('account_level_scope')
                : 'all',
        ];
    }

    private function activityFilter(Request $request, string $reportSection, string $reportSubsection): string
    {
        if (in_array($reportSubsection, ['sales', 'returns', 'purchases', 'cash', 'inventory', 'profit'], true)) {
            return $reportSubsection;
        }

        return in_array($request->query('activity'), ['all', 'sales', 'returns', 'purchases', 'cash', 'inventory', 'profit'], true)
            ? $request->query('activity')
            : 'all';
    }

    private function printPayload(array $data, string $reportType): array
    {
        $money = fn ($value) => number_format((float) $value, 2);

        if ($reportType === 'trial_balance') {
            $trialBalance = $data['financialStatements']['trial_balance'];
            $rows = $trialBalance->map(fn (array $row) => [
                'code' => $row['code'],
                'name' => $row['name_ar'],
                'debit' => $money($row['debit']),
                'credit' => $money($row['credit']),
                'balance' => $money($row['balance']),
            ])->all();
            $debitTotal = round((float) $trialBalance->sum('debit'), 2);
            $creditTotal = round((float) $trialBalance->sum('credit'), 2);
            $difference = round($debitTotal - $creditTotal, 2);
            $trialBalanceGroups = [
                ['title' => 'ميزان المراجعة المجمع', 'rows' => $rows],
                ['title' => null, 'columns' => [['key' => 'code', 'label' => ''], ['key' => 'name', 'label' => 'البند'], ['key' => 'debit', 'label' => 'مدين', 'align' => 'left'], ['key' => 'credit', 'label' => 'دائن', 'align' => 'left'], ['key' => 'balance', 'label' => 'الفارق', 'align' => 'left']], 'rows' => [
                    ['code' => '', 'name' => 'إجماليات ميزان المراجعة', 'debit' => $money($debitTotal), 'credit' => $money($creditTotal), 'balance' => $money($difference), '_emphasis' => true],
                ]],
            ];

            return [
                [['key' => 'code', 'label' => 'الكود'], ['key' => 'name', 'label' => 'الحساب'], ['key' => 'debit', 'label' => 'مدين', 'align' => 'left'], ['key' => 'credit', 'label' => 'دائن', 'align' => 'left'], ['key' => 'balance', 'label' => 'الرصيد', 'align' => 'left']],
                $trialBalanceGroups,
                [],
                'ميزان المراجعة المجمع',
                'main_trial_balance_report',
            ];
        }

        if ($reportType === 'balance_sheet') {
            $groups = $this->balanceSheetGroups($data['financialStatements'], $money);

            return [
                [['key' => 'code', 'label' => 'الكود'], ['key' => 'name', 'label' => 'البند'], ['key' => 'balance', 'label' => 'الرصيد', 'align' => 'left']],
                $groups,
                [],
                'الميزانية العمومية المجمعة',
                'main_balance_sheet_report',
            ];
        }

        if ($reportType === 'income_statement') {
            $groups = $this->financialStatementGroups(
                $data['financialStatements']['income_statement']['rows'],
                ['revenue', 'cost_of_sales', 'expense', 'other_income', 'other_expense'],
                $money
            );
            $incomeTotals = $data['financialStatements']['income_statement']['totals'];

            return [
                [['key' => 'code', 'label' => 'الكود'], ['key' => 'name', 'label' => 'البند'], ['key' => 'balance', 'label' => 'المبلغ', 'align' => 'left']],
                $groups,
                [
                    ['label' => 'مجمل الربح', 'value' => $money($incomeTotals['gross_profit'])],
                    ['label' => 'صافي الربح', 'value' => $money($incomeTotals['net_profit'])],
                ],
                'قائمة الدخل المجمعة',
                'main_income_statement_report',
            ];
        }

        $rows = $data['rows']->map(fn (array $row) => [
            'branch' => $row['workspace']->name,
            'sales_total' => $money($row['sales_total']),
            'returned_value' => $money($row['returned_value']),
            'purchases_total' => $money($row['purchases_total']),
            'cash_balance' => $money($row['cash_balance']),
            'inventory_cost' => $money($row['inventory_cost']),
            'net_profit' => $money($row['net_profit']),
        ])->all();

        return [
            [['key' => 'branch', 'label' => 'الفرع'], ['key' => 'sales_total', 'label' => 'المبيعات', 'align' => 'left'], ['key' => 'returned_value', 'label' => 'المرتجعات', 'align' => 'left'], ['key' => 'purchases_total', 'label' => 'المشتريات', 'align' => 'left'], ['key' => 'cash_balance', 'label' => 'الصناديق', 'align' => 'left'], ['key' => 'inventory_cost', 'label' => 'المخزون', 'align' => 'left'], ['key' => 'net_profit', 'label' => 'صافي الربح', 'align' => 'left']],
            [['title' => 'مقارنة الفروع', 'rows' => $rows]],
            [],
            'تقارير الفروع',
            'main_branch_reports_report',
        ];
    }

    private function financialStatementGroups($statementGroups, array $orderedTypes, callable $money): array
    {
        $labels = [
            'asset' => 'الأصول',
            'liability' => 'الالتزامات',
            'equity' => 'حقوق الملكية',
            'revenue' => 'الإيرادات',
            'cost_of_sales' => 'تكلفة المبيعات',
            'expense' => 'المصروفات',
            'other_income' => 'إيرادات أخرى',
            'other_expense' => 'مصروفات أخرى',
        ];

        return collect($orderedTypes)
            ->map(function (string $type) use ($statementGroups, $labels, $money) {
                $sourceRows = collect($statementGroups->get($type, collect()))
                    ->filter(fn (array $row) => abs((float) ($row['balance'] ?? 0)) > 0.001)
                    ->values();

                if ($sourceRows->isEmpty()) {
                    return null;
                }

                $rows = $sourceRows->map(fn (array $row) => [
                    'code' => $row['code'],
                    'name' => $row['name_ar'],
                    'balance' => $money($row['balance']),
                ])->all();

                return [
                    'title' => $labels[$type] ?? $type,
                    'rows' => $rows,
                    'subtotal' => [
                        'code' => '',
                        'name' => 'إجمالي '.$labels[$type],
                        'balance' => $money($sourceRows->sum('balance')),
                    ],
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function balanceSheetGroups(array $financialStatements, callable $money): array
    {
        $statementGroups = $financialStatements['balance_sheet'];
        $periodProfit = round((float) data_get($financialStatements, 'income_statement.totals.net_profit', 0), 2);
        $assets = collect($statementGroups->get('asset', collect()))
            ->filter(fn (array $row) => abs((float) ($row['balance'] ?? 0)) > 0.001)
            ->values();
        $currentAssets = $assets->reject(fn (array $row) => $this->isNonCurrentAsset($row))->values();
        $nonCurrentAssets = $assets->filter(fn (array $row) => $this->isNonCurrentAsset($row))->values();
        $groups = collect();

        foreach ([
            'الموجودات المتداولة' => [$currentAssets, 'إجمالي الموجودات المتداولة'],
            'الموجودات غير المتداولة' => [$nonCurrentAssets, 'إجمالي الموجودات غير المتداولة'],
        ] as $label => $rows) {
            [$rows, $totalLabel] = $rows;
            if ($rows->isEmpty()) {
                continue;
            }

            $groups->push([
                'title' => $label,
                'rows' => $rows->map(fn (array $row) => [
                    'code' => $row['code'],
                    'name' => $row['name_ar'],
                    'balance' => $money($row['balance']),
                ])->all(),
                'subtotal' => [
                    'code' => '',
                    'name' => $totalLabel,
                    'balance' => $money($rows->sum('balance')),
                ],
            ]);
        }

        if ($assets->isNotEmpty()) {
            $groups->push([
                'title' => '',
                'rows' => [[
                    'code' => '',
                    'name' => 'إجمالي الموجودات',
                    'balance' => $money($assets->sum('balance')),
                    '_emphasis' => true,
                ]],
            ]);
        }

        $liabilities = collect($statementGroups->get('liability', collect()))
            ->filter(fn (array $row) => abs((float) ($row['balance'] ?? 0)) > 0.001)
            ->values();
        $currentLiabilities = $liabilities->reject(fn (array $row) => $this->isNonCurrentLiability($row))->values();
        $nonCurrentLiabilities = $liabilities->filter(fn (array $row) => $this->isNonCurrentLiability($row))->values();
        $equityRows = collect($statementGroups->get('equity', collect()))
            ->filter(fn (array $row) => abs((float) ($row['balance'] ?? 0)) > 0.001)
            ->values();
        if (abs($periodProfit) > 0.001) {
            $equityRows->push([
                'code' => '',
                'name_ar' => $periodProfit >= 0 ? 'صافي ربح الفترة' : 'صافي خسارة الفترة',
                'balance' => $periodProfit,
            ]);
        }

        foreach ([
            'المطلوبات المتداولة' => [$currentLiabilities, 'إجمالي المطلوبات المتداولة'],
            'المطلوبات غير المتداولة' => [$nonCurrentLiabilities, 'إجمالي المطلوبات غير المتداولة'],
            'حقوق الملكية' => [$equityRows, 'إجمالي حقوق الملكية'],
        ] as $label => $rows) {
            [$rows, $totalLabel] = $rows;
            if ($rows->isEmpty()) {
                continue;
            }

            $groups->push([
                'title' => $label,
                'rows' => $rows->map(fn (array $row) => [
                'code' => $row['code'],
                'name' => $row['name_ar'],
                'balance' => $money($row['balance']),
                ])->all(),
                'subtotal' => [
                    'code' => '',
                    'name' => $totalLabel,
                    'balance' => $money($rows->sum('balance')),
                ],
            ]);
        }

        if ($liabilities->isNotEmpty() || $equityRows->isNotEmpty()) {
            $liabilityEquityTotal = round($liabilities->sum('balance') + $equityRows->sum('balance'), 2);
            $difference = round($assets->sum('balance') - $liabilityEquityTotal, 2);
            $summaryRows = [[
                'code' => '',
                'name' => 'إجمالي المطلوبات وحقوق الملكية',
                'balance' => $money($liabilityEquityTotal),
                '_emphasis' => true,
            ]];
            if (abs($difference) > 0.01) {
                $summaryRows[] = [
                    'code' => '',
                    'name' => 'فرق يحتاج مراجعة',
                    'balance' => $money($difference),
                    '_emphasis' => true,
                ];
            }

            $groups->push([
                'title' => '',
                'rows' => $summaryRows,
            ]);

            $groups->push([
                'title' => 'المبلغ الفارق',
                'rows' => [[
                    'code' => '',
                    'name' => 'المبلغ الفارق',
                    'balance' => $money($difference),
                    '_emphasis' => true,
                ]],
            ]);
        }

        return $groups->values()->all();
    }

    private function isNonCurrentAsset(array $row): bool
    {
        $code = (string) ($row['code'] ?? '');
        $name = (string) ($row['name_ar'] ?? '');

        return str_starts_with($code, '11')
            || str_contains($name, 'غير المتداولة')
            || str_contains($name, 'غير متداولة')
            || str_contains($name, 'الثابت')
            || str_contains($name, 'ثابتة');
    }

    private function isNonCurrentLiability(array $row): bool
    {
        $name = (string) ($row['name_ar'] ?? '');

        return str_contains($name, 'غير المتداولة')
            || str_contains($name, 'غير متداولة')
            || str_contains($name, 'طويلة الأجل')
            || str_contains($name, 'طويل الأجل')
            || str_contains($name, 'قروض طويلة')
            || str_contains($name, 'قرض طويل');
    }

    private function printContext(string $type): array
    {
        $template = PrintTemplate::resolveForType($type, PrintTemplateController::fallbackTypesFor($type));
        $storedConfig = $template->config ?? [];
        if ($template && $template->document_type !== $type) {
            unset($storedConfig['document_title'], $storedConfig['report_title_en']);
        }

        return [
            'config' => PrintTemplateController::mergeConfigFor($type, $storedConfig),
            'setting' => Setting::current(),
        ];
    }
}
