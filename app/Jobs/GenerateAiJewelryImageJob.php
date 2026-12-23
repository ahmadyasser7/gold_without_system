<?php

namespace App\Jobs;

use App\Exceptions\AiImageGenerationException;
use App\Models\AiImageGeneration;
use App\Services\AiJewelryImageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateAiJewelryImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(private int $generationId) {}

    public function handle(AiJewelryImageService $service): void
    {
        $generation = AiImageGeneration::find($this->generationId);
        if (! $generation) {
            return;
        }

        try {
            $service->run($generation);
        } catch (AiImageGenerationException $e) {
            $generation->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            $generation->update(['status' => 'failed', 'error_message' => 'حدث خطأ تقني غير متوقع أثناء التوليد. راجع سجل الأخطاء بالسيرفر.']);
        }
    }
}
