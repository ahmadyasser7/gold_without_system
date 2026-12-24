@extends('v2.layouts.gk')
{{-- V2 · تسعير جماعي لقطع المعرض. $exhibition $products $categories $categoryId $sourceType --}}
@include('v2.partials._xf')
@section('title', 'تسعير جماعي — '.$exhibition->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $exhibition) }}#products">المعرض <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="pricingForm" class="ui-btn ui-btn--primary fsa-act lst-b">تطبيق التسعير <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['تسعير جماعي']], 'count' => $products->count(), 'countLabel' => 'قطعة', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  <form method="GET" action="{{ route('exhibitions.pricing.index', $exhibition) }}" class="xf-card" style="display:flex;gap:8px;align-items:center;padding:8px 14px">
    <select name="category_id" onchange="this.form.submit()" style="height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"><option value="">كل التصنيفات</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) $categoryId === (string) $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="source_type" onchange="this.form.submit()" style="height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"><option value="all">كل المصادر</option><option value="inventory" @selected($sourceType === 'inventory')>من المخزون</option><option value="external" @selected($sourceType === 'external')>خارجية</option></select>
  </form>
  <form method="POST" action="{{ route('exhibitions.pricing.update', $exhibition) }}" id="pricingForm" style="display:contents">@csrf
    <section class="xf-card"><table class="xf-t"><thead><tr><th style="width:30px"><input type="checkbox" id="all"></th><th>القطعة</th><th>التصنيف</th><th class="e">التكلفة</th><th class="e">السعر الحالي</th><th class="e">القيمة المُصرّح بها</th></tr></thead><tbody>
      @forelse ($products as $p)<tr><td><input type="checkbox" class="pc" name="product_ids[]" value="{{ $p->id }}"></td><td><span class="mono">{{ $p->item_code }}</span> {{ $p->name }}</td><td>{{ $p->category->name ?? '—' }}</td><td class="e mono">{{ number_format($p->cost_price, 2) }}</td><td class="e mono">{{ number_format($p->exhibition_price, 2) }}</td><td class="e mono">{{ number_format($p->declared_value, 2) }}</td></tr>@empty<tr><td colspan="6" style="text-align:center;color:#667;padding:12px">لا توجد قطع مطابقة.</td></tr>@endforelse
    </tbody></table></section>
    <section class="xf-card"><h2>تطبيق تسعير جماعي على القطع المحددة <span id="cnt" class="xf-h" style="margin-inline-start:8px">0 قطعة محددة</span></h2>
      <div class="xf-g">
        <div class="xf-f"><label>طريقة التسعير</label><select name="price_mode"><option value="set_price">سعر ثابت</option><option value="cost_multiplier">مضاعف التكلفة (×)</option><option value="profit_percent">نسبة ربح فوق التكلفة (%)</option><option value="discount_percent">خصم من السعر الحالي (%)</option></select></div>
        <div class="xf-f"><label>القيمة <b>*</b></label><input type="text" class="xn" name="price_value" required inputmode="decimal"></div>
        <div class="xf-f"><label>القيمة المُصرّح بها</label><select name="declared_value_mode" id="dm"><option value="keep">تبقى كما هي</option><option value="match_price">= السعر الجديد</option><option value="percent_of_price">نسبة % من السعر الجديد</option></select></div>
        <div class="xf-f" id="dp" hidden><label>النسبة %</label><input type="text" class="xn" name="declared_value_percent" inputmode="decimal"></div>
      </div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+Enter</kbd> تطبيق</span><span><kbd dir="ltr">Esc</kbd> المعرض</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3800); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  var pc = [].slice.call(document.querySelectorAll('.pc')), all = document.getElementById('all'), f = document.getElementById('pricingForm');
  function upd() { document.getElementById('cnt').textContent = pc.filter(function (c) { return c.checked; }).length + ' قطعة محددة'; }
  all.addEventListener('change', function () { pc.forEach(function (c) { c.checked = all.checked; }); upd(); }); pc.forEach(function (c) { c.addEventListener('change', upd); });
  document.getElementById('dm').addEventListener('change', function () { document.getElementById('dp').hidden = this.value !== 'percent_of_price'; });
  f.addEventListener('submit', function (e) { if (!pc.some(function (c) { return c.checked; })) { e.preventDefault(); GkUi.toast('حدّد قطعة واحدة على الأقل', 3000); return; } if (!confirm('تطبيق التسعير الجديد على القطع المحددة؟')) e.preventDefault(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape') location.href = document.getElementById('bBack').href; });
});
</script>
@endpush
