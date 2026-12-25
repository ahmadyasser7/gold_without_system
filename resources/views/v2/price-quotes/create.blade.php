{{-- V2 «عرض سعر جديد» — مبني من docs/design-proposals/price-quotes/create/A-2-create-frame.html على v2.layouts.gk.
     يُرسل بـfetch إلى price-quotes.store بنفس أسماء الحقول القديمة؛ أخطاء التحقق 422 تُعرض داخل الصفحة. لا مسودة: حفظ مباشر وقيد فوري.
     تجربة الإدخال مطابقة لفاتورة البيع (وزن بدون مخزون): عميل نقدي افتراضيًا، بحث التصنيف + F4، البيان بالاقتراحات، سعر البيع الإجمالي وسعر الجرام محسوب (= السعر ÷ الوزن)،
     تنقّل Enter/الأسهم عبر GkNav، تسجيل عميل سريع، وسطر معلومات العميل المسجّل. --}}
@extends('v2.layouts.gk')

@php
    $editing = isset($quote) && $quote;
    $hideMk = (bool) (\App\Support\DocumentEditFeatures::all()['hide_manufacturing_fee'] ?? false);
    // اقتراحات «البيان»: أحدث البيانات المحفوظة سابقًا بأسطر عروض الأسعار وفواتير البيع (بلا تكرار).
    $descHints = collect();
    try {
        $descHints = \App\Models\PriceQuoteLine::query()->whereNotNull('description')->where('description', '!=', '')
            ->orderByDesc('id')->limit(1000)->pluck('description')
            ->merge(\App\Models\SalesInvoiceLine::query()->whereNotNull('description')->where('description', '!=', '')->orderByDesc('id')->limit(1000)->pluck('description'))
            ->map(fn ($d) => trim((string) $d))->filter()->unique()->take(200)->values();
    } catch (\Throwable) {
        $descHints = collect();
    }
@endphp
@section('title', $editing ? 'تعديل عرض '.$quote->quote_no : 'عرض سعر جديد')

@php
    $cfg = [
        'cats' => $weightPoolCategories->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name, 'karat' => (int) $c->karat])->values(),
        'hideMk' => $hideMk,
        'url' => [
            'customers' => route('customers.search'), 'gold' => route('gold-price.current'), 'index' => route('price-quotes.index'),
            'preview' => route('price-quotes.entry-preview'),
        ],
        'today' => now()->format('Y/m/d'),
        'editing' => $editing,
        'show' => $editing ? route('price-quotes.show', $quote) : null,
        'partyLocked' => $editing && ($partyLocked ?? false),
        'lines' => $editing ? collect($editLines)->map(function ($x) use ($quote) { $ln = $quote->lines->firstWhere('id', $x['id'] ?? 0); $st = $ln ? (float) ($ln->stones_weight_g ?? 0) : 0; return $x + ['s' => $st > 0 ? rtrim(rtrim(number_format($st, 3, '.', ''), '0'), '.') : '']; })->values() : [],
        'head' => $editing ? [
            'kind' => $quote->customer_id ? 'registered' : 'walk_in', 'party' => $quote->customer_id, 'partyName' => $quote->customer ? $quote->customer->name.($quote->customer->number ? ' — '.$quote->customer->number : '') : '',
            'date' => $quote->quote_date->format('Y/m/d'), 'pay' => $quote->payment_method, 'notes' => $quote->notes,
            'wn' => $quote->walk_in_name, 'wp' => $quote->walk_in_phone, 'wit' => $quote->walk_in_identity_type, 'win' => $quote->walk_in_identity_number,
            'wtx' => (bool) $quote->walk_in_has_tax_number, 'wtn' => $quote->walk_in_tax_number, 'wcr' => $quote->walk_in_commercial_register, 'wad' => $quote->walk_in_national_address,
        ] : null,
    ];
@endphp

