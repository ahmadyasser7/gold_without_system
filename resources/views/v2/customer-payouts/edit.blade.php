@extends('v2.layouts.gk')
{{-- V2 · تعديل سند صرف. $customerPayout $cashAccounts --}}
@include('v2.partials._xf')
@php $p = $customerPayout; @endphp
@section('title', 'تعديل سند صرف '.$p->payout_no)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('customer-payouts.show', $p) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fE" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ التعديلات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'crumbs' => [['سندات صرف العملاء', route('customer-payouts.index')], [$p->payout_no, route('customer-payouts.show', $p)], ['تعديل']], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <section class="xf-card"><h2>القطع (ثابتة)</h2><p class="xf-h">القطع والطرف ثابتة — يمكنك تعديل التاريخ والصندوق والملاحظات فقط.</p>
    <table class="xf-t"><thead><tr><th>كود القطعة</th><th>القطعة</th><th>المبلغ المستحق</th></tr></thead><tbody>
    @foreach ($p->lines as $l)<tr><td class="mono">{{ $l->jewelryItem->item_code }}</td><td>{{ $l->jewelryItem->name ?: ($l->jewelryItem->category->name ?? '') }}</td><td>{{ number_format($l->amount, 2) }}</td></tr>@endforeach</tbody>
    <tfoot><tr><td colspan="2"><b>الإجمالي</b></td><td><b>{{ number_format($p->total_amount, 2) }}</b></td></tr></tfoot></table></section>
  <form id="fE" method="POST" action="{{ route('customer-payouts.update', $p) }}" style="display:contents">@csrf @method('PUT')
    <section class="xf-card"><h2>بيانات السند</h2><div class="xf-g">
      <div class="xf-f"><label>تاريخ السند <b>*</b></label><input type="text" class="xd" name="payout_date" required inputmode="numeric" value="{{ str_replace('-', '/', old('payout_date', $p->payout_date->format('Y-m-d'))) }}"></div>
      <div class="xf-f"><label>الصندوق <b>*</b></label><select name="cash_account_id" required>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}" @selected(old('cash_account_id', $p->cash_account_id) == $ca->id)>{{ $ca->name }}</option>@endforeach</select></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes', $p->notes) }}</textarea></div></div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); document.getElementById('fE').requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; });</script>
@endpush
