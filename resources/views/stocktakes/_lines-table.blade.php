<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">القطعة</th>
                    <th class="px-5 py-3.5">الموديل / الإضافي</th>
                    <th class="px-5 py-3.5">المتغيرات</th>
                    <th class="px-5 py-3.5">العيار / الوزن</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($lines as $line)
                    @php
                        $item = $line->item;
                        $image = $item->images->first();
                        $modelBits = array_filter([$item->model_number, $item->extra_number]);
                        $weightBits = array_filter([$item->karat ? $item->karat.' عيار' : null, $item->weight_g ? $item->weight_g.' جم' : null]);
                    @endphp
                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2.5">
                                @if ($image)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-slate-700">{{ $item->name ?: optional($item->category)->name }}</p>
                                    <p class="font-mono text-[11px] text-slate-400">{{ $item->item_code }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">{{ $modelBits ? implode(' / ', $modelBits) : '—' }}</td>
                        <td class="px-5 py-3.5">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($item->variantValues as $vv)
                                    @if (optional($vv->definition)->name)
                                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600">{{ $vv->definition->name }}: {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}</span>
                                    @endif
                                @empty
                                    <span class="text-xs text-slate-400">—</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">{{ $weightBits ? implode(' / ', $weightBits) : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-10 text-center text-xs text-slate-400">لا توجد قطع مضافة لهذا الجرد بعد.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
