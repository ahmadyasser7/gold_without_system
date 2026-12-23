@extends('layouts.app')

@section('title', 'إرجاع فائض جملة — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-bulk-return-index-header", "title": "إرجاع فائض جملة", "description": "هنا تُرجع القطع الخارجية المتوفرة لموردها دفعة واحدة. اضغط \"مرتجع جملة جديد\" لإنشاء مرتجع."},
    {"id": "exhibition-bulk-return-index-table", "title": "سجل مرتجعات الجملة", "description": "كل مرتجع برقمه ومورده وتاريخه وعدد قطعه. أيقونة العين تفتح تفاصيل المرتجع والقطع التي أُرجعت."}
]
</script>
@endpush
<div class="mx-auto max-w-[1300px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3" data-onboarding-id="exhibition-bulk-return-index-header">
        <div class="flex items-center gap-3">
            <a href="{{ route('exhibitions.show', $exhibition) }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">إرجاع فائض جملة — {{ $exhibition->name }}</h1>
                <p class="text-xs text-slate-400">إرجاع قطع خارجية متوفرة لموردها دفعة واحدة</p>
            </div>
        </div>
        <a href="{{ route('exhibitions.bulk-returns.create', $exhibition) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            مرتجع جملة جديد
        </a>
    </div>

    <section data-onboarding-id="exhibition-bulk-return-index-table" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">رقم المرتجع</th>
                        <th class="px-5 py-3.5">المورد</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">عدد القطع</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($groups as $group)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4"><span class="font-mono text-xs font-bold text-slate-700">{{ $group->return_no }}</span></td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ $group->exhibitionSupplier->name }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $group->return_date->format('Y/m/d') }}</td>
                            <td class="px-5 py-4"><span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $group->lines_count }}</span></td>
                            <td class="px-5 py-4">
                                <a href="{{ route('exhibitions.bulk-returns.show', [$exhibition, $group]) }}" title="عرض التفاصيل" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                    <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="undo-2" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد مرتجعات جملة بعد</h3>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($groups->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">{{ $groups->onEachSide(1)->links() }}</div>
        @endif
    </section>
</div>
@endsection
