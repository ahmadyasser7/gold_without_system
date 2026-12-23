@extends('layouts.app')

@section('title', 'تعديل سند صرف عميل')

@section('content')
<div class="mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="mb-1 text-lg font-semibold text-slate-800">تعديل سند صرف {{ $customerPayout->payout_no }}</h2>
    <p class="mb-4 text-sm text-slate-500">القطع والطرف ثابتة ولا يمكن تغييرها هنا — يمكنك تعديل التاريخ والصندوق والملاحظات فقط.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <table class="mb-4 w-full text-sm">
        <thead class="bg-slate-50 text-right text-xs font-semibold uppercase text-slate-500">
            <tr>
                <th class="px-3 py-2">كود القطعة</th>
                <th class="px-3 py-2">القطعة</th>
                <th class="px-3 py-2">المبلغ المستحق</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($customerPayout->lines as $line)
                <tr>
                    <td class="px-3 py-2 font-mono text-xs">{{ $line->jewelryItem->item_code }}</td>
                    <td class="px-3 py-2">{{ $line->jewelryItem->name ?: ($line->jewelryItem->category->name ?? '') }}</td>
                    <td class="px-3 py-2">{{ number_format($line->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t border-slate-200">
                <td colspan="2" class="px-3 py-2 text-left font-semibold text-slate-700">الإجمالي</td>
                <td class="px-3 py-2 font-bold text-[#7F1D2D]">{{ number_format($customerPayout->total_amount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @php $field = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]'; @endphp
    <form method="POST" action="{{ route('customer-payouts.update', $customerPayout) }}">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">تاريخ السند</label>
                <input type="date" name="payout_date" value="{{ old('payout_date', $customerPayout->payout_date->format('Y-m-d')) }}" required class="{{ $field }}">
            </div>
            <div>
                <x-search-select name="cash_account_id" label="الصندوق" :required="true"
                    :selected="old('cash_account_id', $customerPayout->cash_account_id)"
                    :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                    placeholder="اختر صندوق..." searchPlaceholder="ابحث..." />
            </div>
        </div>

        <div class="mt-4">
            <label class="mb-1 block text-sm font-medium text-slate-700">ملاحظات</label>
            <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes', $customerPayout->notes) }}</textarea>
        </div>

        <div class="mt-6 flex items-center gap-3">
            <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-[#A8B0BB] hover:opacity-90"
                style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
                حفظ التعديلات
            </button>
            <a href="{{ route('customer-payouts.show', $customerPayout) }}" class="text-sm text-slate-500 hover:text-slate-700">إلغاء</a>
        </div>
    </form>
</div>
@endsection
