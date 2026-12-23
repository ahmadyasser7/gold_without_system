<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductCategoryController extends Controller
{
    public function index()
    {
        $categories = ProductCategory::withCount('jewelryItems')->orderBy('sort_order')->orderBy('name')->get();

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code_prefix' => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('product_categories', 'code_prefix')->where('workspace_id', current_workspace()->id)],
            'sort_order' => ['nullable', 'integer'],
            'tracking_mode' => ['nullable', Rule::in(ProductCategory::TRACKING_MODES)],
            'karat' => ['required_if:tracking_mode,weight_pool', 'nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $validated['code_prefix'] = strtoupper($validated['code_prefix']);
        $validated['tracking_mode'] = $validated['tracking_mode'] ?? 'serialized';
        $validated['karat'] = $validated['tracking_mode'] === 'weight_pool' ? $validated['karat'] : null;

        $category = ProductCategory::create($validated + ['sort_order' => $validated['sort_order'] ?? 0]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $category->id,
                'name' => $category->name,
                'karat' => $category->karat,
                'tracking_mode' => $category->tracking_mode,
            ], 201);
        }

        return redirect()->route('categories.index')->with('status', 'تمت إضافة التصنيف.');
    }

    public function edit(ProductCategory $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, ProductCategory $category)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code_prefix' => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('product_categories', 'code_prefix')->ignore($category->id)->where('workspace_id', current_workspace()->id)],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'tracking_mode' => ['nullable', Rule::in(ProductCategory::TRACKING_MODES)],
            'karat' => ['required_if:tracking_mode,weight_pool', 'nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $validated['code_prefix'] = strtoupper($validated['code_prefix']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['tracking_mode'] = $validated['tracking_mode'] ?? 'serialized';
        $validated['karat'] = $validated['tracking_mode'] === 'weight_pool' ? $validated['karat'] : null;

        $category->update($validated);

        return redirect()->route('categories.index')->with('status', 'تم تحديث التصنيف.');
    }

    public function destroy(ProductCategory $category)
    {
        if ($category->jewelryItems()->exists()) {
            return back()->with('error', 'لا يمكن حذف تصنيف مرتبط بقطع مخزون.');
        }

        if (\App\Models\PriceQuoteLine::where('product_category_id', $category->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف تصنيف مرتبط بعروض أسعار.');
        }

        $category->delete();

        return back()->with('status', 'تم حذف التصنيف.');
    }
}
