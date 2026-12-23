<?php

namespace App\Http\Controllers;

use App\Models\ItemVariantValue;
use App\Models\ProductVariantDefinition;
use Illuminate\Http\Request;

class ProductVariantDefinitionController extends Controller
{
    public function index()
    {
        $definitions = ProductVariantDefinition::orderBy('sort_order')->orderBy('name')->get();

        return view('variant-definitions.index', compact('definitions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:30'],
            'value_type' => ['required', 'in:number,text'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        ProductVariantDefinition::create($validated + ['sort_order' => $validated['sort_order'] ?? 0]);

        return redirect()->route('variant-definitions.index')->with('status', 'تمت إضافة المتغير.');
    }

    public function update(Request $request, ProductVariantDefinition $variantDefinition)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:30'],
            'value_type' => ['required', 'in:number,text'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $variantDefinition->update($validated);

        return redirect()->route('variant-definitions.index')->with('status', 'تم تحديث المتغير.');
    }

    public function destroy(ProductVariantDefinition $variantDefinition)
    {
        if (ItemVariantValue::where('variant_definition_id', $variantDefinition->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف متغير مستخدم بقطع.');
        }

        $variantDefinition->delete();

        return back()->with('status', 'تم حذف المتغير.');
    }
}
