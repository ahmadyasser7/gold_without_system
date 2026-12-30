<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\Expense;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\AccountingJournalEntryLine;
use App\Models\PurchaseVoucherItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * الإقرار الضريبي (وحدة «الإقرار الضريبي» — «وزن بدون مخزون»): بنفس خانات نموذج إقرار ضريبة القيمة المضافة في زاتكا.
 *
 * المبيعات (حسب تاريخ قيدها): فواتير البيع المرحّلة — السطر الصفري (عيار 24 أو بلا ضريبة) في خانة 3، والباقي في خانة 1؛
 *   مرتجعات البيع المرحّلة (بتاريخ المرتجع) تذهب لعمود «التعديلات» في نفس خانة سطرها الأصلي.
 * المشتريات: فواتير الشراء المرحّلة (إن وُجدت الوحدة) + المصروفات المرحّلة بضريبة (خانة 7)، وفواتير الشراء بلا ضريبة (خانة 10)؛
 *   مرتجعات الشراء تعديلات على خانة 7 من قيدها.
 * مطابقة: صافي حركة حسابَي الضريبة (22090001 مخرجات / 12110001 مدخلات) بالفترة مقابل أرقام الإقرار.
 * معلومات خارج الإقرار: سندات شراء الكسر من الأفراد والمصروفات بلا ضريبة.
 * قراءة فقط: لا ينشئ قيودًا.
 */
class VatReturnService
{
    public const OUTPUT_VAT_CODE = '22090001';

    public const INPUT_VAT_CODE = '12110001';

