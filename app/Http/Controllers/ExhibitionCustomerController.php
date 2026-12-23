<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExhibitionCustomerController extends Controller
{
    public function store(Request $request, Exhibition $exhibition)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'customer_id' => ['nullable', 'integer', TenantRule::exists('customers')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = $exhibition->customers()->create($validated);

        if ($request->expectsJson()) {
            return response()->json(['id' => $customer->id, 'name' => $customer->name], 201);
        }

        return back()->with('status', 'تمت إضافة عميل المعرض.');
    }
}
