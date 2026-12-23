<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * يوحّد قالب طباعة فاتورة البيع عبر مساحات العمل النشطة غير الرئيسية، بنسخ قالب مساحة مرجعية («قسم الجديد طيبه»):
 *  - مساحة بلا قالب فاتورة بيع محفوظ: يُنشأ لها قالب افتراضي نسخة من المرجع.
 *  - مساحة لها قالب: يُوحَّد العنوان («فاتورة بيع مبسطة») ومقاس الباركود (15 مم) فقط، وبقية تصميمها يبقى كما هو.
 * المساحة الرئيسية (type=main) والمؤرشفة لا تُمسّ إطلاقًا. إعادة التشغيل لا تغيّر شيئًا (idempotent).
 * افتراضيًا محاكاة فقط؛ التنفيذ بـ--execute.
 */
class SyncSalesInvoicePrintTemplate extends Command
{
    protected $signature = 'print:sync-sales-invoice-template
        {--from=11 : مساحة العمل المرجعية (قالب فاتورة البيع الذي يُنسخ)}
        {--execute : تنفيذ فعلي؛ بدونه محاكاة فقط}';

    protected $description = 'ينسخ قالب فاتورة البيع المرجعي إلى مساحات العمل النشطة غير الرئيسية ويوحّد العنوان ومقاس الباركود';

    private const TITLE = 'فاتورة بيع مبسطة';
    private const QR_SIZE = 15;

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $reference = DB::table('print_templates')
            ->where('document_type', 'sales_invoice')->where('workspace_id', (int) $this->option('from'))->first();

        if (! $reference) {
            $this->error('لا يوجد قالب فاتورة بيع محفوظ في المساحة المرجعية '.$this->option('from').'.');

            return self::FAILURE;
        }

        $refConfig = $this->unify(json_decode((string) $reference->config, true) ?: []);

        // نموذج Workspace على الاتصال المركزي (central) لا اتصال بيانات المساحة.
        $workspaces = Workspace::query()
            ->whereNull('archived_at')->where('type', '!=', 'main')->orderBy('id')->get(['id', 'name']);

        $created = $updated = 0;
        foreach ($workspaces as $workspace) {
            $existing = DB::table('print_templates')
                ->where('document_type', 'sales_invoice')->where('workspace_id', $workspace->id)->orderBy('id')->get();

            if ($existing->isEmpty()) {
                $this->line("مساحة {$workspace->id} «{$workspace->name}»: إنشاء قالب فاتورة بيع (نسخة من المرجع).");
                if ($execute) {
                    DB::table('print_templates')->insert([
                        'document_type' => 'sales_invoice', 'name' => 'فاتورة البيع', 'is_default' => true,
                        'config' => json_encode($refConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'schema_version' => $reference->schema_version, 'workspace_id' => $workspace->id,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                $created++;

                continue;
            }

            foreach ($existing as $template) {
                $config = json_decode((string) $template->config, true) ?: [];
                $unified = $this->unify($config);
                if ($unified === $config) {
                    continue;
                }
                $this->line("مساحة {$workspace->id} «{$workspace->name}» قالب #{$template->id}: توحيد العنوان والباركود.");
                if ($execute) {
                    DB::table('print_templates')->where('id', $template->id)->update([
                        'config' => json_encode($unified, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now(),
                    ]);
                }
                $updated++;
            }
        }

        $this->newLine();
        $this->line(($execute ? 'تم: ' : 'سيتم: ')."إنشاء {$created} قالب، وتوحيد {$updated} قالب قائم.");
        if (! $execute) {
            $this->comment('محاكاة فقط. أعد التشغيل مع --execute للتنفيذ.');
        }

        return self::SUCCESS;
    }

    private function unify(array $config): array
    {
        $config['document_title'] = self::TITLE;
        $config['qr_size'] = (string) self::QR_SIZE === (string) ($config['qr_size'] ?? null) ? $config['qr_size'] : self::QR_SIZE;
        $config['sales_qr_size'] = self::QR_SIZE;

        return $config;
    }
}
