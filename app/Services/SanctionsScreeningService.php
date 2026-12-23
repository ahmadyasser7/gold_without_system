<?php

namespace App\Services;

use App\Models\SanctionsListEntry;
use App\Models\SanctionsScreeningResult;
use Illuminate\Database\Eloquent\Model;

/**
 * فحص تقريبي لاسم مقابل قوائم العقوبات المجانية المستوردة محليًا (UN/OFAC عبر أمر
 * sanctions:import) — المرحلة 5 (الأخيرة) من ميزة "سجل مخاطر العميل" (راجع
 * customer_risk_record_design_approved.md). دوال PHP مدمجة فقط (similar_text) —
 * بدون أي مكتبة خارجية (قرار معتمد صراحة، تفاديًا لتبعية غير ضرورية).
 *
 * حرج: أي تطابق هنا = "يحتاج مراجعة يدوية" فقط، **ليس حظرًا تلقائيًا أبدًا**. معدل
 * الأخطاء الإيجابية الكاذبة عالٍ بدون محرك مطابقة احترافي، خصوصًا الأسماء العربية
 * المترجمة بأشكال متعددة. يجب أن يظهر التحذير الإلزامي (WARNING_TEXT) دائمًا بالواجهة
 * بجانب أي نتيجة فحص — ثابت، وليس شرطيًا بوجود تطابق.
 */
class SanctionsScreeningService
{
    /**
     * حد أدنى معقول لنسبة التشابه (similar_text) حتى يُعتبر تطابقًا محتملًا يستحق
     * تسجيله كـ"يحتاج مراجعة" — أقل من هذا يُعتبر ضجيجًا (noise) لا يستحق إزعاج الموظف.
     */
    public const MIN_SIMILARITY = 70.0;

    public const WARNING_TEXT = 'هذا فحص تقريبي آلي مبني على قوائم عقوبات عامة مجانية (UN Security Council وOFAC SDN)، '
        .'وليس بديلًا عن فحص احترافي (مثل Refinitiv أو ComplyAdvantage) أو التزامًا رسميًا لدى أي جهة رقابية (مثل goAML). '
        .'أي تطابق هنا يحتاج مراجعة يدوية من موظف مخوَّل قبل اتخاذ أي إجراء، وقد يكون تطابقًا خاطئًا (خصوصًا للأسماء الشائعة أو المترجمة).';

    /**
     * يفلتر أولية بأول كلمة من الاسم المُطبَّع (تفاديًا لمسح آلاف السطور كاملة بكل عملية
     * فحص)، ثم يحسب نسبة تشابه فعلية (similar_text) لكل مرشّح فُلتر — مقابل الاسم الرئيسي
     * وكل اسم بديل (alias) مُخزَّن — ويرجع أفضل تطابقات فوق الحد الأدنى مرتبة تنازليًا.
     *
     * @return array<int, array{entry: SanctionsListEntry, matched_name: string, similarity: float}>
     */
    public function screen(string $name): array
    {
        $normalized = SanctionsListEntry::normalizeName($name);

        if ($normalized === '') {
            return [];
        }

        $firstWord = explode(' ', $normalized)[0];

        $query = SanctionsListEntry::query();
        if (mb_strlen($firstWord) >= 2) {
            $query->where('name_normalized', 'like', $firstWord.'%')
                ->orWhere('name_normalized', 'like', '%'.$firstWord.'%');
        }
        // كلمة أولى قصيرة جدًا (< حرفين): لا فلترة كافية بدون نتائج فارغة خطأً — يُفحص كامل
        // القائمة المرجعية (لن تتضخم لأكثر من بضع آلاف سطر، لا مشكلة أداء فعلية بهذا الحجم).

        $matches = [];

        foreach ($query->get() as $entry) {
            $best = $this->bestSimilarity($normalized, $entry);
            if ($best['similarity'] >= self::MIN_SIMILARITY) {
                $matches[] = [
                    'entry' => $entry,
                    'matched_name' => $best['matched_name'],
                    'similarity' => $best['similarity'],
                ];
            }
        }

        usort($matches, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);

        return $matches;
    }

    /**
     * @return array{matched_name: string, similarity: float}
     */
    private function bestSimilarity(string $normalized, SanctionsListEntry $entry): array
    {
        $candidates = array_merge([$entry->name], $entry->aliases ?? []);

        $best = ['matched_name' => $entry->name, 'similarity' => 0.0];

        foreach ($candidates as $candidateName) {
            $candidateNormalized = SanctionsListEntry::normalizeName((string) $candidateName);
            if ($candidateNormalized === '') {
                continue;
            }

            similar_text($normalized, $candidateNormalized, $percent);

            if ($percent > $best['similarity']) {
                $best = ['matched_name' => (string) $candidateName, 'similarity' => round($percent, 2)];
            }
        }

        return $best;
    }

    /**
     * يفحص اسمًا ويخزّن/يحدّث نتيجة SanctionsScreeningResult لأقوى تطابق فقط (لا يُنشئ صفًا
     * لكل مرشّح فوق الحد — فقط الأعلى نسبة). لا يُرجع شيئًا لو ما فيه تطابق فوق الحد الأدنى.
     *
     * لا يفتح مراجعة جديدة لتطابق سبق وأُغلق يدويًا (confirmed/dismissed) بنفس جهة المطابقة
     * بالضبط (sanctions_list_entry_id) — فقط يُحدّث matched_name/similarity_score إن تغيّرا،
     * حتى لا تُفتح مراجعات مُغلقة بلا داعٍ عند كل حفظ لاحق لنفس العميل/الفاتورة.
     */
    public function screenAndStore(Model $screenable, string $name, int $workspaceId): ?SanctionsScreeningResult
    {
        $matches = $this->screen($name);

        if ($matches === []) {
            return null;
        }

        $top = $matches[0];

        $existing = SanctionsScreeningResult::query()
            ->where('workspace_id', $workspaceId)
            ->where('screenable_type', $screenable->getMorphClass())
            ->where('screenable_id', $screenable->getKey())
            ->where('sanctions_list_entry_id', $top['entry']->id)
            ->first();

        if ($existing && in_array($existing->status, ['confirmed', 'dismissed'], true)) {
            $existing->update([
                'matched_name' => $top['matched_name'],
                'similarity_score' => $top['similarity'],
            ]);

            return $existing;
        }

        return SanctionsScreeningResult::updateOrCreate(
            [
                'workspace_id' => $workspaceId,
                'screenable_type' => $screenable->getMorphClass(),
                'screenable_id' => $screenable->getKey(),
                'sanctions_list_entry_id' => $top['entry']->id,
            ],
            [
                'matched_name' => $top['matched_name'],
                'similarity_score' => $top['similarity'],
                'status' => 'needs_review',
            ]
        );
    }
}
