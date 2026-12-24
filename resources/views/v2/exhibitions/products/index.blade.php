@extends('v2.layouts.gk')
{{-- V2 · قطع المعرض. المتغيرات: $exhibition $products $sourceType $status $search $summary --}}
@php
    $ex = $exhibition; $open = $ex->status !== 'closed';
    $stc = ['available' => 'done', 'reserved' => 'wait', 'sold_out' => 'wait', 'returned' => 'wait', 'damaged' => 'alert', 'lost' => 'alert', 'archived' => 'wait'];
@endphp
@include('v2.accounting.reports._lcss')
@include('v2.partials._xf')
@section('title', 'قطع معرض '.$ex->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.vouchers.index', $ex) }}">السندات</a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $ex) }}">المعرض <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($open)<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" href="{{ route('exhibitions.show', $ex) }}#products"><i data-ic="plus" data-s="18" data-w="2"></i>سند جديد</a>@endif
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['القطع']], 'count' => $summary['total'], 'countLabel' => 'قطعة', 'note' => $summary['available'].' متوفرة · '.$summary['sold_out'].' نفدت', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-body"><section class="lst-card" aria-label="القطع">
    <form method="GET" class="lst-flt" style="display:flex;gap:8px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--c-line);font-size:12.5px;flex-wrap:wrap">
      <input type="search" name="search" value="{{ $search }}" placeholder="الكود أو الاسم…" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 8px;width:200px">
      <select name="source_type" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"><option value="all">كل المصادر</option><option value="inventory" @selected($sourceType === 'inventory')>من المخزون</option><option value="external" @selected($sourceType === 'external')>خارجية</option></select>
      <select name="status" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit"><option value="all">كل الحالات</option>@foreach (\App\Models\ExhibitionProduct::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</select>
      <button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">تطبيق</button>
    </form>
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if ($products->count())
      <table class="ui-table lst-grid" id="grid"><thead><tr><th>الكود</th><th class="lst-grow">القطعة</th><th>المصدر</th><th>السند</th><th class="is-end">سعر المعرض</th><th class="is-end">المتبقي / الكمية</th><th>الحالة</th><th></th></tr></thead><tbody id="tb">
        @foreach ($products as $p)
        <tr class="lst-row"><td class="mono">{{ $p->item_code }}</td><td class="lst-grow"><b>{{ $p->name }}</b> <span class="lst-dim">{{ $p->category->name ?? '' }}{{ $p->karat ? ' · '.$p->karat.' عيار' : '' }}</span></td>
          <td>{{ $p->source_type === 'inventory' ? 'من المخزون' : ($p->exhibitionSupplier->name ?? 'خارجية') }}</td>
          <td>@if ($p->transferVoucher)<a class="mono" href="{{ route('exhibitions.vouchers.show', [$ex, $p->transferVoucher]) }}">{{ $p->transferVoucher->voucher_no }}</a>@else—@endif @foreach ($p->voucherItems->filter(fn ($i) => $i->voucher && $i->voucher->voucher_type !== 'transfer') as $it) <a class="mono" href="{{ route('exhibitions.vouchers.show', [$ex, $it->voucher]) }}">{{ $it->voucher->voucher_no }}</a>@endforeach</td>
          <td class="is-end mono">{{ number_format($p->exhibition_price, 2) }}</td><td class="is-end mono">{{ $p->remaining_quantity }} / {{ $p->quantity }}</td>
          <td><span class="ui-chip ui-chip--{{ $stc[$p->status] ?? 'wait' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $p->statusLabel() }}</span></td>
          <td style="white-space:nowrap">
            @if ($open && $p->status !== 'archived')<button type="button" class="ui-btn ui-btn--plain" data-price data-url="{{ route('exhibitions.products.price.update', [$ex, $p]) }}" data-code="{{ $p->item_code }}" data-name="{{ $p->name }}" data-cur="{{ $p->exhibition_price }}" style="height:22px">السعر</button>@endif
            <button type="button" class="ui-btn ui-btn--plain" data-log data-url="{{ route('exhibitions.products.price.logs', [$ex, $p]) }}" style="height:22px">السجل</button>
            <a class="ui-btn ui-btn--plain" href="{{ route('exhibitions.products.edit-stones', [$ex, $p]) }}" style="height:22px">الأحجار</a>
            @if ($p->status === 'available' && $p->sold_quantity === 0 && $p->returned_quantity === 0)<form method="POST" action="{{ route('exhibitions.products.pull-back', [$ex, $p]) }}" data-confirm="سحب هذه القطعة من المعرض؟" style="display:inline">@csrf @method('PATCH')<button type="submit" class="ui-btn ui-btn--plain" style="height:22px">سحب</button></form>@endif
          </td></tr>
        @endforeach</tbody></table>
      @else<div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد قطع</b><br>انقل قطعًا بسند جديد من صفحة المعرض.</p></div></div>@endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info">{{ $products->total() }} قطعة</span><span class="lst-foot__sp"></span>@if ($products->hasPages())<span>{{ $products->links() }}</span>@endif</div>
  </section></div>
