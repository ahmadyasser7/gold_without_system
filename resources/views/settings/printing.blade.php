@extends('layouts.app')

@section('title', 'تخصيص الطباعة')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    إعدادات النظام
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تخصيص الطباعة</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">أنشئ تصاميم طباعة مخصصة لكل نوع مستند — فواتير، سندات، تقارير، وكشوفات حساب — وحدد التصميم الافتراضي لكل واحد منها.</p>
            </div>
            <a href="{{ route('print-templates.create') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-extrabold text-[#7F1D2D] shadow-sm transition hover:bg-slate-100">
                <i data-lucide="plus" class="h-4 w-4"></i>
                إنشاء تصميم
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($documentTypes as $type => $meta)
            @php $templates = $templatesByType->get($type, collect()); @endphp
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-print-card>
                <button type="button" {{ $meta['active'] ? 'data-card-toggle' : 'disabled' }}
                    class="flex w-full items-center gap-3 px-5 py-4 text-right {{ $meta['active'] ? 'hover:bg-slate-50' : 'cursor-not-allowed opacity-60' }}">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="{{ $meta['icon'] }}" class="h-5 w-5"></i>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold text-slate-800">{{ $meta['label'] }}</span>
                        <span class="block text-xs text-slate-400">
                            @if (! $meta['active'])
                                قريبًا
                            @elseif ($templates->isEmpty())
                                لا يوجد تصميم بعد
                            @else
                                {{ $templates->count() }} {{ $templates->count() === 1 ? 'تصميم' : 'تصاميم' }}
                            @endif
                        </span>
                    </span>
                    @if ($meta['active'])
                        <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform" data-card-chevron></i>
                    @else
                        <span class="shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-400">قريبًا</span>
                    @endif
                </button>

                @if ($meta['active'])
                    <div class="grid grid-rows-[0fr] transition-all duration-300 ease-in-out" data-card-body>
                        <div class="overflow-hidden">
                            <div class="space-y-2 border-t border-slate-100 px-5 py-4">
                                @forelse ($templates as $template)
                                    <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 px-3.5 py-2.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-slate-700">{{ $template->name }}</p>
                                            @if ($template->is_default)
                                                <span class="mt-0.5 inline-flex items-center gap-1 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">
                                                    <i data-lucide="star" class="h-2.5 w-2.5"></i> افتراضية
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1">
                                            <a href="{{ route('print-templates.edit', $template) }}" title="تعديل"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-[#7F1D2D]">
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                            <form method="POST" action="{{ route('print-templates.destroy', $template) }}" data-confirm="حذف هذا التصميم؟" data-confirm-tone="danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="حذف" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-1 py-2 text-center text-xs text-slate-400">لا يوجد تصميم طباعة لهذا المستند بعد.</p>
                                @endforelse

                                <a href="{{ route('print-templates.create', ['type' => $type]) }}"
                                    class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 px-3.5 py-2.5 text-xs font-bold text-slate-500 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D]">
                                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                    إضافة تصميم
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-print-card]').forEach(function (card) {
            var toggle = card.querySelector('[data-card-toggle]');
            var body = card.querySelector('[data-card-body]');
            var chevron = card.querySelector('[data-card-chevron]');
            if (!toggle || !body) return;

            toggle.addEventListener('click', function () {
                var isOpen = body.classList.contains('grid-rows-[1fr]');
                body.classList.toggle('grid-rows-[0fr]', isOpen);
                body.classList.toggle('grid-rows-[1fr]', !isOpen);
                if (chevron) chevron.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(-180deg)';
            });
        });
    });
</script>
@endsection
