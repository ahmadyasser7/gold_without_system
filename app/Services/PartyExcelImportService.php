<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\OpeningEntry;
use App\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PartyExcelImportService
{
    private const HEADERS = [
        'number' => 'رقم',
        'name' => 'الاسم',
        'phone' => 'الجوال',
        'email' => 'البريد الإلكتروني',
        'address' => 'العنوان',
        'commercial_register' => 'السجل التجاري',
        'tax_number' => 'الرقم الضريبي',
        'notes' => 'ملاحظات',
        'opening_balance' => 'الرصيد الافتتاحي',
    ];

    private const ALIASES = [
        'number' => ['رقم', 'رقم العميل', 'رقم المورد', 'id', 'number', 'customer number', 'supplier number'],
        'name' => ['الاسم', 'اسم العميل', 'اسم المورد', 'name', 'customer name', 'supplier name'],
        'phone' => ['الجوال', 'الهاتف', 'رقم الجوال', 'phone', 'mobile', 'telephone'],
        'email' => ['البريد الإلكتروني', 'البريد الالكتروني', 'ايميل', 'email', 'e-mail'],
        'address' => ['العنوان', 'address'],
        'commercial_register' => ['السجل التجاري', 'رقم السجل', 'commercial register', 'cr', 'commercial_register'],
        'tax_number' => ['الرقم الضريبي', 'tax number', 'vat', 'vat number', 'tax_number'],
        'notes' => ['ملاحظات', 'notes', 'note'],
        'opening_balance' => ['الرصيد الافتتاحي', 'رصيد افتتاحي', 'opening balance', 'opening_balance'],
    ];

    // ───────── معالج الاستيراد (V2): رفع ← مطابقة أعمدة ← معاينة ← اعتماد — يعيد استعمال نفس قواعد التحقق أعلاه ─────────

    public const WIZARD_MAX_ROWS = 500;

    /** @return array<string,string> حقل ← اسم عربي (لقائمة المطابقة) */
    public static function fieldLabels(): array
    {
        return self::HEADERS;
    }

    /**
     * يقرأ الورقة الأولى: صف العناوين + الصفوف (نصوص). يرجع أيضًا اقتراح مطابقة بالأسماء المعروفة (ALIASES).
     *
     * @return array{headers: array<int,string>, rows: array<int,array<int,?string>>, suggested: array<int,?string>, total: int}
     */
    public function readForWizard(string $path): array
    {
        $sheet = IOFactory::load($path)->getSheet(0);
        $cols = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $headers = [];
        $suggested = [];
        for ($c = 1; $c <= $cols; $c++) {
            $headers[] = (string) ($this->cellValue($sheet, $c, 1) ?? 'عمود '.$c);
            $suggested[] = $this->fieldForHeader($this->cellValue($sheet, $c, 1));
        }
        $rows = [];
        $highest = min($sheet->getHighestDataRow(), self::WIZARD_MAX_ROWS + 1);
        for ($r = 2; $r <= $highest; $r++) {
            $row = [];
            for ($c = 1; $c <= $cols; $c++) {
                $row[] = $this->cellValue($sheet, $c, $r);
            }
            if (array_filter($row, fn ($v) => $v !== null) !== []) {
                $rows[$r] = $row;
            }
        }

        return ['headers' => $headers, 'rows' => $rows, 'suggested' => $suggested, 'total' => $sheet->getHighestDataRow() - 1];
    }

    /**
     * يحلّل الصفوف بمطابقة أعمدة اختارها المستخدم ($mapping: فهرس العمود ← اسم الحقل) بنفس قواعد import():
     * أخطاء (تُستبعد)، مكرر (نفس الجوال أو الرقم الضريبي بالنظام أو بالملف → يُتخطّى)، جاهز.
     *
     * @param  array<int,array<int,?string>>  $rows  مفاتيحها أرقام صفوف الملف
     * @param  array<int|string,?string>  $mapping
     * @return array{items: array<int,array<string,mixed>>, ready: int, duplicate: int, error: int}
     */
    public function analyze(array $rows, array $mapping, string $type): array
    {
        $modelClass = $this->modelClass($type);
        $mapped = array_filter($mapping, fn ($f) => is_string($f) && isset(self::HEADERS[$f]));
        $existingPhones = $modelClass::withTrashed()->whereNotNull('phone')->pluck('phone')->map(fn ($p) => preg_replace('/\D+/', '', (string) $p))->filter()->flip();
        $existingTax = $modelClass::withTrashed()->whereNotNull('tax_number')->pluck('tax_number')->filter()->flip();
        $numbersInFile = [];
        $phonesInFile = [];
        $taxInFile = [];
        $items = [];
        $counts = ['ready' => 0, 'duplicate' => 0, 'error' => 0];

        foreach ($rows as $rowNumber => $cells) {
            $data = array_fill_keys(array_keys(self::HEADERS), null);
            foreach ($mapped as $col => $field) {
                $data[$field] = $cells[(int) $col] ?? null;
            }

            $errors = $this->validateRow($data);
            $number = $this->nullableInteger($data['number'] ?? null);
            if (($data['number'] ?? null) !== null && $number === null) {
                $errors[] = 'رقم السجل يجب أن يكون رقمًا صحيحًا.';
            }
            if ($number !== null) {
                if (isset($numbersInFile[$number])) {
                    $errors[] = "رقم {$number} مكرر داخل الملف.";
                }
                if ($modelClass::withTrashed()->where('number', $number)->exists()) {
                    $errors[] = "رقم {$number} موجود مسبقًا في النظام.";
                }
                $numbersInFile[$number] = true;
                $data['number'] = $number;
            } else {
                unset($data['number']);
            }
            $opening = $this->nullableFloat($data['opening_balance'] ?? null);
            if (($data['opening_balance'] ?? null) !== null && $opening === null) {
                $errors[] = 'الرصيد الافتتاحي يجب أن يكون رقمًا.';
            }
            if ($type === 'customer' && ($data['phone'] ?? null) === null) {
                $errors[] = 'الجوال مطلوب للعميل.';
            }

            $status = 'ready';
            $reason = null;
            if ($errors !== []) {
                $status = 'error';
                $reason = implode(' ', $errors);
            } else {
                $phone = isset($data['phone']) ? preg_replace('/\D+/', '', (string) $data['phone']) : null;
                $tax = $data['tax_number'] ?? null;
                if ($phone && (isset($existingPhones[$phone]) || isset($phonesInFile[$phone]))) {
                    $status = 'duplicate';
                    $reason = isset($existingPhones[$phone]) ? 'الجوال موجود مسبقًا في النظام.' : 'الجوال مكرر داخل الملف.';
                } elseif ($tax && (isset($existingTax[$tax]) || isset($taxInFile[$tax]))) {
                    $status = 'duplicate';
                    $reason = isset($existingTax[$tax]) ? 'الرقم الضريبي موجود مسبقًا في النظام.' : 'الرقم الضريبي مكرر داخل الملف.';
                }
                if ($status === 'ready') {
                    $phone && $phonesInFile[$phone] = true;
                    $tax && $taxInFile[$tax] = true;
                }
            }

            $counts[$status]++;
            $items[] = ['row' => $rowNumber, 'status' => $status, 'reason' => $reason, 'data' => $data, 'opening_balance' => $opening];
        }

        return ['items' => $items] + $counts;
    }

    /**
     * يعتمد الصفوف الجاهزة فقط (المكرر يُتخطّى والخاطئ يُستبعد) بعملية واحدة ومسودة رصيد افتتاحي واحدة — نفس سلوك import().
     *
     * @param  array<int,array<string,mixed>>  $items  ناتج analyze()['items']
     * @return array{created:int, skipped:int, errors:int, opening_balances_created:int}
     */
    public function commitAnalyzed(array $items, string $type): array
    {
        $modelClass = $this->modelClass($type);
        $ready = array_values(array_filter($items, fn ($i) => $i['status'] === 'ready'));
        $opening = 0;

        DB::transaction(function () use ($ready, $modelClass, $type, &$opening) {
            $lines = [];
            foreach ($ready as $item) {
                $model = $modelClass::create($this->payload($item['data'], $type));
                if ($item['opening_balance'] !== null && (float) $item['opening_balance'] !== 0.0) {
                    $lines[] = ['party_id' => $model->id, 'amount' => (float) $item['opening_balance']];
                }
            }
            if ($lines !== []) {
                $this->createOpeningEntryFromImport($lines, $type);
            }
            $opening = count($lines);
        });

        return [
            'created' => count($ready),
            'skipped' => count(array_filter($items, fn ($i) => $i['status'] === 'duplicate')),
            'errors' => count(array_filter($items, fn ($i) => $i['status'] === 'error')),
            'opening_balances_created' => $opening,
        ];
    }

    public function buildTemplate(string $type): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($type === 'supplier' ? 'استيراد الموردين' : 'استيراد العملاء');
        $sheet->setRightToLeft(true);

        $headers = array_values(self::HEADERS);
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            [
                '1001',
                $type === 'supplier' ? 'مورد مثال' : 'عميل مثال',
                '0500000000',
                'example@domain.com',
                'الرياض',
                '1010000000',
                '310000000000003',
                'يمكن حذف صف المثال قبل الرفع',
                '5000',
            ],
        ], null, 'A2');

        $this->styleTemplateSheet($sheet);
        $this->addInstructionsSheet($spreadsheet, $type);
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @return array{created:int, errors:array<int,string>}
     */
    public function import(UploadedFile $file, string $type): array
    {
        $modelClass = $this->modelClass($type);
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getSheet(0);
        $headerMap = $this->headerMap($sheet);

        if (! in_array('name', $headerMap, true)) {
            return [
                'created' => 0,
                'errors' => ['ملف Excel يجب أن يحتوي على عمود الاسم. حمّل القالب واستخدمه لتفادي اختلاف أسماء الأعمدة.'],
            ];
        }

        $rows = [];
        $errors = [];
        $numbersInFile = [];
        $highestRow = $sheet->getHighestDataRow();

        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $data = $this->rowData($sheet, $headerMap, $rowNumber);

            if ($this->isEmptyRow($data)) {
                continue;
            }

            $rowErrors = $this->validateRow($data);
            $number = $this->nullableInteger($data['number'] ?? null);

            if (($data['number'] ?? null) !== null && $number === null) {
                $rowErrors[] = 'رقم السجل يجب أن يكون رقمًا صحيحًا.';
            }

            if ($number !== null) {
                if (isset($numbersInFile[$number])) {
                    $rowErrors[] = "رقم {$number} مكرر داخل الملف.";
                }

                if ($modelClass::withTrashed()->where('number', $number)->exists()) {
                    $rowErrors[] = "رقم {$number} موجود مسبقًا في النظام.";
                }

                $numbersInFile[$number] = true;
                $data['number'] = $number;
            } else {
                unset($data['number']);
            }

            $openingBalance = $this->nullableFloat($data['opening_balance'] ?? null);
            if (($data['opening_balance'] ?? null) !== null && $openingBalance === null) {
                $rowErrors[] = 'الرصيد الافتتاحي يجب أن يكون رقمًا.';
            }

            if ($rowErrors !== []) {
                foreach ($rowErrors as $error) {
                    $errors[] = "الصف {$rowNumber}: {$error}";
                }

                continue;
            }

            $rows[] = [
                'payload' => $this->payload($data, $type),
                'opening_balance' => $openingBalance,
            ];
        }

        if ($rows === [] && $errors === []) {
            $errors[] = 'لم يتم العثور على أي صفوف قابلة للاستيراد داخل الملف.';
        }

        if ($errors !== []) {
            return ['created' => 0, 'errors' => [], 'opening_balances_created' => 0];
        }

        $openingBalanceCount = collect($rows)
            ->filter(fn ($row) => $row['opening_balance'] !== null && (float) $row['opening_balance'] !== 0.0)
            ->count();

        DB::transaction(function () use ($modelClass, $rows, $type) {
            $openingLines = [];

            foreach ($rows as $row) {
                $model = $modelClass::create($row['payload']);

                if ($row['opening_balance'] !== null && (float) $row['opening_balance'] !== 0.0) {
                    $openingLines[] = ['party_id' => $model->id, 'amount' => (float) $row['opening_balance']];
                }
            }

            if ($openingLines !== []) {
                $this->createOpeningEntryFromImport($openingLines, $type);
            }
        });

        return ['created' => count($rows), 'errors' => [], 'opening_balances_created' => $openingBalanceCount];
    }

    /**
     * يجمع كل الأرصدة الافتتاحية المستورَدة بملف واحد بمستند "رصيد افتتاحي" واحد كمسودة، تحتاج مراجعة وترحيل يدوي.
     *
     * @param  array<int, array{party_id:int, amount:float}>  $lines
     */
    public function createOpeningEntryFromImport(array $lines, string $type): void
    {
        $entryType = $type === 'supplier' ? 'suppliers' : 'customers';
        $naturalDirection = $entryType === 'customers' ? 'debit' : 'credit';
        $oppositeDirection = $naturalDirection === 'debit' ? 'credit' : 'debit';

        $entry = OpeningEntry::create([
            'entry_no' => OpeningEntry::nextNumber($entryType),
            'entry_type' => $entryType,
            'status' => 'draft',
            'notes' => 'مستورد تلقائيًا مع ملف استيراد '.($type === 'supplier' ? 'الموردين' : 'العملاء'),
            'created_by_employee_id' => current_employee()?->id,
        ]);

        foreach ($lines as $line) {
            $direction = $line['amount'] >= 0 ? $naturalDirection : $oppositeDirection;
            $amount = abs($line['amount']);

            $entry->lines()->create([
                'party_type' => $entryType === 'customers' ? 'customer' : 'supplier',
                'customer_id' => $entryType === 'customers' ? $line['party_id'] : null,
                'supplier_id' => $entryType === 'suppliers' ? $line['party_id'] : null,
                'debit' => $direction === 'debit' ? $amount : 0,
                'credit' => $direction === 'credit' ? $amount : 0,
            ]);
        }
    }

    private function styleTemplateSheet(Worksheet $sheet): void
    {
        $lastColumn = chr(ord('A') + count(self::HEADERS) - 1);
        $sheet->freezePane('A2');
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '6B0F1A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
        ]);
        $sheet->getStyle("A2:{$lastColumn}200")->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'E5E7EB']]],
        ]);

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setWidth($column === 'H' ? 34 : 22);
        }

        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getStyle('A:H')->getNumberFormat()->setFormatCode('@');
    }

    private function addInstructionsSheet(Spreadsheet $spreadsheet, string $type): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('التعليمات');
        $sheet->setRightToLeft(true);
        $sheet->fromArray([
            ['تعليمات الاستيراد'],
            ['- عمود الاسم مطلوب.'],
            ['- عمود الرقم اختياري؛ استخدمه إذا كان لديك رقم قديم من النظام السابق.'],
            ['- إذا تركت الرقم فارغًا سيقوم النظام بإنشاء رقم تلقائي.'],
            ['- لا تكرر الرقم داخل الملف، ولا تستخدم رقمًا موجودًا مسبقًا في النظام.'],
            ['- الصيغ المدعومة: xlsx, xls, csv.'],
            ['- احذف صف المثال قبل رفع الملف إذا لم تكن بحاجة له.'],
            ['- عمود "الرصيد الافتتاحي" اختياري: '.($type === 'supplier'
                ? 'رقم موجب يعني مبلغ نحن مدينون به لهذا المورد (دائن له)، ورقم سالب يعني العكس (نحن دائنون له/مدفوع مقدمًا).'
                : 'رقم موجب يعني مبلغ مستحق على هذا العميل لنا (مدين لنا)، ورقم سالب يعني العكس (رصيد له/دفع مقدمًا).')],
            ['- كل الأرصدة الافتتاحية المستوردة بهذا الملف تُجمع بمستند واحد "مسودة" بصفحة الرصيد الافتتاحي، وتحتاج مراجعة وترحيل يدوي.'],
            ['نوع الملف: '.($type === 'supplier' ? 'موردين' : 'عملاء')],
        ], null, 'A1');
        $sheet->getColumnDimension('A')->setWidth(90);
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '6B0F1A']],
        ]);
        $sheet->getStyle('A1:A10')->getAlignment()->setWrapText(true);
    }

    /**
     * @return class-string<Customer|Supplier>
     */
    private function modelClass(string $type): string
    {
        return $type === 'supplier' ? Supplier::class : Customer::class;
    }

    /**
     * @return array<int,string>
     */
    private function headerMap(Worksheet $sheet): array
    {
        $map = [];
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($column = 1; $column <= $highestColumn; $column++) {
            $value = $this->cellValue($sheet, $column, 1);
            $field = $this->fieldForHeader($value);

            if ($field !== null) {
                $map[$column] = $field;
            }
        }

        return $map;
    }

    private function fieldForHeader(?string $header): ?string
    {
        if ($header === null) {
            return null;
        }

        $normalized = $this->normalize($header);

        foreach (self::ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                if ($normalized === $this->normalize($alias)) {
                    return $field;
                }
            }
        }

        return null;
    }

    /**
     * @param array<int,string> $headerMap
     * @return array<string,string|null>
     */
    private function rowData(Worksheet $sheet, array $headerMap, int $rowNumber): array
    {
        $data = array_fill_keys(array_keys(self::HEADERS), null);

        foreach ($headerMap as $column => $field) {
            $data[$field] = $this->cellValue($sheet, $column, $rowNumber);
        }

        return $data;
    }

    private function cellValue(Worksheet $sheet, int $column, int $row): ?string
    {
        $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$row);
        $value = $cell->getDataType() === DataType::TYPE_NUMERIC
            ? $cell->getFormattedValue()
            : $cell->getCalculatedValue();

        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param array<string,string|null> $data
     */
    private function isEmptyRow(array $data): bool
    {
        foreach ($data as $value) {
            if ($value !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string,string|null> $data
     * @return array<int,string>
     */
    private function validateRow(array $data): array
    {
        $errors = [];

        if (($data['name'] ?? null) === null) {
            $errors[] = 'الاسم مطلوب.';
        }

        if (($data['name'] ?? null) !== null && mb_strlen((string) $data['name']) > 150) {
            $errors[] = 'الاسم يجب ألا يتجاوز 150 حرفًا.';
        }

        if (($data['phone'] ?? null) !== null && mb_strlen((string) $data['phone']) > 30) {
            $errors[] = 'الجوال يجب ألا يتجاوز 30 حرفًا.';
        }

        if (($data['email'] ?? null) !== null && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'البريد الإلكتروني غير صحيح.';
        }

        foreach (['address' => 255, 'commercial_register' => 50, 'tax_number' => 50, 'notes' => 1000] as $field => $max) {
            if (($data[$field] ?? null) !== null && mb_strlen((string) $data[$field]) > $max) {
                $errors[] = self::HEADERS[$field]." يجب ألا يتجاوز {$max} حرفًا.";
            }
        }

        return $errors;
    }

    private function nullableInteger(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $normalized = str_replace([',', '٬', ' '], '', $value);

        return ctype_digit($normalized) ? (int) $normalized : null;
    }

    private function nullableFloat(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $normalized = str_replace([',', '٬', ' '], '', $value);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function payload(array $data, string $type): array
    {
        $payload = array_filter([
            'number' => $data['number'] ?? null,
            'name' => $data['name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'commercial_register' => $data['commercial_register'] ?? null,
            'tax_number' => $data['tax_number'] ?? null,
            'notes' => $data['notes'] ?? null,
        ], fn ($value) => $value !== null);

        if ($type === 'customer') {
            $payload['source'] = 'excel';
        }

        return $payload;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['أ', 'إ', 'آ'], 'ا', $value);
        $value = str_replace(['ة', '_', '-'], ['ه', ' ', ' '], $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
