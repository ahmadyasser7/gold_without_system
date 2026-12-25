{{-- V2 «إنشاء سند أمانة» — مبنية من docs/design-proposals/consignments/create/A-2-create-frame.html على v2.layouts.gk.
     تُرسل إلى quotations.store بنفس أسماء الحقول القديمة (party_id, valid_until, gold_rate_sar, tax_mode, notes, lines[i][jewelry_item_id|unit_price])
     بـfetch: أخطاء 422 تُعرض داخل الصفحة، والنجاح يحوّل لصفحة السند. تُحمَّل تلقائيًا بدل quotations.create لمستخدمي V2.
     السند حجز فقط: لا قيد محاسبي ولا مسودة؛ الحالة تبدأ «مُصدر». --}}
@extends('v2.layouts.gk')

@php
    // تعديل سند قائم: نفس الصفحة (المتغيّر $quotation يأتي من QuotationController@edit).
    $editing = isset($quotation) && $quotation instanceof \App\Models\Quotation;
    $headerOnly = $editing && ($editMode ?? 'full') === 'header';
@endphp
@section('title', $editing ? 'تعديل سند أمانة '.$quotation->quotation_no : 'سند أمانة جديد')

@php
    $settings = \App\Models\Setting::current();
    $defaultTax = in_array($settings->sales_default_tax_mode, ['none', 'exclusive', 'inclusive'], true) ? $settings->sales_default_tax_mode : 'exclusive';
    $oldTax = old('tax_mode', $editing ? $quotation->tax_mode : $defaultTax);
    $canProfit = current_employee_can_route('quotations.profit');
    $custLocked = $editing && ($headerOnly || !empty($linked['invoice']) || ($linked['returns']->isNotEmpty()));
    $canImport = current_employee_can_route('quotations.import.upload');
    $canTemplate = current_employee_can_route('quotations.import.template');
    $canAddCustomer = current_employee_can_route('customers.store');

    // الأسطر الابتدائية: (1) استيراد بالجلسة (المسار القديم) من الكنترولر، (2) old() بعد فشل تحقق غير JSON
    $initial = [];
    foreach (($initialItems ?? []) as $it) {
        $initial[] = [
            'id' => $it['id'], 'code' => $it['item_code'] ?? '', 'name' => $it['name'] ?? '', 'karat' => $it['karat'] ?? '',
            'w' => (float) str_replace(',', '', (string) ($it['weight_g'] ?? 0)), 'cur' => (float) ($it['sell_price'] ?? 0),
            'cost' => (float) ($it['cost'] ?? 0), 'cond' => $it['condition'] ?? 'new', 'pr' => (float) ($it['unit_price'] ?? $it['sell_price'] ?? 0),
        ];
    }
    if ($editing && empty($initial)) {
        $initial = $editLines;
    }
    if (empty($initial) && is_array(old('lines'))) {
        $oldIds = collect(old('lines'))->pluck('jewelry_item_id')->filter()->all();
        $oldItems = $oldIds ? \App\Models\JewelryItem::with('category')->whereIn('id', $oldIds)->get()->keyBy('id') : collect();
        foreach (old('lines') as $ol) {
            if ($oi = $oldItems->get($ol['jewelry_item_id'] ?? 0)) {
                $initial[] = ['id' => $oi->id, 'code' => $oi->item_code, 'name' => $oi->name ?: optional($oi->category)->name, 'karat' => $oi->karat,
                    'w' => (float) $oi->weight_g, 'cur' => (float) $oi->sell_price, 'cost' => (float) $oi->cost, 'cond' => $oi->condition, 'pr' => (float) ($ol['unit_price'] ?? $oi->sell_price)];
            }
        }
    }
    $oldParty = old('party_id') ? \App\Models\Customer::find(old('party_id')) : ($editing ? $quotation->customer : null);

    $cfg = [
        'editing' => $editing, 'headerOnly' => $headerOnly, 'canProfit' => $canProfit, 'custLocked' => $custLocked,
        'initial' => $initial,
        'party' => $oldParty ? ['id' => $oldParty->id, 'name' => $oldParty->name, 'number' => $oldParty->number] : null,
        'url' => [
            'items' => route('items.search'), 'customers' => route('customers.search'), 'gold' => route('gold-price.current'),
            'index' => $editing ? route('quotations.show', $quotation) : route('quotations.index'), 'profit' => null, 'import' => $canImport ? route('quotations.import.upload') : null,
            'template' => $canTemplate ? route('quotations.import.template') : null,
        ],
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
.gk-root .ui-date__chev{display:none}
.gk-root .ui-field--date .ui-date .ui-input.ui-date__text{padding-left:44px!important;padding-right:10px}
.gk-root .ui-field--date .ui-date__btn{left:4px}
.fsa-bar{position:static}@media (min-height:900px){.fsa-bar{position:sticky;bottom:0}}
.fsa-wrap{min-height:150px}
.fsa-hint b{font-weight:500}
.pc-sum{font-size:12px;color:var(--c-muted)}
.sv-dlg{position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.35);display:flex;align-items:center;justify-content:center}
.sv-dlg[hidden]{display:none}
.sv-pick{position:relative}
.sv-pick .fsa-dd{position:absolute;inset-inline:0;top:100%;z-index:30}
.qt-grid td{vertical-align:middle}
.qt-grid tr.is-err td{background:var(--c-danger-tint)}
.qt-grid .is-invalid{border-color:var(--c-danger)!important}
.qt-price{width:100%;min-width:0}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
    <div class="cmp-bar">
        <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('quotations.index') }}" class="cmp-bar__page">سندات الأمانة</a>
        <div class="cmp-bar__tools" id="cmp-bar-tools">
            <div class="cbt cbt--page">
                <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
                <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $editing ? 'تعديل سند أمانة '.$quotation->quotation_no : 'سند أمانة جديد' }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $editing ? 'تعديل' : 'جديد' }}</span></h1></div>
                <span class="cbt__sp"></span>
                <div class="ui-page-header__actions cbt__acts">
                    @if ($canProfit)<button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bProfit" title="ربح السند (Ctrl+Q)"><i data-ic="pos" data-s="15" data-w="1.8"></i>الربح <kbd class="p3-kbd" dir="ltr">Ctrl+Q</kbd></button>@endif
                    <a href="{{ $editing ? route('quotations.show', $quotation) : route('quotations.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
                    <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="{{ $editing ? 'حفظ التعديلات (Ctrl+S)' : 'حفظ وحجز القطع (Ctrl+S)' }}"><i data-ic="doc" data-s="15" data-w="1.8"></i>{{ $editing ? 'حفظ التعديلات' : 'حفظ وحجز القطع' }} <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
                </div>
            </div>
        </div>
    </div>
