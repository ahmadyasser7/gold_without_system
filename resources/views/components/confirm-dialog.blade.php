{{--
    مودل تأكيد عام لكل الموقع — يستبدل نافذة confirm() الافتراضية بالمتصفح.
    يُستدعى تلقائيًا لأي <form data-confirm="نص السؤال" data-confirm-tone="danger|warning"> بالصفحة
    (بدون أي JS إضافي بالصفحة نفسها)، أو برمجيًا عبر window.appConfirm(message, options) اللي
    يرجّع Promise<boolean> لأي كود JS يحتاج تأكيد قبل إجراء غير مرتبط بفورم.
--}}
<dialog id="appConfirmDialog" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-sm overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="px-6 pb-5 pt-6">
        <span data-confirm-icon class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl ring-1">
            <i data-lucide="circle-alert" class="h-6 w-6"></i>
        </span>
        <h2 data-confirm-title class="text-base font-extrabold text-slate-800">تأكيد العملية</h2>
        <p data-confirm-message class="mt-2 text-sm leading-6 text-slate-600"></p>
    </div>
    <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
        <button type="button" data-confirm-cancel
            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            إلغاء
        </button>
        <button type="button" data-confirm-ok>تأكيد</button>
    </div>
</dialog>
