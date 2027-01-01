{{-- V2 «إنشاء فاتورة البيع» — مبنية من docs/design-proposals/sales-invoices/create/A-2-create-frame.html على v2.layouts.gk.
     تُرسل إلى نفس sales-invoices.store بنفس أسماء الحقول (راجع IMPL-MAP.md). تُحمَّل تلقائيًا بدل sales-invoices.create لمستخدمي V2. --}}
@extends('v2.layouts.gk')

@section('title', isset($invoice) ? 'تعديل فاتورة بيع' : 'فاتورة بيع جديدة')

@php
    $noStock = current_workspace_is_no_stock();
    $weightWs = current_workspace_is_weight();
    $hideMk = (bool) (\App\Support\DocumentEditFeatures::all()['hide_manufacturing_fee'] ?? false);
    // اقتراحات «البيان»: أحدث البيانات المحفوظة سابقًا بسطور فواتير هذه المساحة (بلا تكرار) لإكمالها عند الكتابة.
    $descHints = collect();
    if ($noStock) {
        try {
            $descHints = \App\Models\SalesInvoiceLine::query()->whereNotNull('description')->where('description', '!=', '')
                ->orderByDesc('id')->limit(2000)->pluck('description')->map(fn ($d) => trim((string) $d))->filter()->unique()->take(200)->values();
        } catch (\Throwable) {
            $descHints = collect();
        }
    }
    $settings = \App\Models\Setting::current();
    $defaultTax = in_array($settings->sales_default_tax_mode, ['none', 'exclusive', 'inclusive'], true) ? $settings->sales_default_tax_mode : 'exclusive';
    if ($noStock) { // الوزن بدون مخزون: شامل أو مضافة فقط (الافتراضي شامل)، وعيار 24 بدون ضريبة دائمًا
        $defaultTax = in_array($settings->sales_default_tax_mode, ['exclusive', 'inclusive'], true) ? $settings->sales_default_tax_mode : 'inclusive';
    }
    $oldTax = old('tax_mode', $defaultTax);
    $identityLabels = \App\Support\IdentityTypes::labels();
    $canPost = current_employee_can_route('sales-invoices.post');
    $canImport = ! $noStock && current_employee_can_route('sales-invoices.import.upload');
    $canTemplate = current_employee_can_route('sales-invoices.import.template');

    // الأسطر الابتدائية: (1) استيراد/حجز من الكنترولر، (2) old() بعد فشل التحقق
    $initial = [];
    foreach (($initialItems ?? []) as $it) {
        $initial[] = [
            't' => 's', 'id' => $it['id'], 'code' => $it['item_code'] ?? '', 'name' => $it['name'] ?? '',
            'cost' => (float) ($it['cost'] ?? 0), 'cond' => $it['condition'] ?? 'new',
            'pr' => (float) ($it['unit_price'] ?? $it['sell_price'] ?? 0),
        ];
    }
    if (empty($initial) && is_array(old('lines'))) {
        $oldIds = collect(old('lines'))->pluck('jewelry_item_id')->filter()->all();
        $oldItems = $oldIds ? \App\Models\JewelryItem::whereIn('id', $oldIds)->get()->keyBy('id') : collect();
        foreach (old('lines') as $ol) {
            if (($ol['line_type'] ?? 'serialized') === 'weight_pool') {
                $initial[] = [
                    't' => 'w', 'cat' => (int) ($ol['product_category_id'] ?? 0), 'wh' => (int) ($ol['warehouse_id'] ?? 0),
                    'q' => (float) ($ol['weight_g'] ?? 0), 'pr' => (float) ($ol['gold_price_per_gram'] ?? 0), 'mk' => (float) ($ol['manufacturing_fee'] ?? 0),
                    'desc' => $ol['description'] ?? '', 'st' => (float) ($ol['stones_weight_g'] ?? 0),
                ];
            } elseif ($oi = $oldItems->get($ol['jewelry_item_id'] ?? 0)) {
                $initial[] = ['t' => 's', 'id' => $oi->id, 'code' => $oi->item_code, 'name' => $oi->name ?: optional($oi->category)->name,
                    'cost' => (float) $oi->cost, 'cond' => $oi->condition, 'pr' => (float) ($ol['unit_price'] ?? $oi->sell_price)];
            }
        }
    }

    $reservationLink = isset($availableReservation) && $availableReservation
        ? ['id' => $availableReservation->id, 'no' => $availableReservation->reservation_no, 'dep' => (float) $availableReservation->remainingDeposit(),
           'cid' => $availableReservation->customer_id, 'cname' => optional($availableReservation->customer)->name ?? $availableReservation->walk_in_name]
        : null;

    $cfg = [
        'noStock' => $noStock, 'weightWs' => $weightWs, 'hideMk' => $hideMk, 'cashLimit' => $cashTransactionThreshold !== null ? (float) $cashTransactionThreshold : null,
        'cardFees' => (bool) $cardFeesEnabled,
        'warehouses' => $inventoryWarehouses->map(fn ($w) => ['id' => $w->id, 'name' => $w->name])->values(),
        'cats' => $weightPoolCategories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'karat' => $c->karat])->values(),
        'balances' => $weightPoolBalances,
        'payDefaults' => $warehousePaymentDefaults,
        'initial' => $initial,
        'link' => $reservationLink,
        'oldParty' => old('party_id') ? ['id' => (int) old('party_id'), 'name' => optional(\App\Models\Customer::find(old('party_id')))->name] : null,
        'reservations' => $availableReservations->map(fn ($r) => [
            'id' => $r->id, 'no' => $r->reservation_no,
            'cid' => $r->customer_id, 'cn' => optional($r->customer)->name ?? $r->walk_in_name,
            'code' => optional($r->jewelryItem)->item_code, 'iname' => optional($r->jewelryItem)->name,
            'pr' => (float) $r->agreed_price, 'dep' => (float) $r->remainingDeposit(),
            'ex' => optional($r->expires_at)->format('Y/m/d'),
        ])->values(),
        'url' => [
            'items' => route('items.search'), 'customers' => route('customers.search'), 'gold' => route('gold-price.current'),
            'index' => route('sales-invoices.index'), 'reservation' => url('/sales-invoices/reservations'),
            'itemMov' => url('/items'), 'goldMov' => route('gold-balances.movements'), 'preview' => route('sales-invoices.entry-preview'),
        ],
        'old' => [
            'payMode' => old('payment_mode', 'single'), 'payMethod' => old('payment_method', ''), 'splits' => old('payment_splits', []),
            'customerType' => old('customer_type', 'walk_in'),
            'acct' => old('cash_account_id'), 'card' => old('card_type_id', old('card_label')),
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
.fsa-bar{position:sticky;bottom:0}
/* صف إدخال الأصناف: كل الخلايا على محور عمودي واحد (حقل الكمية/الفصوص كان ينزل «غرام» تحته فيرتفع عن بقية الحقول) */
.gk-root .fsa-grid tbody td{vertical-align:middle}
.gk-root .p3e.p3e-fs .fsa-grid .p3e-cell{flex-wrap:nowrap!important;justify-content:center;align-items:center}
.gk-root .fsa-grid .p3e-cell .p3-qty{min-width:0;width:68px}
.gk-root .fsa-grid td.fsa-desc .ui-input{width:100%;min-width:120px}
/* «وزن بدون مخزون»: خلية التصنيف مضغوطة بسطر واحد (الاسم + جرام فعلي + رمز F3) لتقليل ارتفاع الصف */
.gk-root .p3e.p3e-fs .fsa-grid.ns td.fsa-name .p3-item{flex-wrap:nowrap;gap:0 8px}
.gk-root .p3e.p3e-fs .fsa-grid.ns td.fsa-name .p3-item>b{flex:0 1 auto;white-space:nowrap}
.gk-root .fsa-grid.ns td.fsa-name .p3-item small{white-space:nowrap}
.gk-root .fsa-grid.ns td.fsa-name .p1c-mv{padding:0 4px;gap:3px;min-height:0;height:20px;margin-inline-start:auto}
.gk-root .fsa-grid.ns tbody td{padding-top:3px;padding-bottom:3px}
.fsa-bar .fsa-pf{position:relative}.fsa-bar .fsa-pf .ui-field__error{position:absolute;inset-inline-start:0;top:100%;white-space:nowrap;margin:2px 0 0}
.jw-mode{display:inline-flex;margin-inline-start:auto}
.fsa-hint b{font-weight:500}
.sv-dlg{position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.35);display:flex;align-items:center;justify-content:center}
.sv-dlg[hidden]{display:none}
.sv-pick{position:relative}
.sv-pick .fsa-dd{position:absolute;inset-inline:0;top:100%;z-index:30}
.sv-wh{display:block;margin-top:3px;max-width:150px}
</style>
@include('v2.partials._quick-party-css')
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
    <div class="cmp-bar">
        <a href="{{ route('sales-invoices.index') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('sales-invoices.index') }}" class="cmp-bar__page">فواتير البيع</a>
        <div class="cmp-bar__tools" id="cmp-bar-tools">
            <div class="cbt cbt--page">
                <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
                <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ isset($invoice) ? "تعديل فاتورة بيع ".$invoice->invoice_no : "فاتورة بيع جديدة" }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مسودة</span></h1></div>
                <span class="cbt__sp"></span>
                <div class="ui-page-header__actions cbt__acts">
                    <a href="{{ isset($invoice) ? route('sales-invoices.show', $invoice) : route('sales-invoices.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء</a>
                    @if (current_employee_can_route('sales-invoices.print'))
                    <button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bPrint" title="حفظ وطباعة (Ctrl+P)"><i data-ic="print" data-s="15" data-w="1.8"></i>حفظ وطباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></button>
                    @endif
                    <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ المسودة (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>حفظ <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
                    @if ($canPost)
                    <button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bPost" disabled title="حفظ وترحيل (F9)"><i data-ic="check" data-s="15" data-w="2"></i>حفظ وترحيل</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</nav>
@endsection

@section('gk_keys')
    <span><kbd dir="ltr">F2</kbd> المتوفر بالمخزون</span>
    <span><kbd dir="ltr">F3</kbd> حركة الصنف</span>
    <span><kbd dir="ltr">F4</kbd> كل الأصناف</span>
    <span><kbd dir="ltr">F7</kbd> / <kbd dir="ltr">Insert</kbd> حقل جديد</span>
    <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
    <span><kbd dir="ltr">Esc</kbd> إغلاق قائمة البحث</span>
@endsection

@section('gk_main')
<div class="cmp-sub p3e-page">
    <div id="banner">
        @if ($errors->any())
            <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> {{ $errors->first() }}@if ($errors->count() > 1) <small>(+{{ $errors->count() - 1 }} أخرى)</small>@endif</p></div>
        @elseif (session('error'))
            <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p>{{ session('error') }}</p></div>
        @endif
    </div>

    <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ isset($invoice) ? route('sales-invoices.update', $invoice) : route('sales-invoices.store') }}" novalidate>
        @csrf
        @isset($invoice) @method('PUT') @endisset
        <div id="hid"></div>
        <input type="hidden" name="customer_type" id="h-ctype" value="{{ old('customer_type', 'walk_in') }}">
        <input type="hidden" name="party_id" id="h-party" value="{{ old('party_id') }}">
        <input type="hidden" name="customer_reservation_id" id="h-rsv" value="">
        <input type="hidden" name="deposit_applied" id="h-dep" value="">
        <input type="hidden" name="payment_mode" id="h-pmode" value="single">
        <input type="hidden" name="payment_method" id="h-pmethod" value="">

        <section class="ui-card fsa-card" aria-label="بيانات العميل والفاتورة">
            <div class="p3e-grid fsa-head">
                <div class="fsa-c-cust fsa-cust">
                    <div class="p3-addrow" id="rowParty">
                        <div class="ui-field sv-pick"><label for="d-party" class="ui-field__label">العميل *</label>
                            <div class="ui-field__control"><input id="d-party" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-partydd" placeholder="ابحث بالاسم أو الرقم أو الجوال" value=""></div>
                            <div class="fsa-dd" id="d-partydd" role="listbox" hidden></div></div>
                        @if (current_employee_can_route('customers.store'))
                        <button type="button" class="ui-btn ui-btn--soft ui-btn--sm p3-addrow__btn" data-nav-stop id="bNewCust" aria-label="إضافة عميل" title="تسجيل عميل جديد"><i data-ic="plus" data-s="18" data-w="2"></i></button>
                        @endif
                    </div>
                    <style>.fsa-pinfo{margin:4px 0 0;padding:5px 10px;border-radius:6px;background:var(--c-surface-soft,#f6f8fd);color:var(--c-muted,#5b6b86);font-size:12.5px;line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.fsa-pinfo[hidden]{display:none}</style>
                    <div id="partyInfo" class="fsa-pinfo" role="status" hidden></div>
                    <div class="ui-field" id="rowCash" hidden><label for="d-bname" class="ui-field__label">اسم العميل النقدي *</label><div class="ui-field__control"><input id="d-bname" name="walk_in_name" class="ui-input ease" maxlength="150" placeholder="عميل نقدي" value="{{ old('walk_in_name') }}"></div></div>
                </div>
                <div class="ui-field fsa-m-s"><label class="ui-field__label" id="d-kindlbl">نوع العميل</label>
                    <div class="ui-field__control"><span class="p3-seg" role="group" aria-labelledby="d-kindlbl" id="kindSeg"><button type="button" data-k="cash" aria-pressed="true">عميل نقدي</button><button type="button" data-k="reg" aria-pressed="false">عميل مسجّل</button></span></div></div>
                <div class="ui-field fsa-c-phone" id="rowPhone" hidden><label for="d-phone" class="ui-field__label">جوال العميل النقدي (اختياري)</label><div class="ui-field__control"><input id="d-phone" name="walk_in_phone" class="ui-input mono ease" inputmode="tel" dir="ltr" maxlength="30" value="{{ old('walk_in_phone') }}"></div></div>
            </div>

            <div class="p3e-grid fsa-more">
                <div class="ui-field fsa-m-s"><label for="d-tax" class="ui-field__label">{{ $noStock ? 'طريقة الضريبة (غير عيار 24)' : 'نوع الضريبة' }}</label>
                    <div class="ui-field__control"><select id="d-tax" name="tax_mode" class="ui-input ease">
                        <option value="inclusive" @selected($oldTax === 'inclusive' || ($noStock && $oldTax === 'none'))>شاملة الضريبة (15%)</option>
                        <option value="exclusive" @selected($oldTax === 'exclusive')>{{ $noStock ? 'مضافة للقيمة (+15%)' : 'غير شاملة (15%)' }}</option>
                        @unless ($noStock)<option value="none" @selected($oldTax === 'none')>بدون ضريبة</option>@endunless
                    </select></div></div>
                <div class="fsa-m-w"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
                    <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000" value="{{ old('notes') }}"></div></div></div>
            </div>

            <div class="p3e-grid fsa-more" id="rowIdent" hidden>
                <div class="ui-field fsa-m-s"><label for="d-idt" class="ui-field__label">نوع الهوية *</label><div class="ui-field__control"><select id="d-idt" name="walk_in_identity_type" class="ui-input ease"><option value="">— اختر —</option>@foreach ($identityLabels as $k => $v)<option value="{{ $k }}" @selected(old('walk_in_identity_type') === $k)>{{ $v }}</option>@endforeach</select></div></div>
                <div class="ui-field fsa-m-s"><label for="d-idn" class="ui-field__label">رقم الهوية *</label><div class="ui-field__control"><input id="d-idn" name="walk_in_identity_number" class="ui-input mono ease" dir="ltr" maxlength="50" value="{{ old('walk_in_identity_number') }}"></div></div>
                <div class="ui-field fsa-m-s"><label for="d-nat" class="ui-field__label">الجنسية *</label><div class="ui-field__control"><select id="d-nat" name="walk_in_nationality_country_id" class="ui-input ease"><option value="">اختر الجنسية…</option>@foreach ($countries as $c)<option value="{{ $c->id }}" @selected((string) old('walk_in_nationality_country_id') === (string) $c->id)>{{ $c->country_name_ar }}</option>@endforeach</select></div></div>
                <p class="cmp-sub__hint fsa-m-w" style="margin:0;align-self:end">مطلوب لأن إجمالي الفاتورة النقدية تجاوز حدّ المعاملة النقدية في الإعدادات.</p>
            </div>
            <details class="fsa-nat" id="natBox" hidden @if (old('walk_in_has_tax_number')) open @endif><summary data-nav-stop tabindex="0">بيانات ضريبية للعميل النقدي</summary>
                <label style="display:flex;align-items:center;gap:8px;margin:8px 0;font-size:13px"><input type="checkbox" id="d-hastax" name="walk_in_has_tax_number" value="1" @checked(old('walk_in_has_tax_number'))> لدى العميل رقم ضريبي</label>
                <div class="p3e-grid fsa-more" id="taxFields" hidden style="margin-top:4px">
                    <div class="ui-field fsa-m-w"><label for="d-addr" class="ui-field__label">العنوان الوطني *</label><div class="ui-field__control"><input id="d-addr" name="walk_in_national_address" class="ui-input ease" maxlength="500" value="{{ old('walk_in_national_address') }}"></div></div>
                    <div class="ui-field fsa-m-s"><label for="d-vat" class="ui-field__label">الرقم الضريبي *</label><div class="ui-field__control"><input id="d-vat" name="walk_in_tax_number" class="ui-input mono ease" dir="ltr" inputmode="numeric" maxlength="50" value="{{ old('walk_in_tax_number') }}"></div></div>
                    <div class="ui-field fsa-m-s"><label for="d-cr" class="ui-field__label">رقم السجل التجاري *</label><div class="ui-field__control"><input id="d-cr" name="walk_in_commercial_register" class="ui-input mono ease" dir="ltr" inputmode="numeric" maxlength="50" value="{{ old('walk_in_commercial_register') }}"></div></div>
                </div></details>
        </section>

        <section class="ui-card fsa-items" aria-label="الأصناف">
            <div class="fsa-tools p1c-tools">
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bList"><i data-ic="box" data-s="14" data-w="1.8"></i>قائمة الأصناف</button>
                @if ($canImport)
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bImport"><i data-ic="upload" data-s="18" data-w="2"></i>استيراد من ملف</button>
                @endif
                @unless ($noStock)
                <span class="jw-mode p3-seg" role="group" aria-label="نوع السطر"><button type="button" id="mPiece" aria-pressed="true">قطعة</button><button type="button" id="mWeight" aria-pressed="false">ذهب بالوزن</button></span>
                <button class="ui-btn ui-btn--soft ui-btn--sm" type="button" data-nav-stop id="bRsv"><i data-ic="link" data-s="14" data-w="1.8"></i>ربط حجز</button><span class="cmp-sub__hint" id="rsvTag" hidden style="margin:0 8px"></span>
                @endunless
            </div>

            @if ($noStock)<datalist id="descHints">@foreach ($descHints as $h)<option value="{{ $h }}"></option>@endforeach</datalist>@endif
            <div class="ui-table-wrap fsa-wrap">
                <table class="ui-table p3-lines fsa-grid{{ $noStock ? ' ns' : '' }}">
                    <thead><tr><th class="fsa-n">#</th>@if ($noStock)<th class="p3-wrap">اسم التصنيف</th><th class="p3-wrap">البيان</th><th class="fsa-part">العيار</th>@else<th class="fsa-part">رقم القطعة</th><th class="p3-wrap">اسم القطعة</th>@endif<th class="fsa-c">المتاح</th><th class="fsa-c">الكمية</th>@if ($noStock)<th class="fsa-c" id="thStones">وزن الفصوص</th>@endif @if ($noStock)<th class="fsa-c" id="thPrice">سعر البيع</th><th class="fsa-c">سعر الجرام</th>@else<th class="fsa-c" id="thPrice">سعر الوحدة</th>@endif @unless ($hideMk)<th class="fsa-c">المصنعية</th>@endunless<th class="fsa-c" id="thVat">الضريبة 15%</th><th class="fsa-c">الإجمالي</th><th class="fsa-x"></th></tr></thead>
                    <tbody id="tbLines"></tbody>
                    <tbody>
                        <tr class="fsa-entry">
                            <td class="fsa-n" id="nextNo">1</td>
                            <td colspan="2" class="fsa-search p3-pick">
                                <div class="fsa-search__box"><i data-ic="search" data-s="14" data-w="1.8"></i>
                                    <input id="d-search" class="ui-input" type="text" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-results" aria-label="رقم القطعة أو اسمها" placeholder="رقم القطعة أو اسمها، أو امسح الباركود">
                                    <kbd class="p3-kbd" dir="ltr">F4</kbd></div>
                                <div class="fsa-dd fsa-dd--price" id="d-results" role="listbox" hidden></div>
                            </td>
                            <td colspan="{{ ($hideMk ? 6 : 7) + ($noStock ? 2 : 0) }}" class="fsa-hint" id="hint">ابحث بالاسم أو رقم القطعة، أو امسح الباركود، أو افتح «قائمة الأصناف».</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        @if ($canPost)
        <details class="ui-card p1c-fold sec-tint sec-tint--end p3e-fold" id="entryBox">
            <summary data-nav-stop tabindex="0"><span><i data-ic="book" data-s="16" data-w="1.8"></i>معاينة القيد الآلي</span><span class="muted" style="font-weight:400;font-size:12px">عرض</span></summary>
            <p class="cmp-sub__hint" style="margin:0 0 10px;display:flex;gap:10px;align-items:center">يُحسب بنفس منطق الترحيل دون حفظ أي شيء، ويُنشأ القيد الفعلي عند الترحيل فقط. <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="pvRefresh">تحديث المعاينة</button><span id="pvNote" hidden style="color:var(--c-danger)">تغيّرت الفاتورة بعد آخر معاينة — اضغط «تحديث المعاينة».</span></p>
            <div class="erp-entry erp-entry--stack" id="entry" data-nav-skip><p class="cmp-sub__hint">أضف أصنافًا لترى معاينة القيد.</p></div>
        </details>
        @endif

        <section class="ui-card p3e-bar fsa-bar" aria-label="الدفع والإجماليات">
            <div class="fsa-pay">
                <div class="fsa-pay__grp"><span class="fsa-pay__lbl" id="d-paylbl">الدفع</span>
                    <div class="fsa-seg" role="group" aria-labelledby="d-paylbl" id="paySeg">
                        <button type="button" data-m="cash" aria-pressed="false">نقدي</button>
                        <button type="button" data-m="card" aria-pressed="false">شبكة</button>
                        <button type="button" data-m="transfer" aria-pressed="false">تحويل</button>
                        <button type="button" data-m="credit" aria-pressed="false">آجل</button>
                        <button type="button" data-m="mixed" aria-pressed="false">مختلط</button>
                    </div>
                </div>
                <div class="fsa-pf" id="acctBox" hidden><label for="d-acct">الحساب المستلم *</label><select id="d-acct" class="ui-input"><option value="">اختر صندوقًا أو حسابًا بنكيًا…</option>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                <div class="fsa-pf" id="cardBox" hidden><label for="d-card">نوع البطاقة *</label>
                    @if ($cardFeesEnabled)
                    <select id="d-card" class="ui-input"><option value="">اختر نوع البطاقة…</option>@foreach ($cardTypes as $ct)<option value="{{ $ct->id }}">{{ $ct->name }}</option>@endforeach</select>
                    @else
                    <select id="d-card" class="ui-input">@foreach ($cardLabels as $cl)<option value="{{ $cl }}">{{ $cl }}</option>@endforeach</select>
                    @endif
                </div>
                <div class="fsa-pf" id="depBox" hidden><label>العربون المخصوم</label><output class="ui-input mono" id="depVal">0.00</output></div>
                <span class="fsa-sp"></span>
                <dl class="fsa-tot">
                    @if ($noStock)<div><dt>إجمالي الوزن القائم</dt><dd class="mono" id="tGross">0.00 غرام</dd></div>@endif
                    <div><dt>قبل الضريبة</dt><dd class="mono" id="tNet">0.00</dd></div>
                    <div><dt id="tVatL">الضريبة 15%</dt><dd class="mono" id="tVat">0.00</dd></div>
                </dl>
                <span class="fsa-sep"></span>
                <div class="fsa-grand"><small>الإجمالي</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
            </div>
            <div class="p3e-mixed" id="mixBox" hidden aria-label="الدفعات"></div>
        </section>
    </form>
</div>

{{-- حوار ربط الحجز --}}
<div id="dlgRsv" class="sv-dlg" role="dialog" aria-modal="true" aria-label="ربط حجز" hidden>
    <div class="ui-card" style="width:680px;max-width:94vw;padding:12px 14px;display:grid;gap:8px;background:#fff">
        <div style="display:flex;align-items:center;gap:8px"><b style="font-size:14px">ربط حجز عميل</b><span class="cmp-sub__hint" id="rsvSub" style="margin:0"></span><span style="flex:1"></span><kbd class="p3-kbd" dir="ltr">Esc</kbd></div>
        <div id="rsvL" role="listbox" aria-label="الحجوزات النشطة" style="display:grid;gap:3px;max-height:260px;overflow:auto"></div>
        <p class="cmp-sub__hint" style="margin:0"><kbd class="p3-kbd" dir="ltr">↑</kbd><kbd class="p3-kbd" dir="ltr">↓</kbd> تنقّل · <kbd class="p3-kbd" dir="ltr">Enter</kbd> ربط الحجز بالفاتورة · العربون يُحتسب مدفوعًا والصنف يُضاف بسعر الاتفاق</p>
    </div>
</div>

{{-- حوار حركة الصنف F3 (قراءة فقط) --}}
<div id="dlgMov" class="sv-dlg" role="dialog" aria-modal="true" aria-label="حركة الصنف" hidden>
    <div class="ui-card" style="width:760px;max-width:94vw;padding:12px 14px;display:grid;gap:8px;background:#fff">
        <div style="display:flex;align-items:center;gap:8px"><b style="font-size:14px" id="movH">حركة الصنف</b><span style="flex:1"></span><kbd class="p3-kbd" dir="ltr">Esc</kbd></div>
        <div id="movB" style="max-height:340px;overflow:auto"></div>
    </div>
</div>

{{-- حوار «تسجيل عميل سريع»: يحفظ عبر customers.store (JSON) ويختار العميل بالفاتورة مباشرة --}}
@if (current_employee_can_route('customers.store'))
@include('v2.partials._quick-customer-dialog')
@endif

{{-- حوار الاستيراد (نموذج مستقل خارج نموذج الفاتورة: multipart) --}}
@if ($canImport)
<div id="dlgImp" class="sv-dlg" role="dialog" aria-modal="true" aria-label="استيراد من ملف" hidden>
    <form class="ui-card" method="POST" action="{{ route('sales-invoices.import.upload') }}" enctype="multipart/form-data" style="width:460px;max-width:94vw;padding:12px 14px;display:grid;gap:10px;background:#fff">
        @csrf
        <div style="display:flex;align-items:center;gap:8px"><b style="font-size:14px">استيراد قطع من إكسل</b><span style="flex:1"></span><kbd class="p3-kbd" dir="ltr">Esc</kbd></div>
        <div class="ui-field"><label for="i-type" class="ui-field__label">المُعرِّف المستخدم بالملف</label><select id="i-type" name="identifier_type" class="ui-input"><option value="item_code">كود القطعة</option><option value="extra_number">الرقم الإضافي</option></select></div>
        <div class="ui-field"><label for="i-file" class="ui-field__label">ملف الإكسل</label><input id="i-file" type="file" name="excel_file" accept=".xlsx,.xls" required class="ui-input"></div>
        @if ($canTemplate)<a id="i-tpl" href="{{ route('sales-invoices.import.template', ['identifier_type' => 'item_code']) }}" class="cmp-sub__hint" style="margin:0">تحميل قالب فارغ بالأعمدة الصحيحة</a>@endif
        <p class="cmp-sub__hint" style="margin:0">القطع المتوفرة تُضاف للقائمة للمراجعة قبل الحفظ، وأي قطعة غير موجودة أو غير متوفرة تُتجاهل مع بيان السبب.</p>
        <div style="display:flex;gap:6px"><button type="submit" class="ui-btn ui-btn--primary ui-btn--sm">رفع ومعاينة القطع</button><button type="button" class="ui-btn ui-btn--plain ui-btn--sm" id="impClose">إغلاق</button></div>
    </form>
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
var L = [], gw = CFG.noStock, kind = CFG.old.customerType === 'walk_in' ? 'cash' : 'reg';
var link = null, gold = null, submitting = false;
var q = $('d-search'), dd = $('d-results'), act = -1, results = [];
var catById = {}; CFG.cats.forEach(function (c) { catById[c.id] = c; });
var whDef = CFG.warehouses.length ? CFG.warehouses[0].id : 0;

function mode() { var b = $('paySeg').querySelector('[aria-pressed=true]'); return b ? b.dataset.m : ''; } /* طريقة الدفع إلزامية: لا اختيار افتراضي */
function taxMode() { return $('d-tax').value; }
function lineTaxMode(l) { // مساحة «وزن»: ضريبة سطر الذهب تلقائية من العيار
  if (l.t === 'w' && CFG.weightWs) { var c = catById[l.cat]; if (c && parseInt(c.karat, 10) === 24) return 'none'; return (CFG.noStock && taxMode() === 'exclusive') ? 'exclusive' : 'inclusive'; }
  return taxMode();
}
function calc(l) { // نفس SalesLineTaxCalculator (تقدير للعرض؛ الخادم هو المرجع)
  var price = l.t === 'w' ? ((CFG.noStock && l.byTotal) ? round2(l.sp || 0) : round2(l.q * l.pr + (l.mk || 0))) : round2(l.pr);
  var base = (l.t === 's' && l.cond === 'used') ? Math.max(0, price - (l.cost || 0)) : price, m = lineTaxMode(l);
  if (m === 'none') return { sub: price, tax: 0, tot: price };
  if (m === 'inclusive') { var tax = round2(base - round2(base / 1.15)); return { sub: round2(price - tax), tax: tax, tot: price }; }
  var t = round2(base * 0.15); return { sub: price, tax: t, tot: round2(price + t) };
}
function total() { return L.reduce(function (a, l) { return a + calc(l).tot; }, 0); }
function depVal() { return link ? Math.min(link.dep, total()) : 0; }
function balance(l) { var b = CFG.balances.filter(function (x) { return x.category_id == l.cat && x.warehouse_id == l.wh; })[0]; return b ? b.weight_grams : 0; }

function render() {
  var h = '', net = 0, vat = 0, tot = 0, hid = '', gross = 0;
  L.forEach(function (l, i) {
    var c = calc(l); net += c.sub; vat += c.tax; tot += c.tot; if (l.t === 'w') gross += (+l.q || 0); var k;
    if (l.t === 's') {
      hid += '<input type="hidden" name="lines[' + l.id + '][line_type]" value="serialized"><input type="hidden" name="lines[' + l.id + '][jewelry_item_id]" value="' + l.id + '"><input type="hidden" name="lines[' + l.id + '][unit_price]" value="' + round2(l.pr) + '">';
      h += '<tr data-i="' + i + '"><td class="fsa-n">' + (i + 1) + '</td><td class="mono fsa-part">' + esc(l.code) + '</td><td class="is-item p3-wrap fsa-name"><div class="p3-item"><b>' + esc(l.name) + '</b><button type="button" class="p1c-mv" data-mov="' + i + '" tabindex="-1"><i data-ic="clock" data-s="12" data-w="1.8"></i>حركة الصنف <kbd class="p3-kbd" dir="ltr">F3</kbd></button></div></td>'
        + '<td class="fsa-c fsa-av"><div class="p3e-cell"><b class="mono fsa-av__n">1</b></div></td><td class="fsa-c"><span class="mono" title="قطعة مفردة — الكمية 1">1</span></td>'
        + '<td class="fsa-c"><input class="ui-input p3-price mono" inputmode="decimal" value="' + l.pr + '" data-f="pr" aria-label="سعر الوحدة"></td>' + (CFG.hideMk ? '' : '<td class="fsa-c"><span class="mono" style="color:var(--c-subtle)">—</span></td>');
    } else {
      k = 'wp-' + i; var cat = catById[l.cat] || {}, bal = balance(l);
      hid += '<input type="hidden" name="lines[' + k + '][line_type]" value="weight_pool"><input type="hidden" name="lines[' + k + '][product_category_id]" value="' + l.cat + '"><input type="hidden" name="lines[' + k + '][warehouse_id]" value="' + (l.wh || whDef) + '"><input type="hidden" name="lines[' + k + '][description]" value="' + esc(l.desc || '') + '"><input type="hidden" name="lines[' + k + '][weight_g]" value="' + l.q + '"><input type="hidden" name="lines[' + k + '][gold_price_per_gram]" value="' + l.pr + '"><input type="hidden" name="lines[' + k + '][manufacturing_fee]" value="' + (l.mk || 0) + '">' + (CFG.noStock && l.st > 0 ? '<input type="hidden" name="lines[' + k + '][stones_weight_g]" value="' + l.st + '">' : '') + '<input type="hidden" name="lines[' + k + '][unit_price]" value="' + c.tot + '">'
        + (CFG.weightWs ? '<input type="hidden" name="lines[' + k + '][sale_price]" value="' + round2((CFG.noStock && l.byTotal) ? (l.sp || 0) : l.q * l.pr + (l.mk || 0)) + '">' : '');
      var whSel = (!CFG.noStock && CFG.warehouses.length > 1) ? '<select class="ui-input sv-wh" data-f="wh" aria-label="المستودع">' + CFG.warehouses.map(function (w) { return '<option value="' + w.id + '"' + (w.id == (l.wh || whDef) ? ' selected' : '') + '>' + esc(w.name) + '</option>'; }).join('') + '</select>' : '';
      var tdPart = '<td class="mono fsa-part">' + (cat.karat ? 'عيار ' + cat.karat : '—') + '</td>', tdDesc = '<td class="p3-wrap fsa-desc"><input class="ui-input" type="text" maxlength="255" list="descHints" autocomplete="off" value="' + esc(l.desc || '') + '" data-f="desc" aria-label="البيان" placeholder="البيان"></td>';
      h += '<tr data-i="' + i + '"><td class="fsa-n">' + (i + 1) + '</td>' + (CFG.noStock ? '' : tdPart) + '<td class="is-item p3-wrap fsa-name"><div class="p3-item"><b>' + esc(cat.name || '') + '</b>' + (CFG.noStock ? (l.q > 0 ? '<small title="سعر الجرام الفعلي">جرام فعلي ' + f(c.tot / l.q) + '</small>' : '') : '<small>ذهب بالوزن · السعر للغرام</small>') + whSel + '<button type="button" class="p1c-mv" data-mov="' + i + '" tabindex="-1" title="حركة الرصيد (F3)" aria-label="حركة الرصيد"><i data-ic="clock" data-s="12" data-w="1.8"></i>' + (CFG.noStock ? '' : 'حركة الرصيد ') + '<kbd class="p3-kbd" dir="ltr">F3</kbd></button></div></td>' + (CFG.noStock ? tdDesc + tdPart : '')
        + '<td class="fsa-c fsa-av"><div class="p3e-cell"><b class="mono fsa-av__n' + (bal < l.q ? ' is-bad' : '') + '">' + f(bal) + '</b></div></td>'
        + '<td class="fsa-c"><div class="p3e-cell"><input class="ui-input p3-qty" inputmode="decimal" value="' + (l.q || '') + '" data-f="q" aria-label="الوزن (غرام)" title="الوزن بالغرام"><span class="erp-sub">غرام</span></div></td>'
        + (CFG.noStock ? '<td class="fsa-c"><div class="p3e-cell"><input class="ui-input p3-qty" inputmode="decimal" placeholder="0" value="' + (l.st || '') + '" data-f="st" aria-label="وزن الفصوص (غرام)" title="وزن الفصوص بالغرام (اختياري)"><span class="erp-sub">غرام</span></div></td>' : '')
        + (CFG.noStock ? '<td class="fsa-c"><input class="ui-input p3-price mono" inputmode="decimal" value="' + (l.byTotal ? (l.sp || '') : (l.q > 0 ? round2(l.q * l.pr + (l.mk || 0)) : '')) + '" data-f="sp" aria-label="سعر البيع" title="سعر البيع الإجمالي — يُقسم على الوزن لحساب سعر الجرام"></td><td class="fsa-c mono" title="سعر البيع ÷ الوزن">' + (l.q > 0 ? f(c.tot / l.q) : '—') + '</td>'
          : '<td class="fsa-c"><input class="ui-input p3-price mono" inputmode="decimal" value="' + l.pr + '" data-f="pr" aria-label="سعر الجرام"></td>')
        + (CFG.hideMk ? '' : '<td class="fsa-c"><input class="ui-input p2e-disc mono" placeholder="0" value="' + (l.mk || '') + '" data-f="mk" aria-label="المصنعية (ر.س)" title="المصنعية (ر.س)"></td>');
    }
    h += '<td class="fsa-c mono">' + f(c.tax) + '</td><td class="fsa-c mono fsa-tot">' + f(c.tot) + '</td><td class="is-del fsa-x"><button class="ui-btn ui-btn--plain" type="button" data-del="' + i + '" aria-label="حذف"><i data-ic="x" data-s="14" data-w="1.8"></i></button></td></tr>';
  });
  $('tbLines').innerHTML = h; $('hid').innerHTML = hid; ghyIcons($('tbLines'));
  $('nextNo').textContent = L.length + 1; $('hint').style.visibility = L.length ? 'hidden' : 'visible';
  if ($('tGross')) $('tGross').textContent = f(gross) + ' غرام';
  $('tNet').textContent = f(net); $('tVat').textContent = f(vat); $('tTot').textContent = f(tot);
  var m = taxMode(); if (!CFG.noStock) $('thPrice').textContent = m === 'inclusive' ? 'سعر الوحدة (شامل)' : 'سعر الوحدة'; $('tVatL').textContent = $('thVat').textContent = m === 'none' ? 'الضريبة' : 'الضريبة 15%';
  if ($('bPost')) $('bPost').disabled = !L.length;
  $('h-dep').value = link ? depVal() : ''; $('h-rsv').value = link ? link.id : '';
  $('depBox').hidden = !link; $('depVal').textContent = f(depVal());
  walkExtras(); if (mode() === 'mixed') mixInfo();
  schedulePreview();
}

/* ===== بحث الأصناف / تصنيفات الذهب ===== */
var ctl = null, ST = { sold: 'مباعة', reserved: 'محجوزة', store_reserved: 'محجوزة للمتجر', in_transit: 'قيد النقل', returned: 'مرتجعة' };
function fetchItems(term, opts, cb) {
  var u = CFG.url.items + '?q=' + encodeURIComponent(term) + (opts.list ? '&list=1' : '') + (opts.stock ? '&status=in_stock' : '');
  if (ctl) ctl.abort(); ctl = new AbortController();
  fetch(u, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: ctl.signal }).then(function (r) { return r.json(); }).then(cb).catch(function () {});
}
function drawList() {
  var h = '';
  if (gw) {
    h = '<div class="fsa-dd__h"><span>العيار</span><span>التصنيف</span><span class="fsa-c"></span><span class="fsa-c"></span></div>';
    results.forEach(function (c, i) { h += '<button class="p3-pick__item fsa-dd__i' + (i === act ? ' is-on' : '') + '" type="button" role="option" data-k="' + i + '"><span class="mono">' + (c.karat ? esc(c.karat) : '—') + '</span><span class="fsa-dd__nm">' + esc(c.name) + '</span><span></span><span></span></button>'; });
  } else {
    h = '<div class="fsa-dd__h"><span>رقم القطعة</span><span>الاسم</span><span class="fsa-c">الحالة</span><span class="fsa-c">السعر</span></div>';
    results.forEach(function (x, i) {
      var ok = (x.status_key || x.status) === 'in_stock';
      h += '<button class="p3-pick__item fsa-dd__i' + (ok ? '' : ' is-zero') + (i === act ? ' is-on' : '') + '" type="button" role="option" data-k="' + i + '"><span class="mono">' + esc(x.item_code) + '</span><span class="fsa-dd__nm">' + esc(x.name || x.category || '') + '</span><span class="fsa-c">' + (ok ? 'متوفر' : esc(ST[x.status] || x.status || '')) + '</span><span class="mono fsa-dd__p">' + f(x.sell_price || 0) + '</span></button>';
    });
  }
  if (!results.length) h += '<div class="p3-pick__add" role="status"><p>' + (q.value.trim() ? 'لا نتائج تطابق «' + esc(q.value) + '».' : 'اكتب للبحث.') + '</p></div>';
  h += '<div class="fsa-dd__f"><span><kbd class="p3-kbd" dir="ltr">↑</kbd><kbd class="p3-kbd" dir="ltr">↓</kbd> تنقّل</span> <span><kbd class="p3-kbd" dir="ltr">Enter</kbd> اختيار</span> <span><kbd class="p3-kbd" dir="ltr">Esc</kbd> إغلاق</span></div>';
  dd.innerHTML = h; dd.hidden = false; q.setAttribute('aria-expanded', 'true');
}
function closeList() { dd.hidden = true; act = -1; q.setAttribute('aria-expanded', 'false'); }
function runSearch(opts) {
  var s = q.value.trim();
  if (gw) { var t = s.toLowerCase(); results = CFG.cats.filter(function (c) { return !t || (c.name + ' ' + (c.karat || '')).toLowerCase().indexOf(t) > -1; }); drawList(); return; }
  if (!s && !opts.list) { closeList(); return; }
  fetchItems(s, opts, function (r) { results = r || []; act = results.length ? 0 : -1; if (document.activeElement === q || opts.list) drawList(); });
}
function openList(stock) { q.focus(); runSearch({ list: true, stock: stock }); }
function pick(i) {
  var x = results[i]; if (!x) return;
  if (gw) { addGoldLine(x.id); return; }
  if ((x.status_key || x.status) !== 'in_stock') { GkUi.toast('هذه القطعة غير متوفرة للبيع (' + (ST[x.status_key] || x.status) + ')'); return; }
  addPiece(x);
}
function addPiece(x) {
  if (L.some(function (l) { return l.t === 's' && l.id == x.id; })) { GkUi.toast('القطعة مضافة مسبقًا'); return; }
  L.push({ t: 's', id: x.id, code: x.item_code, name: x.name || x.category || '', cost: +x.cost || 0, cond: x.condition || 'new', pr: +(x.unit_price != null ? x.unit_price : x.sell_price) || 0 });
  q.value = ''; closeList(); render(); focusLine(L.length - 1, 'pr');
}
function ensureGold(cb) {
  if (CFG.noStock && !gold) gold = {}; /* «وزن بدون مخزون»: السعر يُحسب من إجمالي البيع فلا حاجة لسعر الذهب (وكان جلبه من مزوّد خارجي يسبب تعليقًا عند أول اختيار) */
  if (gold) return cb(); fetch(CFG.url.gold, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { gold = (d && d.prices) || {}; cb(); }).catch(function () { gold = {}; cb(); });
}
function addGoldLine(catId, after, copy) {
  var c = catById[catId]; if (!c) return;
  ensureGold(function () {
    var n = { t: 'w', cat: catId, wh: (copy && copy.wh) || whDef, q: 0, pr: (copy && copy.pr) || +(gold[c.karat] || 0), mk: 0, st: 0, desc: '' };
    if (after == null) L.push(n); else L.splice(after + 1, 0, n);
    q.value = ''; closeList(); render(); focusLine(after == null ? L.length - 1 : after + 1, CFG.noStock ? 'desc' : 'q');
  });
}
function focusLine(i, fld) { var e = document.querySelector('#tbLines tr[data-i="' + i + '"] [data-f="' + fld + '"]'); if (e) { e.focus(); try { e.select(); } catch (_) {} } }

q.addEventListener('input', function () { act = -1; actTouched = false; runSearch({}); });
q.addEventListener('blur', function () { setTimeout(closeList, 150); });
q.addEventListener('focus', function () { actTouched = false; if (q.value || gw) runSearch({}); });
dd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-k]'); if (b) { e.preventDefault(); pick(+b.dataset.k); } });
function moveAct(d) { if (!results.length) return; actTouched = true; act = Math.max(0, Math.min(results.length - 1, (act < 0 ? 0 : act) + d)); drawList(); var on = dd.querySelector('.is-on'); if (on && on.scrollIntoView) on.scrollIntoView({ block: 'nearest' }); }
var actTouched = false;
function searchEnter() {
  var s = q.value.trim();
  // Enter على بحث فارغ لم يُحدَّد فيه شيء بالأسهم: لا يختار ولا يضيف؛ ينتقل للحقل/الزر التالي. الاختيار فقط بسهم ↑↓ أو بعد الكتابة.
  if (!s && !actTouched) { closeList(); return false; }
  if (dd.hidden || !results.length) {
    if (!gw && s) { fetchItems(s, { stock: true }, function (r) { r = r || []; var ex = r.filter(function (x) { return [x.item_code, x.extra_number, x.model_number].indexOf(s) > -1; })[0] || (r.length === 1 ? r[0] : null); if (ex) addPiece(ex); else { results = r; drawList(); } }); return true; }
    return false;
  }
  if (!gw) { var ex = results.filter(function (x) { return [x.item_code, x.extra_number, x.model_number].indexOf(s) > -1; })[0]; if (ex && act < 1) { pick(results.indexOf(ex)); return true; } }
  pick(act >= 0 ? act : 0); return true;
}