@push('head')
<style>
[hidden]{display:none!important}
#banner{flex:none}
#banner:empty{display:none}
#banner .erp-banner{display:flex;align-items:center;gap:8px;height:auto;max-height:none;min-height:30px;overflow:visible;padding:6px 12px;margin-bottom:4px;border:1px solid var(--c-danger-line);background:var(--c-danger-tint);color:var(--c-danger);border-radius:4px}
#banner .erp-banner p{margin:0;color:var(--c-ink)}
#banner .erp-banner b{color:var(--c-danger)}
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.fsa-bar{position:static}@media (min-height:900px){.fsa-bar{position:sticky;bottom:0}}
.fsa-wrap{min-height:150px}
.pc-sum{font-size:12px;color:var(--c-muted)}
.p3e-fs textarea.ui-input{height:auto;min-height:44px;padding-block:3px}
.sv-pick{position:relative}
.sv-pick .fsa-dd{position:absolute;inset-inline:0;top:100%;z-index:30}
.pq-seg button{height:26px;padding:0 12px;border:1px solid #c3c9d3;border-radius:3px;background:#fff;font:inherit;cursor:pointer;white-space:nowrap}
.pq-seg button[aria-pressed=true]{background:#0b7285;border-color:#0b7285;color:#fff}
.ui-input.is-bad{outline:2px solid #dc2626}
.fsa-pinfo{margin:4px 0 0;padding:5px 10px;border-radius:6px;background:var(--c-surface-soft,#f6f8fd);color:var(--c-muted,#5b6b86);font-size:12.5px;line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.fsa-pinfo[hidden]{display:none}
/* صف الإدخال: كل الخلايا على محور عمودي واحد، خلية التصنيف مضغوطة بسطر واحد (مثل فاتورة بيع «وزن بدون مخزون») */
.gk-root .fsa-grid tbody td{vertical-align:middle}
.gk-root .p3e.p3e-fs .fsa-grid .p3e-cell{flex-wrap:nowrap!important;justify-content:center;align-items:center}
.gk-root .fsa-grid .p3e-cell .p3-qty{min-width:0;width:68px}
.gk-root .fsa-grid td.fsa-desc .ui-input{width:100%;min-width:120px}
.gk-root .p3e.p3e-fs .fsa-grid.ns td.fsa-name .p3-item{flex-wrap:nowrap;gap:0 8px}
.gk-root .p3e.p3e-fs .fsa-grid.ns td.fsa-name .p3-item>b{flex:0 1 auto;white-space:nowrap}
.gk-root .fsa-grid.ns td.fsa-name .p3-item small{white-space:nowrap}
.gk-root .fsa-grid.ns tbody td{padding-top:3px;padding-bottom:3px}
.fsa-hint b{font-weight:500}
.sv-dlg{position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.35);display:flex;align-items:center;justify-content:center}
.sv-dlg[hidden]{display:none}
</style>
@include('v2.partials._quick-party-css')
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('price-quotes.index') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('price-quotes.index') }}" class="cmp-bar__page">عروض الأسعار</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $editing ? 'تعديل عرض '.$quote->quote_no : 'عرض سعر جديد' }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $editing ? 'تعديل' : 'جديد' }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          <a href="{{ $editing ? route('price-quotes.show', $quote) : route('price-quotes.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
          <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star" id="bFav" title="للمفضلة" aria-label="للمفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">F4</kbd> كل التصنيفات</span>
  <span><kbd dir="ltr">F7</kbd> / <kbd dir="ltr">Insert</kbd> سطر جديد</span>
  <span><kbd dir="ltr">Alt+1</kbd> عميل مسجّل</span>
  <span><kbd dir="ltr">Alt+2</kbd> عميل نقدي</span>
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  <span><kbd dir="ltr">Esc</kbd> إغلاق قائمة البحث</span>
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

  <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ $editing ? route('price-quotes.update', $quote) : route('price-quotes.store') }}" novalidate>
    @csrf
    @if ($editing)@method('PUT')@endif
    <input type="hidden" name="party_id" id="d-party" value="">
    @if ($editing && ($partyLocked ?? false))<div class="dv-ban dv-ban--info" role="status" style="margin:0 0 6px"><span class="dv-ico">i</span><span><b>العميل مقفل:</b> العرض مرتبط بفاتورة بيع قائمة فلا يتغير عميله. يمكنك تعديل الأسطر والتاريخ والملاحظات.</span></div>@endif
    <section class="ui-card fsa-card" aria-label="بيانات عرض السعر">
      <div class="p3e-grid fsa-head">
        <div class="fsa-c-cust fsa-cust">
          <div id="rowReg" class="p3-addrow" hidden>
            <div class="ui-field sv-pick"><label for="d-cu" class="ui-field__label">العميل *</label>
              <div class="ui-field__control"><input id="d-cu" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-cdd" placeholder="ابحث بالاسم أو الرقم أو الجوال"></div>
              <div id="d-cdd" class="fsa-dd" role="listbox" hidden></div></div>
            @if (current_employee_can_route('customers.store') && ! ($editing && ($partyLocked ?? false)))
              <button type="button" class="ui-btn ui-btn--soft ui-btn--sm p3-addrow__btn" data-nav-stop id="bNewCust" aria-label="إضافة عميل" title="تسجيل عميل جديد"><i data-ic="plus" data-s="18" data-w="2"></i></button>
            @endif
          </div>
          <div id="partyInfo" class="fsa-pinfo" role="status" hidden></div>
          <div class="ui-field" id="rowCash"><label for="d-wn" class="ui-field__label">اسم العميل النقدي *</label><div class="ui-field__control"><input id="d-wn" name="walk_in_name" class="ui-input ease" autocomplete="off" maxlength="150" placeholder="عميل نقدي"></div></div>
        </div>
        <div class="ui-field fsa-m-s"><label class="ui-field__label" id="d-kl">نوع العميل</label>
          <div class="ui-field__control"><span class="p3-seg" role="group" aria-labelledby="d-kl" id="kSeg"><button type="button" data-k="walk_in" aria-pressed="true">عميل نقدي</button><button type="button" data-k="registered" aria-pressed="false">عميل مسجّل</button></span></div></div>
        <div class="ui-field fsa-c-phone" id="rowPhone"><label for="d-wp" class="ui-field__label">جوال العميل النقدي (اختياري)</label><div class="ui-field__control"><input id="d-wp" name="walk_in_phone" class="ui-input mono ease" dir="ltr" inputmode="tel" maxlength="30"></div></div>
        <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ العرض</label><input id="d-date" name="quote_date" class="ui-input mono ease" value="{{ $cfg['today'] }}" type="text" data-date></div>
      </div>

      <div class="p3e-grid fsa-more">
        <div class="ui-field fsa-m-s"><label for="d-pay" class="ui-field__label">طريقة الدفع *</label><div class="ui-field__control"><select id="d-pay" name="payment_method" class="ui-input ease"><option value="">اختر…</option><option value="cash">نقدًا</option><option value="card">شبكة</option><option value="transfer">تحويل بنكي</option></select></div></div>
        <div class="fsa-m-w"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
          <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000"></div></div></div>
      </div>

      <details class="fsa-nat" id="natBox"><summary data-nav-stop tabindex="0">بيانات العميل النقدي الإضافية (الهوية والبيانات الضريبية)</summary>
        <div class="p3e-grid fsa-more" style="margin-top:6px">
          <div class="ui-field fsa-m-s"><label for="d-wit" class="ui-field__label">نوع الوثيقة</label><div class="ui-field__control"><select id="d-wit" name="walk_in_identity_type" class="ui-input ease"><option value="">—</option>@foreach ($identityLabels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div></div>
          <div class="ui-field fsa-m-s"><label for="d-win" class="ui-field__label">رقم الوثيقة</label><div class="ui-field__control"><input id="d-win" name="walk_in_identity_number" class="ui-input mono ease" dir="ltr" maxlength="50"></div></div>
        </div>
        <label style="display:flex;align-items:center;gap:8px;margin:8px 0;font-size:13px"><input type="checkbox" id="d-wtx" name="walk_in_has_tax_number" value="1"> لدى العميل النقدي رقم ضريبي (منشأة)</label>
        <div id="rowTax" class="p3e-grid fsa-more" hidden>
          <div class="ui-field fsa-m-s"><label for="d-wtn" class="ui-field__label">الرقم الضريبي *</label><div class="ui-field__control"><input id="d-wtn" name="walk_in_tax_number" class="ui-input mono ease" dir="ltr" maxlength="50"></div></div>
          <div class="ui-field fsa-m-s"><label for="d-wcr" class="ui-field__label">السجل التجاري *</label><div class="ui-field__control"><input id="d-wcr" name="walk_in_commercial_register" class="ui-input mono ease" dir="ltr" maxlength="50"></div></div>
          <div class="fsa-m-w"><div class="ui-field"><label for="d-wad" class="ui-field__label">العنوان الوطني *</label><div class="ui-field__control"><input id="d-wad" name="walk_in_national_address" class="ui-input ease" autocomplete="off" maxlength="500"></div></div></div>
        </div>
      </details>
    </section>

    <section class="ui-card fsa-items" aria-label="الأسطر">
      <div class="fsa-tools p1c-tools">
        <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bList"><i data-ic="box" data-s="14" data-w="1.8"></i>قائمة التصنيفات</button>
        <span class="pc-sum" id="lineInfo"></span>
      </div>
      <datalist id="descHints">@foreach ($descHints as $h)<option value="{{ $h }}"></option>@endforeach</datalist>
      <div class="ui-table-wrap fsa-wrap">
        <table class="ui-table p3-lines fsa-grid ns">
          <thead><tr><th class="fsa-n">#</th><th class="p3-wrap">اسم التصنيف</th><th class="p3-wrap">البيان</th><th class="fsa-part">العيار</th><th class="fsa-c">الكمية</th><th class="fsa-c">وزن الفصوص</th><th class="fsa-c">سعر البيع</th><th class="fsa-c">سعر الجرام</th>@unless ($hideMk)<th class="fsa-c">المصنعية</th>@endunless<th class="fsa-c" id="thVat">الضريبة 15%</th><th class="fsa-c">الإجمالي</th><th class="fsa-x"></th></tr></thead>
          <tbody id="tbLines"></tbody>
          <tbody>
            <tr class="fsa-entry">
              <td class="fsa-n" id="nextNo">1</td>
              <td colspan="2" class="fsa-search p3-pick">
                <div class="fsa-search__box"><i data-ic="search" data-s="14" data-w="1.8"></i>
                  <input id="d-search" class="ui-input" type="text" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-results" aria-label="اسم التصنيف أو عياره" placeholder="اختر تصنيف الذهب بالوزن">
                  <kbd class="p3-kbd" dir="ltr">F4</kbd></div>
                <div class="fsa-dd fsa-dd--price" id="d-results" role="listbox" hidden></div>
              </td>
              <td colspan="{{ $hideMk ? 8 : 9 }}" class="fsa-hint" id="hint">ابحث باسم التصنيف أو عياره، أو افتح «قائمة التصنيفات».</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p class="cmp-sub__hint" style="margin:6px 14px">سعر البيع هو إجمالي السطر، وسعر الجرام يُحسب منه (سعر البيع ÷ الوزن). عيار 24 بلا ضريبة، وغيره السعر شامل ضريبة 15%.</p>
    </section>

    <section class="ui-card p3e-bar fsa-bar" aria-label="الإجماليات">
      <div class="fsa-pay">
        <div class="fsa-pay__grp"><span class="fsa-pay__lbl">الأثر</span><span class="pc-sum" style="color:var(--c-ink)">الذهب لدى العميل بسعر معروض؛ لا مخزون يتحرك حتى التحويل لفاتورة</span></div>
        <span class="fsa-sp"></span>
        <dl class="fsa-tot">
          <div><dt>عدد الأسطر</dt><dd class="mono" id="tCnt">0</dd></div>
          <div><dt>إجمالي الوزن القائم</dt><dd class="mono" id="tW">0.000 غرام</dd></div>
          <div><dt>قبل الضريبة</dt><dd class="mono" id="tSub">0.00</dd></div>
          <div><dt>الضريبة</dt><dd class="mono" id="tVat">0.00</dd></div>
        </dl>
        <span class="fsa-sep"></span>
        <div class="fsa-grand"><small>الإجمالي</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
      </div>
    </section>
  </form>
</div>

{{-- حوار «تسجيل عميل سريع»: يحفظ عبر customers.store (JSON) ويختار العميل بالعرض مباشرة --}}
@if (current_employee_can_route('customers.store') && ! ($editing && ($partyLocked ?? false)))
@include('v2.partials._quick-customer-dialog')
@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
'use strict';
var CFG = @json($cfg);
var $ = function (id) { return document.getElementById(id); };
var f = function (n) { return (Math.round((Number(n) + Number.EPSILON) * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
var toast = function (m) { if (window.appToast) appToast(m); else GkUi.toast(m); };
var kind = 'walk_in', L = [], uid = 1, submitting = false, busyFlag = false;
var catById = {}; CFG.cats.forEach(function (c) { catById[c.id] = c; });
var HDR = { party_id: 'd-cu', walk_in_name: 'd-wn', walk_in_phone: 'd-wp', walk_in_identity_type: 'd-wit', walk_in_identity_number: 'd-win', walk_in_tax_number: 'd-wtn', walk_in_commercial_register: 'd-wcr', walk_in_national_address: 'd-wad', payment_method: 'd-pay', quote_date: 'd-date', notes: 'd-note' };
var q = $('d-search'), dd = $('d-results'), act = -1, results = [], actTouched = false;

/* ---- حسابات (نفس منطق فاتورة البيع لمساحة الوزن: عيار 24 بلا ضريبة وغيره شامل 15%) ---- */
function num(v) { var n = parseFloat(String(v == null ? '' : v).replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/٫/g, '.').replace(/,/g, '')); return isNaN(n) ? 0 : n; }
function r2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }
function calcLine(l) {
  var c = catById[l.cat], w = num(l.w), p = num(l.p), mk = num(l.m);
  var tax = (!c || c.karat === 24) ? 0 : r2(p - r2(p / 1.15));
  return { tax: tax, sub: r2(p - tax), tot: r2(p), gram: w > 0 && p > 0 ? Math.max(0, (p - mk) / w) : 0 };
}
function valid(l) { return l.cat && num(l.w) > 0 && num(l.p) > 0; }
function totals() {
  var sub = 0, vat = 0, w = 0, n = 0;
  L.forEach(function (l) { if (valid(l)) { var c = calcLine(l); sub += c.sub; vat += c.tax; w += num(l.w); n++; } });
  return { n: n, sub: r2(sub), vat: r2(vat), w: w, tot: r2(sub + vat) };
}
function rowH(l, i) {
  var c = calcLine(l), cc = catById[l.cat] || {}, ok = num(l.p) > 0 && num(l.w) > 0, u = l.u;
  return '<tr data-u="' + u + '"><td class="fsa-n">' + (i + 1) + '</td>'
    + '<td class="is-item p3-wrap fsa-name"><div class="p3-item"><b>' + esc(cc.name || '') + '</b><small id="gm-' + u + '" title="سعر الجرام الفعلي">' + (ok ? 'جرام فعلي ' + f(c.gram) : '') + '</small></div></td>'
    + '<td class="p3-wrap fsa-desc"><input class="ui-input q-d" data-u="' + u + '" type="text" maxlength="255" list="descHints" autocomplete="off" value="' + esc(l.d) + '" aria-label="البيان" placeholder="البيان"></td>'
    + '<td class="mono fsa-part">' + (cc.karat ? 'عيار ' + cc.karat : '—') + '</td>'
    + '<td class="fsa-c"><div class="p3e-cell"><input class="ui-input p3-qty q-w" data-u="' + u + '" inputmode="decimal" value="' + esc(l.w) + '" aria-label="الوزن (غرام)" title="' + (l.min > 0 ? 'الحد الأدنى ' + l.min.toFixed(3) + ' جم (مباع/مرتجع)' : 'الوزن بالغرام') + '"><span class="erp-sub">غرام</span></div>' + (l.min > 0 ? '<small class="dv-dim" style="display:block;font-size:10px;text-align:center">الأدنى ' + l.min.toFixed(3) + '</small>' : '') + '</td>'
    + '<td class="fsa-c"><div class="p3e-cell"><input class="ui-input p3-qty q-s" data-u="' + u + '" inputmode="decimal" placeholder="0" value="' + esc(l.s || '') + '" aria-label="وزن الفصوص (غرام)" title="وزن الفصوص بالغرام (اختياري)"><span class="erp-sub">غرام</span></div></td>'
    + '<td class="fsa-c"><input class="ui-input p3-price mono q-p" data-u="' + u + '" inputmode="decimal" value="' + esc(l.p) + '" aria-label="سعر البيع" title="سعر البيع الإجمالي — يُقسم على الوزن لحساب سعر الجرام"></td>'
    + '<td class="fsa-c mono" id="gr-' + u + '" title="سعر البيع ÷ الوزن">' + (ok ? f(c.gram) : '—') + '</td>'
    + (CFG.hideMk ? '' : '<td class="fsa-c"><input class="ui-input p2e-disc mono q-m" data-u="' + u + '" inputmode="decimal" placeholder="0" value="' + esc(l.m || '') + '" aria-label="المصنعية (ر.س)" title="المصنعية (ر.س)"></td>')
    + '<td class="fsa-c mono" id="tx-' + u + '">' + (cc.karat === 24 ? '<span class="dv-dim">بدون</span>' : f(c.tax)) + '</td><td class="fsa-c mono fsa-tot" id="tt-' + u + '">' + f(c.tot) + '</td>'
    + '<td class="is-del fsa-x"><button class="ui-btn ui-btn--plain q-x" type="button" data-u="' + u + '" aria-label="حذف السطر" tabindex="-1"' + (l.locked ? ' disabled title="مرتبط بفاتورة بيع أو مرتجع فلا يُحذف"' : '') + '><i data-ic="x" data-s="14" data-w="1.8"></i></button></td></tr>';
}
function summary() {
  var t = totals();
  $('tCnt').textContent = t.n; $('tW').textContent = t.w.toFixed(3) + ' غرام'; $('tSub').textContent = f(t.sub); $('tVat').textContent = f(t.vat); $('tTot').textContent = f(t.tot);
  $('lineInfo').textContent = L.length + ' سطر';
  L.forEach(function (l) {
    var c = calcLine(l), ok = num(l.p) > 0 && num(l.w) > 0, a = $('gr-' + l.u), g = $('gm-' + l.u), b = $('tx-' + l.u), tt = $('tt-' + l.u), cc = catById[l.cat];
    if (a) a.textContent = ok ? f(c.gram) : '—';
    if (g) g.textContent = ok ? 'جرام فعلي ' + f(c.gram) : '';
    if (b) b.innerHTML = cc && cc.karat === 24 ? '<span class="dv-dim">بدون</span>' : f(c.tax);
    if (tt) tt.textContent = f(c.tot);
  });
}
function render() {
  $('tbLines').innerHTML = L.map(rowH).join(''); if (window.ghyIcons) ghyIcons($('tbLines'));
  $('nextNo').textContent = L.length + 1; $('hint').style.visibility = L.length ? 'hidden' : 'visible';
  summary();
}
function focusLine(u, cls) { var e = document.querySelector('.' + cls + '[data-u="' + u + '"]'); if (e) { e.focus(); try { e.select(); } catch (_) {} } }

/* ---- بحث التصنيف (قائمة منسدلة مثل فاتورة البيع) ---- */
function drawList() {
  var h = '<div class="fsa-dd__h"><span>العيار</span><span>التصنيف</span><span class="fsa-c"></span><span class="fsa-c"></span></div>';
  results.forEach(function (c, i) { h += '<button class="p3-pick__item fsa-dd__i' + (i === act ? ' is-on' : '') + '" type="button" role="option" data-k="' + i + '"><span class="mono">' + (c.karat ? esc(c.karat) : '—') + '</span><span class="fsa-dd__nm">' + esc(c.name) + '</span><span></span><span></span></button>'; });
  if (!results.length) h += '<div class="p3-pick__add" role="status"><p>لا نتائج تطابق «' + esc(q.value) + '».</p></div>';
  h += '<div class="fsa-dd__f"><span><kbd class="p3-kbd" dir="ltr">↑</kbd><kbd class="p3-kbd" dir="ltr">↓</kbd> تنقّل</span> <span><kbd class="p3-kbd" dir="ltr">Enter</kbd> اختيار</span> <span><kbd class="p3-kbd" dir="ltr">Esc</kbd> إغلاق</span></div>';
  dd.innerHTML = h; dd.hidden = false; q.setAttribute('aria-expanded', 'true');
}
function closeList() { dd.hidden = true; act = -1; q.setAttribute('aria-expanded', 'false'); }
function runSearch() { var t = q.value.trim().toLowerCase(); results = CFG.cats.filter(function (c) { return !t || (c.name + ' ' + (c.karat || '')).toLowerCase().indexOf(t) > -1; }); drawList(); }
function openList() { q.focus(); runSearch(); }
function addLine(catId) {
  if (!catById[catId]) return;
  var n = { u: uid++, cat: String(catId), d: '', w: '', s: '', p: '', m: '' };
  L.push(n); q.value = ''; closeList(); render(); focusLine(n.u, 'q-d');
}
function pick(i) { var x = results[i]; if (x) addLine(x.id); }
function moveAct(d) { if (!results.length) return; actTouched = true; act = Math.max(0, Math.min(results.length - 1, (act < 0 ? 0 : act) + d)); drawList(); var on = dd.querySelector('.is-on'); if (on && on.scrollIntoView) on.scrollIntoView({ block: 'nearest' }); }
function searchEnter() {
  var s = q.value.trim();
  /* Enter على بحث فارغ لم يُحدَّد فيه شيء بالأسهم: لا يضيف شيئًا؛ ينتقل للحقل التالي. الاختيار بسهم ↑↓ أو بعد الكتابة فقط. */
  if (!s && !actTouched) { closeList(); return false; }
  if (dd.hidden || !results.length) return false;
  pick(act >= 0 ? act : 0); return true;
}
q.addEventListener('input', function () { act = -1; actTouched = false; runSearch(); });
q.addEventListener('blur', function () { setTimeout(closeList, 150); });
q.addEventListener('focus', function () { actTouched = false; runSearch(); });
dd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-k]'); if (b) { e.preventDefault(); pick(+b.dataset.k); } });
$('bList').addEventListener('click', openList);

/* ---- نوع العميل ---- */
function setKind(k, silent) {
  kind = k; document.querySelectorAll('#kSeg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.k === k)); });
  var cash = k === 'walk_in';
  $('rowReg').hidden = cash; $('rowCash').hidden = !cash; $('rowPhone').hidden = !cash; $('natBox').hidden = !cash;
  $('rowTax').hidden = !(cash && $('d-wtx').checked); $('d-wn').disabled = !cash;
  if (cash) $('partyInfo').hidden = true; else if ($('d-party').value) partyInfo();
  if (!silent) { toast(cash ? 'عميل نقدي (Alt+2)' : 'عميل مسجّل (Alt+1)'); (cash ? $('d-wn') : cu).focus(); }
}
$('kSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) setKind(b.dataset.k); });
$('d-wtx').addEventListener('change', function () { $('rowTax').hidden = !(kind === 'walk_in' && this.checked); });

/* ---- بحث العميل ---- */
var cu = $('d-cu'), cd = $('d-cdd'), pres = [], pact = -1, pt, piSeq = 0;
function setParty(id, name, no) { $('d-party').value = id || ''; cu.value = name ? name + (no ? ' — ' + no : '') : ''; cd.hidden = true; cu.setAttribute('aria-expanded', 'false'); partyInfo(); }
/* سطر معلومات العميل المختار (صف واحد): الرصيد، العنوان، الرقم الضريبي، السجل التجاري */
function partyInfo() {
  var box = $('partyInfo'), id = $('d-party').value, n = ++piSeq;
  if (!id || kind !== 'registered') { box.hidden = true; box.textContent = ''; return; }
  fetch(@json(url('/customers')) + '/' + encodeURIComponent(id) + '/summary', { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (d) {
    if (n !== piSeq || $('d-party').value !== String(id)) return;
    var p = [];
    if (d.balance !== null && d.balance !== undefined) { var b = +d.balance; p.push(b > 0 ? 'الرصيد: عليه مستحق ' + f(b) + ' ر.س' : b < 0 ? 'الرصيد: له ' + f(-b) + ' ر.س' : 'الرصيد: صفر'); }
    if (d.phone) p.push('الجوال: ' + d.phone);
    p.push('العنوان: ' + (d.address || 'غير مسجّل'));
    p.push('الرقم الضريبي: ' + (d.tax_number || 'غير مسجّل'));
    p.push('السجل التجاري: ' + (d.commercial_register || 'غير مسجّل'));
    var t = p.join('  ·  '); box.textContent = t; box.title = t; box.hidden = false;
  }).catch(function () { if (n === piSeq) box.hidden = true; });
}
function drawParty() {
  var h = '<div class="fsa-dd__h"><span>الرقم</span><span>الاسم</span><span></span><span></span></div>';
  pres.forEach(function (c, i) { h += '<button class="p3-pick__item fsa-dd__i' + (i === pact ? ' is-on' : '') + '" type="button" role="option" data-c="' + i + '"><span class="mono">' + esc(c.number || '') + '</span><span class="fsa-dd__nm">' + esc(c.name) + '</span><span></span><span></span></button>'; });
  if (!pres.length) h += '<div class="p3-pick__add" role="status"><p>لا عملاء يطابقون «' + esc(cu.value) + '».</p></div>';
  cd.innerHTML = h; cd.hidden = false; cu.setAttribute('aria-expanded', 'true');
}
cu.addEventListener('input', function () {
  $('d-party').value = ''; partyInfo(); clearTimeout(pt); var s = cu.value.trim(); if (!s) { cd.hidden = true; return; }
  pt = setTimeout(function () { fetch(CFG.url.customers + '?q=' + encodeURIComponent(s), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { pres = r || []; pact = pres.length ? 0 : -1; drawParty(); }); }, 200);
});
cd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-c]'); if (b) { e.preventDefault(); var c = pres[+b.dataset.c]; setParty(c.id, c.name, c.number); } });
cu.addEventListener('blur', function () { setTimeout(function () { cd.hidden = true; }, 120); });

/* ---- تسجيل عميل سريع ---- */
if ($('bNewCust')) {
  var ncOpen = function () { return !$('dlgCust').hidden; };
  var ncShut = function () { $('dlgCust').hidden = true; cu.focus(); };
  function ncSup() { return !!($('nc-issup') && $('nc-issup').checked); }
  function ncTax() {
    var on = $('nc-hastax').checked, sup = ncSup(), w = sup ? 'المورد' : 'العميل';
    $('nc-taxbox').style.display = on ? 'grid' : 'none';
    $('nc-name-l').innerHTML = on ? 'اسم المنشأة <b>*</b>' : 'اسم ' + w + ' <b>*</b>';
    $('nc-title').textContent = 'تسجيل ' + w + ' سريع';
    $('nc-save-l').textContent = sup ? 'حفظ المورد' : 'حفظ واختيار العميل';
    $('nc-phone-l').innerHTML = sup ? 'رقم الجوال (اختياري)' : 'رقم الجوال <b>*</b>';
    $('fCust').setAttribute('aria-label', 'تسجيل ' + w + ' سريع');
  }
  document.querySelectorAll('input[name=nc-type]').forEach(function (r) { r.addEventListener('change', ncTax); });
  $('nc-hastax').addEventListener('change', function () { ncTax(); if (this.checked) $('nc-tax').focus(); });
  $('bNewCust').onclick = function () { $('fCust').reset(); ncTax(); $('nc-err').hidden = true; $('dlgCust').hidden = false; $('nc-name').value = cu.value.trim(); $('nc-name').focus(); $('nc-name').select(); };
  $('nc-close').onclick = ncShut;
  $('fCust').addEventListener('submit', function (e) {
    e.preventDefault();
    var body = { name: $('nc-name').value.trim(), phone: $('nc-phone').value.trim() };
    var err = $('nc-err'); err.hidden = true;
    var isCust = $('nc-iscust').checked, isSup = $('nc-issup') && $('nc-issup').checked;
    if (!isCust && !isSup) { err.textContent = 'اختر نوع الطرف: عميل أو مورد.'; err.hidden = false; return; }
    if ($('nc-hastax').checked) {
      body.tax_number = $('nc-tax').value.trim();
      if (!body.tax_number) { err.textContent = 'أدخل الرقم الضريبي.'; err.hidden = false; $('nc-tax').focus(); return; }
      [['commercial_register', 'nc-cr'], ['building_no', 'nc-bno'], ['street', 'nc-street'], ['district', 'nc-dist'], ['additional_no', 'nc-addno'], ['postal_code', 'nc-post'], ['short_address', 'nc-short']].forEach(function (m) { var v = $(m[1]).value.trim(); if (v) body[m[0]] = v; });
    }
    if (!body.name) { err.textContent = 'الاسم مطلوب.'; err.hidden = false; return; }
    if (isCust && !body.phone) { err.textContent = 'الاسم والجوال مطلوبان للعميل.'; err.hidden = false; return; }
    $('nc-save').disabled = true;
    var post = function (url) {
      return fetch(url, { method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify(body) }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); });
    };
    var msg = function (x) { return x.j && x.j.errors ? Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; }).join(' ') : ((x.j && x.j.message) || 'تعذّر الحفظ.'); };
    var chain = isCust ? post(@json(route('customers.store'))) : Promise.resolve(null);
    chain.then(function (cx) {
      if (cx && !cx.ok) { err.textContent = msg(cx); err.hidden = false; return; }
      var supUrl = $('fCust').dataset.supUrl;
      if (!isSup) { setKind('registered', true); setParty(cx.j.id, cx.j.name, cx.j.number); $('dlgCust').hidden = true; toast('تمت إضافة العميل بنجاح.'); q.focus(); return; }
      return post(supUrl).then(function (sx) {
        if (cx) { setKind('registered', true); setParty(cx.j.id, cx.j.name, cx.j.number); }
        if (!sx.ok) { if (cx) { $('dlgCust').hidden = true; GkUi.toast('حُفظ العميل، وتعذّر حفظ المورد: ' + msg(sx)); } else { err.textContent = msg(sx); err.hidden = false; } return; }
        $('dlgCust').hidden = true; toast(cx ? 'تمت إضافة العميل والمورد بنجاح.' : 'تمت إضافة المورد بنجاح.'); (cx ? q : cu).focus();
      });
    })
    .catch(function () { err.textContent = 'تعذّر الحفظ. حاول مرة أخرى.'; err.hidden = false; })
    .then(function () { $('nc-save').disabled = false; });
  });
}

/* ---- حقول الأسطر ---- */
function lineOf(t) { return L.filter(function (x) { return x.u === +t.dataset.u; })[0]; }
$('tbLines').addEventListener('input', function (e) { var t = e.target, l = lineOf(t); if (!l) return; if (t.classList.contains('q-d')) l.d = t.value; if (t.classList.contains('q-w')) l.w = t.value; if (t.classList.contains('q-s')) l.s = t.value; if (t.classList.contains('q-m')) l.m = t.value; if (t.classList.contains('q-p')) l.p = t.value; t.classList.remove('is-bad'); summary(); });
$('tbLines').addEventListener('click', function (e) { var x = e.target.closest('.q-x'); if (x && !x.disabled) { L = L.filter(function (l) { return l.u !== +x.dataset.u; }); render(); } });

/* ---- حقول الإرسال: نفس أسماء الحقول القديمة (سعر الجرام = سعر البيع ÷ الوزن كما بفاتورة البيع) ---- */
function lineFields(fd) {
  var i = 0; L.forEach(function (l) {
    if (!valid(l)) return;
    if (l.id) fd.append('lines[' + i + '][id]', l.id);
    fd.append('lines[' + i + '][product_category_id]', l.cat); fd.append('lines[' + i + '][weight_g]', num(l.w)); if (num(l.s) > 0) fd.append('lines[' + i + '][stones_weight_g]', num(l.s));
    fd.append('lines[' + i + '][sale_price]', num(l.p)); var g = calcLine(l).gram; if (g > 0) fd.append('lines[' + i + '][gold_price_per_gram]', g);
    if (l.d) fd.append('lines[' + i + '][description]', l.d); i++;
  });
  return i;
}

/* ---- التحقق المحلي + الحفظ ---- */
function clearErr() { document.querySelectorAll('.is-bad').forEach(function (e) { e.classList.remove('is-bad'); }); $('banner').innerHTML = ''; }
function mark(el) { if (el) el.classList.add('is-bad'); }
function banner(msg) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + msg + '</p></div>'; if (window.ghyIcons) ghyIcons($('banner')); window.scrollTo(0, 0); }
function fail(list, first) { banner('<b>تعذّر الحفظ.</b> ' + esc(list[0]) + (list.length > 1 ? ' <small>(+' + (list.length - 1) + ' أخرى)</small>' : '')); if (first && first.focus) first.focus(); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, m) { er.push(m); if (!first) first = el; mark(el); }
  if (kind === 'registered' && !$('d-party').value) bad($('d-cu'), 'اختر العميل');
  if (kind === 'walk_in') {
    if (!$('d-wn').value.trim()) bad($('d-wn'), 'أدخل اسم العميل النقدي');
    if ($('d-wtx').checked) { if (!$('d-wtn').value.trim()) bad($('d-wtn'), 'الرقم الضريبي مطلوب'); if (!$('d-wcr').value.trim()) bad($('d-wcr'), 'السجل التجاري مطلوب'); if (!$('d-wad').value.trim()) bad($('d-wad'), 'العنوان الوطني مطلوب'); }
  }
  if (!$('d-pay').value) bad($('d-pay'), 'اختر طريقة الدفع');
  if (!L.length) bad(q, 'أضف سطرًا واحدًا على الأقل لعرض السعر');
  L.forEach(function (l, i) {
    var r = function (c) { return document.querySelector('.' + c + '[data-u="' + l.u + '"]'); };
    if (!(num(l.w) >= 0.001)) bad(r('q-w'), 'السطر ' + (i + 1) + ': الوزن يجب ألا يقل عن 0.001');
    if (!(num(l.p) >= 0.01)) bad(r('q-p'), 'السطر ' + (i + 1) + ': أدخل سعر البيع');
    if (l.min > 0 && num(l.w) + 0.0005 < l.min) bad(r('q-w'), 'السطر ' + (i + 1) + ': لا يقل الوزن عن ' + l.min.toFixed(3) + ' جم (المباع والمرتجع)');
  });
  if (er.length) { fail(er, first); return false; }
  return true;
}
function showServerErrors(errs) {
  clearErr(); var msgs = [], first = null;
  Object.keys(errs).forEach(function (k) {
    var m = /^lines\.(\d+)\.(\w+)/.exec(k), msg = errs[k][0];
    if (m) {
      var idx = +m[1], vis = L.filter(valid)[idx] || L[idx];
      msgs.push('السطر ' + (idx + 1) + ': ' + msg);
      if (vis) { var cls = { product_category_id: 'q-d', weight_g: 'q-w', stones_weight_g: 'q-s', sale_price: 'q-p', gold_price_per_gram: 'q-p', description: 'q-d' }[m[2]]; var el = cls && document.querySelector('.' + cls + '[data-u="' + vis.u + '"]'); mark(el); if (!first) first = el; }
    } else { msgs.push(msg); var el2 = HDR[k] && $(HDR[k]); mark(el2); if (!first) first = el2; }
  });
  fail(msgs.length ? msgs : ['راجع الحقول المعلَّمة'], first);
}
function busy(on) { busyFlag = on; $('bSave').disabled = on; document.body.style.cursor = on ? 'progress' : ''; }
function send() {
  if (submitting) return; submitting = true; busy(true);
  var fd = new FormData($('frm')); fd.set('customer_type', kind);
  if (kind === 'walk_in') fd.delete('party_id'); else ['walk_in_name', 'walk_in_phone', 'walk_in_identity_type', 'walk_in_identity_number', 'walk_in_has_tax_number', 'walk_in_tax_number', 'walk_in_commercial_register', 'walk_in_national_address'].forEach(function (n) { fd.delete(n); });
  if (kind === 'walk_in' && !$('d-wtx').checked) ['walk_in_tax_number', 'walk_in_commercial_register', 'walk_in_national_address'].forEach(function (n) { fd.delete(n); });
  if (fd.get('quote_date')) fd.set('quote_date', String(fd.get('quote_date')).replace(/\//g, '-'));
  lineFields(fd);
  fetch($('frm').action, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 200 && x.j.redirect) { submitting = true; location.href = x.j.redirect; return; }
      submitting = false; busy(false);
      if (x.s === 422 && x.j.errors) { showServerErrors(x.j.errors); return; }
      banner(x.s === 419 ? 'انتهت صلاحية الصفحة. انسخ ما تحتاجه ثم حدّث الصفحة وأعد المحاولة.' : esc((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.'));
    }).catch(function () { submitting = false; busy(false); banner('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); });
}
function save() {
  if (submitting || !validate()) return;
  var t = totals();
  GkUi.confirm((CFG.editing ? 'ستُحفظ تعديلات العرض بإجمالي ' : 'سيُحفظ العرض بإجمالي ') + f(t.tot) + ' ر.س (' + t.w.toFixed(3) + ' جم). لا يؤثر على المخزون.', { title: CFG.editing ? 'حفظ التعديل' : 'حفظ عرض السعر', ok: 'حفظ', cancel: 'رجوع', tone: 'info' }).then(function (ok) { if (ok) send(); else q.focus(); });
}
function dirty() { if (CFG.editing) return false; return L.length > 0 || !!$('d-party').value || !!$('d-note').value || !!$('d-wn').value; }
function leave() {
  if (!dirty() || submitting) { location.href = CFG.editing ? CFG.show : CFG.url.index; return; }
  GkUi.confirm('لم يُحفظ عرض السعر. سيُتجاهل ما أدخلته.', { title: 'تجاهل التغييرات؟', ok: 'نعم، تجاهل', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } });
}
window.addEventListener('pageshow', function (e) { if (e.persisted) submitting = false; });
window.addEventListener('beforeunload', function (e) { if (dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });
/* المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) */
function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (x) { return x.url === V2.currentUrl(); }); $('favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('bFav').classList.toggle('is-on', on); }
$('bFav').addEventListener('click', function () {
  if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (x) { return x.url === V2.currentUrl(); });
  if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'عرض سعر جديد' }); GkUi.toast('أُضيفت إلى المفضلة'); }
  V2.save('v2.fav.' + V2.ws, list); paintFav();
});
paintFav();
$('bSave').addEventListener('click', save);
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });

