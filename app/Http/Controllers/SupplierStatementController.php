<?php

namespace App\Http\Controllers;

use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\PartyLedgerService;
use App\Services\SupplierItemsStatementService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SupplierStatementController extends Controller
{
    public function show(Request $request, PartyLedgerService $ledger)
    {
        if (ui_v2()) {
            return view('statements.supplier', app(\App\Services\PartyProfileService::class)->statementPage('supplier', $request));
        }

        [$statements, $from, $to, $all] = $this->resolveStatements($request, $ledger);

        return view('statements.supplier', compact('statements', 'from', 'to', 'all'));
    }

    /**
     * «كشف قطع المورد»: القطع المسجّلة تحت اسم المورد (شراء منه، سند عرض) مع حالتها الحالية وصرف مستحقاتها.
     * عند «كل الموردين» مع أي تصفية على حالة القطعة أو السداد (مثل مباعة + غير مسددة) يُخفى تلقائيًا المورد بلا قطع مطابقة.
     */
    public function items(Request $request, SupplierItemsStatementService $service)
    {
        [$all, $ids, $from, $to, $docType, $itemStatus, $paymentStatus, $perPage, $hideEmpty] = $this->itemsFilters($request);

        $statements = collect();
        $pickedSuppliers = collect();
        if ($all || $ids->isNotEmpty()) {
            $supplierIds = $all ? null : $ids->all();
            $suppliers = $service->suppliers($supplierIds);
            $pickedSuppliers = $all ? collect() : $suppliers;
            $rowsBySupplier = $service->rowsBySupplier($supplierIds, $from, $to, $docType);

            foreach ($suppliers as $supplier) {
                $supplierRows = $rowsBySupplier->get($supplier->id, collect());
                $filtered = $service->filter($supplierRows, $itemStatus, $paymentStatus);
                if ($hideEmpty && $filtered->isEmpty()) {
                    continue;
                }

                $pageName = 'supplier_items_'.$supplier->id.'_page';
                $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage($pageName);
                $statements->push([
                    'supplier' => $supplier,
                    'summary' => $service->summary($supplierRows),
                    'rows' => new \Illuminate\Pagination\LengthAwarePaginator(
                        $filtered->forPage($page, $perPage)->values(), $filtered->count(), $perPage, $page,
                        ['path' => $request->url(), 'query' => $request->query(), 'pageName' => $pageName]
                    ),
                ]);
            }
        }

        return view('statements.supplier-items', [
            'statements' => $statements,
            'pickedSuppliers' => $pickedSuppliers,
            'all' => $all,
            'from' => $from,
            'to' => $to,
            'docType' => $docType,
            'itemStatus' => $itemStatus,
            'paymentStatus' => $paymentStatus,
            'perPage' => $perPage,
            'hideEmpty' => $hideEmpty,
            'statusLabels' => SupplierItemsStatementService::STATUS_LABELS,
        ]);
    }

    /** @return array{0: bool, 1: \Illuminate\Support\Collection, 2: ?string, 3: ?string, 4: string, 5: string, 6: string, 7: int, 8: bool} */
    private function itemsFilters(Request $request): array
    {
        $all = $request->boolean('all');
        $ids = collect(\Illuminate\Support\Arr::wrap($request->input('supplier_id')))
            ->filter(fn ($v) => is_scalar($v) && ctype_digit((string) $v))
            ->map(fn ($v) => (int) $v)->unique()->values();
        $from = $request->input('from') ?: null;
        $to = $request->input('to') ?: null;

        $docType = in_array($request->input('doc_type'), ['purchase', 'offer'], true) ? $request->input('doc_type') : 'all';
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
     * طباعة «كشف قطع المورد» بنفس بحث وتصفية الشاشة (المورد/الفترة/المستند/الحالة/السداد)، وكل القطع المطابقة بلا ترقيم صفحات.
     */
    public function itemsPrint(Request $request, SupplierItemsStatementService $service)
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
            $supplierIds = $all ? null : $ids->all();
            $rowsBySupplier = $service->rowsBySupplier($supplierIds, $from, $to, $docType);

            foreach ($service->suppliers($supplierIds) as $supplier) {
                $filtered = $service->filter($rowsBySupplier->get($supplier->id, collect()), $itemStatus, $paymentStatus);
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
                    'title' => $supplier->name.' ('.$supplier->number.')',
                    'rows' => $rows,
                    'subtotal' => [
                        'date' => '', 'doc' => '', 'item_code' => '', 'item_name' => 'الإجمالي — '.$count.' قطعة', 'karat' => '',
                        'weight_g' => number_format($weight, 3), 'cost' => number_format($cost, 2), 'status' => '', 'payment' => '',
                    ],
                ];
            }
        }

        $docTypes = ['all' => 'كل المستندات', 'purchase' => 'فواتير الشراء', 'offer' => 'سندات العرض'];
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
            $meta[] = ['label' => 'السداد', 'value' => $paymentStatus === 'paid' ? 'مسددة (صرف مورد)' : 'مباعة غير مسددة'];
        }

        $template = PrintTemplate::resolveForType('supplier_statement');

        return view('print.report', [
            'title' => 'كشف قطع المورد',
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
            'config' => ['_document_type' => 'weight_report'] + PrintTemplateController::mergeConfigFor('supplier_statement', $template->config ?? []),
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
            $supplier = $statement['supplier'];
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
                $running += $entry['credit'] - $entry['debit'];
                $rows[] = [
                    'date' => $entry['date'], 'ref_no' => $entry['ref_no'], 'type' => $entry['type'],
                    'debit' => $entry['debit'] ? number_format($entry['debit'], 2) : '', 'credit' => $entry['credit'] ? number_format($entry['credit'], 2) : '',
                    'balance' => number_format($running, 2),
                ];
            }

            return [
                'title' => $supplier->name.' ('.$supplier->number.')',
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

        $template = PrintTemplate::resolveForType('supplier_statement');

        return view('print.report', [
            'title' => 'كشف حساب مورد',
            'docNo' => null,
            'docDate' => now(),
            'meta' => ($from || $to) ? [['label' => 'الفترة', 'value' => ($from ?: 'البداية').' → '.($to ?: 'الآن')]] : [],
            'columns' => $columns,
            'groups' => $groups,
            'totals' => [],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('supplier_statement', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    public function export(Request $request, PartyLedgerService $ledger)
    {
        if ($request->input('format') === 'csv') {
            return app(\App\Services\PartyProfileService::class)->statementCsv('supplier', $request);
        }

        [$statements, $from, $to] = $this->resolveStatements($request, $ledger);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('كشف حساب موردين');

        if ($request->input('mode') === 'totals') {
            $th = ['المورد', 'رقم المورد', 'رصيد أول المدة', 'إجمالي مدين', 'إجمالي دائن', 'الرصيد الختامي'];
            $sheet->fromArray($th, null, 'A1');
            $sheet->getStyle([1, 1, count($th), 1])->getFont()->setBold(true);
            $sheet->getStyle([1, 1, count($th), 1])->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $r = 2;
            foreach ($statements as $statement) {
                $supplier = $statement['supplier'];
                $opening = (float) $statement['openingBalance'];
                $debit = (float) collect($statement['entries'])->sum('debit');
                $credit = (float) collect($statement['entries'])->sum('credit');
                $closing = $opening + ($credit - $debit);
                $sheet->fromArray([$supplier->name, $supplier->number, round($opening, 2), round($debit, 2), round($credit, 2), round($closing, 2)], null, 'A'.$r);
                $r++;
            }
            foreach (range('A', 'F') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $sheet->getStyle([1, 1, count($th), max($r - 1, 1)])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $writer = new Xlsx($spreadsheet);

            return response()->streamDownload(function () use ($writer) {
                $writer->save('php://output');
            }, 'كشف-حساب-موردين-إجماليات-'.now()->format('Y-m-d').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        $headers = ['المورد', 'رقم المورد', 'التاريخ', 'المرجع', 'النوع', 'مدين', 'دائن', 'الرصيد'];
        $row = 1;
        $sheet->fromArray($headers, null, 'A'.$row);
        $sheet->getStyle([1, $row, count($headers), $row])->getFont()->setBold(true);
        $sheet->getStyle([1, $row, count($headers), $row])->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        $row++;

        foreach ($statements as $statement) {
            $supplier = $statement['supplier'];
            $running = $statement['openingBalance'];

            if ($from) {
                $sheet->fromArray([$supplier->name, $supplier->number, '', '', 'رصيد مُرحّل من فترة سابقة', '', '', round($running, 2)], null, 'A'.$row);
                $row++;
            }

            foreach ($statement['entries'] as $entry) {
                $running += $entry['credit'] - $entry['debit'];
                $sheet->fromArray([
                    $supplier->name, $supplier->number, $entry['date'], $entry['ref_no'], $entry['type'],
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
        }, 'كشف-حساب-موردين-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function resolveStatements(Request $request, PartyLedgerService $ledger): array
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $all = $request->boolean('all');

        if ($all) {
            $supplierIds = $ledger->allSupplierIdsWithActivity();
        } else {
            $rawIds = $request->input('supplier_id', []);
            if (! is_array($rawIds)) {
                $rawIds = [$rawIds];
            }
            $supplierIds = collect($rawIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        }

        $suppliersById = $supplierIds->isNotEmpty()
            ? Supplier::whereIn('id', $supplierIds)->orderBy('name')->get()->keyBy('id')
            : collect();

        $statements = $supplierIds
            ->map(function ($id) use ($suppliersById, $from, $to, $ledger) {
                $supplier = $suppliersById->get($id);
                if (! $supplier) {
                    return null;
                }

                $openingBalance = $from
                    ? $ledger->supplierBalance($id, null, \Carbon\Carbon::parse($from)->subDay()->toDateString())
                    : 0;

                return [
                    'supplier' => $supplier,
                    'openingBalance' => $openingBalance,
                    'entries' => $ledger->supplierEntries($id, $from, $to),
                ];
            })
            ->filter()
            ->sortBy(fn ($s) => $s['supplier']->name)
            ->values();

        return [$statements, $from, $to, $all];
    }
}