/* ===== حقول الأسطر ===== */
$('tbLines').addEventListener('input', function (e) {
  var t = e.target, tr = t.closest('tr'); if (!tr || !t.dataset.f) return;
  var l = L[tr.dataset.i]; if (t.dataset.f === 'wh') { l.wh = +t.value; render(); return; }
  if (t.dataset.f === 'desc') { l.desc = t.value; var hd = document.querySelector('input[name="lines[wp-' + tr.dataset.i + '][description]"]'); if (hd) hd.value = t.value; return; }
  l[t.dataset.f] = parseFloat(String(t.value).replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/٫/g, '.').replace(/,/g, '')) || 0;
  if (CFG.noStock && l.t === 'w') { if (t.dataset.f === 'sp') l.byTotal = true; if (l.byTotal && l.q > 0) l.pr = Math.max(0, ((l.sp || 0) - (l.mk || 0)) / l.q); }
  var raw = t.value, pos = t.selectionStart, fld = t.dataset.f, i = tr.dataset.i; render(); /* يُبقي النص كما كُتب (مثل «23.» أو «23.5») حتى لا تُحذف الفاصلة العشرية */
  var n = document.querySelector('tr[data-i="' + i + '"] [data-f="' + fld + '"]'); if (n) { n.focus(); if (n.value !== raw && parseFloat(n.value) === (parseFloat(String(raw).replace(/,/g, '')) || 0)) n.value = raw; try { n.setSelectionRange(pos, pos); } catch (_) {} }
});
$('tbLines').addEventListener('click', function (e) { var b = e.target.closest('[data-del]'); if (b) { var r = L.splice(+b.dataset.del, 1)[0]; if (link && r && r.rsv) { link = null; $('rsvTag').hidden = true; } render(); } });
$('d-tax').addEventListener('change', render);
$('tbLines').addEventListener('click', function (e) { var b = e.target.closest('[data-mov]'); if (b) movOpen(+b.dataset.mov); });

