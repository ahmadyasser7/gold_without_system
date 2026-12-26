@extends('layouts.app')

@section('title', 'تفاصيل الأصل - '.$asset->name)

@section('content')
@php
    $accountsConfigured = $asset->accumulated_depreciation_account_id && $asset->depreciation_expense_account_id;
    $accumulated = $asset->accumulatedDepreciation();
    $remaining = $asset->remainingDepreciableAmount();
    $annualAmount = $asset->annualDepreciationAmount();
    $nextAmount = $asset->nextDepreciationAmount();
@endphp

<div class="mx-auto max-w-[1500px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="briefcase" class="h-4 w-4"></i>
                    الأصول الثابتة / تفاصيل الأصل
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ $asset->name }}</h1>
                <p class="mt-1.5 text-sm text-white/65">تاريخ الشراء {{ $asset->purchase_date->format('Y-m-d') }} — العمر الإنتاجي {{ rtrim(rtrim(number_format($asset->useful_life_years, 2), '0'), '.') }} سنوات — إهلاك سنوي {{ rtrim(rtrim(number_format($asset->depreciation_rate, 2), '0'), '.') }}%</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('assets.index', ['edit' => $asset->id]) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="pencil" class="h-4 w-4"></i> تعديل الإعدادات
                </a>
                <a href="{{ route('assets.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] transition hover:bg-[#C3C9D1]">
                    <i data-lucide="arrow-right" class="h-4 w-4"></i> قائمة الأصول
                </a>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ([
            ['label' => 'تكلفة الأصل', 'value' => $asset->cost, 'icon' => 'briefcase', 'color' => 'text-slate-600 bg-slate-100'],
            ['label' => 'القيمة المتبقية', 'value' => $asset->residual_value, 'icon' => 'lock', 'color' => 'text-sky-700 bg-sky-50'],
            ['label' => 'القيمة القابلة للإهلاك', 'value' => $asset->depreciableBase(), 'icon' => 'calculator', 'color' => 'text-[#7F1D2D] bg-red-50'],
            ['label' => 'مجمع الإهلاك المرحّل', 'value' => $accumulated, 'icon' => 'trending-down', 'color' => 'text-amber-700 bg-amber-50'],
            ['label' => 'صافي القيمة الدفترية', 'value' => $asset->netBookValue(), 'icon' => 'wallet', 'color' => 'text-[#16856B] bg-emerald-50'],
        ] as $card)
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format((float) $card['value'], 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $card['color'] }}"><i data-lucide="{{ $card['icon'] }}" class="h-4 w-4"></i></span>
                </div>
            </div>
        @endforeach
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-2">
            <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="landmark" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="font-extrabold text-slate-800">الحسابات المحاسبية المرتبطة</h2>
                    <p class="mt-0.5 text-xs text-slate-400">تكلفة الأصل تبقى تاريخية، ويُخصم مجمع الإهلاك منها عند حساب صافي القيمة.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ([
                    ['label' => 'حساب الأصل', 'account' => $asset->accountingAccount],
                    ['label' => 'حساب مجمع الإهلاك', 'account' => $asset->accumulatedDepreciationAccount],
                    ['label' => 'حساب مصروف الإهلاك', 'account' => $asset->depreciationExpenseAccount],
                ] as $accountCard)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                        <p class="text-[11px] font-bold text-slate-400">{{ $accountCard['label'] }}</p>
                        @if ($accountCard['account'])
                            <p class="mt-1.5 text-sm font-bold text-slate-700">{{ $accountCard['account']->name_ar }}</p>
                            <p class="mt-1 font-mono text-xs text-slate-400" dir="ltr">{{ $accountCard['account']->code }}</p>
                        @else
                            <p class="mt-2 text-xs font-bold text-red-600">غير مربوط</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-[#A8B0BB]/35 bg-gradient-to-bl from-[#A8B0BB]/[0.08] to-white p-5 shadow-sm">
            <div class="mb-4 flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB]"><i data-lucide="calendar-clock" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="font-extrabold text-slate-800">إنشاء مسودة إهلاك</h2>
                    <p class="mt-0.5 text-xs text-slate-500">لن يتغير رصيد الأصل إلا بعد الترحيل اليدوي.</p>
                </div>
            </div>

            @if (! $accountsConfigured)
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs leading-6 text-red-700">
                    اربط حساب مجمع الإهلاك وحساب المصروف من تعديل الأصل أولًا.
                </div>
            @elseif ($remaining <= 0)
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs leading-6 text-[#16856B]">
                    اكتمل الإهلاك ووصل الأصل إلى قيمته المتبقية {{ number_format((float) $asset->residual_value, 2) }} ر.س.
                </div>
            @else
                <div class="mb-4 rounded-xl border border-[#A8B0BB]/25 bg-white p-3">
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <span class="text-slate-500">الإهلاك السنوي المحسوب</span>
                        <span class="font-extrabold text-[#7F1D2D]">{{ number_format($annualAmount, 2) }} ر.س</span>
                    </div>
                    @if ($nextAmount < $annualAmount)
                        <div class="mt-2 flex items-center justify-between gap-3 border-t border-slate-100 pt-2 text-xs">
                            <span class="text-slate-500">المسودة الأخيرة</span>
                            <span class="font-extrabold text-amber-700">{{ number_format($nextAmount, 2) }} ر.س</span>
                        </div>
                    @endif
                </div>
                <form method="POST" action="{{ route('assets.depreciations.store', $asset) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الإهلاك</label>
                        <input type="date" name="depreciation_date" value="{{ old('depreciation_date', now()->format('Y-m-d')) }}" required lang="en" dir="ltr"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:ring-4 focus:ring-[#A8B0BB]/10">
                        @error('depreciation_date')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات (اختياري)</label>
                        <textarea name="notes" rows="2" class="w-full resize-none rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes') }}</textarea>
                    </div>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                        <i data-lucide="file-text" class="h-4 w-4"></i> إنشاء المسودة بمبلغ {{ number_format($nextAmount, 2) }} ر.س
                    </button>
                </form>
            @endif
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="history" class="h-4 w-4"></i></span>
                <div>
                    <h2 class="font-extrabold text-slate-800">سجل الإهلاكات</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $asset->depreciations->count() }} سجل — المتبقي القابل للإهلاك {{ number_format($remaining, 2) }} ر.س</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">السنة</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">المبلغ</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">رقم القيد</th>
                        <th class="px-5 py-3.5">أنشأها / رحّلها</th>
                        <th class="px-5 py-3.5">الإجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($asset->depreciations as $depreciation)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4 font-bold text-slate-700">{{ $depreciation->period_year }}</td>
                            <td class="px-5 py-4 text-xs tabular-nums text-slate-500">{{ $depreciation->depreciation_date->format('Y-m-d') }}</td>
                            <td class="px-5 py-4 font-extrabold text-[#7F1D2D]">{{ number_format((float) $depreciation->amount, 2) }} ر.س</td>
                            <td class="px-5 py-4">
                                @if ($depreciation->status === 'posted')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#16856B] ring-1 ring-emerald-200"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>مُرحّل</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-200"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>مسودة</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($depreciation->journalEntry)
                                    <a href="{{ route('accounting.journal-entries.show', $depreciation->journalEntry) }}" class="font-mono text-xs font-bold text-sky-700 hover:underline" dir="ltr">{{ $depreciation->journalEntry->entry_no }}</a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">
                                <p>{{ $depreciation->createdBy?->name ?? '—' }}</p>
                                @if ($depreciation->postedBy)<p class="mt-1 text-[#16856B]">{{ $depreciation->postedBy->name }}</p>@endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($depreciation->status === 'draft')
                                    <form method="POST" action="{{ route('assets.depreciations.post', [$asset, $depreciation]) }}" data-confirm="سيتم ترحيل قيد الإهلاك وتحديث صافي قيمة الأصل. متأكد؟">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#681825]">
                                            <i data-lucide="check-circle" class="h-3.5 w-3.5"></i> ترحيل
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs font-semibold text-slate-400">تم الترحيل {{ $depreciation->posted_at?->format('Y-m-d') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="history" class="h-6 w-6"></i></span>
                                <h3 class="mt-3 font-bold text-slate-700">لا يوجد إهلاك مسجّل</h3>
                                <p class="mt-1 text-xs text-slate-400">أنشئ أول مسودة من البطاقة أعلاه، ثم رحّلها بعد المراجعة.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-extrabold text-slate-800">سجل حركات الأصل</h2>
            <p class="mt-0.5 text-xs text-slate-400">سجل رقابي يوضح الإنشاء والتعديلات والإهلاكات والقيم قبل وبعد.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">الحركة</th>
                        <th class="px-5 py-3.5">القيمة السابقة</th>
                        <th class="px-5 py-3.5">القيمة الجديدة</th>
                        <th class="px-5 py-3.5">الفرق</th>
                        <th class="px-5 py-3.5">السبب</th>
                        <th class="px-5 py-3.5">الموظف</th>
                        <th class="px-5 py-3.5">القيود</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($asset->movements as $movement)
                        @php
                            $oldCost = data_get($movement->old_values, 'cost');
                            $newCost = data_get($movement->new_values, 'cost');
                        @endphp
                        <tr>
                            <td class="px-5 py-4 text-xs tabular-nums text-slate-500">{{ $movement->movement_date->format('Y-m-d') }}</td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ $movement->typeLabel() }}</td>
                            <td class="px-5 py-4 tabular-nums text-slate-500">{{ $oldCost !== null ? number_format((float) $oldCost, 2) : '—' }}</td>
                            <td class="px-5 py-4 font-bold tabular-nums text-slate-700">{{ $newCost !== null ? number_format((float) $newCost, 2) : '—' }}</td>
                            <td class="px-5 py-4 font-extrabold {{ in_array($movement->movement_type, ['value_decrease', 'depreciation_posted']) ? 'text-red-600' : 'text-[#16856B]' }}">
                                {{ (float) $movement->amount > 0 ? number_format((float) $movement->amount, 2) : '—' }}
                            </td>
                            <td class="max-w-xs px-5 py-4 text-xs leading-5 text-slate-500">{{ $movement->reason ?: '—' }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $movement->createdBy?->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($movement->journal_entry_ids ?? [] as $entryId)
                                        @if ($entry = $movementJournalEntries->get($entryId))
                                            <a href="{{ route('accounting.journal-entries.show', $entry) }}" class="font-mono text-xs font-bold text-sky-700 hover:underline" dir="ltr">{{ $entry->entry_no }}</a>
                                        @endif
                                    @empty
                                        <span class="text-xs text-slate-400">—</span>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-10 text-center text-sm text-slate-400">لا توجد حركات مسجلة لهذا الأصل.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
