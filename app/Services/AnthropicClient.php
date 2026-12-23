<?php

namespace App\Services;

use App\Exceptions\AiImageGenerationException;
use Illuminate\Support\Facades\Http;

class AnthropicClient
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';

    private const API_VERSION = '2023-06-01';

    private const MODEL = 'claude-sonnet-5';

    /**
     * يرسل رسالة لـ Claude (نص فقط أو نص + صور) ويرجع النص المُستخرج من الرد مع بيانات استهلاك التوكن.
     *
     * @param  array<int, array{path: string, mime: string}>  $images
     * @return array{text: string, input_tokens: int, output_tokens: int}
     */
    public function sendMessage(string $apiKey, string $instruction, array $images = [], int $maxTokens = 2048): array
    {
        if (trim($apiKey) === '') {
            throw new AiImageGenerationException('مفتاح Anthropic API غير مُعدّ بالإعدادات العامة.');
        }

        $content = [];
        foreach ($images as $image) {
            if (! is_file($image['path'])) {
                throw new AiImageGenerationException('تعذّر قراءة ملف الصورة المطلوب إرساله للتحليل.');
            }
            $content[] = [
                'type' => 'image',
                'source' => [
                    'type' => 'base64',
                    'media_type' => $image['mime'],
                    'data' => base64_encode(file_get_contents($image['path'])),
                ],
            ];
        }
        $content[] = ['type' => 'text', 'text' => $instruction];

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => self::API_VERSION,
            ])->timeout(90)->post(self::API_URL, [
                'model' => self::MODEL,
                'max_tokens' => $maxTokens,
                'messages' => [
                    ['role' => 'user', 'content' => $content],
                ],
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new AiImageGenerationException('تعذّر الاتصال بخدمة Claude (Anthropic) — تحقق من اتصال السيرفر بالإنترنت.');
        }

        if ($response->status() === 401) {
            throw new AiImageGenerationException('مفتاح Anthropic API غير صحيح أو منتهي — راجع الإعدادات العامة.');
        }

        if ($response->status() === 429) {
            throw new AiImageGenerationException('تم تجاوز حد الطلبات المسموح به لحساب Anthropic — حاول مرة أخرى بعد قليل.');
        }

        if ($response->status() === 400) {
            $msg = $response->json('error.message') ?? 'طلب غير صالح.';
            throw new AiImageGenerationException('رفض Claude الطلب: '.$msg);
        }

        if ($response->status() === 402 || $response->status() === 403) {
            throw new AiImageGenerationException('رصيد حساب Anthropic غير كافٍ أو الحساب غير مفعّل — راجع الفوترة بحسابك.');
        }

        if (! $response->successful()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new AiImageGenerationException('خطأ غير متوقع من خدمة Claude (كود '.$response->status().'): '.$msg);
        }

        // رد Claude أحيانًا يتضمن كتلة "thinking" قبل كتلة النص الفعلية (خصوصًا مع أوصاف/تعليمات معقّدة)،
        // فـ content[0] مو دائمًا كتلة النص — لازم نبحث عن أول كتلة type=text صراحة.
        $blocks = $response->json('content', []);
        $text = null;
        foreach ((array) $blocks as $block) {
            if (($block['type'] ?? null) === 'text' && ! empty($block['text'])) {
                $text = $block['text'];
                break;
            }
        }

        if ($response->json('stop_reason') === 'max_tokens' && $text === null) {
            throw new AiImageGenerationException('انقطع رد Claude لأنه وصل للحد الأقصى للطول قبل ما يكتب أي نص فعلي — يحتاج زيادة الحد الأقصى للطول (max_tokens).');
        }

        if (! is_string($text) || trim($text) === '') {
            throw new AiImageGenerationException('رد Claude جاء فارغًا أو بصيغة غير متوقعة.');
        }

        return [
            'text' => $text,
            'input_tokens' => (int) $response->json('usage.input_tokens', 0),
            'output_tokens' => (int) $response->json('usage.output_tokens', 0),
        ];
    }
}