/* ===== العميل ===== */
var pq = $('d-party'), pd = $('d-partydd'), pres = [], pact = -1, pt;
function setParty(id, name) { $('h-party').value = id || ''; pq.value = name || ''; pd.hidden = true; pq.setAttribute('aria-expanded', 'false'); partyInfo(); }
/* سطر معلومات العميل المختار (صف واحد): الرصيد، العنوان، الرقم الضريبي، السجل التجاري */
var piSeq = 0;
function partyInfo() {
  var box = $('partyInfo'), id = $('h-party').value, n = ++piSeq;
  if (!id || kind === 'cash') { box.hidden = true; box.textContent = ''; return; }
  fetch(@json(url('/customers')) + '/' + encodeURIComponent(id) + '/summary', { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (d) {
    if (n !== piSeq || $('h-party').value !== String(id)) return;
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
  if (!pres.length) h += '<div class="p3-pick__add" role="status"><p>لا عملاء يطابقون «' + esc(pq.value) + '».</p></div>';
  pd.innerHTML = h; pd.hidden = false; pq.setAttribute('aria-expanded', 'true');
}
pq.addEventListener('input', function () {
  $('h-party').value = ''; partyInfo(); clearTimeout(pt); var s = pq.value.trim(); if (!s) { pd.hidden = true; return; }
  pt = setTimeout(function () { fetch(CFG.url.customers + '?q=' + encodeURIComponent(s), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { pres = r || []; pact = pres.length ? 0 : -1; drawParty(); }); }, 200);
});
pd.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-c]'); if (b) { e.preventDefault(); var c = pres[+b.dataset.c]; setParty(c.id, c.name); } });
pq.addEventListener('blur', function () { setTimeout(function () { pd.hidden = true; }, 120); });
function setKind(k, silent) {
  kind = k; document.querySelectorAll('#kindSeg button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.k === k); });
  $('h-ctype').value = k === 'cash' ? 'walk_in' : 'registered';
  $('rowParty').hidden = k === 'cash'; $('rowCash').hidden = k !== 'cash'; if (k === 'cash') $('partyInfo').hidden = true; else if ($('h-party').value) partyInfo();
  $('d-bname').disabled = k !== 'cash'; walkExtras();
  if (!silent) { GkUi.toast(k === 'cash' ? 'عميل نقدي (Alt+2)' : 'عميل مسجّل (Alt+1)'); (k === 'cash' ? $('d-bname') : pq).focus(); }
}
$('kindSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) setKind(b.dataset.k); });
function walkExtras() {
  var c = kind === 'cash', over = CFG.cashLimit !== null && total() > CFG.cashLimit;
  $('rowPhone').hidden = !c; $('natBox').hidden = !c; $('taxFields').hidden = !(c && $('d-hastax').checked); $('rowIdent').hidden = !(c && over);
  [['d-phone', c], ['d-hastax', c], ['d-addr', c && $('d-hastax').checked], ['d-vat', c && $('d-hastax').checked], ['d-cr', c && $('d-hastax').checked], ['d-idt', c && over], ['d-idn', c && over], ['d-nat', c && over]].forEach(function (p) { $(p[0]).disabled = !p[1]; });
}
$('d-hastax').addEventListener('change', walkExtras);

/* ===== الدفع ===== */
var mixN = 2;
function defaultAcct(method) {
  var l = L.filter(function (x) { return x.t === 'w' && x.wh; })[0], d = (l && CFG.payDefaults[l.wh]) || CFG.payDefaults['*'] || {};
  return (d[method] || (CFG.payDefaults['*'] || {})[method] || '');
}
function setMode(m) {
  $('paySeg').querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', b === $('paySeg').querySelector('[data-m=' + m + ']')); });
  $('mixBox').hidden = m !== 'mixed'; $('acctBox').hidden = !(m === 'cash' || m === 'card' || m === 'transfer'); $('cardBox').hidden = m !== 'card';
  $('h-pmode').value = m === 'mixed' ? 'split' : 'single'; $('h-pmethod').value = (m === 'cash' || m === 'card' || m === 'transfer' || m === 'credit') ? m : '';
  $('d-acct').name = (m === 'cash' || m === 'card' || m === 'transfer') ? 'cash_account_id' : ''; $('d-card').name = m === 'card' ? (CFG.cardFees ? 'card_type_id' : 'card_label') : '';
  if (m === 'cash' || m === 'card' || m === 'transfer') { if (!$('d-acct').value) $('d-acct').value = defaultAcct(m); $('d-acct').dispatchEvent(new Event('change')); }
  if (m === 'mixed') renderMix();
}
$('paySeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { setMode(b.dataset.m); render(); } });
var ACCT = Array.prototype.map.call($('d-acct').options, function (o) { return { v: o.value, t: o.textContent }; }).filter(function (o) { return o.v; });
var CARDS = Array.prototype.map.call($('d-card').options, function (o) { return { v: o.value, t: o.textContent }; }).filter(function (o) { return o.v; });
function renderMix(keep) {
  var old = keep || [], h = '', M = [['cash', 'نقدي'], ['card', 'شبكة'], ['transfer', 'تحويل']];
  if (!old.length) { var cur = {}; Array.prototype.forEach.call($('mixBox').querySelectorAll('.p3e-payrow'), function (r, i) { cur[i] = { method: r.querySelector('.mxm').value, amount: r.querySelector('.mxa').value, acct: r.querySelector('.mxc').value, card: r.querySelector('.mxk') ? r.querySelector('.mxk').value : '' }; }); old = Object.keys(cur).map(function (k) { return cur[k]; }); }
  for (var i = 0; i < mixN; i++) {
    var o = old[i] || { method: M[i % 3][0], amount: '', acct: '', card: '' };
    h += '<div class="p3-payrow p3e-payrow"><div class="ui-field"><label class="ui-field__label">طريقة الدفع</label><div class="ui-field__control"><select class="ui-input mxm" name="payment_splits[' + i + '][method]">' + M.map(function (x) { return '<option value="' + x[0] + '"' + (x[0] === o.method ? ' selected' : '') + '>' + x[1] + '</option>'; }).join('') + '</select></div></div>'
      + '<div class="ui-field"><label class="ui-field__label">المبلغ (ر.س)</label><div class="ui-field__control"><input class="ui-input mono mxa" name="payment_splits[' + i + '][amount]" inputmode="decimal" placeholder="0.00" value="' + esc(o.amount) + '"></div></div>'
      + '<div class="ui-field"><label class="ui-field__label">إيداع في</label><div class="ui-field__control"><select class="ui-input mxc" name="payment_splits[' + i + '][cash_account_id]">' + ACCT.map(function (x) { return '<option value="' + x.v + '"' + (x.v == (o.acct || defaultAcct(o.method)) ? ' selected' : '') + '>' + esc(x.t) + '</option>'; }).join('') + '</select></div></div>'
      + (o.method === 'card' ? '<div class="ui-field"><label class="ui-field__label">نوع البطاقة</label><div class="ui-field__control"><select class="ui-input mxk" name="payment_splits[' + i + '][' + (CFG.cardFees ? 'card_type_id' : 'card_label') + ']">' + CARDS.map(function (x) { return '<option value="' + esc(x.v) + '"' + (x.v == o.card ? ' selected' : '') + '>' + esc(x.t) + '</option>'; }).join('') + '</select></div></div>' : '')
      + (mixN > 2 ? '<button class="ui-btn ui-btn--plain" type="button" data-rm="' + i + '" aria-label="حذف الدفعة"><i data-ic="trash" data-s="16"></i></button>' : '') + '</div>';
  }
  h += '<div style="display:flex;gap:10px;align-items:center"><button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="mxAdd"><i data-ic="plus" data-s="14" data-w="2"></i>دفعة</button><span class="cmp-sub__hint" id="mxInfo" style="margin:0"></span></div>';
  $('mixBox').innerHTML = h; ghyIcons($('mixBox')); ghyUi($('mixBox')); mixInfo();
}
function mixSum() { var a = 0; document.querySelectorAll('#mixBox .mxa').forEach(function (i) { a += parseFloat(i.value) || 0; }); return a; }
function mixInfo() { var i = $('mxInfo'); if (!i) return; var d = round2(total() - depVal() - mixSum()); i.textContent = d === 0 ? 'الدفعات تساوي المطلوب' : (d > 0 ? 'المتبقي: ' + f(d) + ' ر.س' : 'الدفعات أكبر من المطلوب بـ ' + f(-d) + ' ر.س'); i.style.color = d < 0 ? 'var(--c-danger)' : ''; }
$('mixBox').addEventListener('input', mixInfo);
$('mixBox').addEventListener('change', function (e) { if (e.target.classList.contains('mxm')) { var keep = []; Array.prototype.forEach.call($('mixBox').querySelectorAll('.p3e-payrow'), function (r) { keep.push({ method: r.querySelector('.mxm').value, amount: r.querySelector('.mxa').value, acct: '', card: '' }); }); renderMix(keep); } });
$('mixBox').addEventListener('click', function (e) { if (e.target.closest('#mxAdd')) { var k = []; document.querySelectorAll('#mixBox .p3e-payrow').forEach(function (r) { k.push({ method: r.querySelector('.mxm').value, amount: r.querySelector('.mxa').value, acct: r.querySelector('.mxc').value, card: r.querySelector('.mxk') ? r.querySelector('.mxk').value : '' }); }); mixN++; renderMix(k); } var rm = e.target.closest('[data-rm]'); if (rm) { var kk = []; document.querySelectorAll('#mixBox .p3e-payrow').forEach(function (r, i) { if (i !== +rm.dataset.rm) kk.push({ method: r.querySelector('.mxm').value, amount: r.querySelector('.mxa').value, acct: r.querySelector('.mxc').value, card: r.querySelector('.mxk') ? r.querySelector('.mxk').value : '' }); }); mixN--; renderMix(kk); } });

/* ===== نوع السطر ===== */
function setWeight(on) { if (CFG.noStock) return; gw = on; $('mPiece').setAttribute('aria-pressed', !on); $('mWeight').setAttribute('aria-pressed', on); q.placeholder = on ? 'اختر تصنيف الذهب بالوزن' : 'رقم القطعة أو اسمها، أو امسح الباركود'; q.value = ''; closeList(); if (document.activeElement === q && on) runSearch({}); }
if ($('mPiece')) { $('mPiece').onclick = function () { setWeight(false); }; $('mWeight').onclick = function () { setWeight(true); }; }
if (CFG.noStock) q.placeholder = 'اختر تصنيف الذهب بالوزن';

/* ===== الحجوزات ===== */
var rsvAt = 0, rsvRows = [];
function rsvDraw() {
  var cid = $('h-party').value;
  rsvRows = CFG.reservations.filter(function (r) { return !cid || kind !== 'reg' || String(r.cid) === String(cid); });
  if (rsvAt >= rsvRows.length) rsvAt = Math.max(0, rsvRows.length - 1);
  $('rsvSub').textContent = cid && kind === 'reg' ? 'حجوزات العميل المختار فقط' : 'كل الحجوزات النشطة';
  var G = 'display:grid;align-items:center;gap:8px;text-align:start;padding:5px 8px;grid-template-columns:90px 1.3fr 2fr 90px 90px 90px';
  $('rsvL').innerHTML = rsvRows.length ? '<div class="fsa-dd__h" style="' + G + '"><span>رقم الحجز</span><span>العميل</span><span>الصنف</span><span class="fsa-c">سعر الاتفاق</span><span class="fsa-c">العربون</span><span class="fsa-c">ينتهي</span></div>' + rsvRows.map(function (r, i) { return '<button type="button" role="option" class="p3-pick__item fsa-dd__i' + (i === rsvAt ? ' is-on' : '') + '" data-r="' + i + '" style="' + G + '"><span class="mono">' + esc(r.no) + '</span><span>' + esc(r.cn || '—') + '</span><span class="fsa-dd__nm">' + esc((r.code ? r.code + ' · ' : '') + (r.iname || '')) + '</span><span class="mono fsa-c">' + f(r.pr) + '</span><span class="mono fsa-c">' + f(r.dep) + '</span><span class="mono fsa-c">' + esc(r.ex || '') + '</span></button>'; }).join('') : '<div class="p3-pick__add" role="status"><p>لا حجوزات نشطة' + (cid ? ' لهذا العميل' : '') + '.</p></div>';
}
function rsvOpen() { rsvAt = 0; rsvDraw(); $('dlgRsv').hidden = false; }
function rsvPick(i) {
  var r = rsvRows[i]; if (!r) return; $('dlgRsv').hidden = true;
  fetch(CFG.url.reservation + '/' + r.id, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (res) { if (!res.ok) throw res; return res.json(); }).then(function (d) {
    L = L.filter(function (l) { return !l.rsv; });
    if (d.customer) { setKind('reg', true); setParty(d.customer.id, d.customer.name); } else { setKind('cash', true); $('d-bname').value = d.walk_in_name || ''; $('d-phone').value = d.walk_in_phone || ''; }
    var it = d.item; L.push({ t: 's', id: it.id, code: it.item_code, name: it.name || it.category || '', cost: +it.cost || 0, cond: it.condition || 'new', pr: +d.agreed_price, rsv: d.id });
    link = { id: d.id, no: d.reservation_no, dep: +d.deposit_applied };
    $('rsvTag').textContent = 'مرتبطة بالحجز ' + d.reservation_no + ' · العربون ' + f(link.dep) + ' ر.س يُخصم من المطلوب'; $('rsvTag').hidden = false;
    render(); appToast('تم ربط الحجز ' + d.reservation_no); focusLine(L.length - 1, 'pr');
  }).catch(function (res) { (res && res.json ? res.json() : Promise.resolve({})).then(function (j) { GkUi.toast((j && j.message) || 'تعذّر ربط الحجز'); }); });
}
if ($('bRsv')) $('bRsv').onclick = rsvOpen;
$('rsvL').addEventListener('mousedown', function (e) { var b = e.target.closest('[data-r]'); if (b) { e.preventDefault(); rsvPick(+b.dataset.r); } });

/* ===== تسجيل عميل سريع ===== */
if ($('bNewCust')) {
  var ncOpen = function () { return !$('dlgCust').hidden; };
  var ncShut = function () { $('dlgCust').hidden = true; pq.focus(); };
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
  $('bNewCust').onclick = function () { $('fCust').reset(); ncTax();  $('nc-err').hidden = true; $('dlgCust').hidden = false; $('nc-name').value = pq.value.trim(); $('nc-name').focus(); $('nc-name').select(); };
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
      if (!isSup) { setKind('reg', true); setParty(cx.j.id, cx.j.name); $('dlgCust').hidden = true; appToast('تمت إضافة العميل بنجاح.'); q.focus(); return; }
      return post(supUrl).then(function (sx) {
        if (cx) { setKind('reg', true); setParty(cx.j.id, cx.j.name); }
        if (!sx.ok) { if (cx) { $('dlgCust').hidden = true; GkUi.toast('حُفظ العميل، وتعذّر حفظ المورد: ' + msg(sx)); } else { err.textContent = msg(sx); err.hidden = false; } return; }
        $('dlgCust').hidden = true; appToast(cx ? 'تمت إضافة العميل والمورد بنجاح.' : 'تمت إضافة المورد بنجاح.'); (cx ? q : pq).focus();
      });
    })
    .catch(function () { err.textContent = 'تعذّر الحفظ. حاول مرة أخرى.'; err.hidden = false; })
    .then(function () { $('nc-save').disabled = false; });
  });
}

/* ===== الاستيراد ===== */
if ($('bImport')) {
  $('bImport').onclick = function () { $('dlgImp').hidden = false; $('i-type').focus(); };
  $('impClose').onclick = function () { $('dlgImp').hidden = true; $('bImport').focus(); };
  if ($('i-tpl')) $('i-type').addEventListener('change', function () { $('i-tpl').href = $('i-tpl').href.split('?')[0] + '?identifier_type=' + this.value; });
}
$('bList').onclick = function () { openList(false); };

/* ===== التحقق والحفظ ===== */
function clearErr() { document.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); }); document.querySelectorAll('.ui-field__error').forEach(function (e) { e.remove(); }); $('banner').innerHTML = ''; }
function mark(el, msg) { var fl = el.closest('.ui-field') || el.closest('.fsa-pf'); if (fl) { fl.classList.add('is-invalid'); var m = document.createElement('span'); m.className = 'ui-field__error'; m.textContent = msg; fl.appendChild(m); } el.setAttribute('aria-invalid', 'true'); }
function validate() {
  clearErr(); var er = [], first = null;
  function bad(el, msg) { mark(el, msg); er.push(msg); first = first || el; }
  if (kind === 'reg' && !$('h-party').value) bad(pq, 'اختر العميل');
  if (kind === 'cash' && !$('d-bname').value.trim()) bad($('d-bname'), 'اسم العميل النقدي مطلوب');
  if (kind === 'cash' && $('d-hastax').checked) [['d-addr', 'العنوان الوطني مطلوب'], ['d-vat', 'الرقم الضريبي مطلوب'], ['d-cr', 'رقم السجل التجاري مطلوب']].forEach(function (p) { if (!$(p[0]).value.trim()) bad($(p[0]), p[1]); });
  if (kind === 'cash' && !$('rowIdent').hidden) [['d-idt', 'نوع الهوية مطلوب'], ['d-idn', 'رقم الهوية مطلوب'], ['d-nat', 'الجنسية مطلوبة']].forEach(function (p) { if (!$(p[0]).value.trim()) bad($(p[0]), p[1]); });
  if (!L.length) { er.push('أضف قطعة واحدة على الأقل للفاتورة قبل الحفظ.'); first = first || q; }
  L.forEach(function (l, i) { if (l.t === 'w' && !(l.q > 0)) { er.push('أدخل وزن سطر الذهب رقم ' + (i + 1)); first = first || document.querySelector('#tbLines tr[data-i="' + i + '"] [data-f=q]'); } });
  var m = mode();
  if (!m) bad($('paySeg').querySelector('button'), 'اختر طريقة الدفع: نقدي أو شبكة أو تحويل أو آجل أو مختلط.');
  if (m === 'credit' && kind === 'cash' && round2(total() - depVal()) > 0.01) bad($('paySeg').querySelector('[data-m=credit]'), 'العميل النقدي لا يُباع له آجل — اختر نقدي أو شبكة أو تحويل أو مختلط.');
  if (m === 'mixed') { var d = round2(total() - depVal() - mixSum()); if (L.length && Math.abs(d) > 0.01) bad(document.querySelector('.mxa') || $('mixBox'), 'مجموع مبالغ الدفع (' + f(mixSum()) + ') لازم يساوي المطلوب (' + f(total() - depVal()) + ').'); }
  else if (m === 'cash' || m === 'card' || m === 'transfer') { if (!$('d-acct').value) bad($('d-acct'), 'اختر الحساب المستلم.'); if (m === 'card' && !$('d-card').value) bad($('d-card'), 'اختر نوع البطاقة.'); }
  if (er.length) { $('banner').innerHTML = '<div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> ' + esc(er[0]) + (er.length > 1 ? ' <small>(+' + (er.length - 1) + ' أخرى)</small>' : '') + '</p></div>'; ghyIcons($('banner')); if (first) first.focus(); }
  return er.length === 0;
}
function shortLines() { return L.filter(function (l) { return l.t === 'w' && l.q > balance(l); }); }
function send(post, print) {
  if (submitting) return; submitting = true;
  if (print) { var pr = document.createElement('input'); pr.type = 'hidden'; pr.name = 'print_after_save'; pr.value = '1'; $('frm').appendChild(pr); }
  if (post) { var h = document.createElement('input'); h.type = 'hidden'; h.name = 'post_after_save'; h.value = '1'; $('frm').appendChild(h); }
  $('frm').submit();
}
function save(post, print) {
  if (submitting || !validate()) return;
  if (!post) { send(false, print); return; }
  var sh = shortLines(), txt = 'سيتم ترحيل الفاتورة وإنشاء قيدها المحاسبي، ولا يمكن تعديلها بعد الترحيل. هل تريد المتابعة؟';
  if (sh.length) txt = 'بعض أسطر الذهب وزنها أكبر من الرصيد المتاح في المستودع (' + sh.map(function (l) { return (catById[l.cat] || {}).name; }).join('، ') + ') — قد يُرفض الترحيل أو يصير الرصيد سالبًا حسب إعدادات المساحة. ' + txt;
  GkUi.confirm(txt, { title: sh.length ? 'إتمام البيع — أصناف بلا رصيد كافٍ' : 'تأكيد الترحيل', ok: 'حفظ وترحيل', cancel: 'رجوع للتعديل', tone: 'info' }).then(function (ok) { if (ok) send(true, print); else q.focus(); });
}
$('bSave').onclick = function () { save(false); };
if ($('bPrint')) $('bPrint').onclick = function () { save(false, true); };
if ($('bPost')) $('bPost').onclick = function () { save(true); };
function dirty() { return L.length > 0 || !!$('h-party').value || !!$('d-note').value || !!$('d-bname').value; }
function leave() { if (!dirty() || submitting) { location.href = CFG.url.index; return; } GkUi.confirm('توجد بيانات غير محفوظة في هذه الفاتورة، وسيتم تجاهلها إن خرجت الآن.', { title: 'إلغاء الفاتورة؟', ok: 'إلغاء وخروج', cancel: 'متابعة التعديل', tone: 'danger' }).then(function (ok) { if (ok) { submitting = true; location.href = CFG.url.index; } }); }
$('bCancel').addEventListener('click', function (e) { e.preventDefault(); leave(); });
window.addEventListener('pageshow', function (e) { if (e.persisted) submitting = false; });
window.addEventListener('beforeunload', function (e) { if (dirty() && !submitting) { e.preventDefault(); e.returnValue = ''; } });

