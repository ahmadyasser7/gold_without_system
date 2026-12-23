@extends('layouts.app')

@section('title', $branch->name.' - '.$shop->name)

@section('content')
@php
    $field = 'mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-[#7F1D2D] focus:outline-none focus:ring-2 focus:ring-[#7F1D2D]/20';
    $statusLabels = ['paid' => ['مدفوعة', 'bg-emerald-100 text-emerald-900'], 'due' => ['مستحقة', 'bg-amber-100 text-amber-900'], 'upcoming' => ['قادمة', 'bg-slate-100 text-slate-700']];
    $linkedWorkspace = $branch->linked_workspace_id ? \App\Models\Workspace::find($branch->linked_workspace_id) : null;
@endphp
<div class="mx-auto max-w-5xl space-y-5">
    <div>
        <a href="{{ route('main.shops.show', $shop) }}" class="text-sm font-bold text-[#7F1D2D]">→ مخطط {{ $shop->name }}</a>
        <div class="mt-1 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-extrabold text-slate-800">{{ $branch->name }}</h1>
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $branch->isRented() ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">{{ $branch->isRented() ? 'مؤجَّر' : 'مالك' }}</span>
            @if ($lease && $branch->isRented())
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $lease->isActive() ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-700' }}">{{ $lease->isActive() ? 'العقد ساري' : 'العقد منتهٍ أو لم يبدأ' }}</span>
            @endif
        </div>
    </div>

    @if (! $branch->isRented())
        <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm">
            هذا فرع مملوك نعمل به
            @if ($linkedWorkspace) — مرتبط بمساحة العمل «{{ $linkedWorkspace->name }}»@else — غير مرتبط بمساحة عمل بعد (يُحدَّد من المخطط)@endif.
        </div>
    @else
        <form method="POST" action="{{ route('main.shops.branches.lease.update', [$shop, $branch]) }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf @method('PUT')
            <h2 class="text-lg font-extrabold text-slate-800">{{ $lease ? 'بيانات العقد' : 'إنشاء عقد إيجار' }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div><label for="tenant_name" class="text-sm font-bold text-slate-700">المستأجر</label>
                    <input id="tenant_name" name="tenant_name" value="{{ old('tenant_name', $lease?->tenant_name) }}" required class="{{ $field }}">@error('tenant_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="tenant_phone" class="text-sm font-bold text-slate-700">جوال المستأجر</label>
                    <input id="tenant_phone" name="tenant_phone" value="{{ old('tenant_phone', $lease?->tenant_phone) }}" class="{{ $field }}"></div>
                <div><label for="monthly_rent" class="text-sm font-bold text-slate-700">الإيجار الشهري (ر.س)</label>
                    <input id="monthly_rent" name="monthly_rent" type="number" step="0.01" min="0.01" value="{{ old('monthly_rent', $lease?->monthly_rent) }}" required class="{{ $field }}">@error('monthly_rent')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="start_date" class="text-sm font-bold text-slate-700">بداية العقد</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $lease?->start_date?->toDateString()) }}" required class="{{ $field }}"></div>
                <div><label for="end_date" class="text-sm font-bold text-slate-700">نهاية العقد</label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $lease?->end_date?->toDateString()) }}" required class="{{ $field }}">@error('end_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="due_day" class="text-sm font-bold text-slate-700">يوم الاستحقاق من الشهر</label>
                    <input id="due_day" name="due_day" type="number" min="1" max="31" value="{{ old('due_day', $lease?->due_day ?? 1) }}" required class="{{ $field }}"></div>
            </div>
            <div><label for="notes" class="text-sm font-bold text-slate-700">ملاحظات</label>
                <textarea id="notes" name="notes" rows="2" class="{{ $field }}">{{ old('notes', $lease?->notes) }}</textarea></div>
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs text-slate-500">حفظ العقد يولّد جدول الدفعات الشهرية. الدفعات المسددة لا تتغير. تسجيل فقط — لا قيود محاسبية.</p>
                <button class="rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-extrabold text-white hover:bg-[#5B1520]">{{ $lease ? 'حفظ العقد' : 'إنشاء العقد' }}</button>
            </div>
        </form>

        @if ($lease)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                    <h2 class="text-lg font-extrabold text-slate-800">جدول الدفعات</h2>
                    <form method="POST" action="{{ route('main.shops.branches.lease.destroy', [$shop, $branch, $lease]) }}" onsubmit="return confirm('حذف العقد وجدول دفعاته؟');">
                        @csrf @method('DELETE')
                        <button class="text-sm font-bold text-red-700">حذف العقد</button>
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-right text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-600"><tr><th class="px-5 py-3">الاستحقاق</th><th class="px-5 py-3">المبلغ</th><th class="px-5 py-3">الحالة</th><th class="px-5 py-3">تاريخ السداد</th><th class="px-5 py-3">إجراء</th></tr></thead>
                        <tbody>
                            @foreach ($lease->payments as $payment)
                                @php [$label, $cls] = $statusLabels[$payment->status()]; @endphp
                                <tr class="border-t border-slate-100">
                                    <td class="px-5 py-3">{{ $payment->due_date->format('Y-m-d') }}</td>
                                    <td class="px-5 py-3 font-bold">{{ number_format($payment->amount, 2) }}</td>
                                    <td class="px-5 py-3"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $cls }}">{{ $label }}</span></td>
                                    <td class="px-5 py-3">{{ $payment->paid_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td class="px-5 py-3">
                                        @if ($payment->paid_at)
                                            <form method="POST" action="{{ route('main.shops.payments.unpay', [$shop, $branch, $payment]) }}">@csrf @method('PATCH')<button class="text-xs font-bold text-slate-600 underline">إلغاء السداد</button></form>
                                        @else
                                            <form method="POST" action="{{ route('main.shops.payments.pay', [$shop, $branch, $payment]) }}" class="flex items-center gap-2">@csrf @method('PATCH')
                                                <input type="date" name="paid_at" value="{{ today()->toDateString() }}" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <button class="rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-white">تسجيل دفعة</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
