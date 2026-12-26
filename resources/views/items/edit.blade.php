@extends('layouts.app')

@section('title', 'تعديل قطعة')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('items.index') }}"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">تعديل القطعة</h1>
                <p class="text-xs text-slate-400 font-mono">{{ $item->item_code }}</p>
            </div>
        </div>

        @if ($item->status === 'missing')
            <form method="POST" action="{{ route('items.restore-missing', $item) }}" data-confirm="تأكيد إرجاع القطعة لحالة متوفرة بالمخزون؟">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-700 transition hover:bg-amber-100">
                    <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                    إرجاع القطعة لحالة "متوفرة"
                </button>
            </form>
        @else
            @php
                $badgeColors = [
                    'in_stock' => 'bg-emerald-50 text-[#16856B]',
                    'sold' => 'bg-slate-100 text-slate-500',
                    'missing' => 'bg-red-50 text-red-700',
                    'damaged' => 'bg-red-50 text-red-700',
                ];
            @endphp
            <span class="inline-flex rounded-lg px-3 py-1.5 text-xs font-bold {{ $badgeColors[$item->status] ?? 'bg-amber-50 text-amber-700' }}">
                الحالة الحالية: {{ $item->statusLabel() }}
            </span>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
        <form method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('items._form')
        </form>

        {{-- نماذج حذف الصور: خارج النموذج الرئيسي لأن النماذج المتداخلة غير مسموحة؛ أزرار الحذف ترتبط بها بخاصية form. --}}
        @foreach ($item->images as $img)
            @php
                $usedElsewhere = \App\Support\ImageFileUsage::describe(($imageUsage ?? [])[$img->id] ?? []);
                $confirmMessage = 'حذف هذه الصورة؟ ستُحذف أيضًا من كل مكان يستخدمها (مثل المعارض وسطور فواتير الشراء وسندات العرض والقطع المنسوخة منها).'
                    .($usedElsewhere !== '' ? ' مستخدمة الآن في: '.$usedElsewhere.'.' : '')
                    .' وأي تعديلات غير محفوظة في هذه الصفحة ستُفقد.';
            @endphp
            <form id="item-image-delete-{{ $img->id }}" method="POST" action="{{ route('items.remove-image', [$item, $img]) }}" class="hidden"
                data-confirm="{{ $confirmMessage }}" data-confirm-tone="danger">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </div>
</div>
@endsection
