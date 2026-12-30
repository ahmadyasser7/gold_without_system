<?php

namespace App\Services;

use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * تقارير المبيعات (وحدة «تقارير المبيعات»): ثلاثة تبويبات من فواتير البيع المرحّلة لمساحة العمل الحالية.
 *
 * - الصفرية: ذهب بالوزن عيار 24 فأعلى — نفس قاعدة النظام عند الحساب (السطر بلا ضريبة) وعند إرسال زاتكا (فئة Z، معادن مؤهلة).
 * - المشغول: كل ما عدا ذلك (عيار 22/21/18 بالوزن، والقطع المفردة) — خاضع للنسبة الأساسية.
 *   الفاتورة المختلطة تظهر في التبويبين، كلٌّ بأسطره فقط. أعمدة المرتجع تخصم مرتجعات الفاتورة المرحّلة لنفس الأسطر.
 * - طرق الدفع: الفاتورة كاملة موزّعة على نقدًا/شبكة/تحويل (الدفع المقسّم بمبلغ كل طريقة) والعربون والآجل.
 */
class GoldSalesReportService
{
    public const TABS = [
        'zero' => 'مبيعات الصفرية',
        'worked' => 'مبيعات المشغول',
        'payments' => 'نقد وشبكة وتحويل',
    ];

    public const CLASS_COLUMNS = [
        'invoice_no' => 'رقم الفاتورة',
        'date' => 'التاريخ',
        'party' => 'العميل',
        'karats' => 'العيار',
        'weight_g' => 'الوزن (جم)',
        'sales_value' => 'قيمة المبيعات',
        'vat' => 'الضريبة',
        'total' => 'الإجمالي',
        'returned_value' => 'قيمة المرتجع',
        'returned_vat' => 'ضريبة المرتجع',
        'net_sales' => 'صافي المبيعات',
        'net_vat' => 'صافي الضريبة',
    ];

    public const PAYMENT_COLUMNS = [
        'invoice_no' => 'رقم الفاتورة',
        'date' => 'التاريخ',
        'party' => 'العميل',
        'method' => 'طريقة الدفع',
        'total' => 'إجمالي الفاتورة',
        'deposit' => 'العربون',
        'cash' => 'نقدًا',
        'card' => 'شبكة',
        'transfer' => 'تحويل بنكي',
        'credit' => 'آجل',
    ];

    public const METHOD_LABELS = ['cash' => 'نقدًا', 'card' => 'شبكة', 'transfer' => 'تحويل بنكي'];

    /** سطر «صفري»: ذهب بالوزن عيار 24 فأعلى (يطابق lineTaxMode في فاتورة البيع وisQualifyingMetal في زاتكا). */
    public static function isZeroRated(SalesInvoiceLine $line): bool
    {
        return $line->line_type === 'weight_pool' && (int) ($line->category?->karat ?? 0) >= 24;
    }

    /**
     * @param  array{date_from?: ?string, date_to?: ?string, customer_id?: ?int, search?: ?string}  $filters
     * @return array{zero: array, worked: array, payments: array}
     */
    public function build(array $filters): array
    {
        $invoices = $this->invoices($filters);

        $returns = SalesReturn::where('status', 'posted')
            ->whereIn('sales_invoice_id', $invoices->pluck('id'))
            ->with('lines.salesInvoiceLine.category')
            ->get()
            ->groupBy('sales_invoice_id');

        $zero = collect();
        $worked = collect();
        foreach ($invoices as $invoice) {
            $invoiceReturns = $returns->get($invoice->id, collect());
            foreach (['zero' => true, 'worked' => false] as $class => $isZero) {
                $lines = $invoice->lines->filter(fn (SalesInvoiceLine $l) => self::isZeroRated($l) === $isZero);
                if ($lines->isEmpty()) {
                    continue;
                }
                $row = $this->classRow($invoice, $lines, $invoiceReturns);
                $class === 'zero' ? $zero->push($row) : $worked->push($row);
            }
        }

        $payments = $invoices->map(fn (SalesInvoice $i) => $this->paymentRow($i))->values();

        return [
            'zero' => ['rows' => $zero->values(), 'summary' => $this->classSummary($zero)],
            'worked' => ['rows' => $worked->values(), 'summary' => $this->classSummary($worked)],
            'payments' => ['rows' => $payments, 'summary' => $this->paymentSummary($payments)],
        ];
    }

