@extends('layouts.app')

@section('title', 'تقارير الموظفين')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-employees-hero", "title": "تقارير الموظفين", "description": "نظرة تجميعية: عدد الموظفين حسب الحالة والدور، وتكلفة الرواتب الشهرية الإجمالية، مع روابط لإدارة الموظفين وكشف حساب موظف."},
    {"id": "report-employees-filters", "title": "الفلاتر", "description": "فلترة حسب الفرع (إن وُجد أكثر من فرع)، حالة الموظف، الدور، أو البحث بالاسم/البريد."},
    {"id": "report-employees-summary", "title": "الملخص", "description": "إجمالي عدد الموظفين، النشط وغير النشط، عدد ضمن الفلتر الحالي، وإجمالي تكلفة الرواتب الشهرية."},
    {"id": "report-employees-sections", "title": "المحاور المرتبطة", "description": "روابط سريعة لأربعة محاور: استعلام موظفي الفروع، الرواتب والعمولات، العهد والسلف، والصلاحيات والتنظيم."},
    {"id": "report-employees-table", "title": "قائمة الموظفين", "description": "قائمة الموظفين ضمن الفلتر الحالي، مع تفاصيل الراتب والبدلات والتأمينات قابلة للعرض لكل موظف."}
]
</script>
@endpush
@php
    $hasActiveFilters = ($filters['status'] ?? 'all') !== 'all'
        || ($filters['role_id'] ?? '') !== ''
        || ($filters['q'] ?? '') !== ''
        || ! empty($selectedBranchIds ?? []);
    $employeeReportsRoute = request()->routeIs('main.employees.reports') ? 'main.employees.reports' : 'employees.reports';
    $employeeReportsPrintRoute = request()->routeIs('main.employees.reports') ? 'main.employees.reports.print' : 'employees.reports.print';
@endphp

