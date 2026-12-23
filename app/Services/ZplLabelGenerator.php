<?php

namespace App\Services;

use App\Models\CardDesign;
use Illuminate\Support\Collection;

/**
 * يحوّل عناصر تصميم كرت (App\Models\CardDesign::elements()، نفس البيانات اللي يستخدمها مسار
 * الطباعة بـHTML بـprint/card-tags.blade.php) لأوامر ZPL خام تُرسل مباشرة لطابعة ليبل حرارية
 * (زيبرا) عبر Zebra Browser Print، بدل مربع طباعة المتصفح.
 *
 * قيدان فعليان من الطابعة نفسها (وليس نقص هنا):
 * - أبيض/أسود فقط — ألوان props.color/background_color بالتصميم تُتجاهل.
 * - الخطوط المُدمجة بالطابعة (^A0) لاتينية فقط؛ نصوص عربية (اسم القطعة، الوصف...) تحتاج
 *   تحميل خط TrueType عربي على الطابعة (^A@) — خارج نطاق النسخة الأولى. الحقول الرقمية/اللاتينية
 *   (الكود، الوزن، السعر) تطبع بشكل سليم بدون هذي الخطوة.
 */
class ZplLabelGenerator
{
    public function generateForItem(CardDesign $design, array $elements, array $fieldValues, int $dpi): string
    {
        $widthDots = $this->mmToDots((float) $design->width_mm, $dpi);
        $heightDots = $this->mmToDots((float) $design->height_mm, $dpi);

        $zpl = "^XA\n^CI28\n^PW{$widthDots}\n^LL{$heightDots}\n";

        foreach ($elements as $element) {
            $zpl .= $this->renderElement($element, $fieldValues, $dpi);
        }

        return $zpl."^XZ\n";
    }

    /**
     * @param  Collection<int, \App\Models\JewelryItem>  $items
     * @param  array<int, array<string, string>>  $itemFieldValues  مفتاحها item->id
     */
    public function generateBatch(CardDesign $design, array $elements, Collection $items, array $itemFieldValues, int $dpi): string
    {
        $zpl = '';
        foreach ($items as $item) {
            $zpl .= $this->generateForItem($design, $elements, $itemFieldValues[$item->id] ?? [], $dpi);
        }

        return $zpl;
    }

    private function renderElement(array $element, array $values, int $dpi): string
    {
        $props = $element['props'] ?? [];
        $x = $this->mmToDots((float) $element['x'], $dpi);
        $y = $this->mmToDots((float) $element['y'], $dpi);
        $width = $this->mmToDots((float) $element['width'], $dpi);
        $height = $this->mmToDots((float) $element['height'], $dpi);

        return match ($element['type']) {
            'text' => $this->renderText($x, $y, $width, (string) ($props['content'] ?? ''), $props, $dpi),
            'dynamic_text' => $this->renderDynamicText($x, $y, $width, $props, $values, $dpi),
            'rectangle' => $this->renderRectangle($x, $y, $width, $height, $props, $dpi),
            'line' => $this->renderLine($x, $y, $width, $props, $dpi),
            'barcode' => $this->renderBarcode($x, $y, $height, $props, $values),
            'qr_code' => $this->renderQrCode($x, $y, $width, $props, $values),
            default => '',
        };
    }

    private function renderText(int $x, int $y, int $width, string $text, array $props, int $dpi): string
    {
        if ($text === '') {
            return '';
        }

        $fontHeight = $this->pxToDots((float) ($props['font_size'] ?? 10), $dpi);
        $align = $this->zplAlign((string) ($props['text_align'] ?? 'right'));

        return "^FO{$x},{$y}^A0N,{$fontHeight},{$fontHeight}^FB{$width},1,0,{$align},0^FD".$this->escape($text)."^FS\n";
    }

    private function renderDynamicText(int $x, int $y, int $width, array $props, array $values, int $dpi): string
    {
        $fieldKey = $props['field_key'] ?? null;
        $raw = $fieldKey ? (string) ($values[$fieldKey] ?? '') : '';
        $text = $raw === '' ? (string) ($props['fallback_text'] ?? '') : ($props['prefix'] ?? '').$raw.($props['suffix'] ?? '');

        if ($text === '' && ($props['hide_if_empty'] ?? false)) {
            return '';
        }

        return $this->renderText($x, $y, $width, $text, $props, $dpi);
    }

    private function renderRectangle(int $x, int $y, int $width, int $height, array $props, int $dpi): string
    {
        $hasFill = ! empty($props['background_color']) && $props['background_color'] !== 'transparent';
        $borderWidth = $this->pxToDots((float) ($props['border_width'] ?? 1), $dpi);

        $thickness = $hasFill ? max((int) (min($width, $height) / 2), 1) : max($borderWidth, 1);

        return "^FO{$x},{$y}^GB{$width},{$height},{$thickness},B,0^FS\n";
    }

    private function renderLine(int $x, int $y, int $width, array $props, int $dpi): string
    {
        $thickness = max($this->mmToDots((float) ($props['thickness'] ?? 1), $dpi), 1);

        return "^FO{$x},{$y}^GB{$width},{$thickness},{$thickness},B,0^FS\n";
    }

    private function renderBarcode(int $x, int $y, int $height, array $props, array $values): string
    {
        $fieldKey = $props['field_key'] ?? null;
        $value = $fieldKey ? (string) ($values[$fieldKey] ?? '') : '';
        if ($value === '') {
            return '';
        }

        $height = max($height, 20);

        return "^FO{$x},{$y}^BY2,3,{$height}^BCN,{$height},Y,N,N^FD".$this->escape($value)."^FS\n";
    }

    private function renderQrCode(int $x, int $y, int $width, array $props, array $values): string
    {
        $fieldKey = $props['field_key'] ?? null;
        $value = $fieldKey ? (string) ($values[$fieldKey] ?? '') : '';
        if ($value === '') {
            return '';
        }

        $magnification = max(1, min(10, (int) round($width / 25)));

        return "^FO{$x},{$y}^BQN,2,{$magnification}^FDQA,".$this->escape($value)."^FS\n";
    }

    private function zplAlign(string $textAlign): string
    {
        return match ($textAlign) {
            'center' => 'C',
            'left' => 'L',
            default => 'R',
        };
    }

    /**
     * يزيل الأحرف اللي لها معنى خاص بأوامر ZPL (^ و~) عشان ما تكسر الأمر، ويستبدل الأسطر
     * الجديدة بمسافة لأن ^FD تتوقع سطر واحد.
     */
    private function escape(string $text): string
    {
        return str_replace(["\r\n", "\n", "\r", '^', '~'], ' ', $text);
    }

    private function mmToDots(float $mm, int $dpi): int
    {
        return (int) round($mm * $dpi / 25.4);
    }

    private function pxToDots(float $px, int $dpi): int
    {
        return max((int) round($px * $dpi / 96), 1);
    }
}
