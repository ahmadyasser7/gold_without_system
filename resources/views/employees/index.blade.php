@extends('layouts.app')

@section('title', 'الموظفون')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "employees-hero", "title": "الموظفون", "description": "أدر حسابات موظفي النظام وإعدادات العمولة الخاصة بكل بائع. اضغط \"إضافة موظف جديد\" لإنشاء موظف جديد."},
    {"id": "employees-stats", "title": "ملخص الموظفين", "description": "إجمالي عدد الموظفين، وكم منهم مفعّل حاليًا يقدر يسجّل دخول ويشتغل بالنظام، وكم معطّل."},
    {"id": "employees-table", "title": "قائمة الموظفين", "description": "كل موظف مع بريده وحالته. من هنا تعدّل بيانات الموظف، تدير صلاحياته (للمدير فقط)، أو تفعّل/تعطّل حسابه."}
]
</script>
@endpush
@php
    $activeCount = $employees->where('is_active', true)->count();
    $inactiveCount = $employees->count() - $activeCount;
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="employees-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="users" class="h-4 w-4"></i>
                    إدارة الموظفين
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الموظفون</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">أدر حسابات موظفي النظام وإعدادات العمولة الخاصة بكل بائع.</p>
            </div>

            <a href="{{ route('employees.create') }}"
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة موظف جديد
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-onboarding-id="employees-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="users" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الموظفين</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($employees->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="user-check" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">نشط</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B]">{{ number_format($activeCount) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D]">
                <i data-lucide="user-x" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">معطّل</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#7F1D2D]">{{ number_format($inactiveCount) }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="employees-table">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة الموظفين</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($employees->isNotEmpty())
                    {{ $employees->count() }} موظف مسجّل
                @else
                    لا توجد نتائج للعرض
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الموظف</th>
                        <th class="px-5 py-3.5">البريد الإلكتروني</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $employee)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                        {{ mb_substr($employee->name, 0, 1) }}
                                    </span>
                                    <div class="min-w-0"><p class="font-bold text-slate-800">@if (filled($employee->employee_code))<span class="me-1.5 inline-block rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-slate-600" dir="ltr">{{ $employee->employee_code }}</span>@endif{{ $employee->name }}</p>
                                        @if (! empty($workspaceChips[$employee->account_id] ?? []))
                                            <p class="mt-1 flex flex-wrap gap-1">
                                                @foreach ($workspaceChips[$employee->account_id] as $chip)
                                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500 ring-1 ring-slate-200" title="{{ str_ends_with($chip, \App\Services\WorkspaceAccessService::PAYROLL_CHIP_SUFFIX) ? 'موجود في هذه المساحة للرواتب فقط (بدون دور ولا دخول)' : 'يصل أيضًا إلى هذه المساحة' }}">{{ $chip }}</span>
                                                @endforeach
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $employee->displayEmail() ?: '—' }}</td>
                            <td class="px-5 py-4">
                                @if ($employee->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B] ring-1 ring-emerald-100">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        مفعّل
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-500 ring-1 ring-slate-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        معطّل
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('employees.edit', $employee) }}"
                                        title="تعديل الموظف" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    @if (current_employee()?->is_admin)
                                        <a href="{{ route('employees.access.edit', $employee) }}"
                                            title="الصلاحيات" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                            <i data-lucide="shield-check" class="h-[17px] w-[17px]"></i>
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('employees.toggle-active', $employee) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            title="{{ $employee->is_active ? 'تعطيل' : 'تفعيل' }}"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg transition {{ $employee->is_active ? 'text-slate-400 hover:bg-red-50 hover:text-red-600' : 'text-slate-400 hover:bg-emerald-50 hover:text-[#16856B]' }}">
                                            <i data-lucide="{{ $employee->is_active ? 'user-x' : 'user-check' }}" class="h-[17px] w-[17px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="users" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا يوجد موظفون بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">أضف أول موظف للبدء في إدارة فريقك.</p>
                                <a href="{{ route('employees.create') }}" class="mt-4 inline-block text-sm font-bold text-[#7F1D2D] hover:underline">إضافة موظف جديد</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
