<?php

namespace Tests\Feature;

use App\Models\ProductCategory;
use App\Services\PurchaseLineExcelImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PurchaseLineExcelImportTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_covers_condition_description_and_image_columns_and_round_trips(): void
    {
        ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $service = app(PurchaseLineExcelImportService::class);

        $headers = $this->headers($service->buildTemplate());
        $this->assertContains('الحالة', $headers);
        $this->assertContains('الوصف', $headers);
        $this->assertContains('صورة القطعة', $headers);
        // نسبة الربح لسند العرض فقط
        $this->assertNotContains('نسبة مشاركة الربح', $headers);
        $this->assertContains('نسبة مشاركة الربح', $this->headers($service->buildTemplate(withProfitShare: true)));

        $spreadsheet = $service->buildTemplate(withProfitShare: true);
        $sheet = $spreadsheet->getSheet(0);
        $row = array_flip($this->headers($spreadsheet));
        foreach (['الصنف' => 'ذهب', 'اسم القطعة' => 'خاتم', 'الوزن' => 5, 'الحالة' => 'مستعمل', 'التكلفة' => 100, 'نسبة مشاركة الربح' => 30, 'الوصف' => 'وصف القطعة'] as $title => $value) {
            $sheet->setCellValue([$row[$title] + 1, 2], $value);
        }
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        $result = $service->parse(new UploadedFile($path, 'lines.xlsx', null, null, true));
        @unlink($path);

        $line = $result['rows'][0] ?? $result[0];
        $this->assertSame('used', $line['condition']);
        $this->assertSame('وصف القطعة', $line['description']);
        $this->assertEquals(30, $line['profit_share_percent']);
        $this->assertSame([], $line['errors']);
    }

    public function test_required_columns_are_starred_and_optional_are_not(): void
    {
        $sheet = app(PurchaseLineExcelImportService::class)->buildTemplate(withProfitShare: true)->getSheet(0);
        $raw = [];
        for ($c = 1; ($v = (string) $sheet->getCell([$c, 1])->getValue()) !== ''; $c++) {
            $raw[] = $v;
        }
        $this->assertContains('الصنف *', $raw);
        $this->assertContains('التكلفة *', $raw);
        $this->assertContains('اسم القطعة', $raw);
        $this->assertContains('العيار', $raw);
        $this->assertCount(2, array_filter($raw, fn ($h) => str_ends_with($h, '*')));
    }

    public function test_category_column_has_dropdown_and_code_in_category_gives_clear_error(): void
    {
        ProductCategory::create(['name' => 'خاتم', 'code_prefix' => 'R', 'is_active' => true]);
        $service = app(PurchaseLineExcelImportService::class);

        $spreadsheet = $service->buildTemplate(withProfitShare: true);
        $sheet = $spreadsheet->getSheet(0);
        $validation = $sheet->getCell('A2')->getDataValidation();
        $this->assertSame('list', $validation->getType());
        $this->assertStringContainsString('الأصناف المتاحة', $validation->getFormula1());

        $row = array_flip($this->headers($spreadsheet));
        $sheet->setCellValue([$row['الصنف'] + 1, 2], 'CSP0001124');
        $sheet->setCellValue([$row['التكلفة'] + 1, 2], 100);
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $result = $service->parse(new UploadedFile($path, 'lines.xlsx', null, null, true));
        @unlink($path);

        $error = $result['rows'][0]['errors'][0] ?? '';
        $this->assertStringContainsString('CSP0001124', $error);
        $this->assertStringContainsString('خاتم', $error);
        $this->assertStringContainsString('رقم إضافي', $error);
    }

    private function headers($spreadsheet): array
    {
        $sheet = $spreadsheet->getSheet(0);
        $headers = [];
        $col = 1;
        while (($value = (string) $sheet->getCell([$col, 1])->getValue()) !== '') {
            $headers[] = rtrim($value, '* ');
            $col++;
        }

        return $headers;
    }
}
