<?php

namespace App\Http\Controllers;

use App\Models\ProductVariantDefinition;
use App\Models\VariantPrice;
use Illuminate\Http\Request;

class VariantPriceController extends Controller
{
    public function index()
    {
        $definitions = ProductVariantDefinition::orderBy('sort_order')->get();
        $prices = VariantPrice::pluck('price', 'variant_definition_id');

        $summary = [
            'total' => $definitions->count(),
            'priced' => $prices->count(),
        ];

        return view('variant-prices.index', compact('definitions', 'prices', 'summary'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'prices' => ['required', 'array'],
            'prices.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach ($validated['prices'] as $definitionId => $price) {
            if ($price === null || $price === '') {
                continue;
            }
            VariantPrice::updateOrCreate(
                ['variant_definition_id' => $definitionId],
                ['price' => $price],
            );
        }

        return back()->with('status', 'تم حفظ أسعار المتغيرات.');
    }
}