/* ===== حركة الصنف F3 (قراءة فقط) ===== */
function movOpen(i) {
  var l = L[i]; if (!l) { GkUi.toast('لا توجد أسطر'); return; }
  var url = l.t === 's' ? CFG.url.itemMov + '/' + l.id + '/movements' : CFG.url.goldMov + '?category=' + l.cat + '&warehouse=' + (l.wh || whDef);
  $('movH').textContent = l.t === 's' ? 'حركة الصنف ' + l.code : 'حركة رصيد ' + ((catById[l.cat] || {}).name || '');
  $('movB').innerHTML = '<p class="cmp-sub__hint">جارٍ التحميل…</p>'; $('dlgMov').hidden = false;
  fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw r; return r.json(); }).then(function (d) {
    var g = l.t !== 's', rows = d.movements || [];
    $('movB').innerHTML = rows.length ? '<table class="ui-table"><thead><tr><th>التاريخ</th><th>الحركة</th><th>المرجع</th><th>الطرف</th>' + (g ? '<th class="fsa-c">الوزن (غرام)</th>' : '') + '<th class="fsa-c">المبلغ</th><th>بواسطة</th></tr></thead><tbody>' + rows.map(function (m) { return '<tr><td class="mono">' + esc(m.date) + '</td><td>' + esc(m.label) + '</td><td class="mono">' + esc(m.ref_no || '—') + '</td><td>' + esc(m.party || '—') + '</td>' + (g ? '<td class="mono fsa-c">' + f(m.weight_g) + '</td>' : '') + '<td class="mono fsa-c">' + (m.amount == null ? '—' : f(m.amount)) + '</td><td>' + esc(m.by || '—') + '</td></tr>'; }).join('') + '</tbody></table>' : '<p class="cmp-sub__hint">لا توجد حركات مسجّلة.</p>';
  }).catch(function () { $('movB').innerHTML = '<p class="cmp-sub__hint">تعذّر تحميل الحركة (قد لا تملك صلاحية عرضها).</p>'; });
}
function movTarget() { var tr = document.activeElement && document.activeElement.closest && document.activeElement.closest('#tbLines tr'); return tr ? +tr.dataset.i : (L.length ? L.length - 1 : -1); }

