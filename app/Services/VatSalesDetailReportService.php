<?php

namespace App\Services;

use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * كشف ضريبة المبيعات التفصيلي — فاتورة بفاتورة (المرحّلة فقط) لمساحة العمل الحالية.
 * عمود المرتجع يخصم من كل فاتورة مرتجعاتها المرحّلة (قيمة + ضريبة) بنفس نسب الترحيل المحاسبي،
 * فالصافي هنا يطابق أثر القيود على حساب ضريبة المبيعات.
 */
class VatSalesDetailReportService
{
    public const SALE_TYPES = [
        'new' => 'جديد',
        'used' => 'مستعمل',
        'weight' => 'ذهب بالوزن',
    ];

    public const COLUMNS = [
        'invoice_no' => 'رقم الفاتورة',
        'date' => 'التاريخ',
        'party' => 'اسم العميل',
        'tax_number' => 'رقم السجل (الرقم الضريبي)',
        'sale_type' => 'نوعية المبيعات',
        'qty' => 'الكمية',
        'weight_g' => 'الوزن (جم)',
        'sales_value' => 'قيمة المبيعات',
        'profit' => 'قيمة الربح',
        'vat' => 'ضريبة القيمة المضافة',
        'returned_value' => 'قيمة المرتجع',
        'returned_vat' => 'ضريبة المرتجع',
        'net_sales' => 'صافي المبيعات',
        'net_vat' => 'صافي الضريبة',
    ];

    /**
     * أنواع المبيعات الموجودة فعليًا في مساحة العمل الحالية (فواتير مرحّلة) — فلتر «النوعية» لا يعرض
     * إلا هذه، فمساحة بلا ذهب بالوزن لا ترى خيار الوزن، وهكذا.
     *
     * @return array<string, string> مفتاح => عنوان
     */
    public function availableTypes(): array
    {
        $lines = fn () => SalesInvoiceLine::whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted'));
        $found = [
            'new' => $lines()->where('line_type', '!=', 'weight_pool')->where('item_condition', 'new')->exists(),
            'used' => $lines()->where('line_type', '!=', 'weight_pool')->where('item_condition', 'used')->exists(),
            'weight' => $lines()->where('line_type', 'weight_pool')->exists(),
        ];

        return array_intersect_key(self::SALE_TYPES, array_filter($found));
    }

