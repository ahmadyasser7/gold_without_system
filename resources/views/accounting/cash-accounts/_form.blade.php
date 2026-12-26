@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php $field = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]'; @endphp

<div class="space-y-4">
    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">الاسم</label>
        <input type="text" name="name" value="{{ old('name', $cashAccount->name ?? '') }}" required class="{{ $field }}">
    </div>

    <div>
        <x-search-select name="type" label="النوع"
            :selected="old('type', $cashAccount->type ?? 'cash')"
            :options="[['id' => 'cash', 'label' => 'نقدي (صندوق)'], ['id' => 'bank', 'label' => 'بنكي']]"
            placeholder="اختر..." searchPlaceholder="ابحث..." />
    </div>

    <div>
        <x-search-select name="ledger_account_id" label="الحساب المحاسبي المرتبط"
            :selected="old('ledger_account_id', $cashAccount->ledger_account_id ?? '')"
            :options="$ledgerAccounts->map(fn ($la) => ['id' => $la->id, 'label' => $la->code.' — '.$la->name_ar])"
            placeholder="— بدون ربط —" searchPlaceholder="ابحث بالاسم أو الكود..." />
        <p class="mt-1 text-xs text-slate-500">يلزم يكون حساب أصول مدين، نشط، وقابل للترحيل.</p>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">الرصيد الافتتاحي</label>
        <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', $cashAccount->opening_balance ?? 0) }}" class="{{ $field }}">
    </div>

    @php
        $setting = \App\Models\Setting::current();
        $accountId = isset($cashAccount) ? (int) $cashAccount->id : 0;
        $isCash = old('type', $cashAccount->type ?? 'cash') === 'cash';
    @endphp
    <div class="space-y-2 rounded-lg border border-slate-200 bg-slate-50/60 p-3" data-default-flags>
        <p class="text-xs font-semibold text-slate-500">الافتراضي عند الدفع (يُحدَّد هذا الصندوق تلقائيًا في الفواتير)</p>
        <label data-flag-for="cash" class="flex items-center gap-2 text-sm text-slate-700 {{ $isCash ? '' : 'hidden' }}">
            <input type="checkbox" name="default_for_cash" value="1" class="rounded border-slate-300" @checked(old('default_for_cash', $accountId && (int) $setting->default_cash_account_id === $accountId))>
            افتراضي للدفع نقدًا
        </label>
        <label data-flag-for="bank" class="flex items-center gap-2 text-sm text-slate-700 {{ $isCash ? 'hidden' : '' }}">
            <input type="checkbox" name="default_for_card" value="1" class="rounded border-slate-300" @checked(old('default_for_card', $accountId && (int) $setting->default_card_account_id === $accountId))>
            افتراضي للدفع بالشبكة
        </label>
        <label data-flag-for="bank" class="flex items-center gap-2 text-sm text-slate-700 {{ $isCash ? 'hidden' : '' }}">
            <input type="checkbox" name="default_for_transfer" value="1" class="rounded border-slate-300" @checked(old('default_for_transfer', $accountId && (int) $setting->default_transfer_account_id === $accountId))>
            افتراضي للتحويل البنكي
        </label>
    </div>
    <script>
        (function () {
            var typeInput = document.querySelector('input[name="type"]');
            var box = document.querySelector('[data-default-flags]');
            if (!typeInput || !box) return;
            function sync() {
                var isCash = typeInput.value === 'cash';
                box.querySelectorAll('[data-flag-for]').forEach(function (l) {
                    var show = (l.dataset.flagFor === 'cash') === isCash;
                    l.classList.toggle('hidden', !show);
                    if (!show) l.querySelector('input').checked = false;
                });
            }
            typeInput.addEventListener('change', sync);
        })();
    </script>

    @if (isset($cashAccount))
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" {{ old('is_active', $cashAccount->is_active) ? 'checked' : '' }}>
            مفعّل
        </label>
    @endif
</div>

<div class="mt-6 flex items-center gap-3">
    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-[#A8B0BB] hover:opacity-90"
        style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
        حفظ
    </button>
    <a href="{{ route('accounting.cash-accounts.index') }}" class="text-sm text-slate-500 hover:text-slate-700">إلغاء</a>
</div>
