@php
    $toastItems = [];

    if (session('status') || session('success')) {
        $toastItems[] = [
            'type' => 'success',
            'title' => 'تمت العملية بنجاح',
            'message' => session('status') ?? session('success'),
            'timeout' => 5000,
        ];
    }

    if (session('error')) {
        $toastItems[] = [
            'type' => 'error',
            'title' => 'تعذر إكمال العملية',
            'message' => session('error'),
            'timeout' => 7000,
        ];
    }

    if (session('warning')) {
        $toastItems[] = [
            'type' => 'warning',
            'title' => 'تنبيه',
            'message' => session('warning'),
            'timeout' => 6500,
        ];
    }

    if (session('info')) {
        $toastItems[] = [
            'type' => 'info',
            'title' => 'معلومة',
            'message' => session('info'),
            'timeout' => 5500,
        ];
    }

    if (isset($errors) && $errors->any()) {
        $errorCount = $errors->count();
        $toastItems[] = [
            'type' => 'error',
            'title' => 'يرجى مراجعة البيانات',
            'message' => $errors->first(),
            'meta' => $errorCount > 1 ? "يوجد {$errorCount} حقول تحتاج إلى تصحيح" : null,
            'timeout' => 8000,
        ];
    }

    $styles = [
        'success' => [
            'icon' => 'circle-check-big',
            'iconClass' => 'bg-[#7F1D2D] text-[#CDD3DA] ring-[#7F1D2D]/15',
            'accentClass' => 'bg-[#7F1D2D]',
            'progressClass' => 'bg-[#7F1D2D]',
        ],
        'error' => [
            'icon' => 'triangle-alert',
            'iconClass' => 'bg-red-50 text-red-600 ring-red-100',
            'accentClass' => 'bg-red-500',
            'progressClass' => 'bg-red-500',
        ],
        'warning' => [
            'icon' => 'circle-alert',
            'iconClass' => 'bg-amber-50 text-amber-600 ring-amber-100',
            'accentClass' => 'bg-amber-500',
            'progressClass' => 'bg-amber-500',
        ],
        'info' => [
            'icon' => 'info',
            'iconClass' => 'bg-sky-50 text-sky-600 ring-sky-100',
            'accentClass' => 'bg-sky-500',
            'progressClass' => 'bg-sky-500',
        ],
    ];
@endphp

@if (count($toastItems))
    <div class="pointer-events-none fixed inset-x-3 bottom-4 z-[2500] flex flex-col items-end gap-3 sm:inset-x-auto sm:right-5 sm:bottom-5 sm:w-[390px]"
        data-toast-container aria-live="polite" aria-atomic="true">
        @foreach ($toastItems as $toast)
            @php $style = $styles[$toast['type']]; @endphp
            <div class="app-toast pointer-events-auto relative w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_18px_50px_rgba(15,23,42,.16)]"
                data-toast data-timeout="{{ $toast['timeout'] }}"
                role="{{ $toast['type'] === 'error' ? 'alert' : 'status' }}">
                <span class="absolute inset-y-0 right-0 w-1 {{ $style['accentClass'] }}"></span>

                <div class="flex items-start gap-3 py-4 pe-4 ps-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $style['iconClass'] }}">
                        <i data-lucide="{{ $style['icon'] }}" class="h-5 w-5"></i>
                    </span>

                    <div class="min-w-0 flex-1 pt-0.5">
                        <p class="text-sm font-extrabold text-slate-800">{{ $toast['title'] }}</p>
                        <p class="mt-1 text-xs leading-5 text-slate-600">{{ $toast['message'] }}</p>
                        @if (!empty($toast['meta']))
                            <p class="mt-1 text-[10px] font-semibold text-slate-400">{{ $toast['meta'] }}</p>
                        @endif
                    </div>

                    <button type="button" data-toast-close aria-label="إغلاق التنبيه"
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-200">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <span class="absolute inset-x-0 bottom-0 h-[3px] bg-slate-100">
                    <span class="app-toast-progress block h-full origin-right {{ $style['progressClass'] }}"
                        style="--toast-duration: {{ $toast['timeout'] }}ms"></span>
                </span>
            </div>
        @endforeach
    </div>
@endif