/* ===== معاينة القيد الآلي (محاكاة بحتة: الخادم يحسب أسطر القيد بنفس باني الترحيل دون كتابة أي شيء ودون رقم مستند) ===== */
var pvT = null, pvSeq = 0;
var pvLast = 0, pvDirty = false;
function schedulePreview() { var b = $('entryBox'); if (!b || !b.open || !pvLast) return; pvDirty = true; var n = $('pvNote'); if (n) n.hidden = false; } /* لا تحديث تلقائي: تُحدَّث المعاينة عند الطلب فقط (كل تحديث طلب للخادم) */
function runPreview() {
  var box = $('entry'); if (!box) return;
  var wait = 3000 - (Date.now() - pvLast); if (pvLast && wait > 0) { GkUi.toast('انتظر ' + Math.ceil(wait / 1000) + ' ثوانٍ قبل تحديث المعاينة'); return; }
  pvLast = Date.now(); pvDirty = false; if ($('pvNote')) $('pvNote').hidden = true;
  if (!L.length) { box.innerHTML = '<p class="cmp-sub__hint">أضف أصنافًا لترى معاينة القيد.</p>'; return; }
  var seq = ++pvSeq; box.innerHTML = '<p class="cmp-sub__hint">جارٍ الحساب…</p>';
  var fd = new FormData($('frm')); fd.delete('post_after_save'); fd.delete('print_after_save');
  fetch(CFG.url.preview, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); }).then(function (x) {
    if (seq !== pvSeq) return;
    if (!x.ok) { var msg = x.j && x.j.errors ? Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; })[0] : (x.j && x.j.message) || 'تعذّرت المعاينة'; box.innerHTML = '<p class="cmp-sub__hint">لا يمكن إظهار القيد الآن: ' + esc(msg) + '</p>'; return; }
    box.innerHTML = x.j.lines.map(function (l) { return '<div><b>' + (l.debit > 0 ? 'مدين' : 'دائن') + '</b><span>' + esc((l.code ? l.code + ' · ' : '') + (l.account || '')) + '</span><span class="mono">' + f(l.debit > 0 ? l.debit : l.credit) + '</span></div>'; }).join('') + '<p class="cmp-sub__hint" style="margin:8px 0 0">معاينة فقط — رقم الفاتورة ورقم القيد يُعيَّنان عند الحفظ والترحيل.</p>';
  }).catch(function () { if (seq === pvSeq) box.innerHTML = '<p class="cmp-sub__hint">تعذّرت المعاينة.</p>'; });
}
if ($('entryBox')) {
  $('entryBox').addEventListener('toggle', function () { if (this.open && (!pvLast || pvDirty)) runPreview(); });
  $('pvRefresh').addEventListener('click', function (e) { e.preventDefault(); runPreview(); });
}

