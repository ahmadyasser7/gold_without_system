<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionSupplier;
use Illuminate\Http\Request;

class ExhibitionSupplierController extends Controller
{
    public function store(Request $request, Exhibition $exhibition)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier = $exhibition->suppliers()->create($validated);

        if ($request->expectsJson()) {
            return response()->json(['id' => $supplier->id, 'name' => $supplier->name], 201);
        }

        return back()->with('status', 'تمت إضافة المورد.');
    }
}
