@extends('layouts.app')

@section('title', 'صلاحيات الدور: '.$role->name)

@section('content')
@php
    $pagesByGroup = collect($pages)->map(fn ($page, $key) => array_merge($page, ['key' => $key]))->groupBy('group');
@endphp
<div class="mx-auto max-w-[1200px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('roles.index'),
        'title' => 'صلاحيات الدور: '.$role->name,
        'badge' => ['label' => $role->employees()->count().' موظف', 'class' => 'bg-slate-100 text-slate-500'],
    ])

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="p-5">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الدور</label>
                <input type="text" name="name" value="{{ old('name', $role->name) }}" required
                    class="w-full max-w-sm rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
        </div>

        <div class="space-y-5">
            @foreach ($groups as $groupKey => $groupLabel)
                @continue(! isset($pagesByGroup[$groupKey]))
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="font-bold text-slate-800">{{ $groupLabel }}</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">الصفحة</th>
                                    @foreach ($actions as $actionKey => $actionLabel)
                                        <th class="px-3 py-3 text-center">{{ $actionLabel }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($pagesByGroup[$groupKey] as $page)
                                    <tr>
                                        <td class="px-5 py-3 font-semibold text-slate-700">
                                            <label class="flex items-center gap-2.5">
                                                <input type="checkbox" data-row-toggle
                                                    class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"
                                                    title="تحديد كل صلاحيات هذي الصفحة">
                                                {{ $page['label'] }}
                                            </label>
                                        </td>
                                        @foreach ($actions as $actionKey => $actionLabel)
                                            <td class="px-3 py-3 text-center">
                                                <input type="checkbox" name="pages[{{ $page['key'] }}][]" value="{{ $actionKey }}" data-row-checkbox
                                                    class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"
                                                    {{ in_array($actionKey, $pageActions[$page['key']] ?? [], true) ? 'checked' : '' }}>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('roles.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ الصلاحيات
            </button>
        </div>
    </form>
</div>

<script>
    document.querySelectorAll('[data-row-toggle]').forEach(function (toggle) {
        var row = toggle.closest('tr');
        var checkboxes = row.querySelectorAll('[data-row-checkbox]');

        function syncToggleState() {
            toggle.checked = Array.from(checkboxes).every(function (cb) { return cb.checked; });
        }

        toggle.addEventListener('change', function () {
            checkboxes.forEach(function (cb) { cb.checked = toggle.checked; });
        });

        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', syncToggleState);
        });

        syncToggleState();
    });
</script>
@endsection
