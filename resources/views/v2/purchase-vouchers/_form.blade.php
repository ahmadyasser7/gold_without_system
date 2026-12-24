{{-- نموذج سند شراء V2 (إنشاء/تعديل). $voucher|null $countries $categories $variantDefinitions --}}
@include('v2.partials._xf')
@php
    $edit = ! empty($voucher);
    $action = $edit ? route('purchase-vouchers.update', $voucher) : route('purchase-vouchers.store');
    $back = $edit ? route('purchase-vouchers.show', $voucher) : route('purchase-vouchers.index');
    $ctype = old('customer_type', $voucher->customer_type ?? \App\Models\PurchaseVoucher::TYPE_REGISTERED);
    $cid = old('customer_id', $voucher->customer_id ?? null);
    $cust = $cid ? \App\Models\Customer::withTrashed()->find($cid) : null;
    $existingImages = $edit ? $voucher->images()->get()->keyBy('id') : collect();
    $imgUrl = fn ($img) => $edit ? route('purchase-vouchers.image', [$voucher, $img]) : '';
    $mapImg = fn ($img) => ['id' => $img->id, 'src' => $imgUrl($img)];
    if (is_array(old('lines'))) {
        $lines = collect(old('lines'))->map(fn ($r) => [
            'id' => $r['id'] ?? '', 'category_id' => $r['category_id'] ?? '', 'name' => $r['name'] ?? '', 'extra_number' => $r['extra_number'] ?? '', 'model_number' => $r['model_number'] ?? '',
            'karat' => $r['karat'] ?? '', 'purity' => $r['purity'] ?? '', 'color' => $r['color'] ?? '', 'weight_g' => $r['weight_g'] ?? '', 'cost' => $r['cost'] ?? '', 'additional_cost' => $r['additional_cost'] ?? '',
            'sell_price' => $r['sell_price'] ?? '', 'card_price' => $r['card_price'] ?? '', 'condition' => $r['condition'] ?? 'new', 'description' => $r['description'] ?? '',
            'variants' => collect($r['variants'] ?? [])->map(fn ($v) => ['d' => $v['variant_definition_id'] ?? '', 'v' => $v['value'] ?? ''])->values()->all(),
            'images' => collect($r['keep_image_ids'] ?? [])->map(fn ($i) => $existingImages->get((int) $i))->filter()->map($mapImg)->values()->all(),
        ])->values()->all();
        $idImgs = collect(old('keep_id_image_ids', []))->map(fn ($i) => $existingImages->get((int) $i))->filter()->map($mapImg)->values()->all();
    } else {
        $lines = $edit ? $voucher->items->map(fn ($it) => [
            'id' => $it->id, 'category_id' => $it->category_id, 'name' => $it->name, 'extra_number' => $it->extra_number, 'model_number' => $it->model_number, 'karat' => $it->karat, 'purity' => $it->purity, 'color' => $it->color,
            'weight_g' => $it->weight_g, 'cost' => $it->cost, 'additional_cost' => $it->additional_cost, 'sell_price' => $it->sell_price, 'card_price' => $it->card_price, 'condition' => $it->condition, 'description' => $it->description,
            'variants' => $it->variantValues->map(fn ($v) => ['d' => $v->variant_definition_id, 'v' => $v->value])->values()->all(),
            'images' => $it->images->map($mapImg)->values()->all(),
        ])->values()->all() : [];
        $idImgs = $edit ? $voucher->idImages->map($mapImg)->values()->all() : [];
    }
    $dateV = str_replace('-', '/', old('voucher_date', $edit ? $voucher->voucher_date->format('Y-m-d') : now()->format('Y-m-d')));
    $birthV = str_replace('-', '/', (string) old('customer_birth_date', $edit && $voucher->customer_birth_date ? $voucher->customer_birth_date->format('Y-m-d') : ''));
    $cfg = ['cus' => route('customers.search'), 'lines' => $lines, 'idImgs' => $idImgs,
        'cats' => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(), 'vdefs' => $variantDefinitions->map(fn ($v) => ['id' => $v->id, 'name' => $v->name])->values()];
