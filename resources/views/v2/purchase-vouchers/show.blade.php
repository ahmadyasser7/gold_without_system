@extends('v2.layouts.gk')
{{-- V2 · سند شراء. $voucher $setting $warehouses $suggestedWarehouseId $shareUrl $canCreateInvoice --}}
@php
    $v = $voucher; $money = fn ($x) => number_format((float) $x, 2).' '.($setting->currency ?: 'ر.س');
    $canInv = $v->canCreatePurchaseInvoice() && $canCreateInvoice;
    $locked = $v->isLocked();
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('purchase-vouchers.index') }}">السندات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" rel="noopener" href="{{ route('purchase-vouchers.print', $v) }}">طباعة</a>
@unless ($locked)
  @if (current_employee_can_route('purchase-vouchers.edit'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('purchase-vouchers.edit', $v) }}">تعديل</a>@endif
  <form method="POST" action="{{ route('purchase-vouchers.lock', $v) }}" data-confirm="بعد القفل لا يمكن تعديل السند أو حذفه نهائيًا. متابعة؟" style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">قفل السند</button></form>
  <form method="POST" action="{{ route('purchase-vouchers.destroy', $v) }}" data-confirm="حذف سند الشراء {{ $v->voucher_no }}؟ سيتوقف رابط المشاركة أيضًا." style="display:inline">@csrf @method('DELETE')<button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">حذف</button></form>
@endunless
@if ($canInv)<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bInv">{{ $v->purchaseInvoice ? 'إنشاء فاتورة شراء جديدة' : 'إنشاء فاتورة شراء' }}</button>@endif
@php
    $acts = ob_get_clean();
    $info = ($locked ? '<span class="ui-chip ui-chip--neutral"><span class="ui-chip__dot" aria-hidden="true"></span>مقفل</span>' : '<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مفتوح</span>')
        .'<span>'.e($v->partyName() ?: '—').'</span><span class="mono">'.$v->voucher_date->format('Y/m/d').'</span>'
        .($v->createdBy ? '<span>'.e($v->createdBy->name).'</span>' : '')
        .($locked ? '<span>قُفل '.$v->locked_at->format('Y/m/d H:i').($v->lockedBy ? ' — '.e($v->lockedBy->name) : '').'</span>' : '')
        .($v->purchaseInvoice ? '<span>فاتورة: <a href="'.route('purchase-invoices.show', $v->purchaseInvoice).'" class="mono">'.e($v->purchaseInvoice->invoice_no).'</a> ('.e(['draft' => 'مسودة', 'posted' => 'مُرحّلة', 'canceled' => 'ملغاة'][$v->purchaseInvoice->status] ?? $v->purchaseInvoice->status).')</span>' : '');
    $rows = $v->items->map(function ($i, $n) use ($money, $v) {
        $specs = array_filter(['العيار' => $i->karat, 'النقاء' => $i->purity, 'اللون' => $i->color, 'الوزن' => $i->weight_g !== null ? rtrim(rtrim(number_format((float) $i->weight_g, 3), '0'), '.').' جم' : null, 'الحالة' => $i->condition === 'used' ? 'مستعمل' : 'جديد'], fn ($x) => $x !== null && $x !== '');
        foreach ($i->variantValues as $vv) { if ($vv->definition) { $specs[$vv->definition->name] = $vv->value; } }
        $sp = collect($specs)->map(fn ($val, $k) => e($k).': '.e($val))->implode(' · ');
        $imgs = $i->images->map(fn ($img) => '<a href="'.route('purchase-vouchers.image', [$v, $img]).'" target="_blank" rel="noopener"><img src="'.route('purchase-vouchers.image', [$v, $img]).'" style="width:34px;height:34px;object-fit:cover;border-radius:3px;border:1px solid #d5dbe6;margin-inline-end:3px" loading="lazy" alt=""></a>')->implode('');
        return [(string) ($n + 1), e($i->displayName()).($i->description ? '<div style="color:#667;font-size:12px">'.e($i->description).'</div>' : ''), $sp ?: '—', $money($i->cost), $money($i->sell_price), $i->card_price !== null ? $money($i->card_price) : '—', $imgs ?: '—']; })->all();
    $showId = true;
    $idImgs = $v->idImages->map(fn ($img) => '<a href="'.route('purchase-vouchers.image', [$v, $img]).'" target="_blank" rel="noopener"><img src="'.route('purchase-vouchers.image', [$v, $img]).'" style="height:90px;border-radius:4px;border:1px solid #d5dbe6;margin-inline-end:6px" loading="lazy" alt=""></a>')->implode('');
    $party = '<div class="ex-links" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px 18px;font-size:13px;margin-bottom:8px">'
        .'<span>نوع العميل: <b>'.($v->isCash() ? 'عميل نقدي' : 'عميل مسجل').'</b></span><span>الجوال: <b class="mono" dir="ltr">'.e($v->partyPhone() ?: '—').'</b></span>'
        .'<span>رقم الهوية: <b class="mono" dir="ltr">'.e($v->customer_id_number ?: '—').'</b></span><span>الجنسية: <b>'.e($v->nationality?->country_name_ar ?: '—').'</b></span>'
        .'<span>تاريخ الميلاد: <b class="mono" dir="ltr">'.e($v->customer_birth_date?->format('Y/m/d') ?: '—').'</b></span></div>'
        .($idImgs ? '<div style="margin:6px 0">صورة الهوية: '.$idImgs.'</div>' : '<div class="xf-h">لا توجد صور هوية.</div>')
        .($v->notes ? '<div style="margin-top:6px"><b>ملاحظات:</b> '.e($v->notes).'</div>' : '');
    $share = view('v2.purchase-vouchers._share', ['voucher' => $v, 'shareUrl' => $shareUrl, 'canInv' => $canInv, 'warehouses' => $warehouses ?? [], 'suggested' => $suggestedWarehouseId ?? null])->render();
@endphp
@include('v2.partials._doc', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'title' => 'سند شراء '.$v->voucher_no,
    'crumbs' => [['سندات الشراء', route('purchase-vouchers.index')], [$v->voucher_no]], 'acts' => $acts, 'info' => $info,
    'kpis' => [['عدد القطع', (string) $v->items->count()], ['إجمالي المبلغ المدفوع للعميل', $money($v->items->sum('cost'))]],
    'tables' => [['t' => 'القطع', 'cols' => [['l' => '#'], ['l' => 'القطعة'], ['l' => 'المواصفات'], ['l' => 'التكلفة', 'e' => 1], ['l' => 'سعر البيع', 'e' => 1], ['l' => 'سعر الكرت', 'e' => 1], ['l' => 'الصور']], 'rows' => $rows]],
    'extra' => '<div class="xf-page" style="padding-top:0"><section class="xf-card"><h2>بيانات العميل</h2>'.$party.'</section>'.$share.'</div>'])
