<?php

namespace App\Console\Commands;

use App\Models\SanctionsListEntry;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use Throwable;

/**
 * تحميل/تحديث قوائم العقوبات المجانية (UN Security Council Consolidated List وOFAC SDN)
 * محليًا بجدول sanctions_list_entries — المرحلة 5 (الأخيرة) من ميزة "سجل مخاطر العميل"
 * (راجع customer_risk_record_design_approved.md). أمر يدوي فقط — بدون أي جدولة تلقائية
 * بهذي المرحلة (قرار معتمد صراحة).
 *
 * idempotent: upsert بمفتاح (source, source_ref) — تشغيل ثانٍ يحدّث نفس الصفوف بدل تكرارها.
 * لا يفحص أي عميل بنفسه — فقط يعبّئ القائمة المرجعية التي يستخدمها SanctionsScreeningService.
 */
class ImportSanctionsList extends Command
{
    protected $signature = 'sanctions:import {--source=all : all|un|ofac}';

    protected $description = 'تحميل/تحديث قوائم العقوبات المجانية (UN و/أو OFAC) محليًا.';

    /**
     * رابط يعيد توجيه (302) لملف Azure Blob موقّع مؤقتًا — تحقَّق فعليًا وقت التنفيذ
     * (2026-09-30) أنه يستجيب 200 بعد اتّباع التحويل.
     */
    private const UN_URL = 'https://scsanctions.un.org/resources/xml/en/consolidated.xml';

    /**
     * رابط الخدمة الرسمية الحديثة لقائمة OFAC SDN (يعيد توجيه لملف S3 موقّع مؤقتًا) — تحقَّق
     * فعليًا وقت التنفيذ (2026-09-30) أنه يستجيب 200. الرابط البديل الأقدم
     * (treasury.gov/ofac/downloads/sdn.csv) أيضًا يستجيب 302 لنفس الوجهة، لكن استُخدم هذا
     * كمصدر أساسي لأنه الموثَّق حاليًا بموقع OFAC كخدمة النشر الرسمية.
     */
    private const OFAC_URL = 'https://sanctionslistservice.ofac.treas.gov/api/PublicationPreview/exports/SDN.CSV';

