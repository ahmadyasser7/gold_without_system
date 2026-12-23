<?php

namespace App\Services;

use App\Exceptions\AiImageGenerationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OpenAiImageService
{
    private const API_URL = 'https://api.openai.com/v1/images/edits';

    private const MODEL = 'gpt-image-2';

    /**
     * يولّد صورة جديدة اعتمادًا على صورتين مرجعيتين (موديل الصنف + القطعة) وبرومبت نصي،
     * ويرجع المسار النسبي للصورة المحفوظة بـ storage/app/public مع بيانات استهلاك التوكن.
     *
     * @param  array<int, string>  $referenceImagePaths
     * @return array{path: string, input_tokens: int, output_tokens: int}
     */
    public function editImage(string $apiKey, string $prompt, array $referenceImagePaths): array
    {
        if (trim($apiKey) === '') {
            throw new AiImageGenerationException('مفتاح OpenAI API غير مُعدّ بالإعدادات العامة.');
        }

        $request = Http::withHeaders(['Authorization' => 'Bearer '.$apiKey])
            ->timeout(180)
            ->asMultipart();

        foreach ($referenceImagePaths as $path) {
            if (! is_file($path)) {
                throw new AiImageGenerationException('تعذّر قراءة إحدى صور المرجع المطلوبة للتوليد.');
            }
            $request = $request->attach('image[]', file_get_contents($path), basename($path));
        }

        try {
            $response = $request->post(self::API_URL, [
                ['name' => 'model', 'contents' => self::MODEL],
                ['name' => 'prompt', 'contents' => $prompt],
                ['name' => 'size', 'contents' => '1024x1536'],
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new AiImageGenerationException('تعذّر الاتصال بخدمة OpenAI — تحقق من اتصال السيرفر بالإنترنت.');
        }

        if ($response->status() === 401) {
            throw new AiImageGenerationException('مفتاح OpenAI API غير صحيح أو منتهي — راجع الإعدادات العامة.');
        }

        if ($response->status() === 429) {
            throw new AiImageGenerationException('تم تجاوز حد الطلبات المسموح به لحساب OpenAI — حاول مرة أخرى بعد قليل.');
        }

        if ($response->status() === 402) {
            throw new AiImageGenerationException('رصيد حساب OpenAI غير كافٍ لإتمام التوليد — راجع الفوترة بحسابك.');
        }

        if (! $response->successful()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new AiImageGenerationException('خطأ غير متوقع من خدمة OpenAI (كود '.$response->status().'): '.$msg);
        }

        $b64 = $response->json('data.0.b64_json');
        if (! is_string($b64) || $b64 === '') {
            throw new AiImageGenerationException('لم يرجع OpenAI أي صورة بالرد — قد يكون الطلب رُفض تلقائيًا لأسباب تتعلق بسياسة المحتوى.');
        }

        $binary = base64_decode($b64, true);
        if ($binary === false) {
            throw new AiImageGenerationException('تعذّر قراءة بيانات الصورة المُستلمة من OpenAI.');
        }

        // نضغط الناتج (PNG كبير من OpenAI عادةً) لـJPEG بجودة عالية — نفس الجودة المرئية تقريبًا بحجم أصغر بكثير، يسرّع عرضها بالمودال والتخزين.
        $relativePath = 'ai-generated/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($relativePath, \App\Support\ImageCompressor::compress($binary, 1600, 88));

        return [
            'path' => $relativePath,
            'input_tokens' => (int) $response->json('usage.input_tokens', 0),
            'output_tokens' => (int) $response->json('usage.output_tokens', 0),
        ];
    }
}
