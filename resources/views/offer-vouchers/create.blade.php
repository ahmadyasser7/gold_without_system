@extends('layouts.app')

@section('title', 'سند عرض جديد')

@section('content')
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('offer-vouchers.index'),
        'title' => 'إنشاء سند عرض',
        'badge' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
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

    @if (! empty($importUnmatchedColumns))
        <div class="mb-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
            <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <div>
                <p class="font-bold">أعمدة بملف الإكسل ما تطابقت مع أي متغير معرّف، تم تجاهلها:</p>
                <p class="mt-0.5">{{ implode('، ', $importUnmatchedColumns) }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('offer-vouchers.store') }}" enctype="multipart/form-data">
        @csrf
        {{-- صف علوي: بيانات الطرف + ملخص السند جنب بعض — وتحتها القطع بعرض كامل --}}
        <div class="space-y-5">
            <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
                @include('offer-vouchers._header-fields')

                @include('purchases._summary-sidebar', ['showTaxToggle' => false, 'saveLabel' => 'حفظ كمسودة', 'showPostToggle' => true])
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                @include('purchases._line-repeater')
            </div>
        </div>
    </form>
</div>
@endsection
