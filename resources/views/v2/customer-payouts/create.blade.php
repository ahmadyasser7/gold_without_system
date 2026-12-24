@extends('v2.layouts.gk')
{{-- V2 · سند صرف جديد. $items $party $partyType $breakdowns $cashAccounts --}}
@include('v2.partials._xf')
@php $selectedIds = collect(old('item_ids', request('item_id') ? [request('item_id')] : []))->map(fn ($id) => (int) $id); @endphp
@section('title', 'سند صرف لـ '.$party->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('unpaid-items.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fP" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ وترحيل الدفعة <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'crumbs' => [['القطع مستحقة الدفع', route('unpaid-items.index')], ['سند صرف لـ '.$party->name]], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fP" method="POST" action="{{ route('customer-payouts.store') }}" style="display:contents">@csrf
    <input type="hidden" name="party_type" value="{{ $partyType }}"><input type="hidden" name="party_id" value="{{ $party->id }}">
    <section class="xf-card"><h2>اختيار القطع</h2><p class="xf-h">لن تدخل القطعة في سند آخر بعد إنشاء هذه التسوية. يمكن إكمال المتبقي لاحقًا من تفاصيل السند.</p>
      <table class="xf-t"><thead><tr><th><input type="checkbox" id="sa"></th><th>كود القطعة</th><th>القطعة</th><th>تفصيل المستحق</th><th>إجمالي المستحق</th></tr></thead><tbody>
      @foreach ($items as $item) @php $sh = $breakdowns->get($item->id); @endphp
        <tr><td><input type="checkbox" name="item_ids[]" value="{{ $item->id }}" class="pi" data-due="{{ number_format($sh['total_due'], 2, '.', '') }}" @checked($selectedIds->contains($item->id))></td><td class="mono">{{ $item->item_code }}</td><td>{{ $item->name ?: ($item->category->name ?? '—') }}</td>
          <td>{{ $sh['cost'] > 0 ? 'التكلفة: '.number_format($sh['cost'], 2) : 'التكلفة مسددة مسبقًا' }}@if ($sh['percent'] !== null)<div class="xf-h">نصيب الربح ({{ number_format($sh['percent'], 2) }}%): {{ number_format($sh['share'], 2) }}</div>@endif</td><td>{{ number_format($sh['total_due'], 2) }}</td></tr>
      @endforeach</tbody></table></section>
    <section class="xf-card"><h2>بيانات الدفعة الأولى</h2><div class="xf-g">
      <div class="xf-f"><label>تاريخ الدفعة <b>*</b></label><input type="text" class="xd" name="payout_date" required inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', old('payout_date', now()->format('Y-m-d'))) }}"></div>
      <div class="xf-f"><label>الصندوق <b>*</b></label><select name="cash_account_id" required><option value="">اختر…</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}" @selected(old('cash_account_id') == $ca->id)>{{ $ca->name }}</option>@endforeach</select></div>
      <div class="xf-f"><label>مبلغ الدفعة الحالية (ر.س) <b>*</b></label><input type="text" class="xn" name="payment_amount" id="pa" required inputmode="decimal" placeholder="0.00" value="{{ old('payment_amount') }}"><span class="xf-h">الحد الأعلى إجمالي القطع المحددة.</span></div>
      <div class="xf-f full"><label>ملاحظات الدفعة</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div></div>
      <p class="xf-h" style="margin-top:8px">القطع المحددة: <b id="sc">0</b> · إجمالي المستحق: <b id="st">0.00</b> ر.س</p></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var cs = [].slice.call(document.querySelectorAll('.pi')), sa = document.getElementById('sa'), f = document.getElementById('fP');
  function up() { var s = cs.filter(function (c) { return c.checked; }), t = Math.round(s.reduce(function (a, c) { return a + (parseFloat(c.dataset.due) || 0); }, 0) * 100) / 100;
    document.getElementById('sc').textContent = s.length; document.getElementById('st').textContent = t.toFixed(2); sa.checked = s.length === cs.length && cs.length > 0; sa.indeterminate = s.length > 0 && s.length < cs.length; }
  cs.forEach(function (c) { c.addEventListener('change', up); }); sa.addEventListener('change', function () { cs.forEach(function (c) { c.checked = sa.checked; }); up(); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; });
  up();
});
</script>
@endpush
