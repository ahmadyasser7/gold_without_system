@php
    $timingFieldKey = $timingFieldKey ?? 'payment_timing';
    $initialTiming = old('payment_timing', $selectedTiming ?? 'deferred');
    $deferredHint = $deferredHint ?? 'يُسدد لاحقًا';
    $immediateHint = $immediateHint ?? 'يُسدد نقدًا الآن';
    // أزرار type=button لا ترسل قيمًا، فـ@disabled يقفلها فأرةً ولوحةَ مفاتيح بلا أثر على
    // الحقل المخفي الذي يحمل القيمة الفعلية.
    $locked = $locked ?? false;
@endphp

<div>
    <label class="mb-1.5 block text-xs font-semibold text-slate-600">توقيت التسديد</label>
    <div class="inline-flex w-full rounded-xl border border-slate-200 bg-slate-50 p-1" data-payment-timing-group="{{ $timingFieldKey }}">
        <button type="button" data-payment-timing-btn="deferred" @disabled($locked)
            class="payment-timing-btn flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $initialTiming === 'deferred' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
            <i data-lucide="calendar-clock" class="h-3.5 w-3.5"></i> آجل
        </button>
        <button type="button" data-payment-timing-btn="immediate" @disabled($locked)
            class="payment-timing-btn flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $initialTiming === 'immediate' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
            <i data-lucide="banknote" class="h-3.5 w-3.5"></i> فوري
        </button>
    </div>
    <p class="mt-1.5 text-[11px] text-slate-400" data-payment-timing-hint="{{ $timingFieldKey }}">
        {{ $initialTiming === 'immediate' ? $immediateHint : $deferredHint }}
    </p>
    <input type="hidden" name="payment_timing" id="{{ $timingFieldKey }}_hidden" value="{{ $initialTiming }}">
</div>

<script>
(function () {
    var group = document.querySelector('[data-payment-timing-group="{{ $timingFieldKey }}"]');
    if (!group || group.dataset.bound === '1') return;
    group.dataset.bound = '1';

    var hidden = document.getElementById('{{ $timingFieldKey }}_hidden');
    var hint = document.querySelector('[data-payment-timing-hint="{{ $timingFieldKey }}"]');
    var hints = { deferred: @json($deferredHint), immediate: @json($immediateHint) };

    group.querySelectorAll('[data-payment-timing-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var value = btn.dataset.paymentTimingBtn;
            hidden.value = value;
            if (hint) hint.textContent = hints[value];
            group.querySelectorAll('[data-payment-timing-btn]').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
            });
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
})();
</script>
