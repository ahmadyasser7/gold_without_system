<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\StoreReservation;
use App\Services\SalesDocumentPostingService;
use App\Support\TenantRule;
use Illuminate\Http\Request;

class StoreReservationController extends Controller
{
    /**
     * استعلام حالة سند حجز — يستخدمه المتجر للتحقق من آخر حالة معروفة (بديل/مكمّل للـ webhook عند فقدانه أو انقطاع الشبكة).
     */
    public function show(StoreReservation $reservation)
    {
        $reservation->load('lines.jewelryItem', 'customer');

        $invoice = $reservation->status === 'purchased'
            ? SalesInvoice::where('source_type', 'store_reservation')->where('source_id', $reservation->id)->first()
            : null;

        return response()->json([
            'reservation' => $reservation,
            'invoice' => $invoice,
        ]);
    }

    /**
     * إنشاء سند أمانة تبع المتجر — يُستدعى عند إضافة قطعة للسلة/بدء الدفع، يحجز القطعة فورًا.
     */
    public function store(Request $request, SalesDocumentPostingService $service)
    {
        $validated = $request->validate([
            'customer.name' => ['required', 'string', 'max:150'],
            'customer.phone' => ['nullable', 'string', 'max:50'],
            'customer.email' => ['nullable', 'email', 'max:150'],
            'customer.store_external_id' => ['nullable', 'string', 'max:100'],
            'tax_mode' => ['required', 'in:none,exclusive,inclusive'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.jewelry_item_id' => ['required', 'integer', TenantRule::exists('jewelry_items')],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $customer = $this->resolveCustomer($validated['customer']);

        $reservation = $service->createStoreReservation([
            'customer_id' => $customer->id,
            'tax_mode' => $validated['tax_mode'],
            'notes' => $validated['notes'] ?? null,
            'lines' => $validated['lines'],
        ]);

        return response()->json($reservation->load('lines.jewelryItem'), 201);
    }

    /**
     * تحقق حي وقت الدفع + تحويل السند لفاتورة بيع مسودة (نفس آلية تحويل سند الأمانة العادي).
     */
    public function confirm(StoreReservation $reservation, Request $request, SalesDocumentPostingService $service)
    {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'in:cash,transfer,card'],
        ]);

        $invoice = $service->convertStoreReservationToInvoice($reservation, [
            'tax_mode' => $reservation->tax_mode,
            'payment_method' => $validated['payment_method'] ?? null,
        ]);

        return response()->json($invoice->load('lines'));
    }

    /**
     * إلغاء صريح من الزبون قبل انتهاء المهلة (نفس مسار التحرير عند انتهاء المهلة).
     */
    public function cancel(StoreReservation $reservation, SalesDocumentPostingService $service)
    {
        $return = $service->expireStoreReservation($reservation);

        return response()->json($return);
    }

    private function resolveCustomer(array $data): Customer
    {
        if (! empty($data['phone']) && $customer = Customer::where('phone', $data['phone'])->first()) {
            return $customer;
        }

        if (! empty($data['email']) && $customer = Customer::where('email', $data['email'])->first()) {
            return $customer;
        }

        return Customer::create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'source' => 'store',
            'store_external_id' => $data['store_external_id'] ?? null,
        ]);
    }
}