@endphp
@push('head')<style>.gk-root [hidden]{display:none!important}</style>@endpush
@section('title', $edit ? 'تعديل سند شراء '.$voucher->voucher_no : 'سند شراء جديد')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ $back }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span>
<button type="submit" form="fV" name="after_save" value="preview" class="ui-btn ui-btn--soft fsa-act lst-b">حفظ ومعاينة</button>
<button type="submit" form="fV" name="after_save" value="index" class="ui-btn ui-btn--primary fsa-act lst-b">{{ $edit ? 'حفظ التعديلات' : 'حفظ السند' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); $cr = [['سندات الشراء', route('purchase-vouchers.index')]]; $cr[] = $edit ? [$voucher->voucher_no, $back] : ['سند جديد']; @endphp
@include('v2.partials._bar', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'crumbs' => $cr, 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any() || session('error'))<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach {{ session('error') }}</div>@endif
  <form id="fV" method="POST" action="{{ $action }}" enctype="multipart/form-data" style="display:contents">@csrf @if ($edit) @method('PUT') @endif
    <section class="xf-card"><h2>بيانات العميل والسند</h2><div class="xf-g">
      <div class="xf-f"><label>نوع العميل</label><select name="customer_type" id="ct"><option value="registered" @selected($ctype === 'registered')>عميل مسجل</option><option value="cash" @selected($ctype === 'cash')>عميل نقدي</option></select></div>
      <div class="xf-f" id="rowReg" style="position:relative"><label>العميل <b>*</b></label><input type="hidden" name="customer_id" id="cid" value="{{ $cid }}"><input type="text" id="csr" autocomplete="off" placeholder="ابحث بالاسم أو الرقم…" value="{{ $cust?->name }}"><div id="cpop" hidden style="position:absolute;inset-inline:0;top:100%;z-index:30;background:#fff;border:1px solid #cbd5e1;border-radius:6px;max-height:220px;overflow:auto"></div></div>
      <div class="xf-f" id="rowCashN"><label>اسم العميل <b>*</b></label><input type="text" name="customer_name" value="{{ old('customer_name', $voucher->customer_name ?? '') }}" maxlength="150"></div>
      <div class="xf-f" id="rowCashP"><label>جوال العميل <b>*</b></label><input type="text" name="customer_phone" dir="ltr" value="{{ old('customer_phone', $voucher->customer_phone ?? '') }}" maxlength="30"></div>
      <div class="xf-f"><label>رقم الهوية <b>*</b></label><input type="text" name="customer_id_number" dir="ltr" required value="{{ old('customer_id_number', $voucher->customer_id_number ?? '') }}" maxlength="30"></div>
      <div class="xf-f"><label>الجنسية <b>*</b></label><select name="customer_nationality_country_id" required><option value="">اختر…</option>@foreach ($countries as $c)<option value="{{ $c->id }}" @selected((string) old('customer_nationality_country_id', $voucher->customer_nationality_country_id ?? '') === (string) $c->id)>{{ $c->country_name_ar }}</option>@endforeach</select></div>
      <div class="xf-f"><label>تاريخ الميلاد</label><input type="text" class="xd" name="customer_birth_date" inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ $birthV }}"></div>
      <div class="xf-f"><label>تاريخ السند <b>*</b></label><input type="text" class="xd" name="voucher_date" required inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ $dateV }}"></div>
      <div class="xf-f full"><label>ملاحظات</label><input type="text" name="notes" maxlength="2000" value="{{ old('notes', $voucher->notes ?? '') }}"></div></div></section>

    <section class="xf-card"><h2>صور هوية العميل <b style="color:#b91c1c">*</b> <small class="xf-h" style="display:inline">(حتى 5 صور — 5MB للصورة)</small></h2>
      <div id="idKeep" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:6px"></div>
      <input type="file" name="id_images[]" accept="image/*" multiple></section>

    <section class="xf-card"><div style="display:flex;justify-content:space-between;align-items:center"><h2 style="margin:0">القطع <small class="xf-h" style="display:inline" id="cnt"></small></h2><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bAdd" style="height:24px;padding:0 10px;font-size:12px">إضافة قطعة <kbd class="dv-k" dir="ltr">Insert</kbd></button></div>
      <div id="lines" style="display:grid;gap:10px;margin-top:8px"></div>
      <p class="xf-h">لكل قطعة صورة واحدة على الأقل. المستودع يُحدَّد لاحقًا عند إنشاء فاتورة الشراء من السند.</p></section>
  </form>
