@extends('layouts.app')

@section('title', 'تعديل تصنيف')

@section('content')
<div class="mx-auto max-w-lg">
    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('categories.index') }}"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
        </a>
        <div>
            <h1 class="text-lg font-extrabold text-slate-800">تعديل تصنيف</h1>
            <p class="text-xs text-slate-400">{{ $category->name }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
        <form method="POST" action="{{ route('categories.update', $category) }}">
            @csrf
            @method('PUT')
            @include('categories._form')
        </form>
    </div>
</div>
@endsection
