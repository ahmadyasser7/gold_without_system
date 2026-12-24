@extends('v2.layouts.gk')
{{-- V2 · مرتجع شراء. $purchaseReturn $canEditPosted --}}
@php
    $r = $purchaseReturn; $inv = $r->purchaseInvoice; $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']]; [$sl, $st] = $stl[$r->status];
    $wCost = function ($l) { $o = $l->purchaseInvoiceLine; return $o && (float) $o->weight_g > 0 ? round((float) $o->cost * ((float) $l->weight_g_returned / (float) $o->weight_g), 2) : 0.0; };
    $totalCost = $r->lines->sum(fn ($l) => $l->line_type === 'weight_pool' ? $wCost($l) : (float) $l->jewelryItem->cost);
    $invLink = fn ($pi) => $pi ? '<a href="'.route('purchase-invoices.show', $pi).'">'.e($pi->invoice_no).'</a>' : '—';
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('purchase-returns.index') }}">المرتجعات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($r->status === 'draft')
  <form method="POST" action="{{ route('purchase-returns.post', $r) }}" data-confirm="ترحيل المرتجع سيرحّل القيد المحاسبي. متابعة؟" style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">ترحيل المرتجع</button></form>
  @if (\App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, 'draft') && current_employee_can_route('purchase-returns.edit'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('purchase-returns.edit', $r) }}">تعديل</a>@endif
  @if (current_employee_can_route('purchase-returns.cancel'))<form method="POST" action="{{ route('purchase-returns.cancel', $r) }}" data-confirm="إلغاء هذا المرتجع؟" style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">إلغاء</button></form>@endif
@elseif ($canEditPosted ?? false)
  @if (current_employee_can_route('purchase-returns.edit'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('purchase-returns.edit', $r) }}">تعديل المرتجع المرحّل</a>@endif
@endif
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('purchase-returns.print', $r) }}">طباعة</a>
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--'.$st.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($sl).'</span><span>'.e($inv->partyName()).'</span>'.($inv->walk_in_phone ? '<span class="mono" dir="ltr">'.e($inv->walk_in_phone).'</span>' : '').'<span class="mono">'.$r->return_date->format('Y/m/d').'</span><span>فاتورة '.$invLink($inv).'</span>'.($r->notes ? '<span>'.e(\Illuminate\Support\Str::limit($r->notes, 80)).'</span>' : '');
    $rows = $r->lines->map(function ($l) use ($wCost, $invLink) {
        if ($l->line_type === 'weight_pool') { $o = $l->purchaseInvoiceLine;
            return ['ذهب بالوزن', e(($o?->category?->name ?? '—').($o?->category?->karat ? ' (عيار '.$o->category->karat.')' : '')).' — '.number_format((float) $l->weight_g_returned, 3).' جم', $invLink($o?->purchaseInvoice), number_format($wCost($l), 2), e($l->reason ?: '—'), '—']; }
        $i = $l->jewelryItem;
        return ['<a href="'.route('items.show', $i).'" class="mono">'.e($i->item_code).'</a>', e(($i->name ?: $i->category->name).' · '.$i->category->name), $invLink($l->purchaseInvoiceLine?->purchaseInvoice), number_format($i->cost, 2), e($l->reason ?: '—'), e($i->statusLabel())]; })->all();
    $tables = [['t' => 'القطع المرتجعة ('.$r->lines->count().')', 'cols' => [['l' => 'كود القطعة'], ['l' => 'القطعة'], ['l' => 'الفاتورة'], ['l' => 'التكلفة', 'e' => 1], ['l' => 'السبب'], ['l' => 'حالة القطعة']], 'rows' => $rows]];
    if ($r->journalEntry) { $tables[] = ['t' => 'القيد المحاسبي '.$r->journalEntry->entry_no, 'cols' => [['l' => 'الحساب'], ['l' => 'مدين', 'e' => 1], ['l' => 'دائن', 'e' => 1]],
        'rows' => $r->journalEntry->lines->map(fn ($jl) => [e($jl->account->code.' — '.$jl->account->name_ar), $jl->debit > 0 ? number_format($jl->debit, 2) : '—', $jl->credit > 0 ? number_format($jl->credit, 2) : '—'])->all()]; }
@endphp
@include('v2.partials._doc', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'title' => 'مرتجع شراء '.$r->return_no,
    'crumbs' => [['مرتجعات الشراء', route('purchase-returns.index')], [$r->return_no]], 'acts' => $acts, 'info' => $info,
    'kpis' => [['عدد القطع', (string) $r->lines->count()], ['إجمالي التكلفة المرتجعة (ر.س)', number_format($totalCost, 2)], ['تاريخ الترحيل', $r->posted_at?->format('Y/m/d h:i A') ?? '—']], 'tables' => $tables])
