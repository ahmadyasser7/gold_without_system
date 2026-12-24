@extends('v2.layouts.gk')
{{-- V2 · سند صرف عميل. $customerPayout $cashAccounts --}}
@php
    $p = $customerPayout; $paid = $p->paidAmount(); $rem = $p->remainingAmount(); $comp = $p->completionPercentage(); $s = $p->settlementStatus();
    $stl = ['draft' => ['مسودة', 'wait'], 'unpaid' => ['غير مدفوع', 'neutral'], 'partial' => ['مدفوع جزئيًا', 'wait'], 'paid' => ['مكتمل', 'done'], 'canceled' => ['ملغى', 'alert']]; [$sl, $sc] = $stl[$s];
    $canPay = $p->status === 'posted' && $rem > 0;
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('customer-payouts.index') }}">السندات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($canPay)<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bPay">دفع مبلغ آخر</button>@endif
@if ($p->status === 'draft')
  <form method="POST" action="{{ route('customer-payouts.post', $p) }}" data-confirm="ترحيل كامل مبلغ السند القديم؟" style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">ترحيل</button></form>
  @if (current_employee_can_route('customer-payouts.edit'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('customer-payouts.edit', $p) }}">تعديل</a>@endif
@endif
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('customer-payouts.print', $p) }}">طباعة ملخص السند</a>
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--'.$sc.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($sl).'</span><span>'.e($p->partyName()).'</span><span class="mono">'.$p->payout_date->format('Y/m/d').'</span><span>'.$p->lines->count().' قطعة</span>';
    $lines = $p->lines->map(function ($l) { $i = $l->jewelryItem; return [e($i?->name ?: ($i?->category?->name ?? '—')).' <span class="mono" style="color:#667">'.e($i?->item_code).'</span>',
        'التكلفة: '.number_format($l->cost_amount ?? $l->amount, 2).($l->profit_share_percent !== null ? ' · الربح ('.number_format($l->profit_share_percent, 2).'%)' : ''), number_format($l->amount, 2), number_format($l->paidAmount(), 2), number_format($l->remainingAmount(), 2)]; })->all();
    $pays = $p->payments->where('status', 'posted')->map(fn ($x) => ['<span class="mono">'.e($x->payment_no).'</span>', $x->payment_date->format('Y/m/d'), e($x->cashAccount?->name ?? '—'), number_format($x->amount, 2),
        $x->journalEntry ? '<a href="'.route('accounting.journal-entries.show', $x->journalEntry).'" class="mono">'.e($x->journalEntry->entry_no).'</a>' : '—', e($x->createdBy?->name ?? '—'),
        '<a href="'.route('customer-payouts.payments.print', [$p, $x]).'" target="_blank">طباعة</a>'])->values()->all();
    $dlg = '';
@endphp
@if ($canPay)
@php ob_start(); @endphp
<div id="dlgP" style="position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:none;place-items:center"><form method="POST" action="{{ route('customer-payouts.payments.pay', $p) }}" style="background:#fff;border-radius:6px;width:min(94%,480px);box-shadow:0 12px 40px rgba(0,0,0,.2)">@csrf
  <h3 style="margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px">دفع مبلغ آخر — المتبقي {{ number_format($rem, 2) }} ر.س</h3>
  <div class="xf-g" style="padding:12px 16px;grid-template-columns:1fr 1fr">
    <div class="xf-f"><label>تاريخ الدفعة <b>*</b></label><input type="text" class="xd" name="payment_date" required inputmode="numeric" value="{{ str_replace('-', '/', old('payment_date', now()->format('Y-m-d'))) }}"></div>
    <div class="xf-f"><label>الصندوق <b>*</b></label><select name="cash_account_id" required><option value="">اختر…</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}" @selected(old('cash_account_id') == $ca->id)>{{ $ca->name }}</option>@endforeach</select></div>
    <div class="xf-f"><label>مبلغ الدفعة <b>*</b></label><input type="text" class="xn" name="amount" required inputmode="decimal" value="{{ old('amount') }}" placeholder="0.00"></div>
    <div class="xf-f"><label>ملاحظات</label><input type="text" name="notes" value="{{ old('notes') }}"></div></div>
  <div style="display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)"><button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ وترحيل الدفعة</button><button type="button" class="ui-btn ui-btn--plain fsa-act lst-b" id="pX">إلغاء</button></div></form></div>
<script>document.addEventListener('DOMContentLoaded',function(){var D=document.getElementById('dlgP'),B=document.getElementById('bPay');function o(){D.style.display='grid'}function c(){D.style.display='none'}B.addEventListener('click',o);document.getElementById('pX').addEventListener('click',c);D.addEventListener('click',function(e){if(e.target===D)c()});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&D.style.display!=='none'){e.stopImmediatePropagation();c()}},true);@if (request()->boolean('pay') || session('open_payment_modal') || $errors->any()) o(); @endif});</script>
@php $dlg = ob_get_clean(); @endphp
@endif
@include('v2.partials._xf')
@include('v2.partials._doc', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'title' => 'سند صرف '.$p->payout_no,
    'crumbs' => [['سندات صرف العملاء', route('customer-payouts.index')], [$p->payout_no]], 'acts' => $acts, 'info' => $info, 'extra' => $dlg,
    'kpis' => [['إجمالي المستحق (ر.س)', number_format($p->total_amount, 2)], ['إجمالي المدفوع', number_format($paid, 2)], ['المتبقي', number_format($rem, 2)], ['نسبة الاستكمال', number_format($comp, 0).'%']],
    'tables' => [['t' => 'تفاصيل مستحقات القطع', 'cols' => [['l' => 'القطعة'], ['l' => 'التكلفة / نصيب الربح'], ['l' => 'المستحق', 'e' => 1], ['l' => 'المدفوع', 'e' => 1], ['l' => 'المتبقي', 'e' => 1]], 'rows' => $lines],
        ['t' => 'سجل الدفعات', 'cols' => [['l' => 'رقم الدفعة'], ['l' => 'التاريخ'], ['l' => 'الصندوق'], ['l' => 'المبلغ', 'e' => 1], ['l' => 'القيد'], ['l' => 'أنشأها'], ['l' => '']], 'rows' => $pays, 'empty' => 'لا توجد دفعات مرحلة بعد.']]])
