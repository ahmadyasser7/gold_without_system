<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntryLine;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * تقرير ضريبة القيمة المضافة — يُبنى مباشرة من القيود المحاسبية المُرحّلة على حسابي ضريبة
 * المبيعات (مخرجات) والمشتريات (مدخلات)، مو بإعادة حساب الضريبة من الفواتير/المرتجعات — عشان
 * يطابق الدفاتر الفعلية تمامًا (يشمل تلقائيًا أي مرتجع أو قيد تسوية يدوي لمسّ الحسابين، لا فقط
 * المستندات الآلية). نفس أكواد الحسابات المستخدمة بخدمات الترحيل (راجع decisions.md:
 * "أكواد الحسابات الثابتة بخدمات الترحيل" — لازم تُراجَع يدويًا لو تغيّرت شجرة الحسابات).
 */
class VatReportService
{
    private const SALES_VAT_ACCOUNT_CODE = '22090001';

    private const PURCHASE_VAT_ACCOUNT_CODE = '12110001';

    /**
     * @param  array{date_from?: ?string, date_to?: ?string}  $filters
     */
    public function build(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $salesRows = $this->accountRows(self::SALES_VAT_ACCOUNT_CODE, $dateFrom, $dateTo);
        $purchaseRows = $this->accountRows(self::PURCHASE_VAT_ACCOUNT_CODE, $dateFrom, $dateTo);

        // ضريبة المبيعات حساب التزام (دائن طبيعي) — القيد يزيدها دائن (فاتورة) وينقصها مدين (مرتجع)
        $outputVat = round((float) $salesRows->sum('credit') - (float) $salesRows->sum('debit'), 2);
        // ضريبة المشتريات حساب أصل (مدين طبيعي) — القيد يزيدها مدين (فاتورة) وينقصها دائن (مرتجع)
        $inputVat = round((float) $purchaseRows->sum('debit') - (float) $purchaseRows->sum('credit'), 2);
        $netVat = round($outputVat - $inputVat, 2);

        return [
            'summary' => [
                'output_vat' => $outputVat,
                'input_vat' => $inputVat,
                'net_vat' => $netVat,
                'sales_entries_count' => $salesRows->count(),
                'purchase_entries_count' => $purchaseRows->count(),
            ],
            'sales_rows' => $salesRows,
            'purchase_rows' => $purchaseRows,
        ];
    }

    private function accountRows(string $accountCode, ?string $dateFrom, ?string $dateTo): Collection
    {
        $account = AccountingAccount::where('code', $accountCode)->first();
        if (! $account) {
            return collect();
        }

        return AccountingJournalEntryLine::where('accounting_account_id', $account->id)
            ->whereHas('journalEntry', function ($q) use ($dateFrom, $dateTo) {
                $q->where('status', 'posted');
                if ($dateFrom) {
                    $q->whereDate('entry_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('entry_date', '<=', $dateTo);
                }
            })
            ->with('journalEntry')
            ->get()
            ->map(fn ($line) => [
                'date' => $line->journalEntry->entry_date->format('Y/m/d'),
                'sort_date' => $line->journalEntry->entry_date->format('Y-m-d'),
                'entry_no' => $line->journalEntry->entry_no,
                'description' => $line->journalEntry->description,
                'debit' => round((float) $line->debit, 2),
                'credit' => round((float) $line->credit, 2),
            ])
            ->sortBy('sort_date')
            ->values();
    }

    public const COLUMNS = [
        'date' => 'التاريخ',
        'entry_no' => 'رقم القيد',
        'description' => 'المستند',
        'debit' => 'مدين',
        'credit' => 'دائن',
    ];

    public function exportExcel(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $summary = $data['summary'];
        $overview = $spreadsheet->createSheet();
        $overview->setRightToLeft(true);
        $overview->setTitle('نظرة عامة');
        ReportExcelHelper::writeSheet($overview, ['البند', 'القيمة'], [
            ['ضريبة المبيعات (مخرجات)', $summary['output_vat']],
            ['ضريبة المشتريات (مدخلات)', $summary['input_vat']],
            ['صافي الضريبة المستحقة', $summary['net_vat']],
        ]);

        $salesSheet = $spreadsheet->createSheet();
        $salesSheet->setRightToLeft(true);
        $salesSheet->setTitle('ضريبة المبيعات');
        ReportExcelHelper::writeFilteredSheet($salesSheet, self::COLUMNS, $data['sales_rows'], null);

        $purchaseSheet = $spreadsheet->createSheet();
        $purchaseSheet->setRightToLeft(true);
        $purchaseSheet->setTitle('ضريبة المشتريات');
        ReportExcelHelper::writeFilteredSheet($purchaseSheet, self::COLUMNS, $data['purchase_rows'], null);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
