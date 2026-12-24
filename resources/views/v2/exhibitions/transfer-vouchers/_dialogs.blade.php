{{-- حوارات اختيار نوع السند (جديد/مرتجع). $exhibition --}}
<style>.gk-root .ex-links{display:grid;gap:8px}.gk-root .ex-l{display:block;border:1px solid var(--c-line);border-radius:4px;padding:8px 12px;background:#fff;color:inherit;text-decoration:none;font-size:13px;text-align:start;cursor:pointer;font-family:inherit}.gk-root .ex-l:hover{border-color:#8fb3d9;background:#f6faff}.gk-root .ex-l b{display:block}.gk-root .ex-l small{color:#667;font-size:12px}.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}.gk-root .vd[hidden]{display:none}.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,560px);max-height:92vh;display:flex;flex-direction:column;box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .vd .b{padding:12px 16px;overflow:auto}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}</style>
<div class="vd" id="dlgV" hidden><form onsubmit="return false"><h3>سند جديد</h3><div class="b ex-links" style="grid-template-columns:1fr 1fr">
  <div><p class="xf-h"><b>قبل المعرض</b> — نقل القطع للمعرض</p><a class="ex-l" href="{{ route('exhibitions.vouchers.transfer.create', [$exhibition, 'source' => 'inventory']) }}"><b>من المخزون</b><small>قطع المخزون الرئيسي</small></a><a class="ex-l" style="margin-top:6px" href="{{ route('exhibitions.vouchers.transfer.create', [$exhibition, 'source' => 'external']) }}"><b>قطع خارجية</b><small>يدوي أو Excel</small></a></div>
  <div><p class="xf-h"><b>بعد المعرض</b> — جرد المتبقي</p><a class="ex-l" href="{{ route('exhibitions.vouchers.stocktake.create', [$exhibition, 'source' => 'inventory']) }}"><b>من المخزون</b><small>الموجودة بالمعرض</small></a><a class="ex-l" style="margin-top:6px" href="{{ route('exhibitions.vouchers.stocktake.create', [$exhibition, 'source' => 'external']) }}"><b>قطع خارجية</b><small>الموجودة بالمعرض</small></a></div>
</div><div class="a"><button class="ui-btn ui-btn--plain" type="button" data-x>إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
<div class="vd" id="dlgR" hidden><form onsubmit="return false"><h3>سند مرتجع جديد</h3><div class="b ex-links" style="grid-template-columns:1fr 1fr">
  <a class="ex-l" href="{{ route('exhibitions.vouchers.return.create', [$exhibition, 'source' => 'inventory']) }}"><b>إلى المخزون</b><small>قطع المخزون ترجع للمخزون الرئيسي</small></a>
  <a class="ex-l" href="{{ route('exhibitions.vouchers.return.create', [$exhibition, 'source' => 'external']) }}"><b>إلى المورد</b><small>تختار المورد ثم قطعه</small></a>
</div><div class="a"><button class="ui-btn ui-btn--plain" type="button" data-x>إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  $$('[data-x]').forEach(function (b) { b.addEventListener('click', function () { b.closest('.vd').hidden = true; }); });
  $$('.vd').forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.hidden = true; }); });
  var bv = document.getElementById('bNew'), br = document.getElementById('bReturn');
  if (bv) bv.addEventListener('click', function (e) { e.preventDefault(); document.getElementById('dlgV').hidden = false; });
  if (br) br.addEventListener('click', function (e) { e.preventDefault(); document.getElementById('dlgR').hidden = false; });
  @if (request()->boolean('choose')) document.getElementById('dlgV').hidden = false; @endif
  @if (request()->boolean('choose_return')) document.getElementById('dlgR').hidden = false; @endif
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { var o = $$('.vd').filter(function (d) { return !d.hidden; }); if (o.length) { e.stopImmediatePropagation(); o.forEach(function (d) { d.hidden = true; }); } } }, true);
});
</script>
@endpush