    /**
     * @param  array{date_from?: ?string, date_to?: ?string, customer_id?: ?int, sale_type?: ?string, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $saleType = $filters['sale_type'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $query = SalesInvoice::where('status', 'posted')->with(['customer', 'lines.jewelryItem']);
        if (! empty($filters['date_from'])) {
            $query->whereDate('posted_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('posted_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if ($saleType === 'weight') {
            $query->whereHas('lines', fn ($q) => $q->where('line_type', 'weight_pool'));
        } elseif (in_array($saleType, ['new', 'used'], true)) {
            $query->whereHas('lines', fn ($q) => $q->where('line_type', '!=', 'weight_pool')->where('item_condition', $saleType));
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('invoice_no', 'like', "%{$search}%")
                ->orWhere('walk_in_name', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
        }

        $invoices = $query->orderBy('posted_at')->orderBy('id')->get();

        $returnsByInvoice = SalesReturn::where('status', 'posted')
            ->whereIn('sales_invoice_id', $invoices->pluck('id'))
            ->with('lines.salesInvoiceLine.jewelryItem')
            ->get()
            ->groupBy('sales_invoice_id');

        $rows = $invoices->map(fn (SalesInvoice $invoice) => $this->row($invoice, $returnsByInvoice->get($invoice->id, collect())))->values();

        $sum = fn (string $key, int $precision = 2) => round((float) $rows->sum($key), $precision);
        $summary = [
            'invoices_count' => $rows->count(),
            'qty' => (int) $rows->sum('qty'),
            'weight_g' => $sum('weight_g', 3),
            'sales_value' => $sum('sales_value'),
            'profit' => $sum('profit'),
            'vat' => $sum('vat'),
            'returned_value' => $sum('returned_value'),
            'returned_vat' => $sum('returned_vat'),
            'net_sales' => $sum('net_sales'),
            'net_vat' => $sum('net_vat'),
        ];

        return ['summary' => $summary, 'rows' => $rows];
    }

    private function row(SalesInvoice $invoice, Collection $returns): array
    {
        $mode = (string) $invoice->tax_mode;
        $lines = $invoice->lines;

        $salesValue = round((float) $lines->sum(fn (SalesInvoiceLine $l) => $l->netAmount($mode)), 2);
        $vat = round((float) $lines->sum('line_tax'), 2);
        $cost = round((float) $lines->sum(fn (SalesInvoiceLine $l) => $this->lineCost($l)), 2);

        $returnedValue = 0.0;
        $returnedVat = 0.0;
        $returnedCost = 0.0;
        foreach ($returns->flatMap->lines as $rl) {
            $line = $rl->salesInvoiceLine;
            if (! $line) {
                continue;
            }
            $ratio = 1.0;
            if ($rl->line_type === 'weight_pool' && (float) $line->weight_g > 0) {
                $ratio = (float) $rl->weight_g_returned / (float) $line->weight_g;
            }
            $returnedValue += round($line->netAmount($mode) * $ratio, 2);
            $returnedVat += round((float) $line->line_tax * $ratio, 2);
            $returnedCost += round($this->lineCost($line) * $ratio, 2);
        }
        $returnedValue = round($returnedValue, 2);
        $returnedVat = round($returnedVat, 2);

        $types = $lines->map(fn (SalesInvoiceLine $l) => $l->line_type === 'weight_pool' ? 'weight' : ($l->item_condition === 'used' ? 'used' : 'new'))
            ->unique()->map(fn ($t) => self::SALE_TYPES[$t])->implode(' + ');

        $customer = $invoice->customer;

        return [
            'invoice_no' => $invoice->invoice_no,
            'date' => $invoice->posted_at?->format('Y/m/d') ?? $invoice->created_at->format('Y/m/d'),
            'party' => $invoice->partyName(),
            // الرقم الضريبي للعميل إن وجد، وإلا يبقى فارغًا (نفس الحقل يُعبّأ للعميل النقدي بالفاتورة)
            'tax_number' => (string) ($customer?->tax_number ?: ($invoice->walk_in_tax_number ?: '')),
            'sale_type' => $types ?: '—',
            'qty' => (int) $lines->sum(fn ($l) => $l->line_type === 'weight_pool' ? 1 : max(1, (int) $l->qty)),
            'weight_g' => round((float) $lines->where('line_type', 'weight_pool')->sum('weight_g'), 3),
            'sales_value' => $salesValue,
            'profit' => round($salesValue - $cost, 2),
            'vat' => $vat,
            'returned_value' => $returnedValue,
            'returned_vat' => $returnedVat,
            'net_sales' => round($salesValue - $returnedValue, 2),
            'net_vat' => round($vat - $returnedVat, 2),
        ];
    }

    /** تكلفة السطر: سطر الوزن من cogs_locked وقت البيع، والقطعة المفردة من تكلفتها. */
    private function lineCost(SalesInvoiceLine $line): float
    {
        return $line->line_type === 'weight_pool'
            ? (float) $line->cogs_locked
            : (float) optional($line->jewelryItem)->cost;
    }

    public function exportExcel(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('كشف ضريبة المبيعات');

        $rows = $data['rows']->map(fn ($r) => $r)->all();
        $s = $data['summary'];
        $rows[] = array_merge(array_fill_keys(array_keys(self::COLUMNS), ''), [
            'invoice_no' => 'الإجمالي',
            'qty' => $s['qty'],
            'weight_g' => $s['weight_g'],
            'sales_value' => $s['sales_value'],
            'profit' => $s['profit'],
            'vat' => $s['vat'],
            'returned_value' => $s['returned_value'],
            'returned_vat' => $s['returned_vat'],
            'net_sales' => $s['net_sales'],
            'net_vat' => $s['net_vat'],
        ]);

        ReportExcelHelper::writeFilteredSheet($sheet, self::COLUMNS, $rows, null);

        return $spreadsheet;
    }
}
