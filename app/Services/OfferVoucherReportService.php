<?php

namespace App\Services;

use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\OfferVoucherLine;
use App\Models\SalesInvoiceLine;
use App\Support\ConsignmentProfitShare;
use App\Support\OfferItemSettlement;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class OfferVoucherReportService
{
    /**
     * @param  array{date_from?: ?string, date_to?: ?string, party_type?: ?string, payout_status?: ?string, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $partyType = in_array($filters['party_type'] ?? null, ['customer', 'supplier'], true) ? $filters['party_type'] : null;
        $payoutStatus = in_array($filters['payout_status'] ?? null, ['paid', 'partial', 'unpaid'], true) ? $filters['payout_status'] : null;
        $search = trim((string) ($filters['search'] ?? ''));

        $query = OfferVoucher::query()->with('customer', 'supplier')->withCount('lines');
        if ($dateFrom) {
            $query->whereDate('voucher_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('voucher_date', '<=', $dateTo);
        }
        if ($partyType) {
            $query->where('party_type', $partyType);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('voucher_no', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")));
        }

        $vouchers = $query->orderBy('voucher_date')->orderBy('id')->get();
        $voucherIds = $vouchers->pluck('id');

        $lines = OfferVoucherLine::whereIn('offer_voucher_id', $voucherIds)
            ->with(
                'offerVoucher.customer', 'offerVoucher.supplier',
                'jewelryItem.category', 'jewelryItem.variantValues.definition',
                'jewelryItem.offerVoucherLine.offerVoucher',
                'jewelryItem.customerPayoutLines.allocations.payment',
            )
            ->get();

        $itemsIssuedCount = $lines->count();
        $itemsIssuedValue = round((float) $lines->sum('cost'), 2);

        $soldLines = $lines->filter(fn ($l) => $l->jewelryItem?->status === 'sold');
        $soldItemIds = $soldLines->pluck('jewelryItem.id')->filter();
        $saleInfoByItem = SalesInvoiceLine::whereIn('jewelry_item_id', $soldItemIds)
            ->whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted'))
            ->with('salesInvoice')
            ->orderByDesc('id')
            ->get()
            ->unique('jewelry_item_id')
            ->keyBy('jewelry_item_id');

        $settlements = $lines->pluck('jewelryItem')->filter()->unique('id')->mapWithKeys(function (JewelryItem $item) use ($saleInfoByItem) {
            if ($item->payout_status === null) {
                return [$item->id => [
                    'total_due' => 0.0,
                    'paid' => 0.0,
                    'remaining' => 0.0,
                    'status' => null,
                    'status_label' => '—',
                ]];
            }

            $saleLine = $saleInfoByItem->get($item->id);
            $share = 0.0;
            if ($item->status === 'sold' && $saleLine) {
                $share = ConsignmentProfitShare::calculate(
                    $item,
                    ConsignmentProfitShare::netSaleAmount($saleLine, $saleLine->salesInvoice->tax_mode),
                )['share'];
            }

            $upfrontPaid = $item->offerVoucherLine?->offerVoucher?->payment_timing === 'immediate'
                ? (float) $item->cost
                : 0.0;
            $installmentPaid = (float) $item->customerPayoutLines
                ->flatMap->allocations
                ->filter(fn ($allocation) => $allocation->payment?->status === 'posted')
                ->sum('amount');

            return [$item->id => OfferItemSettlement::calculate(
                (float) $item->cost,
                $share,
                $upfrontPaid,
                $installmentPaid,
            )];
        });

        $paidLines = $lines->filter(fn ($line) => ($settlements->get($line->jewelry_item_id)['status'] ?? null) === 'paid');
        $partialLines = $lines->filter(fn ($line) => ($settlements->get($line->jewelry_item_id)['status'] ?? null) === 'partial');
        $payableLines = $soldLines->filter(fn ($line) => ($settlements->get($line->jewelry_item_id)['remaining'] ?? 0) > 0.009);

        $agingBuckets = ['≤7 أيام' => 0, '8-30 يوم' => 0, '31-60 يوم' => 0, 'أكثر من 60 يوم' => 0];
        $unpaidItems = $payableLines->map(function (OfferVoucherLine $line) use (&$agingBuckets, $saleInfoByItem, $settlements) {
            $item = $line->jewelryItem;
            $settlement = $settlements->get($item->id);
            $saleLine = $saleInfoByItem->get($item->id);
            $soldAt = $saleLine?->salesInvoice?->posted_at;
            $days = $soldAt ? (int) Carbon::parse($soldAt)->diffInDays(now()) : null;
            $bucket = match (true) {
                $days === null => 'غير معروف',
                $days <= 7 => '≤7 أيام',
                $days <= 30 => '8-30 يوم',
                $days <= 60 => '31-60 يوم',
                default => 'أكثر من 60 يوم',
            };
            if ($days !== null) {
                $agingBuckets[$bucket]++;
            }

            return [
                'voucher_no' => $line->offerVoucher->voucher_no,
                'party' => $line->offerVoucher->partyName(),
                'item_code' => $item->item_code,
                'item_name' => $item->name ?: optional($item->category)->name,
                'cost' => $settlement['total_due'],
                'total_due' => $settlement['total_due'],
                'paid_amount' => $settlement['paid'],
                'remaining_amount' => $settlement['remaining'],
                'payout_status_label' => $settlement['status_label'],
                'sale_invoice_no' => $saleLine?->salesInvoice?->invoice_no,
                'sold_at' => $soldAt ? Carbon::parse($soldAt)->format('Y/m/d') : null,
                'days_open' => $days,
                'aging_bucket' => $bucket,
            ];
        })->sortByDesc('days_open')->values();

        $partiesOpen = $payableLines->groupBy(fn ($l) => $l->offerVoucher->party_type.'-'.($l->offerVoucher->party_type === 'customer' ? $l->offerVoucher->customer_id : $l->offerVoucher->supplier_id))
            ->map(function ($group) use ($settlements) {
                $voucher = $group->first()->offerVoucher;

                return [
                    'party' => $voucher->partyName(),
                    'party_type' => $voucher->party_type === 'customer' ? 'عميل' : 'مورد',
                    'count' => $group->count(),
                    'paid' => round((float) $group->sum(fn ($line) => $settlements->get($line->jewelry_item_id)['paid']), 2),
                    'value' => round((float) $group->sum(fn ($line) => $settlements->get($line->jewelry_item_id)['remaining']), 2),
                ];
            })
            ->sortByDesc('value')
            ->values();

        $itemsTable = $lines
            ->filter(fn ($line) => ! $payoutStatus || ($settlements->get($line->jewelry_item_id)['status'] ?? null) === $payoutStatus)
            ->map(function (OfferVoucherLine $line) use ($saleInfoByItem, $settlements) {
                $item = $line->jewelryItem;
                $settlement = $item ? $settlements->get($item->id) : null;
                $saleLine = $item ? $saleInfoByItem->get($item->id) : null;
                $isPayable = $item && $item->status === 'sold' && ($settlement['remaining'] ?? 0) > 0.009;
                $soldAt = $saleLine?->salesInvoice?->posted_at;
                $daysOpen = $isPayable && $soldAt ? (int) Carbon::parse($soldAt)->diffInDays(now()) : null;

                return [
                    'item_code' => $item->item_code ?? '—',
                    'item_name' => $item->name ?? $line->name,
                    'party' => $line->offerVoucher->partyName(),
                    'party_type' => $line->offerVoucher->party_type,
                    'party_id' => $line->offerVoucher->party_type === 'customer' ? $line->offerVoucher->customer_id : $line->offerVoucher->supplier_id,
                    'voucher_no' => $line->offerVoucher->voucher_no,
                    'cost' => (float) $line->cost,
                    'total_due' => $settlement['total_due'] ?? 0,
                    'paid_amount' => $settlement['paid'] ?? 0,
                    'remaining_amount' => $settlement['remaining'] ?? 0,
                    'item_status' => $item ? (JewelryItem::STATUS_LABELS[$item->status] ?? $item->status) : '—',
                    'payout_status_label' => $settlement['status_label'] ?? '—',
                    'sale_invoice_no' => $saleLine?->salesInvoice?->invoice_no ?? '—',
                    'days_open' => $daysOpen,
                    'variants' => $item ? $item->variantsSummary() : '—',
                ];
            })
            ->values();

        $dailyMovement = $vouchers->groupBy(fn ($v) => $v->voucher_date->format('Y-m-d'))
            ->map(fn ($group, $date) => ['date' => $date, 'issued_count' => $group->count(), 'issued_value' => round((float) $group->sum('subtotal'), 2)])
            ->sortKeys()
            ->values();

        return [
            'summary' => [
                'issued_count' => $vouchers->count(),
                'items_issued_count' => $itemsIssuedCount,
                'items_issued_value' => $itemsIssuedValue,
                'items_sold_count' => $soldLines->count(),
                'items_sold_value' => round((float) $soldLines->sum(fn ($l) => (float) $l->jewelryItem->cost), 2),
                'items_paid_count' => $paidLines->count(),
                'items_partial_count' => $partialLines->count(),
                'items_due_value' => round((float) $soldLines->sum(fn ($line) => $settlements->get($line->jewelry_item_id)['total_due'] ?? 0), 2),
                'items_paid_value' => round((float) $soldLines->sum(fn ($line) => $settlements->get($line->jewelry_item_id)['paid'] ?? 0), 2),
                'payable_count' => $payableLines->count(),
                'payable_value' => round((float) $payableLines->sum(fn ($line) => $settlements->get($line->jewelry_item_id)['remaining'] ?? 0), 2),
                'parties_with_open' => $partiesOpen->count(),
            ],
            'aging_buckets' => $agingBuckets,
            'unpaid_items' => $unpaidItems,
            'parties_open' => $partiesOpen,
            'vouchers' => $vouchers,
            'items' => $itemsTable,
            'daily_movement' => $dailyMovement,
        ];
    }

    public const VOUCHER_PAYMENT_TIMING_LABELS = ['immediate' => 'فوري', 'deferred' => 'آجل'];

    public const VOUCHER_STATUS_LABELS = ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'];

    public const UNPAID_ITEMS_COLUMNS = [
        'voucher_no' => 'رقم السند',
        'party' => 'الطرف',
        'item_code' => 'كود القطعة',
        'item_name' => 'اسم القطعة',
        'cost' => 'القيمة المستحقة',
        'paid_amount' => 'المدفوع',
        'remaining_amount' => 'المتبقي',
        'payout_status_label' => 'حالة السداد',
        'sale_invoice_no' => 'رقم فاتورة البيع',
        'sold_at' => 'تاريخ البيع',
        'days_open' => 'أيام الاستحقاق',
        'aging_bucket' => 'الفئة العمرية',
    ];

    public const ITEMS_COLUMNS = [
        'item_code' => 'كود القطعة',
        'item_name' => 'اسم القطعة',
        'party' => 'الطرف',
        'voucher_no' => 'رقم السند',
        'cost' => 'التكلفة',
        'total_due' => 'إجمالي الاستحقاق',
        'paid_amount' => 'المدفوع',
        'remaining_amount' => 'المتبقي',
        'item_status' => 'حالة القطعة',
        'payout_status_label' => 'حالة السداد',
        'sale_invoice_no' => 'فاتورة البيع',
        'days_open' => 'أيام الاستحقاق',
    ];

    /**
     * @param  ?array<int, string>  $sections  أقسام: overview, unpaid_items, items, vouchers, parties
     * @param  ?array<int, string>  $columns  أعمدة ورقة "القطع المستحقة" أو "كل القطع" حسب القسم
     */
    public function exportExcel(array $data, ?array $sections = null, ?array $columns = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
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
                ['عدد القطع المباعة', $summary['items_sold_count']],
                ['قيمة القطع المباعة', $summary['items_sold_value']],
                ['عدد القطع المسدّدة', $summary['items_paid_count']],
                ['عدد القطع المسدّدة جزئيًا', $summary['items_partial_count']],
                ['إجمالي استحقاقات القطع المباعة', $summary['items_due_value']],
                ['قيمة القطع المسدّدة', $summary['items_paid_value']],
                ['عدد القطع المستحقة (مباعة وغير مسدّدة)', $summary['payable_count']],
                ['قيمة القطع المستحقة', $summary['payable_value']],
                ['عدد الأطراف بأرصدة مفتوحة', $summary['parties_with_open']],
            ]);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'unpaid_items')) {
            $unpaidSheet = $spreadsheet->createSheet();
            $unpaidSheet->setRightToLeft(true);
            $unpaidSheet->setTitle('القطع المستحقة');
            ReportExcelHelper::writeFilteredSheet($unpaidSheet, self::UNPAID_ITEMS_COLUMNS, $data['unpaid_items'], $columns);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'items')) {
            $itemsSheet = $spreadsheet->createSheet();
            $itemsSheet->setRightToLeft(true);
            $itemsSheet->setTitle('كل القطع');
            ReportExcelHelper::writeFilteredSheet($itemsSheet, self::ITEMS_COLUMNS, $data['items'], $columns);
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'vouchers')) {
            $vouchersSheet = $spreadsheet->createSheet();
            $vouchersSheet->setRightToLeft(true);
            $vouchersSheet->setTitle('سندات العرض');
            ReportExcelHelper::writeSheet($vouchersSheet, ['رقم السند', 'الطرف', 'التاريخ', 'التوقيت', 'عدد القطع', 'الإجمالي', 'الحالة'],
                $data['vouchers']->map(fn ($v) => [
                    $v->voucher_no,
                    $v->partyName(),
                    $v->voucher_date->format('Y-m-d'),
                    self::VOUCHER_PAYMENT_TIMING_LABELS[$v->payment_timing] ?? $v->payment_timing,
                    $v->lines_count,
                    (float) $v->subtotal,
                    self::VOUCHER_STATUS_LABELS[$v->status] ?? $v->status,
                ])->all());
        }

        if (ReportExcelHelper::sectionEnabled($sections, 'parties')) {
            $partiesSheet = $spreadsheet->createSheet();
            $partiesSheet->setRightToLeft(true);
            $partiesSheet->setTitle('أرصدة الأطراف المفتوحة');
            ReportExcelHelper::writeSheet($partiesSheet, ['الطرف', 'النوع', 'عدد القطع', 'المدفوع', 'المتبقي'],
                $data['parties_open']->map(fn ($p) => [$p['party'], $p['party_type'], $p['count'], $p['paid'], $p['value']])->all());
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
