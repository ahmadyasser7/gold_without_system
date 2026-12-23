{{-- تعديل القطعة (V2 / غيارك): نفس حقول وقواعد items/_form القديمة، ونفس PUT items.update (multipart)، على v2.layouts.gk.
     الصور: تُحذف بنموذج منفصل (items.remove-image بعد تأكيد)، الصورة الرئيسية بحقل main_image_id، والصور الجديدة تُرفع مع الحفظ. --}}
@extends('v2.layouts.gk')

@section('title', 'تعديل قطعة '.$item->item_code)

@php
    $costEditable = \App\Support\DocumentEditFeatures::itemCostEditable();
    $nameIsCode = \App\Support\DocumentEditFeatures::nameIsItemCode();
    $showAdd = \App\Support\DocumentEditFeatures::showAdditionalCost();
    $canRemoveImg = current_employee_can_route('items.remove-image');
    $mainId = old('main_image_id', $item->images->first()?->id);
    $varRows = old('variants') !== null
        ? collect(old('variants'))->map(fn ($v) => ['d' => (int) ($v['variant_definition_id'] ?? 0), 'v' => (string) ($v['value'] ?? '')])->values()->all()
        : $item->variantValues->map(fn ($vv) => ['d' => (int) $vv->variant_definition_id, 'v' => (string) $vv->value])->values()->all();
    $defs = $variantDefinitions->map(fn ($d) => ['id' => $d->id, 'label' => $d->name.($d->unit ? ' ('.$d->unit.')' : '')])->values()->all();
    $val = fn ($k, $d = '') => old($k, $item->{$k} ?? $d);
    $cfg = ['vars' => $varRows, 'defs' => $defs, 'main' => $mainId, 'show' => route('items.show', $item)];
@endphp

