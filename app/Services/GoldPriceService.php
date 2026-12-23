<?php

namespace App\Services;

use App\Models\ProductCategory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * المرحلة 8 (الأخيرة) من ميزة "الذهب بالوزن": سعر الذهب اليومي — دائمًا "مقترح قابل
 * للتعديل"، أبدًا مصدر إلزامي (راجع gold_weight_pool_design_approved.md، بند 7).
 * العيارات تُشتق ديناميكيًا من ProductCategory الفعلية بقاعدة البيانات (ليست ثابتة
 * بالكود)، لأن عيارات هذا المشروع حرة الإنشاء من المستخدم — قرار سابق صريح.
 * بدون منع أو حظر عند فشل الاتصال: fallback لآخر قيمة محفوظة بالكاش (stale=true)،
 * أو مصفوفة فارغة لو ما فيه كاش سابق إطلاقًا — بدون استثناء يوقف الصفحة.
 */
class GoldPriceService
{
    private const CACHE_KEY = 'gold_prices.current';

    /** الأسعار تُبنى من عيارات الشركة الحالية، فالكاش لكل شركة (لا يتسرب عيارات شركة لأخرى). */
    private function cacheKey(): string
    {
        return self::CACHE_KEY.'.'.(current_workspace()?->id ?? 0);
    }

    private const GRAMS_PER_TROY_OUNCE = 31.1034768;

    /**
     * @return array{ounce_usd: float|null, exchange_rate: float, prices: array<int, float>, fetched_at: string|null, stale: bool}
     */
    public function current(bool $force = false): array
    {
        $exchangeRate = (float) config('gold_prices.exchange_rate', 3.75);

        if (! $force) {
            $cached = Cache::get($this->cacheKey());
            if (is_array($cached)) {
                return $cached + ['stale' => false];
            }
        }

        $sourceUrl = (string) config('gold_prices.source_url');

        try {
            $response = Http::timeout(8)->get($sourceUrl);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return $this->fallback($exchangeRate, 'تعذّر الاتصال بمزوّد سعر الذهب: '.$e->getMessage());
        }

        if (! $response->successful()) {
            return $this->fallback($exchangeRate, 'مزوّد سعر الذهب أرجع استجابة غير ناجحة (كود '.$response->status().').');
        }

        $ounceUsd = (float) ($response->json('price') ?? 0);
        if ($ounceUsd <= 0) {
            return $this->fallback($exchangeRate, 'مزوّد سعر الذهب أرجع بيانات غير صالحة (بدون سعر أونصة).');
        }

        $result = [
            'ounce_usd' => $ounceUsd,
            'exchange_rate' => $exchangeRate,
            'prices' => $this->buildPricesPerKarat($ounceUsd, $exchangeRate),
            'fetched_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey(), $result, now()->addMinutes((int) config('gold_prices.cache_ttl_minutes', 10)));

        return $result + ['stale' => false];
    }

    /**
     * يبني مصفوفة [عيار => سعر الجرام] من العيارات الفعلية الموجودة بتصنيفات "ذهب بالوزن"
     * بقاعدة البيانات (BelongsToWorkspace على ProductCategory يحصر النتيجة بمساحة العمل
     * الحالية تلقائيًا) — وليس من قائمة عيارات ثابتة بالكود.
     *
     * @return array<int, float>
     */
    private function buildPricesPerKarat(float $ounceUsd, float $exchangeRate): array
    {
        $karats = ProductCategory::where('tracking_mode', 'weight_pool')
            ->whereNotNull('karat')
            ->distinct()
            ->pluck('karat');

        $gram24 = ($ounceUsd / self::GRAMS_PER_TROY_OUNCE) * $exchangeRate;

        $prices = [];
        foreach ($karats as $karat) {
            $karat = (int) $karat;
            if ($karat <= 0) {
                continue;
            }
            $prices[$karat] = round($gram24 * ($karat / 24), 2);
        }

        return $prices;
    }

    /**
     * @return array{ounce_usd: float|null, exchange_rate: float, prices: array<int, float>, fetched_at: string|null, stale: bool}
     */
    private function fallback(float $exchangeRate, string $reason): array
    {
        $cached = Cache::get($this->cacheKey());
        if (is_array($cached)) {
            Log::warning('GoldPriceService: '.$reason.' — استُخدم آخر سعر محفوظ بالكاش.');

            return $cached + ['stale' => true];
        }

        Log::warning('GoldPriceService: '.$reason.' — لا يوجد سعر محفوظ سابق بالكاش.');

        return [
            'ounce_usd' => null,
            'exchange_rate' => $exchangeRate,
            'prices' => [],
            'fetched_at' => null,
            'stale' => true,
        ];
    }
}
