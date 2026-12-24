{{--
    مودل اختيار نوع تصدير إكسل لميزان المراجعة — نفس فكرة مودل الطباعة بالضبط (أربعة
    مستويات مستقلة + كل المستويات). المُعطيات المتوقعة: $from, $to
--}}
<dialog id="trialBalanceExportModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#14532D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#14532D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">خيارات تصدير إكسل لميزان المراجعة</h2>
                <p class="mt-0.5 text-xs text-slate-400">اختر مستوى الحسابات اللي تبي تصدّره</p>
            </div>
        </div>
        <button type="button" data-close-trialBalanceExportModal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="GET" action="{{ route('accounting.reports.trial-balance.export') }}" class="space-y-4 px-5 py-5">
        <input type="hidden" name="from" value="{{ $from }}">
        <input type="hidden" name="to" value="{{ $to }}">

        <div class="space-y-1.5">
            @foreach ([
                ['value' => '', 'icon' => 'list-tree', 'label' => 'كل المستويات', 'desc' => 'الشجرة الكاملة، كل الحسابات مع بعض حسب التسلسل'],
                ['value' => '1', 'icon' => 'square', 'label' => 'الحسابات الفردية', 'desc' => 'المستوى الأول فقط — كود برقم واحد (الأصول، الالتزامات...)'],
                ['value' => '2', 'icon' => 'columns-2', 'label' => 'الحسابات الزوجية', 'desc' => 'المستوى الثاني فقط — كود برقمين'],
                ['value' => '3', 'icon' => 'grid-2x2', 'label' => 'حسابات أربع أرقام', 'desc' => 'المستوى الثالث فقط — كود بأربع أرقام'],
                ['value' => '4', 'icon' => 'list', 'label' => 'الحسابات التفصيلية', 'desc' => 'المستوى الرابع فقط — الحسابات التفصيلية'],
            ] as $option)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 transition has-[:checked]:border-[#A8B0BB] has-[:checked]:bg-[#A8B0BB]/[0.06]">
                    <input type="radio" name="level" value="{{ $option['value'] }}"
                        {{ $option['value'] === '' ? 'checked' : '' }}
                        class="mt-0.5 h-4 w-4 shrink-0 text-[#14532D] focus:ring-[#A8B0BB]">
                    <span class="flex items-start gap-2.5">
                        <i data-lucide="{{ $option['icon'] }}" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"></i>
                        <span>
                            <span class="block text-sm font-bold text-slate-700">{{ $option['label'] }}</span>
                            <span class="block text-xs text-slate-400">{{ $option['desc'] }}</span>
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-emerald-700 to-emerald-800 px-5 py-2.5 text-sm font-extrabold text-emerald-50 shadow-[0_10px_28px_rgba(4,120,87,.23)] transition hover:-translate-y-0.5">
            <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
            تنزيل Excel
        </button>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('trialBalanceExportModal');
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

        document.querySelectorAll('[data-open-trialBalanceExportModal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });
        document.querySelectorAll('[data-close-trialBalanceExportModal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
    });
</script>
