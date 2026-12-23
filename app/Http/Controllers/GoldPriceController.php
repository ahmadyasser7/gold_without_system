<?php

namespace App\Http\Controllers;

use App\Services\GoldPriceService;
use Illuminate\Http\JsonResponse;

/**
 * المرحلة 8 (الأخيرة) من ميزة "الذهب بالوزن": endpoint خفيف يرجّع سعر الذهب اليومي
 * (مقترح قابل للتعديل) — تستهلكه واجهتا فاتورة البيع والشراء عبر fetch عند اختيار
 * تصنيف/عيار الذهب. راجع App\Services\GoldPriceService لمنطق الجلب والكاش والـfallback.
 */
class GoldPriceController extends Controller
{
    public function current(GoldPriceService $service): JsonResponse
    {
        return response()->json($service->current());
    }
}