/* ---- المفاتيح ---- */
function dlgOpen() { return !!($('dlgCust') && !$('dlgCust').hidden); }
document.addEventListener('keydown', function (e) {
  if (e.isComposing) return;
  var k = e.key, mod = e.ctrlKey || e.metaKey;
  if (GkUi.dialogOpen()) return;
  if ($('dlgCust') && !$('dlgCust').hidden) { if (k === 'Escape') { e.preventDefault(); $('nc-close').click(); } else if (mod && e.code === 'KeyS') { e.preventDefault(); if (!$('nc-save').disabled) $('fCust').requestSubmit(); } return; }
  if (mod && e.code === 'KeyS') { e.preventDefault(); save(); return; }
  if (e.altKey && k === '1' && !CFG.partyLocked) { e.preventDefault(); setKind('registered'); return; }
  if (e.altKey && k === '2' && !CFG.partyLocked) { e.preventDefault(); setKind('walk_in'); return; }
  if (k === 'F4') { e.preventDefault(); openList(); return; }
  if (k === 'F7' || k === 'Insert') { e.preventDefault(); q.focus(); return; }
  if (k === 'Escape') { if (!dd.hidden) { closeList(); e.preventDefault(); return; } if (!cd.hidden) { cd.hidden = true; e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);

GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button',
  modal: function () { return dlgOpen() || GkUi.dialogOpen(); },
  enter: function (e, el) {
    if (el === q && !e.shiftKey) return searchEnter();
    if (el === cu && !cd.hidden && pres.length) { var c = pres[pact >= 0 ? pact : 0]; setParty(c.id, c.name, c.number); return true; }
    return false;
  },
  arrow: function (e, el, dir) {
    if (el === q && dir === 'up' && !actTouched) { closeList(); return false; } /* سهم فوق دون اختيار من القائمة ينقل للحقل الذي فوق */
    if (el === q && !dd.hidden && results.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); moveAct(dir === 'down' ? 1 : -1); return true; }
    if (el === cu && !cd.hidden && pres.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); pact = Math.max(0, Math.min(pres.length - 1, pact + (dir === 'down' ? 1 : -1))); drawParty(); return true; }
    return false;
  }
});

