<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * استيراد دفعة سندات صرف/قبض من إكسل — كل صف يصير سند مستقل كامل (مو أسطر تحت مستند
 * واحد، بعكس PurchaseLineExcelImportService). كل سند مستورد يُنشأ كطرف "آخر" (payee_name
 * حر) — بدون محاولة مطابقة عميل/مورد/موظف محدد، عشان يغطي حالة الاستخدام الأساسية
 * (مصاريف متكررة: كهرباء، مياه، إيجار...) بدون غموض تطابق أسماء.
 */
class CashVoucherExcelImportService
{
    private const METHOD_LABELS = ['نقدًا' => 'cash', 'نقدا' => 'cash', 'تحويل بنكي' => 'transfer', 'تحويل' => 'transfer', 'شبكة' => 'card', 'بطاقة' => 'card'];

    public function buildTemplate(string $kind): Spreadsheet
    {
        $partyLabel = $kind === 'payment' ? 'المستفيد' : 'الدافع';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle($kind === 'payment' ? 'استيراد سندات صرف' : 'استيراد سندات قبض');

        $headers = ['التاريخ', 'الصندوق', $partyLabel, 'الحساب المقابل', 'المبلغ', 'طريقة السداد', 'المرجع', 'ملاحظات'];
        foreach ($headers as $i => $header) {
            $sheet->setCellValue([$i + 1, 1], $header);
        }
        $sheet->getStyle([1, 1, count($headers), 1])->getFont()->setBold(true);
        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        $legend = $spreadsheet->createSheet();
        $legend->setTitle('ملاحظات التعبئة');
        $legend->setRightToLeft(true);
        $legend->setCellValue([1, 1], 'التاريخ: بصيغة YYYY-MM-DD');
        $legend->setCellValue([1, 2], 'الصندوق: اسم الصندوق بالضبط كما هو مسجّل بالنظام');
        $legend->setCellValue([1, 3], 'الحساب المقابل: كود الحساب أو اسمه بشجرة الحسابات (مثلاً 6103 أو "الكهرباء والمياه")');
        $legend->setCellValue([1, 4], 'طريقة السداد: نقدًا / تحويل بنكي / شبكة');
        $legend->getColumnDimensionByColumn(1)->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function parse(UploadedFile $file, string $kind): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $cashAccounts = CashAccount::where('is_active', true)->get()->keyBy(fn ($c) => $this->normalize($c->name));
        $accounts = AccountingAccount::where('is_group', false)->where('is_active', true)->get();
        $accountsByCode = $accounts->keyBy('code');
        $accountsByName = $accounts->keyBy(fn ($a) => $this->normalize($a->name_ar));

        $rows = [];
        $highestRow = $sheet->getHighestRow();

        for ($r = 2; $r <= $highestRow; $r++) {
            $date = $sheet->getCell([1, $r])->getCalculatedValue();
            $cashAccountText = trim((string) $sheet->getCell([2, $r])->getCalculatedValue());
            $partyName = trim((string) $sheet->getCell([3, $r])->getCalculatedValue());
            $counterAccountText = trim((string) $sheet->getCell([4, $r])->getCalculatedValue());
            $amount = $sheet->getCell([5, $r])->getCalculatedValue();
            $methodText = trim((string) $sheet->getCell([6, $r])->getCalculatedValue());
            $reference = trim((string) $sheet->getCell([7, $r])->getCalculatedValue());
            $notes = trim((string) $sheet->getCell([8, $r])->getCalculatedValue());

            $allEmpty = $date === null && $cashAccountText === '' && $partyName === '' && $counterAccountText === '' && $amount === null && $methodText === '';
            if ($allEmpty) {
                continue;
            }

            $errors = [];

            $voucherDate = $this->parseDate($date);
            if (! $voucherDate) {
                $errors[] = 'التاريخ مطلوب وبصيغة صحيحة';
            }

            $cashAccount = $cashAccountText !== '' ? $cashAccounts->get($this->normalize($cashAccountText)) : null;
            if ($cashAccountText === '') {
                $errors[] = 'الصندوق مطلوب';
            } elseif (! $cashAccount) {
                $errors[] = 'الصندوق "'.$cashAccountText.'" غير موجود';
            }

            $counterAccount = $counterAccountText !== ''
                ? ($accountsByCode->get($counterAccountText) ?? $accountsByName->get($this->normalize($counterAccountText)))
                : null;
            if ($counterAccountText === '') {
                $errors[] = 'الحساب المقابل مطلوب';
            } elseif (! $counterAccount) {
                $errors[] = 'الحساب "'.$counterAccountText.'" غير موجود بشجرة الحسابات';
            }

            if ($amount === null || $amount === '' || ! is_numeric($amount) || (float) $amount <= 0) {
                $errors[] = 'المبلغ مطلوب ويجب أن يكون أكبر من صفر';
            }

            $method = self::METHOD_LABELS[$this->normalize($methodText)] ?? null;
            if ($methodText === '') {
                $errors[] = 'طريقة السداد مطلوبة';
            } elseif (! $method) {
                $errors[] = 'طريقة السداد "'.$methodText.'" غير معروفة (نقدًا / تحويل بنكي / شبكة)';
            }

            if ($partyName === '') {
                $errors[] = $kind === 'payment' ? 'اسم المستفيد مطلوب' : 'اسم الدافع مطلوب';
            }

            $rows[] = [
                'row_number' => $r,
                'voucher_date' => $voucherDate,
                'cash_account_id' => $cashAccount?->id,
                'cash_account_text' => $cashAccountText,
                'party_name' => $partyName,
                'counter_account_id' => $counterAccount?->id,
                'counter_account_text' => $counterAccountText,
                'amount' => is_numeric($amount) ? (float) $amount : null,
                'method' => $method,
                'method_text' => $methodText,
                'reference' => $reference !== '' ? $reference : null,
                'notes' => $notes !== '' ? $notes : null,
                'errors' => $errors,
            ];
        }

        return ['rows' => $rows];
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return \Carbon\Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? ''));
    }
}
