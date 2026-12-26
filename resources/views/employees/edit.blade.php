@extends('layouts.app')

@section('title', 'تعديل موظف')

@section('content')
<div class="mx-auto max-w-[900px]">
    @include('partials._form-page-header', [
        'backRoute' => route('employees.index'),
        'title' => 'تعديل بيانات: '.$employee->label(),
        'badge' => $employee->is_active
            ? ['label' => 'نشط', 'class' => 'bg-emerald-50 text-[#16856B]']
            : ['label' => 'معطّل', 'class' => 'bg-slate-100 text-slate-500'],
    ])

    @if (! empty($accountWorkspaceNames))
        <div class="mb-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <span class="font-semibold">يصل أيضًا إلى:</span>
            @foreach ($accountWorkspaceNames as $wsName)
                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-600 ring-1 ring-slate-200">
                    <i data-lucide="building-2" class="h-3 w-3"></i>{{ $wsName }}
                </span>
            @endforeach
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('employees.update', $employee) }}">
        @csrf
        @method('PUT')
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">بيانات الموظف</h2>
                    <p class="text-[11px] text-slate-400">اترك حقلي كلمة المرور فارغين إذا لا تريد تغييرها</p>
                </div>
            </div>

            @include('employees._form')

            @if (! empty($workspaceAccess))
                @include('employees._workspace-access')
            @endif

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4">
                <a href="{{ route('employees.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ التعديلات
                </button>
            </div>
        </div>
    </form>

    @if ($commissionEntries->isNotEmpty())
        <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="percent" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">سجل العمولات</h2>
                        <p class="text-[11px] text-slate-400">آخر {{ $commissionEntries->count() }} عملية احتساب</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B]">
                    إجمالي المعروض: {{ number_format($commissionEntries->sum(fn ($entry) => $entry->netAmount()), 2) }} ريال
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">الفاتورة</th>
                            <th class="px-5 py-3">تاريخ الترحيل</th>
                            <th class="px-5 py-3">طريقة الاحتساب</th>
                            <th class="px-5 py-3">مبلغ العمولة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($commissionEntries as $entry)
                            <tr class="hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3">
                                    @if ($entry->salesInvoice)
                                        <a href="{{ route('sales-invoices.show', $entry->salesInvoice) }}" class="font-semibold text-[#7F1D2D] hover:underline">{{ $entry->salesInvoice->invoice_no }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ optional($entry->salesInvoice?->posted_at)->format('Y-m-d') ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ \App\Models\EmployeeCommissionSetting::METHODS[$entry->method] ?? $entry->method }}</td>
                                <td class="px-5 py-3 font-bold text-slate-800">{{ number_format($entry->netAmount(), 2) }} ريال</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<script>
    function toggleEmployeePassword(id) {
        var input = document.getElementById(id);
        var icon = input.parentElement.querySelector('button i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
        }
        if (window.lucide) window.lucide.createIcons();
    }
</script>
@endsection
