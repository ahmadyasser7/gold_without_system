@php
    $modelBits = array_filter([$item->model_number, $item->extra_number]);
    $weightBits = array_filter([$item->karat ? $item->karat.' عيار' : null, $item->weight_g ? $item->weight_g.' جم' : null]);
    $image = $item->images->first();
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
    @isset($duplicateCount)
        <td class="px-5 py-3.5">
            @if ($duplicateCount > 1)
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-bold text-red-700">
                    <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                    مكررة {{ $duplicateCount == 2 ? 'مرتين' : $duplicateCount.' مرات' }}
                </span>
            @else
                <span class="text-xs text-slate-400">—</span>
            @endif
        </td>
    @endisset
</tr>
