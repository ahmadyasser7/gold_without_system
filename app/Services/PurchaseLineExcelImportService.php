<?php

namespace App\Services;

use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Support\ImageCompressor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PurchaseLineExcelImportService
{
    /** @var array<string, string> عمود الإكسل (بالعربي) => اسم الحقل */
    private const FIXED_COLUMNS = [
        'الصنف' => 'category',
        'اسم القطعة' => 'name',
        'رقم إضافي' => 'extra_number',
        'رقم الموديل' => 'model_number',
        'العيار' => 'karat',
        'النقاء' => 'purity',
        'اللون' => 'color',
        'الوزن' => 'weight_g',
        'الحالة' => 'condition',
        'التكلفة' => 'cost',
        'التكلفة الإضافية' => 'additional_cost',
        'سعر البيع' => 'sell_price',
        'سعر الكرت' => 'card_price',
        'نسبة مشاركة الربح' => 'profit_share_percent',
        'الوصف' => 'description',
    ];

    /**
     * عمود الصورة: مكانه المخصّص لإدراج صورة القطعة داخل الخلية. الصور بالإكسل ليست قيمة خلية
     * بل رسومات (drawings) مرتبطة بإحداثية — لذلك يُقرأ المحتوى من getDrawingCollection حسب رقم
     * الصف (أي عمود)، والعمود هنا للتنظيم ولمنع إدراجه بقائمة "أعمدة غير معروفة".
     */
    private const IMAGE_COLUMN = 'صورة القطعة';

    /** @var array<string, string> نص الحالة بالإكسل => القيمة المخزّنة */
    private const CONDITION_MAP = [
        'جديد' => 'new',
        'جديدة' => 'new',
        'new' => 'new',
        'مستعمل' => 'used',
        'مستعملة' => 'used',
        'used' => 'used',
    ];

    /** الحقول الإجبارية — تُعلَّم بنجمة (*) في عناوين القالب. */
    private const REQUIRED_FIELDS = ['category', 'cost'];

    private const NUMERIC_FIELDS = ['weight_g', 'cost', 'additional_cost', 'sell_price', 'card_price', 'profit_share_percent'];

    /** عدد صفوف القالب المُجهّزة مسبقًا (ارتفاع صف يسع صورة + قائمة منسدلة للحالة). */
    private const TEMPLATE_HINT_ROWS = 200;

    public function parse(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $categories = ProductCategory::where('is_active', true)->get()->keyBy(fn ($c) => $this->normalize($c->name));
        $variantDefinitions = ProductVariantDefinition::where('is_active', true)->get()->keyBy(fn ($vd) => $this->normalize($vd->name));

        $headerMap = $this->buildHeaderMap($sheet, $variantDefinitions);
        $imagesByRow = $this->extractImagesByRow($sheet);

        $importToken = (string) Str::uuid();
        $rows = [];
        $highestRow = $sheet->getHighestRow();

        for ($r = 2; $r <= $highestRow; $r++) {
            $rowData = [];
            foreach ($headerMap['fixed'] as $col => $field) {
                $raw = $sheet->getCell([$col, $r])->getCalculatedValue();
                $rowData[$field] = is_string($raw) ? trim($raw) : $raw;
            }

            $variants = [];
            foreach ($headerMap['variants'] as $col => $variantDef) {
                $raw = $sheet->getCell([$col, $r])->getCalculatedValue();
                $value = is_string($raw) ? trim($raw) : $raw;
                if ($value === '' || $value === null) {
                    continue;
                }
                if ($variantDef->value_type === 'number' && is_numeric($value) && (float) $value === 0.0) {
                    continue;
                }
                $variants[] = [
                    'variant_definition_id' => $variantDef->id,
                    'name' => $variantDef->name,
                    'value' => $value,
                ];
            }

            $allEmpty = collect($rowData)->every(fn ($v) => $v === '' || $v === null);
            if ($allEmpty && $variants === [] && ! isset($imagesByRow[$r])) {
                continue;
            }

            $errors = [];

            $categoryText = (string) ($rowData['category'] ?? '');
            $category = $categoryText !== '' ? $this->matchCategory($categories, $categoryText) : null;
            if ($categoryText === '') {
                $errors[] = 'الصنف مطلوب';
            } elseif (! $category) {
                $errors[] = 'الصنف "'.$categoryText.'" غير موجود بقائمة الأصناف — اكتب اسم الصنف (مثل: خاتم) وليس كود القطعة، وكود القطعة ضعه في "رقم إضافي". الأصناف المتاحة: '
                    .($categories->isEmpty() ? 'لا يوجد (أضف أصنافًا لمساحة العمل أولًا)' : $categories->map(fn ($c) => $c->name)->implode('، '));
            }

            $cost = $rowData['cost'] ?? '';
            if ($cost === '' || $cost === null || ! is_numeric($cost) || (float) $cost <= 0) {
                $errors[] = 'التكلفة مطلوبة ويجب أن تكون رقمًا أكبر من صفر';
            }

            $conditionText = trim((string) ($rowData['condition'] ?? ''));
            $condition = $conditionText === ''
                ? 'new'
                : (self::CONDITION_MAP[mb_strtolower($conditionText)] ?? null);
            if ($condition === null) {
                $errors[] = 'الحالة "'.$conditionText.'" غير معروفة — اكتب "جديد" أو "مستعمل"';
                $condition = 'new';
            }

            $profitShare = $this->nullableNumeric($rowData['profit_share_percent'] ?? null);
            if ($profitShare !== null && ($profitShare < 0 || $profitShare > 100)) {
                $errors[] = 'نسبة مشاركة الربح يجب أن تكون بين 0 و100';
                $profitShare = null;
            }

            $imagePath = isset($imagesByRow[$r])
                ? $this->compressAndStore($imagesByRow[$r], $importToken, $r)
                : null;

            $rows[] = [
                'row_number' => $r,
                'category_id' => $category?->id,
                'category_text' => $categoryText,
                'name' => $this->nullableString($rowData['name'] ?? null),
                'extra_number' => $this->nullableString($rowData['extra_number'] ?? null),
                'model_number' => $this->nullableString($rowData['model_number'] ?? null),
                'karat' => $this->nullableString($rowData['karat'] ?? null),
                'purity' => $this->nullableString($rowData['purity'] ?? null),
                'color' => $this->nullableString($rowData['color'] ?? null),
                'weight_g' => $this->nullableNumeric($rowData['weight_g'] ?? null),
                'cost' => is_numeric($cost) ? (float) $cost : null,
                'additional_cost' => $this->nullableNumeric($rowData['additional_cost'] ?? null) ?? 0,
                'sell_price' => $this->nullableNumeric($rowData['sell_price'] ?? null),
                'card_price' => $this->nullableNumeric($rowData['card_price'] ?? null),
                'condition' => $condition,
                'description' => $this->nullableString($rowData['description'] ?? null),
                'profit_share_percent' => $profitShare,
                'variants' => $variants,
                'image_path' => $imagePath,
                'errors' => $errors,
            ];
        }

        return [
            'import_token' => $importToken,
            'unmatched_columns' => $headerMap['unmatched'],
            'rows' => $rows,
        ];
    }

    /**
     * ينظّف مجلدات الصور المؤقتة (import-tmp/{token}) بعد نقل الصور المُستخدمة فعليًا للسطور.
     *
     * @param  array<int, array>  $lines
     */
    public function cleanupTempDirs(array $lines): void
    {
        collect($lines)
            ->pluck('pending_image_path')
            ->filter()
            ->map(fn ($path) => dirname($path))
            ->unique()
            ->each(fn ($dir) => Storage::disk('public')->deleteDirectory($dir));
    }

    /**
     * قالب الاستيراد: كل حقول القطعة + عمود مخصّص لصورة القطعة + عمود لكل متغيّر مُعرّف.
     *
     * @param  bool  $withProfitShare  عمود نسبة مشاركة الربح — سندات العرض فقط (لا معنى له بفاتورة شراء)
     */
    public function buildTemplate(bool $withProfitShare = false): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('استيراد القطع');

        $variantNames = ProductVariantDefinition::where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')->pluck('name')->all();

        $fixedHeaders = array_keys(self::FIXED_COLUMNS);
        if (! $withProfitShare) {
            $fixedHeaders = array_values(array_filter(
                $fixedHeaders,
                fn ($header) => self::FIXED_COLUMNS[$header] !== 'profit_share_percent',
            ));
        }
        $headers = array_merge($fixedHeaders, $variantNames, [self::IMAGE_COLUMN]);
        $imageColumn = count($headers);

        // الأعمدة الإجبارية تظهر بنجمة بالعنوان (الاستيراد يتجاهل النجمة عند قراءة العناوين).
        foreach ($headers as $i => $header) {
            $isRequired = in_array(self::FIXED_COLUMNS[$header] ?? null, self::REQUIRED_FIELDS, true);
            $sheet->setCellValue([$i + 1, 1], $isRequired ? $header.' *' : $header);
        }

        $headerStyle = $sheet->getStyle([1, 1, count($headers), 1]);
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF7F1D2D');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->freezePane('A2');

        foreach (range(1, count($headers) - 1) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        // عمود الصورة: عرض وارتفاع صفوف يكفيان لعرض صورة مدرجة داخل الخلية.
        $sheet->getColumnDimensionByColumn($imageColumn)->setWidth(22);
        foreach (range(2, self::TEMPLATE_HINT_ROWS + 1) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(80);
        }

        $conditionIndex = array_search('الحالة', $headers, true);
        if ($conditionIndex !== false) {
            $letter = Coordinate::stringFromColumnIndex($conditionIndex + 1);
            for ($row = 2; $row <= self::TEMPLATE_HINT_ROWS + 1; $row++) {
                $sheet->getCell($letter.$row)->getDataValidation()
                    ->setType(DataValidation::TYPE_LIST)
                    ->setErrorStyle(DataValidation::STYLE_INFORMATION)
                    ->setAllowBlank(true)
                    ->setShowDropDown(true)
                    ->setFormula1('"جديد,مستعمل"');
            }
        }

        $this->addInstructionsSheet($spreadsheet, $fixedHeaders, $variantNames);

        $legend = $spreadsheet->createSheet();
        $legend->setTitle('الأصناف المتاحة');
        $legend->setRightToLeft(true);
        $legend->setCellValue([1, 1], 'اسم الصنف (اكتبه بالضبط بعمود الصنف)');
        $legend->getStyle([1, 1, 1, 1])->getFont()->setBold(true);
        $categories = ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        foreach ($categories as $i => $name) {
            $legend->setCellValue([1, $i + 2], $name);
        }
        if ($categories->isEmpty()) {
            $legend->setCellValue([1, 2], 'لا توجد أصناف فعّالة في مساحة العمل الحالية — أضف الأصناف من إعدادات الأصناف ثم نزّل القالب من جديد.');
        }
        $legend->getColumnDimensionByColumn(1)->setAutoSize(true);

        // عمود «الصنف»: قائمة منسدلة من الأصناف المتاحة، فلا يُكتب كود القطعة بالخطأ مكان اسم الصنف.
        $categoryIndex = array_search('الصنف', $headers, true);
        if ($categoryIndex !== false && $categories->isNotEmpty()) {
            $letter = Coordinate::stringFromColumnIndex($categoryIndex + 1);
            $lastLegendRow = $categories->count() + 1;
            for ($row = 2; $row <= self::TEMPLATE_HINT_ROWS + 1; $row++) {
                $sheet->getCell($letter.$row)->getDataValidation()
                    ->setType(DataValidation::TYPE_LIST)
                    ->setErrorStyle(DataValidation::STYLE_STOP)
                    ->setAllowBlank(true)
                    ->setShowDropDown(false)
                    ->setShowErrorMessage(true)
                    ->setErrorTitle('الصنف غير معروف')
                    ->setError('اختر اسم الصنف من القائمة (ورقة «الأصناف المتاحة») — وليس كود القطعة. كود القطعة ضعه في عمود «رقم إضافي».')
                    ->setFormula1("'الأصناف المتاحة'!\$A\$2:\$A\${$lastLegendRow}");
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * ورقة "التعليمات": شرح كل عمود (إجباري/اختياري + مثال) وطريقة إدراج صورة القطعة.
     *
     * @param  array<int, string>  $fixedHeaders
     * @param  array<int, string>  $variantNames
     */
    private function addInstructionsSheet(Spreadsheet $spreadsheet, array $fixedHeaders, array $variantNames): void
    {
        $guide = [
            'الصنف' => ['إجباري', 'اسم الصنف (مثل: خاتم) كما هو بورقة "الأصناف المتاحة" بالضبط — اختره من القائمة المنسدلة. ليس كود القطعة؛ الكود ضعه في "رقم إضافي"'],
            'اسم القطعة' => ['اختياري', 'مثال: خاتم سوليتير'],
            'رقم إضافي' => ['اختياري', 'رقم مرجعي عندك للقطعة'],
            'رقم الموديل' => ['اختياري', 'مثال: RM-1204'],
            'العيار' => ['اختياري', 'مثال: 21'],
            'النقاء' => ['اختياري', 'للأحجار — مثال: VS1'],
            'اللون' => ['اختياري', 'مثال: أبيض أو D'],
            'الوزن' => ['اختياري', 'بالجرام — مثال: 12.350'],
            'الحالة' => ['اختياري', 'جديد أو مستعمل (الافتراضي: جديد)'],
            'التكلفة' => ['إجباري', 'رقم أكبر من صفر'],
            'التكلفة الإضافية' => ['اختياري', 'مصاريف تُضاف لتكلفة القطعة (الافتراضي: 0)'],
            'سعر البيع' => ['اختياري', 'يُحسب تلقائيًا بالشاشة لو تُرك فارغًا'],
            'سعر الكرت' => ['اختياري', 'يُحسب تلقائيًا بالشاشة لو تُرك فارغًا'],
            'نسبة مشاركة الربح' => ['اختياري', 'نسبة مالك القطعة من الربح — رقم بين 0 و100'],
            'الوصف' => ['اختياري', 'وصف مختصر للقطعة'],
        ];

        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('التعليمات');
        $sheet->setRightToLeft(true);

        $sheet->setCellValue([1, 1], 'العمود');
        $sheet->setCellValue([2, 1], 'إجباري؟');
        $sheet->setCellValue([3, 1], 'الشرح');
        $headerStyle = $sheet->getStyle([1, 1, 3, 1]);
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF7F1D2D');

        $row = 2;
        foreach ($fixedHeaders as $header) {
            [$required, $note] = $guide[$header] ?? ['اختياري', ''];
            $sheet->setCellValue([1, $row], $header);
            $sheet->setCellValue([2, $row], $required);
            $sheet->setCellValue([3, $row], $note);
            $row++;
        }

        foreach ($variantNames as $variant) {
            $sheet->setCellValue([1, $row], $variant);
            $sheet->setCellValue([2, $row], 'اختياري');
            $sheet->setCellValue([3, $row], 'متغيّر — اكتب قيمته للقطعة، واتركه فارغًا لو ما ينطبق');
            $row++;
        }

        $sheet->setCellValue([1, $row], self::IMAGE_COLUMN);
        $sheet->setCellValue([2, $row], 'اختياري');
        $sheet->setCellValue([3, $row], 'أدرج الصورة داخل خلية هذا العمود بصف القطعة: إدراج ← صور ← ضعها فوق الخلية. صورة واحدة لكل صف، وتُرفع مع القطعة تلقائيًا.');
        $row += 2;

        foreach ([
            'كل صف = قطعة واحدة. لا تحذف صف العناوين ولا تغيّر أسماء الأعمدة.',
            'الأعمدة التي عليها نجمة (*) في صف العناوين إجبارية، وبقية الأعمدة اختيارية.',
            'عمود "الصنف" = نوع القطعة (خاتم، تعليقة…) من القائمة المنسدلة، وليس كود القطعة. لو القائمة فارغة فمساحة العمل ما فيها أصناف فعّالة — أضفها أولًا ثم نزّل القالب من جديد.',
            'المستودع يُختار مرة واحدة بشاشة الاستيراد لكل قطع الملف — ما فيه عمود له.',
            'أي عمود إضافي غير معروف يُتجاهل ويظهر لك تنبيه به بعد الرفع.',
            'بعد الرفع تقدر تراجع وتعدّل كل قطعة بالشاشة قبل الحفظ.',
        ] as $line) {
            $sheet->setCellValue([1, $row], '• '.$line);
            $row++;
        }

        foreach ([1, 2] as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        $sheet->getColumnDimensionByColumn(3)->setWidth(70);
    }

    /**
     * @return array{fixed: array<int, string>, variants: array<int, ProductVariantDefinition>, unmatched: array<int, string>}
     */
    private function buildHeaderMap(Worksheet $sheet, Collection $variantDefinitions): array
    {
        $fixedByNormalized = [];
        foreach (self::FIXED_COLUMNS as $arabic => $field) {
            $fixedByNormalized[$this->normalize($arabic)] = $field;
        }

        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        $fixed = [];
        $variants = [];
        $unmatched = [];

        for ($col = 1; $col <= $highestColumn; $col++) {
            // نجمة الإجباري بالعنوان ("الصنف *") ليست جزءًا من اسم العمود.
            $header = trim(rtrim(trim((string) $sheet->getCell([$col, 1])->getValue()), "* \t"));
            if ($header === '') {
                continue;
            }
            $norm = $this->normalize($header);

            if ($norm === $this->normalize(self::IMAGE_COLUMN)) {
                continue;
            }

            if (isset($fixedByNormalized[$norm])) {
                $fixed[$col] = $fixedByNormalized[$norm];

                continue;
            }

            $variantDef = $variantDefinitions->get($norm);
            if ($variantDef) {
                $variants[$col] = $variantDef;

                continue;
            }

            $unmatched[] = $header;
        }

        return ['fixed' => $fixed, 'variants' => $variants, 'unmatched' => $unmatched];
    }

    /** @return array<int, string> */
    private function extractImagesByRow(Worksheet $sheet): array
    {
        $imagesByRow = [];

        foreach ($sheet->getDrawingCollection() as $drawing) {
            preg_match('/(\d+)/', $drawing->getCoordinates(), $m);
            $row = (int) ($m[1] ?? 0);
            if ($row <= 1) {
                continue;
            }

            $content = null;

            if ($drawing instanceof MemoryDrawing) {
                $gd = $drawing->getImageResource();
                if ($gd) {
                    ob_start();
                    imagepng($gd);
                    $content = ob_get_clean();
                }
            } elseif ($drawing instanceof Drawing) {
                $content = @file_get_contents($drawing->getPath()) ?: null;
            }

            if ($content !== null) {
                $imagesByRow[$row] = $content;
            }
        }

        return $imagesByRow;
    }

    private function compressAndStore(string $content, string $importToken, int $row): string
    {
        $relativePath = "import-tmp/{$importToken}/row-{$row}.jpg";
        $fullPath = storage_path('app/public/'.$relativePath);
        if (! is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        file_put_contents($fullPath, ImageCompressor::compress($content, 1200, 75));

        return $relativePath;
    }

    /**
     * يطابق نص الصنف بالإكسل مع قائمة الأصناف، مع محاولة إزالة "أل" التعريف
     * كخطوة احتياطية لو المطابقة المباشرة فشلت (نمط شائع بملفات الإكسل: "الخواتم" بدل "خواتم").
     */
    private function matchCategory(Collection $categories, string $categoryText): ?ProductCategory
    {
        $normalized = $this->normalize($categoryText);

        $category = $categories->get($normalized);
        if ($category) {
            return $category;
        }

        if (Str::startsWith($normalized, 'ال') && mb_strlen($normalized) > 2) {
            $category = $categories->get(mb_substr($normalized, 2));
        }

        return $category;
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
