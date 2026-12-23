<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\CardType;
use App\Models\Setting;
use App\Support\TenantRule;
use Illuminate\Http\Request;

class CardTypeController extends Controller
{
    public function index()
    {
        $cardTypes = CardType::with('accountingAccount')->orderBy('name')->get();
        $cardFeesEnabled = (bool) Setting::current()->card_fees_enabled;

        return view('settings.card-types', compact('cardTypes', 'cardFeesEnabled') + $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $validated['fee_fixed'] = $validated['fee_fixed'] ?? 0;

        CardType::create($validated);

        return redirect()->route('settings.card-types.index')->with('status', 'تمت إضافة نوع البطاقة.');
    }

    public function update(Request $request, CardType $cardType)
    {
        $validated = $this->validated($request);
        $validated['fee_fixed'] = $validated['fee_fixed'] ?? 0;
        $validated['is_active'] = $request->boolean('is_active', true);

        $cardType->update($validated);

        return redirect()->route('settings.card-types.index')->with('status', 'تم تحديث نوع البطاقة.');
    }

    public function toggle(Request $request)
    {
        $enabled = $request->boolean('card_fees_enabled');
        Setting::current()->update(['card_fees_enabled' => $enabled]);

        return redirect()->route('settings.card-types.index')->with('status', $enabled
            ? 'تم تفعيل رسوم البطاقات. أضف أنواع البطاقات ونسبها ليظهر الاختيار في فواتير البيع.'
            : 'تم إلغاء تفعيل رسوم البطاقات. ستظهر في الفواتير تسميات ثابتة (بطاقة، مدى، فيزا، ماستر كارد) بدون رسوم.');
    }

    public function destroy(CardType $cardType)
    {
        if ($cardType->salesInvoices()->exists()) {
            return back()->with('error', 'لا يمكن حذف نوع بطاقة مستخدم بفواتير بيع.');
        }

        $cardType->delete();

        return back()->with('status', 'تم حذف نوع البطاقة.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'fee_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'fee_fixed' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'accounting_account_id' => ['required', TenantRule::exists('accounting_accounts')],
        ]);
    }

    private function formData(): array
    {
        return [
            'accounts' => AccountingAccount::where('is_group', false)->where('is_active', true)
                ->orderBy('code')->get(['id', 'code', 'name_ar']),
        ];
    }
}
