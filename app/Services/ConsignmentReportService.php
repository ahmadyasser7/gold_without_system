<?php

namespace App\Services;

use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\QuotationReturnLine;
use App\Models\SalesInvoice;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ConsignmentReportService
{
    private const OPEN_STATUSES = ['draft', 'sent', 'approved'];

    /**
     * @param  array{date_from?: ?string, date_to?: ?string, customer_id?: ?int, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $customerId = $filters['customer_id'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Quotation::query()->with('customer')->withCount('lines');
        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('quotation_no', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
        }

        $quotations = $query->orderBy('created_at')->orderBy('id')->get();
        $quotationIds = $quotations->pluck('id');

        $issuedCount = $quotations->count();
        $itemsIssuedCount = (int) QuotationLine::whereIn('quotation_id', $quotationIds)->count();
        $itemsIssuedValue = (float) QuotationLine::whereIn('quotation_id', $quotationIds)->sum('line_total');

        $returnLines = QuotationReturnLine::whereHas('quotationReturn', fn ($q) => $q->whereIn('quotation_id', $quotationIds))
            ->with('quotationLine', 'quotationReturn.customer', 'jewelryItem')
            ->get();
        $itemsReturnedCount = $returnLines->count();
        $itemsReturnedValue = round((float) $returnLines->sum(fn ($rl) => (float) optional($rl->quotationLine)->line_total), 2);

        $convertedQuotationIds = $quotations->where('status', 'converted')->pluck('id');
        $soldInvoices = SalesInvoice::where('source_type', 'quotation')->whereIn('source_id', $convertedQuotationIds)->where('status', 'posted')->get();
        $itemsSoldValue = round((float) $soldInvoices->sum('total'), 2);
        $itemsSoldCount = (int) $soldInvoices->sum(fn ($inv) => $inv->lines()->count());

        $openQuotationIds = $quotations->whereIn('status', self::OPEN_STATUSES)->pluck('id');
        $openLines = QuotationLine::whereIn('quotation_id', $openQuotationIds)
            ->whereNull('released_at')
            ->with('quotation.customer', 'jewelryItem.category', 'jewelryItem.variantValues.definition')
            ->get();

        $agingBuckets = ['≤7 أيام' => 0, '8-30 يوم' => 0, '31-60 يوم' => 0, 'أكثر من 60 يوم' => 0];
        $openItems = $openLines->map(function ($line) use (&$agingBuckets) {
            $days = (int) Carbon::parse($line->quotation->created_at)->diffInDays(now());
            $bucket = match (true) {
                $days <= 7 => '≤7 أيام',
                $days <= 30 => '8-30 يوم',
                $days <= 60 => '31-60 يوم',
                default => 'أكثر من 60 يوم',
            };
            $agingBuckets[$bucket]++;

            return [
                'quotation_no' => $line->quotation->quotation_no,
                'customer' => $line->quotation->customer->name,
                'item_code' => $line->jewelryItem->item_code,
                'item_name' => $line->jewelryItem->name ?: optional($line->jewelryItem->category)->name,
                'unit_price' => (float) $line->line_total,
                'days_open' => $days,
                'aging_bucket' => $bucket,
                'issued_at' => Carbon::parse($line->quotation->created_at)->format('Y/m/d'),
                'variants' => $line->jewelryItem->variantsSummary(),
            ];
        })->sortByDesc('days_open')->values();

        $openCount = $openItems->count();
        $openValue = round((float) $openLines->sum('line_total'), 2);

        $customersOpen = $openLines->groupBy(fn ($l) => $l->quotation->customer_id)
            ->map(function ($lines) {
                $customer = $lines->first()->quotation->customer;

                return ['customer' => $customer->name, 'count' => $lines->count(), 'value' => round((float) $lines->sum('line_total'), 2)];
            })
            ->sortByDesc('value')
            ->values();

        $dailyMovement = $quotations->groupBy(fn ($q) => $q->created_at->format('Y-m-d'))
            ->map(fn ($group, $date) => ['date' => $date, 'issued_count' => $group->count(), 'issued_value' => round((float) $group->sum('total'), 2)])
            ->sortKeys()
            ->values();

        $statusBreakdown = $quotations->groupBy('status')
            ->map(fn ($group, $status) => [
                'label' => self::QUOTATION_STATUS_LABELS[$status] ?? $status,
                'count' => $group->count(),
                'value' => round((float) $group->sum('total'), 2),
            ])
            ->values();

        return [
            'summary' => [
                'issued_count' => $issuedCount,
                'items_issued_count' => $itemsIssuedCount,
                'items_issued_value' => round($itemsIssuedValue, 2),
                'items_returned_count' => $itemsReturnedCount,
                'items_returned_value' => $itemsReturnedValue,
                'items_sold_count' => $itemsSoldCount,
                'items_sold_value' => $itemsSoldValue,
                'open_count' => $openCount,
                'open_value' => $openValue,
                'customers_with_open' => $customersOpen->count(),
            ],
            'aging_buckets' => $agingBuckets,
            'status_breakdown' => $statusBreakdown,
            'open_items' => $openItems,
            'customers_open' => $customersOpen,
            'quotations' => $quotations,
            'return_lines' => $returnLines,
            'daily_movement' => $dailyMovement,
        ];
    }

    public const QUOTATION_STATUS_LABELS = [
        'draft' => 'مسودة', 'sent' => 'مُرسل', 'approved' => 'موافَق عليه',
        'expired' => 'منتهي', 'converted' => 'مُحوَّل لفاتورة', 'canceled' => 'ملغى',
    ];

    public const OPEN_ITEMS_COLUMNS = [
        'quotation_no' => 'رقم السند',
        'customer' => 'العميل',
        'item_code' => 'كود القطعة',
        'item_name' => 'اسم القطعة',
        'unit_price' => 'القيمة',
        'issued_at' => 'تاريخ الإصدار',
        'days_open' => 'أيام الحجز',
        'aging_bucket' => 'الفئة العمرية',
    ];

    /**
     * @param  ?array<int, string>  $sections  أقسام: overview, open_items, quotations, customers
     * @param  ?array<int, string>  $columns  أعمدة ورقة "القطع المحجوزة" فقط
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
                ['عدد السندات الصادرة', $summary['issued_count']],
                ['عدد القطع الصادرة', $summary['items_issued_count']],
                ['قيمة القطع الصادرة', $summary['items_issued_value']],
                ['عدد القطع المُرجعة', $summary['items_returned_count']],
                ['قيمة القطع المُرجعة', $summary['items_returned_value']],
                ['عدد القطع المُحوّلة لبيع', $summary['items_sold_count']],
                ['قيمة القطع المُحوّلة لبيع', $summary['items_sold_value']],
                ['عدد القطع المحجوزة حاليًا', $summary['open_count']],
                ['قيمة القطع المحجوزة حاليًا', $summary['open_value']],
                ['عدد العملاء بأرصدة مفتوحة', $summary['customers_with_open']],
            ]);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'open_items')) {
            $openSheet = $spreadsheet->createSheet();
            $openSheet->setRightToLeft(true);
            $openSheet->setTitle('القطع المحجوزة');
            ReportExcelHelper::writeFilteredSheet($openSheet, self::OPEN_ITEMS_COLUMNS, $data['open_items'], $columns);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'quotations')) {
            $quotationsSheet = $spreadsheet->createSheet();
            $quotationsSheet->setRightToLeft(true);
            $quotationsSheet->setTitle('سندات الأمانة');
            ReportExcelHelper::writeSheet($quotationsSheet, ['رقم السند', 'العميل', 'التاريخ', 'عدد القطع', 'الإجمالي', 'الحالة'],
                $data['quotations']->map(fn ($q) => [$q->quotation_no, $q->customer->name, $q->created_at->format('Y-m-d'), $q->lines_count, (float) $q->total, self::QUOTATION_STATUS_LABELS[$q->status] ?? $q->status])->all());
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'customers')) {
            $customersSheet = $spreadsheet->createSheet();
            $customersSheet->setRightToLeft(true);
            $customersSheet->setTitle('أرصدة العملاء المفتوحة');
            ReportExcelHelper::writeSheet($customersSheet, ['العميل', 'عدد القطع', 'القيمة'],
                $data['customers_open']->map(fn ($c) => [$c['customer'], $c['count'], $c['value']])->all());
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
