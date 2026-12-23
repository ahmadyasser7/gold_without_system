<?php

namespace App\Services;

use App\Exceptions\AiImageGenerationException;
use App\Models\AiImageGeneration;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class AiJewelryImageService
{
    private const FIXED_STYLE_RULES = <<<'TEXT'
قواعد ثابتة يجب الالتزام بها دون استثناء:
- الصورة الأولى المرفقة هي "قالب الموديل" (اليد/الخلفية/الإضاءة/زاوية التصوير) — يجب الحفاظ عليها كما هي تمامًا: نفس شكل اليد ودرجة البشرة، نفس وضعية الأصابع، نفس لون الأظافر، نفس الخلفية والإضاءة الناعمة، بدون لمعان قوي.
- الصورة الثانية المرفقة هي "القطعة المرجعية" — المنتج الفعلي المطلوب وضعه على قالب الموديل.
- يمنع منعًا باتًا تغيير تصميم القطعة: نفس عدد الأحجار وأشكالها ومواضعها، نفس لون المعدن، نفس نسب القطعة وحجمها الواقعي.
- يمنع تكبير أو تصغير أي حجر بشكل غير واقعي، ويمنع إضافة أحجار أو زخارف غير موجودة بالمرجع.
- يمنع قص أي جزء من القطعة أو من اليد/الموديل.
- القطعة يجب أن تكون العنصر الأساسي والواضح بالصورة، بحجم ومكان واقعي على الموديل.
- ممنوع أي نص أو شعار أو علامة مائية بالنتيجة النهائية.
- نسبة الصورة النهائية عمودية 3:4، بجودة استوديو احترافية.
TEXT;

    // أسعار تقديرية بالدولار لكل مليون توكن — سعر Claude Sonnet 5 التمهيدي ساري لين 2026-08-31 (يرتفع لـ$3/$15 بعدها)،
    // وسعر GPT Image 2 حسب توثيق OpenAI الرسمي وقت بناء هذي الميزة (2026-08). راجع أسعار المزوّدين الفعلية دوريًا وحدّث القيم هنا لو تغيّرت.
    private const CLAUDE_INPUT_PRICE_PER_MILLION = 2.0;

    private const CLAUDE_OUTPUT_PRICE_PER_MILLION = 10.0;

    private const OPENAI_IMAGE_INPUT_PRICE_PER_MILLION = 8.0;

    private const OPENAI_IMAGE_OUTPUT_PRICE_PER_MILLION = 30.0;

    public function __construct(
        private AnthropicClient $claude,
        private OpenAiImageService $openAi,
    ) {}

    public function run(AiImageGeneration $generation): void
    {
        $setting = Setting::current();
        $anthropicKey = (string) $setting->anthropic_api_key;
        $openAiKey = (string) $setting->openai_api_key;

        $item = $generation->item()->with('category')->first();
        $referenceImage = $generation->referenceImage;

        if (! $item || ! $referenceImage) {
            throw new AiImageGenerationException('تعذّر العثور على القطعة أو الصورة المرجعية.');
        }

        $modelImageRelative = $item->category?->model_image;
        if (! $modelImageRelative) {
            throw new AiImageGenerationException('صنف "'.($item->category->name ?? '').'" ما له صورة موديل مُعدّة بعد — أضفها من صفحة إعدادات توليد الصور بالذكاء الاصطناعي.');
        }

        $modelImagePath = Storage::disk('public')->path($modelImageRelative);
        $referenceImagePath = Storage::disk('public')->path($referenceImage->path);

        if (! is_file($modelImagePath)) {
            throw new AiImageGenerationException('ملف صورة الموديل الخاص بالصنف غير موجود فعليًا بالسيرفر.');
        }
        if (! is_file($referenceImagePath)) {
            throw new AiImageGenerationException('ملف الصورة المرجعية للقطعة غير موجود فعليًا بالسيرفر.');
        }

        $claudeInputTokens = 0;
        $claudeOutputTokens = 0;
        $openAiInputTokens = 0;
        $openAiOutputTokens = 0;

        // المرحلة 1: محلل الصورة (Claude، تحليل بصري)
        $generation->update(['status' => 'analyzing']);
        $analysisResult = $this->claude->sendMessage(
            $anthropicKey,
            'أنت محلل صور مجوهرات محترف. افحص صورة القطعة المرفقة بدقة، وصف بالتفصيل: نوع القطعة، عدد الأحجار وأشكالها ومواضعها، لون المعدن ولمعانه، أي تفاصيل زخرفية أو نقوش، ونسب القطعة العامة. صف فقط ما تراه فعليًا بالصورة، بدون افتراضات. اكتب الوصف بالعربية بصيغة نقاط مختصرة وواضحة.',
            [['path' => $referenceImagePath, 'mime' => $this->mimeFor($referenceImagePath)]],
        );
        $analysis = $analysisResult['text'];
        $claudeInputTokens += $analysisResult['input_tokens'];
        $claudeOutputTokens += $analysisResult['output_tokens'];
        $generation->update([
            'analysis_text' => $analysis,
            'claude_input_tokens' => $claudeInputTokens,
            'claude_output_tokens' => $claudeOutputTokens,
            'estimated_cost_usd' => $this->estimateCost($claudeInputTokens, $claudeOutputTokens, $openAiInputTokens, $openAiOutputTokens),
        ]);

        // المرحلة 2: مهندس البرومبت (Claude، نص)
        $generation->update(['status' => 'prompting']);
        $itemFacts = $this->itemFactsText($item);
        $fixedStyleRules = self::FIXED_STYLE_RULES;
        $promptEngineerInstruction = <<<TEXT
أنت مهندس برومبت متخصص بتوليد صور المجوهرات الاحترافية. مهمتك كتابة برومبت توليد صورة نهائي (بالإنجليزية، لأن نموذج توليد الصور يفهم الإنجليزية بدقة أعلى)، يُستخدم مباشرة كمدخل لأداة توليد صور اعتمادًا على صورتين مرفقتين معه (صورة قالب موديل، وصورة القطعة المرجعية).

بيانات القطعة الفعلية من قاعدة النظام:
{$itemFacts}

تحليل بصري للصورة المرجعية من محلل الصور:
{$analysis}

القواعد الثابتة اللي يجب أن تُترجم بدقة داخل البرومبت النهائي (بالإنجليزية):
{$fixedStyleRules}

اكتب برومبت توليد الصورة النهائي بالإنجليزية فقط، جاهز للاستخدام المباشر، بدون أي شرح أو مقدمة أو علامات تنصيص إضافية حوله — النص اللي تكتبه هو البرومبت نفسه حرفيًا.
TEXT;
        $promptResult = $this->claude->sendMessage($anthropicKey, $promptEngineerInstruction, [], 1536);
        $prompt = $promptResult['text'];
        $claudeInputTokens += $promptResult['input_tokens'];
        $claudeOutputTokens += $promptResult['output_tokens'];
        $generation->update([
            'generation_prompt' => $prompt,
            'claude_input_tokens' => $claudeInputTokens,
            'claude_output_tokens' => $claudeOutputTokens,
            'estimated_cost_usd' => $this->estimateCost($claudeInputTokens, $claudeOutputTokens, $openAiInputTokens, $openAiOutputTokens),
        ]);

        // المرحلة 3: منفذ الصورة (OpenAI، توليد فعلي)
        $generation->update(['status' => 'generating']);
        $generationResult = $this->openAi->editImage($openAiKey, $prompt, [$modelImagePath, $referenceImagePath]);
        $generatedPath = $generationResult['path'];
        $openAiInputTokens += $generationResult['input_tokens'];
        $openAiOutputTokens += $generationResult['output_tokens'];
        $generation->update([
            'generated_image_path' => $generatedPath,
            'openai_input_tokens' => $openAiInputTokens,
            'openai_output_tokens' => $openAiOutputTokens,
            'estimated_cost_usd' => $this->estimateCost($claudeInputTokens, $claudeOutputTokens, $openAiInputTokens, $openAiOutputTokens),
        ]);

        // المرحلة 4: مراقب الجودة (Claude، مراجعة مقارنة)
        $generation->update(['status' => 'reviewing']);
        $generatedFullPath = Storage::disk('public')->path($generatedPath);
        $reviewResult = $this->claude->sendMessage(
            $anthropicKey,
            'أنت مراقب جودة صارم لصور المجوهرات. الصورة الأولى المرفقة هي النتيجة المولّدة، والثانية هي القطعة المرجعية الأصلية. قارنهما بدقة: هل نفس تصميم القطعة؟ هل نفس عدد الأحجار وأشكالها ومواضعها؟ هل نفس لون المعدن؟ هل النسب والحجم واقعي؟ هل القطعة كاملة وغير مقصوصة؟ هل لا توجد تشوهات باليد أو المنتج؟ أجب حصرًا بصيغة JSON بدون أي نص إضافي حولها، بالشكل التالي: {"accepted": true أو false, "notes": "سبب مختصر بالعربية"}',
            [
                ['path' => $generatedFullPath, 'mime' => $this->mimeFor($generatedFullPath)],
                ['path' => $referenceImagePath, 'mime' => $this->mimeFor($referenceImagePath)],
            ],
        );
        $claudeInputTokens += $reviewResult['input_tokens'];
        $claudeOutputTokens += $reviewResult['output_tokens'];

        $verdict = $this->parseReviewJson($reviewResult['text']);
        $generation->update([
            'review_accepted' => $verdict['accepted'],
            'review_notes' => $verdict['notes'],
            'status' => $verdict['accepted'] ? 'completed' : 'rejected',
            'claude_input_tokens' => $claudeInputTokens,
            'claude_output_tokens' => $claudeOutputTokens,
            'estimated_cost_usd' => $this->estimateCost($claudeInputTokens, $claudeOutputTokens, $openAiInputTokens, $openAiOutputTokens),
        ]);
    }

    private function estimateCost(int $claudeInputTokens, int $claudeOutputTokens, int $openAiInputTokens, int $openAiOutputTokens): float
    {
        $cost = ($claudeInputTokens / 1_000_000) * self::CLAUDE_INPUT_PRICE_PER_MILLION
            + ($claudeOutputTokens / 1_000_000) * self::CLAUDE_OUTPUT_PRICE_PER_MILLION
            + ($openAiInputTokens / 1_000_000) * self::OPENAI_IMAGE_INPUT_PRICE_PER_MILLION
            + ($openAiOutputTokens / 1_000_000) * self::OPENAI_IMAGE_OUTPUT_PRICE_PER_MILLION;

        return round($cost, 4);
    }

    private function itemFactsText($item): string
    {
        $lines = [];
        $lines[] = 'الصنف: '.($item->category->name ?? '—');
        if ($item->karat) {
            $lines[] = 'العيار: '.$item->karat;
        }
        if ($item->weight_g) {
            $lines[] = 'الوزن: '.$item->weight_g.' جرام';
        }
        foreach ($item->variantValues()->with('definition')->get() as $vv) {
            if ($vv->definition) {
                $lines[] = $vv->definition->name.': '.$vv->value.($vv->definition->unit ? ' '.$vv->definition->unit : '');
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{accepted: bool, notes: string}
     */
    private function parseReviewJson(string $text): array
    {
        $trimmed = trim($text);
        // في حال أضاف Claude أي نص حول الـ JSON رغم التعليمات، نحاول استخراج أول كائن JSON من النص.
        if (! str_starts_with($trimmed, '{')) {
            if (preg_match('/\{.*\}/s', $trimmed, $m)) {
                $trimmed = $m[0];
            }
        }

        $decoded = json_decode($trimmed, true);
        if (! is_array($decoded) || ! array_key_exists('accepted', $decoded)) {
            // فشل تحليل رد المراجعة كـ JSON — نتعامل معه كرفض احترازي بدل ما نعرض نتيجة غير مؤكدة الجودة.
            return ['accepted' => false, 'notes' => 'تعذّر تحليل رد مراقب الجودة، تم رفض النتيجة احترازيًا. الرد الخام: '.$trimmed];
        }

        return [
            'accepted' => (bool) $decoded['accepted'],
            'notes' => (string) ($decoded['notes'] ?? ''),
        ];
    }

    private function mimeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };
    }
}
