<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExcelHelper
{
    public static function writeSheet(Worksheet $sheet, array $headers, array $rows): void
    {
        foreach ($headers as $i => $header) {
            $sheet->setCellValue([$i + 1, 1], $header);
        }
        $headerRange = [1, 1, count($headers), 1];
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('6B0F1A');
        $sheet->getStyle($headerRange)->getFont()->getColor()->setRGB('FFFFFF');

        foreach ($rows as $rowIndex => $row) {
            foreach (array_values($row) as $colIndex => $value) {
                $sheet->setCellValue([$colIndex + 1, $rowIndex + 2], is_float($value) ? round($value, 2) : $value);
            }
        }

        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
    }

    /**
     * @param  array<string, string>  $columnDefs  خريطة مرتّبة [مفتاح => عنوان العمود]
     * @param  iterable<array<string, mixed>>  $rows  كل صف مصفوفة مفتاحية بنفس مفاتيح $columnDefs
     * @param  ?array<int, string>  $selectedKeys  المفاتيح المطلوب تضمينها فقط، أو null/فارغة لتضمين الكل
     */
    public static function writeFilteredSheet(Worksheet $sheet, array $columnDefs, iterable $rows, ?array $selectedKeys): void
    {
        $keys = empty($selectedKeys) ? array_keys($columnDefs) : array_values(array_intersect(array_keys($columnDefs), $selectedKeys));
        if (empty($keys)) {
            $keys = array_keys($columnDefs);
        }

        $headers = array_map(fn ($k) => $columnDefs[$k], $keys);
        $dataRows = collect($rows)->map(fn ($row) => array_map(fn ($k) => $row[$k] ?? null, $keys))->all();

        self::writeSheet($sheet, $headers, $dataRows);
    }

    /**
     * @param  ?array<int, string>  $sections  أقسام (أوراق) التقرير المطلوب تضمينها فقط، أو null/فارغة لتضمين الكل
     */
    public static function sectionEnabled(?array $sections, string $key): bool
    {
        return empty($sections) || in_array($key, $sections, true);
    }
}
