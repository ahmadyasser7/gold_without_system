<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * قالبا طباعة «وزن بدون مخزون» لفاتورة البيع وعرض السعر:
 *  - «بدون ترويسة (ورق مطبوع)»: مساحة فاضية فوق (الرأس مطبوع على الورقة) بمقاسات بقية مساحات العمل، وهو الافتراضي.
 *  - «مع ترويسة الشركة»: القالب الحالي (شعار وبيانات الشركة)، يُحوَّل إليه الافتراضي عند نفاد الورق المطبوع.
 * يُنشأ «بدون ترويسة» مرة واحدة لكل مساحة ونوع (idempotent)، ولا يُعدَّل القالب القائم بل يبقى هو «مع الترويسة».
 */
class NoStockPrintTemplateService
{
    public const NAME_NO_HEADER = 'بدون ترويسة (ورق مطبوع)';

    /** نوع المستند => [عنوان المستند، تسمية الرقم] (null = كما في القالب المرجعي). */
    public const TYPES = [
        'sales_invoice' => [null, null],
        'price_quote' => ['عرض سعر', 'رقم العرض'],
    ];

    /** مقاسات قالب الورق المطبوع المعتمدة في بقية مساحات العمل (قالب «الجديد طيبه» المرجعي). */
    public const BASE_CONFIG = [
        'show_logo' => '0', 'show_qr_code' => '1', 'qr_size' => '20', 'qr_position' => 'left',
        'sales_preprinted_top_space' => '24', 'sales_customer_table_gap' => '3', 'sales_table_body_height' => '40', 'sales_signature_height' => '10',
        'page_size' => 'A5_landscape', 'page_width' => 210, 'page_height' => 148,
        'margin_top' => '4', 'margin_right' => '6', 'margin_bottom' => '4', 'margin_left' => '6',
        'document_title' => 'فاتورة مبيعات ضريبية',
    ];

    /**
     * @param  array<string, mixed>|null  $reference  إعداد مرجعي لنسخ المقاسات منه (وإلا BASE_CONFIG)
     * @return list<string> ما أُنشئ بصيغة "النوع"
     */
    public static function ensureFor(int $workspaceId, ?array $reference = null): array
    {
        $created = [];
        foreach (self::TYPES as $type => [$title, $numberLabel]) {
            $exists = DB::table('print_templates')->where('workspace_id', $workspaceId)->where('document_type', $type)
                ->where('name', self::NAME_NO_HEADER)->exists();
            if ($exists) {
                continue;
            }

            $config = array_merge(self::BASE_CONFIG, $reference ?? [], ['show_company_header' => false, 'show_logo' => '0']);
            if ($title !== null) {
                $config['document_title'] = $title;
                $config['document_number_label'] = $numberLabel;
            }

            DB::transaction(function () use ($workspaceId, $type, $config) {
                // الافتراضي الجديد: يُنزَّل الحالي (يبقى متاحًا كقالب «مع ترويسة»).
                DB::table('print_templates')->where('workspace_id', $workspaceId)->where('document_type', $type)->update(['is_default' => false]);
                DB::table('print_templates')->insert([
                    'document_type' => $type, 'name' => self::NAME_NO_HEADER, 'is_default' => true,
                    'config' => json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'schema_version' => 1, 'workspace_id' => $workspaceId, 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
            $created[] = $type;
        }

        return $created;
    }
}
