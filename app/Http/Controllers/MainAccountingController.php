<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\MainWorkspaceChartService;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Http\Request;

class MainAccountingController extends Controller
{
    public function chart(Request $request, MainWorkspaceChartService $chart)
    {
        $filters = $this->filters($request);

        $data = $chart->build($filters);
        $accountTypes = AccountingAccount::TYPES;

        return view('workspaces.main-accounting-chart', compact('accountTypes', 'filters') + $data);
    }

    public function print(Request $request, MainWorkspaceChartService $chart)
    {
        $filters = $this->filters($request);
        $data = $chart->build($filters);
        $reportType = $filters['report_type'];

        [$columns, $groups, $totals, $title] = $this->printPayload($data, $reportType);
        $context = $this->printContext($this->printDocumentType($reportType));

        return view('print.report', [
            'title' => $title,
            'docNo' => null,
            'docDate' => now(),
            'columns' => $columns,
            'groups' => $groups,
            'totals' => $totals,
            'meta' => [
                ['label' => 'نطاق العرض', 'value' => $data['selectedBranches']->isEmpty() ? 'كل الفروع' : $data['selectedBranches']->pluck('name')->join('، ')],
                ['label' => 'تاريخ الطباعة', 'value' => now()->format('Y-m-d')],
            ],
            'notes' => null,
        ] + $context);
    }

    private function filters(Request $request): array
    {
        $reportType = in_array($request->query('report_type'), ['chart', 'trial_balance', 'balance_sheet', 'income_statement'], true)
            ? $request->query('report_type')
            : 'chart';

        return [
            'branch_ids' => MainWorkspaceBranchFilter::idsFromRequest($request),
            'q' => trim((string) $request->query('q', '')),
            'type' => (string) $request->query('type', ''),
            'active' => (string) $request->query('active', ''),
            'report_type' => $reportType,
            'account_parent_code' => trim((string) $request->query('account_parent_code', '')),
            'account_child_code' => trim((string) $request->query('account_child_code', '')),
            'account_grandchild_code' => trim((string) $request->query('account_grandchild_code', '')),
            'account_level_scope' => in_array($request->query('account_level_scope'), ['all', '1', '2', '3', '4'], true)
                ? $request->query('account_level_scope')
                : 'all',
        ];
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
            ];
        }

        if ($reportType === 'balance_sheet') {
            $groups = $this->balanceSheetGroups($data['financialStatements'], $money);

            return [
                [['key' => 'code', 'label' => 'الكود'], ['key' => 'name', 'label' => 'البند'], ['key' => 'balance', 'label' => 'الرصيد', 'align' => 'left']],
                $groups,
                [],
                'الميزانية العمومية المجمعة',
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
            ];
        }

        $accountTypes = AccountingAccount::TYPES;
        $rows = $data['accounts']->map(fn (array $row) => [
            'branch' => $row['workspace_name'],
            'code' => $row['code'],
            'name' => $row['name_ar'],
            'type' => $accountTypes[$row['account_type']] ?? $row['account_type'],
            'debit' => $money($row['debit']),
            'credit' => $money($row['credit']),
            'closing_balance' => $money($row['net']),
        ])->all();

        return [
            [['key' => 'branch', 'label' => 'الفرع'], ['key' => 'code', 'label' => 'الكود'], ['key' => 'name', 'label' => 'الحساب'], ['key' => 'type', 'label' => 'النوع'], ['key' => 'debit', 'label' => 'مدين', 'align' => 'left'], ['key' => 'credit', 'label' => 'دائن', 'align' => 'left'], ['key' => 'closing_balance', 'label' => 'الصافي', 'align' => 'left']],
            [['title' => 'الحسابات حسب الفرع', 'rows' => $rows]],
            [],
            'شجرة الحسابات المجمعة',
        ];
    }

    private function printDocumentType(string $reportType): string
    {
        return match ($reportType) {
            'chart' => 'main_accounting_chart_report',
            'trial_balance' => 'main_trial_balance_report',
            'balance_sheet' => 'main_balance_sheet_report',
            'income_statement' => 'main_income_statement_report',
            default => 'main_financial_statement_report',
        };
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
