{{--
    مودل تصدير Excel قابل لإعادة الاستخدام عبر صفحات التقارير.
    المُعطيات المتوقعة:
    - modalId: معرّف الـ<dialog>
    - exportAction: رابط مسار التصدير
    - currentFilters: مصفوفة الفلاتر الحالية (تُحفظ كحقول مخفية حتى لا تُفقد عند التصدير)
    - sections: [['key'=>'overview','label'=>'نظرة عامة','icon'=>'layout-grid'], ...]
    - columnsSectionKey: مفتاح القسم صاحب الجدول التفصيلي القابل لتخصيص أعمدته (اختياري)
    - columnsTitle: عنوان ورقة الأعمدة القابلة للتخصيص
    - columns: [['key'=>'...','label'=>'...','required'=>bool], ...]
--}}
@php
    $columns = $columns ?? [];
@endphp

<dialog id="{{ $modalId }}" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">تصدير التقرير إلى Excel</h2>
                <p class="mt-0.5 text-xs text-slate-400">اختر الأقسام التي تريد تضمينها في الملف</p>
            </div>
        </div>
        <button type="button" data-close-{{ $modalId }} aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="GET" action="{{ $exportAction }}" class="max-h-[calc(100vh-9rem)] space-y-4 overflow-y-auto px-5 py-5">
        @foreach ($currentFilters ?? [] as $key => $value)
            @if (! is_null($value) && $value !== '')
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach

        <div>
            <p class="mb-2 text-xs font-bold text-slate-600">أقسام التقرير</p>
            <div class="space-y-1.5">
                @foreach ($sections as $section)
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <input type="checkbox" name="sections[]" value="{{ $section['key'] }}" checked
                            class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                        <i data-lucide="{{ $section['icon'] }}" class="h-4 w-4 text-slate-400"></i>
                        {{ $section['label'] }}
                    </label>
                @endforeach
            </div>
        </div>

        @if (! empty($columns))
            <details class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5">
                <summary class="cursor-pointer text-xs font-bold text-slate-600">تخصيص أعمدة «{{ $columnsTitle }}» (اختياري)</summary>
                <div class="mt-2.5 grid grid-cols-2 gap-1.5">
                    @foreach ($columns as $col)
                        <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white {{ ! empty($col['required']) ? 'opacity-60' : '' }}">
                            <input type="checkbox" name="columns[]" value="{{ $col['key'] }}" checked
                                {{ ! empty($col['required']) ? 'disabled' : '' }}
                                class="h-3.5 w-3.5 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                            {{ $col['label'] }}
                        </label>
                        @if (! empty($col['required']))
                            <input type="hidden" name="columns[]" value="{{ $col['key'] }}">
                        @endif
                    @endforeach
                </div>
                <p class="mt-2 text-[11px] leading-5 text-slate-400">الأعمدة الأساسية (باهتة) لا يمكن استبعادها. باقي الأعمدة اختيارية.</p>
            </details>
        @endif

        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
            <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
            تصدير الملف
        </button>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('{{ $modalId }}');
        if (!modal || modal.dataset.bound === '1') return;
        modal.dataset.bound = '1';

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-{{ $modalId }}]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });
        document.querySelectorAll('[data-close-{{ $modalId }}]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
    });
</script>