</div>
@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var cfg = @json($cfg), $ = function (s) { return document.getElementById(s); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  /* العميل */
  var ct = $('ct');
  function syncType() { var c = ct.value === 'cash'; $('rowReg').hidden = c; $('rowCashN').hidden = !c; $('rowCashP').hidden = !c; }
  ct.addEventListener('change', syncType); syncType();
  var csr = $('csr'), cid = $('cid'), pop = $('cpop'), tm;
  csr.addEventListener('input', function () { cid.value = ''; clearTimeout(tm); var q = csr.value.trim(); if (!q) { pop.hidden = true; return; }
    tm = setTimeout(function () { fetch(cfg.cus + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (list) {
      pop.innerHTML = ''; (list || []).slice(0, 12).forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.style.cssText = 'display:block;width:100%;text-align:start;padding:5px 10px;border:0;background:none;font:inherit;cursor:pointer'; b.textContent = x.name + (x.number ? ' — ' + x.number : ''); b.onclick = function () { cid.value = x.id; csr.value = x.name; pop.hidden = true; }; pop.appendChild(b); });
      if (!pop.children.length) pop.innerHTML = '<div class="xf-h" style="padding:8px">لا نتائج</div>'; pop.hidden = false; }); }, 250); });
  document.addEventListener('click', function (e) { if (!e.target.closest('#cpop') && e.target !== csr) pop.hidden = true; });
  /* صور الهوية المحفوظة */
  function keepBox(host, name, imgs) { imgs.forEach(function (m) { var d = document.createElement('div'); d.style.cssText = 'position:relative;width:84px;height:84px;border:1px solid #cbd5e1;border-radius:6px;overflow:hidden';
    d.innerHTML = '<img src="' + esc(m.src) + '" alt="" style="width:100%;height:100%;object-fit:cover"><input type="hidden" name="' + name + '" value="' + m.id + '"><button type="button" aria-label="حذف الصورة" style="position:absolute;top:2px;inset-inline-start:2px;border:0;background:#b91c1c;color:#fff;border-radius:50%;width:20px;height:20px;cursor:pointer;line-height:18px">×</button>';
    d.querySelector('button').onclick = function () { d.remove(); }; host.appendChild(d); }); }
  keepBox($('idKeep'), 'keep_id_image_ids[]', cfg.idImgs);
  /* القطع */
  var box = $('lines'), n = 0;
  function opts(list, sel, ph) { return (ph ? '<option value="">' + ph + '</option>' : '') + list.map(function (x) { return '<option value="' + x.id + '"' + (String(x.id) === String(sel) ? ' selected' : '') + '>' + esc(x.name) + '</option>'; }).join(''); }
  function fld(l, key, label, name, extra) { return '<div class="xf-f"><label>' + label + '</label><input type="text" name="lines[' + n + '][' + name + ']" value="' + esc(l[key] == null ? '' : l[key]) + '" ' + (extra || '') + '></div>'; }
  function addLine(l) {
    l = l || { condition: 'new', karat: '21', variants: [], images: [] }; var i = n, card = document.createElement('div'); card.className = 'xf-card'; card.style.margin = '0'; card.dataset.i = i;
    var h = '<div style="display:flex;justify-content:space-between;align-items:center"><b>قطعة <span class="no"></span></b><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b rm" style="height:24px;padding:0 10px;font-size:12px">حذف القطعة</button></div><div class="xf-g">';
    if (l.id) h += '<input type="hidden" name="lines[' + i + '][id]" value="' + esc(l.id) + '">';
    h += '<div class="xf-f"><label>الصنف <b>*</b></label><select name="lines[' + i + '][category_id]" required>' + opts(cfg.cats, l.category_id, 'اختر…') + '</select></div>'
      + fld(l, 'name', 'اسم القطعة', 'name', 'maxlength="150"') + fld(l, 'karat', 'العيار', 'karat', 'dir="ltr"') + fld(l, 'weight_g', 'الوزن (جم) <b>*</b>', 'weight_g', 'class="xn" inputmode="decimal" required')
      + fld(l, 'cost', 'التكلفة المتفق عليها <b>*</b>', 'cost', 'class="xn" inputmode="decimal" required') + fld(l, 'additional_cost', 'تكلفة إضافية', 'additional_cost', 'class="xn" inputmode="decimal"')
      + fld(l, 'sell_price', 'سعر البيع', 'sell_price', 'class="xn" inputmode="decimal"') + fld(l, 'card_price', 'سعر الكرت', 'card_price', 'class="xn" inputmode="decimal"')
      + '<div class="xf-f"><label>الحالة <b>*</b></label><select name="lines[' + i + '][condition]"><option value="new"' + (l.condition !== 'used' ? ' selected' : '') + '>جديد</option><option value="used"' + (l.condition === 'used' ? ' selected' : '') + '>مستعمل</option></select></div>'
      + fld(l, 'extra_number', 'رقم إضافي', 'extra_number', 'dir="ltr"') + fld(l, 'model_number', 'رقم الموديل', 'model_number', 'dir="ltr"') + fld(l, 'purity', 'النقاء', 'purity') + fld(l, 'color', 'اللون', 'color')
      + '<div class="xf-f full"><label>وصف</label><input type="text" name="lines[' + i + '][description]" maxlength="2000" value="' + esc(l.description || '') + '"></div>';
    var vs = (l.variants && l.variants.length) ? l.variants : []; cfg.vdefs.forEach(function (d) { if (!vs.some(function (v) { return String(v.d) === String(d.id); })) vs.push({ d: d.id, v: '' }); });
    vs.forEach(function (v, j) { var dn = (cfg.vdefs.filter(function (d) { return String(d.id) === String(v.d); })[0] || {}).name || ''; h += '<div class="xf-f"><label>' + esc(dn) + '</label><input type="hidden" name="lines[' + i + '][variants][' + j + '][variant_definition_id]" value="' + esc(v.d) + '"><input type="text" name="lines[' + i + '][variants][' + j + '][value]" maxlength="100" value="' + esc(v.v) + '"></div>'; });
    h += '</div><div class="xf-f full" style="margin-top:6px"><label>صور القطعة <b>*</b></label><div class="keep" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:6px"></div><input type="file" name="lines[' + i + '][images][]" accept="image/*" multiple></div>';
    card.innerHTML = h; box.appendChild(card); keepBox(card.querySelector('.keep'), 'lines[' + i + '][keep_image_ids][]', l.images || []);
    card.querySelector('.rm').onclick = function () { card.remove(); renum(); }; n++; renum(); return card; }
  function renum() { var cs = box.children; for (var k = 0; k < cs.length; k++) cs[k].querySelector('.no').textContent = k + 1; $('cnt').textContent = cs.length ? '(' + cs.length + ')' : ''; }
  $('bAdd').addEventListener('click', function () { var c = addLine(); c.scrollIntoView({ block: 'nearest' }); c.querySelector('select').focus(); });
  (cfg.lines.length ? cfg.lines : [null]).forEach(function (l) { addLine(l); });
  if (window.GkNav) GkNav.init({ root: '#page' });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); document.querySelector('button[form="fV"][value="index"]').click(); }
    else if (e.key === 'Insert') { e.preventDefault(); $('bAdd').click(); }
    else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test((document.activeElement || {}).tagName || '')) { location.href = $('bBack').href; } });
});
</script>
@endpush