@push('head')
<style>
[hidden]{display:none!important}
#banner:empty{display:none}
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
#banner .erp-banner{display:flex;align-items:center;gap:8px;height:auto;max-height:none;min-height:30px;overflow:visible;padding:6px 12px;margin-bottom:4px}
.gk-root .ui-card.ie-sec{margin:0 0 8px;padding:0 0 10px;border:1px solid #d5d9e0;border-radius:4px;box-shadow:none;background:#fff;overflow:hidden}
.gk-root .ie-sec>h2{margin:0 0 10px;padding:4px 12px;font-size:12px;font-weight:600;color:#5b3fc4;background:#f3f0fc;border-bottom:1px solid #e1dbf5}
.gk-root .ie-sec>:not(h2){margin-inline:12px}
.gk-root .ie-g .ui-input.ui-input,.gk-root .ie-g select.ui-input{height:26px!important;min-height:0!important;padding:2px 8px!important;font-size:12px!important;border-radius:3px!important;border-color:#c9cfd9;background-color:#fff}
.gk-root .ie-g .ui-field__label{font-size:12px;font-weight:600;margin-bottom:2px}
.gk-root .ie-g{gap:8px 14px}
.gk-root .ie-g{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px 16px}
@media (max-width:1100px){.gk-root .ie-g{grid-template-columns:repeat(2,minmax(0,1fr))}}
.gk-root .ie-g .ui-input{width:100%;min-width:0}
.gk-root .ie-c2{grid-column:span 2}.gk-root .ie-c4{grid-column:1/-1}
.gk-root .ie-g textarea.ui-input{min-height:64px;resize:vertical}
.gk-root .is-invalid{border-color:var(--c-danger)!important;background:var(--c-danger-tint)}
.gk-root .ie-ck{display:flex;gap:22px;flex-wrap:wrap}.gk-root .ie-ck label{display:flex;align-items:center;gap:7px;font-size:13px}
.gk-root .ie-calc{margin:8px 0 0;font-size:12px;color:var(--c-muted)}.gk-root .ie-calc b{color:var(--c-ink)}
.gk-root .ie-img{display:flex;flex-wrap:wrap;gap:10px}
.gk-root .ie-img figure{margin:0;position:relative;width:92px;height:92px;border:1px solid #d5d9e0;border-radius:4px;overflow:hidden;background:#f1ece4}
.gk-root .ie-img figure img{width:100%;height:100%;object-fit:cover;display:block}
.gk-root .ie-img figure.is-main{border:2px solid #5b3fc4}
.gk-root .ie-img .chip{position:absolute;inset-inline:3px;bottom:3px;background:#5b3fc4;color:#fff;font-size:10px;text-align:center;border-radius:2px;line-height:16px}
.gk-root .ie-img .st,.gk-root .ie-img .rm{position:absolute;top:3px;border:0;background:rgba(255,255,255,.92);border-radius:3px;font-size:11px;padding:1px 6px;cursor:pointer;line-height:18px}
.gk-root .ie-img .st{inset-inline-end:3px;color:#475569}.gk-root .ie-img .rm{inset-inline-start:3px;color:#b42318}
.gk-root .ie-add{width:92px;height:92px;border:1px dashed #b4bcc9;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--c-muted);cursor:pointer;background:#fafbfc}
.gk-root .ie-vr{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto;gap:8px;align-items:center;margin-bottom:6px}
.gk-root .ie-wrap{display:grid;grid-template-columns:200px minmax(0,1fr);gap:10px;align-items:start}
.gk-root .ie-side .ie-img{margin-inline:10px;display:block}.gk-root .ie-side .ie-img figure{display:inline-block;margin:0 0 6px 6px}
.gk-root .ie-side .ie-add{width:100%;height:84px;border-color:#5b3fc4;color:#5b3fc4;background:#faf8ff;margin-bottom:6px}
.gk-root .ie-tabs{display:flex;gap:2px;border-bottom:1px solid #d5d9e0;margin-bottom:8px}
.gk-root .ie-tabs button{border:1px solid transparent;border-bottom:0;background:none;padding:5px 14px;font:inherit;font-size:12px;cursor:pointer;color:#475569;border-radius:3px 3px 0 0}
.gk-root .ie-tabs button.on{background:#fff;border-color:#d5d9e0;color:#5b3fc4;font-weight:700;margin-bottom:-1px}
.gk-root .ie-foot{display:flex;align-items:center;gap:14px;padding:8px 12px;background:#f7f8fa;border:1px solid #d5d9e0;border-radius:4px;font-size:12px;color:#64748b}
.gk-root .ie-cx{color:#16233b;font-weight:700;text-decoration:none}.gk-root .ie-hint{margin-inline-start:auto}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('items.index') }}" class="cmp-bar__page">القطع</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>تعديل قطعة</span> <span class="mono dv-no">{{ $item->item_code }}</span> <span class="dv-chip">{{ $item->statusLabel() }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          <a href="{{ route('items.show', $item) }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
          <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ التعديلات (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
        </div>
      </div>
    </div>
  </div>
</nav>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Enter</kbd> الحقل التالي</span>
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
@endsection

@section('gk_main')
<div class="cmp-sub p3e-page">
  <div id="banner">
    @if ($errors->any())
      <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> {{ $errors->first() }}</p></div>
    @elseif (session('error'))
      <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>{{ session('error') }}</p></div>
    @endif
  </div>

  <form id="frm" method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data" novalidate>
    @csrf
    @method('PUT')
    <input type="hidden" name="_after" value="show">
    <input type="hidden" name="main_image_id" id="mainImg" value="{{ $mainId }}">

    <div class="ie-wrap">
      <aside class="ui-card ie-sec ie-side" aria-label="الصور">
        <h2>الصور </h2>
        <div class="ie-img" id="imgs">
          @foreach ($item->images as $img)
            @php
              $usedElsewhere = \App\Support\ImageFileUsage::describe(($imageUsage ?? [])[$img->id] ?? []);
              $cfm = 'حذف هذه الصورة؟ ستُحذف أيضًا من كل مكان يستخدمها (المعارض، أسطر فواتير الشراء وسندات العرض، والقطع المنسوخة منها).'.($usedElsewhere !== '' ? ' مستخدمة الآن في: '.$usedElsewhere.'.' : '').' وأي تعديلات غير محفوظة في هذه الصفحة ستُفقد.';
            @endphp
            <figure data-id="{{ $img->id }}" class="{{ (int) $mainId === $img->id ? 'is-main' : '' }}">
              <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" alt="صورة {{ $loop->iteration }}">
              <button type="button" class="st" data-main="{{ $img->id }}" title="تعيين كصورة رئيسية">رئيسية</button>
              @if ($canRemoveImg)<button type="submit" class="rm" form="imgdel-{{ $img->id }}" data-cfm="{{ $cfm }}" title="حذف الصورة">حذف</button>@endif
              <span class="chip" @if ((int) $mainId !== $img->id) hidden @endif>رئيسية</span>
            </figure>
          @endforeach
          <label class="ie-add" for="f-imgs" id="addTile">+ صور</label>
          <input type="file" id="f-imgs" name="images[]" accept="image/*" multiple hidden>
        </div>
        <p class="ie-calc" id="newImgs" hidden></p>
        <p class="ie-calc" id="imgHint">الصورة المحدّدة «رئيسية» تظهر أولًا؛ التغييرات لا تُحفظ إلا بزر «حفظ».</p>
      </aside>
    <div class="ie-main">
    <div class="ie-tabs" role="tablist"><button type="button" class="on" data-t="data">البيانات</button><button type="button" data-t="vars">المتغيرات</button><button type="button" data-t="store">المتجر والوصف</button></div>
    <div class="ie-pn" data-p="data">
    <section class="ui-card ie-sec" aria-label="البيانات الأساسية">
      <h2>البيانات الأساسية</h2>
      <div class="ie-g">
        <div class="ui-field"><label for="f-cat" class="ui-field__label">الصنف *</label><select id="f-cat" name="category_id" class="ui-input" required>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) $val('category_id') === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        @if ($nameIsCode)
          <input type="hidden" name="name" value="{{ $val('name') }}">
        @else
          <div class="ui-field ie-c2"><label for="f-name" class="ui-field__label">اسم القطعة</label><input id="f-name" name="name" class="ui-input" maxlength="150" value="{{ $val('name') }}" placeholder="مثال: خاتم سوليتير"></div>
        @endif
        <div class="ui-field"><label for="f-wh" class="ui-field__label">المستودع *</label><select id="f-wh" name="warehouse_id" class="ui-input" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected((int) $val('warehouse_id') === $w->id)>{{ $w->name }}</option>@endforeach</select></div>
        <div class="ui-field"><label for="f-cond" class="ui-field__label">الحالة (جديد/مستعمل) *</label><select id="f-cond" name="condition" class="ui-input" required><option value="new" @selected($val('condition', 'new') === 'new')>جديد</option><option value="used" @selected($val('condition') === 'used')>مستعمل</option></select></div>
        <div class="ui-field"><label for="f-extra" class="ui-field__label">الرقم الإضافي</label><input id="f-extra" name="extra_number" class="ui-input mono" maxlength="50" value="{{ $val('extra_number') }}"></div>
        <div class="ui-field"><label for="f-model" class="ui-field__label">رقم الموديل</label><input id="f-model" name="model_number" class="ui-input mono" maxlength="50" value="{{ $val('model_number') }}"></div>
        <div class="ui-field"><label for="f-karat" class="ui-field__label">العيار</label><input id="f-karat" name="karat" class="ui-input mono" maxlength="20" value="{{ $val('karat') }}" placeholder="مثال: 21"></div>
        <div class="ui-field"><label for="f-w" class="ui-field__label">الوزن (جم)</label><input id="f-w" name="weight_g" class="ui-input mono" dir="ltr" inputmode="decimal" value="{{ $val('weight_g') }}" placeholder="0.000"></div>
        <div class="ui-field"><label for="f-pur" class="ui-field__label">النقاء</label><input id="f-pur" name="purity" class="ui-input" maxlength="50" value="{{ $val('purity') }}" placeholder="مثال: VS1"></div>
        <div class="ui-field"><label for="f-col" class="ui-field__label">اللون</label><input id="f-col" name="color" class="ui-input" maxlength="50" value="{{ $val('color') }}" placeholder="مثال: أبيض أو D"></div>
      </div>
    </section>

    <section class="ui-card ie-sec" aria-label="التسعير">
      <h2>التسعير</h2>
      <div class="ie-g">
        <div class="ui-field"><label for="f-cost" class="ui-field__label">التكلفة من المورد *</label><input id="f-cost" name="cost" class="ui-input mono" dir="ltr" inputmode="decimal" value="{{ $val('cost') }}" required @unless ($costEditable) readonly title="تعديل التكلفة من هذه الشاشة معطّل (الإعدادات ← مميزات)" @endunless></div>
        @if ($showAdd)
          <div class="ui-field"><label for="f-add" class="ui-field__label">التكلفة الإضافية</label><input id="f-add" name="additional_cost" class="ui-input mono" dir="ltr" inputmode="decimal" value="{{ $val('additional_cost', 0) }}" placeholder="0.00"></div>
        @else
          <input type="hidden" id="f-add" name="additional_cost" value="{{ $val('additional_cost', 0) }}">
        @endif
        <div class="ui-field"><label for="f-sell" class="ui-field__label">سعر البيع *</label><input id="f-sell" name="sell_price" class="ui-input mono" dir="ltr" inputmode="decimal" value="{{ $val('sell_price') }}" required></div>
        <div class="ui-field"><label for="f-card" class="ui-field__label">سعر الكرت <small class="dv-dim">(اختياري)</small></label><input id="f-card" name="card_price" class="ui-input mono" dir="ltr" inputmode="decimal" value="{{ $val('card_price') }}"></div>
      </div>
      <p class="ie-calc" id="calc">التكلفة الكلية: <b class="mono" id="cTot">—</b> · الربح الإجمالي: <b class="mono" id="cG">—</b> · الربح الفعلي: <b class="mono" id="cN">—</b></p>
    </section>

    </div>
    <div class="ie-pn" data-p="vars" hidden>
    <section class="ui-card ie-sec" aria-label="المتغيرات الديناميكية">
      <h2>المتغيرات الديناميكية</h2>
      <div id="vrows"></div>
      <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="vAdd" @disabled(empty($defs))>+ إضافة متغير</button>
      @if (empty($defs))<small class="dv-dim"> لا توجد تعريفات متغيرات مفعّلة.</small>@endif
    </section>

    </div>
    <div class="ie-pn" data-p="store" hidden>
    <section class="ui-card ie-sec" aria-label="المتجر والوصف">
      <h2>المتجر الإلكتروني والوصف</h2>
      <div class="ie-ck">
        <label><input type="checkbox" name="show_in_store" value="1" @checked(old('show_in_store', $item->show_in_store))> تظهر بالمتجر</label>
        <label><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $item->is_featured))> مميزة</label>
        <label><input type="checkbox" name="is_private" value="1" @checked(old('is_private', $item->is_private))> خاصة (تحتاج كود دخول)</label>
      </div>
      <div class="ui-field" style="margin-top:10px"><label for="f-desc" class="ui-field__label">الوصف</label><textarea id="f-desc" name="description" class="ui-input" maxlength="2000" rows="3" style="width:100%">{{ $val('description') }}</textarea></div>
    </section>
    </div>
    <div class="ie-foot"><button type="button" class="ui-btn ui-btn--primary ui-btn--sm" id="bSave2"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button><a href="{{ route('items.show', $item) }}" class="ie-cx">إلغاء</a><span class="ie-hint"><kbd class="p3-kbd" dir="ltr">Enter</kbd> ينقلك للحقل التالي · <kbd class="p3-kbd" dir="ltr">Ctrl</kbd>+<kbd class="p3-kbd" dir="ltr">S</kbd> حفظ · <kbd class="p3-kbd" dir="ltr">Esc</kbd> إلغاء</span></div>
    </div>
    </div>
  </form>

  {{-- نماذج حذف الصور (خارج نموذج التعديل: لا تداخل نماذج) --}}
  @foreach ($item->images as $img)
    <form id="imgdel-{{ $img->id }}" method="POST" action="{{ route('items.remove-image', [$item, $img]) }}" hidden>@csrf @method('DELETE')</form>
  @endforeach
</div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  [].forEach.call(document.querySelectorAll('.ie-tabs button'), function (b) { b.addEventListener('click', function () { [].forEach.call(document.querySelectorAll('.ie-tabs button'), function (x) { x.classList.toggle('on', x === b); }); [].forEach.call(document.querySelectorAll('.ie-pn'), function (p) { p.hidden = p.getAttribute('data-p') !== b.getAttribute('data-t'); }); }); });
  var CFG = @json($cfg);
  var $ = function (i) { return document.getElementById(i); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var f2 = function (n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var dirty = false, submitting = false;
  function banner(m) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + m + '</p></div>'; try { ghyIcons($('banner')); } catch (e) {} window.scrollTo(0, 0); }

  /* ملخص التكلفة والربح */
  var num = function (id) { return parseFloat(String($(id) ? $(id).value : '').replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; })) || 0; };
  function calc() { var c = num('f-cost'), a = num('f-add'), s = num('f-sell'); $('cTot').textContent = f2(c + a); $('cG').textContent = f2(s - c); $('cN').textContent = f2(s - c - a); }
  ['f-cost', 'f-add', 'f-sell'].forEach(function (id) { if ($(id)) $(id).addEventListener('input', calc); }); calc();

  /* المتغيرات */
  function vrow(r) {
    var o = '<option value="">— اختر —</option>' + CFG.defs.map(function (d) { return '<option value="' + d.id + '"' + (d.id === r.d ? ' selected' : '') + '>' + esc(d.label) + '</option>'; }).join('');
    var i = $$('#vrows .ie-vr').length;
    var el = document.createElement('div'); el.className = 'ie-vr';
    el.innerHTML = '<select class="ui-input" name="variants[' + i + '][variant_definition_id]">' + o + '</select><input class="ui-input" name="variants[' + i + '][value]" maxlength="100" value="' + esc(r.v) + '" placeholder="القيمة"><button type="button" class="ui-btn ui-btn--plain ui-btn--sm" data-vdel>حذف</button>';
    $('vrows').appendChild(el);
  }
  function vreindex() { $$('#vrows .ie-vr').forEach(function (el, i) { el.querySelector('select').name = 'variants[' + i + '][variant_definition_id]'; el.querySelector('input').name = 'variants[' + i + '][value]'; }); }
  CFG.vars.forEach(vrow);
  $('vAdd').addEventListener('click', function () { vrow({ d: 0, v: '' }); dirty = true; var l = $$('#vrows select'); l[l.length - 1].focus(); });
  $('vrows').addEventListener('click', function (e) { var b = e.target.closest('[data-vdel]'); if (b) { b.parentNode.remove(); vreindex(); dirty = true; } });

  /* الصور */
  var mainI = $('mainImg');
  $('imgs').addEventListener('click', function (e) {
    var s = e.target.closest('[data-main]');
    if (s) { mainI.value = s.dataset.main; $$('#imgs figure').forEach(function (f) { var on = f.dataset.id === s.dataset.main; f.classList.toggle('is-main', on); f.querySelector('.chip').hidden = !on; }); dirty = true; return; }
    var d = e.target.closest('.rm');
    if (d && !d.dataset.ok) { e.preventDefault(); GkUi.confirm(d.dataset.cfm, { title: 'حذف الصورة؟', ok: 'حذف', tone: 'danger' }).then(function (y) { if (y) { d.dataset.ok = '1'; dirty = false; submitting = true; $('imgdel-' + d.getAttribute('form').replace('imgdel-', '')).submit(); } }); }
  });
  $('f-imgs').addEventListener('change', function () { var n = this.files.length, p = $('newImgs'); p.hidden = !n; p.textContent = n ? ('سيُرفع ' + n + ' صورة جديدة عند الحفظ') : ''; dirty = true; });

  /* التحقق والحفظ */
  function clearErr() { $$('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); }); $('banner').innerHTML = ''; }
  function validate() {
    clearErr(); var er = [], first = null;
    function bad(el, m) { er.push(m); if (!first) first = el; if (el) el.classList.add('is-invalid'); }
    if (!$('f-cat').value) bad($('f-cat'), 'اختر الصنف');
    if (!$('f-wh').value) bad($('f-wh'), 'اختر المستودع');
    ['f-cost', 'f-sell'].forEach(function (id) { var v = $(id).value.trim(); if (v === '' || isNaN(parseFloat(v)) || parseFloat(v) < 0) bad($(id), id === 'f-cost' ? 'التكلفة مطلوبة' : 'سعر البيع مطلوب'); });
    ['f-w', 'f-add', 'f-card'].forEach(function (id) { var el = $(id); if (el && el.type !== 'hidden' && el.value.trim() !== '' && (isNaN(parseFloat(el.value)) || parseFloat(el.value) < 0)) bad(el, 'قيمة رقمية غير صحيحة'); });
    if (er.length) { banner('<b>تعذّر الحفظ.</b> ' + esc(er[0]) + (er.length > 1 ? ' <small>(+' + (er.length - 1) + ' أخرى)</small>' : '')); if (first && first.focus) first.focus(); }
    return !er.length;
  }
  function save() {
    if (submitting || !validate()) return;
    $$('#vrows .ie-vr').forEach(function (el) { if (!el.querySelector('select').value && !el.querySelector('input').value.trim()) el.remove(); }); vreindex();
    submitting = true; $('bSave').disabled = true; $('frm').submit();
  }
  $('bSave').onclick = save; $('bSave2').onclick = save;
  $('frm').addEventListener('input', function () { dirty = true; }); $('frm').addEventListener('change', function () { dirty = true; });
  function leave() {
    if (!dirty || submitting) { location.href = CFG.show; return; }
    GkUi.confirm('لم تُحفظ التعديلات. سيُتجاهل ما غيّرته.', { title: 'تجاهل التغييرات؟', ok: 'نعم، تجاهل', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.show; } });
  }
  $('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
  window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });
  document.addEventListener('keydown', function (e) {
    if (GkUi.dialogOpen()) return;
    if ((e.ctrlKey || e.metaKey) && e.code === 'KeyS') { e.preventDefault(); save(); return; }
    if (e.key === 'Escape') { e.preventDefault(); leave(); return; }
    if (e.key === 'Enter' && !e.ctrlKey && !e.shiftKey && e.target.matches('input:not([type=checkbox]):not([type=file])')) {
      e.preventDefault(); var all = $$('#frm input:not([type=hidden]):not([type=file]):not([readonly]), #frm select, #frm textarea').filter(function (x) { return x.offsetParent; }), i = all.indexOf(e.target);
      if (i > -1 && all[i + 1]) { all[i + 1].focus(); if (all[i + 1].select) all[i + 1].select(); }
    }
  }, true);
});
</script>
@endpush
