@php $act = ['manual_update' => 'تعديل يدوي', 'bulk_update' => 'تسعير جماعي', 'undo' => 'تراجع']; @endphp
@if ($canUndo)
<form method="POST" action="{{ route('exhibitions.products.price.undo', [$exhibition, $product]) }}" data-price-undo-form style="display:flex;gap:10px;align-items:center;margin-bottom:8px;font-size:12.5px">@csrf<span>فيه آخر تعديل سعر يمكن التراجع عنه.</span><button type="submit" class="ui-btn ui-btn--soft" style="height:26px">تراجع</button></form>
@endif
@if ($logs->isEmpty())<p style="margin:0;color:#667;font-size:12.5px">لا توجد تعديلات مسجّلة على سعر هذه القطعة.</p>
@else
<table class="xf-t"><thead><tr><th>التاريخ</th><th>النوع</th><th class="e">السعر السابق</th><th class="e">السعر الجديد</th><th>السبب</th><th>الموظف</th></tr></thead><tbody>
@foreach ($logs as $l)<tr><td class="mono">{{ $l->created_at->format('Y/m/d H:i') }}</td><td>{{ $act[$l->action_type] ?? $l->action_type }}</td><td class="e mono">{{ number_format($l->old_price, 2) }}</td><td class="e mono">{{ number_format($l->new_price, 2) }}</td><td>{{ $l->reason ?: '—' }}</td><td>{{ optional($l->employee)->name ?? '—' }}</td></tr>@endforeach
</tbody></table>
@endif
