@extends('layouts.app')

@section('title', $shop->exists ? 'تعديل المحل' : 'إنشاء محل')

@section('content')
@php $field = 'mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-[#7F1D2D] focus:outline-none focus:ring-2 focus:ring-[#7F1D2D]/20'; @endphp
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ $shop->exists ? route('main.shops.show', $shop) : route('main.shops.index') }}" class="text-sm font-bold text-[#7F1D2D]">→ {{ $shop->exists ? $shop->name : 'المحلات والأفرع' }}</a>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-800">{{ $shop->exists ? 'تعديل بيانات المحل' : 'إنشاء محل جديد' }}</h1>
        @unless ($shop->exists)<p class="text-sm text-slate-500">بعد الحفظ تنتقل لرسم المخطط وتحديد الأفرع.</p>@endunless
    </div>

    <form method="POST" action="{{ $shop->exists ? route('main.shops.update', $shop) : route('main.shops.store') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($shop->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="text-sm font-bold text-slate-700">اسم المحل</label>
                <input id="name" name="name" value="{{ old('name', $shop->name) }}" required class="{{ $field }}">
                @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="city" class="text-sm font-bold text-slate-700">المدينة / الحي</label>
                <input id="city" name="city" value="{{ old('city', $shop->city) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="address" class="text-sm font-bold text-slate-700">العنوان</label>
                <input id="address" name="address" value="{{ old('address', $shop->address) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="area" class="text-sm font-bold text-slate-700">المساحة الإجمالية (م²)</label>
                <input id="area" name="area" type="number" step="0.01" min="0" value="{{ old('area', $shop->area) }}" class="{{ $field }}">
                @error('area')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="notes" class="text-sm font-bold text-slate-700">ملاحظات</label>
            <textarea id="notes" name="notes" rows="3" class="{{ $field }}">{{ old('notes', $shop->notes) }}</textarea>
        </div>
        <div class="flex justify-end gap-3">
            <button class="rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-extrabold text-white hover:bg-[#5B1520]">{{ $shop->exists ? 'حفظ' : 'التالي: رسم المخطط ←' }}</button>
        </div>
    </form>

    @if ($shop->exists)
        <form method="POST" action="{{ route('main.shops.destroy', $shop) }}" onsubmit="return confirm('حذف المحل بكل أفرعه وعقوده؟');" class="text-left">
            @csrf @method('DELETE')
            <button class="rounded-xl border border-red-200 px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50">حذف المحل</button>
        </form>
    @endif
</div>
@endsection
