{{-- مودال سجل النسخ المعتمدة (المرحلة 3 — نسخ طباعة معتمدة مجمَّدة). يُحمَّل محتواه
     بfetch عند الفتح (partial exhibitions.transfer-vouchers._print-snapshots-list) عشان
     يعكس آخر نسخ مُعتمدة فعليًا — نفس نمط مودال سجل تعديلات السعر
     (exhibitions/products/_price-modals.blade.php). --}}
<dialog id="printSnapshotsModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex max-h-[calc(100vh-3rem)] flex-col">
        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="shield-check" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-800">سجل النسخ المعتمدة</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $voucher->voucher_no }}</p>
                </div>
            </div>
            <button type="button" data-close-print-snapshots-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5" data-print-snapshots-content>
            <p class="px-4 py-8 text-center text-xs text-slate-400">جارٍ التحميل...</p>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('printSnapshotsModal');
    var content = modal ? modal.querySelector('[data-print-snapshots-content]') : null;
    var openBtn = document.querySelector('[data-open-print-snapshots]');
    var indexUrl = @json(route('exhibitions.vouchers.print-snapshots.index', [$exhibition, $voucher]));

    if (!modal || !content || !openBtn) return;

    function openModal() {
        content.innerHTML = '<p class="px-4 py-8 text-center text-xs text-slate-400">جارٍ التحميل...</p>';
        if (!modal.open) modal.showModal();
        document.body.classList.add('overflow-hidden');

        fetch(indexUrl, { headers: { Accept: 'text/html' } })
            .then(function (res) {
                if (!res.ok) throw new Error('server');
                return res.text();
            })
            .then(function (html) {
                content.innerHTML = html;
                if (window.lucide) window.lucide.createIcons();
            })
            .catch(function () {
                content.innerHTML = '<p class="px-4 py-8 text-center text-xs text-red-500">تعذّر تحميل السجل، حاول مرة أخرى.</p>';
            });
    }

    function closeModal() {
        modal.close();
        document.body.classList.remove('overflow-hidden');
    }

    openBtn.addEventListener('click', openModal);
    modal.querySelectorAll('[data-close-print-snapshots-modal]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
    });
    modal.addEventListener('cancel', function () { document.body.classList.remove('overflow-hidden'); });
    modal.addEventListener('click', function (event) { if (event.target === modal) closeModal(); });
});
</script>
