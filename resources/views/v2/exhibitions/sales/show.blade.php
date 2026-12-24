@extends('v2.layouts.gk')
{{-- V2 · فاتورة بيع معرض. $exhibitionSale --}}
@php
    $s = $exhibitionSale; $ex = $s->exhibition; $f = fn ($n) => number_format((float) $n, 2);
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.sales.index', $ex) }}">المبيعات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibition-sales.print', $s) }}" target="_blank">طباعة</a>
@if ($s->status === 'posted')
  <span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibition-returns.create', $s) }}">إنشاء مرتجع</a>
  @if (current_employee_can_route('exhibition-sales.cancel'))<form method="POST" action="{{ route('exhibition-sales.cancel', $s) }}" data-confirm="إلغاء الفاتورة سيرجّع كل القطع لحالتها السابقة. متابعة؟" style="display:inline">@csrf @method('PATCH')<button type="submit" class="ui-btn ui-btn--soft fsa-act lst-b">إلغاء الفاتورة</button></form>@endif
@endif
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--'.($s->status === 'posted' ? 'done' : 'alert').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.($s->status === 'posted' ? 'مُرحّل' : 'ملغى').'</span><span>العميل: <b>'.e($s->partyName()).'</b></span><span class="mono">'.$s->created_at->format('Y/m/d H:i').'</span><span>المعرض: '.e($ex->name).'</span>';
    $tables = [['t' => 'بنود الفاتورة', 'cols' => [['l' => 'كود القطعة'], ['l' => 'القطعة'], ['l' => 'الكمية', 'e' => 1], ['l' => 'سعر الوحدة', 'e' => 1], ['l' => 'الإجمالي', 'e' => 1], ['l' => 'مُرجع', 'e' => 1]],
        'rows' => $s->lines->map(fn ($l) => [e($l->exhibitionProduct->item_code), e($l->exhibitionProduct->name).' <span style="color:#889">'.e($l->exhibitionProduct->category->name ?? '').'</span>', (string) $l->qty, $f($l->unit_price), $f($l->line_total), $l->returnedQty().' / '.$l->qty])->all()]];
    if ($s->returns->isNotEmpty()) {
        $tables[] = ['t' => 'مرتجعات الفاتورة', 'cols' => [['l' => 'رقم المرتجع'], ['l' => 'طريقة الرد'], ['l' => 'التاريخ']], 'rows' => $s->returns->map(fn ($r) => ['<a class="mono" href="'.route('exhibition-returns.show', $r).'">'.e($r->return_no).'</a>', e($r->refundMethodLabel()), $r->created_at->format('Y/m/d H:i')])->all()];
    }
@endphp
@include('v2.partials._doc', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'فاتورة بيع '.$s->sale_no,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['المبيعات', route('exhibitions.sales.index', $ex)], [$s->sale_no]],
    'acts' => $acts, 'info' => $info, 'kpis' => [['عدد القطع', $s->lines->sum('qty')], ['الإجمالي (ر.س)', $f($s->total)], ['أنشأها', $s->createdBy->name ?? '—']], 'tables' => $tables,
])
