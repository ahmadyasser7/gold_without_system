<?php

namespace App\Support;

/**
 * سطر موحّد لأي مستند قابل للطباعة — يوحّد الشكل بين موديلات الأسطر المختلفة
 * (بعضها يحمل بيانات القطعة مباشرة قبل الترحيل، وبعضها يشير لقطعة مخزون حقيقية).
 */
class PrintableLine
{
    public function __construct(
        public readonly mixed $jewelryItem,
        public readonly float $unitPrice,
        public readonly float $lineTotal,
        public readonly int $qty = 1,
    ) {}
}
