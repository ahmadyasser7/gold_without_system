@php
    $actionStyles = [
        'manual_update' => ['label' => 'تعديل يدوي', 'class' => 'bg-sky-50 text-sky-700 ring-sky-100', 'dot' => 'bg-sky-500'],
        'bulk_update' => ['label' => 'تسعير جماعي', 'class' => 'bg-violet-50 text-violet-700 ring-violet-100', 'dot' => 'bg-violet-500'],
        'undo' => ['label' => 'تراجع', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
    ];
@endphp

@if ($canUndo)
    <div class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-amber-100 bg-amber-50/60 px-4 py-3">
        <p class="text-xs font-semibold text-amber-800">فيه آخر تعديل سعر يمكن التراجع عنه.</p>
        <form method="POST" action="{{ route('exhibitions.products.price.undo', [$exhibition, $product]) }}"
            data-confirm="التراجع عن آخر تعديل سعر لهذي القطعة؟ سيرجع السعر للقيمة السابقة."
            data-price-undo-form>
            @csrf
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-amber-700">
                <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                تراجع
            </button>
        </form>
    </div>
@endif

@if ($logs->isEmpty())
    <div class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center">
        <p class="text-xs text-slate-400">ما فيه تعديلات مسجّلة على سعر هذي القطعة بعد.</p>
    </div>
@else
    <div class="space-y-2.5">
        @foreach ($logs as $log)
            @php $st = $actionStyles[$log->action_type] ?? ['label' => $log->action_type, 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400']; @endphp
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $st['class'] }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                        {{ $st['label'] }}
                    </span>
                    <span class="text-[11px] text-slate-400">{{ $log->created_at->format('Y/m/d h:i A') }}</span>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                    <span>
                        السعر:
                        <span class="font-mono text-slate-400 line-through">{{ number_format($log->old_price, 2) }}</span>
                        <i data-lucide="arrow-left" class="mx-0.5 inline h-3 w-3 text-slate-400"></i>
                        <span class="font-mono font-bold text-slate-800">{{ number_format($log->new_price, 2) }}</span>
                    </span>
                    @if (! is_null($log->old_declared_value) || ! is_null($log->new_declared_value))
                        <span>
                            القيمة المُصرّحة:
                            <span class="font-mono text-slate-400 line-through">{{ $log->old_declared_value !== null ? number_format($log->old_declared_value, 2) : '—' }}</span>
                            <i data-lucide="arrow-left" class="mx-0.5 inline h-3 w-3 text-slate-400"></i>
                            <span class="font-mono font-bold text-slate-800">{{ $log->new_declared_value !== null ? number_format($log->new_declared_value, 2) : '—' }}</span>
                        </span>
                    @endif
                </div>
                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                    <span>{{ $log->reason ?: '—' }}</span>
                    <span>{{ optional($log->employee)->name ?? 'غير معروف' }}</span>
                </div>
            </div>
        @endforeach
    </div>
@endif
