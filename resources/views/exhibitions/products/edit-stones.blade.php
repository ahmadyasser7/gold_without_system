@extends('layouts.app')

@section('title', 'أوزان الأحجار — '.$product->item_code)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-stones-edit-note", "title": "لماذا هذه الأوزان؟", "description": "تُستخدم فقط لحساب \"وزن الذهب الصافي\" في خطابات الجمارك والمباحث. لا تؤثر على وزن القطعة الأساسي ولا على تكلفتها."},
    {"id": "exhibition-stones-edit-fields", "title": "أوزان الأحجار", "description": "الحقول الثلاثة كلها اختيارية: وزن الألماس، والحجر الملون، والحجر الكبير (بالجرام، صفر أو أكثر). اترك الحقل فارغًا لو القطعة لا تحتوي هذا النوع، ثم اضغط \"حفظ\"."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[700px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.products.index', $exhibition),
        'title' => 'أوزان الأحجار — '.$product->item_code,
    ])

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div data-onboarding-id="exhibition-stones-edit-note" class="mb-4 flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-6 text-slate-500">
        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"></i>
        <span>تُستخدم هذي الأوزان فقط لحساب "وزن الذهب الصافي" بخطابات الجمارك والمباحث — ما تؤثر على وزن القطعة الأساسي ({{ number_format($product->weight_g, 3) }} جم) ولا على تكلفتها.</span>
    </div>

    <form method="POST" action="{{ route('exhibitions.products.update-stones', [$exhibition, $product]) }}">
        @csrf
        @method('PATCH')
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div data-onboarding-id="exhibition-stones-edit-fields" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وزن الألماس (جم)</label>
                    <input type="number" step="0.001" min="0" name="diamond_weight" value="{{ old('diamond_weight', $product->diamond_weight) }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وزن الحجر الملون (جم)</label>
                    <input type="number" step="0.001" min="0" name="colored_stone_weight" value="{{ old('colored_stone_weight', $product->colored_stone_weight) }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وزن الحجر الكبير (جم)</label>
                    <input type="number" step="0.001" min="0" name="large_stone_weight" value="{{ old('large_stone_weight', $product->large_stone_weight) }}" class="{{ $field }}">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4">
                <a href="{{ route('exhibitions.products.index', $exhibition) }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
