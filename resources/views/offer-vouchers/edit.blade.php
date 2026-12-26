@extends('layouts.app')

@php $isPosted = $voucher->status === 'posted'; @endphp

@section('title', $isPosted ? 'تصحيح سند عرض مُرحّل' : 'تعديل سند عرض')

@section('content')
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('offer-vouchers.show', $voucher),
        'title' => ($isPosted ? 'تصحيح سند عرض مُرحّل ' : 'تعديل سند عرض ').$voucher->voucher_no,
        'badge' => $isPosted
            ? ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-emerald-700']
            : ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @if ($isPosted)
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs leading-6 text-amber-800">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                <i data-lucide="triangle-alert" class="h-4 w-4"></i>
            </span>
            <span>
                <span class="block text-sm font-extrabold">هذا السند مُرحّل</span>
                حفظ التعديل يعيد بناء القيد المحاسبي وأثر المخزون في مكانهما — بلا إلغاء ترحيل وبلا تغيير رقم السند — ويُسجَّل سبب التصحيح بسجل العمليات.
                القطع التي تحرّكت بعد الترحيل (بيع، مرتجع، صرف مستحق، جرد، حجز، معرض) تظهر مقفلة؛ لإخراجها استخدم مرتجع سند عرض.
            </span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('offer-vouchers.update', $voucher) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        {{-- صف علوي: بيانات الطرف + ملخص السند جنب بعض — وتحتها القطع بعرض كامل --}}
        <div class="space-y-5">
            <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
                <div class="space-y-5">
                    @include('offer-vouchers._header-fields')

                    @if ($isPosted)
                        <div class="overflow-hidden rounded-2xl border border-amber-200/80 bg-white shadow-sm">
                            <div class="flex items-center gap-3 border-b border-amber-100 bg-amber-50/60 px-5 py-4">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-800">سبب تصحيح السند المُرحّل</h2>
                                    <p class="text-[11px] text-slate-400">يُحفظ بسجل العمليات مع صورة كاملة قبل وبعد التعديل</p>
                                </div>
                            </div>
                            <div class="p-5">
                                <textarea name="correction_reason" rows="2" required minlength="10"
                                    class="w-full resize-none rounded-xl border border-amber-200 bg-amber-50/60 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100"
                                    placeholder="اكتب سببًا واضحًا لا يقل عن 10 أحرف">{{ old('correction_reason') }}</textarea>
                                @error('correction_reason')
                                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>

                @include('purchases._summary-sidebar', [
                    'showTaxToggle' => false,
                    'saveLabel' => $isPosted ? 'حفظ التصحيح وإعادة بناء القيد' : 'حفظ التعديلات',
                    'saveFootnote' => $isPosted
                        ? 'السند يبقى مُرحّلًا بنفس رقمه، ويُعاد بناء قيده وأثره على المخزون فور الحفظ.'
                        : 'يتم حفظ المستند كمسودة، وتقدر تراجعه وترحّله لاحقًا.',
                ])
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                @include('purchases._line-repeater', ['editMode' => true])
            </div>
        </div>
    </form>
</div>
@endsection