/* ===== المفاتيح ===== */
function dlgOpen() { return !$('dlgRsv').hidden || !$('dlgMov').hidden || ($('dlgImp') && !$('dlgImp').hidden) || ($('dlgCust') && !$('dlgCust').hidden); }
document.addEventListener('keydown', function (e) {
  var k = e.key, mod = e.ctrlKey || e.metaKey;
  if (GkUi.dialogOpen()) return;
  if (!$('dlgRsv').hidden) { e.preventDefault(); e.stopImmediatePropagation(); if (k === 'Escape') { $('dlgRsv').hidden = true; $('bRsv').focus(); } else if (k === 'ArrowDown') { rsvAt = Math.min(rsvRows.length - 1, rsvAt + 1); rsvDraw(); } else if (k === 'ArrowUp') { rsvAt = Math.max(0, rsvAt - 1); rsvDraw(); } else if (k === 'Enter') { rsvPick(rsvAt); } return; }
  if (!$('dlgMov').hidden) { e.preventDefault(); e.stopImmediatePropagation(); if (k === 'Escape' || k === 'F3') { $('dlgMov').hidden = true; q.focus(); } return; }
  if ($('dlgCust') && !$('dlgCust').hidden) { if (k === 'Escape') { e.preventDefault(); $('nc-close').click(); } else if (mod && e.code === 'KeyS') { e.preventDefault(); if (!$('nc-save').disabled) $('fCust').requestSubmit(); } return; }
  if ($('dlgImp') && !$('dlgImp').hidden) { if (k === 'Escape') { e.preventDefault(); $('impClose').click(); } return; }
  if (mod && e.code === 'KeyS') { e.preventDefault(); save(false); return; }
  if (mod && e.code === 'KeyP') { e.preventDefault(); if ($('bPrint')) save(false, true); return; }
  if (k === 'F3') { e.preventDefault(); movOpen(movTarget()); return; }
  if (k === 'F9' || (mod && k === 'Enter')) { if ($('bPost')) { e.preventDefault(); save(true); } return; }
  if (e.altKey && k === '1') { e.preventDefault(); setKind('reg'); return; }
  if (e.altKey && k === '2') { e.preventDefault(); setKind('cash'); return; }
  if (k === 'F4') { e.preventDefault(); openList(false); return; }
  if (k === 'F2') { e.preventDefault(); openList(true); return; }
  if (k === 'F7' || k === 'Insert') { e.preventDefault(); q.focus(); return; }
  if (k === 'Escape') { if (!dd.hidden) { closeList(); e.preventDefault(); return; } if (!pd.hidden) { pd.hidden = true; e.preventDefault(); return; } e.preventDefault(); leave(); }
}, true);

