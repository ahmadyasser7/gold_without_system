<?php

namespace App\Services;

use App\Support\JewelryItemPayload;
use App\Models\JewelryItem;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * استيراد قطع المخزون لسند نقل المعرض من ملف إكسل. الملف يحمل كود القطعة فقط (والسعر
 * والقيمة المصرّحة اختياريان) — القطع الصالحة تُرجَع بنفس شكل بحث القطع حتى تُضاف
 * لجدول السند بالشاشة، وأي سطر فيه مشكلة يُرجَع كخطأ دون إيقاف بقية الأسطر.
 */
class ExhibitionInventoryImportService
{
    private const HEADERS = [
        'code' => ['كودالقطعة', 'كود', 'رقمالقطعة'],
        'price' => ['سعرالمعرض', 'سعرالبيعبالمعرض', 'السعر'],
        'declared' => ['القيمةالمصرحة', 'القيمةالمصرحبها', 'قيمةمصرحة'],
    ];

    public function buildTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('قطع المخزون');

        foreach (['كود القطعة', 'سعر المعرض (اختياري)', 'القيمة المصرّحة (اختياري)'] as $i => $header) {
            $sheet->setCellValue([$i + 1, 1], $header);
            $sheet->getColumnDimensionByColumn($i + 1)->setAutoSize(true);
        }
        $sheet->getStyle([1, 1, 3, 1])->getFont()->setBold(true);

        $notes = $spreadsheet->createSheet();
        $notes->setTitle('تعليمات');
        $notes->setRightToLeft(true);
        $notes->setCellValue([1, 1], 'اكتب كود كل قطعة بسطر (كما يظهر في المخزون).');
        $notes->setCellValue([1, 2], 'سعر المعرض: لو تُرك فارغًا يُستخدم سعر بيع القطعة الحالي من المخزون.');
        $notes->setCellValue([1, 3], 'القيمة المصرّحة: للخطابات الجمركية فقط، وتُترك فارغة لو ما تحتاجها.');
        $notes->setCellValue([1, 4], 'يُقبل فقط القطع المتوفرة بالمخزون (غير المباعة وغير الموجودة بمعرض آخر).');
        $notes->getColumnDimensionByColumn(1)->setWidth(90);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, errors: array<int, array{row: int, code: string, message: string}>, total_rows: int}
     */
    public function parse(UploadedFile $file): array
    {
        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        $columns = $this->mapColumns($sheet);

        if (! isset($columns['code'])) {
            return ['items' => [], 'errors' => [['row' => 1, 'code' => '', 'message' => 'ما لقيت عمود "كود القطعة" بالسطر الأول من الملف.']], 'total_rows' => 0];
        }

        $rows = [];
        for ($r = 2; $r <= $sheet->getHighestRow(); $r++) {
            $code = trim((string) $sheet->getCell([$columns['code'], $r])->getCalculatedValue());
            if ($code === '') {
                continue;
            }

            $rows[] = [
                'row' => $r,
                'code' => $code,
                'price' => isset($columns['price']) ? $sheet->getCell([$columns['price'], $r])->getCalculatedValue() : null,
                'declared' => isset($columns['declared']) ? $sheet->getCell([$columns['declared'], $r])->getCalculatedValue() : null,
            ];
        }

        $found = JewelryItem::query()
            ->with(['category', 'images', 'variantValues.definition', 'purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher'])
            ->whereIn('item_code', collect($rows)->pluck('code'))
            ->get()
            ->keyBy('item_code');

        $items = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $item = $found->get($row['code']);
            $error = null;

            if (! $item) {
                $error = 'الكود غير موجود بالمخزون';
            } elseif ($item->status !== 'in_stock') {
                $error = 'القطعة غير متوفرة للنقل (حالتها: '.$item->statusLabel().')';
            } elseif (isset($seen[$item->id])) {
                $error = 'الكود مكرر بالملف';
            } elseif ($this->invalidNumber($row['price'])) {
                $error = 'سعر المعرض غير صالح';
            } elseif ($this->invalidNumber($row['declared'])) {
                $error = 'القيمة المصرّحة غير صالحة';
            }

            if ($error) {
                $errors[] = ['row' => $row['row'], 'code' => $row['code'], 'message' => $error];

                continue;
            }

            $seen[$item->id] = true;
            $payload = JewelryItemPayload::from($item);
            if ($this->hasNumber($row['price'])) {
                $payload['sell_price'] = (float) $row['price'];
            }
            $payload['declared_value'] = $this->hasNumber($row['declared']) ? (float) $row['declared'] : null;
            $items[] = $payload;
        }

        return ['items' => $items, 'errors' => $errors, 'total_rows' => count($rows)];
    }

    /** @return array<string, int> */
    private function mapColumns($sheet): array
    {
        $map = [];
        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($c = 1; $c <= $lastColumn; $c++) {
            $header = $this->normalize((string) $sheet->getCell([$c, 1])->getValue());
            foreach (self::HEADERS as $key => $aliases) {
                if (! isset($map[$key]) && in_array($header, array_map(fn ($alias) => $this->normalize($alias), $aliases), true)) {
                    $map[$key] = $c;
                }
            }
        }

        return $map;
    }

    private function normalize(string $value): string
    {
        $value = preg_replace('/\(.*?\)/u', '', $value);
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0640}\s]+/u', '', (string) $value);

        return str_replace(['ـ', 'أ', 'إ', 'آ', 'ة'], ['', 'ا', 'ا', 'ا', 'ه'], mb_strtolower((string) $value));
    }

    private function hasNumber(mixed $value): bool
    {
        return $value !== null && $value !== '' && is_numeric($value);
    }

    private function invalidNumber(mixed $value): bool
    {
        return $value !== null && $value !== '' && (! is_numeric($value) || (float) $value < 0);
    }
}
