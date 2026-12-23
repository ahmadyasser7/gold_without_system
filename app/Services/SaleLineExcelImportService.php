<?php

namespace App\Services;

use App\Models\JewelryItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * استيراد قطع من إكسل لأي مستند بيعي يحجز/يبيع قطعًا موجودة فعليًا بالمخزون
 * (سند أمانة، فاتورة بيع) — لا يُنشئ قطعًا جديدة، فقط يطابق ويُرجع بيانات جاهزة
 * لـ`partials/_sale-item-picker.blade.php` (`initialItems`). مشترك بين
 * `QuotationController` و`SalesInvoiceController`، بنفس نمط مشاركة
 * `PurchaseLineExcelImportService` بين فواتير الشراء وسندات العرض.
 */
class SaleLineExcelImportService
{
    /** @var array<string, string> نوع المُعرِّف => اسم عمود الإكسل (بالعربي) */
    public const IDENTIFIER_LABELS = [
        'item_code' => 'كود القطعة',
        'extra_number' => 'الرقم الإضافي',
    ];

    private const UNIT_PRICE_HEADER = 'سعر الوحدة';

    /**
     * يطابق كل صف بقطعة موجودة فعليًا بالمخزون.
     *
     * @param  string  $identifierType  'item_code' أو 'extra_number' — أي حقل يُطابَق عليه عمود المُعرِّف بالملف
     * @return array{matched: array<int, array>, skipped: array<int, array{row: int, identifier: string, reason: string}>, unmatched_columns: array<int, string>}
     */
    public function parse(UploadedFile $file, string $identifierType = 'item_code'): array
    {
        $identifierType = array_key_exists($identifierType, self::IDENTIFIER_LABELS) ? $identifierType : 'item_code';

        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $headerMap = $this->buildHeaderMap($sheet, $identifierType);
        $highestRow = $sheet->getHighestRow();

        $identifierCol = $headerMap['columns']['identifier'] ?? null;
        $unitPriceCol = $headerMap['columns']['unit_price'] ?? null;

        $seenIdentifiers = [];
        $matched = [];
        $skipped = [];

        for ($r = 2; $r <= $highestRow; $r++) {
            $rawValue = $identifierCol ? $sheet->getCell([$identifierCol, $r])->getCalculatedValue() : null;
            $identifier = is_string($rawValue) ? trim($rawValue) : (is_numeric($rawValue) ? (string) $rawValue : '');

            if ($identifier === '') {
                continue;
            }

            $rawPrice = $unitPriceCol ? $sheet->getCell([$unitPriceCol, $r])->getCalculatedValue() : null;
            $unitPrice = is_numeric($rawPrice) ? (float) $rawPrice : null;

            if (isset($seenIdentifiers[$identifier])) {
                $skipped[] = ['row' => $r, 'identifier' => $identifier, 'reason' => 'قيمة مكررة بنفس الملف'];

                continue;
            }
            $seenIdentifiers[$identifier] = true;

            $candidates = JewelryItem::with(['category', 'images', 'variantValues.definition'])
                ->where($identifierType, $identifier)
                ->get();

            if ($candidates->isEmpty()) {
                $label = self::IDENTIFIER_LABELS[$identifierType];
                $skipped[] = ['row' => $r, 'identifier' => $identifier, 'reason' => $label.' غير موجود بالمخزون'];

                continue;
            }

            if ($candidates->count() > 1) {
                $skipped[] = ['row' => $r, 'identifier' => $identifier, 'reason' => 'الرقم الإضافي مكرر بين عدة قطع بالمخزون — استخدم كود القطعة بدلاً منه'];

                continue;
            }

            $item = $candidates->first();

            if ($item->status !== 'in_stock') {
                $skipped[] = ['row' => $r, 'identifier' => $identifier, 'reason' => 'القطعة غير متوفرة حاليًا ('.$item->statusLabel().')'];

                continue;
            }

            $matched[] = $this->toPickerArray($item, $unitPrice);
        }

        return [
            'matched' => $matched,
            'skipped' => $skipped,
            'unmatched_columns' => $headerMap['unmatched'],
        ];
    }

