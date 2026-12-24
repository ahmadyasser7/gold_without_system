<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\NoStockPrintTemplateService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** يضيف قالب «بدون ترويسة (ورق مطبوع)» الافتراضي لفاتورة البيع وعرض السعر في مساحات «وزن بدون مخزون» النشطة. محاكاة ما لم يُمرَّر --execute. */
class AddNoHeaderPrintTemplates extends Command
{
    protected $signature = 'print:add-no-header-templates
        {--from=11 : مساحة مرجعية لنسخ مقاسات فاتورة البيع منها}
        {--execute : تنفيذ فعلي؛ بدونه محاكاة فقط}';

    protected $description = 'ينشئ قالب «بدون ترويسة» (ورق مطبوع) افتراضيًا لمساحات وزن بدون مخزون، ويبقي القالب الحالي «مع ترويسة»';

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $referenceRow = DB::table('print_templates')->where('document_type', 'sales_invoice')->where('workspace_id', (int) $this->option('from'))->first();
        $keys = ['qr_size', 'qr_position', 'show_qr_code', 'sales_preprinted_top_space', 'sales_customer_table_gap', 'sales_table_body_height', 'sales_signature_height', 'page_size', 'page_width', 'page_height', 'margin_top', 'margin_right', 'margin_bottom', 'margin_left'];
        $reference = $referenceRow ? array_intersect_key(json_decode((string) $referenceRow->config, true) ?: [], array_flip($keys)) : null;
        $this->line($reference ? 'المقاسات من المساحة '.$this->option('from').'.' : 'لا قالب مرجعي: تُستعمل المقاسات المعتمدة.');

        $total = 0;
        foreach (Workspace::query()->whereNull('archived_at')->where('sub_kind', 'weight_no_stock')->orderBy('id')->get(['id', 'name']) as $workspace) {
            foreach (array_keys(NoStockPrintTemplateService::TYPES) as $type) {
                $has = DB::table('print_templates')->where('workspace_id', $workspace->id)->where('document_type', $type)->where('name', NoStockPrintTemplateService::NAME_NO_HEADER)->exists();
                $this->line("مساحة {$workspace->id} «{$workspace->name}» {$type}: ".($has ? 'موجود' : 'سيُنشأ'));
            }
            if ($execute) {
                $total += count(NoStockPrintTemplateService::ensureFor((int) $workspace->id, $reference));
            }
        }
        $this->line($execute ? "تم إنشاء {$total} قالب." : 'محاكاة فقط. أعد التشغيل مع --execute.');

        return self::SUCCESS;
    }
}
