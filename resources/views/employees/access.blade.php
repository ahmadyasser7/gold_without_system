@extends('layouts.app')

@section('title', 'صلاحيات: '.$employee->name)

@section('content')
@php
    $isSelf = $employee->id === current_employee()?->id;
    $pagesByGroup = collect($pages)->map(fn ($page, $key) => array_merge($page, ['key' => $key]))->groupBy('group');
@endphp
<div class="mx-auto max-w-[1200px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('employees.index'),
        'title' => 'صلاحيات: '.$employee->name,
        'badge' => $employee->is_admin
            ? ['label' => 'مدير النظام', 'class' => 'bg-amber-50 text-amber-700']
            : ['label' => 'موظف', 'class' => 'bg-slate-100 text-slate-500'],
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

    <form method="POST" action="{{ route('employees.access.update', $employee) }}" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- مدير النظام --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                    <i data-lucide="shield-check" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">مدير النظام</h2>
                    <p class="text-[11px] text-slate-400">مدير النظام غير مقيّد دائمًا — يشوف كل الصفحات والمستودعات والصناديق بغض النظر عن الإعدادات أدناه</p>
                </div>
            </div>
            <div class="p-5">
                <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 {{ $isSelf ? 'opacity-60' : '' }}">
                    <span class="text-sm font-semibold text-slate-700">هذا الموظف مدير نظام (غير مقيّد)</span>
                    @if ($isSelf)
                        <input type="hidden" name="is_admin" value="{{ $employee->is_admin ? 1 : 0 }}">
                        <input type="checkbox" checked disabled class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D]">
                    @else
                        <input type="hidden" name="is_admin" value="0">
                        <input type="checkbox" name="is_admin" value="1" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"
                            {{ $employee->is_admin ? 'checked' : '' }}>
                    @endif
                </label>
                @if ($isSelf)
                    <p class="mt-1.5 text-[11px] text-slate-400">لا يمكنك إلغاء صلاحية مدير النظام عن حسابك الخاص.</p>
                @endif
            </div>
        </div>

        {{-- تقييد الصفحات --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                    <i data-lucide="lock" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">صلاحيات الصفحات</h2>
                    <p class="text-[11px] text-slate-400">الموظف غير المدير لا يدخل الصفحات إلا بصلاحيات ممنوحة صراحة.</p>
                </div>
            </div>
            <div class="p-5">
                <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5">
                    <span class="text-sm font-semibold text-slate-700">منح صلاحيات صفحات محددة لهذا الموظف</span>
                    <input type="hidden" name="restrict_enabled" value="0">
                    <input type="checkbox" id="restrict_enabled" name="restrict_enabled" value="1" onchange="togglePagesGrid()"
                        class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" {{ $restrictEnabled ? 'checked' : '' }}>
                </label>
            </div>
        </div>

        <div id="pages-grid" class="space-y-5" style="display: {{ $restrictEnabled ? 'block' : 'none' }};">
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

        {{-- المستودعات والصناديق --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="warehouse" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">المستودعات المسموحة</h2>
                        <p class="text-[11px] text-slate-400">بدون أي تحديد، الموظف لا يرى أي مستودع.</p>
                    </div>
                </div>
                <div class="max-h-72 space-y-1 overflow-y-auto p-5">
                    @forelse ($warehouses as $warehouse)
                        <label class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                            <input type="checkbox" name="warehouse_ids[]" value="{{ $warehouse->id }}"
                                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"
                                {{ in_array($warehouse->id, $allowedWarehouseIds, true) ? 'checked' : '' }}>
                            {{ $warehouse->name }}
                        </label>
                    @empty
                        <p class="px-2 py-1.5 text-xs text-slate-400">لا توجد مستودعات مسجّلة بعد.</p>
                    @endforelse
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="wallet" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">الصناديق النقدية المسموحة</h2>
                        <p class="text-[11px] text-slate-400">بدون أي تحديد، الموظف لا يرى أي صندوق.</p>
                    </div>
                </div>
                <div class="max-h-72 space-y-1 overflow-y-auto p-5">
                    @forelse ($cashAccounts as $cashAccount)
                        <label class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                            <input type="checkbox" name="cash_account_ids[]" value="{{ $cashAccount->id }}"
                                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"
                                {{ in_array($cashAccount->id, $allowedCashAccountIds, true) ? 'checked' : '' }}>
                            {{ $cashAccount->name }}
                        </label>
                    @empty
                        <p class="px-2 py-1.5 text-xs text-slate-400">لا توجد صناديق مسجّلة بعد.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('employees.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ الصلاحيات
            </button>
        </div>
    </form>
</div>

<script>
    function togglePagesGrid() {
        var enabled = document.getElementById('restrict_enabled').checked;
        document.getElementById('pages-grid').style.display = enabled ? 'block' : 'none';
    }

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