    public function handle(): int
    {
        $source = (string) $this->option('source');

        if (! in_array($source, ['all', 'un', 'ofac'], true)) {
            $this->error('قيمة --source غير صحيحة. القيم المسموحة: all, un, ofac.');

            return self::FAILURE;
        }

        $succeededAny = false;

        if (in_array($source, ['all', 'un'], true)) {
            $succeededAny = $this->importUn() || $succeededAny;
        }

        if (in_array($source, ['all', 'ofac'], true)) {
            $succeededAny = $this->importOfac() || $succeededAny;
        }

        if (! $succeededAny) {
            $this->error('فشل تحميل كل المصدر/المصادر المطلوبة — راجع التحذيرات أعلاه.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function importUn(): bool
    {
        $this->info('جارِ تحميل قائمة UN Security Council Consolidated List...');

        try {
            $response = Http::timeout(90)->get(self::UN_URL);
        } catch (ConnectionException $e) {
            $this->warn('تعذّر الاتصال بمصدر UN: '.$e->getMessage());

            return false;
        }

        if (! $response->successful()) {
            $this->warn('مصدر UN أرجع استجابة غير ناجحة (كود '.$response->status().').');

            return false;
        }

        try {
            $xml = new SimpleXMLElement($response->body());
        } catch (Throwable $e) {
            $this->warn('تعذّر تحليل ملف UN XML: '.$e->getMessage());

            return false;
        }

        $now = now();
        $count = 0;

        if (isset($xml->INDIVIDUALS->INDIVIDUAL)) {
            foreach ($xml->INDIVIDUALS->INDIVIDUAL as $individual) {
                if ($this->upsertUnEntry($individual, 'individual', $now)) {
                    $count++;
                }
            }
        }

        if (isset($xml->ENTITIES->ENTITY)) {
            foreach ($xml->ENTITIES->ENTITY as $entity) {
                if ($this->upsertUnEntry($entity, 'entity', $now)) {
                    $count++;
                }
            }
        }

        $this->info("تم استيراد/تحديث {$count} سطر من قائمة UN.");

        return true;
    }

    private function upsertUnEntry(SimpleXMLElement $node, string $listType, $now): bool
    {
        $nameParts = array_filter([
            trim((string) ($node->FIRST_NAME ?? '')),
            trim((string) ($node->SECOND_NAME ?? '')),
            trim((string) ($node->THIRD_NAME ?? '')),
            trim((string) ($node->FOURTH_NAME ?? '')),
        ], fn ($part) => $part !== '');
        $name = trim(implode(' ', $nameParts));

        if ($name === '') {
            return false;
        }

        $aliasTag = $listType === 'individual' ? 'INDIVIDUAL_ALIAS' : 'ENTITY_ALIAS';
        $aliases = [];
        if (isset($node->{$aliasTag})) {
            foreach ($node->{$aliasTag} as $alias) {
                $aliasName = trim((string) ($alias->ALIAS_NAME ?? ''));
                if ($aliasName !== '') {
                    $aliases[] = $aliasName;
                }
            }
        }

        $sourceRef = trim((string) ($node->REFERENCE_NUMBER ?? ''));
        if ($sourceRef === '') {
            $dataId = trim((string) ($node->DATAID ?? ''));
            if ($dataId === '') {
                // لا REFERENCE_NUMBER ولا DATAID — سطر غير صالح للفهرسة، تجاهله بدل تفشيل الاستيراد كاملًا.
                return false;
            }
            $sourceRef = 'dataid-'.$dataId;
        }

        SanctionsListEntry::updateOrCreate(
            ['source' => 'un', 'source_ref' => $sourceRef],
            [
                'name' => $name,
                'name_normalized' => SanctionsListEntry::normalizeName($name),
                'aliases' => $aliases !== [] ? $aliases : null,
                'list_type' => $listType,
                'raw_data' => json_decode(json_encode($node), true) ?: null,
                'imported_at' => $now,
            ]
        );

        return true;
    }

    /**
     * صيغة SDN.CSV الرسمية بدون صف عناوين: ent_num, SDN_Name, SDN_Type, Program, Title,
     * Call_Sign, Vess_type, Tonnage, GRT, Vess_flag, Vess_owner, Remarks. الأسماء البديلة
     * (aliases) بملف alt.csv منفصل — خارج نطاق هذي المرحلة عمدًا (تبسيطًا، القائمة الرئيسية
     * تكفي لمطابقة تقريبية). يُقرأ عبر fgetcsv من تيار بالذاكرة (وليس تقسيم نصي بالأسطر)
     * حتى لا تنكسر حقول Remarks المُقتبَسة التي قد تحوي فواصل أو أسطر جديدة داخلها.
     */
    private function importOfac(): bool
    {
        $this->info('جارِ تحميل قائمة OFAC SDN...');

        try {
            $response = Http::timeout(90)->get(self::OFAC_URL);
        } catch (ConnectionException $e) {
            $this->warn('تعذّر الاتصال بمصدر OFAC: '.$e->getMessage());

            return false;
        }

        if (! $response->successful()) {
            $this->warn('مصدر OFAC أرجع استجابة غير ناجحة (كود '.$response->status().').');

            return false;
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $response->body());
        rewind($stream);

        $now = now();
        $count = 0;

        while (($fields = fgetcsv($stream)) !== false) {
            $entNum = ltrim(trim((string) ($fields[0] ?? '')), "\xEF\xBB\xBF");
            $name = trim((string) ($fields[1] ?? ''));

            if (! ctype_digit($entNum) || $name === '' || $name === '-0-') {
                continue;
            }

            SanctionsListEntry::updateOrCreate(
                ['source' => 'ofac', 'source_ref' => $entNum],
                [
                    'name' => $name,
                    'name_normalized' => SanctionsListEntry::normalizeName($name),
                    'aliases' => null,
                    'list_type' => $this->ofacField($fields[2] ?? null),
                    'raw_data' => [
                        'sdn_type' => $this->ofacField($fields[2] ?? null),
                        'program' => $this->ofacField($fields[3] ?? null),
                        'title' => $this->ofacField($fields[4] ?? null),
                        'remarks' => $this->ofacField($fields[11] ?? null),
                    ],
                    'imported_at' => $now,
                ]
            );
            $count++;
        }

        fclose($stream);

        $this->info("تم استيراد/تحديث {$count} سطر من قائمة OFAC.");

        return true;
    }

    private function ofacField(?string $value): ?string
    {
        $value = trim((string) $value);

        return ($value === '' || $value === '-0-') ? null : $value;
    }
}