GkNav.init({
  root: '#frm', stops: '#cmp-bar-tools a, #cmp-bar-tools button',
  modal: function () { return dlgOpen() || GkUi.dialogOpen(); },
  enter: function (e, el) {
    if (el === q && !e.shiftKey) return searchEnter();
    if (el === pq && !pd.hidden && pres.length) { var c = pres[pact >= 0 ? pact : 0]; setParty(c.id, c.name); return true; }
    if (!CFG.noStock && el.dataset && el.dataset.f === 'mk' && !e.shiftKey) { var i = +el.closest('tr').dataset.i, l = L[i]; if (l && l.t === 'w') { addGoldLine(l.cat, i, l); return true; } }
    return false;
  },
  arrow: function (e, el, dir) {
    if (el === q && dir === 'up' && !actTouched) { closeList(); return false; } /* سهم فوق دون اختيار من القائمة ينقل للحقل الذي فوق */
    if (el === q && !dd.hidden && results.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); moveAct(dir === 'down' ? 1 : -1); return true; }
    if (el === pq && !pd.hidden && pres.length && (dir === 'up' || dir === 'down')) { e.preventDefault(); pact = Math.max(0, Math.min(pres.length - 1, pact + (dir === 'down' ? 1 : -1))); drawParty(); return true; }
    return false;
  }
});