</nav>
@endsection

@section('gk_keys')
    <span><kbd dir="ltr">F4</kbd> كل الأصناف</span>
    <span><kbd dir="ltr">Insert</kbd> بحث قطعة</span>
    <span><kbd dir="ltr">Ctrl+S</kbd> {{ $editing ? 'حفظ التعديلات' : 'حفظ وحجز' }}</span>
    @if ($canProfit)<span><kbd dir="ltr">Ctrl+Q</kbd> ربح السند</span>@endif
    <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
@endsection

@section('gk_main')
<div class="cmp-sub p3e-page">
    <div id="banner">
        @if ($errors->any())
            <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> {{ $errors->first() }}@if ($errors->count() > 1) <small>(+{{ $errors->count() - 1 }} أخرى)</small>@endif</p></div>
        @elseif (session('error'))
            <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>{{ session('error') }}</p></div>
        @elseif (session('warning'))
            <div class="erp-banner erp-banner--alert" role="status"><i data-ic="info" data-s="18"></i><p>{{ session('warning') }}</p></div>
        @endif
    </div>
    @if ($editing)
        @php $nLinked = $linked['returns']->count() + ($linked['invoice'] ? 1 : 0); @endphp
        @if ($nLinked > 0 || $headerOnly || $releasedCount > 0)
        <div class="erp-banner" id="linkedBanner" role="status" style="display:flex;align-items:flex-start;gap:8px;height:auto;max-height:none;overflow:visible;padding:6px 12px;margin-bottom:4px;border:1px solid #e0b252;background:#fff8e6;color:#7a5200;border-radius:4px"><i data-ic="info" data-s="18"></i><p style="margin:0;color:inherit">
            @if ($nLinked > 0)<b>تنبيه: السند مرتبط بـ{{ $nLinked }} مستند</b> — @if ($linked['invoice']) فاتورة بيع <a class="dv-lnk" href="{{ route('sales-invoices.show', $linked['invoice']) }}" target="_blank">{{ $linked['invoice']->invoice_no }}</a>@endif @foreach ($linked['returns'] as $r) مرتجع أمانة <a class="dv-lnk" href="{{ route('quotation-returns.show', $r) }}" target="_blank">{{ $r->return_no }}</a>@if (!$loop->last)،@endif @endforeach. التعديل مسموح ويُسجَّل في سجل السند، لكن لا تتغيّر المستندات المرتبطة تلقائيًا. @endif
            @if ($headerOnly) <b>السند {{ $quotation->status === 'converted' ? 'محوَّل لفاتورة' : 'ملغى' }}:</b> يمكن تعديل صالح حتى وسعر الذهب والملاحظات فقط؛ القطع والعميل ونوع الضريبة مقفلة. @endif
            @if ($releasedCount > 0) {{ $releasedCount }} قطعة محرَّرة بمرتجع أمانة (لا تظهر هنا ولا تتأثر بالتعديل). @endif
        </p></div>
        @endif
    @endif

    <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ $editing ? route('quotations.update', $quotation) : route('quotations.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div id="hid"></div>
        <input type="hidden" name="party_id" id="h-party" value="{{ old('party_id') }}">

        <section class="ui-card fsa-card" aria-label="بيانات سند الأمانة">
            <div class="p3e-grid fsa-head">
                <div class="fsa-c-cust fsa-cust">
                    <div class="p3-addrow">
                        <div class="ui-field sv-pick"><label for="d-party" class="ui-field__label">العميل *</label>
                            <div class="ui-field__control"><input id="d-party" class="ui-input ease" autocomplete="off" @if ($custLocked) disabled title="لا يمكن تغيير العميل: السند مرتبط بمستندات أو مقفل" @endif role="combobox" aria-expanded="false" aria-controls="d-partydd" placeholder="ابحث بالاسم أو رقم العميل..."></div>
                            <div class="fsa-dd" id="d-partydd" role="listbox" hidden></div>@include('v2.partials._party-info')<div id="partyInfo" class="fsa-pinfo" role="status" hidden></div></div>
                        @if ($canAddCustomer)
                        <a class="ui-btn ui-btn--soft ui-btn--sm p3-addrow__btn" data-nav-stop href="{{ route('customers.index') }}" target="_blank" rel="noopener" aria-label="إضافة عميل" title="إضافة عميل (صفحة العملاء بتبويب جديد)"><i data-ic="plus" data-s="18" data-w="2"></i></a>
                        @endif
                    </div>
                </div>
                <div class="ui-field ui-field--date fsa-m-s"><label for="d-until" class="ui-field__label">صالح حتى</label><input id="d-until" name="valid_until" class="ui-input mono ease" value="{{ str_replace('-', '/', old('valid_until', $editing ? ($quotation->valid_until?->format('Y-m-d') ?? '') : now()->addDays(7)->format('Y-m-d'))) }}" type="text" data-date></div>
            </div>
            <div class="p3e-grid fsa-more">
                <div class="ui-field fsa-m-s"><label for="d-gold" class="ui-field__label">سعر الذهب وقت الحجز (ر.س/جم)</label><div class="ui-field__control"><input id="d-gold" name="gold_rate_sar" class="ui-input mono ease" dir="ltr" inputmode="decimal" value="{{ old('gold_rate_sar', $editing ? $quotation->gold_rate_sar : '') }}"></div></div>
                <div class="ui-field fsa-m-s"><label for="d-tax" class="ui-field__label">نوع الضريبة *</label>
                    <div class="ui-field__control"><select id="d-tax" name="tax_mode" class="ui-input ease" @if ($headerOnly) disabled @endif>
                        <option value="none" @selected($oldTax === 'none')>بدون ضريبة</option>
                        <option value="exclusive" @selected($oldTax === 'exclusive')>+ ضريبة 15% (غير شامل)</option>
                        <option value="inclusive" @selected($oldTax === 'inclusive')>شامل الضريبة (15%)</option>
                    </select></div></div>
                <div class="fsa-m-w"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
                    <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000" value="{{ old('notes', $editing ? $quotation->notes : '') }}"></div></div></div>
            </div>
        </section>

        <section class="ui-card fsa-items" aria-label="القطع">
            <div class="fsa-tools p1c-tools">
                <div class="ui-field sv-pick" style="flex:1 1 360px;max-width:520px"><div class="ui-field__control"><input id="d-search" class="ui-input ease" @if ($headerOnly) disabled @endif autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-results" aria-label="بحث عن قطعة" placeholder="ابحث بالكود أو الرقم الإضافي أو اسم القطعة (قطع في المخزون فقط)…"></div>
                    <div class="fsa-dd fsa-dd--price" id="d-results" role="listbox" hidden></div></div>
                @if ($canImport)
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bImport" @if ($headerOnly) disabled @endif><i data-ic="upload" data-s="18" data-w="2"></i>استيراد من Excel</button>
                @endif
                <span class="pc-sum" id="lineInfo"></span>
            </div>
            <div class="ui-table-wrap fsa-wrap">
                <table class="ui-table p3-lines fsa-grid qt-grid">
                    <thead><tr><th class="fsa-n">#</th><th style="width:120px">كود القطعة</th><th class="p3-wrap">القطعة</th><th class="fsa-c" style="width:70px">العيار</th><th class="fsa-c" style="width:90px">الوزن (جم)</th><th class="fsa-c" style="width:110px">سعر القطعة الحالي</th><th class="fsa-c" style="width:140px">السعر المتفق عليه *</th><th class="fsa-x" style="width:60px"></th></tr></thead>
                    <tbody id="tbLines"></tbody>
                    <tbody><tr class="fsa-entry"><td class="fsa-n" id="nextNo">1</td><td colspan="7" class="fsa-hint" id="hint">ابحث عن قطعة وأضفها (Enter)، أو استورد القطع من ملف Excel بالكود أو الرقم الإضافي. تُحجز القطع للعميل عند الحفظ.</td></tr></tbody>
                </table>
            </div>
        </section>

        <section class="ui-card p3e-bar fsa-bar" aria-label="الإجماليات">
            <div class="fsa-pay">
                <div class="fsa-pay__grp"><span class="fsa-pay__lbl">الحجز</span><span class="pc-sum" style="color:var(--c-ink)">تُحجز القطع للعميل بلا فاتورة ولا قيد محاسبي حتى التحويل</span></div>
                <span class="fsa-sp"></span>
                <dl class="fsa-tot">
                    <div><dt>عدد القطع</dt><dd class="mono" id="tCnt">0</dd></div>
                    <div><dt>المجموع الفرعي</dt><dd class="mono" id="tSub">0.00</dd></div>
                    <div><dt id="tVatL">الضريبة</dt><dd class="mono" id="tVat">0.00</dd></div>
                </dl>
                <span class="fsa-sep"></span>
                <div class="fsa-grand"><small>الإجمالي</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
            </div>
        </section>
    </form>
</div>

@if ($canProfit)
    @include('v2.quotations._profit')
@endif

{{-- حوار الاستيراد (إرسال fetch إلى مسار الاستيراد الحالي؛ تُضاف القطع المطابقة للجدول، وغير المطابقة تُعرض بقائمة تخطٍّ) --}}
@if ($canImport)
<div id="dlgImp" class="sv-dlg" role="dialog" aria-modal="true" aria-label="استيراد قطع من Excel" hidden>
    <div class="ui-card" style="width:460px;max-width:94vw;padding:12px 14px;display:grid;gap:10px;background:#fff">
        <div style="display:flex;align-items:center;gap:8px"><b style="font-size:14px">استيراد قطع من Excel</b><span style="flex:1"></span><kbd class="p3-kbd" dir="ltr">Esc</kbd></div>
        <p class="cmp-sub__hint" style="margin:0">تُضاف القطع المطابقة إلى السند للمراجعة قبل الحفظ؛ غير المطابقة تُعرض بقائمة تخطٍّ.</p>
        <div class="ui-field"><label for="i-type" class="ui-field__label">المُعرِّف في الملف</label><select id="i-type" class="ui-input"><option value="item_code">كود القطعة</option><option value="extra_number">الرقم الإضافي</option></select></div>
        <div class="ui-field"><label for="i-file" class="ui-field__label">ملف Excel</label><input id="i-file" type="file" accept=".xlsx,.xls" class="ui-input"></div>
        @if ($canTemplate)<a id="i-tpl" href="{{ route('quotations.import.template', ['identifier_type' => 'item_code']) }}" class="cmp-sub__hint" style="margin:0">تحميل نموذج الملف</a>@endif
        <div id="iErr" class="erp-banner erp-banner--alert" role="alert" hidden></div>
        <div style="display:flex;gap:6px"><button type="button" class="ui-btn ui-btn--primary ui-btn--sm" id="iOk">استيراد <kbd class="p3-kbd" dir="ltr">Enter</kbd></button><button type="button" class="ui-btn ui-btn--plain ui-btn--sm" id="iNo">رجوع <kbd class="p3-kbd" dir="ltr">Esc</kbd></button></div>
    </div>
</div>
@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
var CFG = @json($cfg);
var $ = function (i) { return document.getElementById(i); };
var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
var f = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
var L = [], submitting = false;
var q = $('d-search'), dd = $('d-results'), act = -1, results = [], ctl = null;

function taxMode() { return $('d-tax').value; }
function calc(l) { /* نفس SalesLineTaxCalculator (تقدير للعرض؛ الخادم هو المرجع): المستعمل تُحسب ضريبته على هامش الربح فقط */
  var price = round2(l.pr), base = l.cond === 'used' ? Math.max(0, price - (l.cost || 0)) : price, m = taxMode();
  if (m === 'none') return { sub: price, tax: 0, tot: price };
  if (m === 'inclusive') { var tax = round2(base - round2(base / 1.15)); return { sub: round2(price - tax), tax: tax, tot: price }; }
  var t = round2(base * 0.15); return { sub: price, tax: t, tot: round2(price + t) };
}
function render() {
  var h = '', sub = 0, vat = 0, tot = 0;
  L.forEach(function (l, i) {
    var c = calc(l); sub += c.sub; vat += c.tax; tot += c.tot;
    h += '<tr data-i="' + i + '"' + (l.err && l.err.length ? ' class="is-err" title="' + esc(l.err[0]) + '"' : '') + '><td class="fsa-n">' + (i + 1) + '</td><td class="mono">' + esc(l.code) + '</td><td class="p3-wrap">' + esc(l.name) + '</td><td class="fsa-c mono">' + esc(l.karat || '—') + '</td><td class="fsa-c mono">' + (l.w ? Number(l.w).toFixed(3) : '—') + '</td><td class="fsa-c mono">' + f(l.cur || 0) + '</td>'
      + '<td class="fsa-c"><input class="ui-input p3-price mono qt-price' + (l.bad ? ' is-invalid' : '') + '" inputmode="decimal" value="' + (l.pr === '' ? '' : l.pr) + '" data-f="pr" aria-label="السعر المتفق عليه"' + (l.lp ? ' disabled title="' + esc(l.why || '') + '"' : '') + '></td>'
      + (l.lr ? '<td class="is-del fsa-x"><span class="pc-sum" title="' + esc(l.why || 'مقفل') + '" style="cursor:help">مقفل</span></td></tr>' : '<td class="is-del fsa-x"><button class="ui-btn ui-btn--plain" type="button" data-del="' + i + '" aria-label="حذف"><i data-ic="x" data-s="14" data-w="1.8"></i></button></td></tr>');
  });
  $('tbLines').innerHTML = h; try { ghyIcons($('tbLines')); } catch (e) {}
  $('nextNo').textContent = L.length + 1; $('hint').style.visibility = L.length ? 'hidden' : 'visible';
  $('tCnt').textContent = L.length; $('tSub').textContent = f(sub); $('tVat').textContent = f(vat); $('tTot').textContent = f(tot);
  $('tVatL').textContent = taxMode() === 'none' ? 'الضريبة' : 'الضريبة 15%';
  $('lineInfo').textContent = L.length ? L.length + ' قطعة' : '';
}

/* ===== بحث القطع (المخزون فقط) ===== */
function fetchItems(term, list, cb) {
  var u = CFG.url.items + '?q=' + encodeURIComponent(term) + (list ? '&list=1' : '') + '&status=in_stock';
  if (ctl) ctl.abort(); ctl = new AbortController();
  fetch(u, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: ctl.signal }).then(function (r) { return r.json(); }).then(cb).catch(function () {});
}
function drawList() {
  var h = '<div class="fsa-dd__h"><span>رقم القطعة</span><span>الاسم</span><span class="fsa-c">الوزن</span><span class="fsa-c">السعر</span></div>';
  results.forEach(function (x, i) { h += '<button class="p3-pick__item fsa-dd__i' + (i === act ? ' is-on' : '') + '" type="button" role="option" data-k="' + i + '"><span class="mono">' + esc(x.item_code) + '</span><span class="fsa-dd__nm">' + esc(x.name || x.category || '') + '</span><span class="fsa-c mono">' + esc(x.weight_g || '—') + '</span><span class="mono fsa-dd__p">' + f(x.sell_price || 0) + '</span></button>'; });
  if (!results.length) h += '<div class="p3-pick__add" role="status"><p>' + (q.value.trim() ? 'لا نتائج تطابق «' + esc(q.value) + '» (قطع في المخزون فقط).' : 'اكتب للبحث.') + '</p></div>';
  h += '<div class="fsa-dd__f"><span><kbd class="p3-kbd" dir="ltr">↑</kbd><kbd class="p3-kbd" dir="ltr">↓</kbd> تنقّل</span> <span><kbd class="p3-kbd" dir="ltr">Enter</kbd> اختيار</span> <span><kbd class="p3-kbd" dir="ltr">Esc</kbd> إغلاق</span></div>';
  dd.innerHTML = h; dd.hidden = false; q.setAttribute('aria-expanded', 'true');
}
function closeList() { dd.hidden = true; act = -1; q.setAttribute('aria-expanded', 'false'); }
function runSearch(list) { var s = q.value.trim(); if (!s && !list) { closeList(); return; } fetchItems(s, list, function (r) { results = r || []; act = results.length ? 0 : -1; if (document.activeElement === q || list) drawList(); }); }
function addItem(x, silent) {
  if (L.some(function (l) { return l.id == x.id; })) { if (!silent) GkUi.toast('القطعة مضافة مسبقًا'); return false; }
  L.push({ id: x.id, code: x.item_code, name: x.name || x.category || '', karat: x.karat, w: parseFloat(String(x.weight_g || 0).replace(/,/g, '')) || 0, cur: +x.sell_price || 0, cost: +x.cost || 0, cond: x.condition || 'new', pr: +(x.unit_price != null ? x.unit_price : x.sell_price) || 0 });
  return true;
}
function pick(i) { var x = results[i]; if (!x) return; if (addItem(x)) { q.value = ''; closeList(); render(); focusPrice(L.length - 1); } }
function focusPrice(i) { var e = document.querySelector('#tbLines tr[data-i="' + i + '"] [data-f="pr"]'); if (e) { e.focus(); try { e.select(); } catch (_) {} } }
var actTouched = false;
function searchEnter() {
  var s = q.value.trim();
  if (!s && !actTouched) { closeList(); return false; } // Enter بلا كتابة ولا سهم: لا اختيار تلقائي؛ ينتقل للتالي
  if (dd.hidden || !results.length) {
    if (s) { fetchItems(s, false, function (r) { r = r || []; var ex = r.filter(function (x) { return [x.item_code, x.extra_number, x.model_number].indexOf(s) > -1; })[0] || (r.length === 1 ? r[0] : null); if (ex) { if (addItem(ex)) { q.value = ''; render(); focusPrice(L.length - 1); } } else { results = r; act = r.length ? 0 : -1; drawList(); } }); return true; }
    return false;
  }
  pick(act >= 0 ? act : 0); return true;
}
q.addEventListener('input', function () { act = -1; actTouched = false; runSearch(false); });
q.addEventListener('focus', function () { actTouched = false; if (q.value) runSearch(false); });
q.addEventListener('blur', function () { setTimeout(closeList, 150); });
dd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-k]'); if (b) { e.preventDefault(); pick(+b.dataset.k); } });
function moveAct(d) { if (!results.length) return; actTouched = true; act = Math.max(0, Math.min(results.length - 1, (act < 0 ? 0 : act) + d)); drawList(); var on = dd.querySelector('.is-on'); if (on && on.scrollIntoView) on.scrollIntoView({ block: 'nearest' }); }

