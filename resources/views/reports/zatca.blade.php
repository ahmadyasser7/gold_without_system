@extends('layouts.app')

@section('title', 'تقرير حالات زاتكا')

@section('content')
@php
    $statusMeta = [
        'reported' => ['label' => 'مُبلَّغ', 'cls' => 'bg-emerald-100 text-emerald-700'],
        'cleared' => ['label' => 'مُجاز', 'cls' => 'bg-sky-100 text-sky-700'],
        'rejected' => ['label' => 'مرفوض', 'cls' => 'bg-red-100 text-red-700'],
        'pending' => ['label' => 'معلّق', 'cls' => 'bg-amber-100 text-amber-700'],
    ];
    $active = $zatca?->is_active;
    $rows = $tab === 'returns' ? $returns : $invoices;
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]"><i data-lucide="shield-check" class="h-4 w-4"></i> التقارير</div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تقرير حالات زاتكا</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">متابعة إرسال فواتير البيع ومرتجعاتها إلى هيئة الزكاة لهذه المساحة، مع إعادة المحاولة للمعلقة والمرفوضة.</p>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @unless ($active)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            الربط مع زاتكا غير مفعّل لهذه المساحة، فلا تُرسل مستنداتها. @if (current_employee()?->is_admin)<a class="font-bold underline" href="{{ route('settings.zatca') }}">إعداد الربط</a>@endif
        </div>
    @endunless

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($statusMeta as $key => $meta)
            <a href="{{ route('reports.zatca', ['tab' => $tab, 'status' => $status === $key ? null : $key]) }}"
               class="rounded-2xl border bg-white p-4 shadow-sm transition hover:shadow {{ $status === $key ? 'border-[#7F1D2D] ring-2 ring-[#7F1D2D]/20' : 'border-slate-200/80' }}">
                <div class="text-xs font-semibold text-slate-500">{{ $meta['label'] }}</div>
                <div class="mt-1 text-2xl font-extrabold text-slate-800">{{ number_format($stats[$key]) }}</div>
            </a>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex gap-1.5 rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-sm">
            <a href="{{ route('reports.zatca', ['tab' => 'invoices', 'status' => $status]) }}" class="rounded-xl px-4 py-2 text-sm font-bold {{ $tab === 'invoices' ? 'bg-[#7F1D2D] text-white' : 'text-slate-600 hover:bg-slate-50' }}">فواتير البيع ({{ $invoices->total() }})</a>
            <a href="{{ route('reports.zatca', ['tab' => 'returns', 'status' => $status]) }}" class="rounded-xl px-4 py-2 text-sm font-bold {{ $tab === 'returns' ? 'bg-[#7F1D2D] text-white' : 'text-slate-600 hover:bg-slate-50' }}">مرتجعات البيع ({{ $returns->total() }})</a>
        </nav>

        @if ($active && current_employee_can_route('reports.zatca.bulk-retry'))
            <form method="POST" action="{{ route('reports.zatca.bulk-retry') }}">
                @csrf
                <input type="hidden" name="type" value="{{ $tab }}">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-white hover:bg-[#681825]">
                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i> إعادة إرسال المعلقة والمرفوضة (حتى 20)
                </button>
            </form>
        @endif
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-right font-bold">{{ $tab === 'returns' ? 'رقم المرتجع' : 'رقم الفاتورة' }}</th>
                        <th class="px-4 py-3 text-right font-bold">{{ $tab === 'returns' ? 'الفاتورة الأصلية' : 'العميل' }}</th>
                        <th class="px-4 py-3 text-right font-bold">ICV</th>
                        <th class="px-4 py-3 text-right font-bold">الحالة</th>
                        <th class="px-4 py-3 text-right font-bold">وقت الإرسال</th>
                        <th class="px-4 py-3 text-right font-bold">ملاحظة زاتكا</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $doc)
                        @php
                            $meta = $statusMeta[$doc->zatca_status] ?? ['label' => $doc->zatca_status, 'cls' => 'bg-slate-100 text-slate-600'];
                            $resp = json_decode((string) $doc->zatca_response, true) ?: [];
                            $note = collect($resp['errors'] ?? [])->map(fn ($e) => is_array($e) ? ($e['message'] ?? json_encode($e, JSON_UNESCAPED_UNICODE)) : $e)->first() ?: ($resp['error'] ?? null);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-800">
                                @if ($tab === 'returns')
                                    <a class="hover:underline" href="{{ route('sales-returns.show', $doc) }}">{{ $doc->return_no }}</a>
                                @else
                                    <a class="hover:underline" href="{{ route('sales-invoices.show', $doc) }}">{{ $doc->invoice_no }}</a>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $tab === 'returns' ? ($doc->salesInvoice?->invoice_no ?? '—') : $doc->partyName() }}</td>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $doc->zatca_icv ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="rounded-lg px-2.5 py-1 text-xs font-bold {{ $meta['cls'] }}">{{ $meta['label'] }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $doc->zatca_submitted_at?->timezone('Asia/Riyadh')->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="max-w-[260px] truncate px-4 py-3 text-xs text-slate-500" title="{{ $note }}">{{ $note ?: '—' }}</td>
                            <td class="px-4 py-3 text-left">
                                @if ($active && in_array($doc->zatca_status, ['pending', 'rejected'], true) && current_employee_can_route('reports.zatca.retry'))
                                    <form method="POST" action="{{ route('reports.zatca.retry') }}">
                                        @csrf
                                        <input type="hidden" name="type" value="{{ $tab === 'returns' ? 'return' : 'invoice' }}">
                                        <input type="hidden" name="id" value="{{ $doc->id }}">
                                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-bold text-slate-600 hover:bg-slate-50">إعادة</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">لا توجد مستندات بهذه الحالة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $rows->links() }}</div>
    </section>
</div>
@endsection
