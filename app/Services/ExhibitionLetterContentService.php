<?php

namespace App\Services;

use App\Models\Exhibition;
use App\Models\ExhibitionProduct;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * يبني نص خطابات الجمارك/المباحث من قالب ثابت + متغيرات — بدون أي استدعاء ذكاء
 * اصطناعي، مطابق حرفيًا لنماذج خطابات حقيقية زوّدنا بها المستخدم. النص المُولَّد هو
 * فقرات الخطاب فقط (متن الرسالة) — جدول الأوزان/الأحجار يُعرض منفصلاً بالواجهة من
 * بيانات $snapshot، وليس جزءًا من النص القابل للتعديل. راجع خطة "توسيع وحدة المعارض".
 */
class ExhibitionLetterContentService
{
    /**
     * لقطة مجمّدة لخطاب "الخروج" — كل القطع الحالية بالمعرض، مجمّعة حسب العيار. كل حقول
     * الوزن/التكلفة/القيمة على ExhibitionProduct (weight_g, declared_value, ...) قيم
     * "للقطعة الواحدة" — القطعة الخارجية اللي quantity فيها أكثر من 1 تمثّل دفعة قطع
     * متطابقة، فأي إجمالي لازم يُضرب بـquantity صراحة، وإلا يطلع بيان الخطاب أقل من
     * الحقيقة (خطأ مكتشف بمراجعة مستقلة — راجع lessons-learned.md).
     *
     * @param  Collection<int, ExhibitionProduct>  $products
     */
    public function buildDepartureSnapshot(Collection $products): array
    {
        $products = $products->reject(fn (ExhibitionProduct $p) => $p->origin === 'exhibition')->values();

        $rows = $products->groupBy(fn (ExhibitionProduct $p) => $p->karat ?: 'غير محدد')
            ->map(function (Collection $group, $karat) {
                return [
                    'karat' => $karat,
                    'count' => (int) $group->sum('quantity'),
                    'gold_weight' => round((float) $group->sum(fn (ExhibitionProduct $p) => (float) $p->weight_g * $p->quantity), 3),
                    'net_gold_weight' => round((float) $group->sum(fn (ExhibitionProduct $p) => $p->netGoldWeight() * $p->quantity), 3),
                    'diamond_weight' => round((float) $group->sum(fn (ExhibitionProduct $p) => (float) $p->diamond_weight * $p->quantity), 3),
                    'colored_stone_weight' => round((float) $group->sum(fn (ExhibitionProduct $p) => (float) $p->colored_stone_weight * $p->quantity), 3),
                    'value' => round((float) $group->sum(fn (ExhibitionProduct $p) => (float) $p->declared_value * $p->quantity), 2),
                ];
            })
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'total_count' => (int) $products->sum('quantity'),
            'total_value' => round((float) $products->sum(fn (ExhibitionProduct $p) => (float) $p->declared_value * $p->quantity), 2),
            'total_gold_weight' => round((float) $products->sum(fn (ExhibitionProduct $p) => (float) $p->weight_g * $p->quantity), 3),
        ];
    }

    /**
     * لقطة مجمّدة لخطاب "الرجوع" — إجمالي المُصدَّر مقسوم لمتبقي (رجع فعليًا) ومباع (ما
     * رجع، بيع بالخارج)، بدون تفصيل حسب العيار (يطابق نموذج الخطاب الفعلي).
     *
     * كل قطعة تُحسب بكمية "مباعة فعليًا وما رجعت" = sold_quantity − returned_quantity
     * (الطرح يستثني الكمية اللي بيعت ثم رجعت بمرتجع بيع حقيقي)، والباقي من quantity
     * الأصلية يُحسب "رجع". هذا يضمن remaining + sold = الإجمالي المصدَّر دايمًا بدون
     * تداخل — القطعة اللي بيعت بالكامل ثم رجعت بالكامل تُحتسب "رجعت" فقط، مو الاثنين
     * مع بعض (خطأ مكتشف بمراجعة مستقلة — راجع lessons-learned.md).
     *
     * @param  Collection<int, ExhibitionProduct>  $products
     */
    public function buildReturnSnapshot(Collection $products): array
    {
        $breakdown = app(ExhibitionProductStatusBreakdown::class);
        $products = $products->reject(fn (ExhibitionProduct $p) => $p->origin === 'exhibition')->values();
        $products->loadMissing(['voucherItems.voucher', 'jewelryItem']);

        $totalCount = 0;
        $totalValue = 0.0;
        $totalWeight = 0.0;
        $remainingCount = 0;
        $remainingValue = 0.0;
        $remainingWeight = 0.0;
        $soldCount = 0;
        $soldValue = 0.0;
        $soldWeight = 0.0;

        foreach ($products as $product) {
            $qty = max(1, (int) $product->quantity);
            $unitValue = (float) $product->declared_value;
            $unitWeight = (float) $product->weight_g;

            $totalCount += $qty;
            $totalValue += $unitValue * $qty;
            $totalWeight += $unitWeight * $qty;

            // المتبقي = رجع أو جُرد. أي قطعة غير ذلك (مباعة/تالفة/ضائعة/غير مجرودة) تُحسب بكتلة "غير الراجعة".
            if ($breakdown->classify($product) === ExhibitionProductStatusBreakdown::REMAINING) {
                $remainingCount += $qty;
                $remainingValue += $unitValue * $qty;
                $remainingWeight += $unitWeight * $qty;
            } else {
                $soldCount += $qty;
                $soldValue += $unitValue * $qty;
                $soldWeight += $unitWeight * $qty;
            }
        }

        return [
            'total_count' => $totalCount,
            'total_value' => round($totalValue, 2),
            'total_gold_weight' => round($totalWeight, 3),
            'remaining_count' => $remainingCount,
            'remaining_value' => round($remainingValue, 2),
            'remaining_gold_weight' => round($remainingWeight, 3),
            'sold_count' => $soldCount,
            'sold_value' => round($soldValue, 2),
            'sold_gold_weight' => round($soldWeight, 3),
        ];
    }

    public function buildContent(Exhibition $exhibition, string $stage, string $letterType, array $data, array $snapshot): string
    {
        return $stage === 'departure'
            ? $this->departureContent($exhibition, $letterType, $data, $snapshot)
            : $this->returnContent($exhibition, $letterType, $data, $snapshot);
    }

    private function departureContent(Exhibition $exhibition, string $letterType, array $data, array $snapshot): string
    {
        $this->requireFields($data, ['duration', 'exhibition_country', 'escort_name', 'escort_nationality', 'escort_residency_no', 'escort_job', 'currency_label', 'editor_name', 'editor_title']);

        $authority = $letterType === 'customs' ? 'جمرك' : 'مباحث';
        $company = current_workspace()?->name ?: 'الشركة';

        $lines = [
            'إلى مدير '.$authority.' '.$data['port_name'],
            'سعادة المكرم/ مدير '.$authority.' '.$data['port_name'],
            'السلام عليكم ورحمة الله وبركاته،',
            'تحية طيبة وبعد،',
            '',
            'نحن '.$company.'، نتقدم إلى سعادتكم بطلب الموافقة على تصدير مؤقت لمجموعة من المجوهرات لمدة '.$data['duration'].'، وذلك لغرض العرض في معرض '.$exhibition->name.'، والمقام في '.$data['exhibition_country'].'.',
            '',
            'ونود إحاطة سعادتكم علمًا بأن المجوهرات سيتم إعادتها إلى المملكة العربية السعودية فور انتهاء المعرض، وسيتم مرافقتها من قبل السيد/ '.$data['escort_name'].'، '.$data['escort_nationality'].'، حامل إقامة رقم ('.$data['escort_residency_no'].'). بمهنة '.$data['escort_job'].'.',
            '',
            'تتضمن الشحنة عددًا من قطع المجوهرات المصنوعة من الذهب، الذهب الصافي، الألماس، والأحجار الكريمة الملونة، وتبلغ قيمتها الإجمالية ('.number_format($snapshot['total_value'], 2).' '.$data['currency_label'].').',
            '',
            'نرجو من سعادتكم التكرم بالموافقة على طلبنا هذا، والتوجيه بما يلزم لتسهيل الإجراءات المطلوبة.',
            '',
            'وتفضلوا بقبول أسمى عبارات الشكر والتقدير.',
            '',
            $company,
            '',
            'محرره: '.$data['editor_name'].' صفته: '.$data['editor_title'],
        ];

        return implode("\n", $lines);
    }

    private function returnContent(Exhibition $exhibition, string $letterType, array $data, array $snapshot): string
    {
        $this->requireFields($data, ['receipt_no', 'receipt_date', 'escort_name', 'escort_residency_no', 'escort_job', 'package_description', 'exhibition_country', 'currency_label']);
        $data['statement_no'] ??= '';
        $data['statement_date'] ??= '';

        $authority = $letterType === 'customs' ? 'جمرك' : 'مباحث';

        $lines = [
            'سعادة مدير '.$authority.' '.$data['port_name'].' المحترم،',
            'السلام عليكم ورحمة الله وبركاته،،',
            '',
            'نفيد سعادتكم بأنه وبموجب إيصال المحجوزات رقم ('.$data['receipt_no'].') بتاريخ '.$data['receipt_date'].'، كانت الشحنة المرافقة للسيد/ '.$data['escort_name'].' – حامل إقامة رقم '.$data['escort_residency_no'].'، ويشغل وظيفة '.$data['escort_job'].' لدى الشركة – عبارة عن '.$data['package_description'].' يحتوي على مجوهرات، تم تصديرها لغرض العرض في معرض '.$exhibition->name.'، والذي أُقيم في '.$data['exhibition_country'].'، وفق التفاصيل التالية:',
            '',
            '• عدد القطع المصدّرة: '.$snapshot['total_count'].' قطعة',
            '• إجمالي قيمة الشحنة: '.number_format($snapshot['total_value'], 2).' '.$data['currency_label'],
            '• إجمالي وزن الذهب: '.number_format($snapshot['total_gold_weight'], 2).' جرام',
            '',
            'وقد تمت إعادة:',
            '• '.$snapshot['remaining_count'].' قطعة بإجمالي وزن ذهب '.number_format($snapshot['remaining_gold_weight'], 2).' جرام وبقيمة '.number_format($snapshot['remaining_value'], 2).' '.$data['currency_label'],
            '',
            'فيما تم بيع:',
            '• '.$snapshot['sold_count'].' قطعة بإجمالي وزن ذهب '.number_format($snapshot['sold_gold_weight'], 2).' جرام وبقيمة '.number_format($snapshot['sold_value'], 2).' '.$data['currency_label'],
            '',
            'وذلك بموجب بيان الصادر رقم ('.$data['statement_no'].') بتاريخ '.$data['statement_date'].'.',
            '',
            'وعليه، نرجو من سعادتكم التكرم بإعفاء الشحنة من الرسوم الجمركية، نظرًا لطبيعة الاستخدام المؤقت لغرض العرض.',
            '',
            'شاكرين ومقدرين لتعاونكم الدائم، وتفضلوا بقبول فائق الاحترام والتقدير.',
        ];

        return implode("\n", $lines);
    }

    private function requireFields(array $data, array $keys): void
    {
        foreach ($keys as $key) {
            if (! isset($data[$key]) || $data[$key] === '') {
                throw ValidationException::withMessages(['data.'.$key => 'الحقل مطلوب لتوليد نص الخطاب.']);
            }
        }
    }
}
