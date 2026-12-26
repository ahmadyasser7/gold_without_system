@extends('layouts.app')

@section('title', 'فاتورة شراء جديدة')

@section('content')
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('purchase-invoices.index'),
        'title' => 'إنشاء فاتورة شراء',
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

    @isset($fromVoucher)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
            <p class="flex items-center gap-2 font-bold">
                <i data-lucide="file-signature" class="h-4 w-4"></i>
                فاتورة من سند الشراء <span dir="ltr" class="font-mono">{{ $fromVoucher->voucher_no }}</span> — العميل والقطع وصورها معبّأة مسبقًا. راجعها ثم احفظ.
            </p>
            <a href="{{ route('purchase-vouchers.show', $fromVoucher) }}" class="font-bold text-[#7F1D2D] hover:underline">عرض السند</a>
        </div>
    @endisset

    <form method="POST" action="{{ route('purchase-invoices.store') }}" enctype="multipart/form-data">
        @csrf
        @isset($fromVoucher)
            <input type="hidden" name="purchase_voucher_id" value="{{ $fromVoucher->id }}">
        @endisset
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
            @include('purchase-invoices._header-fields')

            {{-- مساحة عمل «الوزن»: الافتراضي «بدون ضريبة»؛ وبقية المساحات «+ ضريبة 15%» كما كانت. يبقى قابلًا للتغيير من الشريط الجانبي. --}}
            @include('purchases._summary-sidebar', ['taxMode' => (current_workspace()?->isWeightKind() ?? false) ? 'no_tax' : 'vat_15', 'saveLabel' => 'حفظ كمسودة', 'showPostToggle' => true])
        </div>

        <div class="mt-5 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            @include('purchases._line-repeater')
        </div>
    </form>
</div>
@endsection