    /** @return array{0: string, 1: string} بداية ونهاية فترة افتراضية/مختصرة */
    public static function period(?string $preset, ?string $from, ?string $to): array
    {
        $now = now();

        return match ($preset) {
            'this_month' => [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'this_quarter' => [$now->copy()->firstOfQuarter()->toDateString(), $now->copy()->lastOfQuarter()->toDateString()],
            'last_quarter' => [$now->copy()->subQuarterNoOverflow()->firstOfQuarter()->toDateString(), $now->copy()->subQuarterNoOverflow()->lastOfQuarter()->toDateString()],
            default => [
                $from ? Carbon::parse($from)->toDateString() : $now->copy()->startOfMonth()->toDateString(),
                $to ? Carbon::parse($to)->toDateString() : $now->copy()->endOfMonth()->toDateString(),
            ],
        };
    }

    public function build(string $from, string $to): array
    {
        $b = fn () => ['amount' => 0.0, 'adjust' => 0.0, 'vat' => 0.0, 'adjust_vat' => 0.0, 'count' => 0];
        $sales = ['standard' => $b(), 'zero' => $b()];
        $purchases = ['standard' => $b(), 'zero' => $b()];
        $docs = [];

        // ── المبيعات ──
        $invoices = SalesInvoice::where('status', 'posted')
            ->whereDate('posted_at', '>=', $from)->whereDate('posted_at', '<=', $to)
            ->with(['lines.category', 'customer'])->orderBy('posted_at')->get();
        foreach ($invoices as $inv) {
            $mode = (string) $inv->tax_mode;
            $parts = ['standard' => [0.0, 0.0], 'zero' => [0.0, 0.0]];
            foreach ($inv->lines as $line) {
                $k = self::lineBox($line);
                $parts[$k][0] += (float) $line->netAmount($mode);
                $parts[$k][1] += (float) $line->line_tax;
            }
            foreach ($parts as $k => [$amt, $vat]) {
                if (abs($amt) + abs($vat) < 0.005) {
                    continue;
                }
                $sales[$k]['amount'] += $amt;
                $sales[$k]['vat'] += $vat;
                $sales[$k]['count']++;
                $docs[] = ['section' => 'sales', 'box' => $k, 'type' => 'فاتورة بيع', 'no' => $inv->invoice_no, 'date' => $inv->posted_at->format('Y/m/d'), 'party' => $inv->partyName(), 'amount' => round($amt, 2), 'vat' => round($vat, 2)];
            }
        }

        $returns = SalesReturn::where('status', 'posted')
            ->whereDate('return_date', '>=', $from)->whereDate('return_date', '<=', $to)
            ->with(['lines.salesInvoiceLine.category', 'salesInvoice'])->orderBy('return_date')->get();
        foreach ($returns as $ret) {
            $mode = (string) $ret->salesInvoice?->tax_mode;
            $parts = ['standard' => [0.0, 0.0], 'zero' => [0.0, 0.0]];
            foreach ($ret->lines as $rl) {
                if (! $rl->salesInvoiceLine) {
                    continue;
                }
                $k = self::lineBox($rl->salesInvoiceLine);
                $a = $rl->amounts($mode);
                $parts[$k][0] += $a['subtotal'];
                $parts[$k][1] += $a['tax'];
            }
            foreach ($parts as $k => [$amt, $vat]) {
                if (abs($amt) + abs($vat) < 0.005) {
                    continue;
                }
                $sales[$k]['adjust'] -= $amt;
                $sales[$k]['adjust_vat'] -= $vat;
                $docs[] = ['section' => 'sales', 'box' => $k, 'type' => 'مرتجع بيع', 'no' => $ret->return_no, 'date' => $ret->return_date->format('Y/m/d'), 'party' => $ret->salesInvoice?->partyName() ?? '—', 'amount' => -round($amt, 2), 'vat' => -round($vat, 2)];
            }
        }

        // ── المشتريات ──
        $purchaseInvoices = PurchaseInvoice::where('status', 'posted')
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)
            ->with(['customer', 'supplier'])->orderBy('invoice_date')->get();
        foreach ($purchaseInvoices as $pi) {
            $k = (float) $pi->tax_amount > 0 ? 'standard' : 'zero';
            $purchases[$k]['amount'] += (float) $pi->subtotal;
            $purchases[$k]['vat'] += (float) $pi->tax_amount;
            $purchases[$k]['count']++;
            $docs[] = ['section' => 'purchases', 'box' => $k, 'type' => 'فاتورة شراء', 'no' => $pi->invoice_no, 'date' => $pi->invoice_date->format('Y/m/d'), 'party' => $pi->partyName(), 'amount' => round((float) $pi->subtotal, 2), 'vat' => round((float) $pi->tax_amount, 2)];
        }

        $inputVatId = AccountingAccount::where('code', self::INPUT_VAT_CODE)->value('id');
        $purchaseReturns = PurchaseReturn::where('status', 'posted')
            ->whereDate('return_date', '>=', $from)->whereDate('return_date', '<=', $to)
            ->with('journalEntry.lines')->orderBy('return_date')->get();
        foreach ($purchaseReturns as $pr) {
            $lines = $pr->journalEntry?->lines ?? collect();
            $vat = (float) $lines->where('accounting_account_id', $inputVatId)->sum('credit');
            $gross = (float) $lines->sum('debit');
            $k = $vat > 0 ? 'standard' : 'zero';
            $purchases[$k]['adjust'] -= $gross - $vat;
            $purchases[$k]['adjust_vat'] -= $vat;
            $docs[] = ['section' => 'purchases', 'box' => $k, 'type' => 'مرتجع شراء', 'no' => $pr->return_no, 'date' => $pr->return_date->format('Y/m/d'), 'party' => '—', 'amount' => -round($gross - $vat, 2), 'vat' => -round($vat, 2)];
        }

        $expenses = Expense::where('status', 'posted')
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
            ->orderBy('expense_date')->get();
        $nonVatExpenses = ['amount' => 0.0, 'count' => 0];
        foreach ($expenses as $e) {
            if ((float) $e->vat_amount <= 0) {
                $nonVatExpenses['amount'] += (float) $e->total;
                $nonVatExpenses['count']++;

                continue;
            }
            $purchases['standard']['amount'] += (float) $e->amount;
            $purchases['standard']['vat'] += (float) $e->vat_amount;
            $purchases['standard']['count']++;
            $docs[] = ['section' => 'purchases', 'box' => 'standard', 'type' => 'مصروف', 'no' => $e->expense_no, 'date' => $e->expense_date->format('Y/m/d'), 'party' => $e->vendor_name ?: $e->description, 'amount' => round((float) $e->amount, 2), 'vat' => round((float) $e->vat_amount, 2)];
        }

        // ── خارج الإقرار (للعلم) ──
        $scrapItems = PurchaseVoucherItem::whereHas('voucher', fn ($q) => $q->whereDate('voucher_date', '>=', $from)->whereDate('voucher_date', '<=', $to))
            ->get(['purchase_voucher_id', 'cost', 'weight_g']);
        $scrap = (object) ['vouchers' => $scrapItems->pluck('purchase_voucher_id')->unique()->count(), 'amount' => $scrapItems->sum('cost'), 'weight' => $scrapItems->sum('weight_g')];

        $round = fn (array $box) => array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $box);
        $sales = array_map($round, $sales);
        $purchases = array_map($round, $purchases);
        $salesVat = round($sales['standard']['vat'] + $sales['standard']['adjust_vat'] + $sales['zero']['vat'] + $sales['zero']['adjust_vat'], 2);
        $purchasesVat = round($purchases['standard']['vat'] + $purchases['standard']['adjust_vat'], 2);

