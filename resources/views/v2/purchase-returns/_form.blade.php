{{-- نموذج مرتجع شراء (إنشاء/تعديل مسودة/تصحيح مُرحّل). إنشاء: $selectedParty $sourceInvoice — تعديل: + $purchaseReturn $initialItems $initialWeightLines --}}
@include('v2.partials._xf')
@php
    $edit = isset($purchaseReturn); $posted = $edit && $purchaseReturn->status === 'posted';
    $src = $sourceInvoice ?? null; $party = $selectedParty ?? null;
    $title = $posted ? 'تصحيح مرتجع شراء مُرحّل '.$purchaseReturn->return_no : ($edit ? 'تعديل مرتجع شراء '.$purchaseReturn->return_no : 'مرتجع شراء جديد');
    $action = $edit ? route('purchase-returns.update', $purchaseReturn) : route('purchase-returns.store');
    $back = $edit ? route('purchase-returns.show', $purchaseReturn) : route('purchase-returns.index');
    $dateV = str_replace('-', '/', old('return_date', $edit ? $purchaseReturn->return_date->format('Y-m-d') : now()->format('Y-m-d')));
    $cfg = ['items' => route('purchase-returns.returnable-items'), 'sup' => route('suppliers.search'), 'cus' => route('customers.search'), 'invoiceId' => $src?->id, 'party' => $party,
        'initial' => $initialItems ?? [], 'initialW' => $initialWeightLines ?? []];
