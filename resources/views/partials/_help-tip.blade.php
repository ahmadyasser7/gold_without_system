@php $helpText = $text ?? ''; @endphp
<span class="inline-flex align-middle" data-help-tip>
    <button type="button" data-help-btn aria-label="شرح الحقل" class="ms-1 inline-flex h-4 w-4 items-center justify-center rounded-full text-slate-400 transition hover:text-[#7F1D2D] focus:text-[#7F1D2D] focus:outline-none">
        <i data-lucide="circle-help" class="h-4 w-4"></i>
    </button>
    <span data-help-body role="tooltip" class="fixed z-[1500] hidden w-64 rounded-xl border border-slate-200 bg-white p-3 text-right text-xs font-normal leading-6 text-slate-600 shadow-[0_12px_32px_rgba(15,23,42,.18)]">{{ $helpText }}</span>
</span>

@once
<script>
(function () {
    function closeAll(except) {
        document.querySelectorAll('[data-help-body]').forEach(function (b) { if (b !== except) b.classList.add('hidden'); });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-help-btn]');
        if (!btn) { if (!e.target.closest('[data-help-body]')) closeAll(null); return; }
        e.preventDefault();
        var body = btn.parentElement.querySelector('[data-help-body]');
        var willOpen = body.classList.contains('hidden');
        closeAll(willOpen ? body : null);
        if (!willOpen) { body.classList.add('hidden'); return; }
        body.classList.remove('hidden');
        var r = btn.getBoundingClientRect();
        var w = body.offsetWidth;
        var left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
        body.style.left = left + 'px';
        body.style.top = (r.bottom + 6) + 'px';
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(null); });
    window.addEventListener('scroll', function () { closeAll(null); }, true);
})();
</script>
@endonce