    public function buildTemplate(string $identifierType = 'item_code'): Spreadsheet
    {
        $identifierType = array_key_exists($identifierType, self::IDENTIFIER_LABELS) ? $identifierType : 'item_code';
        $identifierLabel = self::IDENTIFIER_LABELS[$identifierType];

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('استيراد قطع');

        $headers = [$identifierLabel, self::UNIT_PRICE_HEADER];
        foreach ($headers as $i => $header) {
            $sheet->setCellValue([$i + 1, 1], $header);
        }
        $sheet->getStyle([1, 1, count($headers), 1])->getFont()->setBold(true);
        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        $notes = $spreadsheet->createSheet();
        $notes->setTitle('ملاحظات');
        $notes->setRightToLeft(true);
        $notes->setCellValue([1, 1], $identifierLabel.' يجب أن يطابق القيمة المسجّلة بالمخزون بالضبط.');
        $notes->setCellValue([1, 2], 'سعر الوحدة اختياري — لو تُرك فاضي يُستخدم سعر البيع المسجّل للقطعة.');
        $notes->setCellValue([1, 3], 'يتم تجاهل أي قطعة غير متوفرة بالمخزون (محجوزة/مباعة/بمعرض...) أو قيمة غير موجودة، مع بيان السبب بعد الاستيراد.');
        if ($identifierType === 'extra_number') {
            $notes->setCellValue([1, 4], 'لو الرقم الإضافي مكرر بين أكثر من قطعة بالمخزون يُتجاهل الصف — استخدم كود القطعة بدلاً منه بهذي الحالة.');
        }
        $notes->getColumnDimensionByColumn(1)->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function toPickerArray(JewelryItem $item, ?float $unitPriceOverride): array
    {
        $image = $item->images->first();

        return [
            'id' => $item->id,
            'warehouse_id' => $item->warehouse_id,
            'item_code' => $item->item_code,
            'name' => $item->name ?: optional($item->category)->name,
            'category' => optional($item->category)->name,
            'sell_price' => (float) $item->sell_price,
            'cost' => (float) $item->cost,
            'condition' => $item->condition,
            'card_price' => $item->card_price !== null ? (float) $item->card_price : null,
            'image' => $image ? Storage::url($image->path) : null,
            'extra_number' => $item->extra_number,
            'model_number' => $item->model_number,
            'karat' => $item->karat,
            'weight_g' => $item->weight_g ? number_format($item->weight_g, 3) : null,
            'variants' => $item->variantValues
                ->map(fn ($v) => ['label' => optional($v->definition)->name, 'value' => $v->value])
                ->filter(fn ($v) => $v['label'])
                ->values()
                ->all(),
            'unit_price' => $unitPriceOverride ?? (float) $item->sell_price,
        ];
    }

    /**
     * @return array{columns: array<string, int>, unmatched: array<int, string>}
     */
    private function buildHeaderMap(Worksheet $sheet, string $identifierType): array
    {
        $byNormalized = [
            $this->normalize(self::IDENTIFIER_LABELS[$identifierType]) => 'identifier',
            $this->normalize(self::UNIT_PRICE_HEADER) => 'unit_price',
        ];

        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        $columns = [];
        $unmatched = [];

        for ($col = 1; $col <= $highestColumn; $col++) {
            $header = trim((string) $sheet->getCell([$col, 1])->getValue());
            if ($header === '') {
                continue;
            }

            $norm = $this->normalize($header);
            if (isset($byNormalized[$norm])) {
                $columns[$byNormalized[$norm]] = $col;
            } else {
                $unmatched[] = $header;
            }
        }

        return ['columns' => $columns, 'unmatched' => $unmatched];
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? ''));
    }
}
