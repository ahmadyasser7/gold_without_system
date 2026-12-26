@extends('layouts.app')

@section('title', 'النسخ الاحتياطي')

@section('content')
@php
    $latest = $backups[0] ?? null;
    $latestScheduled = collect($backups)->firstWhere('trigger', 'scheduled');
    $scheduleHealthy = $latestScheduled && $latestScheduled['created_at']->greaterThan(now('Asia/Riyadh')->subHours(26));
    $formatSize = function (int $bytes): string {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2).' جيجابايت';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2).' ميجابايت';
        return number_format($bytes / 1024, 1).' كيلوبايت';
    };
    $triggerLabels = [
        'manual' => 'يدوي',
        'scheduled' => 'تلقائي يومي',
        'pre_restore' => 'أمان قبل استرجاع',
        'yearly' => 'سنوي مجمّع',
    ];
    $triggerClasses = [
        'manual' => 'bg-slate-100 text-slate-600',
        'scheduled' => 'bg-emerald-50 text-[#16856B]',
        'pre_restore' => 'bg-amber-50 text-amber-700',
        'yearly' => 'bg-indigo-50 text-indigo-700',
    ];
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="database" class="h-4 w-4"></i>
                    إعدادات النظام
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">النسخ الاحتياطي</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">نسخة كاملة لقاعدة البيانات والصور والمرفقات تلقائيًا كل يوم — مع عرض آخر عملية وحجمها.</p>
            </div>

            @if ($isAvailable)
                <form method="POST" action="{{ route('settings.backups.store') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        إنشاء نسخة الآن
                    </button>
                </form>
            @endif
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-[#16856B]">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    @unless ($isAvailable)
        <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
            <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
            <div>
                <p class="text-sm font-bold text-amber-800">النسخ الاحتياطي الكامل غير مفعّل على هذا الاتصال</p>
                <p class="mt-1 text-sm text-amber-700">
                    @if (! $isMysql)
                        قاعدة البيانات الحالية "{{ config('database.default') }}" وليست MySQL — الميزة تعمل على سيرفر الإنتاج.
                    @else
                        إضافة ZIP غير مفعّلة في PHP على السيرفر، وهي مطلوبة لجمع قاعدة البيانات والملفات في نسخة واحدة.
                    @endif
                </p>
            </div>
        </div>
    @endunless

    <div class="flex items-start gap-3 rounded-2xl border border-slate-200/80 bg-white px-5 py-4">
        <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-[#7F1D2D]"></i>
        <div class="text-sm leading-6 text-slate-600">
            <p>نسخة تلقائية تؤخذ كل يوم الساعة 3:00 فجرًا، وتشمل قاعدة البيانات والصور والمرفقات المرفوعة. يحتفظ النظام بآخر 14 نسخة ويحذف الأقدم تلقائيًا.</p>
            <p class="mt-1">قبل أي استرجاع تُؤخذ نسخة أمان تلقائية للحالة الحالية — بس ما تحمي من عطل بالسيرفر نفسه، ننصح بتنزيل نسخة بين فترة وفترة لمكان خارجي (جهازك أو Google Drive).</p>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">آخر نسخة ناجحة</p>
            <p class="mt-2 text-sm font-extrabold text-slate-800">{{ $latest ? $latest['created_at']->format('Y-m-d H:i') : 'لم تُنشأ نسخة بعد' }}</p>
            @if ($latest)<p class="mt-1 text-[11px] text-slate-400">{{ $latest['created_at']->diffForHumans() }}</p>@endif
        </div>
        <div class="rounded-2xl border {{ $scheduleHealthy ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/50' }} px-5 py-4 shadow-sm">
            <p class="text-xs font-semibold {{ $scheduleHealthy ? 'text-emerald-600' : 'text-amber-600' }}">النسخ التلقائي اليومي</p>
            <p class="mt-2 text-sm font-extrabold {{ $scheduleHealthy ? 'text-emerald-800' : 'text-amber-800' }}">{{ $scheduleHealthy ? 'يعمل بشكل طبيعي' : 'بانتظار نسخة تلقائية حديثة' }}</p>
            <p class="mt-1 text-[11px] {{ $scheduleHealthy ? 'text-emerald-600' : 'text-amber-600' }}">{{ $latestScheduled ? 'آخر تشغيل '.$latestScheduled['created_at']->format('Y-m-d H:i') : 'موعد التشغيل 03:00 صباحًا بتوقيت الرياض' }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">سياسة الاحتفاظ</p>
            <p class="mt-2 text-sm font-extrabold text-slate-800">آخر 14 نسخة</p>
            <p class="mt-1 text-[11px] text-slate-400">الموجود حاليًا: {{ count($backups) }} نسخة</p>
        </div>
    </div>

    @if ($latest)
        <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] px-5 py-4 sm:flex-row sm:items-center">
            <div>
                <h3 class="font-bold text-[#7F1D2D]">أحدث نسخة احتياطية</h3>
                <p class="mt-0.5 text-xs text-[#7F1D2D]/70">آخر مرة: {{ $latest['created_at']->format('Y-m-d H:i') }} ({{ $latest['created_at']->diffForHumans() }}) — {{ $formatSize($latest['size']) }}</p>
                <p class="mt-1 text-[11px] text-[#7F1D2D]/60">{{ $latest['includes_files'] ? 'قاعدة البيانات + الملفات المرفوعة' : 'قاعدة البيانات فقط (نسخة قديمة)' }}{{ $latest['files_count'] ? ' — '.$latest['files_count'].' ملف' : '' }}</p>
            </div>
            <button type="button" data-open-restore-modal
                data-filename="{{ $latest['filename'] }}"
                data-date="{{ $latest['created_at']->format('Y-m-d H:i') }}"
                data-size="{{ $formatSize($latest['size']) }}"
                data-action="{{ route('settings.backups.restore', ['filename' => $latest['filename']]) }}"
                class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-6 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                استرجاع لآخر نسخة
            </button>
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">كل النسخ الاحتياطية</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">الحجم</th>
                        <th class="px-5 py-3.5">المحتوى</th>
                        <th class="px-5 py-3.5">النوع</th>
                        <th class="px-5 py-3.5">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($backups as $backup)
                        <tr>
                            <td class="px-5 py-4 font-bold text-slate-800">{{ $backup['trigger'] === 'yearly' ? 'سنة '.$backup['created_at']->format('Y') : $backup['created_at']->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $formatSize($backup['size']) }}</td>
                            <td class="px-5 py-4 text-slate-600">
                                <span class="font-semibold">{{ $backup['includes_files'] ? 'قاعدة البيانات + الملفات' : 'قاعدة البيانات فقط' }}</span>
                                @if ($backup['files_count'])<span class="mt-0.5 block text-[11px] text-slate-400">{{ $backup['files_count'] }} ملف مرفق</span>@endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-bold {{ $triggerClasses[$backup['trigger']] }}">{{ $triggerLabels[$backup['trigger']] }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('settings.backups.download', $backup['filename']) }}"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title="تنزيل">
                                        <i data-lucide="download" class="h-4 w-4"></i>
                                    </a>
                                    @if ($backup['trigger'] !== 'yearly')
                                    <button type="button" data-open-restore-modal
                                        data-filename="{{ $backup['filename'] }}"
                                        data-date="{{ $backup['created_at']->format('Y-m-d H:i') }}"
                                        data-size="{{ $formatSize($backup['size']) }}"
                                        data-action="{{ route('settings.backups.restore', ['filename' => $backup['filename']]) }}"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#7F1D2D] transition hover:bg-[#7F1D2D]/[0.08]" title="استرجاع">
                                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                    </button>
                                    @endif
                                    <form method="POST" action="{{ route('settings.backups.destroy', $backup['filename']) }}"
                                        data-confirm="تأكيد حذف هذه النسخة الاحتياطية؟" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600" title="حذف">
                                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">ما فيه نسخ احتياطية بعد. اضغط «إنشاء نسخة الآن» لعمل أول نسخة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog id="restoreBackupModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <form id="restoreBackupForm" method="POST" action="">
        @csrf
        <input type="hidden" name="filename" value="">

        <div class="flex items-start justify-between border-b border-slate-100 bg-red-50/60 px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-100 text-red-600">
                    <i data-lucide="triangle-alert" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">تأكيد الاسترجاع</h2>
                    <p class="mt-0.5 text-xs text-red-600">إجراء لا يمكن التراجع عنه</p>
                </div>
            </div>
            <button type="button" data-close-restore-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="space-y-4 px-5 py-5">
            <p class="text-sm leading-6 text-slate-600">
                راح يتم استبدال <strong class="text-red-600">كل</strong> بيانات النظام، وكذلك الملفات المرفوعة إذا كانت النسخة كاملة، بمحتوى النسخة المؤرخة
                <strong id="restoreModalDate" class="text-slate-800"></strong>
                (<span id="restoreModalSize"></span>).
                تُؤخذ نسخة أمان تلقائية للحالة الحالية قبل التنفيذ.
            </p>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اكتب كلمة "استرجاع" للتأكيد</label>
                <input type="text" name="confirm" required autocomplete="off"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-red-400 focus:bg-white focus:ring-4 focus:ring-red-100">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4">
            <button type="button" data-close-restore-modal
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(220,38,38,.18)] transition hover:bg-red-700">
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                استرجاع نهائيًا
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('restoreBackupModal');
        if (!modal) return;

        var form = document.getElementById('restoreBackupForm');
        var filenameInput = form.querySelector('input[name="filename"]');
        var dateEl = document.getElementById('restoreModalDate');
        var sizeEl = document.getElementById('restoreModalSize');

        function openModal(btn) {
            form.action = btn.dataset.action;
            filenameInput.value = btn.dataset.filename;
            dateEl.textContent = btn.dataset.date;
            sizeEl.textContent = btn.dataset.size;
            form.querySelector('input[name="confirm"]').value = '';
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-restore-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () { openModal(btn); });
        });

        document.querySelectorAll('[data-close-restore-modal]').forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
    });
</script>
@endsection
