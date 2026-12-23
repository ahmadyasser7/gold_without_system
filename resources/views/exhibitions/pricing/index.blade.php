@extends('layouts.app')

@section('title', 'تسعير جماعي — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-pricing-filters", "title": "فلترة القطع", "description": "ضيّق القائمة بالتصنيف أو بمصدر القطعة (من المخزون أو خارجية) قبل اختيار ما تريد تسعيره."},
    {"id": "exhibition-pricing-table", "title": "اختيار القطع", "description": "حدّد القطع التي تريد تسعيرها بالصندوق على اليمين، أو حدّد الكل من رأس الجدول. تظهر تكلفة كل قطعة وسعرها الحالي وقيمتها المُصرّح بها."},
    {"id": "exhibition-pricing-apply", "title": "تطبيق التسعير الجماعي", "description": "اختر طريقة التسعير (سعر ثابت، مضاعف تكلفة، نسبة ربح، أو خصم) وأدخل القيمة (إلزامي)، وحدّد ماذا يحدث للقيمة المُصرّحة (اختياري). ثم اضغط \"تطبيق التسعير\" ليُطبّق على القطع المحددة."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.show', $exhibition).'#products',
        'title' => 'تسعير جماعي — '.$exhibition->name,
    ])

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-[#16856B]">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4" data-onboarding-id="exhibition-pricing-filters">
            <form method="GET" action="{{ route('exhibitions.pricing.index', $exhibition) }}" class="flex flex-wrap items-center gap-3" id="filterForm">
                <select name="category_id" onchange="document.getElementById('filterForm').submit()" class="{{ $field }} w-auto">
                    <option value="">كل التصنيفات</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) $categoryId === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="source_type" onchange="document.getElementById('filterForm').submit()" class="{{ $field }} w-auto">
                    <option value="all" {{ $sourceType === 'all' ? 'selected' : '' }}>كل المصادر</option>
                    <option value="inventory" {{ $sourceType === 'inventory' ? 'selected' : '' }}>من المخزون</option>
                    <option value="external" {{ $sourceType === 'external' ? 'selected' : '' }}>خارجية</option>
                </select>
            </form>
            <span class="mr-auto text-xs text-slate-400">{{ $products->count() }} قطعة</span>
        </div>

        <form method="POST" action="{{ route('exhibitions.pricing.update', $exhibition) }}" id="pricingForm">
            @csrf
            <div class="overflow-x-auto" data-onboarding-id="exhibition-pricing-table">
                <table class="w-full min-w-[800px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-4 py-3"><input type="checkbox" id="select-all" class="h-4 w-4 rounded border-slate-300"></th>
                            <th class="px-4 py-3">القطعة</th>
                            <th class="px-4 py-3">التصنيف</th>
                            <th class="px-4 py-3">التكلفة</th>
                            <th class="px-4 py-3">السعر الحالي</th>
                            <th class="px-4 py-3">القيمة المُصرّح بها</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-4 py-2.5"><input type="checkbox" name="product_ids[]" value="{{ $product->id }}" class="product-checkbox h-4 w-4 rounded border-slate-300"></td>
                                <td class="px-4 py-2.5">
                                    <span class="font-mono text-xs font-bold text-[#7F1D2D]">{{ $product->item_code }}</span>
                                    <span class="text-xs text-slate-500">{{ $product->name }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $product->category->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ number_format($product->cost_price, 2) }}</td>
                                <td class="px-4 py-2.5 font-bold text-slate-800">{{ number_format($product->exhibition_price, 2) }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ number_format($product->declared_value, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-xs text-slate-400">ما فيه قطع مطابقة.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 bg-slate-50/60 p-5" data-onboarding-id="exhibition-pricing-apply">
                <h3 class="mb-3 text-sm font-bold text-slate-800">تطبيق تسعير جماعي على القطع المحددة</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">طريقة التسعير</label>
                        <select name="price_mode" class="{{ $field }}">
                            <option value="set_price">سعر ثابت</option>
                            <option value="cost_multiplier">مضاعف التكلفة (×)</option>
                            <option value="profit_percent">نسبة ربح فوق التكلفة (%)</option>
                            <option value="discount_percent">خصم من السعر الحالي (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">القيمة</label>
                        <input type="number" step="0.01" min="0" name="price_value" required class="{{ $field }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">القيمة المُصرّح بها @include('partials._help-tip', ['text' => 'القيمة اللي تُذكر عن القطعة في خطابات الجمارك والمباحث عند إخراجها للمعرض. تختلف عن سعر البيع، ولا تدخل في فواتير البيع ولا في المحاسبة. لو ما تسوي خطابات جمارك اتركها فاضية.'])</label>
                        <select name="declared_value_mode" id="declared-value-mode" class="{{ $field }}">
                            <option value="keep">تبقى كما هي</option>
                            <option value="match_price">= السعر الجديد</option>
                            <option value="percent_of_price">نسبة % من السعر الجديد</option>
                        </select>
                    </div>
                    <div id="declared-value-percent-field" class="hidden">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">النسبة %</label>
                        <input type="number" step="0.01" min="0" max="100" name="declared_value_percent" class="{{ $field }}">
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <span id="selected-count" class="text-xs text-slate-500">0 قطعة محددة</span>
                    <button type="submit" data-confirm="تطبيق التسعير الجديد على القطع المحددة؟" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-6 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                        <i data-lucide="tags" class="h-4 w-4"></i>
                        تطبيق التسعير
                    </button>
                </div>
            </div>
        </form>
    </section>
</div>

<script>
(function () {
    var selectAll = document.getElementById('select-all');
    var checkboxes = document.querySelectorAll('.product-checkbox');
    var countEl = document.getElementById('selected-count');

    function updateCount() {
        var checked = document.querySelectorAll('.product-checkbox:checked').length;
        countEl.textContent = checked + ' قطعة محددة';
    }

    selectAll.addEventListener('change', function () {
        checkboxes.forEach(function (cb) { cb.checked = selectAll.checked; });
        updateCount();
    });
    checkboxes.forEach(function (cb) { cb.addEventListener('change', updateCount); });

    var declaredMode = document.getElementById('declared-value-mode');
    var percentField = document.getElementById('declared-value-percent-field');
    declaredMode.addEventListener('change', function () {
        percentField.classList.toggle('hidden', declaredMode.value !== 'percent_of_price');
    });

    document.getElementById('pricingForm').addEventListener('submit', function (e) {
        if (document.querySelectorAll('.product-checkbox:checked').length === 0) {
            e.preventDefault();
            alert('حدد قطعة واحدة على الأقل.');
        }
    });
})();
</script>
@endsection
