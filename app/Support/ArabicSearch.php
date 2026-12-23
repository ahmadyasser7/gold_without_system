<?php

namespace App\Support;

/**
 * مساعد البحث الذكي في القوائم: تطبيع النص العربي كي يطابق «أحمد» و«احمد» و«ساعه» و«ساعة»، وتحويل الأرقام الهندية،
 * وتقسيم عبارة البحث إلى كلمات (كلها مطلوبة) مع مشغّلات مبلغ اختيارية مثل «>5000» و«<2000» و«=1500».
 */
final class ArabicSearch
{
    private const DIGITS = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'];

    public static function normalize(?string $text): string
    {
        $text = mb_strtolower(trim((string) $text));
        $text = strtr($text, self::DIGITS);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text); // تشكيل وتطويل
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ة' => 'ه', 'ک' => 'ك', 'ی' => 'ي']);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @return array{terms: array<int, string>, min: ?float, max: ?float, exact: ?float}
     */
    public static function parse(?string $query): array
    {
        $terms = [];
        $min = $max = $exact = null;

        foreach (preg_split('/\s+/u', self::normalize($query), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            if (preg_match('/^([<>=])(\d+(?:[.,]\d+)?)$/', $token, $m)) {
                $value = (float) str_replace(',', '.', $m[2]);
                match ($m[1]) {
                    '>' => $min = $value,
                    '<' => $max = $value,
                    default => $exact = $value,
                };

                continue;
            }
            $terms[] = $token;
        }

        return ['terms' => $terms, 'min' => $min, 'max' => $max, 'exact' => $exact];
    }

    /** هل يحوي النص المطبَّع كل الكلمات؟ */
    public static function matchesAll(string $haystack, array $terms): bool
    {
        foreach ($terms as $term) {
            if (! str_contains($haystack, $term)) {
                return false;
            }
        }

        return true;
    }
}
