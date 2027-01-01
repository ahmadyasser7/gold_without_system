<?php

namespace App\Console\Commands;

use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Workspace;
use App\Models\WorkspaceZatcaSetting;
use App\Services\Zatca\ZatcaSubmissionService;
use App\Support\WorkspaceContext;
use Illuminate\Console\Command;

class AutoSubmitZatcaDocuments extends Command
{
    protected $signature = 'zatca:auto-submit {--limit=50 : الحد الأقصى للمستندات لكل مساحة عمل في الدورة} {--workspace= : مساحة واحدة فقط}';

    protected $description = 'يرسل فواتير البيع ومرتجعاتها المرحَّلة المنتظرة إلى زاتكا، للمساحات المفعّلة فقط.';

    public function handle(ZatcaSubmissionService $zatca): int
    {
        $limit = max(1, (int) $this->option('limit'));

        $settings = WorkspaceZatcaSetting::withoutGlobalScopes()
            ->where('is_active', true)
            ->when($this->option('workspace'), fn ($q, $id) => $q->where('workspace_id', (int) $id))
            ->get()
            ->filter(fn (WorkspaceZatcaSetting $s) => $s->canSubmit());

        if ($settings->isEmpty()) {
            $this->info('لا توجد مساحات مفعّلة لزاتكا.');

            return self::SUCCESS;
        }

        $activeWorkspaceIds = Workspace::whereIn('id', $settings->pluck('workspace_id'))->where('is_active', true)->pluck('id');

        foreach ($settings->whereIn('workspace_id', $activeWorkspaceIds) as $setting) {
            WorkspaceContext::run((int) $setting->workspace_id, function () use ($setting, $zatca, $limit) {
                $docs = $this->waitingDocuments($setting, $limit);

                foreach ($docs as [$type, $id, $no]) {
                    $result = $type === 'return'
                        ? $zatca->submitReturn($id, (int) $setting->workspace_id)
                        : $zatca->submitInvoice($id, (int) $setting->workspace_id);
                    $this->line("[ws {$setting->workspace_id}] {$no}: ".($result['status'] ?? 'skipped'));
                }

                $this->info("المساحة {$setting->workspace_id}: عولج {$docs->count()} مستند.");
            });
        }

        return self::SUCCESS;
    }

    /**
     * المنتظرة: بلا حالة، أو pending قديمة (≥10 دقائق، فلا تتزاحم مع الـJob الطازج). المرفوضة لا تُعاد تلقائيًا (تحتاج إصلاحًا).
     * ما قبل submit_from خارج النطاق. الترتيب بوقت الترحيل بين الفواتير والمرتجعات معًا لتسلسل ICV.
     *
     * @return \Illuminate\Support\Collection<int, array{0: string, 1: int, 2: string}>
     */
    private function waitingDocuments(WorkspaceZatcaSetting $setting, int $limit)
    {
        $waiting = fn ($q) => $q->where('status', 'posted')->where(function ($w) {
            $w->whereNull('zatca_status')->orWhere(fn ($p) => $p->where('zatca_status', 'pending')->where('updated_at', '<=', now()->subMinutes(10)));
        });

        $from = $setting->submit_from;

        // الوضع اليدوي: لا يُرسل تلقائيًا إلا ما مضى على إصداره 23 ساعة فأكثر (قبل نهاية مهلة الـ24 ساعة بساعة).
        $deadline = $setting->isManual() ? now()->subHours(WorkspaceZatcaSetting::MANUAL_AUTO_AFTER_HOURS) : null;

        $invoices = SalesInvoice::query()->tap($waiting)
            ->when($from, fn ($q) => $q->where('posted_at', '>=', $from))
            ->when($deadline, fn ($q) => $q->where('posted_at', '<=', $deadline))
            ->orderBy('posted_at')->limit($limit)->get(['id', 'invoice_no', 'posted_at'])
            ->map(fn ($d) => ['invoice', $d->id, $d->invoice_no, $d->posted_at]);

        $returns = SalesReturn::query()->tap($waiting)
            ->when($from, fn ($q) => $q->where('posted_at', '>=', $from))
            ->when($deadline, fn ($q) => $q->where('posted_at', '<=', $deadline))
            ->orderBy('posted_at')->limit($limit)->get(['id', 'return_no', 'posted_at'])
            ->map(fn ($d) => ['return', $d->id, $d->return_no, $d->posted_at]);

        return $invoices->concat($returns)
            ->sortBy(fn ($row) => $row[3]?->timestamp ?? 0)
            ->take($limit)
            ->map(fn ($row) => [$row[0], $row[1], $row[2]])
            ->values();
    }
}
