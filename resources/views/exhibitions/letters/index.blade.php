@extends('layouts.app')

@section('title', 'خطابات معرض '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-letters-new", "title": "خطاب جديد", "description": "من هنا تنشئ خطاب جمارك أو مباحث خاص بهذا المعرض، حسب المرحلة (إخراج القطع للمعرض أو إعادتها) والجهة المعنية."},
    {"id": "exhibition-letters-table", "title": "قائمة الخطابات", "description": "كل خطابات المعرض مع رقمها ومرحلتها والجهة والمنفذ وحالتها (مسودة أو صادر). اضغط على أي صف لفتح الخطاب ومراجعته."}
]
</script>
@endpush
<div class="mx-auto max-w-[1200px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.show', $exhibition).'#letters',
        'title' => 'خطابات معرض '.$exhibition->name,
    ])

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-[#16856B]">{{ session('status') }}</div>
    @endif

    <div class="flex justify-end" data-onboarding-id="exhibition-letters-new">
        <a href="{{ route('exhibitions.letters.create', $exhibition) }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
            <i data-lucide="file-plus-2" class="h-4 w-4"></i>
            خطاب جديد
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="exhibition-letters-table">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3">رقم الخطاب</th>
                        <th class="px-5 py-3">المرحلة</th>
                        <th class="px-5 py-3">الجهة</th>
                        <th class="px-5 py-3">المنفذ</th>
                        <th class="px-5 py-3">الحالة</th>
                        <th class="px-5 py-3">تاريخ الإنشاء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($letters as $letter)
                        <tr class="cursor-pointer transition hover:bg-[#A8B0BB]/[0.035]" onclick="location.href='{{ route('exhibitions.letters.show', $letter) }}'">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#7F1D2D]">{{ $letter->letter_no }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $letter->stageLabel() }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $letter->typeLabel() }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $letter->port_name }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $letter->status === 'issued' ? 'bg-emerald-50 text-[#16856B]' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $letter->status === 'issued' ? 'صادر' : 'مسودة' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $letter->created_at->format('Y/m/d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-xs text-slate-400">ما فيه خطابات بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($letters->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $letters->links() }}</div>
        @endif
    </section>
</div>
@endsection
