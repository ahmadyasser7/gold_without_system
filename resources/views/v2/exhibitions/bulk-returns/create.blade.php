@extends('v2.layouts.gk')
{{-- V2 · مرتجع جملة جديد. $exhibition $suppliers --}}
@include('v2.partials._xf')
@php $ex = $exhibition; @endphp
@section('title', 'مرتجع جملة جديد')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.bulk-returns.index', $ex) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fB" id="okB" disabled class="ui-btn ui-btn--primary fsa-act lst-b">حفظ المرتجع <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['إرجاع فائض جملة', route('exhibitions.bulk-returns.index', $ex)], ['مرتجع جديد']], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if (session('error'))<div class="xf-err">{{ session('error') }}</div>@elseif ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fB" method="POST" action="{{ route('exhibitions.bulk-returns.store', $ex) }}" style="display:contents">@csrf
    <section class="xf-card"><div class="xf-g">
      <div class="xf-f"><label>المورد <b>*</b></label><select name="exhibition_supplier_id" id="sup" required><option value="">اختر موردًا…</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
      <div class="xf-f"><label>تاريخ المرتجع <b>*</b></label><input type="text" class="xd" name="return_date" value="{{ now()->format('Y/m/d') }}" required inputmode="numeric"></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" maxlength="2000"></textarea></div></div></section>
    <section class="xf-card"><h2>قطع المورد المتوفرة <span class="xf-h" id="cnt" style="margin-inline-start:8px">0 مختارة</span></h2>
      <div id="box"><p class="xf-h">اختر موردًا أولًا لعرض قطعه المتوفرة بالمعرض.</p></div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, f = $('#fB');
  @if (session('status')) GkUi.toast(@json(session('status')), 3000); @endif
  function upd() { var n = document.querySelectorAll('#box input[type=checkbox]:checked').length; $('#cnt').textContent = n + ' مختارة'; $('#okB').disabled = n === 0; }
  $('#sup').addEventListener('change', function () {
    var id = this.value; if (!id) { $('#box').innerHTML = '<p class="xf-h">اختر موردًا أولًا لعرض قطعه المتوفرة بالمعرض.</p>'; upd(); return; }
    fetch(@json(route('exhibitions.bulk-returns.available-products', $ex)) + '?exhibition_supplier_id=' + encodeURIComponent(id), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (ps) {
      if (!ps.length) { $('#box').innerHTML = '<p class="xf-h">لا توجد قطع متوفرة لهذا المورد.</p>'; upd(); return; }
      var t = document.createElement('table'); t.className = 'xf-t'; t.innerHTML = '<thead><tr><th style="width:30px"><input type="checkbox" id="all"></th><th>الكود</th><th>القطعة</th><th>العيار</th><th class="e">التكلفة</th></tr></thead>';
      var tb = document.createElement('tbody'); ps.forEach(function (p) { var tr = document.createElement('tr'); tr.innerHTML = '<td><input type="checkbox" name="exhibition_product_ids[]" value="' + p.id + '"></td><td class="mono"></td><td></td><td></td><td class="e mono"></td>'; tr.children[1].textContent = p.item_code; tr.children[2].textContent = p.name; tr.children[3].textContent = p.karat ? p.karat + ' عيار' : ''; tr.children[4].textContent = Number(p.cost_price).toFixed(2); tb.appendChild(tr); });
      t.appendChild(tb); $('#box').innerHTML = ''; $('#box').appendChild(t);
      t.querySelector('#all').addEventListener('change', function () { var c = this.checked; tb.querySelectorAll('input').forEach(function (i) { i.checked = c; }); upd(); }); tb.addEventListener('change', upd); upd(); });
  });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (!$('#okB').disabled) f.requestSubmit(); } else if (e.key === 'Escape') location.href = $('#bBack').href; });
});
</script>
@endpush
