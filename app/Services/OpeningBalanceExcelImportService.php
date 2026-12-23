<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Supplier;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * استيراد دفعة أسطر رصيد افتتاحي (عملاء أو موردين) من إكسل — كل صف يصير سطرًا
 * بمستند رصيد افتتاحي واحد جديد يُنشأ كمسودة (مطابق لبنية OpeningEntry/OpeningEntryLine
 * الفعلية: مستند واحد يحتوي عدة أسطر أطراف، بعكس CashVoucherExcelImportService اللي
 * كل صف فيه يصير مستند مستقل بحد ذاته).
 */
class OpeningBalanceExcelImportService
{
    private const DIRECTION_LABELS = ['مدين' => 'debit', 'دائن' => 'credit'];

    public function buildTemplate(string $type): Spreadsheet
    {
        $partyLabel = match ($type) {
            'customers' => 'العميل',
            'suppliers' => 'المورد',
            'employees' => 'الموظف',
        };
        $hasNumber = $type !== 'employees';
        $sheetTitle = match ($type) {
            'customers' => 'استيراد أرصدة عملاء',
            'suppliers' => 'استيراد أرصدة موردين',
            'employees' => 'استيراد أرصدة موظفين',
        };

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle($sheetTitle);

        $headers = [$hasNumber ? 'رقم '.$partyLabel.' أو اسمه' : 'اسم '.$partyLabel, 'اتجاه الرصيد', 'المبلغ', 'ملاحظة'];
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
        $legend->setCellValue([1, 1], $hasNumber
            ? 'رقم '.$partyLabel.' أو اسمه: لازم يطابق رقم أو اسم مسجّل بالنظام بالضبط.'
            : 'اسم '.$partyLabel.': لازم يطابق اسم موظف مسجّل بالنظام بالضبط.');
        $legend->setCellValue([1, 2], 'اتجاه الرصيد: مدين أو دائن فقط.');
        $legend->setCellValue([1, 3], match ($type) {
            'customers' => 'الحالة المعتادة للعميل: مدين (له مبلغ عندنا). دائن يعني دفع مقدمًا أكثر من مستحقاته.',
            'suppliers' => 'الحالة المعتادة للمورد: دائن (له مبلغ علينا). مدين يعني دفعنا له أكثر من مستحقاته.',
            'employees' => 'الحالة المعتادة للموظف: مدين (سلفة له علينا نستردها لاحقًا).',
        });
        $legend->setCellValue([1, 4], 'المبلغ: رقم أكبر من صفر.');
        $legend->getColumnDimensionByColumn(1)->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function parse(UploadedFile $file, string $type): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $parties = match ($type) {
            'customers' => Customer::get(['id', 'number', 'name']),
            'suppliers' => Supplier::get(['id', 'number', 'name']),
            'employees' => Employee::get(['id', 'name']),
        };
        $byNumber = $type !== 'employees' ? $parties->keyBy(fn ($p) => (string) $p->number) : collect();
        $byName = $parties->keyBy(fn ($p) => $this->normalize($p->name));

        $rows = [];
        $highestRow = $sheet->getHighestRow();

        for ($r = 2; $r <= $highestRow; $r++) {
            $partyText = trim((string) $sheet->getCell([1, $r])->getCalculatedValue());
            $directionText = trim((string) $sheet->getCell([2, $r])->getCalculatedValue());
            $amount = $sheet->getCell([3, $r])->getCalculatedValue();
            $note = trim((string) $sheet->getCell([4, $r])->getCalculatedValue());

            $allEmpty = $partyText === '' && $directionText === '' && ($amount === null || $amount === '');
            if ($allEmpty) {
                continue;
            }

            $errors = [];

            $party = $partyText !== ''
                ? ($byNumber->get($partyText) ?? $byName->get($this->normalize($partyText)))
                : null;
            $partyLabel = match ($type) {
                'customers' => 'العميل',
                'suppliers' => 'المورد',
                'employees' => 'الموظف',
            };
            if ($partyText === '') {
                $errors[] = 'رقم/اسم الطرف مطلوب';
            } elseif (! $party) {
                $errors[] = $partyLabel.' "'.$partyText.'" غير موجود بالنظام';
            }

            $direction = self::DIRECTION_LABELS[$this->normalize($directionText)] ?? null;
            if ($directionText === '') {
                $errors[] = 'اتجاه الرصيد مطلوب';
            } elseif (! $direction) {
                $errors[] = 'اتجاه الرصيد "'.$directionText.'" غير معروف (مدين / دائن فقط)';
            }

            if ($amount === null || $amount === '' || ! is_numeric($amount) || (float) $amount <= 0) {
                $errors[] = 'المبلغ مطلوب ويجب أن يكون أكبر من صفر';
            }

            $rows[] = [
                'row_number' => $r,
                'party_id' => $party?->id,
                'party_text' => $partyText,
                'party_display' => $party ? ($type !== 'employees' ? ('#'.$party->number.' — '.$party->name) : $party->name) : null,
                'direction' => $direction,
                'direction_text' => $directionText,
                'amount' => is_numeric($amount) ? (float) $amount : null,
                'note' => $note !== '' ? $note : null,
                'errors' => $errors,
            ];
        }

        return ['rows' => $rows];
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? ''));
    }
}
