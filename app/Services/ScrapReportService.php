<?php

namespace App\Services;

use App\Models\PurchaseVoucher;
use App\Models\PurchaseVoucherItem;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * تقرير الكسر (وحدة «تقرير الكسر» — «وزن بدون مخزون»): الذهب المستعمل المشترى من العملاء عبر سندات الشراء،
 * صنفًا بصنف: البائع وهويته والعيار والوزن والمبلغ وسعر الجرام، مع إجمالي كل عيار والوزن المكافئ لعيار 24.
 * قراءة فقط: سندات الشراء في هذا النوع توثيق بلا قيد.
 */
class ScrapReportService
{
    public const COLUMNS = [
        'voucher_no' => 'رقم السند',
        'date' => 'التاريخ',
        'party' => 'البائع',
        'id_number' => 'رقم الهوية',
        'item' => 'الصنف',
        'karat' => 'العيار',
        'weight_g' => 'الوزن (جم)',
        'pure_g' => 'مكافئ عيار 24 (جم)',
        'amount' => 'المبلغ',
        'price_per_g' => 'سعر الجرام',
    ];

    /**
     * @param  array{date_from?: ?string, date_to?: ?string, karat?: ?int, search?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $query = PurchaseVoucherItem::query()
            ->whereHas('voucher', function ($q) use ($filters, $search) {
                if (! empty($filters['date_from'])) {
                    $q->whereDate('voucher_date', '>=', $filters['date_from']);
                }
                if (! empty($filters['date_to'])) {
                    $q->whereDate('voucher_date', '<=', $filters['date_to']);
                }
                if ($search !== '') {
                    $q->where(fn ($w) => $w->where('voucher_no', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_id_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
                }
            })
            ->with(['voucher.customer', 'voucher.supplier', 'category']);
        if (! empty($filters['karat'])) {
            $query->where('karat', (int) $filters['karat']);
        }

        $rows = $query->get()
            ->sortBy(fn (PurchaseVoucherItem $i) => $i->voucher->voucher_date->format('Y-m-d').'|'.str_pad((string) $i->purchase_voucher_id, 10, '0', STR_PAD_LEFT).'|'.$i->sort_order)
            ->map(fn (PurchaseVoucherItem $i) => $this->row($i))
            ->values();

        return ['rows' => $rows, 'summary' => $this->summary($rows)];
    }

    /** @return array<int, int> العيارات الموجودة فعليًا (لفلتر العيار) */
    public function karats(): array
    {
        return PurchaseVoucherItem::query()->whereHas('voucher')->whereNotNull('karat')
            ->distinct()->orderByDesc('karat')->pluck('karat')->map(fn ($k) => (int) $k)->filter()->values()->all();
    }

    private function row(PurchaseVoucherItem $item): array
    {
        $voucher = $item->voucher;
        $weight = round((float) $item->weight_g, 3);
        $karat = (int) $item->karat;
        $amount = round((float) $item->cost, 2);

        return [
            'voucher_no' => $voucher->voucher_no,
            'date' => $voucher->voucher_date->format('Y/m/d'),
            'party' => (string) ($voucher->customer_name ?: $voucher->customer?->name ?: $voucher->supplier?->name ?: '—'),
            'id_number' => (string) ($voucher->customer_id_number ?: ''),
            'item' => (string) ($item->name ?: $item->category?->name ?: '—'),
            'karat' => $karat ?: null,
            'weight_g' => $weight,
            'pure_g' => $karat ? round($weight * $karat / 24, 3) : 0.0,
            'amount' => $amount,
            'price_per_g' => $weight > 0 ? round($amount / $weight, 2) : 0.0,
        ];
    }

    private function summary(Collection $rows): array
    {
        $weight = round((float) $rows->sum('weight_g'), 3);
        $amount = round((float) $rows->sum('amount'), 2);
        $byKarat = $rows->groupBy(fn ($r) => (int) $r['karat'])->map(function (Collection $g) {
            $w = round((float) $g->sum('weight_g'), 3);
            $a = round((float) $g->sum('amount'), 2);

            return ['weight_g' => $w, 'amount' => $a, 'price_per_g' => $w > 0 ? round($a / $w, 2) : 0.0];
        })->sortKeysDesc()->all();

        return [
            'vouchers_count' => $rows->pluck('voucher_no')->unique()->count(),
            'items_count' => $rows->count(),
            'weight_g' => $weight,
            'pure_g' => round((float) $rows->sum('pure_g'), 3),
            'amount' => $amount,
            'price_per_g' => $weight > 0 ? round($amount / $weight, 2) : 0.0,
            'by_karat' => $byKarat,
        ];
    }

    public function exportExcel(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('تقرير الكسر');

        $s = $data['summary'];
        $rows = $data['rows']->all();
        $rows[] = array_merge(array_fill_keys(array_keys(self::COLUMNS), ''), [
            'voucher_no' => 'الإجمالي ('.$s['vouchers_count'].' سند)',
            'weight_g' => $s['weight_g'], 'pure_g' => $s['pure_g'], 'amount' => $s['amount'], 'price_per_g' => $s['price_per_g'],
        ]);
        ReportExcelHelper::writeFilteredSheet($sheet, self::COLUMNS, $rows, null);

        return $spreadsheet;
    }
}