$('tbLines').addEventListener('input', function (e) {
  var t = e.target, tr = t.closest('tr'); if (!tr || t.dataset.f !== 'pr') return;
  var l = L[tr.dataset.i]; l.pr = parseFloat(String(t.value).replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/٫/g, '.').replace(/,/g, '')) || 0; l.bad = false;
  var raw = t.value, pos = t.selectionStart, i = tr.dataset.i; render();
  var n = document.querySelector('tr[data-i="' + i + '"] [data-f="pr"]'); if (n) { n.focus(); if (n.value !== raw && parseFloat(n.value) === (parseFloat(String(raw).replace(/,/g, '')) || 0)) n.value = raw; try { n.setSelectionRange(pos, pos); } catch (_) {} }
});
$('tbLines').addEventListener('click', function (e) { var b = e.target.closest('[data-del]'); if (b) { L.splice(+b.dataset.del, 1); render(); } });
$('d-tax').addEventListener('change', render);

/* ===== العميل ===== */
var pq = $('d-party'), pd = $('d-partydd'), pres = [], pact = -1, pt;
function setParty(id, name, num) { $('h-party').value = id || ''; pq.value = name ? (num ? num + ' — ' + name : name) : ''; pd.hidden = true; pq.setAttribute('aria-expanded', 'false'); if (window.partyInfoLoad) partyInfoLoad($('partyInfo'), id ? 'customer' : null, id); }
function drawParty() {
  var h = '<div class="fsa-dd__h"><span>الرقم</span><span>الاسم</span><span></span><span></span></div>';
  pres.forEach(function (c, i) { h += '<button class="p3-pick__item fsa-dd__i' + (i === pact ? ' is-on' : '') + '" type="button" role="option" data-c="' + i + '"><span class="mono">' + esc(c.number || '') + '</span><span class="fsa-dd__nm">' + esc(c.name) + '</span><span></span><span></span></button>'; });
  if (!pres.length) h += '<div class="p3-pick__add" role="status"><p>لا عملاء يطابقون «' + esc(pq.value) + '».</p></div>';
  pd.innerHTML = h; pd.hidden = false; pq.setAttribute('aria-expanded', 'true');
}
pq.addEventListener('input', function () {
  $('h-party').value = ''; if (window.partyInfoLoad) partyInfoLoad($('partyInfo'), null); clearTimeout(pt); var s = pq.value.trim(); if (!s) { pd.hidden = true; return; }
  pt = setTimeout(function () { fetch(CFG.url.customers + '?q=' + encodeURIComponent(s), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { pres = r || []; pact = pres.length ? 0 : -1; drawParty(); }); }, 200);
});
pd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-c]'); if (b) { e.preventDefault(); var c = pres[+b.dataset.c]; setParty(c.id, c.name, c.number); } });
pq.addEventListener('blur', function () { setTimeout(function () { pd.hidden = true; }, 120); });

