@php
    $modelBits = array_filter([$item->model_number, $item->extra_number]);
    $weightBits = array_filter([$item->karat ? $item->karat.' عيار' : null, $item->weight_g ? $item->weight_g.' جم' : null]);
    $image = $item->images->first();
@endphp
<tr>
  <td class="w">@if ($image)<img class="stc-th" src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="">@endif<b>{{ $item->name ?: optional($item->category)->name }}</b> <span class="wh-code">{{ $item->item_code }}</span></td>
  <td>{{ $modelBits ? implode(' / ', $modelBits) : '—' }}</td>
  <td>@forelse ($item->variantValues as $vv)@if (optional($vv->definition)->name)<span class="stc-chip">{{ $vv->definition->name }}: {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}</span>@endif @empty — @endforelse</td>
  <td>{{ $weightBits ? implode(' / ', $weightBits) : '—' }}</td>
  @isset($duplicateCount)<td>@if ($duplicateCount > 1)<span class="wh-chip" style="background:#fde8e8;color:#b42318">مكررة {{ $duplicateCount == 2 ? 'مرتين' : $duplicateCount.' مرات' }}</span>@else — @endif</td>@endisset
</tr>
