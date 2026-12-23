<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionProduct;
use App\Models\ExhibitionProductPriceLog;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExhibitionPricingController extends Controller
{
    public function index(Request $request, Exhibition $exhibition)
    {
        abort_if($exhibition->status === 'closed', 422, 'المعرض مُقفل — لا يمكن تعديل تسعيره.');

        $categoryId = $request->query('category_id');
        $sourceType = in_array($request->query('source_type'), ['inventory', 'external'], true) ? $request->query('source_type') : 'all';

        $query = $exhibition->products()->with('category')->where('status', '!=', 'archived');
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($sourceType !== 'all') {
            $query->where('source_type', $sourceType);
        }

        $products = $query->orderBy('category_id')->orderBy('item_code')->get();
        $categories = $exhibition->products()->with('category')->get()->pluck('category')->filter()->unique('id')->sortBy('name')->values();

        return view('exhibitions.pricing.index', compact('exhibition', 'products', 'categories', 'categoryId', 'sourceType'));
    }

    public function bulkUpdate(Request $request, Exhibition $exhibition)
    {
        abort_if($exhibition->status === 'closed', 422, 'المعرض مُقفل — لا يمكن تعديل تسعيره.');

        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', TenantRule::exists('exhibition_products')],
            'price_mode' => ['required', 'in:set_price,cost_multiplier,profit_percent,discount_percent'],
            'price_value' => ['required', 'numeric', 'min:0'],
            'declared_value_mode' => ['required', 'in:keep,match_price,percent_of_price'],
            'declared_value_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $productsExist = ExhibitionProduct::where('exhibition_id', $exhibition->id)
            ->whereIn('id', $validated['product_ids'])
            ->exists();

        if (! $productsExist) {
            return back()->with('error', 'ما فيه قطع محددة.');
        }

        $updatedCount = 0;

        try {
            DB::transaction(function () use ($validated, $exhibition, $request, &$updatedCount) {
                // lockForUpdate هنا بالاستعلام الأساسي (مو فقط بالدوال الفردية) عشان تسلسل أي
                // تعديل سعر متزامن على نفس القطعة — سواء تسعير جماعي متزامن مع تعديل فردي، أو
                // تسعير جماعيين بنفس اللحظة يشملان نفس القطعة — ويمنع تلوّث old_price بالسجل.
                $products = ExhibitionProduct::where('exhibition_id', $exhibition->id)
                    ->whereIn('id', $validated['product_ids'])
                    ->lockForUpdate()
                    ->get();

                $updatedCount = $products->count();

                foreach ($products as $product) {
                    $oldPrice = (float) $product->exhibition_price;
                    $oldDeclaredValue = $product->declared_value;

                    $newPrice = $this->computePrice($product, $validated['price_mode'], (float) $validated['price_value']);
                    $newDeclaredValue = match ($validated['declared_value_mode']) {
                        'keep' => $product->declared_value,
                        'match_price' => $newPrice,
                        'percent_of_price' => round($newPrice * ((float) ($validated['declared_value_percent'] ?? 100) / 100), 2),
                    };

                    $product->update([
                        'exhibition_price' => $newPrice,
                        'declared_value' => $newDeclaredValue,
                    ]);

                    // نسجّل بسجل التسعير الموحّد فقط لو السعر تغيّر فعليًا — مصدر الحقيقة الوحيد
                    // لتاريخ تسعير القطعة (يدوي + جماعي) يعرضه مودال "السجل" بصفحة القطع.
                    if (round($oldPrice, 2) !== round($newPrice, 2)) {
                        ExhibitionProductPriceLog::create([
                            'exhibition_id' => $exhibition->id,
                            'exhibition_product_id' => $product->id,
                            'action_type' => 'bulk_update',
                            'old_price' => $oldPrice,
                            'new_price' => $newPrice,
                            'old_declared_value' => $oldDeclaredValue,
                            'new_declared_value' => $newDeclaredValue,
                            'reason' => $this->bulkReasonText($validated['price_mode'], (float) $validated['price_value']),
                            'employee_id' => current_employee()?->id,
                            'ip_address' => $request->ip(),
                        ]);
                    }
                }
            });
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibitions.pricing.index', $exhibition)->with('status', 'تم تحديث تسعير '.$updatedCount.' قطعة.');
    }

    /**
     * تعديل سعر فردي لقطعة واحدة (خارج التسعير الجماعي) — لوحة "قطع المعرض".
     * التحقق الأول (IDOR) إلزامي: القطعة لازم تتبع نفس المعرض بالرابط، وإلا 404 —
     * منع الاعتماد الضمني على ربط الـURL (lessons-learned.md درس #38).
     */
    public function updateProductPrice(Request $request, Exhibition $exhibition, ExhibitionProduct $product)
    {
        abort_unless($product->exhibition_id === $exhibition->id, 404);
        abort_if($exhibition->status === 'closed', 422, 'المعرض مُقفل — لا يمكن تعديل تسعيره.');
        abort_if($product->status === 'archived', 422, 'لا يمكن تعديل سعر قطعة مؤرشفة.');

        $validated = $request->validate([
            'new_price' => ['required', 'numeric', 'min:0'],
            'declared_value_mode' => ['required', 'in:keep,match_price,percent_of_price'],
            'declared_value_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($product, $exhibition, $validated, $request) {
            // إعادة قفل صف القطعة (lockForUpdate) لتسلسل أي تعديل/تراجع متزامن على نفس
            // القطعة — يضمن قراءة السعر القديم الصحيح لحظة الترحيل الفعلي.
            $locked = ExhibitionProduct::whereKey($product->id)->lockForUpdate()->firstOrFail();

            $oldPrice = (float) $locked->exhibition_price;
            $oldDeclaredValue = $locked->declared_value;
            $newPrice = (float) $validated['new_price'];
            $newDeclaredValue = match ($validated['declared_value_mode']) {
                'keep' => $locked->declared_value,
                'match_price' => $newPrice,
                'percent_of_price' => round($newPrice * ((float) ($validated['declared_value_percent'] ?? 100) / 100), 2),
            };

            $locked->update([
                'exhibition_price' => $newPrice,
                'declared_value' => $newDeclaredValue,
            ]);

            ExhibitionProductPriceLog::create([
                'exhibition_id' => $exhibition->id,
                'exhibition_product_id' => $locked->id,
                'action_type' => 'manual_update',
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'old_declared_value' => $oldDeclaredValue,
                'new_declared_value' => $newDeclaredValue,
                'reason' => $validated['reason'] ?? null,
                'employee_id' => current_employee()?->id,
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('status', 'تم تحديث سعر القطعة.');
    }

    /**
     * تراجع عن آخر تعديل سعر فردي/جماعي لقطعة واحدة — append-only حقيقي: لا UPDATE
     * على صف قديم بالسجل إطلاقًا، التراجع نفسه صف جديد action_type=undo. لا "تراجع
     * عن التراجع" (redo) — خارج النطاق بقصد.
     */
    public function undoProductPrice(Request $request, Exhibition $exhibition, ExhibitionProduct $product)
    {
        abort_unless($product->exhibition_id === $exhibition->id, 404);
        abort_if($exhibition->status === 'closed', 422, 'المعرض مُقفل — لا يمكن تعديل تسعيره.');
        abort_if($product->status === 'archived', 422, 'لا يمكن تعديل سعر قطعة مؤرشفة.');

        try {
            DB::transaction(function () use ($product, $exhibition, $request) {
                $locked = ExhibitionProduct::whereKey($product->id)->lockForUpdate()->firstOrFail();

                // الأهلية تُفحص هنا، داخل المعاملة نفسها، وقت التنفيذ الفعلي — مو فقط عند
                // عرض الزر بالواجهة — لتفادي race condition لو موظفان يعدّلان بنفس اللحظة.
                $latest = $locked->priceLogs()->first();

                if (! $latest || $latest->action_type === 'undo') {
                    throw ValidationException::withMessages(['price' => 'لا يوجد تعديل سعر قابل للتراجع عنه لهذي القطعة.']);
                }

                $oldPrice = (float) $locked->exhibition_price;
                $oldDeclaredValue = $locked->declared_value;
                $newPrice = (float) $latest->old_price;
                $newDeclaredValue = $latest->old_declared_value;

                $locked->update([
                    'exhibition_price' => $newPrice,
                    'declared_value' => $newDeclaredValue,
                ]);

                ExhibitionProductPriceLog::create([
                    'exhibition_id' => $exhibition->id,
                    'exhibition_product_id' => $locked->id,
                    'action_type' => 'undo',
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'old_declared_value' => $oldDeclaredValue,
                    'new_declared_value' => $newDeclaredValue,
                    'undone_price_log_id' => $latest->id,
                    'employee_id' => current_employee()?->id,
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('status', 'تم التراجع عن آخر تعديل سعر لهذي القطعة.');
    }

    /**
     * سجل تعديلات سعر قطعة واحدة — partial Blade يُحمَّل بfetch من مودال "السجل"
     * بلوحة قطع المعرض. دالة قراءة فقط (GET) — عمدًا بدون فحص "المعرض مُقفل"
     * (ذاك القيد يخص دوال الكتابة فقط) حتى تبقى مراجعة تسعير معرض بعد إقفاله ممكنة،
     * وهو أهم استخدام لسجل تدقيق أصلًا. فحص IDOR (ربط القطعة بنفس المعرض) يبقى إلزاميًا.
     */
    public function productPriceLog(Exhibition $exhibition, ExhibitionProduct $product)
    {
        abort_unless($product->exhibition_id === $exhibition->id, 404);

        $logs = $product->priceLogs()->with('employee')->get();
        $canUndo = (bool) $product->latestUndoablePriceLog();

        return view('exhibitions.products._price-log-list', compact('product', 'logs', 'exhibition', 'canUndo'));
    }

    private function bulkReasonText(string $mode, float $value): string
    {
        return match ($mode) {
            'set_price' => 'تسعير جماعي: سعر ثابت '.number_format($value, 2),
            'cost_multiplier' => 'تسعير جماعي: مضاعف تكلفة ×'.rtrim(rtrim(number_format($value, 2), '0'), '.'),
            'profit_percent' => 'تسعير جماعي: نسبة ربح '.rtrim(rtrim(number_format($value, 2), '0'), '.').'%',
            'discount_percent' => 'تسعير جماعي: نسبة خصم '.rtrim(rtrim(number_format($value, 2), '0'), '.').'%',
            default => 'تسعير جماعي',
        };
    }

    private function computePrice(ExhibitionProduct $product, string $mode, float $value): float
    {
        $cost = (float) $product->cost_price;

        $price = match ($mode) {
            'set_price' => $value,
            'cost_multiplier' => round($cost * $value, 2),
            'profit_percent' => round($cost * (1 + $value / 100), 2),
            'discount_percent' => round((float) $product->exhibition_price * (1 - $value / 100), 2),
        };

        if ($price < 0) {
            throw ValidationException::withMessages(['price_value' => 'السعر الناتج للقطعة "'.$product->item_code.'" أقل من صفر.']);
        }

        return $price;
    }
}
