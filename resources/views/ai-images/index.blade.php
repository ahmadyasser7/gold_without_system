@extends('layouts.app')

@section('title', 'سجل توليد الصور بالذكاء الاصطناعي')

@section('content')
@php
    $statusBadges = [
        'pending' => ['label' => 'بانتظار البدء', 'class' => 'bg-slate-100 text-slate-500'],
        'analyzing' => ['label' => 'محلل الصورة يعمل', 'class' => 'bg-sky-50 text-sky-700'],
        'prompting' => ['label' => 'مهندس البرومبت يعمل', 'class' => 'bg-sky-50 text-sky-700'],
        'generating' => ['label' => 'منفذ الصورة يعمل', 'class' => 'bg-sky-50 text-sky-700'],
        'reviewing' => ['label' => 'مراقب الجودة يعمل', 'class' => 'bg-sky-50 text-sky-700'],
        'completed' => ['label' => 'مكتمل ومقبول', 'class' => 'bg-emerald-50 text-[#16856B]'],
        'rejected' => ['label' => 'رفضته المراجعة', 'class' => 'bg-amber-50 text-amber-700'],
        'failed' => ['label' => 'فشل', 'class' => 'bg-red-50 text-red-700'],
    ];
    $inProgressStatuses = ['pending', 'analyzing', 'prompting', 'generating', 'reviewing'];
    $statusOptions = collect($statusBadges)->map(fn ($meta, $key) => ['id' => $key, 'label' => $meta['label']])->values()->prepend(['id' => 'all', 'label' => 'الكل']);
@endphp
<div class="mx-auto max-w-[1500px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="sparkles" class="h-4 w-4"></i>
                الذكاء الاصطناعي
            </div>
            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">سجل توليد الصور بالذكاء الاصطناعي</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">كل محاولات التوليد بكل القطع بمكان واحد — تقدر تشوف النتيجة وتعتمدها حتى لو قفلت الصفحة وقت التنفيذ.</p>
        </div>
    </section>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي المحاولات</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">قيد التنفيذ الآن</p>
            <p class="mt-1 text-lg font-extrabold text-sky-700">{{ number_format($summary['in_progress']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">مكتملة</p>
            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['completed']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">فشلت أو رُفضت</p>
            <p class="mt-1 text-lg font-extrabold text-red-700">{{ number_format($summary['failed_or_rejected']) }}</p>
        </div>
    </div>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <x-search-select name="status" label="الحالة"
                    :selected="$status"
                    :options="$statusOptions"
                    onchange="this.form.submit()" searchPlaceholder="ابحث..." />
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5"></th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">الصنف</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">التكلفة التقديرية</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($generations as $gen)
                        @php $badge = $statusBadges[$gen->status] ?? ['label' => $gen->statusLabel(), 'class' => 'bg-slate-100 text-slate-500']; @endphp
                        <tr class="cursor-pointer transition hover:bg-[#A8B0BB]/[0.035]" data-gen-row data-target="gen-detail-{{ $gen->id }}">
                            <td class="px-5 py-3.5">
                                <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform" data-gen-chevron></i>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $gen->item->item_code ?? '#'.$gen->jewelry_item_id }}</td>
                            <td class="px-5 py-3.5 text-slate-500">{{ $gen->item->category->name ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $badge['class'] }}">
                                    @if (in_array($gen->status, $inProgressStatuses, true))
                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-current"></span>
                                    @endif
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">${{ number_format((float) $gen->estimated_cost_usd, 4) }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-400">{{ $gen->created_at->format('Y/m/d h:i A') }}</td>
                        </tr>
                        <tr id="gen-detail-{{ $gen->id }}" class="hidden">
                            <td colspan="6" class="border-t border-slate-100 bg-slate-50/60 px-5 py-5">
                                @if ($gen->status === 'completed' && $gen->generated_image_path)
                                    <div class="flex flex-col gap-4 sm:flex-row">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($gen->generated_image_path) }}" class="h-48 w-48 shrink-0 rounded-xl border border-slate-200 object-cover">
                                        <div class="flex-1">
                                            <p class="mb-3 text-xs text-slate-500">{{ $gen->review_notes }}</p>
                                            <div class="flex max-w-sm gap-2">
                                                <form method="POST" action="{{ route('items.ai-images.apply', [$gen->jewelry_item_id, $gen->id]) }}" class="flex-1">
                                                    @csrf
                                                    <input type="hidden" name="mode" value="replace">
                                                    <button type="submit" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">استبدال الصورة المرجعية</button>
                                                </form>
                                                <form method="POST" action="{{ route('items.ai-images.apply', [$gen->jewelry_item_id, $gen->id]) }}" class="flex-1">
                                                    @csrf
                                                    <input type="hidden" name="mode" value="add">
                                                    <button type="submit" class="w-full rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">إضافة كصورة جديدة</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($gen->status === 'rejected')
                                    <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs text-amber-800">
                                        <i data-lucide="triangle-alert" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                                        <span>{{ $gen->review_notes ?: 'رفض مراقب الجودة النتيجة.' }}</span>
                                    </div>
                                @elseif ($gen->status === 'failed')
                                    <div class="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-3 text-xs text-red-700">
                                        <i data-lucide="circle-alert" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                                        <span>{{ $gen->error_message ?: 'فشل التوليد لسبب غير معروف.' }}</span>
                                    </div>
                                @else
                                    <p class="text-xs font-semibold text-slate-500">لسا قيد التنفيذ — حدّث الصفحة بعد شوي لمتابعة الحالة.</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="sparkles" class="h-7 w-7"></i></span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد محاولات توليد بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">جرّب توليد صورة جديدة من صفحة القطع.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($generations->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $generations->links() }}
            </div>
        @endif
    </section>
</div>

<script>
(function () {
    document.querySelectorAll('[data-gen-row]').forEach(function (row) {
        row.addEventListener('click', function () {
            var detailRow = document.getElementById(row.dataset.target);
            var chevron = row.querySelector('[data-gen-chevron]');
            if (!detailRow) return;
            var isOpen = !detailRow.classList.contains('hidden');
            detailRow.classList.toggle('hidden', isOpen);
            if (chevron) chevron.style.transform = isOpen ? '' : 'rotate(-180deg)';
        });
    });
})();
</script>
@endsection