</div>
<div class="vd" id="dlgP" hidden><form method="POST" id="fP">@csrf<h3>تعديل سعر القطعة <span class="mono" id="pC"></span></h3>
  <div class="b xf-g"><div class="xf-f full"><label id="pN"></label></div>
    <div class="xf-f"><label>السعر الجديد <b>*</b></label><input type="text" class="xn" name="new_price" id="pNew" required inputmode="decimal"></div>
    <div class="xf-f"><label>القيمة المُصرّح بها</label><select name="declared_value_mode" id="pMode"><option value="keep">تبقى كما هي</option><option value="match_price">= السعر الجديد</option><option value="percent_of_price">نسبة % من السعر</option></select></div>
    <div class="xf-f" id="pPct" hidden><label>النسبة %</label><input type="text" class="xn" name="declared_value_percent" inputmode="decimal"></div>
    <div class="xf-f full"><label>سبب التعديل</label><textarea name="reason" maxlength="255"></textarea></div></div>
  <div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ السعر</button><button class="ui-btn ui-btn--plain" type="button" data-x>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
<div class="vd" id="dlgL" hidden><form onsubmit="return false" style="width:min(94%,720px)"><h3>سجل تعديلات السعر</h3><div class="b" id="lBody">…</div><div class="a"><button class="ui-btn ui-btn--plain" type="button" data-x>إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> رجوع للمعرض</span>@endsection
@push('head')<style>.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,520px);max-height:92vh;display:flex;flex-direction:column;box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .vd .b{padding:12px 16px;overflow:auto}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}</style>@endpush
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3800); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  $$('[data-x]').forEach(function (b) { b.addEventListener('click', function () { b.closest('.vd').hidden = true; }); });
  $$('[data-price]').forEach(function (b) { b.addEventListener('click', function () { $('#fP').action = b.dataset.url; $('#pC').textContent = b.dataset.code; $('#pN').textContent = b.dataset.name + ' — السعر الحالي ' + b.dataset.cur; $('#pNew').value = b.dataset.cur; $('#dlgP').hidden = false; $('#pNew').select(); }); });
  $('#pMode').addEventListener('change', function () { $('#pPct').hidden = this.value !== 'percent_of_price'; });
  $$('[data-log]').forEach(function (b) { b.addEventListener('click', function () { $('#lBody').textContent = '…'; $('#dlgL').hidden = false; fetch(b.dataset.url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (h) { $('#lBody').innerHTML = h; var f = $('#lBody [data-price-undo-form]'); if (f) f.addEventListener('submit', function (e) { if (!confirm('التراجع عن آخر تعديل سعر؟')) e.preventDefault(); }); }); }); });
  $$('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { var o = $$('.vd').filter(function (d) { return !d.hidden; }); if (o.length) { o.forEach(function (d) { d.hidden = true; }); return; } location.href = $('#bBack').href; } });
});
</script>
@endpush
