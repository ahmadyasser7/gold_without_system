<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\CustomerItemsStatementService;
use App\Services\PartyLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CustomerStatementController extends Controller
{
    public function show(Request $request, PartyLedgerService $ledger)
    {
        if (ui_v2()) {
            return view('statements.customer', app(\App\Services\PartyProfileService::class)->statementPage('customer', $request));
        }

        [$statements, $from, $to, $all] = $this->resolveStatements($request, $ledger);

        return view('statements.customer', compact('statements', 'from', 'to', 'all'));
    }

    /**
     * «كشف قطع العميل»: القطع المسجّلة تحت اسم العميل (شراء منه، سند عرض، مبيعات له) مع حالتها الحالية وصرف مستحقاتها.
     * عند «كل العملاء» مع أي تصفية على حالة القطعة أو السداد (مثل مباعة + غير مسددة) يُخفى تلقائيًا العميل بلا قطع مطابقة.
     */
    public function items(Request $request, CustomerItemsStatementService $service)
    {
        [$all, $ids, $from, $to, $docType, $itemStatus, $paymentStatus, $perPage, $hideEmpty] = $this->itemsFilters($request);

        $statements = collect();
        $pickedCustomers = collect();
        if ($all || $ids->isNotEmpty()) {
            $customerIds = $all ? null : $ids->all();
            $customers = $service->customers($customerIds);
            $pickedCustomers = $all ? collect() : $customers;
            $rowsByCustomer = $service->rowsByCustomer($customerIds, $from, $to, $docType);

            foreach ($customers as $customer) {
                $customerRows = $rowsByCustomer->get($customer->id, collect());
                $filtered = $service->filter($customerRows, $itemStatus, $paymentStatus);
                if ($hideEmpty && $filtered->isEmpty()) {
                    continue;
                }

                $pageName = 'customer_items_'.$customer->id.'_page';
                $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage($pageName);
                $statements->push([
                    'customer' => $customer,
                    'summary' => $service->summary($customerRows),
                    'rows' => new \Illuminate\Pagination\LengthAwarePaginator(
                        $filtered->forPage($page, $perPage)->values(), $filtered->count(), $perPage, $page,
                        ['path' => $request->url(), 'query' => $request->query(), 'pageName' => $pageName]
                    ),
                ]);
            }
        }

        return view('statements.customer-items', [
            'statements' => $statements,
            'pickedCustomers' => $pickedCustomers,
            'all' => $all,
            'from' => $from,
            'to' => $to,
            'docType' => $docType,
            'itemStatus' => $itemStatus,
            'paymentStatus' => $paymentStatus,
            'perPage' => $perPage,
            'hideEmpty' => $hideEmpty,
            'statusLabels' => CustomerItemsStatementService::STATUS_LABELS,
        ]);
    }

    /** @return array{0: bool, 1: \Illuminate\Support\Collection, 2: ?string, 3: ?string, 4: string, 5: string, 6: string, 7: int, 8: bool} */
    private function itemsFilters(Request $request): array
    {
        $all = $request->boolean('all');
        $ids = collect(\Illuminate\Support\Arr::wrap($request->input('customer_id')))
            ->filter(fn ($v) => is_scalar($v) && ctype_digit((string) $v))
            ->map(fn ($v) => (int) $v)->unique()->values();
        $from = $request->input('from') ?: null;
        $to = $request->input('to') ?: null;

        $docType = in_array($request->input('doc_type'), ['purchase', 'offer', 'sales'], true) ? $request->input('doc_type') : 'all';
        $itemStatus = (string) $request->input('item_status_filter', 'all');
        $paymentStatus = (string) $request->input('payment_status_filter', 'all');
        // روابط قديمة قد تضع paid/unpaid داخل حالة القطعة.
        if (in_array($itemStatus, ['paid', 'unpaid'], true)) {
            $paymentStatus = $itemStatus;
            $itemStatus = 'all';
        }
        $itemStatus = in_array($itemStatus, ['available', 'reserved', 'returned', 'sold'], true) ? $itemStatus : 'all';
        $paymentStatus = in_array($paymentStatus, ['paid', 'unpaid'], true) ? $paymentStatus : 'all';
        $perPage = in_array((int) $request->input('per_page'), [25, 50, 100, 200], true) ? (int) $request->input('per_page') : 25;
        $hideEmpty = $request->boolean('hide_empty') || ($all && ($itemStatus !== 'all' || $paymentStatus !== 'all'));

        return [$all, $ids, $from, $to, $docType, $itemStatus, $paymentStatus, $perPage, $hideEmpty];
    }

    /**
     * طباعة «كشف قطع العميل» بنفس بحث وتصفية الشاشة (العميل/الفترة/المستند/الحالة/السداد)، وكل القطع المطابقة بلا ترقيم صفحات.
     */
    public function itemsPrint(Request $request, CustomerItemsStatementService $service)
    {
        [$all, $ids, $from, $to, $docType, $itemStatus, $paymentStatus, , $hideEmpty] = $this->itemsFilters($request);

        $columns = [
            ['key' => 'date', 'label' => 'التاريخ'],
            ['key' => 'doc', 'label' => 'المستند'],
            ['key' => 'item_code', 'label' => 'كود القطعة'],
            ['key' => 'item_name', 'label' => 'الاسم'],
            ['key' => 'karat', 'label' => 'العيار'],
            ['key' => 'weight_g', 'label' => 'الوزن (جم)'],
            ['key' => 'cost', 'label' => 'التكلفة'],
            ['key' => 'status', 'label' => 'حالة القطعة'],
            ['key' => 'payment', 'label' => 'السداد'],
        ];

        $groups = [];
        $totalCount = 0;
        $totalCost = 0.0;
        if ($all || $ids->isNotEmpty()) {
            $customerIds = $all ? null : $ids->all();
            $rowsByCustomer = $service->rowsByCustomer($customerIds, $from, $to, $docType);

            foreach ($service->customers($customerIds) as $customer) {
                $filtered = $service->filter($rowsByCustomer->get($customer->id, collect()), $itemStatus, $paymentStatus);
                if ($hideEmpty && $filtered->isEmpty()) {
                    continue;
                }

                $count = 0;
                $cost = 0.0;
                $weight = 0.0;
                $rows = [];
                foreach ($filtered as $row) {
                    $count++;
                    $cost += (float) $row['cost'];
                    $weight += (float) $row['weight_g'];
                    $rows[] = [
                        'date' => $row['date'] ?? '—',
                        'doc' => trim(($row['doc_type'] ?? '').' '.($row['doc_no'] ?? '')),
                        'item_code' => $row['item_code'],
                        'item_name' => $row['item_name'] ?: '—',
                        'karat' => $row['karat'] ?: '—',
                        'weight_g' => $row['weight_g'] > 0 ? number_format($row['weight_g'], 3) : '—',
                        'cost' => number_format((float) $row['cost'], 2),
                        'status' => $row['status_label'],
                        'payment' => ! $row['is_origin'] ? '—' : ($row['payout_status'] === 'paid' ? 'مسدد' : ($row['current_status'] === 'sold' ? 'غير مسدد' : '—')),
                    ];
                }
                $totalCount += $count;
                $totalCost += $cost;

                $groups[] = [
                    'title' => $customer->name.' ('.$customer->number.')',
                    'rows' => $rows,
                    'subtotal' => [
                        'date' => '', 'doc' => '', 'item_code' => '', 'item_name' => 'الإجمالي — '.$count.' قطعة', 'karat' => '',
                        'weight_g' => number_format($weight, 3), 'cost' => number_format($cost, 2), 'status' => '', 'payment' => '',
                    ],
                ];
            }
        }

        $docTypes = ['all' => 'كل المستندات', 'purchase' => 'فواتير الشراء', 'offer' => 'سندات العرض', 'sales' => 'فواتير المبيعات'];
        $itemStatuses = ['all' => 'كل الحالات (عدا المُرجعة)', 'available' => 'متوفرة', 'reserved' => 'محجوزة', 'sold' => 'مباعة', 'returned' => 'مُرجعة'];
        $meta = [];
        if ($from || $to) {
            $meta[] = ['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')];
        }
        if ($docType !== 'all') {
            $meta[] = ['label' => 'نوع المستند', 'value' => $docTypes[$docType]];
        }
        if ($itemStatus !== 'all') {
            $meta[] = ['label' => 'حالة القطعة', 'value' => $itemStatuses[$itemStatus]];
        }
        if ($paymentStatus !== 'all') {
            $meta[] = ['label' => 'السداد', 'value' => $paymentStatus === 'paid' ? 'مسددة (صرف عميل)' : 'مباعة غير مسددة'];
        }

        $template = PrintTemplate::resolveForType('customer_statement');

        return view('print.report', [
            'title' => 'كشف قطع العميل',
            'docNo' => null,
            'docDate' => now(),
            'meta' => $meta,
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [
                ['label' => 'عدد القطع', 'value' => number_format($totalCount)],
                ['label' => 'إجمالي التكلفة', 'value' => number_format($totalCost, 2)],
            ],
            'notes' => null,
            // نوع غير مسجَّل بـPrintColumnRegistry: تُطبع الأعمدة كما هي (كما في تقارير الأوزان).
            'config' => ['_document_type' => 'weight_report'] + PrintTemplateController::mergeConfigFor('customer_statement', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    public function print(Request $request, PartyLedgerService $ledger)
    {
        [$statements, $from, $to] = $this->resolveStatements($request, $ledger);

        $columns = [
            ['key' => 'date', 'label' => 'التاريخ'],
            ['key' => 'ref_no', 'label' => 'المرجع'],
            ['key' => 'type', 'label' => 'النوع'],
            ['key' => 'debit', 'label' => 'مدين'],
            ['key' => 'credit', 'label' => 'دائن'],
            ['key' => 'balance', 'label' => 'الرصيد'],
        ];

        $groups = $statements->map(function ($statement) use ($from) {
            $customer = $statement['customer'];
            $running = $statement['openingBalance'];
            $totalDebit = 0.0;
            $totalCredit = 0.0;
            $rows = [];

            if ($from) {
                $rows[] = ['date' => $from, 'ref_no' => '—', 'type' => 'رصيد مُرحّل من فترة سابقة', 'debit' => '', 'credit' => '', 'balance' => number_format($running, 2)];
            }

            foreach ($statement['entries'] as $entry) {
                $totalDebit += (float) $entry['debit'];
                $totalCredit += (float) $entry['credit'];
                $running += $entry['debit'] - $entry['credit'];
                $rows[] = [
                    'date' => $entry['date'], 'ref_no' => $entry['ref_no'], 'type' => $this->entryType($entry),
                    'debit' => $entry['debit'] ? number_format($entry['debit'], 2) : '', 'credit' => $entry['credit'] ? number_format($entry['credit'], 2) : '',
                    'balance' => number_format($running, 2),
                ];
            }

            return [
                'title' => $customer->name.' ('.$customer->number.')',
                'rows' => $rows,
                'subtotal' => [
                    'date' => '',
                    'ref_no' => '',
                    'type' => 'الإجمالي / Total',
                    'debit' => number_format($totalDebit, 2),
                    'credit' => number_format($totalCredit, 2),
                    'balance' => number_format($running, 2),
                ],
            ];
        })->all();

        $template = PrintTemplate::resolveForType('customer_statement');

        return view('print.report', [
            'title' => 'كشف حساب عميل',
            'docNo' => null,
            'docDate' => now(),
            'meta' => ($from || $to) ? [['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')]] : [],
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('customer_statement', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    public function export(Request $request, PartyLedgerService $ledger)
    {
        if ($request->input('format') === 'csv') {
            return app(\App\Services\PartyProfileService::class)->statementCsv('customer', $request);
        }

        [$statements, $from, $to] = $this->resolveStatements($request, $ledger);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('كشف حساب عملاء');

        if ($request->input('mode') === 'totals') {
            $th = ['العميل', 'رقم العميل', 'رصيد أول المدة', 'إجمالي مدين', 'إجمالي دائن', 'الرصيد الختامي'];
            $sheet->fromArray($th, null, 'A1');
            $sheet->getStyle([1, 1, count($th), 1])->getFont()->setBold(true);
            $sheet->getStyle([1, 1, count($th), 1])->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $r = 2;
            foreach ($statements as $statement) {
                $customer = $statement['customer'];
                $opening = (float) $statement['openingBalance'];
                $debit = (float) collect($statement['entries'])->sum('debit');
                $credit = (float) collect($statement['entries'])->sum('credit');
                $closing = $opening + ($debit - $credit);
                $sheet->fromArray([$customer->name, $customer->number, round($opening, 2), round($debit, 2), round($credit, 2), round($closing, 2)], null, 'A'.$r);
                $r++;
            }
            foreach (range('A', 'F') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $sheet->getStyle([1, 1, count($th), max($r - 1, 1)])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $writer = new Xlsx($spreadsheet);

            return response()->streamDownload(function () use ($writer) {
                $writer->save('php://output');
            }, 'كشف-حساب-عملاء-إجماليات-'.now()->format('Y-m-d').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        $headers = ['العميل', 'رقم العميل', 'التاريخ', 'المرجع', 'النوع', 'مدين', 'دائن', 'الرصيد'];
        $row = 1;
        $sheet->fromArray($headers, null, 'A'.$row);
        $sheet->getStyle([1, $row, count($headers), $row])->getFont()->setBold(true);
        $sheet->getStyle([1, $row, count($headers), $row])->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        $row++;

        foreach ($statements as $statement) {
            $customer = $statement['customer'];
            $running = $statement['openingBalance'];

            if ($from) {
                $sheet->fromArray([$customer->name, $customer->number, '', '', 'رصيد مُرحّل من فترة سابقة', '', '', round($running, 2)], null, 'A'.$row);
                $row++;
            }

            foreach ($statement['entries'] as $entry) {
                $running += $entry['debit'] - $entry['credit'];
                $sheet->fromArray([
                    $customer->name, $customer->number, $entry['date'], $entry['ref_no'], $this->entryType($entry),
                    $entry['debit'] ?: null, $entry['credit'] ?: null, round($running, 2),
                ], null, 'A'.$row);
                $row++;
            }

            $sheet->getStyle([1, $row - 1, count($headers), $row - 1])->getFont()->setBold(true);
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle([1, 1, count($headers), max($row - 1, 1)])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'كشف-حساب-عملاء-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function resolveStatements(Request $request, PartyLedgerService $ledger): array
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $all = $request->boolean('all');

        if ($all) {
            $customerIds = $ledger->allCustomerIdsWithActivity();
        } else {
            $rawIds = $request->input('customer_id', []);
            if (! is_array($rawIds)) {
                $rawIds = [$rawIds];
            }
            $customerIds = collect($rawIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        }

        $customersById = $customerIds->isNotEmpty()
            ? Customer::whereIn('id', $customerIds)->orderBy('name')->get()->keyBy('id')
            : collect();

        $statements = $customerIds
            ->map(function ($id) use ($customersById, $from, $to, $ledger) {
                $customer = $customersById->get($id);
                if (! $customer) {
                    return null;
                }

                $openingBalance = $from
                    ? $ledger->customerBalance($id, null, Carbon::parse($from)->subDay()->toDateString())
                    : 0;

                return [
                    'customer' => $customer,
                    'openingBalance' => $openingBalance,
                    'entries' => $ledger->customerEntries($id, $from, $to),
                ];
            })
            ->filter()
            ->sortBy(fn ($s) => $s['customer']->name)
            ->values();

        return [$statements, $from, $to, $all];
    }

    private function entryType(array $entry): string
    {
        return empty($entry['note']) ? $entry['type'] : $entry['type'].' — '.$entry['note'];
    }
}
