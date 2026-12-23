<?php

namespace App\Jobs;

use App\Models\JewelryItem;
use App\Models\Setting;
use App\Models\StoreSyncLog;
use App\Support\CurrentWorkspace;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendStoreWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private ?int $workspaceId;

    public function __construct(private string $event, private array $payload)
    {
        // مهمة الطابور تُنفَّذ بعامل خلفي (worker) بدون سياق طلب ويب، فمافيه مساحة عمل
        // محددة تلقائيًا وقت handle() — نلتقط مساحة العمل الحالية وقت الجدولة (dispatch)
        // ونعيد ضبطها بأول سطر بـhandle().
        $this->workspaceId = CurrentWorkspace::id();
    }

    public function handle(): void
    {
        CurrentWorkspace::set(\App\Models\Workspace::find($this->workspaceId));

        $setting = Setting::current();
        $url = $setting->store_webhook_url;

        // لا يوجد رابط متجر مُعد بعد (مجلد المتجر لسا ما بُني) — لا شيء نرسله حاليًا، هذا متوقع بهذي المرحلة
        if (! $url) {
            return;
        }

        $body = json_encode(['event' => $this->event, 'payload' => $this->payload], JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', $body, (string) $setting->store_webhook_secret);

        // القطعة قد تكون انحذفت فعليًا بين وقت جدولة المهمة ووقت تنفيذها (خصوصًا لحدث item.deleted) —
        // نتحقق من وجودها فعليًا قبل الربط بالـFK حتى لا يفشل إدراج السجل بخطأ قيد مرجعي (foreign key)
        $itemId = JewelryItem::whereKey($this->payload['id'] ?? null)->exists() ? $this->payload['id'] : null;

        try {
            $response = Http::withHeaders(['X-Store-Signature' => $signature])
                ->withBody($body, 'application/json')
                ->timeout(10)
                ->post($url);

            StoreSyncLog::create([
                'jewelry_item_id' => $itemId,
                'direction' => 'outbound_webhook',
                'event' => $this->event,
                'payload' => $this->payload,
                'status' => $response->successful() ? 'success' : 'failed',
                'response_code' => $response->status(),
                'error' => $response->successful() ? null : $response->body(),
            ]);
        } catch (\Throwable $e) {
            StoreSyncLog::create([
                'jewelry_item_id' => $itemId,
                'direction' => 'outbound_webhook',
                'event' => $this->event,
                'payload' => $this->payload,
                'status' => 'failed',
                'response_code' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