/* ---- تهيئة ---- */
if (CFG.editing) {
  var H = CFG.head; L = CFG.lines.map(function (x) {
    /* عمود المصنعية ظاهر: نُبقي المصنعية المخزّنة (= السعر − الوزن × سعر الجرام) حتى لا يتغيّر سعر الجرام عند إعادة الحفظ */
    var fee = (!CFG.hideMk && num(x.r) > 0) ? Math.max(0, r2(num(x.p) - r2(num(x.w) * num(x.r)))) : 0;
    return { u: uid++, id: x.id, cat: String(x.cat), d: x.d || '', w: x.w, s: x.s || '', m: fee > 0 ? String(fee) : '', p: x.p, min: x.min, locked: x.locked };
  });
  $('d-date').value = H.date; $('d-pay').value = H.pay || ''; $('d-note').value = H.notes || '';
  $('d-wn').value = H.wn || ''; $('d-wp').value = H.wp || ''; $('d-wit').value = H.wit || ''; $('d-win').value = H.win || ''; $('d-wtx').checked = H.wtx;
  $('d-wtn').value = H.wtn || ''; $('d-wcr').value = H.wcr || ''; $('d-wad').value = H.wad || '';
  if (H.wtx || H.wit || H.win) $('natBox').open = true;
  kind = H.kind; setKind(H.kind, true); if (H.party) setParty(H.party, H.partyName, '');
  if (CFG.partyLocked) { document.querySelectorAll('#kSeg button').forEach(function (b) { b.disabled = true; }); ['d-cu', 'd-wn', 'd-wp', 'd-wit', 'd-win', 'd-wtx', 'd-wtn', 'd-wcr', 'd-wad'].forEach(function (i) { $(i).disabled = true; }); }
} else { setKind('walk_in', true); }
render();
});
</script>
@endpush
