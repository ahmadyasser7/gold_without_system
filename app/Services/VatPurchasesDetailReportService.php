<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseReturn;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * كشف ضريبة المشتريات التفصيلي — فاتورة بفاتورة (المرحّلة فقط) لمساحة العمل الحالية.
 * ضريبة المرتجع تُحسب كما يحسبها ترحيل مرتجع الشراء (PurchaseDocumentPostingService): بوضع ضريبة
 * الفاتورة الأصلية على تكلفة القطعة، أو بنسبة الوزن المرتجع لسطر الوزن.
 */
class VatPurchasesDetailReportService
{
    public const PURCHASE_TYPES = [
        'new' => 'جديد',
        'used' => 'مستعمل',
        'weight' => 'ذهب بالوزن',
    ];

    public const COLUMNS = [
        'invoice_no' => 'رقم الفاتورة',
        'date' => 'التاريخ',
        'party' => 'اسم المورد / العميل',
        'tax_number' => 'رقم السجل (الرقم الضريبي)',
        'purchase_type' => 'نوعية المشتريات',
        'qty' => 'الكمية',
        'weight_g' => 'الوزن (جم)',
        'purchase_value' => 'قيمة المشتريات',
        'vat' => 'ضريبة القيمة المضافة',
        'returned_value' => 'قيمة المرتجع',
        'returned_vat' => 'ضريبة المرتجع',
        'net_purchases' => 'صافي المشتريات',
        'net_vat' => 'صافي الضريبة',
    ];

    /**
     * أنواع المشتريات الموجودة فعليًا في مساحة العمل الحالية (فواتير مرحّلة) — فلتر «النوعية» لا يعرض إلا هذه.
     *
     * @return array<string, string> مفتاح => عنوان
     */
    public function availableTypes(): array
    {
        $lines = fn () => PurchaseInvoiceLine::whereHas('purchaseInvoice', fn ($q) => $q->where('status', 'posted'));
        $found = [
            'new' => $lines()->where('line_type', '!=', 'weight_pool')->where('condition', 'new')->exists(),
            'used' => $lines()->where('line_type', '!=', 'weight_pool')->where('condition', 'used')->exists(),
            'weight' => $lines()->where('line_type', 'weight_pool')->exists(),
        ];

        return array_intersect_key(self::PURCHASE_TYPES, array_filter($found));
    }

    /**
     * @param  array{date_from?: ?string, date_to?: ?string, supplier_id?: ?int, purchase_type?: ?string, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $type = $filters['purchase_type'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $query = PurchaseInvoice::where('status', 'posted')->with(['customer', 'supplier', 'lines']);
        if (! empty($filters['date_from'])) {
            $query->whereDate('posted_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('posted_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['supplier_id'])) {
            $query->where('party_type', 'supplier')->where('supplier_id', $filters['supplier_id']);
        }
        if ($type === 'weight') {
            $query->whereHas('lines', fn ($q) => $q->where('line_type', 'weight_pool'));
        } elseif (in_array($type, ['new', 'used'], true)) {
            $query->whereHas('lines', fn ($q) => $q->where('line_type', '!=', 'weight_pool')->where('condition', $type));
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('invoice_no', 'like', "%{$search}%")
                ->orWhere('walk_in_name', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
        }

        $invoices = $query->orderBy('posted_at')->orderBy('id')->get();

        $returnsByInvoice = PurchaseReturn::where('status', 'posted')
            ->whereIn('purchase_invoice_id', $invoices->pluck('id'))
            ->with('lines.purchaseInvoiceLine', 'lines.jewelryItem')
            ->get()
            ->groupBy('purchase_invoice_id');

        $rows = $invoices->map(fn (PurchaseInvoice $invoice) => $this->row($invoice, $returnsByInvoice->get($invoice->id, collect())))->values();

        $sum = fn (string $key, int $precision = 2) => round((float) $rows->sum($key), $precision);
        $summary = [
            'invoices_count' => $rows->count(),
            'qty' => (int) $rows->sum('qty'),
            'weight_g' => $sum('weight_g', 3),
            'purchase_value' => $sum('purchase_value'),
            'vat' => $sum('vat'),
            'returned_value' => $sum('returned_value'),
            'returned_vat' => $sum('returned_vat'),
            'net_purchases' => $sum('net_purchases'),
            'net_vat' => $sum('net_vat'),
        ];

        return ['summary' => $summary, 'rows' => $rows];
    }

    private function row(PurchaseInvoice $invoice, Collection $returns): array
    {
        $lines = $invoice->lines;
        $purchaseValue = round((float) $invoice->subtotal, 2);
        $vat = round((float) $invoice->tax_amount, 2);

        $returnedValue = 0.0;
        $returnedVat = 0.0;
        foreach ($returns->flatMap->lines as $rl) {
            $original = $rl->purchaseInvoiceLine;
            if (! $original) {
                continue;
            }
            $lineAmount = $rl->line_type === 'weight_pool'
                ? ((float) $original->weight_g > 0 ? round((float) $original->cost * ((float) $rl->weight_g_returned / (float) $original->weight_g), 2) : 0.0)
                : (float) optional($rl->jewelryItem)->cost;

            [$net, $tax] = match ($invoice->tax_mode) {
                'vat_15' => [$lineAmount, round($lineAmount * 0.15, 2)],
                'vat_15_inclusive' => [round($lineAmount / 1.15, 2), round($lineAmount - round($lineAmount / 1.15, 2), 2)],
                default => [$lineAmount, 0.0],
            };
            $returnedValue += $net;
            $returnedVat += $tax;
        }
        $returnedValue = round($returnedValue, 2);
        $returnedVat = round($returnedVat, 2);

        $types = $lines->map(fn (PurchaseInvoiceLine $l) => $l->line_type === 'weight_pool' ? 'weight' : ($l->condition === 'used' ? 'used' : 'new'))
            ->unique()->map(fn ($t) => self::PURCHASE_TYPES[$t])->implode(' + ');

        $party = $invoice->party_type === 'customer' ? $invoice->customer : $invoice->supplier;

        return [
            'invoice_no' => $invoice->invoice_no,
            'date' => $invoice->posted_at?->format('Y/m/d') ?? $invoice->created_at->format('Y/m/d'),
            'party' => $invoice->partyName(),
            'tax_number' => (string) ($party?->tax_number ?: ''),
            'purchase_type' => $types ?: '—',
            'qty' => $lines->count(),
            'weight_g' => round((float) $lines->sum('weight_g'), 3),
            'purchase_value' => $purchaseValue,
            'vat' => $vat,
            'returned_value' => $returnedValue,
            'returned_vat' => $returnedVat,
            'net_purchases' => round($purchaseValue - $returnedValue, 2),
            'net_vat' => round($vat - $returnedVat, 2),
        ];
    }

    public function exportExcel(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('كشف ضريبة المشتريات');

        $rows = $data['rows']->all();
        $s = $data['summary'];
        $rows[] = array_merge(array_fill_keys(array_keys(self::COLUMNS), ''), [
            'invoice_no' => 'الإجمالي',
            'qty' => $s['qty'],
            'weight_g' => $s['weight_g'],
            'purchase_value' => $s['purchase_value'],
            'vat' => $s['vat'],
            'returned_value' => $s['returned_value'],
            'returned_vat' => $s['returned_vat'],
            'net_purchases' => $s['net_purchases'],
            'net_vat' => $s['net_vat'],
        ]);

        ReportExcelHelper::writeFilteredSheet($sheet, self::COLUMNS, $rows, null);

        return $spreadsheet;
    }
}
