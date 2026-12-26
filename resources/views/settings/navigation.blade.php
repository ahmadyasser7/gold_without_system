@extends('layouts.app')

@section('title', 'ترتيب شريط التنقل')

@section('content')
<style>
    .navigation-master-detail {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.25rem;
        align-items: start;
    }

    @media (min-width: 1024px) {
        .navigation-master-detail {
            grid-template-columns: minmax(0, 1.2fr) minmax(340px, .8fr);
        }

        .navigation-sections-column {
            grid-column: 2;
            grid-row: 1;
        }

        .navigation-details-column {
            grid-column: 1;
            grid-row: 1;
        }
    }
</style>

<div class="mx-auto max-w-7xl space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="relative flex items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10">
                <i data-lucide="list" class="h-6 w-6"></i>
            </span>
            <div>
                <p class="text-xs font-semibold text-white/60">إعدادات النظام</p>
                <h1 class="mt-1 text-xl font-extrabold sm:text-2xl">ترتيب شريط التنقل</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">رتّب الأقسام الرئيسية، ثم اختر أي قسم للتحكم في ترتيب صفحاته وظهورها.</p>
            </div>
        </div>
    </section>

    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-6 text-amber-800">
        الإخفاء من شريط التنقل لا يلغي صلاحية الصفحة. للتحكم في الوصول الفعلي استخدم أدوار وصلاحيات الموظفين.
    </div>

    <form method="POST" action="{{ route('settings.navigation.update') }}" data-navigation-form>
        @csrf
        @method('PUT')

        <div class="navigation-master-detail">
            {{-- العمود الأيمن: الأقسام الرئيسية --}}
            <aside class="navigation-sections-column min-w-0">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-4 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#7F1D2D]/10 text-[#7F1D2D]">
                                <i data-lucide="columns-2" class="h-4 w-4"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-800">الأقسام الرئيسية</h2>
                                <p class="mt-0.5 text-[11px] text-slate-400">اسحب من ⠿ أو استخدم الأسهم، واضغط لعرض التفاصيل</p>
                            </div>
                        </div>
                    </div>

                    <div class="max-h-[680px] space-y-2 overflow-y-auto p-3" data-sortable-groups>
                        @foreach ($navigation as $groupIndex => $group)
                            <div class="group flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-2 transition" data-sortable-group data-group-key="{{ $group['key'] }}">
                                <input type="hidden" name="navigation[groups][{{ $groupIndex }}][key]" value="{{ $group['key'] }}" data-group-key-input>

                                <button type="button" class="flex h-8 w-8 cursor-grab items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-base font-black text-slate-500 hover:border-slate-300 hover:bg-slate-100 active:cursor-grabbing" aria-label="اسحب لترتيب القسم" title="اسحب لترتيب القسم" data-drag-handle>
                                    <span aria-hidden="true">⠿</span>
                                </button>

                                <button type="button" class="flex min-w-0 flex-1 items-center gap-2.5 text-right" data-group-select>
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition group-[.is-selected]:bg-[#7F1D2D]/10 group-[.is-selected]:text-[#7F1D2D]">
                                        <i data-lucide="{{ $group['icon'] }}" class="h-4 w-4"></i>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-bold text-slate-700">{{ $group['label'] }}</span>
                                        <span class="block text-[10px] text-slate-400">{{ $group['route'] ? 'صفحة مباشرة' : count($group['items']).' صفحات' }}</span>
                                    </span>
                                    <i data-lucide="chevron-left" class="h-4 w-4 shrink-0 text-slate-300"></i>
                                </button>

                                <span class="flex shrink-0 flex-col overflow-hidden rounded-lg border border-slate-200 bg-white">
                                    <button type="button" class="flex h-4 w-7 items-center justify-center text-[11px] font-black leading-none text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:text-slate-200" title="نقل القسم للأعلى" aria-label="نقل القسم للأعلى" data-move-up>↑</button>
                                    <button type="button" class="flex h-4 w-7 items-center justify-center border-t border-slate-100 text-[11px] font-black leading-none text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:text-slate-200" title="نقل القسم للأسفل" aria-label="نقل القسم للأسفل" data-move-down>↓</button>
                                </span>

                                <label class="inline-flex shrink-0 cursor-pointer" title="إظهار أو إخفاء القسم">
                                    <input type="hidden" name="navigation[groups][{{ $groupIndex }}][visible]" value="0">
                                    <input type="checkbox" name="navigation[groups][{{ $groupIndex }}][visible]" value="1" @checked($group['visible']) class="peer sr-only" data-group-toggle>
                                    <span class="relative h-5 w-9 rounded-full bg-slate-200 transition peer-checked:bg-[#7F1D2D] after:absolute after:right-1 after:top-1 after:h-3 after:w-3 after:rounded-full after:bg-white after:transition-all peer-checked:after:-translate-x-4"></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </aside>

            {{-- العمود الآخر: تفاصيل القسم المحدد --}}
            <section class="navigation-details-column min-w-0">
                <div class="min-h-[520px] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    @foreach ($navigation as $groupIndex => $group)
                        <div class="hidden" data-group-detail="{{ $group['key'] }}">
                            <header class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#7F1D2D]/10 text-[#7F1D2D]">
                                    <i data-lucide="{{ $group['icon'] }}" class="h-5 w-5"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[11px] font-bold text-[#7F1D2D]">تفاصيل القسم</p>
                                    <h2 class="mt-0.5 text-lg font-extrabold text-slate-800">{{ $group['label'] }}</h2>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $group['route'] ? 'هذا القسم صفحة مباشرة في شريط التنقل.' : 'رتّب الصفحات داخل القائمة المنسدلة أو أخفِ الصفحات التي لا تريد عرضها.' }}
                                    </p>
                                </div>
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2">
                                    <span class="text-xs font-bold text-slate-600">إظهار القسم</span>
                                    <input type="checkbox" @checked($group['visible']) class="peer sr-only" data-mirror-group-toggle="{{ $group['key'] }}">
                                    <span class="relative h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-[#7F1D2D] after:absolute after:right-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-all peer-checked:after:-translate-x-5"></span>
                                </label>
                            </header>

                            @if ($group['items'] !== [])
                                <div class="p-4 sm:p-5">
                                    <div class="mb-3 flex items-center justify-between gap-3">
                                        <div>
                                            <h3 class="text-sm font-extrabold text-slate-700">صفحات القائمة المنسدلة</h3>
                                            <p class="mt-0.5 text-[11px] text-slate-400">اسحب من ⠿ أو استخدم الأسهم لتغيير ترتيب الظهور.</p>
                                        </div>
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-500">{{ count($group['items']) }} صفحات</span>
                                    </div>

                                    <div class="space-y-2" data-sortable-items data-group-items="{{ $group['key'] }}">
                                        @foreach ($group['items'] as $itemIndex => $item)
                                            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-3 transition hover:border-slate-300" data-sortable-item>
                                                <input type="hidden" name="navigation[groups][{{ $groupIndex }}][items][{{ $itemIndex }}][key]" value="{{ $item['key'] }}" data-item-key-input>
                                                <button type="button" class="flex h-8 w-8 cursor-grab items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-base font-black text-slate-500 hover:border-slate-300 hover:bg-slate-100 active:cursor-grabbing" aria-label="اسحب لترتيب الصفحة" title="اسحب لترتيب الصفحة" data-drag-handle>
                                                    <span aria-hidden="true">⠿</span>
                                                </button>
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                                    <i data-lucide="{{ $item['icon'] }}" class="h-4 w-4"></i>
                                                </span>
                                                <span class="min-w-0 flex-1 text-sm font-bold text-slate-700">{{ $item['label'] }}</span>
                                                <span class="flex shrink-0 flex-col overflow-hidden rounded-lg border border-slate-200 bg-white">
                                                    <button type="button" class="flex h-4 w-7 items-center justify-center text-[11px] font-black leading-none text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:text-slate-200" title="نقل الصفحة للأعلى" aria-label="نقل الصفحة للأعلى" data-move-up>↑</button>
                                                    <button type="button" class="flex h-4 w-7 items-center justify-center border-t border-slate-100 text-[11px] font-black leading-none text-slate-500 hover:bg-slate-100 disabled:cursor-not-allowed disabled:text-slate-200" title="نقل الصفحة للأسفل" aria-label="نقل الصفحة للأسفل" data-move-down>↓</button>
                                                </span>
                                                <label class="inline-flex cursor-pointer items-center gap-2">
                                                    <input type="hidden" name="navigation[groups][{{ $groupIndex }}][items][{{ $itemIndex }}][visible]" value="0">
                                                    <input type="checkbox" name="navigation[groups][{{ $groupIndex }}][items][{{ $itemIndex }}][visible]" value="1" @checked($item['visible']) class="peer sr-only">
                                                    <span class="relative h-5 w-9 rounded-full bg-slate-200 transition peer-checked:bg-[#7F1D2D] after:absolute after:right-1 after:top-1 after:h-3 after:w-3 after:rounded-full after:bg-white after:transition-all peer-checked:after:-translate-x-4"></span>
                                                    <span class="hidden text-[11px] font-bold text-slate-500 sm:inline">إظهار</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="p-5">
                                    <div class="flex items-center gap-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-5">
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white text-[#7F1D2D] shadow-sm">
                                            <i data-lucide="link-2" class="h-5 w-5"></i>
                                        </span>
                                        <div>
                                            <h3 class="text-sm font-extrabold text-slate-700">{{ $group['label'] }}</h3>
                                            <p class="mt-1 text-xs leading-6 text-slate-400">صفحة رئيسية مباشرة وليست قائمة منسدلة. يمكنك إظهارها أو إخفاءها من المفتاح أعلاه، وترتيب مكانها من عمود الأقسام الرئيسية.</p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="sticky bottom-4 z-10 mt-5 flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-green-950/15 transition hover:bg-[#5B1520]">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ ترتيب التنقل
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var dragged = null;

    function selectGroup(key) {
        document.querySelectorAll('[data-sortable-group]').forEach(function (row) {
            row.classList.toggle('is-selected', row.dataset.groupKey === key);
            row.classList.toggle('border-[#7F1D2D]', row.dataset.groupKey === key);
            row.classList.toggle('bg-green-50/40', row.dataset.groupKey === key);
        });
        document.querySelectorAll('[data-group-detail]').forEach(function (panel) {
            panel.classList.toggle('hidden', panel.dataset.groupDetail !== key);
        });
    }

    function bindSortable(container, selector) {
        if (!container) return;
        container.querySelectorAll(selector).forEach(function (row) {
            row.draggable = false;
            var handle = row.querySelector('[data-drag-handle]');
            if (!handle) return;
            handle.draggable = true;
            handle.addEventListener('dragstart', function (event) {
                dragged = row;
                row.classList.add('opacity-50');
                event.dataTransfer.effectAllowed = 'move';
            });
            handle.addEventListener('dragend', function () {
                row.classList.remove('opacity-50');
                dragged = null;
                reindex();
            });
        });
        container.addEventListener('dragover', function (event) {
            event.preventDefault();
            if (!dragged || dragged.parentElement !== container) return;
            var target = event.target.closest(selector);
            if (!target || target === dragged) return;
            var rect = target.getBoundingClientRect();
            container.insertBefore(dragged, event.clientY < rect.top + rect.height / 2 ? target : target.nextSibling);
        });
    }

    function reindex() {
        document.querySelectorAll('[data-sortable-group]').forEach(function (group, groupIndex) {
            var key = group.dataset.groupKey;
            var prefix = 'navigation[groups][' + groupIndex + ']';
            group.querySelector('[data-group-key-input]').name = prefix + '[key]';
            group.querySelectorAll('input[name*="[visible]"]').forEach(function (input) {
                input.name = prefix + '[visible]';
            });

            var items = document.querySelector('[data-group-items="' + key + '"]');
            if (!items) return;
            items.querySelectorAll('[data-sortable-item]').forEach(function (item, itemIndex) {
                var itemPrefix = prefix + '[items][' + itemIndex + ']';
                item.querySelector('[data-item-key-input]').name = itemPrefix + '[key]';
                item.querySelectorAll('input[name*="[visible]"]').forEach(function (input) {
                    input.name = itemPrefix + '[visible]';
                });
            });
        });
        refreshMoveButtons();
    }

    function refreshMoveButtons() {
        document.querySelectorAll('[data-sortable-groups], [data-sortable-items]').forEach(function (container) {
            var rows = Array.from(container.children).filter(function (child) {
                return child.matches('[data-sortable-group], [data-sortable-item]');
            });
            rows.forEach(function (row, index) {
                var up = row.querySelector('[data-move-up]');
                var down = row.querySelector('[data-move-down]');
                if (up) up.disabled = index === 0;
                if (down) down.disabled = index === rows.length - 1;
            });
        });
    }

    document.querySelectorAll('[data-group-select]').forEach(function (button) {
        button.addEventListener('click', function () {
            selectGroup(button.closest('[data-sortable-group]').dataset.groupKey);
        });
    });

    document.querySelectorAll('[data-group-toggle]').forEach(function (toggle) {
        var row = toggle.closest('[data-sortable-group]');
        var mirror = document.querySelector('[data-mirror-group-toggle="' + row.dataset.groupKey + '"]');
        toggle.addEventListener('change', function () {
            if (mirror) mirror.checked = toggle.checked;
        });
        if (mirror) {
            mirror.addEventListener('change', function () {
                toggle.checked = mirror.checked;
            });
        }
    });

    document.addEventListener('click', function (event) {
        var moveButton = event.target.closest('[data-move-up], [data-move-down]');
        if (!moveButton || moveButton.disabled) return;

        var row = moveButton.closest('[data-sortable-item], [data-sortable-group]');
        var sibling = moveButton.hasAttribute('data-move-up') ? row.previousElementSibling : row.nextElementSibling;
        if (!sibling) return;

        if (moveButton.hasAttribute('data-move-up')) {
            row.parentElement.insertBefore(row, sibling);
        } else {
            row.parentElement.insertBefore(sibling, row);
        }

        reindex();
        if (row.matches('[data-sortable-group]')) selectGroup(row.dataset.groupKey);
    });

    bindSortable(document.querySelector('[data-sortable-groups]'), '[data-sortable-group]');
    document.querySelectorAll('[data-sortable-items]').forEach(function (container) {
        bindSortable(container, '[data-sortable-item]');
    });

    var firstGroup = document.querySelector('[data-sortable-group]');
    if (firstGroup) selectGroup(firstGroup.dataset.groupKey);
    reindex();
});
</script>
@endsection
