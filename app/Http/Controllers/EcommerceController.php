<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\StoreReservation;
use App\Services\SalesDocumentPostingService;
use Illuminate\Http\Request;

class EcommerceController extends Controller
{
    public function index(Request $request)
    {
        return view('ecommerce.index');
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'store_webhook_url' => ['nullable', 'url', 'max:255'],
            'store_webhook_secret' => ['nullable', 'string', 'max:255'],
            'store_reservation_hold_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        Setting::current()->update($validated);

        return back()->with('status', 'تم تحديث إعدادات الربط بالمتجر.');
    }

    public function storeToken(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $token = current_employee()
            ->createToken($validated['name'], ['store:catalog', 'store:reservations', 'store:customers'], now()->addDays(90))
            ->plainTextToken;

        return back()->with('status', 'تم توليد التوكن.')->with('newToken', $token);
    }

    public function destroyToken(Request $request, $token)
    {
        current_employee()->tokens()->where('id', $token)->delete();

        return back()->with('status', 'تم إلغاء التوكن.');
    }

    public function releaseReservation(StoreReservation $reservation, SalesDocumentPostingService $service)
    {
        $service->expireStoreReservation($reservation);

        return back()->with('status', 'تم تحرير السند وإرجاع القطع لحالة متوفرة.');
    }
}