/* ===== الاستيراد (داخل الصفحة: تُضاف القطع المطابقة ولا يضيع ما أُدخل) ===== */
function impOpen() { $('iErr').hidden = true; $('dlgImp').hidden = false; $('i-type').focus(); }
function impClose() { $('dlgImp').hidden = true; if ($('bImport')) $('bImport').focus(); }
if ($('bImport')) {
  $('bImport').onclick = impOpen; $('iNo').onclick = impClose;
  if ($('i-tpl')) $('i-type').addEventListener('change', function () { $('i-tpl').href = $('i-tpl').href.split('?')[0] + '?identifier_type=' + this.value; });
  $('iOk').onclick = function () {
    var file = $('i-file').files[0]; function showErr(m) { $('iErr').innerHTML = '<p style="margin:0"><b>' + esc(m) + '</b></p>'; $('iErr').hidden = false; }
    if (!file) { showErr('اختر ملف Excel'); return; }
    var fd = new FormData(); fd.append('identifier_type', $('i-type').value); fd.append('excel_file', file); fd.append('_token', document.querySelector('#frm input[name=_token]').value); $('iOk').disabled = true;
    fetch(CFG.url.import, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (!x.ok) { showErr((x.j.errors ? Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0] : x.j.message) || 'تعذّر الاستيراد'); return; }
        var added = 0; (x.j.lines || []).forEach(function (ln) { if (addItem(ln, true)) added++; });
        $('dlgImp').hidden = true; $('i-file').value = ''; render();
        var sk = x.j.skipped || [];
        appToast('تم استيراد ' + added + ' قطعة من الملف' + (sk.length ? ' — وتجاهل ' + sk.length + ' صف' : ' — راجعها قبل الحفظ'), 3000);
        if (sk.length) $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="status"><i data-ic="info" data-s="18"></i><p><b>صفوف متجاهَلة:</b> ' + esc(sk.slice(0, 6).map(function (s) { return 'صف ' + s.row + ' («' + s.identifier + '»): ' + s.reason; }).join(' — ')) + (sk.length > 6 ? ' …' : '') + '</p></div>', (window.ghyIcons && ghyIcons($('banner')));
      }).catch(function () { showErr('تعذّر الاتصال بالخادم أو قراءة الملف.'); }).then(function () { $('iOk').disabled = false; });
  };
}