/* ===== تهيئة ===== */
if (!CFG.noStock) setTimeout(function () { ensureGold(function () {}); }, 400); /* جلب أسعار الذهب مسبقًا في الخلفية حتى لا يتأخر أول اختيار تصنيف */
CFG.initial.forEach(function (l) { L.push(l); });
if (CFG.link) { link = { id: CFG.link.id, no: CFG.link.no, dep: CFG.link.dep }; L.forEach(function (l) { if (l.t === 's') l.rsv = CFG.link.id; }); $('rsvTag').textContent = 'مرتبطة بالحجز ' + CFG.link.no + ' · العربون ' + f(CFG.link.dep) + ' ر.س يُخصم من المطلوب'; $('rsvTag').hidden = false; if (CFG.link.cid) setParty(CFG.link.cid, CFG.link.cname); else { kind = 'cash'; $('d-bname').value = CFG.link.cname || ''; } }
else if (CFG.oldParty && CFG.oldParty.name) setParty(CFG.oldParty.id, CFG.oldParty.name);
setKind(kind, true);
var om = CFG.old.payMethod, ospl = CFG.old.payMode === 'split';
if (ospl && CFG.old.splits && CFG.old.splits.length) { mixN = Math.max(2, CFG.old.splits.length); setMode('mixed'); renderMix(CFG.old.splits.map(function (s) { return { method: s.method, amount: s.amount, acct: s.cash_account_id, card: s.card_type_id || s.card_label || '' }; })); }
else if (om) { setMode(om); if (CFG.old.acct) $('d-acct').value = CFG.old.acct; if (CFG.old.card) $('d-card').value = CFG.old.card; }
render();
});
</script>
@endpush
