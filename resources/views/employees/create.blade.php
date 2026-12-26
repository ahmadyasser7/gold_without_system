@extends('layouts.app')

@section('title', 'إضافة موظف')

@section('content')
<div class="mx-auto max-w-[900px]">
    @include('partials._form-page-header', [
        'backRoute' => route('employees.index'),
        'title' => 'إضافة موظف جديد',
        'badge' => ['label' => 'جديد', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('employees.store') }}">
        @csrf
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">بيانات الموظف</h2>
                    <p class="text-[11px] text-slate-400">رمز الموظف (أو البريد) وكلمة المرور يُستخدمان لتسجيل دخول الموظف للنظام</p>
                </div>
            </div>

            @include('employees._form')

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4">
                <a href="{{ route('employees.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ الموظف
                </button>
            </div>
        </div>
    </form>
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
