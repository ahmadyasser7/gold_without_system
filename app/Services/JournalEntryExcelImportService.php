<?php

namespace App\Services;

use App\Models\AccountingAccount;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * استيراد أسطر قيد يدوي من إكسل — يطابق الحساب بكوده (فريد وصريح، بعكس الاسم اللي
 * ممكن يتكرر أو يختلف بتشكيل بسيط)، ويرجّع الصفوف الصالحة لتُعبّى بنموذج "قيد يدوي
 * جديد" مباشرة (مو مستند مستقل يُحفظ لحاله — القيد لازم يكون متزن مدين=دائن دفعة
 * وحدة زي ما تفرضه AccountingPostingService::createDraft، فالمستخدم يضيف سطر
 * التوازن يدويًا قبل الحفظ).
 */
class JournalEntryExcelImportService
{
    public function buildTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('استيراد أسطر قيد يدوي');

        $headers = ['كود الحساب', 'وصف السطر', 'مدين', 'دائن'];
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
        $legend->setCellValue([1, 1], 'كود الحساب: لازم يطابق كود حساب موجود بدليل الحسابات بالضبط (يقبل الترحيل اليدوي).');
        $legend->setCellValue([1, 2], 'وصف السطر اختياري، ويظهر مستقلًا بجانب حساب السطر في تفاصيل القيد والطباعة.');
        $legend->setCellValue([1, 3], 'لكل صف: عبّي مدين أو دائن بس، مو الاثنين.');
        $legend->setCellValue([1, 4], 'مجموع المدين لازم يساوي مجموع الدائن قبل حفظ القيد — أضف سطر موازنة يدويًا بالنموذج لو احتجت.');
        $legend->getColumnDimensionByColumn(1)->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function parse(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $accountsByCode = AccountingAccount::where('is_group', false)
            ->where('is_active', true)
            ->where('allow_manual_entries', true)
            ->get(['id', 'code', 'name_ar'])
            ->keyBy(fn ($a) => (string) $a->code);

        $rows = [];
        $highestRow = $sheet->getHighestRow();

        for ($r = 2; $r <= $highestRow; $r++) {
            $codeText = trim((string) $sheet->getCell([1, $r])->getCalculatedValue());
            $description = trim((string) $sheet->getCell([2, $r])->getCalculatedValue());
            $debit = $sheet->getCell([3, $r])->getCalculatedValue();
            $credit = $sheet->getCell([4, $r])->getCalculatedValue();

            $debitVal = is_numeric($debit) ? (float) $debit : 0.0;
            $creditVal = is_numeric($credit) ? (float) $credit : 0.0;

            $allEmpty = $codeText === '' && $description === '' && $debitVal <= 0 && $creditVal <= 0;
            if ($allEmpty) {
                continue;
            }

            $errors = [];

            $account = $codeText !== '' ? $accountsByCode->get($codeText) : null;
            if ($codeText === '') {
                $errors[] = 'كود الحساب مطلوب';
            } elseif (! $account) {
                $errors[] = 'كود الحساب "'.$codeText.'" غير موجود أو لا يقبل الترحيل اليدوي';
            }

            if ($debitVal > 0 && $creditVal > 0) {
                $errors[] = 'عبّي مدين أو دائن بس، مو الاثنين معًا';
            } elseif ($debitVal <= 0 && $creditVal <= 0) {
                $errors[] = 'لازم قيمة مدين أو دائن أكبر من صفر';
            }

            $rows[] = [
                'row_number' => $r,
                'account_id' => $account?->id,
                'account_label' => $account ? ($account->code.' — '.$account->name_ar) : null,
                'code_text' => $codeText,
                'description' => $description !== '' ? $description : null,
                'debit' => $debitVal > 0 ? $debitVal : null,
                'credit' => $creditVal > 0 ? $creditVal : null,
                'errors' => $errors,
            ];
        }

        return ['rows' => $rows];
    }
}
