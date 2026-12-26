@extends('layouts.app')

@section('title', 'خطاب '.$letter->letter_no)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-letter-show-actions", "title": "إجراءات الخطاب", "description": "الطباعة متاحة دائمًا. والخطاب مسودة يظهر التعديل والحذف، وزر \"اعتماد كصادر\" الذي يثبّت الخطاب ويمنع أي تعديل لاحق."},
    {"id": "exhibition-letter-show-content", "title": "بيانات ونص الخطاب", "description": "أعلاه المرحلة والجهة والمنفذ وتاريخ الإنشاء، وتحتها نص الخطاب الجاهز للطباعة. يليه جدول القطع المشمولة."}
]
</script>
@endpush
<div class="mx-auto max-w-[900px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.letters.index', $letter->exhibition),
        'title' => 'خطاب '.$letter->letter_no,
        'badge' => ['label' => $letter->status === 'issued' ? 'صادر' : 'مسودة', 'class' => $letter->status === 'issued' ? 'bg-emerald-50 text-[#16856B]' : 'bg-amber-50 text-amber-700'],
    ])

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-[#16856B]">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap items-center gap-2" data-onboarding-id="exhibition-letter-show-actions">
        <a href="{{ route('exhibitions.letters.print', $letter) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="printer" class="h-3.5 w-3.5"></i> طباعة / PDF
        </a>
        @if ($letter->status === 'draft')
            <a href="{{ route('exhibitions.letters.edit', $letter) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="pencil" class="h-3.5 w-3.5"></i> تعديل
            </a>
            <form method="POST" action="{{ route('exhibitions.letters.issue', $letter) }}" data-confirm="اعتماد الخطاب كصادر يمنع أي تعديل لاحق. متابعة؟">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                    <i data-lucide="check-circle" class="h-3.5 w-3.5"></i> اعتماد كصادر
                </button>
            </form>
            <form method="POST" action="{{ route('exhibitions.letters.destroy', $letter) }}" data-confirm="حذف هذا الخطاب نهائيًا؟">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-600 transition hover:bg-red-100">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> حذف
                </button>
            </form>
        @endif
    </div>

    <section data-onboarding-id="exhibition-letter-show-content" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="grid grid-cols-2 gap-4 border-b border-slate-100 px-5 py-4 text-xs sm:grid-cols-4">
            <div><p class="text-slate-400">المرحلة</p><p class="mt-0.5 font-bold text-slate-700">{{ $letter->stageLabel() }}</p></div>
            <div><p class="text-slate-400">الجهة</p><p class="mt-0.5 font-bold text-slate-700">{{ $letter->typeLabel() }}</p></div>
            <div><p class="text-slate-400">المنفذ</p><p class="mt-0.5 font-bold text-slate-700">{{ $letter->port_name }}</p></div>
            <div><p class="text-slate-400">تاريخ الإنشاء</p><p class="mt-0.5 font-bold text-slate-700">{{ $letter->created_at->format('Y/m/d') }}</p></div>
        </div>
        <div class="p-6">
            <div dir="rtl" class="whitespace-pre-line text-sm leading-8 text-slate-800">{{ $letter->content }}</div>
        </div>
    </section>

    @include('exhibitions.letters.partials.snapshot-table', ['letter' => $letter])
</div>
@endsection
