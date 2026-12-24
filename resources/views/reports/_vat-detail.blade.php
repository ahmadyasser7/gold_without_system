@php
    /*
     * جزء مشترك لكشفي ضريبة المبيعات والمشتريات التفصيليين.
     * المتغيرات: $title $routeName $columns $data $filters $parties $partyParam $partyLabel
     *            $typeParam $types $cards (label => [value, tone])
     */
    $summary = $data['summary'];
    $numeric = ['qty', 'weight_g', 'sales_value', 'purchase_value', 'profit', 'vat', 'returned_value', 'returned_vat', 'net_sales', 'net_purchases', 'net_vat'];
    $fmt = fn ($key, $v) => match ($key) {
        'weight_g' => number_format((float) $v, 3),
        'qty' => number_format((int) $v),
        default => number_format((float) $v, 2),
    };
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== ''
        || ! empty($filters[$partyParam]) || (count($types) > 1 && ! empty($filters[$typeParam])) || ($filters['search'] ?? '') !== '';
    $inputCls = 'rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $toneCls = ['blue' => 'text-blue-700', 'green' => 'text-[#16856B]', 'brand' => 'text-[#14532D]', 'red' => 'text-red-600'];
@endphp

<div class="mx-auto max-w-[1500px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#14532D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(11,61,33,.16)] sm:px-7">
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="percent" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ $title }}</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">{{ $subtitle }}</p>
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <a href="{{ route($routeName.'.print', request()->query()) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i> طباعة
                    </a>
                    <a href="{{ route($routeName.'.export', request()->query()) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#0B3D21] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> تصدير Excel
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $partyLabel }}</label>
                <select name="{{ $partyParam }}" class="{{ $inputCls }} min-w-[180px]">
                    <option value="">الكل</option>
                    @foreach ($parties as $party)
                        <option value="{{ $party->id }}" @selected((string) ($filters[$partyParam] ?? '') === (string) $party->id)>{{ $party->name }}</option>
                    @endforeach
                </select>
            </div>
            {{-- «النوعية» تظهر فقط لو في المساحة أكثر من نوع فعليًا (وإلا الفلتر بلا معنى) --}}
            @if (count($types) > 1)
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">النوعية</label>
                <select name="{{ $typeParam }}" class="{{ $inputCls }}">
                    <option value="">الكل</option>
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected(($filters[$typeParam] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="رقم الفاتورة أو الاسم" class="{{ $inputCls }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#14532D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#0F4427]">
                    <i data-lucide="filter" class="h-4 w-4"></i> تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route($routeName) }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($cards as $label => [$value, $tone])
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-lg font-extrabold {{ $toneCls[$tone] ?? 'text-slate-800' }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1300px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        @foreach ($columns as $key => $label)
                            <th class="whitespace-nowrap px-4 py-3.5 {{ in_array($key, $numeric, true) ? 'text-left' : '' }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['rows'] as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            @foreach ($columns as $key => $label)
                                @if (in_array($key, $numeric, true))
                                    <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums text-slate-700 {{ in_array($key, ['returned_value', 'returned_vat'], true) && (float) $row[$key] > 0 ? 'font-bold text-red-600' : '' }}">{{ $fmt($key, $row[$key]) }}</td>
                                @elseif ($key === 'invoice_no')
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-700">{{ $row[$key] }}</td>
                                @else
                                    <td class="px-4 py-3 text-slate-700">{{ $row[$key] }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="px-5 py-10 text-center text-sm text-slate-400">لا توجد فواتير بهذه الفلاتر</td></tr>
                    @endforelse
                </tbody>
                @if ($data['rows']->isNotEmpty())
                    <tfoot class="bg-[#14532D]/[0.06] font-extrabold text-[#14532D]">
                        <tr>
                            @foreach ($columns as $key => $label)
                                @if ($key === 'invoice_no')
                                    <td class="px-4 py-3">الإجمالي ({{ $summary['invoices_count'] }})</td>
                                @elseif (in_array($key, $numeric, true) && array_key_exists($key, $summary))
                                    <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums">{{ $fmt($key, $summary[$key]) }}</td>
                                @else
                                    <td class="px-4 py-3"></td>
                                @endif
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
    <p class="text-xs leading-6 text-slate-400">الفواتير المرحّلة فقط، لمساحة العمل الحالية. أعمدة المرتجع تخصم مرتجعات كل فاتورة المرحّلة (القيمة والضريبة) ليكون الصافي مطابقًا لأثر القيود على حساب الضريبة.</p>
</div>
