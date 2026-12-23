@extends('layouts.app')

@section('title', 'معرض جديد')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-create-basics", "title": "بيانات المعرض الأساسية", "description": "اسم المعرض إلزامي. أما المدينة والموقع/القاعة وجهة التنظيم فكلها اختيارية. كود المعرض يُنشأ تلقائيًا من المدينة والسنة."},
    {"id": "exhibition-create-dates", "title": "مدة المعرض", "description": "تاريخ البداية وتاريخ النهاية كلاهما إلزامي، ويجب ألا يسبق تاريخ النهاية تاريخ البداية."},
    {"id": "exhibition-create-actions", "title": "حفظ المعرض", "description": "بعد تعبئة الحقول الإلزامية اضغط \"حفظ المعرض\". يُنشأ المعرض بحالة \"إعداد\" وتنتقل بعدها لصفحته لتكمل تجهيزه."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[900px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.index'),
        'title' => 'إنشاء معرض جديد',
        'badge' => ['label' => 'إعداد', 'class' => 'bg-amber-50 text-amber-700'],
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

    <form method="POST" action="{{ route('exhibitions.store') }}">
        @csrf
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                    <i data-lucide="building-2" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">بيانات المعرض</h2>
                    <p class="text-[11px] text-slate-400">سيُنشأ كود المعرض تلقائيًا بناءً على المدينة والسنة</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div class="sm:col-span-2" data-onboarding-id="exhibition-create-basics">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المعرض <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: معرض الرياض للمجوهرات" class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المدينة</label>
                    <input type="text" name="city" value="{{ old('city') }}" placeholder="الرياض" class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الموقع / القاعة</label>
                    <input type="text" name="location" value="{{ old('location') }}" placeholder="اسم القاعة أو المكان" class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">جهة التنظيم</label>
                    <input type="text" name="organizer_name" value="{{ old('organizer_name') }}" class="{{ $field }}">
                </div>

                <div></div>

                <div data-onboarding-id="exhibition-create-dates">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ البداية <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="start_date" value="{{ old('start_date') }}" required class="{{ $field }} ps-9">
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ النهاية <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="end_date" value="{{ old('end_date') }}" required class="{{ $field }} ps-9">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 px-5 py-4">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-[#A8B0BB] has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-[#7F1D2D]/[0.04]">
                    <input type="checkbox" id="enable_cash_box" name="enable_cash_box" value="1" class="mt-0.5" {{ old('enable_cash_box') ? 'checked' : '' }}>
                    <span>
                        <span class="block text-sm font-bold text-slate-800">تفعيل صندوق نقدية مستقل لهذا المعرض</span>
                        <span class="block text-xs text-slate-500">صندوق منفصل لمبيعات ومصاريف المعرض النقدية — رصيده تشغيلي أثناء نشاط المعرض، ويُسوَّى تلقائيًا لصندوق شركة حقيقي عند الإقفال.</span>
                    </span>
                </label>
                <div id="cash_box_opening_balance_wrap" class="mt-3 max-w-xs {{ old('enable_cash_box') ? '' : 'hidden' }}">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الرصيد الافتتاحي (اختياري)</label>
                    <input type="number" step="0.01" min="0" name="cash_box_opening_balance" value="{{ old('cash_box_opening_balance', 0) }}" inputmode="decimal" placeholder="0.00" class="{{ $field }}">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4" data-onboarding-id="exhibition-create-actions">
                <a href="{{ route('exhibitions.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ المعرض
                </button>
            </div>
        </div>
    </form>
</div>
<script>
    (function () {
        var checkbox = document.getElementById('enable_cash_box');
        var wrap = document.getElementById('cash_box_opening_balance_wrap');
        if (!checkbox || !wrap) return;
        checkbox.addEventListener('change', function () { wrap.classList.toggle('hidden', !checkbox.checked); });
    })();
</script>
@endsection