    private function invoices(array $filters): Collection
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $query = SalesInvoice::where('status', 'posted')->with(['customer', 'lines.category', 'lines.jewelryItem']);
        if (! empty($filters['date_from'])) {
            $query->whereDate('posted_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('posted_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('invoice_no', 'like', "%{$search}%")
                ->orWhere('walk_in_name', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
        }

        return $query->orderBy('posted_at')->orderBy('id')->get();
    }

    private function classRow(SalesInvoice $invoice, Collection $lines, Collection $returns): array
    {
        $mode = (string) $invoice->tax_mode;
        $lineIds = $lines->pluck('id')->all();

        $value = round((float) $lines->sum(fn (SalesInvoiceLine $l) => $l->netAmount($mode)), 2);
        $vat = round((float) $lines->sum('line_tax'), 2);

        $returnedValue = 0.0;
        $returnedVat = 0.0;
        foreach ($returns->flatMap->lines as $rl) {
            /** @var SalesReturnLine $rl */
            if (! in_array($rl->sales_invoice_line_id, $lineIds, true)) {
                continue;
            }
            $a = $rl->amounts($mode);
            $returnedValue += $a['subtotal'];
            $returnedVat += $a['tax'];
        }
        $returnedValue = round($returnedValue, 2);
        $returnedVat = round($returnedVat, 2);

        $karats = $lines->map(fn (SalesInvoiceLine $l) => (int) ($l->line_type === 'weight_pool' ? $l->category?->karat : $l->jewelryItem?->karat))
            ->filter()->unique()->sortDesc()->implode(' / ');

        return [
            'invoice_no' => $invoice->invoice_no,
            'date' => ($invoice->posted_at ?? $invoice->created_at)->format('Y/m/d'),
            'party' => $invoice->partyName(),
            'karats' => $karats ?: '—',
            'weight_g' => round((float) $lines->sum(fn (SalesInvoiceLine $l) => $this->lineWeight($l)), 3),
            'sales_value' => $value,
            'vat' => $vat,
            'total' => round($value + $vat, 2),
            'returned_value' => $returnedValue,
            'returned_vat' => $returnedVat,
            'net_sales' => round($value - $returnedValue, 2),
            'net_vat' => round($vat - $returnedVat, 2),
            'by_karat' => $lines->groupBy(fn (SalesInvoiceLine $l) => (int) ($l->line_type === 'weight_pool' ? $l->category?->karat : $l->jewelryItem?->karat))
                ->map(fn (Collection $g) => ['weight_g' => (float) $g->sum(fn ($l) => $this->lineWeight($l)), 'value' => (float) $g->sum(fn ($l) => $l->netAmount($mode))])->all(),
        ];
    }

    private function lineWeight(SalesInvoiceLine $line): float
    {
        return $line->line_type === 'weight_pool'
            ? (float) $line->weight_g
            : (float) ($line->weight_g ?: $line->jewelryItem?->weight_g ?: 0);
    }

    private function classSummary(Collection $rows): array
    {
        $sum = fn (string $key, int $precision = 2) => round((float) $rows->sum($key), $precision);
        $byKarat = [];
        foreach ($rows as $row) {
            foreach ($row['by_karat'] as $karat => $v) {
                $byKarat[$karat] ??= ['weight_g' => 0.0, 'value' => 0.0];
                $byKarat[$karat]['weight_g'] += $v['weight_g'];
                $byKarat[$karat]['value'] += $v['value'];
            }
        }
        krsort($byKarat);

        return [
            'invoices_count' => $rows->count(),
            'weight_g' => $sum('weight_g', 3),
            'sales_value' => $sum('sales_value'),
            'vat' => $sum('vat'),
            'total' => $sum('total'),
            'returned_value' => $sum('returned_value'),
            'returned_vat' => $sum('returned_vat'),
            'net_sales' => $sum('net_sales'),
            'net_vat' => $sum('net_vat'),
            'by_karat' => array_map(fn ($v) => ['weight_g' => round($v['weight_g'], 3), 'value' => round($v['value'], 2)], $byKarat),
        ];
    }

    /** توزيع الفاتورة على طرق الدفع: الدفع المقسّم بمبلغ كل طريقة، وإلا كامل المستحق للطريقة المختارة، وبلا طريقة = آجل. */
    private function paymentRow(SalesInvoice $invoice): array
    {
        $total = round((float) $invoice->total, 2);
        $deposit = round((float) $invoice->deposit_applied, 2);
        $due = round($total - $deposit, 2);
        $parts = ['cash' => 0.0, 'card' => 0.0, 'transfer' => 0.0];

        foreach ((array) ($invoice->payment_allocations ?? []) as $allocation) {
            $method = (string) ($allocation['method'] ?? '');
            if (isset($parts[$method])) {
                $parts[$method] += (float) ($allocation['amount'] ?? 0);
            }
        }
        $allocated = array_sum($parts) >= 0.005;
        if (! $allocated && isset($parts[(string) $invoice->payment_method])) {
            $parts[(string) $invoice->payment_method] = $due;
        }
        $parts = array_map(fn ($v) => round($v, 2), $parts);
        $credit = round(max(0, $due - array_sum($parts)), 2);

        $used = array_keys(array_filter($parts, fn ($v) => $v >= 0.005));
        $method = match (true) {
            count($used) > 1 => 'مختلط',
            count($used) === 1 => self::METHOD_LABELS[$used[0]].($credit >= 0.005 ? ' + آجل' : ''),
            $credit >= 0.005 => 'آجل',
            $deposit >= 0.005 => 'عربون',
            default => '—',
        };

        return [
            'invoice_no' => $invoice->invoice_no,
            'date' => ($invoice->posted_at ?? $invoice->created_at)->format('Y/m/d'),
            'party' => $invoice->partyName(),
            'method' => $method,
            'total' => $total,
            'deposit' => $deposit,
            'cash' => $parts['cash'],
            'card' => $parts['card'],
            'transfer' => $parts['transfer'],
            'credit' => $credit,
        ];
    }

    private function paymentSummary(Collection $rows): array
    {
        $sum = fn (string $key) => round((float) $rows->sum($key), 2);

        return [
            'invoices_count' => $rows->count(),
            'total' => $sum('total'),
            'deposit' => $sum('deposit'),
            'cash' => $sum('cash'),
            'card' => $sum('card'),
            'transfer' => $sum('transfer'),
            'credit' => $sum('credit'),
        ];
    }

    public function exportExcel(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        foreach (self::TABS as $tab => $title) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setRightToLeft(true);
            $sheet->setTitle($title);
            $columns = $tab === 'payments' ? self::PAYMENT_COLUMNS : self::CLASS_COLUMNS;
            $rows = $data[$tab]['rows']->map(fn ($r) => array_intersect_key($r, $columns))->all();
            $s = $data[$tab]['summary'];
            $rows[] = array_merge(array_fill_keys(array_keys($columns), ''), array_intersect_key($s, $columns), ['invoice_no' => 'الإجمالي ('.$s['invoices_count'].')']);
            ReportExcelHelper::writeFilteredSheet($sheet, $columns, $rows, null);
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