        return [
            'from' => $from,
            'to' => $to,
            'sales' => $sales,
            'purchases' => $purchases,
            'sales_total' => [
                'amount' => round($sales['standard']['amount'] + $sales['zero']['amount'], 2),
                'adjust' => round($sales['standard']['adjust'] + $sales['zero']['adjust'], 2),
                'vat' => $salesVat,
            ],
            'purchases_total' => [
                'amount' => round($purchases['standard']['amount'] + $purchases['zero']['amount'], 2),
                'adjust' => round($purchases['standard']['adjust'] + $purchases['zero']['adjust'], 2),
                'vat' => $purchasesVat,
            ],
            'sales_vat' => $salesVat,
            'purchases_vat' => $purchasesVat,
            'net_vat' => round($salesVat - $purchasesVat, 2),
            'gl' => $this->ledgerCheck($from, $to, $salesVat, $purchasesVat),
            'outside' => [
                'scrap_vouchers' => (int) ($scrap->vouchers ?? 0),
                'scrap_amount' => round((float) ($scrap->amount ?? 0), 2),
                'scrap_weight' => round((float) ($scrap->weight ?? 0), 3),
                'non_vat_expenses' => round($nonVatExpenses['amount'], 2),
                'non_vat_expenses_count' => $nonVatExpenses['count'],
            ],
            'docs' => collect($docs)->sortBy('date')->values(),
        ];
    }

    /** خانة سطر البيع: صفري (عيار 24 أو سطر بلا ضريبة) أو أساسي 15%. */
    public static function lineBox(SalesInvoiceLine $line): string
    {
        return GoldSalesReportService::isZeroRated($line) || (float) $line->line_tax <= 0 ? 'zero' : 'standard';
    }

    /** صافي حركة حسابَي الضريبة بقيود الفترة المرحّلة مقابل أرقام الإقرار. */
    private function ledgerCheck(string $from, string $to, float $salesVat, float $purchasesVat): array
    {
        $net = function (string $code, bool $creditNormal) use ($from, $to): ?float {
            $id = AccountingAccount::where('code', $code)->value('id');
            if (! $id) {
                return null;
            }
            $row = AccountingJournalEntryLine::query()
                ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
                ->where('accounting_journal_entry_lines.accounting_account_id', $id)->where('e.status', 'posted')
                ->whereDate('e.entry_date', '>=', $from)->whereDate('e.entry_date', '<=', $to)
                ->selectRaw('COALESCE(SUM(accounting_journal_entry_lines.debit), 0) as d, COALESCE(SUM(accounting_journal_entry_lines.credit), 0) as c')->first();

            return round($creditNormal ? (float) $row->c - (float) $row->d : (float) $row->d - (float) $row->c, 2);
        };
        $out = $net(self::OUTPUT_VAT_CODE, true);
        $in = $net(self::INPUT_VAT_CODE, false);

        return [
            'output' => $out,
            'input' => $in,
            'output_diff' => $out === null ? null : round($out - $salesVat, 2),
            'input_diff' => $in === null ? null : round($in - $purchasesVat, 2),
        ];
    }

    /** خانات الإقرار كصفوف جاهزة للعرض/الطباعة/التصدير. */
    public static function boxes(array $d): array
    {
        $s = $d['sales'];
        $p = $d['purchases'];
        $row = fn ($no, $label, $box, $vat = true) => ['no' => $no, 'label' => $label, 'amount' => $box['amount'] ?? 0.0, 'adjust' => $box['adjust'] ?? 0.0, 'vat' => $vat ? round(($box['vat'] ?? 0) + ($box['adjust_vat'] ?? 0), 2) : null];
        $zero = ['amount' => 0.0, 'adjust' => 0.0, 'vat' => 0.0];

        return [
            'sales' => [
                $row('1', 'المبيعات الخاضعة للنسبة الأساسية (15%)', $s['standard']),
                $row('2', 'المبيعات للمواطنين (خدمات صحية خاصة / تعليم أهلي)', $zero),
                $row('3', 'المبيعات المحلية الخاضعة للنسبة الصفرية (ذهب استثماري عيار 24)', $s['zero']),
                $row('4', 'الصادرات', $zero),
                $row('5', 'المبيعات المعفاة', $zero),
                ['no' => '6', 'label' => 'إجمالي المبيعات', 'amount' => $d['sales_total']['amount'], 'adjust' => $d['sales_total']['adjust'], 'vat' => $d['sales_total']['vat'], 'total' => true],
            ],
            'purchases' => [
                $row('7', 'المشتريات الخاضعة للنسبة الأساسية (15%) — فواتير الشراء والمصروفات', $p['standard']),
                $row('8', 'الاستيرادات الخاضعة للضريبة بالنسبة الأساسية والتي تدفع في الجمارك', $zero),
                $row('9', 'الاستيرادات الخاضعة للضريبة التي تطبق عليها آلية الاحتساب العكسي', $zero),
                $row('10', 'المشتريات الخاضعة للنسبة الصفرية', $p['zero']),
                $row('11', 'المشتريات المعفاة', $zero),
                ['no' => '12', 'label' => 'إجمالي المشتريات', 'amount' => $d['purchases_total']['amount'], 'adjust' => $d['purchases_total']['adjust'], 'vat' => $d['purchases_total']['vat'], 'total' => true],
            ],
            'net' => [
                ['no' => '13', 'label' => 'إجمالي ضريبة القيمة المضافة المستحقة للفترة الحالية', 'vat' => $d['net_vat']],
                ['no' => '14', 'label' => 'تصحيحات من الفترات السابقة (بين ±5,000 ريال)', 'vat' => 0.0],
                ['no' => '15', 'label' => 'ضريبة القيمة المضافة التي تم ترحيلها من الفترة / الفترات السابقة', 'vat' => 0.0],
                ['no' => '16', 'label' => 'صافي الضريبة المستحقة (أو المستردة)', 'vat' => $d['net_vat'], 'total' => true],
            ],
        ];
    }

    public function exportExcel(array $d): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('الإقرار الضريبي');
        $boxes = self::boxes($d);
        $rows = [['الإقرار الضريبي للفترة من '.$d['from'].' إلى '.$d['to']], [], ['الخانة', 'البيان', 'المبلغ (ر.س)', 'التعديلات (ر.س)', 'ضريبة القيمة المضافة (ر.س)']];
        foreach (['sales' => 'المبيعات', 'purchases' => 'المشتريات'] as $k => $title) {
            $rows[] = ['', $title];
            foreach ($boxes[$k] as $b) {
                $rows[] = [$b['no'], $b['label'], $b['amount'], $b['adjust'], $b['vat']];
            }
            $rows[] = [];
        }
        foreach ($boxes['net'] as $b) {
            $rows[] = [$b['no'], $b['label'], '', '', $b['vat']];
        }
        $sheet->fromArray($rows, null, 'A1');
        $sheet->getColumnDimension('B')->setWidth(70);
        foreach (['A' => 8, 'C' => 18, 'D' => 18, 'E' => 24] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->getStyle('C1:E200')->getNumberFormat()->setFormatCode('#,##0.00');

        $docSheet = $spreadsheet->createSheet();
        $docSheet->setRightToLeft(true);
        $docSheet->setTitle('المستندات');
        ReportExcelHelper::writeFilteredSheet($docSheet, ['section' => 'القسم', 'box' => 'الخانة', 'type' => 'المستند', 'no' => 'الرقم', 'date' => 'التاريخ', 'party' => 'الطرف', 'amount' => 'المبلغ', 'vat' => 'الضريبة'],
            $d['docs']->map(fn ($r) => array_merge($r, ['section' => $r['section'] === 'sales' ? 'مبيعات' : 'مشتريات', 'box' => self::boxNo($r['section'], $r['box'])]))->all(), null);

        return $spreadsheet;
    }

    public static function boxNo(string $section, string $box): string
    {
        return $section === 'sales' ? ($box === 'zero' ? '3' : '1') : ($box === 'zero' ? '10' : '7');
    }
}
