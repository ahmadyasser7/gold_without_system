<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class PurchaseReportService
{
    /**
     * @param  array{date_from?: ?string, date_to?: ?string, supplier_id?: ?int, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $supplierId = $filters['supplier_id'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $query = PurchaseInvoice::where('status', 'posted')->with('customer', 'supplier', 'lines');
        if ($dateFrom) {
            $query->whereDate('posted_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('posted_at', '<=', $dateTo);
        }
        if ($supplierId) {
            $query->where('party_type', 'supplier')->where('supplier_id', $supplierId);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('invoice_no', 'like', "%{$search}%")
                ->orWhere('walk_in_phone', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")));
        }

        $invoices = $query->orderBy('posted_at')->orderBy('id')->get();
        $invoiceIds = $invoices->pluck('id');

        $returnsByInvoice = PurchaseReturn::where('status', 'posted')
            ->whereIn('purchase_invoice_id', $invoiceIds)
            ->with('lines.purchaseInvoiceLine')
            ->get()
            ->groupBy('purchase_invoice_id');

        $rows = $invoices->map(function ($invoice) use ($returnsByInvoice) {
            $returns = $returnsByInvoice->get($invoice->id, collect());
            $returnedLines = $returns->flatMap->lines;
            $returnedCount = $returnedLines->count();
            $returnedValue = round((float) $returnedLines->sum(fn ($rl) => (float) optional($rl->purchaseInvoiceLine)->cost), 2);

            return [
                'invoice_no' => $invoice->invoice_no,
                'date' => $invoice->posted_at?->format('Y/m/d') ?? $invoice->created_at->format('Y/m/d'),
                'party' => $invoice->partyName(),
                'items_count' => $invoice->lines->count(),
                'weight_g' => round((float) $invoice->lines->sum('weight_g'), 3),
                'subtotal' => (float) $invoice->subtotal,
                'tax' => (float) $invoice->tax_amount,
                'total' => (float) $invoice->total,
                'returned_count' => $returnedCount,
                'returned_value' => $returnedValue,
                'net_total' => round((float) $invoice->total - $returnedValue, 2),
            ];
        });

        $supplierBreakdown = $invoices
            ->filter(fn ($i) => $i->party_type === 'supplier' && $i->supplier)
            ->groupBy('supplier_id')
            ->map(fn ($group) => [
                'name' => $group->first()->supplier->name,
                'invoices_count' => $group->count(),
                'value' => round((float) $group->sum('total'), 2),
            ])
            ->sortByDesc('value')
            ->values();

        $dailyMovement = $rows->groupBy('date')
            ->map(fn ($group, $date) => [
                'date' => $date,
                'invoices_count' => $group->count(),
                'total' => round((float) $group->sum('total'), 2),
            ])
            ->sortKeys()
            ->values();

        $summary = [
            'invoices_count' => $rows->count(),
            'items_count' => (int) $rows->sum('items_count'),
            'weight_g' => round((float) $rows->sum('weight_g'), 3),
            'subtotal' => round((float) $rows->sum('subtotal'), 2),
            'tax' => round((float) $rows->sum('tax'), 2),
            'total' => round((float) $rows->sum('total'), 2),
            'returned_value' => round((float) $rows->sum('returned_value'), 2),
            'net_total' => round((float) $rows->sum('net_total'), 2),
            'suppliers_count' => $supplierBreakdown->count(),
        ];

        return [
            'summary' => $summary,
            'rows' => $rows->values(),
            'supplier_breakdown' => $supplierBreakdown,
            'daily_movement' => $dailyMovement,
        ];
    }

    public const INVOICES_COLUMNS = [
        'invoice_no' => 'رقم الفاتورة',
        'date' => 'التاريخ',
        'party' => 'المورد',
        'items_count' => 'عدد القطع',
        'weight_g' => 'الوزن',
        'subtotal' => 'المجموع الفرعي',
        'tax' => 'الضريبة',
        'total' => 'الإجمالي',
        'returned_value' => 'قيمة المرتجع',
        'net_total' => 'الصافي',
    ];

    /**
     * @param  ?array<int, string>  $sections  أقسام: overview, invoices, suppliers, daily
     * @param  ?array<int, string>  $columns  أعمدة ورقة "الفواتير" فقط
     */
    public function exportExcel(array $data, ?array $sections = null, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        if (ReportExcelHelper::sectionEnabled($sections, 'overview')) {
            $overview = $spreadsheet->createSheet();
            $overview->setRightToLeft(true);
            $overview->setTitle('نظرة عامة');
            $summary = $data['summary'];
            ReportExcelHelper::writeSheet($overview, ['البند', 'القيمة'], [
                ['عدد الفواتير', $summary['invoices_count']],
                ['عدد القطع', $summary['items_count']],
                ['الوزن الإجمالي (جم)', $summary['weight_g']],
                ['المجموع الفرعي', $summary['subtotal']],
                ['الضريبة', $summary['tax']],
                ['الإجمالي', $summary['total']],
                ['قيمة المرتجعات', $summary['returned_value']],
                ['الصافي', $summary['net_total']],
                ['عدد الموردين', $summary['suppliers_count']],
            ]);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'invoices')) {
            $invoicesSheet = $spreadsheet->createSheet();
            $invoicesSheet->setRightToLeft(true);
            $invoicesSheet->setTitle('الفواتير');
            ReportExcelHelper::writeFilteredSheet($invoicesSheet, self::INVOICES_COLUMNS, $data['rows'], $columns);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'suppliers')) {
            $suppliersSheet = $spreadsheet->createSheet();
            $suppliersSheet->setRightToLeft(true);
            $suppliersSheet->setTitle('حسب المورد');
            ReportExcelHelper::writeSheet($suppliersSheet, ['المورد', 'عدد الفواتير', 'القيمة'],
                $data['supplier_breakdown']->map(fn ($s) => [$s['name'], $s['invoices_count'], $s['value']])->all());
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'daily')) {
            $dailySheet = $spreadsheet->createSheet();
            $dailySheet->setRightToLeft(true);
            $dailySheet->setTitle('الحركة اليومية');
            ReportExcelHelper::writeSheet($dailySheet, ['التاريخ', 'عدد الفواتير', 'الإجمالي'],
                $data['daily_movement']->map(fn ($d) => [$d['date'], $d['invoices_count'], $d['total']])->all());
        }

        if ($spreadsheet->getSheetCount() === 0) {
            $empty = $spreadsheet->createSheet();
            $empty->setRightToLeft(true);
            $empty->setTitle('لا توجد بيانات');
            ReportExcelHelper::writeSheet($empty, ['ملاحظة'], [['لم يتم اختيار أي قسم للتصدير']]);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