/* ===== التحقق والحفظ ===== */
function clearErr() { document.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); e.removeAttribute('aria-invalid'); }); document.querySelectorAll('.ui-field__error').forEach(function (e) { e.remove(); }); L.forEach(function (l) { l.err = []; l.bad = false; }); $('banner').innerHTML = ''; }
function mark(el, msg) { var fl = el.closest('.ui-field'); if (fl) { fl.classList.add('is-invalid'); var m = document.createElement('span'); m.className = 'ui-field__error'; m.textContent = msg; fl.appendChild(m); } else el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); }
function banner(msg) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>' + msg + '</p></div>'; try { ghyIcons($('banner')); } catch (e) {} window.scrollTo(0, 0); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, msg) { if (el) mark(el, msg); er.push(msg); first = first || el; }
  if (!$('h-party').value) bad(pq, 'اختر العميل');
  if (!CFG.headerOnly && !L.length) { er.push('أضف قطعة واحدة على الأقل للسند قبل الحفظ.'); first = first || q; }
  L.forEach(function (l, i) { if (!(l.pr >= 0) || l.pr === '' || l.pr == null) { l.bad = true; er.push('السطر ' + (i + 1) + ': السعر المتفق عليه مطلوب'); } });
  if (er.length) { render(); banner('<b>تعذّر الحفظ.</b> ' + esc(er[0]) + (er.length > 1 ? ' <small>(+' + (er.length - 1) + ' أخرى)</small>' : '')); if (first && first.focus) first.focus(); }
  return er.length === 0;
}
function hi(name, v) { return '<input type="hidden" name="' + name + '" value="' + esc(v) + '">'; }
function build() { var h = ''; if (!CFG.headerOnly) L.forEach(function (l, i) { h += hi('lines[' + i + '][jewelry_item_id]', l.id) + hi('lines[' + i + '][unit_price]', round2(l.pr)); }); $('hid').innerHTML = h; }
var HDR = { party_id: 'd-party', valid_until: 'd-until', gold_rate_sar: 'd-gold', tax_mode: 'd-tax', notes: 'd-note' };
function showServerErrors(errs) {
  clearErr(); var msgs = [];
  Object.keys(errs).forEach(function (k) {
    var m = /^lines\.(\d+)\./.exec(k), msg = errs[k][0];
    if (m && L[+m[1]]) { var l = L[+m[1]]; l.err = l.err || []; l.err.push(msg); l.bad = true; msgs.push('السطر ' + (+m[1] + 1) + ': ' + msg); }
    else { msgs.push(msg); if (HDR[k] && $(HDR[k])) mark($(HDR[k]), msg); }
  });
  render(); banner('<b>تعذّر الحفظ.</b> ' + esc(msgs[0] || 'راجع الحقول المعلَّمة') + (msgs.length > 1 ? ' <small>(+' + (msgs.length - 1) + ' أخرى)</small>' : ''));
}
function busy(on) { $('bSave').disabled = on; document.body.style.cursor = on ? 'progress' : ''; }
/* الحفظ بـfetch: أخطاء 422 تُعرض داخل الصفحة فلا تضيع الأسطر؛ النجاح يحوّل لصفحة السند. */
function send() {
  if (submitting) return; submitting = true; build();
  var fd = new FormData($('frm')); ['valid_until'].forEach(function (n) { if (fd.get(n)) fd.set(n, String(fd.get(n)).replace(/\//g, '-')); });
  busy(true);
  fetch($('frm').action, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
    .then(function (x) {
      if (x.s === 200 && x.j.redirect) { submitting = true; location.href = x.j.redirect; return; }
      submitting = false; busy(false);
      if (x.s === 422 && x.j.errors) { showServerErrors(x.j.errors); return; }
      banner(x.s === 419 ? 'انتهت صلاحية الصفحة. انسخ ما تحتاجه ثم حدّث الصفحة وأعد المحاولة.' : esc((x.j && x.j.message) || 'تعذّر الحفظ، حاول مرة أخرى.'));
    }).catch(function () { submitting = false; busy(false); banner('تعذّر الاتصال بالخادم، حاول مرة أخرى.'); });
}
function save() { if (submitting || !validate()) return; send(); }
function snap() { return JSON.stringify([L.map(function (l) { return [l.id, round2(l.pr)]; }), $('h-party').value, $('d-until').value, $('d-gold').value, $('d-tax').value, $('d-note').value]); }
var SNAP0 = null;
function dirty() { return CFG.editing ? snap() !== SNAP0 : (L.length > 0 || !!$('h-party').value || !!$('d-note').value); }
function leave() { if (!dirty() || submitting) { location.href = CFG.url.index; return; } GkUi.confirm(CFG.editing ? 'توجد تعديلات غير محفوظة على هذا السند، وسيتم تجاهلها إن خرجت الآن.' : 'توجد بيانات غير محفوظة في هذا السند، وسيتم تجاهلها إن خرجت الآن.', { title: CFG.editing ? 'تجاهل التعديلات؟' : 'إلغاء السند؟', ok: 'إلغاء وخروج', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } }); }
$('bSave').onclick = save;
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
window.addEventListener('pageshow', function (e) { if (e.persisted) submitting = false; });
window.addEventListener('beforeunload', function (e) { if (dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });

/* ===== المفاتيح ===== */
document.addEventListener('keydown', function (e) {
  var k = e.key, mod = e.ctrlKey || e.metaKey;
  if (GkUi.dialogOpen() || (window.QtProfit && QtProfit.isOpen())) return;
  if ($('dlgImp') && !$('dlgImp').hidden) { if (k === 'Escape') { e.preventDefault(); impClose(); } else if (k === 'Enter' && !/^(SELECT|A)$/.test((e.target.tagName || ''))) { e.preventDefault(); $('iOk').click(); } return; }
  if (mod && e.code === 'KeyS') { e.preventDefault(); save(); return; }
  if (k === 'F4') { e.preventDefault(); q.focus(); runSearch(true); return; }
  if (k === 'F7' || k === 'Insert') { e.preventDefault(); q.focus(); return; }
  if (k === 'Escape') { if (!dd.hidden) { closeList(); e.preventDefault(); return; } if (!pd.hidden) { pd.hidden = true; e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);

GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button',
  modal: function () { return ($('dlgImp') && !$('dlgImp').hidden) || GkUi.dialogOpen() || (window.QtProfit && QtProfit.isOpen()); },
  enter: function (e, el) {
    if (el === q && !e.shiftKey) return searchEnter();
    if (el === pq && !pd.hidden && pres.length) { var c = pres[pact >= 0 ? pact : 0]; setParty(c.id, c.name, c.number); return true; }
    return false;
  },
  arrow: function (e, el, dir) {
    if (el === q && !dd.hidden && results.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); moveAct(dir === 'down' ? 1 : -1); return true; }
    if (el === pq && !pd.hidden && pres.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); pact = Math.max(0, Math.min(pres.length - 1, pact + (dir === 'down' ? 1 : -1))); drawParty(); return true; }
    return false;
  }
});

/* ===== تهيئة ===== */
CFG.initial.forEach(function (l) { L.push(l); });
if (CFG.party) setParty(CFG.party.id, CFG.party.name, CFG.party.number);
if (CFG.headerOnly) { q.placeholder = 'القطع مقفلة: السند ' + (CFG.editing ? 'محوَّل أو ملغى' : '') ; }
render();
SNAP0 = snap();
/* ربح السند Ctrl+Q: معاينة من الأسطر الحالية بنفس معادلة الخادم */
if (window.QtProfit && CFG.canProfit) {
  QtProfit.provider = function () { if (!L.length) return Promise.reject('أضف قطعة واحدة على الأقل لعرض الربح.'); return Promise.resolve(QtProfit.compute(L, taxMode())); };
  if ($('bProfit')) $('bProfit').addEventListener('click', function () { QtProfit.open(); });
}
});
</script>
@endpush