<div class="mx-auto max-w-[1500px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="report-employees-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="users-round" class="h-4 w-4"></i>
                    تقارير الموظفين
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تقارير الموظفين</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">مرحلة أولى تجمع ملخص الموظفين، الحالات، الأدوار، والروابط السريعة للتقارير المرتبطة بالرواتب والعمولات والسلف.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-employee-print-options-open class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    طباعة
                </button>
                <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="users" class="h-4 w-4"></i>
                    إدارة الموظفين
                </a>
                <a href="{{ route('employee-statement') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] transition hover:bg-[#C3C9D1]">
                    <i data-lucide="receipt" class="h-4 w-4"></i>
                    كشف حساب موظف
                </a>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="report-employees-filters">
        <form method="GET" class="grid grid-cols-1 items-end gap-3 md:grid-cols-2 xl:grid-cols-[minmax(220px,1fr)_180px_220px_auto]">
            @if ($isMainEmployeeReport)
                <div class="md:col-span-2 xl:col-span-4">
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <label class="block text-xs font-semibold text-slate-600">الفروع</label>
                        <span class="text-xs text-slate-400">{{ empty($selectedBranchIds) ? 'كل الفروع' : $selectedBranches->pluck('name')->join('، ') }}</span>
                    </div>
                    <div class="grid gap-2 rounded-2xl border border-slate-200 bg-slate-50/70 p-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($branches as $branch)
                            <label class="flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2 text-sm font-bold text-slate-700 ring-1 ring-slate-100">
                                <span>{{ $branch->name }}</span>
                                <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array((int) $branch->id, $selectedBranchIds, true))
                                    class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="اسم الموظف أو البريد..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الحالة</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <option value="all" @selected($filters['status'] === 'all')>كل الحالات</option>
                    <option value="active" @selected($filters['status'] === 'active')>نشط</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>غير نشط</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الدور</label>
                <select name="role_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <option value="">كل الأدوار</option>
                    @foreach ($roles as $role)
                        @php
                            $roleBranchName = $isMainEmployeeReport && isset($role->workspace_id)
                                ? optional($branches->firstWhere('id', $role->workspace_id))->name
                                : null;
                        @endphp
                        <option value="{{ $role->id }}" @selected((string) $filters['role_id'] === (string) $role->id)>
                            {{ $role->name }}{{ $roleBranchName ? ' - '.$roleBranchName : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route($employeeReportsRoute) }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    @php
        $summaryCards = [
            ['label' => 'إجمالي الموظفين', 'value' => number_format($summary['total']), 'icon' => 'users', 'class' => 'text-slate-700 bg-slate-100'],
            ['label' => 'نشط', 'value' => number_format($summary['active']), 'icon' => 'user-check', 'class' => 'text-[#16856B] bg-emerald-50'],
            ['label' => 'غير نشط', 'value' => number_format($summary['inactive']), 'icon' => 'user-x', 'class' => 'text-red-700 bg-red-50'],
            ['label' => 'ضمن الفلتر', 'value' => number_format($summary['filtered']), 'icon' => 'filter', 'class' => 'text-[#7F1D2D] bg-[#7F1D2D]/10'],
            ['label' => 'تكلفة الرواتب الشهرية', 'value' => number_format($summary['payroll_total'], 2), 'icon' => 'wallet', 'class' => 'text-[#7F1D2D] bg-[#7F1D2D]/10'],
        ];

        if ($isMainEmployeeReport) {
            array_splice($summaryCards, 1, 0, [[
                'label' => 'الفروع ضمن النتائج',
                'value' => number_format($summary['branches']),
                'icon' => 'git-branch',
                'class' => 'text-slate-700 bg-slate-100',
            ]]);
        }
    @endphp

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $isMainEmployeeReport ? 'xl:grid-cols-6' : 'xl:grid-cols-5' }}" data-onboarding-id="report-employees-summary">
        @foreach ($summaryCards as $card)
            <div class="flex items-start justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $card['value'] }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $card['class'] }}">
                    <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5"></i>
                </span>
            </div>
        @endforeach
    </section>

    <section class="grid grid-cols-1 gap-4 lg:grid-cols-4" data-onboarding-id="report-employees-sections">
        @foreach ($reportSections as $section)
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="{{ $section['icon'] }}" class="h-5 w-5"></i>
                    </span>
                    <h2 class="font-extrabold text-slate-800">{{ $section['title'] }}</h2>
                </div>
                <ul class="space-y-2 text-sm text-slate-600">
                    @foreach ($section['items'] as $item)
                        <li class="flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#7F1D2D]"></span>
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>
                @if (! empty($section['links']))
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($section['links'] as $link)
                            <a href="{{ route($link['route']) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 hover:text-[#7F1D2D]">
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[380px_minmax(0,1fr)]">
        <div class="space-y-5">
        @if ($isMainEmployeeReport)
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-bold text-slate-800">توزيع الموظفين حسب الفرع</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">الفرع</th>
                                <th class="px-5 py-3 text-center">الإجمالي</th>
                                <th class="px-5 py-3 text-center">نشط</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($branchBreakdown as $row)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ $row['branch'] }}</td>
                                    <td class="px-5 py-3 text-center font-bold text-slate-800">{{ number_format($row['total']) }}</td>
                                    <td class="px-5 py-3 text-center font-bold text-[#16856B]">{{ number_format($row['active']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-10 text-center text-slate-400">لا توجد بيانات.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">توزيع الموظفين حسب الدور</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">الدور</th>
                            <th class="px-5 py-3 text-center">الإجمالي</th>
                            <th class="px-5 py-3 text-center">نشط</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($roleBreakdown as $row)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-slate-700">{{ $row['role'] }}</td>
                                <td class="px-5 py-3 text-center font-bold text-slate-800">{{ number_format($row['total']) }}</td>
                                <td class="px-5 py-3 text-center font-bold text-[#16856B]">{{ number_format($row['active']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-10 text-center text-slate-400">لا توجد بيانات.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="report-employees-table">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-800">قائمة الموظفين ضمن الفلتر</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ number_format($employees->count()) }} موظف</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            @if ($isMainEmployeeReport)
                                <th class="px-5 py-3.5">الفرع</th>
                            @endif
                            <th class="px-5 py-3.5">الموظف</th>
                            <th class="px-5 py-3.5">الدور</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5 text-left">التكلفة الشهرية</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($employees as $employee)
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                @if ($isMainEmployeeReport)
                                    <td class="px-5 py-4 font-bold text-slate-700">{{ $employee->workspace_name }}</td>
                                @endif
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                            {{ mb_substr($employee->name, 0, 1) }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-slate-800">@if (filled($employee->employee_code))<span class="me-1.5 inline-block rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-slate-600" dir="ltr">{{ $employee->employee_code }}</span>@endif{{ $employee->name }}</p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ str_ends_with((string) $employee->email, \App\Models\Employee::PLACEHOLDER_EMAIL_DOMAIN) ? '' : $employee->email }}</p>
                                            <details class="group mt-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2">
                                                <summary class="flex cursor-pointer list-none items-center gap-2 text-xs font-extrabold text-slate-500 transition hover:text-[#7F1D2D]">
                                                    <i data-lucide="chevron-left" class="h-3.5 w-3.5 transition group-open:-rotate-90"></i>
                                                    عرض البيانات التفصيلية
                                                </summary>
                                                <div class="mt-3 grid gap-2 text-xs sm:grid-cols-2 xl:grid-cols-3">
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">الفرع</p>
                                                        <p class="mt-1 font-bold text-slate-700">{{ $employee->workspace_name }}</p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">الراتب الأساسي</p>
                                                        <p class="mt-1 font-bold text-slate-700">{{ number_format((float) $employee->base_salary, 2) }}</p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">بدل السكن</p>
                                                        <p class="mt-1 font-bold text-slate-700">{{ number_format((float) $employee->housing_allowance, 2) }}</p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">بدل النقل</p>
                                                        <p class="mt-1 font-bold text-slate-700">{{ number_format((float) $employee->transport_allowance, 2) }}</p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">بدل الوجبة</p>
                                                        <p class="mt-1 font-bold text-slate-700">{{ number_format((float) $employee->meal_allowance, 2) }}</p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">بدل الهاتف</p>
                                                        <p class="mt-1 font-bold text-slate-700">{{ number_format((float) $employee->phone_allowance, 2) }}</p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">التأمينات</p>
                                                        <p class="mt-1 font-bold text-slate-700">
                                                            {{ $employee->gosi_enabled ? number_format((float) $employee->gosi_employee_percent, 2).'%' : 'غير مفعلة' }}
                                                        </p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">نسبة الشركة</p>
                                                        <p class="mt-1 font-bold text-slate-700">
                                                            {{ $employee->gosi_enabled ? number_format((float) $employee->gosi_company_percent, 2).'%' : 'غير مفعلة' }}
                                                        </p>
                                                    </div>
                                                    <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                                                        <p class="text-slate-400">التأمين الطبي</p>
                                                        <p class="mt-1 font-bold text-slate-700">
                                                            {{ $employee->medical_insurance_enabled ? number_format((float) $employee->medical_insurance_monthly_cost, 2) : 'غير مفعل' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </details>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $employee->role_name ?? 'بدون دور' }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-bold ring-1 {{ $employee->is_active ? 'bg-emerald-50 text-[#16856B] ring-emerald-100' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ $employee->is_active ? 'نشط' : 'غير نشط' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-left font-extrabold text-slate-800">{{ number_format($employee->monthly_cost, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isMainEmployeeReport ? 5 : 4 }}" class="px-5 py-14 text-center text-slate-400">لا توجد نتائج ضمن الفلاتر الحالية.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<dialog id="employeePrintOptionsModal" class="m-auto max-h-[calc(100dvh-2rem)] w-[min(640px,calc(100%-2rem))] overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl backdrop:bg-slate-900/45">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#7F1D2D] text-white shadow-md">
                <i data-lucide="printer" class="h-6 w-6"></i>
            </span>
            <div>
                <h2 class="text-xl font-extrabold text-slate-800">خيارات طباعة تقارير الموظفين</h2>
                <p class="mt-0.5 text-xs font-semibold text-slate-400">هذه الفلاتر للطباعة فقط ولا تغير بيانات الصفحة الحالية.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" form="employeePrintOptionsForm" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 text-sm font-extrabold text-white shadow-sm transition hover:bg-[#681825]">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </button>
            <button type="button" data-employee-print-options-close class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
    </div>

    <form id="employeePrintOptionsForm" method="GET" action="{{ route($employeeReportsPrintRoute) }}" target="_blank" class="max-h-[calc(100dvh-8rem)] space-y-4 overflow-y-auto px-5 py-5">
        @if ($isMainEmployeeReport)
            <div>
                <p class="mb-1.5 text-xs font-bold text-slate-500">الفروع</p>
                <div class="max-h-44 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-2">
                    @foreach ($branches as $branch)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-bold text-slate-700 transition hover:bg-white">
                            <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array((int) $branch->id, $selectedBranchIds, true))
                                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
                            <span>{{ $branch->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-[11px] font-semibold text-slate-400">اترك كل الفروع بدون تحديد لطباعة جميع الفروع.</p>
            </div>
        @endif

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-xs font-bold text-slate-500">الحالة</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="all" @selected($filters['status'] === 'all')>كل الحالات</option>
                    <option value="active" @selected($filters['status'] === 'active')>نشط</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>غير نشط</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold text-slate-500">الدور</label>
                <select name="role_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل الأدوار</option>
                    @foreach ($roles as $role)
                        @php
                            $roleBranchName = $isMainEmployeeReport && isset($role->workspace_id)
                                ? optional($branches->firstWhere('id', $role->workspace_id))->name
                                : null;
                        @endphp
                        <option value="{{ $role->id }}" @selected((string) $filters['role_id'] === (string) $role->id)>
                            {{ $role->name }}{{ $roleBranchName ? ' - '.$roleBranchName : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold text-slate-500">بحث</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="اسم الموظف أو البريد..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
        </div>

        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-white">
            <input type="checkbox" name="include_details" value="1" checked
                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
            <span>تضمين تفاصيل الراتب والبدلات في الطباعة</span>
        </label>

        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-3 text-base font-extrabold text-white transition hover:bg-[#681825]">
            <i data-lucide="printer" class="h-5 w-5"></i>
            طباعة
        </button>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('employeePrintOptionsModal');

    document.querySelectorAll('[data-employee-print-options-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (modal && !modal.open) modal.showModal();
        });
    });

    if (modal) {
        modal.querySelectorAll('[data-employee-print-options-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                modal.close();
            });
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                modal.close();
            }
        });
    }
});
</script>
@endsection