@endphp
@section('title', $title)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ $back }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fR" class="ui-btn ui-btn--primary fsa-act lst-b">{{ $edit ? 'حفظ التعديلات' : 'حفظ كمسودة' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); $cr = [['مرتجعات الشراء', route('purchase-returns.index')]]; if ($edit) { $cr[] = [$purchaseReturn->return_no, $back]; } $cr[] = [$edit ? 'تعديل' : 'جديد']; @endphp
@include('v2.partials._bar', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'crumbs' => $cr, 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any() || session('error'))<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach {{ session('error') }}</div>@endif
  @if ($posted)<div class="xf-err" style="background:#fffbeb;border-color:#fde68a;color:#92400e">هذا المرتجع مُرحّل: القابل للتصحيح تاريخه وملاحظاته وسبب كل قطعة، وحفظ التعديل يعيد بناء القيد المحاسبي. مجموعة القطع لا تُعدَّل — لقطع إضافية أنشئ مرتجعًا جديدًا.</div>@endif
  <form id="fR" method="POST" action="{{ $action }}" style="display:contents">@csrf @if ($edit) @method('PUT') @endif
    <section class="xf-card"><h2>بيانات المرتجع</h2><div class="xf-g">
      @if ($posted)
        <div class="xf-f full"><label>الفاتورة المصدر</label><input type="text" disabled value="{{ $src ? $src->invoice_no.' — '.$src->partyName() : 'غير محددة' }}"></div>
      @elseif ($src)
        <input type="hidden" name="source_invoice_id" value="{{ $src->id }}"><input type="hidden" name="party_id" value="{{ $src->customer_id ?? $src->supplier_id }}"><input type="hidden" name="party_type" value="{{ $src->party_type ?? 'customer' }}">
        <div class="xf-f full"><label>فاتورة الشراء</label><input type="text" disabled value="{{ $src->invoice_no }} — {{ $src->partyName() }}"></div>
      @else
        <div class="xf-f"><label>نوع الطرف</label><select name="party_type" id="pt"><option value="supplier" @selected(($party['type'] ?? 'supplier') === 'supplier')>مورد</option><option value="customer" @selected(($party['type'] ?? '') === 'customer')>عميل</option></select></div>
        <div class="xf-f" style="position:relative"><label>الطرف <b>*</b></label><input type="hidden" name="party_id" id="pid" value="{{ $party['id'] ?? '' }}"><input type="search" id="psr" autocomplete="off" placeholder="ابحث بالاسم أو الرقم…" value="{{ $party ? $party['name'] : '' }}"><div class="tv-pop" id="ppop" hidden style="position:absolute;top:100%;z-index:20;background:#fff;border:1px solid #c9d2e0;border-radius:4px;min-width:280px;max-height:240px;overflow:auto"></div></div>
      @endif
      <div class="xf-f"><label>تاريخ المرتجع <b>*</b></label><input type="text" class="xd" name="return_date" required inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ $dateV }}"></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes', $edit ? $purchaseReturn->notes : '') }}</textarea></div></div></section>
    @if ($posted)
      <section class="xf-card"><h2>القطع المرتجعة ({{ $purchaseReturn->lines->count() }})</h2><p class="xf-h">مقفلة بعد الترحيل — السبب وحده قابل للتصحيح.</p>
        <table class="xf-t"><thead><tr><th>القطعة</th><th>التكلفة</th><th>سبب الإرجاع</th></tr></thead><tbody>
        @foreach ($purchaseReturn->lines as $l)<tr><td><span class="mono">{{ $l->jewelryItem?->item_code ?? 'ذهب بالوزن' }}</span> {{ $l->jewelryItem?->name ?: '' }}</td><td>{{ number_format((float) ($l->jewelryItem?->cost ?? 0), 2) }}</td><td><input type="text" name="reasons[{{ $l->id }}]" maxlength="500" value="{{ old('reasons.'.$l->id, $l->reason) }}" style="width:100%"></td></tr>@endforeach</tbody></table></section>
      <section class="xf-card"><h2>سبب التصحيح</h2><div class="xf-f full"><textarea name="correction_reason" rows="2" required minlength="10" placeholder="سبب واضح لا يقل عن 10 أحرف">{{ old('correction_reason') }}</textarea></div></section>
    @else
      <section class="xf-card"><h2>القطع القابلة للإرجاع</h2><p class="xf-h" id="ihint">اختر الطرف لتظهر قطعه المُشتراة (المتوفرة بالمخزون فقط).</p>
        <div style="display:flex;gap:10px;align-items:center;margin:6px 0"><input type="search" id="irs" placeholder="بحث بالكود أو الاسم…" style="height:28px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 8px;min-width:240px"><span class="xf-h" id="isum"></span></div>
        <table class="xf-t"><thead><tr><th><input type="checkbox" id="isa"></th><th>الفاتورة</th><th>الكود</th><th>القطعة</th><th>العيار</th><th>الوزن</th><th>التكلفة</th><th>سبب الإرجاع</th></tr></thead><tbody id="ibody"></tbody></table></section>
      <section class="xf-card" id="wsec" hidden><h2>إرجاع ذهب بالوزن</h2>
        <table class="xf-t"><thead><tr><th>التصنيف</th><th>الفاتورة</th><th>المستودع</th><th>مُشترى / متاح (جم)</th><th>المرتجع (جم)</th><th>السبب</th></tr></thead><tbody id="wbody"></tbody></table></section>
    @endif
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var cfg = @json($cfg), posted = {{ $posted ? 'true' : 'false' }}, f = document.getElementById('fR'), $ = function (s) { return document.querySelector(s); };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = $('#bBack').href; });
  if (posted) return;
  var ib = $('#ibody'), wb = $('#wbody'), pt = $('#pt'), pid = $('#pid'), psr = $('#psr'), pop = $('#ppop'), timer, reasons = {}, checked = {}, wState = {};
  (cfg.initial || []).forEach(function (i) { checked[i.line_id] = 1; reasons[i.line_id] = i.reason || ''; });
  (cfg.initialW || []).forEach(function (w) { wState[w.line_id] = w; });
  function sum() { var n = ib.querySelectorAll('.rc:checked').length, c = 0; ib.querySelectorAll('.rc:checked').forEach(function (e) { c += +e.dataset.c || 0; }); $('#isum').textContent = n + ' قطعة · تكلفة ' + c.toFixed(2); }
  function load() {
    var p = new URLSearchParams(); if (cfg.invoiceId) p.set('invoice_id', cfg.invoiceId); else if (pid && pid.value) { p.set('party_type', pt.value); p.set('party_id', pid.value); } else { ib.innerHTML = ''; wb.innerHTML = ''; $('#wsec').hidden = true; return; }
    fetch(cfg.items + '?' + p, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      ib.innerHTML = ''; (d.items || []).forEach(function (it) { var tr = document.createElement('tr'); tr.dataset.s = (it.item_code + ' ' + (it.name || '')).toLowerCase();
        tr.innerHTML = '<td><input type="checkbox" class="rc" name="line_ids[]" value="' + it.line_id + '" data-c="' + it.cost + '"' + (checked[it.line_id] ? ' checked' : '') + '></td><td class="mono">' + esc(it.invoice_no) + '</td><td class="mono">' + esc(it.item_code) + '</td><td>' + esc(it.name || '—') + '</td><td>' + esc(it.karat || '—') + '</td><td>' + esc(it.weight_g) + '</td><td>' + Number(it.cost).toFixed(2) + '</td><td><input type="text" name="reasons[' + it.line_id + ']" maxlength="500" value="' + esc(reasons[it.line_id] || '') + '" placeholder="اختياري" style="width:100%"></td>';
        ib.appendChild(tr); });
      $('#ihint').textContent = (d.items || []).length ? 'علّم القطع المراد إرجاعها.' : 'لا توجد قطع متوفرة قابلة للإرجاع لهذا الطرف.';
      wb.innerHTML = ''; var ws = d.weight_lines || []; $('#wsec').hidden = !ws.length;
      ws.forEach(function (w, i) { var st = wState[w.line_id], tr = document.createElement('tr');
        tr.innerHTML = '<td>' + esc(w.category_name || '—') + (w.karat ? ' (عيار ' + esc(w.karat) + ')' : '') + '<input type="hidden" data-wl="' + i + '" value="' + w.line_id + '"></td><td class="mono">' + esc(w.invoice_no) + '</td><td>' + esc(w.warehouse_name || '—') + '</td><td>' + w.weight_g + ' / ' + w.weight_g_remaining + '</td><td><input type="text" inputmode="decimal" data-ww="' + i + '" data-max="' + w.weight_g_remaining + '" value="' + (st ? st.weight_g_returned : '') + '" style="width:90px"></td><td><input type="text" data-wr="' + i + '" value="' + esc(st ? st.reason || '' : '') + '" style="width:100%"></td>'; wb.appendChild(tr); });
      sum(); });
  }
  function weights() { f.querySelectorAll('[data-wgen]').forEach(function (e) { e.remove(); }); var k = 0; wb.querySelectorAll('tr').forEach(function (tr) { var w = tr.querySelector('[data-ww]'), v = parseFloat(String(w.value).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; })) || 0; if (v <= 0) return;
    [['purchase_invoice_line_id', tr.querySelector('[data-wl]').value], ['weight_g_returned', v], ['reason', tr.querySelector('[data-wr]').value]].forEach(function (p) { var h = document.createElement('input'); h.type = 'hidden'; h.name = 'weight_lines[' + k + '][' + p[0] + ']'; h.value = p[1]; h.dataset.wgen = 1; f.appendChild(h); }); k++; }); }
  f.addEventListener('submit', function (e) { weights(); if (!ib.querySelector('.rc:checked') && !f.querySelector('[data-wgen]')) { e.preventDefault(); GkUi.toast('علّم قطعة واحدة على الأقل للإرجاع.', 3400); } });
  ib.addEventListener('change', function (e) { if (e.target.classList.contains('rc')) { var id = e.target.value; checked[id] = e.target.checked ? 1 : 0; } sum(); });
  ib.addEventListener('input', function (e) { var m = /reasons\[(\d+)\]/.exec(e.target.name || ''); if (m) reasons[m[1]] = e.target.value; });
  $('#isa').addEventListener('change', function () { var v = this.checked; ib.querySelectorAll('tr').forEach(function (tr) { if (!tr.hidden) { var c = tr.querySelector('.rc'); c.checked = v; checked[c.value] = v ? 1 : 0; } }); sum(); });
  $('#irs').addEventListener('input', function () { var q = this.value.trim().toLowerCase(); ib.querySelectorAll('tr').forEach(function (tr) { tr.hidden = q !== '' && tr.dataset.s.indexOf(q) === -1; }); });
  if (psr) {
    pt.addEventListener('change', function () { pid.value = ''; psr.value = ''; load(); });
    psr.addEventListener('input', function () { pid.value = ''; clearTimeout(timer); var q = psr.value.trim(); if (!q) { pop.hidden = true; load(); return; } timer = setTimeout(function () {
      fetch((pt.value === 'customer' ? cfg.cus : cfg.sup) + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (list) {
        pop.innerHTML = ''; (list || []).slice(0, 12).forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.style.cssText = 'display:block;width:100%;text-align:start;padding:5px 10px;border:0;background:none;font:inherit;cursor:pointer'; b.textContent = x.name + (x.number ? ' — ' + x.number : ''); b.onclick = function () { pid.value = x.id; psr.value = x.name; pop.hidden = true; load(); }; pop.appendChild(b); });
        if (!pop.children.length) pop.innerHTML = '<div class="xf-h" style="padding:8px">لا نتائج</div>'; pop.hidden = false; }); }, 250); });
    document.addEventListener('click', function (e) { if (!e.target.closest('#ppop') && e.target !== psr) pop.hidden = true; });
  }
  load();
});
</script>
@endpush
