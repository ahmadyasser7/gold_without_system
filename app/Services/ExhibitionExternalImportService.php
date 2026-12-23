<?php

namespace App\Services;

use App\Models\ExhibitionSupplier;
use App\Models\ProductCategory;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExhibitionExternalImportService
{
    private const FIXED_COLUMNS = [
        'الصنف' => 'category',
        'اسم القطعة' => 'name',
        'رقم إضافي' => 'extra_number',
        'رقم الموديل' => 'model_number',
        'العيار' => 'karat',
        'الوزن' => 'weight_g',
        'التكلفة' => 'cost_price',
        'سعر البيع بالمعرض' => 'exhibition_price',
        'اسم المورد' => 'supplier_name',
    ];

    /**
     * @return array{unmatched_columns: array<int, string>, rows: array<int, array>}
     */
    public function parse(UploadedFile $file, \App\Models\Exhibition $exhibition): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $categories = ProductCategory::where('is_active', true)->get()->keyBy(fn ($c) => $this->normalize($c->name));
        $suppliers = ExhibitionSupplier::where('exhibition_id', $exhibition->id)->get()->keyBy(fn ($s) => $this->normalize($s->name));

        $headerMap = $this->buildHeaderMap($sheet);
        $rows = [];
        $highestRow = $sheet->getHighestRow();

        for ($r = 2; $r <= $highestRow; $r++) {
            $rowData = [];
            foreach ($headerMap['fixed'] as $col => $field) {
                $raw = $sheet->getCell([$col, $r])->getCalculatedValue();
                $rowData[$field] = is_string($raw) ? trim($raw) : $raw;
            }

            $allEmpty = collect($rowData)->every(fn ($v) => $v === '' || $v === null);
            if ($allEmpty) {
                continue;
            }

            $errors = [];

            $categoryText = (string) ($rowData['category'] ?? '');
            $category = $categoryText !== '' ? $categories->get($this->normalize($categoryText)) : null;
            if ($categoryText === '') {
                $errors[] = 'الصنف مطلوب';
            } elseif (! $category) {
                $errors[] = 'الصنف "'.$categoryText.'" غير موجود';
            }

            $supplierText = (string) ($rowData['supplier_name'] ?? '');
            $supplier = $supplierText !== '' ? $suppliers->get($this->normalize($supplierText)) : null;
            if ($supplierText === '') {
                $errors[] = 'اسم المورد مطلوب';
            } elseif (! $supplier) {
                $errors[] = 'المورد "'.$supplierText.'" غير مسجّل بهذا المعرض';
            }

            $exhibitionPrice = $rowData['exhibition_price'] ?? null;
            if (! is_numeric($exhibitionPrice) || (float) $exhibitionPrice <= 0) {
                $errors[] = 'سعر البيع بالمعرض مطلوب ويجب أن يكون أكبر من صفر';
            }

            $rows[] = [
                'row_number' => $r,
                'category_id' => $category?->id,
                'category_text' => $categoryText,
                'exhibition_supplier_id' => $supplier?->id,
                'supplier_text' => $supplierText,
                'name' => (string) ($rowData['name'] ?? ''),
                'extra_number' => $this->nullableString($rowData['extra_number'] ?? null),
                'model_number' => $this->nullableString($rowData['model_number'] ?? null),
                'karat' => $this->nullableString($rowData['karat'] ?? null),
                'weight_g' => $this->nullableNumeric($rowData['weight_g'] ?? null),
                'cost_price' => $this->nullableNumeric($rowData['cost_price'] ?? null) ?? 0,
                'exhibition_price' => is_numeric($exhibitionPrice) ? (float) $exhibitionPrice : null,
                'quantity' => 1,
                'errors' => $errors,
            ];
        }

        return ['unmatched_columns' => $headerMap['unmatched'], 'rows' => $rows];
    }

    public function buildTemplate(\App\Models\Exhibition $exhibition): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('استيراد قطع خارجية');

        $headers = array_keys(self::FIXED_COLUMNS);
        foreach ($headers as $i => $header) {
            $sheet->setCellValue([$i + 1, 1], $header);
        }
        $sheet->getStyle([1, 1, count($headers), 1])->getFont()->setBold(true);
        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        $legend = $spreadsheet->createSheet();
        $legend->setTitle('الأصناف والموردون');
        $legend->setRightToLeft(true);
        $legend->setCellValue([1, 1], 'اسم الصنف');
        $legend->setCellValue([2, 1], 'اسم المورد المسجّل بالمعرض');
        $legend->getStyle([1, 1, 2, 1])->getFont()->setBold(true);

        $categories = ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        foreach ($categories as $i => $name) {
            $legend->setCellValue([1, $i + 2], $name);
        }
        $suppliers = ExhibitionSupplier::where('exhibition_id', $exhibition->id)->orderBy('name')->pluck('name');
        foreach ($suppliers as $i => $name) {
            $legend->setCellValue([2, $i + 2], $name);
        }
        $legend->getColumnDimensionByColumn(1)->setAutoSize(true);
        $legend->getColumnDimensionByColumn(2)->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /** @return array{fixed: array<int, string>, unmatched: array<int, string>} */
    private function buildHeaderMap(Worksheet $sheet): array
    {
        $fixedByNormalized = [];
        foreach (self::FIXED_COLUMNS as $arabic => $field) {
            $fixedByNormalized[$this->normalize($arabic)] = $field;
        }

        $highestColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $fixed = [];
        $unmatched = [];

        for ($col = 1; $col <= $highestColumn; $col++) {
            $header = trim((string) $sheet->getCell([$col, 1])->getValue());
            if ($header === '') {
                continue;
            }
            $norm = $this->normalize($header);

            if (isset($fixedByNormalized[$norm])) {
                $fixed[$col] = $fixedByNormalized[$norm];
            } else {
                $unmatched[] = $header;
            }
        }

        return ['fixed' => $fixed, 'unmatched' => $unmatched];
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? ''));
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function nullableNumeric(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
