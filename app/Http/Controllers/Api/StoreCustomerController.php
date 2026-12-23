<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class StoreCustomerController extends Controller
{
    /**
     * إيجاد/إنشاء عميل حقيقي (جدول customers) من بيانات تسجيل عميل بالمتجر — بحقل source=store.
     */
    public function sync(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'store_external_id' => ['nullable', 'string', 'max:100'],
        ]);

        $customer = $this->findExisting($validated);

        if ($customer) {
            $customer->update([
                'name' => $validated['name'],
                'store_external_id' => $validated['store_external_id'] ?? $customer->store_external_id,
            ]);

            return response()->json($customer);
        }

        $customer = Customer::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'source' => 'store',
            'store_external_id' => $validated['store_external_id'] ?? null,
        ]);

        return response()->json($customer, 201);
    }

    private function findExisting(array $data): ?Customer
    {
        if (! empty($data['phone']) && $customer = Customer::where('phone', $data['phone'])->first()) {
            return $customer;
        }

        if (! empty($data['email']) && $customer = Customer::where('email', $data['email'])->first()) {
            return $customer;
        }

        return null;
    }
}
