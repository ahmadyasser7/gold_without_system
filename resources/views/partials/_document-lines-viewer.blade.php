@php
    $showPayout = $showPayout ?? false;
    $showGemDetails = $showGemDetails ?? false;
    // معرّفات قطع المستند القابلة لطباعة كرت (تُمرَّر من الكنترولر بعد فحص الصلاحية) — فارغة
    // بالمسودات لأن القطع ما تُنشأ إلا بالترحيل.
    $cardPrintItemIds = collect($cardPrintItemIds ?? [])->values();
    $itemStatusBadge = [
        'in_stock' => 'bg-emerald-50 text-[#16856B]',
        'sold' => 'bg-slate-100 text-slate-500',
        'missing' => 'bg-red-50 text-red-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];
@endphp

<div class="document-lines-viewer" data-lines-root>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="package" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">{{ $title ?? 'البنود' }}</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $lines->count() }} قطعة)</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($cardPrintItemIds->isNotEmpty())
                <a href="{{ route('print-cards.index', ['item_ids' => $cardPrintItemIds->all()]) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#7F1D2D]/20 bg-[#7F1D2D]/[0.06] px-3 py-1.5 text-xs font-extrabold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10"
                    title="يفتح شاشة طباعة الكروت وقائمتها معبّأة بقطع هذا المستند">
                    <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                    طباعة كروت القطع ({{ $cardPrintItemIds->count() }})
                </a>
            @endif

            <div class="flex items-center gap-1.5">
                <label class="text-xs font-semibold text-slate-500">عدد الصفوف</label>
                <select data-lines-per-page class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    @foreach ([20, 50, 100, 150, 250] as $size)
                        <option value="{{ $size }}" @selected($size === 20)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>

            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1" data-lines-view-group>
                <button type="button" data-lines-view-btn="list" class="lines-view-btn inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-[#CDD3DA] shadow-sm transition">
                    <i data-lucide="list" class="h-3.5 w-3.5"></i> قائمة
                </button>
                <button type="button" data-lines-view-btn="cards" class="lines-view-btn inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">
                    <i data-lucide="layout-grid" class="h-3.5 w-3.5"></i> بطاقات
                </button>
                <button type="button" data-lines-view-btn="table" class="lines-view-btn inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">
                    <i data-lucide="table-2" class="h-3.5 w-3.5"></i> جدول تفصيلي
                </button>
            </div>
        </div>
    </div>

    {{-- عرض 1: قائمة مختصرة --}}
    <div data-lines-view-panel="list" class="overflow-x-auto">
        <table class="w-full min-w-[820px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">القطعة</th>
                    <th class="px-5 py-3.5">كود القطعة</th>
                    <th class="px-5 py-3.5">العيار</th>
                    @if ($showGemDetails)
                        <th class="px-5 py-3.5">النقاء</th>
                        <th class="px-5 py-3.5">اللون</th>
                    @endif
                    <th class="px-5 py-3.5">الوزن</th>
                    <th class="px-5 py-3.5">المتغيرات</th>
                    <th class="px-5 py-3.5">التكلفة</th>
                    <th class="px-5 py-3.5">سعر البيع</th>
                    <th class="px-5 py-3.5">حالة القطعة</th>
                    @if ($showPayout)<th class="px-5 py-3.5">استحقاق الدفع</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($lines as $line)
                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]" data-lines-item>
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-slate-800">{{ $line->name ?: $line->category->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $line->category->name }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($line->jewelryItem)
                                <a href="{{ route('items.show', $line->jewelryItem) }}" class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">{{ $line->jewelryItem->item_code }}</a>
                            @else
                                <span class="text-xs text-slate-400">لم تُنشأ بعد</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $line->karat ?: '—' }}</td>
                        @if ($showGemDetails)
                            <td class="px-5 py-3.5 text-slate-600">{{ $line->purity ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $line->color ?: '—' }}</td>
                        @endif
                        <td class="px-5 py-3.5 text-slate-600">{{ $line->weight_g ? number_format($line->weight_g, 3).' جم' : '—' }}</td>
                        <td class="px-5 py-3.5">
                            @forelse ($line->variantValues as $vv)
                                <div class="text-[10px] leading-4 text-slate-600">
                                    <span class="font-semibold text-slate-700">{{ $vv->definition->name }}:</span>
                                    {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}
                                </div>
                            @empty
                                <span class="text-xs text-slate-400">—</span>
                            @endforelse
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">
                            <span class="block">{{ number_format($line->cost, 2) }}</span>
                            @if ($line->profit_share_percent !== null)
                                <span class="mt-0.5 block text-[10px] font-bold text-[#16856B]">تقسيم الربح: {{ number_format($line->profit_share_percent, 2) }}%</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->sell_price, 2) }}</td>
                        <td class="px-5 py-3.5">
                            @if ($line->jewelryItem)
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemStatusBadge[$line->jewelryItem->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $line->jewelryItem->statusLabel() }}</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        @if ($showPayout)
                            <td class="px-5 py-3.5">
                                @if ($line->jewelryItem?->payout_status === 'unpaid')
                                    <span class="inline-flex rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700">غير مسدد</span>
                                @elseif ($line->jewelryItem?->payout_status === 'partial')
                                    <span class="inline-flex rounded-lg bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-700">مسدد جزئيًا</span>
                                @elseif ($line->jewelryItem?->payout_status === 'paid')
                                    <span class="inline-flex rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#16856B]">مسدد</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- عرض 2: بطاقات --}}
    <div data-lines-view-panel="cards" class="hidden p-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($lines as $line)
                @php $thumb = $line->images->first(); @endphp
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-[#A8B0BB]/50 hover:shadow-[0_10px_24px_rgba(15,23,42,.06)]" data-lines-item>
                    <div class="relative flex h-36 items-center justify-center overflow-hidden bg-slate-50">
                        @if ($thumb)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($thumb->path) }}" class="h-full w-full object-cover">
                            <button type="button" class="image-viewer-trigger absolute inset-0 flex items-center justify-center bg-black/0 opacity-0 transition hover:bg-black/30 hover:opacity-100"
                                data-images="{{ $line->images->map(fn ($i) => \Illuminate\Support\Facades\Storage::url($i->path))->toJson() }}"
                                data-title="{{ $line->name ?: $line->category->name }}" title="تكبير الصورة">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-slate-700">
                                    <i data-lucide="zoom-in" class="h-4 w-4"></i>
                                </span>
                            </button>
                        @else
                            <i data-lucide="gem" class="h-9 w-9 text-slate-300"></i>
                        @endif
                    </div>
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-slate-800">{{ $line->name ?: $line->category->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $line->category->name }}</p>
                            </div>
                            @if ($line->jewelryItem)
                                <span class="shrink-0 rounded-lg px-2 py-1 text-[10px] font-bold {{ $itemStatusBadge[$line->jewelryItem->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $line->jewelryItem->statusLabel() }}</span>
                            @endif
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                            <div>
                                <p class="text-slate-400">كود القطعة</p>
                                @if ($line->jewelryItem)
                                    <a href="{{ route('items.show', $line->jewelryItem) }}" class="font-mono font-bold text-[#7F1D2D] hover:underline">{{ $line->jewelryItem->item_code }}</a>
                                @else
                                    <p class="font-bold text-slate-400">لم تُنشأ بعد</p>
                                @endif
                            </div>
                            <div>
                                <p class="text-slate-400">العيار</p>
                                <p class="font-bold text-slate-700">{{ $line->karat ?: '—' }}</p>
                            </div>
                            @if ($showGemDetails)
                                <div>
                                    <p class="text-slate-400">النقاء</p>
                                    <p class="font-bold text-slate-700">{{ $line->purity ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-slate-400">اللون</p>
                                    <p class="font-bold text-slate-700">{{ $line->color ?: '—' }}</p>
                                </div>
                            @endif
                            <div>
                                <p class="text-slate-400">الوزن</p>
                                <p class="font-bold text-slate-700">{{ $line->weight_g ? number_format($line->weight_g, 3).' جم' : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-slate-400">التكلفة</p>
                                <p class="font-bold text-slate-700">{{ number_format($line->cost, 2) }}</p>
                                @if ($line->profit_share_percent !== null)
                                    <p class="mt-0.5 font-bold text-[#16856B]">تقسيم الربح: {{ number_format($line->profit_share_percent, 2) }}%</p>
                                @endif
                            </div>
                            @if ($line->variantValues->isNotEmpty())
                                <div class="col-span-2">
                                    <p class="text-slate-400">المتغيرات</p>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($line->variantValues as $vv)
                                            <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $vv->definition->name }}: {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            <div class="col-span-2">
                                <p class="text-slate-400">سعر البيع</p>
                                <p class="font-extrabold text-[#7F1D2D]">{{ number_format($line->sell_price, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
                            </div>
                            @if ($showPayout)
                                <div class="col-span-2">
                                    <p class="text-slate-400">استحقاق الدفع</p>
                                    @if ($line->jewelryItem?->payout_status === 'unpaid')
                                        <span class="inline-flex rounded-lg bg-amber-50 px-2 py-0.5 font-bold text-amber-700">غير مسدد</span>
                                    @elseif ($line->jewelryItem?->payout_status === 'partial')
                                        <span class="inline-flex rounded-lg bg-violet-50 px-2 py-0.5 font-bold text-violet-700">مسدد جزئيًا</span>
                                    @elseif ($line->jewelryItem?->payout_status === 'paid')
                                        <span class="inline-flex rounded-lg bg-emerald-50 px-2 py-0.5 font-bold text-[#16856B]">مسدد</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>

    {{-- عرض 3: جدول تفصيلي بالصورة --}}
    <div data-lines-view-panel="table" class="hidden overflow-x-auto">
        <table class="w-full min-w-[1300px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="px-4 py-3.5">صورة</th>
                    <th class="px-4 py-3.5">القطعة</th>
                    <th class="px-4 py-3.5">رقم إضافي</th>
                    <th class="px-4 py-3.5">رقم الموديل</th>
                    <th class="px-4 py-3.5">كود القطعة</th>
                    <th class="px-4 py-3.5">المستودع</th>
                    <th class="px-4 py-3.5">العيار</th>
                    @if ($showGemDetails)
                        <th class="px-4 py-3.5">النقاء</th>
                        <th class="px-4 py-3.5">اللون</th>
                    @endif
                    <th class="px-4 py-3.5">الوزن</th>
                    <th class="px-4 py-3.5">المتغيرات</th>
                    <th class="px-4 py-3.5">الحالة</th>
                    <th class="px-4 py-3.5">التكلفة</th>
                    @if (\App\Support\DocumentEditFeatures::showAdditionalCost())<th class="px-4 py-3.5">تكلفة إضافية</th>@endif
                    <th class="px-4 py-3.5">سعر البيع</th>
                    <th class="px-4 py-3.5">سعر الكرت</th>
                    <th class="px-4 py-3.5">حالة القطعة</th>
                    @if ($showPayout)<th class="px-4 py-3.5">استحقاق الدفع</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($lines as $line)
                    @php $thumb = $line->images->first(); @endphp
                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]" data-lines-item>
                        <td class="px-4 py-3">
                            <span class="relative flex h-12 w-12 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                @if ($thumb)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($thumb->path) }}" class="h-full w-full object-cover">
                                    <button type="button" class="image-viewer-trigger absolute inset-0 flex items-center justify-center bg-black/0 opacity-0 transition hover:bg-black/30 hover:opacity-100"
                                        data-images="{{ $line->images->map(fn ($i) => \Illuminate\Support\Facades\Storage::url($i->path))->toJson() }}"
                                        data-title="{{ $line->name ?: $line->category->name }}" title="تكبير الصورة">
                                        <i data-lucide="zoom-in" class="h-4 w-4 text-white"></i>
                                    </button>
                                @else
                                    <i data-lucide="gem" class="h-5 w-5 text-slate-300"></i>
                                @endif
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-bold text-slate-800">{{ $line->name ?: $line->category->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $line->category->name }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $line->extra_number ?: '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $line->model_number ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($line->jewelryItem)
                                <a href="{{ route('items.show', $line->jewelryItem) }}" class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">{{ $line->jewelryItem->item_code }}</a>
                            @else
                                <span class="text-xs text-slate-400">لم تُنشأ بعد</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $line->warehouse->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $line->karat ?: '—' }}</td>
                        @if ($showGemDetails)
                            <td class="px-4 py-3 text-slate-600">{{ $line->purity ?: '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $line->color ?: '—' }}</td>
                        @endif
                        <td class="px-4 py-3 text-slate-600">{{ $line->weight_g ? number_format($line->weight_g, 3).' جم' : '—' }}</td>
                        <td class="px-4 py-3">
                            @forelse ($line->variantValues as $vv)
                                <div class="text-[10px] leading-4 text-slate-600">
                                    <span class="font-semibold text-slate-700">{{ $vv->definition->name }}:</span>
                                    {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}
                                </div>
                            @empty
                                <span class="text-xs text-slate-400">—</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $line->condition === 'used' ? 'مستعمل' : 'جديد' }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            <span class="block">{{ number_format($line->cost, 2) }}</span>
                            @if ($line->profit_share_percent !== null)
                                <span class="mt-0.5 block text-[10px] font-bold text-[#16856B]">ربح {{ number_format($line->profit_share_percent, 2) }}%</span>
                            @endif
                        </td>
                        @if (\App\Support\DocumentEditFeatures::showAdditionalCost())<td class="px-4 py-3 text-slate-600">{{ number_format($line->additional_cost, 2) }}</td>@endif
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ number_format($line->sell_price, 2) }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $line->card_price ? number_format($line->card_price, 2) : '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($line->jewelryItem)
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemStatusBadge[$line->jewelryItem->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $line->jewelryItem->statusLabel() }}</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        @if ($showPayout)
                            <td class="px-4 py-3">
                                @if ($line->jewelryItem?->payout_status === 'unpaid')
                                    <span class="inline-flex rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700">غير مسدد</span>
                                @elseif ($line->jewelryItem?->payout_status === 'partial')
                                    <span class="inline-flex rounded-lg bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-700">مسدد جزئيًا</span>
                                @elseif ($line->jewelryItem?->payout_status === 'paid')
                                    <span class="inline-flex rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#16856B]">مسدد</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3" data-lines-pagination-bar>
        <p class="text-xs font-semibold text-slate-500" data-lines-pagination-info></p>
        <div class="flex items-center gap-1.5" data-lines-pagination-controls>
            <button type="button" data-lines-page-prev class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">السابق</button>
            <span class="px-2 text-xs font-bold text-slate-700" data-lines-page-current>1 / 1</span>
            <button type="button" data-lines-page-next class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">التالي</button>
        </div>
    </div>

    <dialog data-image-viewer class="w-full max-w-3xl rounded-2xl border-0 bg-transparent p-0 backdrop:bg-black/70">
        <div class="overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h3 class="text-sm font-bold text-slate-800" data-image-viewer-title></h3>
                <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" data-image-viewer-close>
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="relative flex items-center justify-center bg-slate-900" style="min-height: 24rem;">
                <button type="button" class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow transition hover:bg-white" data-image-viewer-prev>
                    <i data-lucide="chevron-right" class="h-5 w-5"></i>
                </button>
                <img src="" alt="" class="max-h-[28rem] max-w-full object-contain" data-image-viewer-img>
                <button type="button" class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow transition hover:bg-white" data-image-viewer-next>
                    <i data-lucide="chevron-left" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3" data-image-viewer-thumbs></div>
            <div class="flex items-center justify-end gap-2 px-5 py-3">
                <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50" data-image-viewer-close>إلغاء</button>
                <a href="#" download class="flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-[#CDD3DA] transition hover:bg-[#681825]" data-image-viewer-download>
                    <i data-lucide="download" class="h-4 w-4"></i>
                    تنزيل الصورة
                </a>
            </div>
        </div>
    </dialog>
</div>

<script>
(function () {
    document.querySelectorAll('[data-lines-root]').forEach(function (root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        var viewGroup = root.querySelector('[data-lines-view-group]');
        var panels = root.querySelectorAll('[data-lines-view-panel]');
        var perPageSelect = root.querySelector('[data-lines-per-page]');
        var paginationInfo = root.querySelector('[data-lines-pagination-info]');
        var paginationControls = root.querySelector('[data-lines-pagination-controls]');
        var pageCurrentEl = root.querySelector('[data-lines-page-current]');
        var prevBtn = root.querySelector('[data-lines-page-prev]');
        var nextBtn = root.querySelector('[data-lines-page-next]');

        var perPage = parseInt(perPageSelect.value, 10) || 20;
        var currentPage = 1;

        function activePanel() {
            var found = panels[0];
            panels.forEach(function (p) { if (!p.classList.contains('hidden')) found = p; });
            return found;
        }

        function render() {
            var panel = activePanel();
            var items = panel.querySelectorAll('[data-lines-item]');
            var total = items.length;
            var totalPages = Math.max(1, Math.ceil(total / perPage));
            if (currentPage > totalPages) currentPage = totalPages;

            var start = (currentPage - 1) * perPage;
            var end = start + perPage;

            items.forEach(function (item, idx) {
                item.classList.toggle('hidden', idx < start || idx >= end);
            });

            paginationInfo.textContent = total === 0
                ? 'لا توجد بنود'
                : 'عرض ' + (start + 1) + '–' + Math.min(end, total) + ' من ' + total;
            pageCurrentEl.textContent = currentPage + ' / ' + totalPages;
            paginationControls.classList.toggle('hidden', totalPages <= 1);
            prevBtn.disabled = currentPage <= 1;
            nextBtn.disabled = currentPage >= totalPages;
        }

        perPageSelect.addEventListener('change', function () {
            perPage = parseInt(perPageSelect.value, 10) || 20;
            currentPage = 1;
            render();
        });

        prevBtn.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage--;
                render();
            }
        });

        nextBtn.addEventListener('click', function () {
            currentPage++;
            render();
        });

        if (viewGroup) {
            viewGroup.querySelectorAll('[data-lines-view-btn]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var view = btn.dataset.linesViewBtn;
                    viewGroup.querySelectorAll('[data-lines-view-btn]').forEach(function (b) {
                        var active = b === btn;
                        b.classList.toggle('bg-[#7F1D2D]', active);
                        b.classList.toggle('text-[#CDD3DA]', active);
                        b.classList.toggle('shadow-sm', active);
                        b.classList.toggle('text-slate-500', !active);
                    });
                    panels.forEach(function (p) {
                        p.classList.toggle('hidden', p.dataset.linesViewPanel !== view);
                    });
                    render();
                    if (window.lucide) window.lucide.createIcons();
                });
            });
        }

        render();

        var viewerDialog = root.querySelector('[data-image-viewer]');
        if (viewerDialog) {
            document.body.appendChild(viewerDialog);
            var viewerImg = viewerDialog.querySelector('[data-image-viewer-img]');
            var viewerTitle = viewerDialog.querySelector('[data-image-viewer-title]');
            var viewerThumbs = viewerDialog.querySelector('[data-image-viewer-thumbs]');
            var viewerPrev = viewerDialog.querySelector('[data-image-viewer-prev]');
            var viewerNext = viewerDialog.querySelector('[data-image-viewer-next]');
            var viewerDownload = viewerDialog.querySelector('[data-image-viewer-download]');
            var viewerImages = [];
            var viewerIndex = 0;

            function renderViewer() {
                var src = viewerImages[viewerIndex];
                viewerImg.src = src;
                viewerDownload.href = src;
                var multi = viewerImages.length > 1;
                viewerPrev.classList.toggle('hidden', !multi);
                viewerNext.classList.toggle('hidden', !multi);
                viewerThumbs.classList.toggle('hidden', !multi);
                viewerThumbs.innerHTML = '';
                if (multi) {
                    viewerImages.forEach(function (url, idx) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'h-12 w-12 shrink-0 overflow-hidden rounded-lg border-2 transition ' + (idx === viewerIndex ? 'border-[#A8B0BB]' : 'border-transparent opacity-60 hover:opacity-100');
                        var img = document.createElement('img');
                        img.src = url;
                        img.className = 'h-full w-full object-cover';
                        btn.appendChild(img);
                        btn.addEventListener('click', function () {
                            viewerIndex = idx;
                            renderViewer();
                        });
                        viewerThumbs.appendChild(btn);
                    });
                }
                if (window.lucide) window.lucide.createIcons();
            }

            function openViewer(images, title) {
                viewerImages = images;
                viewerIndex = 0;
                viewerTitle.textContent = title || '';
                renderViewer();
                viewerDialog.showModal();
            }

            viewerPrev.addEventListener('click', function () {
                viewerIndex = (viewerIndex - 1 + viewerImages.length) % viewerImages.length;
                renderViewer();
            });
            viewerNext.addEventListener('click', function () {
                viewerIndex = (viewerIndex + 1) % viewerImages.length;
                renderViewer();
            });
            viewerDialog.querySelectorAll('[data-image-viewer-close]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    viewerDialog.close();
                });
            });
            viewerDialog.addEventListener('click', function (e) {
                if (e.target === viewerDialog) viewerDialog.close();
            });

            root.querySelectorAll('.image-viewer-trigger').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var images = [];
                    try {
                        images = JSON.parse(btn.dataset.images || '[]');
                    } catch (err) {
                        images = [];
                    }
                    if (!images.length) return;
                    openViewer(images, btn.dataset.title);
                });
            });
        }
    });
})();
</script>
