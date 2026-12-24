@extends('v2.layouts.gk')
{{-- V2 · سند جرد/مرتجع معرض. $exhibition $mode $source $products $suppliers? $supplierId? $countedBefore $nextNumber --}}
@include('v2.partials._xf')
@php
    $isStocktake = $mode === 'stocktake'; $isExternal = $source === 'external'; $needsSupplier = ! $isStocktake && $isExternal;
    $pageTitle = $isStocktake ? ($isExternal ? 'سند جرد بعد المعرض — قطع خارجية' : 'سند جرد بعد المعرض — مخزون') : ($isExternal ? 'سند مرتجع للمورد' : 'سند مرتجع للمخزون');
    $sectionTitle = $isStocktake ? 'القطع المتبقية بالمعرض' : ($isExternal ? 'قطع المورد الموجودة بالمعرض' : 'القطع المراد إرجاعها للمخزون');
    $sectionHint = $isStocktake ? 'تظهر القطع الموجودة بالمعرض وغير المجرودة سابقًا. الجرد لا يحرّك القطع — تبقى داخل المعرض.' : ($isExternal ? 'تظهر قطع المورد المختار الموجودة بالمعرض من كل سنداته.' : 'تظهر قطع المخزون الموجودة بالمعرض وغير المباعة فقط.');
    $submitLabel = $isStocktake ? 'حفظ سند الجرد' : 'حفظ سند المرتجع';
    $formRoute = $isStocktake ? route('exhibitions.vouchers.stocktake.store', $exhibition) : route('exhibitions.vouchers.return.store', $exhibition);
@endphp
@section('title', $pageTitle.' — '.$exhibition->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.vouchers.index', $exhibition) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fV" class="ui-btn ui-btn--primary fsa-act lst-b">{{ $submitLabel }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['السندات', route('exhibitions.vouchers.index', $exhibition)], [$pageTitle]], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if (session('error') || $errors->any())<div class="xf-err">{{ session('error') ?: $errors->first() }}</div>@endif
  @if ($needsSupplier)
    <form method="GET" action="{{ route('exhibitions.vouchers.return.create', $exhibition) }}" class="xf-card"><input type="hidden" name="source" value="external">
      <div class="xf-f"><label>المورد الذي ستُرجَع له القطع</label><select name="supplier" onchange="this.form.submit()"><option value="">— اختر المورد —</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected($supplierId === $s->id)>{{ $s->name }} ({{ $s->present_count }} قطعة بالمعرض)</option>@endforeach</select></div></form>
  @endif
  @if ($isStocktake && $countedBefore > 0)<p class="xf-h">{{ $countedBefore }} قطعة جُردت سابقًا بسندات جرد أخرى ولا تظهر هنا.</p>@endif
  <form id="fV" method="POST" action="{{ $formRoute }}" style="display:contents">@csrf
    <input type="hidden" name="source_kind" value="{{ $source }}">
    @if ($needsSupplier && $supplierId)<input type="hidden" name="exhibition_supplier_id" value="{{ $supplierId }}">@endif
    <section class="xf-card"><h2>بيانات السند</h2><div class="xf-g">
      <div class="xf-f"><label>رقم السند</label><input type="text" value="{{ $nextNumber }}" disabled></div>
      <div class="xf-f"><label>التاريخ <b>*</b></label><input type="text" class="xd" name="voucher_date" required inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', old('voucher_date', now()->toDateString())) }}"></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div></div></section>
    <section class="xf-card"><h2>{{ $sectionTitle }}</h2><p class="xf-h">{{ $sectionHint }}</p>
      <div style="display:flex;gap:10px;align-items:center;margin:6px 0"><input type="search" id="rs" placeholder="بحث بالكود أو الاسم..." style="height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 8px;min-width:240px">
        <span class="xf-h" id="sum">0 قطعة · 0.000 جم · تكلفة 0.00 · سعر المعرض 0.00</span></div>
      <table class="xf-t"><thead><tr><th><input type="checkbox" id="sa"></th><th>الكود</th><th>الاسم</th><th>العيار</th><th>الوزن</th><th>التكلفة</th><th>سعر المعرض</th>@if ($isExternal)<th>سند النقل</th><th>أصل القطعة</th>@endif</tr></thead><tbody>
      @forelse ($products as $p)
        <tr data-row data-s="{{ mb_strtolower($p->item_code.' '.$p->name) }}"><td><input type="checkbox" class="rc" name="product_ids[]" value="{{ $p->id }}" data-w="{{ (float) $p->weight_g }}" data-c="{{ (float) $p->cost_price }}" data-p="{{ (float) $p->exhibition_price }}" @checked(in_array($p->id, old('product_ids', [])))></td>
          <td class="mono">{{ $p->item_code }}</td><td>{{ $p->name }}</td><td>{{ $p->karat ?: '—' }}</td><td>{{ number_format((float) $p->weight_g, 3) }}</td><td>{{ number_format((float) $p->cost_price, 2) }}</td><td>{{ number_format((float) $p->exhibition_price, 2) }}</td>
          @if ($isExternal)<td>{{ $p->transferVoucher?->voucher_no ?? '—' }}</td><td>{{ $p->origin === 'saudi' ? 'من السعودية' : 'استُلمت بالمعرض' }}</td>@endif</tr>
      @empty
        <tr><td colspan="{{ $isExternal ? 9 : 7 }}" class="xf-h">{{ $needsSupplier && ! $supplierId ? 'اختر المورد أولًا لتظهر قطعه الموجودة بالمعرض.' : 'لا توجد قطع موجودة بالمعرض لهذا السند.' }}</td></tr>
      @endforelse</tbody></table></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var cs = [].slice.call(document.querySelectorAll('.rc')), f = document.getElementById('fV');
  function rc() { var c = 0, w = 0, k = 0, p = 0; cs.forEach(function (e) { if (e.checked) { c++; w += +e.dataset.w || 0; k += +e.dataset.c || 0; p += +e.dataset.p || 0; } }); document.getElementById('sum').textContent = c + ' قطعة · ' + w.toFixed(3) + ' جم · تكلفة ' + k.toFixed(2) + ' · سعر المعرض ' + p.toFixed(2); }
  cs.forEach(function (e) { e.addEventListener('change', rc); });
  document.getElementById('sa').addEventListener('change', function () { var v = this.checked; cs.forEach(function (e) { if (!e.closest('tr').hidden) e.checked = v; }); rc(); });
  document.getElementById('rs').addEventListener('input', function () { var q = this.value.trim().toLowerCase(); document.querySelectorAll('[data-row]').forEach(function (tr) { tr.hidden = q !== '' && tr.dataset.s.indexOf(q) === -1; }); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; });
  rc();
});
</script>
@endpush
