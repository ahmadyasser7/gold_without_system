<?php

namespace App\Support;

class NumberToArabicWords
{
    private const ONES = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];

    private const TEENS = [
        'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر',
        'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر',
    ];

    private const TENS = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];

    private const HUNDREDS = [
        '', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة',
        'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة',
    ];

    public static function convert(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }

        $groups = [];
        $n = $number;
        while ($n > 0) {
            $groups[] = $n % 1000;
            $n = intdiv($n, 1000);
        }

        $scales = ['', 'ألف', 'مليون', 'مليار'];
        $parts = [];

        foreach (array_reverse(array_keys($groups)) as $i) {
            $group = $groups[$i];
            if ($group === 0) {
                continue;
            }

            $groupWords = self::convertGroup($group);
            $parts[] = $i > 0 ? self::withScale($group, $groupWords, $scales[$i]) : $groupWords;
        }

        return implode(' و', $parts);
    }

    public static function amountInWords(float $amount, string $currencyName = 'ريال سعودي', string $subunitName = 'هللة'): string
    {
        $integer = (int) floor($amount);
        $fraction = (int) round(($amount - $integer) * 100);

        $words = self::convert($integer).' '.$currencyName;

        if ($fraction > 0) {
            $words .= ' و'.self::convert($fraction).' '.$subunitName;
        }

        return $words.' فقط لا غير';
    }

    private static function convertGroup(int $group): string
    {
        $parts = [];

        $hundreds = intdiv($group, 100);
        $remainder = $group % 100;

        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }

        if ($remainder >= 10 && $remainder < 20) {
            $parts[] = self::TEENS[$remainder - 10];
        } elseif ($remainder > 0) {
            $ones = $remainder % 10;
            $tens = intdiv($remainder, 10);
            $onesWord = self::ONES[$ones];
            $tensWord = self::TENS[$tens];

            if ($onesWord !== '' && $tensWord !== '') {
                $parts[] = $onesWord.' و'.$tensWord;
            } else {
                $parts[] = $onesWord !== '' ? $onesWord : $tensWord;
            }
        }

        return implode(' و', $parts);
    }

    private static function withScale(int $group, string $groupWords, string $scale): string
    {
        if ($group === 1) {
            return $scale;
        }

        if ($group === 2) {
            return match ($scale) {
                'ألف' => 'ألفان',
                'مليون' => 'مليونان',
                default => 'ملياران',
            };
        }

        if ($group >= 3 && $group <= 10) {
            $pluralMap = ['ألف' => 'آلاف', 'مليون' => 'ملايين', 'مليار' => 'مليارات'];

            return $groupWords.' '.($pluralMap[$scale] ?? $scale);
        }

        return $groupWords.' '.$scale;
    }
}
