<?php

namespace App\Support;

/**
 * النصوص الثابتة داخل الطباعة (تسميات الإجماليات والدفع والتواقيع...) القابلة للتعديل من «تخصيص الطباعة».
 * كل نص يُحفظ بمفتاح config باسم lbl_{key}، والفارغ يعني «استخدم النص الافتراضي».
 */
class PrintLabels
{
    public const PREFIX = 'lbl_';

    /** @var array<string, array{0: string, 1: string}> المفتاح => [الوصف في المحرر، الافتراضي] */
    private const SALES = [
        'total_words' => ['عبارة الإجمالي كتابةً', 'إجمالي الفاتورة'],
        'before_tax' => ['الإجمالي قبل الضريبة', 'الإجمالي قبل الضريبة'],
        'exhibition_commission' => ['عمولة المعرض', 'عمولة المعرض'],
        'commission_tax' => ['ضريبة العمولة', 'ضريبة العمولة'],
        'total_tax' => ['إجمالي الضريبة', 'إجمالي الضريبة'],
        'grand_total' => ['الإجمالي بعد الضريبة', 'الإجمالي بعد الضريبة'],
        'payment_method' => ['طريقة الدفع', 'طريقة الدفع'],
        'payment_mixed' => ['كلمة «مختلط»', 'مختلط'],
        'paid' => ['المدفوع', 'المدفوع'],
        'remaining' => ['المتبقي', 'المتبقي'],
        'notes' => ['الملاحظات', 'ملاحظات'],
        'signature' => ['التوقيع', 'التوقيع'],
        'created_by' => ['بواسطة', 'بواسطة'],
    ];

    /** @return array<string, array{0: string, 1: string}> */
    public static function definitionsFor(string $type): array
    {
        if (! PrintDocumentTypes::usesSalesLayout($type)) {
            return [];
        }

        $labels = self::SALES;
        if ($type === 'price_quote') {
            $labels['total_words'][1] = 'إجمالي العرض';
        }

        return $labels;
    }

    /** قيم فارغة لكل المفاتيح — تدخل في defaultConfig ليتعرف عليها التحقق والدمج. */
    public static function emptyDefaults(): array
    {
        $out = [];
        foreach (self::SALES as $key => $_) {
            $out[self::PREFIX.$key] = '';
        }

        return $out;
    }

    /** النص المخصّص إن وُجد وإلا الافتراضي. */
    public static function get(array $config, string $key, string $default): string
    {
        $value = trim((string) ($config[self::PREFIX.$key] ?? ''));

        return $value !== '' ? $value : $default;
    }
}
