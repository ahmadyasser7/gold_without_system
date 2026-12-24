@extends('v2.layouts.gk')
{{-- V2 · مرتجع بيع معرض (إنشاء). $sale --}}
@include('v2.partials._xf')
@section('title', 'مرتجع لفاتورة '.$sale->sale_no)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibition-sales.show', $sale) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fR" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ المرتجع <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$sale->exhibition->name, route('exhibitions.show', $sale->exhibition)], ['فاتورة '.$sale->sale_no, route('exhibition-sales.show', $sale)], ['مرتجع']], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if (session('error'))<div class="xf-err">{{ session('error') }}</div>@elseif ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fR" method="POST" action="{{ route('exhibition-returns.store', $sale) }}" style="display:contents">@csrf
    <section class="xf-card"><h2>قطع الفاتورة</h2><p class="xf-h">علّم قطعة واحدة على الأقل. المرتجع نهائي بمجرد الحفظ ولا يمكن التراجع عنه.</p>
      <table class="xf-t"><thead><tr><th style="width:30px"></th><th>القطعة</th><th class="e">المتاح للإرجاع</th><th class="e">الكمية</th><th>الوجهة</th></tr></thead><tbody>
      @foreach ($sale->lines as $l)@php $av = $l->qty - $l->returnedQty(); @endphp @if ($av > 0)
        <tr data-r><td><input type="checkbox" class="tg"></td><td><b>{{ $l->exhibitionProduct->name }}</b> <span class="mono" style="color:#889">{{ $l->exhibitionProduct->item_code }}</span></td><td class="e mono">{{ $av }}</td>
          <td class="e"><input type="text" class="xn" style="width:70px;height:24px;border:1px solid #c9d2e0;border-radius:3px;text-align:end" name="lines[{{ $l->id }}][qty]" value="{{ $av }}" data-max="{{ $av }}" disabled><input type="hidden" name="lines[{{ $l->id }}][exhibition_sale_item_id]" value="{{ $l->id }}" disabled></td>
          <td><select name="lines[{{ $l->id }}][return_to]" style="height:24px;border:1px solid #c9d2e0;border-radius:3px;font:inherit" disabled><option value="exhibition_stock">تبقى بالمعرض</option>@if ($l->exhibitionProduct->source_type === 'inventory')<option value="main_inventory">ترجع للمخزون الرئيسي</option>@endif<option value="damaged">تالفة</option><option value="excluded">مُستبعدة نهائيًا</option></select></td></tr>
      @endif @endforeach
      </tbody></table></section>
    <section class="xf-card"><div class="xf-g"><div class="xf-f"><label>طريقة الاسترجاع <b>*</b></label><select name="refund_method" required>@foreach (['cash' => 'نقدي', 'card' => 'شبكة', 'transfer' => 'تحويل', 'mixed' => 'مختلط', 'store_credit' => 'رصيد بالمتجر', 'other' => 'آخر'] as $k => $l)<option value="{{ $k }}" @selected(old('refund_method', 'cash') === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" maxlength="2000">{{ old('notes') }}</textarea></div></div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var f = document.getElementById('fR');
  document.querySelectorAll('[data-r]').forEach(function (r) { r.querySelector('.tg').addEventListener('change', function () { var on = this.checked; r.querySelectorAll('input:not(.tg),select').forEach(function (i) { i.disabled = !on; }); }); });
  f.addEventListener('submit', function (e) { if (!f.querySelector('.tg:checked')) { e.preventDefault(); GkUi.toast('اختر قطعة واحدة على الأقل للإرجاع', 3200); return; } f.querySelectorAll('input[data-max]').forEach(function (i) { if (!i.disabled && (+i.value < 1 || +i.value > +i.dataset.max)) { e.preventDefault(); GkUi.toast('الكمية خارج المتاح', 3200); } }); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape') location.href = document.getElementById('bBack').href; });
});
</script>
@endpush
