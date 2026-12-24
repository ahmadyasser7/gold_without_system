<?php

namespace App\Jobs;

use App\Services\Zatca\ZatcaSubmissionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * يرسل فاتورة بيع أو مرتجعها إلى زاتكا (المرحلة الثانية) في الخلفية.
 * قفل لكل مساحة عمل (WithoutOverlapping) كي يتقدم ICV/PIH الجهاز بالترتيب؛ وعدّاد كل مساحة مستقل فلا تنتظر مساحة مساحة أخرى.
 * الخدمة تلتقط كل الأخطاء وتحفظها على المستند، فيفشل الـJob فقط عند عطل خارجها (قاعدة بيانات مثلًا).
 */
class SubmitZatcaDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** @param  string  $docType  invoice | return */
    public function __construct(
        public readonly int $docId,
        public readonly int $workspaceId,
        public readonly string $docType,
    ) {}

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('zatca-workspace-'.$this->workspaceId))->releaseAfter(90)->expireAfter(180),
        ];
    }

    public function handle(ZatcaSubmissionService $service): void
    {
        $this->docType === 'return'
            ? $service->submitReturn($this->docId, $this->workspaceId)
            : $service->submitInvoice($this->docId, $this->workspaceId);
    }
}
