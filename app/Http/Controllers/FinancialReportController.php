<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\FinancialReportService;
use App\Services\PartyLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FinancialReportController extends Controller
{
    /** يقبل التاريخ بصيغة yyyy/mm/dd أو yyyy-mm-dd ويعيده بشرطات (أو null إن فارغ). */
    private function dt(Request $request, string $key): ?string
    {
        $v = trim((string) $request->input($key, ''));

        return $v === '' ? null : str_replace('/', '-', $v);
    }

    public function trialBalance(Request $request, FinancialReportService $reports)
    {
        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');
        $data = $reports->trialBalance($from, $to);

        return view('accounting.reports.trial-balance', [
            'childrenByParent' => $data['childrenByParent'],
            'balances' => $data['balances'],
            'totalDebit' => $data['totalDebit'],
            'totalCredit' => $data['totalCredit'],
            'differenceDetails' => $data['differenceDetails'],
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function balanceSheet(Request $request, FinancialReportService $reports)
    {
        $asOf = $this->dt($request, 'as_of') ?? now()->toDateString();
        $data = $reports->balanceSheet($asOf);

        return view('accounting.reports.balance-sheet', compact('data', 'asOf'));
    }

    public function incomeStatement(Request $request, FinancialReportService $reports)
    {
        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');
        $data = $reports->incomeStatement($from, $to);

        return view('accounting.reports.income-statement', compact('data', 'from', 'to'));
    }

    public function cashFlow(Request $request, FinancialReportService $reports)
    {
        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');
        $data = $reports->cashFlow($from, $to);

        return view('accounting.reports.cash-flow', compact('data', 'from', 'to'));
    }

    public function generalLedger(Request $request, FinancialReportService $reports)
    {
        $accounts = AccountingAccount::where('is_group', false)->orderBy('code')->get();

        $rawIds = $request->input('account_id', []);
        if (! is_array($rawIds)) {
            $rawIds = [$rawIds];
        }
        $validIds = $accounts->pluck('id')->flip();
        $accountIds = collect($rawIds)->filter()->map(fn ($id) => (int) $id)->unique()
            ->filter(fn ($id) => $validIds->has($id))->values();

        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');

        $ledgers = $accountIds->map(fn ($id) => $reports->generalLedger($id, $from, $to));

        $partyType = in_array($request->input('party_type'), ['customer', 'supplier'], true) ? $request->input('party_type') : null;
        $partyInput = trim((string) $request->input('party', ''));
        $partyLedger = $this->resolvePartyLedger($partyType, $partyInput, $from, $to);
        $partyOptions = [
            'customer' => Customer::orderBy('name')->get(['number', 'name']),
            'supplier' => Supplier::orderBy('name')->get(['number', 'name']),
        ];

        return view('accounting.reports.general-ledger', compact('accounts', 'ledgers', 'accountIds', 'from', 'to', 'partyType', 'partyInput', 'partyLedger', 'partyOptions'));
    }

    /**
     * حركة طرف (عميل/مورد) في دفتر الأستاذ: يُحدَّد بالرقم أو الاسم (من القائمة المقترحة «رقم — اسم»).
     * الرصيد الجاري بنفس اتجاه كشف الحساب: العميل مدين − دائن، والمورد دائن − مدين.
     *
     * @return ?array{type: string, party: Customer|Supplier, opening: float, rows: \Illuminate\Support\Collection, closing: float, debit: float, credit: float}
     */
    private function resolvePartyLedger(?string $type, string $input, ?string $from, ?string $to): ?array
    {
        if (! $type || $input === '') {
            return null;
        }

        $model = $type === 'customer' ? Customer::class : Supplier::class;
        $number = preg_match('/^\s*(\d+)\s*(?:—|-|$)/u', $input, $m) ? (int) $m[1] : null;
        $party = ($number !== null ? $model::where('number', $number)->first() : null)
            ?? $model::where('name', $input)->first();

        if (! $party) {
            return null;
        }

        $ledger = app(PartyLedgerService::class);
        $sign = $type === 'customer' ? 1 : -1;
        $opening = $from ? round($sign * $ledger->allMovements($type, $party->id, null, \Illuminate\Support\Carbon::parse($from)->subDay()->toDateString())->sum(fn ($r) => $r['debit'] - $r['credit']), 2) : 0.0;

        $running = $opening;
        $rows = $ledger->allMovements($type, $party->id, $from, $to)->map(function (array $row) use (&$running, $sign) {
            $running = round($running + $sign * ($row['debit'] - $row['credit']), 2);

            return $row + ['running_balance' => $running];
        });

        return [
            'type' => $type,
            'party' => $party,
            'opening' => $opening,
            'rows' => $rows,
            'closing' => $running,
            'debit' => round((float) $rows->sum('debit'), 2),
            'credit' => round((float) $rows->sum('credit'), 2),
        ];
    }

    public function partyBalances(FinancialReportService $reports)
    {
        $rows = $reports->partyBalances();

        return view('accounting.reports.party-balances', compact('rows'));
    }

    public function controlReport(FinancialReportService $reports)
    {
        $data = $reports->controlReport();

        return view('accounting.reports.control-report', compact('data'));
    }

    /**
     * أنواع طباعة ميزان المراجعة الأربعة — تطابق عمود `level` المخزّن على كل حساب (١=فردية
     * بكود رقم واحد، ٢=زوجية بكود رقمين، ٣=أربع أرقام، ٤=تفصيلية بكود ٦ أرقام). أي حسابات
     * أعمق من المستوى ٤ (زي الحسابات الفرعية تحت عهد الموظفين) تبقى مدموجة برصيد أبوها
     * بالمستوى ٤ ولا تظهر كنوع مستقل.
     */
    public const TRIAL_BALANCE_LEVELS = [
        1 => 'الحسابات الفردية',
        2 => 'الحسابات الزوجية',
        3 => 'حسابات أربع أرقام',
        4 => 'الحسابات التفصيلية',
    ];

    public function trialBalancePrint(Request $request, FinancialReportService $reports)
    {
        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');
        $level = (int) $request->input('level');
        $data = $reports->trialBalance($from, $to);

        $printContext = $this->printContext('trial_balance_report');
        $levelSuffix = isset(self::TRIAL_BALANCE_LEVELS[$level]) ? 'l'.$level : 'all';

        $columns = collect([
            ['key' => 'code', 'label' => 'الكود'],
            ['key' => 'name', 'label' => 'الحساب'],
            ['key' => 'debit', 'label' => 'مدين'],
            ['key' => 'credit', 'label' => 'دائن'],
            ['key' => 'closing_debit', 'label' => 'الختامي مدين', 'config' => 'closing_balance'],
            ['key' => 'closing_credit', 'label' => 'الختامي دائن', 'config' => 'closing_balance'],
        ])->filter(fn ($col) => $printContext['config']['tb_columns_'.$levelSuffix.'_'.($col['config'] ?? $col['key'])] ?? true)->values()->all();

        $rows = isset(self::TRIAL_BALANCE_LEVELS[$level])
            ? $this->trialBalanceRowsByLevel($data['childrenByParent'], $data['balances'], $level)
            : $this->flattenTrialBalanceRows($data['childrenByParent']->get(0, collect()), $data['childrenByParent'], $data['balances']);

        $meta = [];
        if ($from || $to) {
            $meta[] = ['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')];
        }
        if (isset(self::TRIAL_BALANCE_LEVELS[$level])) {
            $meta[] = ['label' => 'نوع الطباعة', 'value' => self::TRIAL_BALANCE_LEVELS[$level]];
        }

        return view('print.report', [
            'title' => 'ميزان المراجعة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $meta,
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'إجمالي المدين', 'value' => number_format($data['totalDebit'], 2)],
                ['label' => 'إجمالي الدائن', 'value' => number_format($data['totalCredit'], 2)],
            ],
            'notes' => null,
            ...$printContext,
        ]);
    }

    /**
     * نفس منطق trialBalancePrint بالضبط (level، الأعمدة، الصفوف) بس لملف Excel بدل صفحة
     * طباعة — يشترك بنفس دوال بناء الصفوف (flattenTrialBalanceRows/trialBalanceRowsByLevel).
     */
    public function trialBalanceExport(Request $request, FinancialReportService $reports)
    {
        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');
        $level = (int) $request->input('level');
        $data = $reports->trialBalance($from, $to);

        $rows = isset(self::TRIAL_BALANCE_LEVELS[$level])
            ? $this->trialBalanceRowsByLevel($data['childrenByParent'], $data['balances'], $level)
            : $this->flattenTrialBalanceRows($data['childrenByParent']->get(0, collect()), $data['childrenByParent'], $data['balances']);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('ميزان المراجعة');

        $headers = ['الكود', 'الحساب', 'مدين', 'دائن', 'الختامي مدين', 'الختامي دائن'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([$r['code'], $r['name'], $r['debit'], $r['credit'], $r['closing_debit'], $r['closing_credit']], null, 'A'.$row);
            $row++;
        }

        $sheet->fromArray(['', 'الإجمالي', number_format($data['totalDebit'], 2), number_format($data['totalCredit'], 2), '', ''], null, 'A'.$row);
        $sheet->getStyle('A'.$row.':F'.$row)->getFont()->setBold(true);

        foreach (['A', 'C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('B')->setWidth(40);
        $sheet->getStyle('A1:F'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        $writer->save($tempFile);

        return response()->download($tempFile, 'ميزان_المراجعة_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * الحسابات الصفرية (بدون مدين/دائن) مُستبعدة — نفس فلترة العرض الحي (راجع
     * trial-balance.blade.php/$hasActivity). حساب مجموعة صفري يعني كل أبنائه صفريين
     * أيضًا فيُستبعد الفرع كامل. المستوى يُعبَّر عنه بشرطات بادئة (— — الاسم) بدل مسافات
     * عادية لأنها تُختصر بعرض HTML العادي.
     */
    private function flattenTrialBalanceRows(Collection $accounts, Collection $childrenByParent, array $balances, int $level = 0): array
    {
        $rows = [];

        foreach ($accounts as $account) {
            $balance = $balances[$account->id] ?? ['debit' => 0, 'credit' => 0, 'closing_balance' => 0];
            if ((float) $balance['debit'] === 0.0 && (float) $balance['credit'] === 0.0) {
                continue;
            }

            $rows[] = [
                'code' => $account->code,
                'name' => str_repeat('— ', $level).$account->name_ar,
                'debit' => $balance['debit'] > 0 ? number_format($balance['debit'], 2) : '—',
                'credit' => $balance['credit'] > 0 ? number_format($balance['credit'], 2) : '—',
                'closing_debit' => $this->closingSide($balance, true),
                'closing_credit' => $this->closingSide($balance, false),
            ];

            $rows = array_merge($rows, $this->flattenTrialBalanceRows($childrenByParent->get($account->id, collect()), $childrenByParent, $balances, $level + 1));
        }

        return $rows;
    }

    /**
     * قائمة مسطّحة بحسابات مستوى واحد بس (بدون تداخل الأبناء) — تُستخدم لأنواع الطباعة
     * الأربعة (فردية/زوجية/أربع أرقام/تفصيلية). أرصدة حسابات المجموعة جاهزة أصلًا مجمّعة
     * تصاعديًا من كل أبنائها (راجع FinancialReportService::trialBalance)، فما يحتاج حساب إضافي.
     */
    /** الرصيد الختامي لميزان المراجعة: الفرق بين المدين والدائن في عمود الجهة الأكبر، و«—» في الأخرى. */
    private function closingSide(array $balance, bool $debitSide): string
    {
        $net = round((float) $balance['debit'] - (float) $balance['credit'], 2);
        $value = $debitSide ? $net : -$net;

        return $value > 0 ? number_format($value, 2) : '—';
    }

    private function trialBalanceRowsByLevel(Collection $childrenByParent, array $balances, int $level): array
    {
        $accounts = $childrenByParent->flatten(1)
            ->where('level', $level)
            ->sortBy('code');

        $rows = [];

        foreach ($accounts as $account) {
            $balance = $balances[$account->id] ?? ['debit' => 0, 'credit' => 0, 'closing_balance' => 0];
            if ((float) $balance['debit'] === 0.0 && (float) $balance['credit'] === 0.0) {
                continue;
            }

            $rows[] = [
                'code' => $account->code,
                'name' => $account->name_ar,
                'debit' => $balance['debit'] > 0 ? number_format($balance['debit'], 2) : '—',
                'credit' => $balance['credit'] > 0 ? number_format($balance['credit'], 2) : '—',
                'closing_debit' => $this->closingSide($balance, true),
                'closing_credit' => $this->closingSide($balance, false),
            ];
        }

        return $rows;
    }

    public function balanceSheetPrint(Request $request, FinancialReportService $reports)
    {
        $asOf = $this->dt($request, 'as_of') ?? now()->toDateString();
        $data = $reports->balanceSheet($asOf);
        $printContext = $this->printContext('balance_sheet_report');
        $printContext['config'] = array_merge($printContext['config'], [
            'primary_color' => '#000000',
            'secondary_color' => '#000000',
            'text_color' => '#000000',
            'header_background_color' => '#ffffff',
            'show_header_background' => false,
            'report_monochrome_table' => true,
            'zebra_striping' => false,
        ]);

        $columns = [
            ['key' => 'name', 'label' => 'الحساب'],
            ['key' => 'balance', 'label' => 'الرصيد'],
        ];

        $statement = $data['statement'];
        $assetGroups = collect($statement['assets'])
            ->map(function ($section, $index) use ($statement) {
                $rows = collect($section['groups'])->flatMap(function ($group) {
                    $rows = collect([[
                        'name' => $group['label'],
                        'balance' => number_format($group['total'], 2),
                        '_emphasis' => true,
                    ]]);

                    foreach ($group['assets'] ?? [] as $asset) {
                        $rows->push(['name' => $asset['name'], 'balance' => number_format($asset['cost'], 2)]);
                        $rows->push(['name' => '(-) مجمع إهلاك '.$asset['name'], 'balance' => '('.number_format($asset['accumulated_depreciation'], 2).')']);
                        $rows->push(['name' => 'صافي قيمة '.$asset['name'], 'balance' => number_format($asset['net_book_value'], 2), '_emphasis' => true]);
                    }

                    return $rows;
                })->all();

                return [
                    'title' => 'الموجودات — '.$section['label'],
                    'rows' => $rows,
                    'subtotal' => ['name' => 'مجموع '.$section['label'], 'balance' => number_format($section['total'], 2)],
                    'grand_total' => $index === count($statement['assets']) - 1
                        ? ['name' => 'إجمالي الموجودات', 'balance' => number_format($statement['assets_total'], 2)]
                        : null,
                ];
            });
        $liabilityGroups = collect($statement['liabilities'])->map(fn ($section, $index) => [
            'title' => 'المطلوبات — '.$section['label'],
            'rows' => collect($section['groups'])->map(fn ($group) => [
                'name' => $group['label'],
                'balance' => number_format($group['total'], 2),
            ])->all(),
            'subtotal' => ['name' => 'مجموع '.$section['label'], 'balance' => number_format($section['total'], 2)],
            'grand_total' => $index === count($statement['liabilities']) - 1
                ? ['name' => 'إجمالي المطلوبات', 'balance' => number_format($statement['liabilities_total'], 2)]
                : null,
        ]);
        $groups = $assetGroups
            ->concat($liabilityGroups)
            ->push([
                'title' => 'حقوق الملكية',
                'rows' => collect($statement['equity']['groups'])->map(fn ($group) => [
                    'name' => $group['label'],
                    'balance' => number_format($group['total'], 2),
                ])->all(),
                'subtotal' => ['name' => 'مجموع حقوق الملكية', 'balance' => number_format($statement['equity']['total'], 2)],
                'grand_total' => [
                    'name' => 'إجمالي المطلوبات + حقوق الملكية',
                    'balance' => number_format($statement['liabilities_and_equity_total'], 2),
                ],
            ])
            ->all();

        return view('print.report', [
            'title' => 'الميزانية العمومية',
            'docNo' => null,
            'docDate' => Carbon::parse($asOf),
            'meta' => [['label' => 'كما بتاريخ', 'value' => $asOf]],
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [
                ['label' => 'الفرق', 'value' => number_format($data['difference'], 2)],
            ],
            'notes' => null,
            'strictMonochrome' => true,
            ...$printContext,
        ]);
    }

    public function incomeStatementPrint(Request $request, FinancialReportService $reports)
    {
        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');
        $data = $reports->incomeStatement($from, $to);
        $printContext = $this->printContext('income_statement_report');
        $printContext['config'] = array_merge($printContext['config'], [
            'primary_color' => '#000000',
            'secondary_color' => '#000000',
            'text_color' => '#000000',
            'header_background_color' => '#ffffff',
            'show_header_background' => false,
            'report_monochrome_table' => true,
            'zebra_striping' => false,
        ]);

        $columns = [
            ['key' => 'label', 'label' => 'البند'],
            ['key' => 'amount', 'label' => 'المبلغ'],
        ];

        $rows = [
            ['label' => 'الإيرادات', 'amount' => number_format($data['revenue'], 2)],
            ['label' => '(-) تكلفة الإيرادات', 'amount' => '('.number_format($data['cost_of_sales'], 2).')'],
            ['label' => 'مجمل الدخل', 'amount' => number_format($data['gross_profit'], 2), '_emphasis' => true],
            ['label' => '(-) مصروفات النشاط', 'amount' => '('.number_format($data['activity_expenses'], 2).')'],
            ['label' => '(-) المصاريف العمومية والإدارية', 'amount' => '('.number_format($data['administrative_expenses'], 2).')'],
            ['label' => 'مجموع المصاريف التشغيلية', 'amount' => '('.number_format($data['expenses'], 2).')'],
            ['label' => 'صافي الدخل من النشاط', 'amount' => number_format($data['operating_profit'], 2), '_emphasis' => true],
            ['label' => '(+) إيرادات أخرى', 'amount' => number_format($data['other_income'], 2)],
            ['label' => '(-) مصروفات أخرى', 'amount' => '('.number_format($data['other_expense'], 2).')'],
            ['label' => '(-) التكاليف التمويلية', 'amount' => '('.number_format($data['finance_costs'], 2).')'],
            ['label' => 'صافي الدخل قبل الزكاة', 'amount' => number_format($data['profit_before_zakat'], 2), '_emphasis' => true],
            ['label' => '(-) مخصص الزكاة', 'amount' => '('.number_format($data['zakat'], 2).')'],
            ['label' => 'صافي دخل السنة', 'amount' => number_format($data['net_profit'], 2), '_emphasis' => true],
        ];

        return view('print.report', [
            'title' => 'قائمة الدخل',
            'docNo' => null,
            'docDate' => now(),
            'meta' => ($from || $to) ? [['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')]] : [],
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'صافي دخل السنة', 'value' => number_format($data['net_profit'], 2)],
            ],
            'notes' => null,
            'strictMonochrome' => true,
            ...$printContext,
        ]);
    }

    public function cashFlowPrint(Request $request, FinancialReportService $reports)
    {
        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');
        $data = $reports->cashFlow($from, $to);
        $printContext = $this->printContext('cash_flow_report');
        $printContext['config'] = array_merge($printContext['config'], [
            'primary_color' => '#000000',
            'secondary_color' => '#000000',
            'text_color' => '#000000',
            'header_background_color' => '#ffffff',
            'show_header_background' => false,
            'report_monochrome_table' => true,
            'zebra_striping' => false,
        ]);

        $columns = [
            ['key' => 'label', 'label' => 'البند'],
            ['key' => 'amount', 'label' => 'المبلغ'],
        ];

        $toRows = fn (array $section) => collect($section['rows'])
            ->map(fn ($row) => ['label' => $row['label'], 'amount' => number_format($row['amount'], 2)])
            ->all();

        $groups = [
            ['title' => $data['operating']['label'], 'rows' => $toRows($data['operating']), 'subtotal' => ['label' => 'صافي التدفق من '.$data['operating']['label'], 'amount' => number_format($data['operating']['total'], 2)]],
            ['title' => $data['investing']['label'], 'rows' => $toRows($data['investing']), 'subtotal' => ['label' => 'صافي التدفق من '.$data['investing']['label'], 'amount' => number_format($data['investing']['total'], 2)]],
            ['title' => $data['financing']['label'], 'rows' => $toRows($data['financing']), 'subtotal' => ['label' => 'صافي التدفق من '.$data['financing']['label'], 'amount' => number_format($data['financing']['total'], 2)]],
        ];

        return view('print.report', [
            'title' => 'قائمة التدفقات النقدية',
            'docNo' => null,
            'docDate' => now(),
            'meta' => ($from || $to) ? [['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')]] : [],
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [
                ['label' => 'صافي التغيّر بالنقدية', 'value' => number_format($data['net_change'], 2)],
                ['label' => 'رصيد النقدية أول المدة', 'value' => number_format($data['opening_cash'], 2)],
                ['label' => 'رصيد النقدية آخر المدة', 'value' => number_format($data['closing_cash_actual'], 2)],
            ],
            'notes' => null,
            'strictMonochrome' => true,
            ...$printContext,
        ]);
    }

    public function generalLedgerPrint(Request $request, FinancialReportService $reports)
    {
        $accounts = AccountingAccount::where('is_group', false)->orderBy('code')->get();

        $rawIds = $request->input('account_id', []);
        if (! is_array($rawIds)) {
            $rawIds = [$rawIds];
        }
        $validIds = $accounts->pluck('id')->flip();
        $accountIds = collect($rawIds)->filter()->map(fn ($id) => (int) $id)->unique()
            ->filter(fn ($id) => $validIds->has($id))->values();

        $from = $this->dt($request, 'from');
        $to = $this->dt($request, 'to');

        $ledgers = $accountIds->map(fn ($id) => $reports->generalLedger($id, $from, $to));

        $columns = [
            ['key' => 'date', 'label' => 'التاريخ'],
            ['key' => 'entry_no', 'label' => 'رقم القيد'],
            ['key' => 'description', 'label' => 'الوصف'],
            ['key' => 'debit', 'label' => 'مدين'],
            ['key' => 'credit', 'label' => 'دائن'],
            ['key' => 'balance', 'label' => 'الرصيد'],
        ];

        $groups = $ledgers->map(function ($ledger) use ($from) {
            $rows = [];
            if ($from) {
                $rows[] = ['date' => $from, 'entry_no' => '—', 'description' => 'رصيد افتتاحي', 'debit' => '', 'credit' => '', 'balance' => number_format($ledger['opening_balance'], 2)];
            }
            foreach ($ledger['rows'] as $row) {
                $rows[] = [
                    'date' => $row['date'],
                    'entry_no' => $row['entry_no'],
                    'description' => $row['description'],
                    'debit' => $row['debit'] > 0 ? number_format($row['debit'], 2) : '',
                    'credit' => $row['credit'] > 0 ? number_format($row['credit'], 2) : '',
                    'balance' => number_format($row['running_balance'], 2),
                ];
            }

            return [
                'title' => $ledger['account']->code.' — '.$ledger['account']->name_ar,
                'rows' => $rows,
                'subtotal' => $ledger['rows']->isEmpty() ? null : [
                    'date' => '', 'entry_no' => '', 'description' => 'الإجمالي / الرصيد الختامي',
                    'debit' => number_format($ledger['total_debit'], 2), 'credit' => number_format($ledger['total_credit'], 2),
                    'balance' => number_format($ledger['closing_balance'], 2),
                ],
            ];
        })->all();

        // أكثر من حساب: مجموعة أخيرة بإجماليات المدين والدائن لكل الحسابات المختارة (تحت آخر شيء).
        if ($ledgers->count() > 1) {
            $summaryRows = $ledgers->map(fn ($ledger) => [
                'date' => '',
                'entry_no' => $ledger['account']->code,
                'description' => $ledger['account']->name_ar.' ('.$ledger['rows']->count().' حركة)',
                'debit' => number_format($ledger['total_debit'], 2),
                'credit' => number_format($ledger['total_credit'], 2),
                'balance' => number_format($ledger['closing_balance'], 2),
            ])->all();

            $groups[] = [
                'title' => 'إجماليات الحسابات المختارة',
                'rows' => $summaryRows,
                'subtotal' => [
                    'date' => '', 'entry_no' => '', 'description' => 'الإجمالي',
                    'debit' => number_format($ledgers->sum('total_debit'), 2), 'credit' => number_format($ledgers->sum('total_credit'), 2),
                    'balance' => '',
                ],
            ];
        }

        // حركة طرف (عميل/مورد) في كل الحسابات — تُطبع كمجموعة أولى قبل الحسابات.
        $partyType = in_array($request->input('party_type'), ['customer', 'supplier'], true) ? $request->input('party_type') : null;
        $partyLedger = $this->resolvePartyLedger($partyType, trim((string) $request->input('party', '')), $from, $to);
        if ($partyLedger) {
            $partyRows = [];
            foreach ($partyLedger['rows'] as $row) {
                $partyRows[] = [
                    'date' => $row['date'],
                    'entry_no' => $row['ref_no'],
                    'description' => trim($row['type'].' — '.($row['account'] ?? '').($row['note'] ? ' — '.$row['note'] : '')),
                    'debit' => $row['debit'] > 0 ? number_format($row['debit'], 2) : '',
                    'credit' => $row['credit'] > 0 ? number_format($row['credit'], 2) : '',
                    'balance' => number_format($row['running_balance'], 2),
                ];
            }
            if ($from) {
                array_unshift($partyRows, ['date' => $from, 'entry_no' => '—', 'description' => 'رصيد مُرحّل من فترة سابقة', 'debit' => '', 'credit' => '', 'balance' => number_format($partyLedger['opening'], 2)]);
            }
            array_unshift($groups, [
                'title' => ($partyType === 'customer' ? 'حركة العميل' : 'حركة المورد').' #'.$partyLedger['party']->number.' — '.$partyLedger['party']->name,
                'rows' => $partyRows,
                'subtotal' => [
                    'date' => '', 'entry_no' => '', 'description' => 'الإجمالي / الرصيد الختامي',
                    'debit' => number_format($partyLedger['debit'], 2), 'credit' => number_format($partyLedger['credit'], 2),
                    'balance' => number_format($partyLedger['closing'], 2),
                ],
            ]);
        }

        return view('print.report', [
            'title' => 'دفتر الأستاذ',
            'docNo' => null,
            'docDate' => now(),
            'meta' => ($from || $to) ? [['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')]] : [],
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [],
            'notes' => null,
            ...$this->printContext('general_ledger_report'),
        ]);
    }

    public function partyBalancesPrint(FinancialReportService $reports)
    {
        $rows = $reports->partyBalances();

        $columns = [
            ['key' => 'name', 'label' => 'الاسم'],
            ['key' => 'balance', 'label' => 'الرصيد'],
        ];

        $toRows = fn (Collection $items) => $items->map(fn ($r) => ['name' => $r['name'], 'balance' => number_format($r['balance'], 2)])->all();

        $customers = $rows->where('party_type', 'customer');
        $suppliers = $rows->where('party_type', 'supplier');

        return view('print.report', [
            'title' => 'أرصدة الأطراف',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [],
            'columns' => $columns,
            'groups' => [
                ['title' => 'عملاء', 'rows' => $toRows($customers), 'subtotal' => null],
                ['title' => 'موردون', 'rows' => $toRows($suppliers), 'subtotal' => null],
            ],
            'totals' => [
                ['label' => 'عدد العملاء', 'value' => number_format($customers->count())],
                ['label' => 'إجمالي أرصدة العملاء', 'value' => number_format($customers->sum('balance'), 2)],
                ['label' => 'عدد الموردين', 'value' => number_format($suppliers->count())],
                ['label' => 'إجمالي أرصدة الموردين', 'value' => number_format($suppliers->sum('balance'), 2)],
            ],
            'notes' => null,
            ...$this->printContext('party_balances_report'),
        ]);
    }

    private function printContext(string $type): array
    {
        $template = PrintTemplate::resolveForType($type);

        return [
            'config' => PrintTemplateController::mergeConfigFor($type, $template->config ?? []),
            'setting' => Setting::current(),
        ];
    }
}
