<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Support\Facades\Date;

class SubscriptionController extends Controller
{
    public function index()
    {
        $companyName = Setting::current()->company_name ?: config('app.name');
        $expiresAtRaw = config('subscription.expires_at');
        $expiresAt = $expiresAtRaw ? Date::parse($expiresAtRaw) : null;
        $expired = $expiresAt && Date::now()->greaterThan($expiresAt);
        $daysRemaining = $expiresAt ? (int) Date::now()->diffInDays($expiresAt, false) : null;

        return view('subscription.index', compact('companyName', 'expiresAt', 'expired', 'daysRemaining'));
    }

    public function expired()
    {
        $expiresAtRaw = config('subscription.expires_at');
        $expiresAt = $expiresAtRaw ? Date::parse($expiresAtRaw) : null;

        if (! $expiresAt || ! Date::now()->greaterThan($expiresAt)) {
            return redirect()->route('dashboard');
        }

        $companyName = Setting::current()->company_name ?: config('app.name');
        $contactPhone = config('subscription.contact_phone');

        return view('subscription.expired', compact('companyName', 'expiresAt', 'contactPhone'));
    }
}
