{{-- V2 «إنشاء فاتورة شراء» — مبنية من docs/design-proposals/purchases/create/A-2-create-frame.html (التصميم المعتمد: إدخال داخل صفوف الجدول + صف تفاصيل Alt+D)
     على v2.layouts.gk. تُرسل إلى نفس purchase-invoices.store بنفس أسماء الحقول القديمة (lines[i][...]). تُحمَّل تلقائيًا بدل purchase-invoices.create لمستخدمي V2. --}}
@extends('v2.layouts.gk')

@section('title', isset($invoice) ? (($withLineIds ?? false) ? 'تصحيح فاتورة شراء مُرحّلة' : 'تعديل فاتورة شراء') : 'فاتورة شراء جديدة')

@php
    use App\Support\DocumentEditFeatures;
    use App\Support\PurchaseLineTabs;

    $weightWs = current_workspace_is_weight();
    $canPost = current_employee_can_route('purchase-invoices.post');
    $canImport = current_employee_can_route('purchase-invoices.import.upload');
    $canTemplate = current_employee_can_route('purchase-invoices.import.template');
    $canQuickCustomer = current_employee_can_route('customers.store');
    $canQuickSupplier = current_employee_can_route('suppliers.store');

    $pieceCats = $categories->filter(fn ($c) => $c->tracking_mode !== 'weight_pool')->values();
    $poolCats = $categories->filter(fn ($c) => $c->tracking_mode === 'weight_pool')->values();

    $voucher = $fromVoucher ?? null;
    $prefill = $partyPrefill ?? null;
    $oldType = old('party_type', $prefill['type'] ?? 'cash_customer');
    $kindKey = ['supplier' => 'supplier', 'customer' => 'customer', 'cash_customer' => 'cash'][$oldType] ?? 'cash';
    $selectedParty = $prefill['selected'] ?? null;
    if (old('party_id')) {
        $m = $oldType === 'customer' ? \App\Models\Customer::find(old('party_id')) : \App\Models\Supplier::find(old('party_id'));
        $selectedParty = $m ? ['id' => $m->id, 'name' => $m->name, 'number' => $m->number] : null;
    }
    $oldTiming = old('payment_timing', 'deferred');
    $oldTax = old('tax_mode', $weightWs ? 'no_tax' : 'vat_15');
    $oldMethod = old('payment_method', 'cash');
    $oldAcct = old('cash_account_id', '');
    $dateVal = str_replace('-', '/', old('invoice_date', now()->format('Y-m-d')));
    $birthVal = str_replace('-', '/', (string) old('walk_in_birth_date', $prefill['walk_in_birth_date'] ?? ''));

    $cfg = [
        'cats' => $pieceCats->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name, 'karat' => $c->karat ? (string) (int) $c->karat : ''])->values(),
        'pool' => $poolCats->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name, 'karat' => $c->karat])->values(),
        'whs' => $warehouses->map(fn ($w) => ['id' => (string) $w->id, 'name' => $w->name])->values(),
        'vdefs' => $variantDefinitions->map(fn ($v) => ['id' => (string) $v->id, 'name' => $v->name])->values(),
        'pin' => collect(DocumentEditFeatures::pinnedVariantIds())->map(fn ($i) => (string) $i)->values(),
        'poolWh' => (string) (DocumentEditFeatures::defaultWeightWarehouseId() ?? ''),
        'nameIsCode' => DocumentEditFeatures::nameIsItemCode(),
        'showAdd' => DocumentEditFeatures::showAdditionalCost(),
        'tabs' => PurchaseLineTabs::visible(),
        'tab' => PurchaseLineTabs::default(),
        'payDefaults' => $paymentDefaults ?? [],
        'initial' => $initialLines ?? [],
        'unmatched' => $importUnmatchedColumns ?? [],
        'kind' => $kindKey,
        'fix' => ($withLineIds ?? false) ? ['lockParty' => (bool) ($lockParty ?? false), 'lockSettle' => (bool) ($lockSettlement ?? false), 'lockCat' => (bool) ($lockExistingCategory ?? false)] : null,
        'timing' => $oldTiming,
        'party' => $selectedParty,
        'hasVoucher' => (bool) $voucher,
        'url' => [
            'customers' => route('customers.search'), 'suppliers' => route('suppliers.search'),
            'customerStore' => $canQuickCustomer ? route('customers.store') : null, 'supplierStore' => $canQuickSupplier ? route('suppliers.store') : null,
            'import' => route('purchase-invoices.import.upload'), 'gold' => route('gold-price.current'), 'index' => route('purchase-invoices.index'),
        ],
    ];
    $fieldErrors = collect($errors->getBag('default')->getMessages())->reject(fn ($m, $k) => str_starts_with($k, 'lines.'))->flatten();
@endphp

@push('head')
<style>
.gk-root .ui-date__chev{display:none}
.gk-root .ui-field--date .ui-date .ui-input.ui-date__text{padding-left:44px!important;padding-right:10px}
.gk-root .ui-field--date .ui-date__btn{left:4px}
[hidden]{display:none!important}
#banner{flex:none}
#banner:empty{display:none}
#banner .erp-banner{display:flex;align-items:center;gap:8px;height:auto;max-height:none;min-height:30px;overflow:visible;padding:6px 12px;margin-bottom:4px;border:1px solid var(--c-danger-line);background:var(--c-danger-tint);color:var(--c-danger);border-radius:4px}
#banner .erp-banner p{margin:0;color:var(--c-ink)}
#banner .erp-banner b{color:var(--c-danger)}
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.fsa-bar{position:static}@media (min-height:900px){.fsa-bar{position:sticky;bottom:0}}
.fsa-wrap{min-height:150px}
.fsa-bar .fsa-pf{position:relative}.fsa-bar .fsa-pf .ui-field__error{position:absolute;inset-inline-start:0;top:100%;white-space:nowrap;margin:2px 0 0}
.jw-mode{display:inline-flex;margin-inline-start:auto}
.pc-grid .ui-input{width:100%;min-width:0}
.pc-grid td{vertical-align:middle}
.pc-two{display:flex;gap:4px}
.pc-det td{background:var(--c-tint,#f4f7fb)}
.pc-det .p3e-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:8px;padding:6px 4px}
.pc-det .wide{grid-column:span 2}
.pc-grid .is-invalid{border-color:var(--c-danger)!important;background:var(--c-danger-tint)}
.pc-det .half{grid-column:span 3}.pc-det .w4{grid-column:span 4}
.pc-sec{border:1px solid var(--c-line,#d9dee7);border-radius:6px;background:#fff;padding:8px}.pc-sec h4{margin:0 0 6px;font-size:12.5px}.pc-sec h4 small{color:var(--c-muted);font-weight:400;margin-inline-start:6px}
.pc-vt{width:100%;border-collapse:collapse}.pc-vt td{padding:2px 3px}.pc-vt td:last-child{width:46px}
.pc-add{width:100%;margin-top:4px;border-style:dashed}
.pc-imgs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:6px}.pc-imgs:empty{display:none}
.pc-img{position:relative;width:52px;height:52px;border:1px solid var(--c-line,#d9dee7);border-radius:8px;overflow:hidden;background:#eef1f5}.pc-img img{width:100%;height:100%;object-fit:cover;display:block}.pc-img.is-x{border-color:#16856b}
.pc-img button{position:absolute;top:2px;inset-inline-end:2px;width:18px;height:18px;border-radius:50%;border:0;background:#dc2626;color:#fff;font-size:11px;line-height:18px;cursor:pointer;padding:0}
.pc-drop{display:flex;flex-direction:column;align-items:center;gap:0;border:2px dashed var(--c-line,#d9dee7);border-radius:8px;padding:6px 8px;cursor:pointer;text-align:center;font-size:12px;background:#f8fafc}.pc-drop small{color:var(--c-muted);font-size:10.5px}
.pc-drop.is-over{border-color:var(--c-brand,#3f4f6b);background:#eef3fb}
.p3e-fs textarea.ui-input{height:auto;min-height:44px;padding-block:3px}
.pc-sum{font-size:12px;color:var(--c-muted)}
.pc-err{display:block;color:var(--c-danger);font-size:11px;margin-top:2px}
.pc-grid tr.is-err td{background:var(--c-danger-tint)}
.sv-dlg{position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.35);display:flex;align-items:center;justify-content:center}
.sv-dlg[hidden]{display:none}
.sv-pick{position:relative}
</style>
@include('v2.partials._quick-party-css')
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
    <div class="cmp-bar">
        <a href="{{ route('purchase-invoices.index') }}" class="cmp-bar__sec" aria-label="المشتريات"><i data-ic="truck" data-s="16"></i><span>المشتريات</span></a>
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('purchase-invoices.index') }}" class="cmp-bar__page">فواتير الشراء</a>
        <div class="cmp-bar__tools" id="cmp-bar-tools">
            <div class="cbt cbt--page">
                <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
                <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ isset($invoice) ? (($withLineIds ?? false) ? "تصحيح فاتورة شراء مُرحّلة " : "تعديل فاتورة شراء ").$invoice->invoice_no : "فاتورة شراء جديدة" }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>{{ ($withLineIds ?? false) ? "مُرحّل" : "مسودة" }}</span></h1></div>
                <span class="cbt__sp"></span>
                <div class="ui-page-header__actions cbt__acts">
                    <a href="{{ isset($invoice) ? route('purchase-invoices.show', $invoice) : route('purchase-invoices.index') }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
                    @if (! isset($invoice) && current_employee_can_route('purchase-invoices.print'))
                    <button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bPrint" title="حفظ وطباعة (Ctrl+P)"><i data-ic="print" data-s="15" data-w="1.8"></i>حفظ وطباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></button>
                    @endif
                    <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ المسودة (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>{{ ($withLineIds ?? false) ? 'حفظ التصحيح' : 'حفظ' }} <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
                    @if ($canPost && ! isset($invoice))
                    <button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bPost" disabled title="حفظ وترحيل (F9)"><i data-ic="check" data-s="15" data-w="2"></i>حفظ وترحيل <kbd class="p3-kbd" dir="ltr">F9</kbd></button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</nav>
@endsection

@section('gk_keys')
    <span><kbd dir="ltr">Insert</kbd> سطر جديد</span>
    <span><kbd dir="ltr">Alt+1/2/3/4</kbd> نقدي / الكل / مورد / عميل</span>
    <span><kbd dir="ltr">Alt+D</kbd> تفاصيل السطر</span>
    <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
    @if ($canPost)<span><kbd dir="ltr">F9</kbd> حفظ وترحيل</span>@endif
    <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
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
    @if (! empty($importUnmatchedColumns))
        <div class="erp-banner erp-banner--alert" role="status" style="margin-bottom:4px"><i data-ic="info" data-s="18"></i><p><b>أعمدة بملف الإكسل ما تطابقت مع أي متغير معرّف، تم تجاهلها:</b> {{ implode('، ', $importUnmatchedColumns) }}</p></div>
    @endif
    @if ($voucher)
        <div class="erp-banner" role="status" style="margin-bottom:4px;border-color:#9bd3c2;background:#effaf6;color:#0f5c47"><i data-ic="info" data-s="18"></i><p style="margin:0">فاتورة من سند الشراء <b dir="ltr" style="color:inherit">{{ $voucher->voucher_no }}</b> — الطرف والقطع وصورها معبّأة مسبقًا. راجعها ثم احفظ. <a href="{{ route('purchase-vouchers.show', $voucher) }}" data-nav-stop>عرض السند</a></p></div>
    @endif

    <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ isset($invoice) ? route('purchase-invoices.update', $invoice) : route('purchase-invoices.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @isset($invoice) @method('PUT') @endisset
        <div id="hid"></div>
        <input type="hidden" name="party_type" id="h-ptype" value="{{ $oldType }}">
        <input type="hidden" name="payment_timing" id="h-timing" value="{{ $oldTiming }}">
        @if ($voucher)<input type="hidden" name="purchase_voucher_id" value="{{ $voucher->id }}">@endif

        <section class="ui-card fsa-card" aria-label="بيانات الطرف المصدر والفاتورة">
            <div class="p3e-grid fsa-head">
                <div class="fsa-c-cust fsa-cust">
                    <div class="p3-addrow" id="rowParty">
                        <div class="ui-field" style="position:relative"><label for="d-psearch" class="ui-field__label" id="partyLbl">بحث عن المورد *</label>
                            <div class="ui-field__control"><input id="d-psearch" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-pdd" placeholder="ابحث بالاسم أو رقم الـID..."><input type="hidden" id="d-party" name="party_id" value="{{ old('party_id', $selectedParty['id'] ?? '') }}"></div>
                            <div id="d-pdd" class="fsa-dd" role="listbox" hidden style="position:absolute;inset-inline:0;top:100%;z-index:40"></div>
                            <span id="pBadge" class="ui-chip ui-chip--ok" hidden style="margin-top:4px;align-self:flex-start"></span>@include('v2.partials._party-info')@include('v2.partials._image-compress')<div id="partyInfo" class="fsa-pinfo" role="status" hidden></div></div>
                        <button class="ui-btn ui-btn--soft ui-btn--sm p3-addrow__btn" data-nav-stop type="button" id="bAddParty" aria-label="إضافة طرف" title="إضافة مورد"><i data-ic="plus" data-s="18" data-w="2"></i></button>
                    </div>
                    <div class="ui-field" id="rowCash" hidden><label for="d-bname" class="ui-field__label">اسم العميل النقدي *</label><div class="ui-field__control"><input id="d-bname" name="walk_in_name" class="ui-input ease" maxlength="150" placeholder="اكتب اسم العميل" value="{{ old('walk_in_name', $prefill['walk_in_name'] ?? '') }}"></div></div>
                </div>
                <div class="ui-field fsa-m-s"><label class="ui-field__label" id="d-kindlbl">نوع الطرف المصدر</label>
                    <div class="ui-field__control"><span class="p3-seg" role="group" aria-labelledby="d-kindlbl" id="kindSeg"><button type="button" data-k="cash" aria-pressed="true">عميل نقدي</button><button type="button" data-k="any" aria-pressed="false" title="بحث واحد في الموردين والعملاء">الكل</button><button type="button" data-k="supplier" aria-pressed="false">مورد</button><button type="button" data-k="customer" aria-pressed="false">عميل</button></span></div></div>
                <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ الفاتورة *</label><input id="d-date" name="invoice_date" class="ui-input mono ease" value="{{ $dateVal }}" type="text" data-date></div>
            </div>

            <div class="p3e-grid fsa-more">
                <div class="ui-field fsa-m-s"><label class="ui-field__label" id="d-tmlbl">توقيت التسديد</label>
                    <div class="ui-field__control"><span class="p3-seg" role="group" aria-labelledby="d-tmlbl" id="tmSeg"><button type="button" data-t="deferred" aria-pressed="true" id="tmDef">آجل</button><button type="button" data-t="immediate" aria-pressed="false">فوري</button></span></div>
                    <small class="cmp-sub__hint" id="tmHint" style="margin:2px 0 0">يُسدَّد لاحقًا على حساب الطرف المصدر</small></div>
                <div class="ui-field fsa-m-s" id="rowMeth" hidden><label for="d-meth" class="ui-field__label">طريقة السداد *</label><div class="ui-field__control"><select id="d-meth" name="payment_method" class="ui-input ease"><option value="cash" @selected($oldMethod === 'cash')>نقدًا</option><option value="transfer" @selected($oldMethod === 'transfer')>تحويل بنكي</option><option value="card" @selected($oldMethod === 'card')>بطاقة</option></select></div></div>
                <div class="ui-field fsa-m-s" id="rowAcct" hidden><label for="d-acct" class="ui-field__label">الحساب المسدَّد منه *</label><div class="ui-field__control"><select id="d-acct" name="cash_account_id" class="ui-input ease"><option value="">اختر صندوقًا أو حسابًا بنكيًا…</option>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}" @selected((string) $oldAcct === (string) $a->id)>{{ $a->name }}</option>@endforeach</select></div></div>
                <div class="ui-field fsa-m-s"><label for="d-tax" class="ui-field__label">نوع الضريبة</label>
                    <div class="ui-field__control"><select id="d-tax" name="tax_mode" class="ui-input ease"><option value="no_tax" @selected($oldTax === 'no_tax')>بدون ضريبة</option><option value="vat_15" @selected($oldTax === 'vat_15')>+ ضريبة 15% (غير شامل)</option><option value="vat_15_inclusive" @selected($oldTax === 'vat_15_inclusive')>شامل الضريبة (15%)</option></select></div></div>
                <div class="fsa-m-w"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
                    <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000" value="{{ old('notes', $prefill['notes'] ?? '') }}"></div></div></div>
            </div>
            <div class="p3e-grid fsa-more" id="rowIdent" hidden>
                <div class="ui-field fsa-m-s"><label for="d-phone" class="ui-field__label">رقم الجوال (اختياري)</label><div class="ui-field__control"><input id="d-phone" name="walk_in_phone" class="ui-input mono ease" inputmode="tel" dir="ltr" maxlength="30" placeholder="05xxxxxxxx" value="{{ old('walk_in_phone', $prefill['walk_in_phone'] ?? '') }}"></div></div>
                <div class="ui-field fsa-m-s"><label for="d-idn" class="ui-field__label">رقم الهوية *</label><div class="ui-field__control"><input id="d-idn" name="walk_in_identity_number" class="ui-input mono ease" dir="ltr" maxlength="50" inputmode="numeric" value="{{ old('walk_in_identity_number', $prefill['walk_in_identity_number'] ?? '') }}"></div></div>
                <div class="ui-field fsa-m-s"><label for="d-nat" class="ui-field__label">الجنسية *</label><div class="ui-field__control"><select id="d-nat" name="walk_in_nationality_country_id" class="ui-input ease"><option value="">اختر الجنسية…</option>@foreach ($countries as $c)<option value="{{ $c->id }}" @selected((string) old('walk_in_nationality_country_id', $prefill['walk_in_nationality_country_id'] ?? '') === (string) $c->id)>{{ $c->country_name_ar }}</option>@endforeach</select></div></div>
                <div class="ui-field ui-field--date fsa-m-s"><label for="d-birth" class="ui-field__label">تاريخ الميلاد (اختياري)</label><input id="d-birth" name="walk_in_birth_date" class="ui-input mono ease" type="text" data-date value="{{ $birthVal }}"></div>
                <p class="cmp-sub__hint fsa-m-w" style="margin:0;align-self:end">العميل النقدي يُسدَّد له فورًا من الصندوق؛ الآجل غير متاح.</p>
            </div>
        </section>

        @if ($withLineIds ?? false)
        <section class="ui-card fsa-card" aria-label="تصحيح مستند مُرحّل" style="border-color:#fde68a;background:#fffbeb">
            <p style="margin:0 0 6px;color:#92400e;font-size:13px"><b>هذا المستند مُرحّل.</b> حفظ التعديل يعيد بناء القيد المحاسبي وأثر المخزون في مكانهما بلا إلغاء ترحيل وبلا تغيير الرقم. القطع التي تحرّكت بعد الترحيل تظهر مقفلة؛ لإخراجها استخدم المرتجع.</p>
            @if (!empty($headerLockNote))<p style="margin:0 0 6px;color:#92400e;font-size:12px">{{ $headerLockNote }}</p>@endif
            <div class="ui-field"><label for="d-reason" class="ui-field__label">سبب التصحيح * <small class="dv-dim">(10 أحرف على الأقل — يُحفظ بسجل العمليات)</small></label>
                <div class="ui-field__control"><textarea id="d-reason" name="correction_reason" class="ui-input" rows="2" minlength="10" required style="height:auto;padding:6px 8px" placeholder="اكتب سببًا واضحًا للتصحيح">{{ old('correction_reason') }}</textarea></div></div>
        </section>
        @endif

        <section class="ui-card fsa-items" aria-label="القطع">
            <div class="fsa-tools p1c-tools">
                <span class="jw-mode p3-seg" role="group" aria-label="نوع السطر" id="modeSeg" style="margin-inline-start:0"><button type="button" id="mPiece" aria-pressed="true">قطعة</button><button type="button" id="mWeight" aria-pressed="false">ذهب بالوزن</button></span>
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bAdd"><i data-ic="plus" data-s="14" data-w="2"></i>إضافة سطر <kbd class="p3-kbd" dir="ltr">Insert</kbd></button>
                @if ($canImport)
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bImport"><i data-ic="upload" data-s="18" data-w="2"></i>استيراد من Excel</button>
                @endif
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bFold" title="طيّ/فتح تفاصيل كل القطع"><i data-ic="list" data-s="14" data-w="1.8"></i><span>فتح كل التفاصيل</span></button>
                <span class="pc-sum" id="lineInfo"></span>
            </div>

            <div class="ui-table-wrap fsa-wrap">
                <table class="ui-table p3-lines fsa-grid pc-grid">
                    <thead><tr><th class="fsa-n">#</th><th style="width:130px">الصنف *</th><th class="p3-wrap">اسم القطعة *</th><th class="fsa-c" style="width:78px">العيار *</th><th class="fsa-c" style="width:100px">الوزن (جم) *</th><th class="fsa-c" style="width:150px">النقاء / اللون</th><th class="fsa-c" style="width:110px">التكلفة من المورد *</th><th class="fsa-c" style="width:100px" id="thAdd">تكلفة إضافية</th><th class="fsa-c" style="width:100px">سعر البيع</th><th class="fsa-x" style="width:74px"></th></tr></thead>
                    <tbody id="tbLines"></tbody>
                    <tbody>
                        <tr class="fsa-entry">
                            <td class="fsa-n" id="nextNo">1</td>
                            <td colspan="9" class="fsa-hint" id="hint">أضف قطعة يدويًا بـ«إضافة سطر» أو <kbd class="p3-kbd" dir="ltr">Insert</kbd>@if ($canImport)، أو استورد قطع الفاتورة من ملف Excel @endif.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <details class="ui-card p1c-fold sec-tint sec-tint--end p3e-fold">
            <summary data-nav-stop tabindex="0"><span><i data-ic="book" data-s="16" data-w="1.8"></i>معاينة القيد الآلي</span><span class="muted" style="font-weight:400;font-size:12px">عرض</span></summary>
            <p class="cmp-sub__hint" style="margin:0 0 10px">معاينة تقديرية في المتصفح؛ القيد الفعلي يُنشأ عند الترحيل فقط ولا يُنشأ للمسودة أبدًا. التكلفة الإضافية لا تدخل القيد (تُضاف على تكلفة القطعة فقط).</p>
            <div class="erp-entry erp-entry--stack" id="entry" data-nav-skip></div>
        </details>

        <section class="ui-card p3e-bar fsa-bar" aria-label="التسديد والإجماليات">
            <div class="fsa-pay">
                <div class="fsa-pay__grp"><span class="fsa-pay__lbl">التسديد</span><span id="payTxt" class="pc-sum" style="color:var(--c-ink)">آجل — على حساب الطرف المصدر</span></div>
                <span class="fsa-sp"></span>
                <dl class="fsa-tot">
                    <div><dt>عدد القطع</dt><dd class="mono" id="tCnt">0</dd></div>
                    <div id="tAddBox"><dt>تكلفة إضافية <small>(خارج الفاتورة)</small></dt><dd class="mono" id="tAdd">0.00</dd></div>
                    <div><dt>مبلغ الفاتورة قبل الضريبة</dt><dd class="mono" id="tNet">0.00</dd></div>
                    <div><dt>ضريبة المدخلات 15%</dt><dd class="mono" id="tVat">0.00</dd></div>
                </dl>
                <span class="fsa-sep"></span>
                <div class="fsa-grand"><small>الإجمالي</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
            </div>
        </section>
    </form>
</div>

{{-- حوار إضافة طرف سريعة --}}
@include('v2.partials._quick-party-dialog')

{{-- حاسبة السعر (مودال يعيد القيمة إلى الحقل): نفس منطق _price-mini-calc القديم (ضرب/قسمة/مبلغ ثابت/نسبة فوق التكلفة) --}}
<div id="dlgCalc" class="sv-dlg" role="dialog" aria-modal="true" aria-label="حاسبة السعر" hidden>
    <div class="ui-card p3e p3e-fs" style="width:460px;max-width:92vw;padding:14px 16px;display:grid;gap:10px;background:#fff">
        <h2 style="margin:0;font-size:14px">حاسبة السعر — <span id="cName"></span></h2>
        <p class="cmp-sub__hint" style="margin:0">تحسب سعر البيع أو سعر الكرت من تكلفة القطعة، وتعيد الناتج إلى الحقل.</p>
        <div class="p3e-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div class="ui-field"><label class="ui-field__label" for="c-base">الأساس</label><div class="ui-field__control"><select id="c-base" class="ui-input"><option value="cost">التكلفة الأساسية فقط</option><option value="total">التكلفة + الإضافية</option></select></div></div>
            <div class="ui-field"><label class="ui-field__label" for="c-op">العملية</label><div class="ui-field__control"><select id="c-op" class="ui-input"><option value="mul">ضرب في رقم (×)</option><option value="div">قسمة على رقم (÷)</option><option value="fix">إضافة مبلغ ثابت (+)</option><option value="pct">إضافة نسبة (%)</option></select></div></div>
            <div class="ui-field"><label class="ui-field__label" for="c-v" id="c-vl">الرقم</label><div class="ui-field__control"><input id="c-v" class="ui-input mono" value="" inputmode="decimal"></div></div>
            <div class="ui-field"><label class="ui-field__label">الأساس المحسوب</label><div class="ui-field__control"><output class="ui-input mono" id="c-w"></output></div></div>
        </div>
        <div class="cmp-sub__hint" style="margin:0">الناتج: <b class="mono" id="c-r">0.00</b> ر.س</div>
        <div style="display:flex;gap:6px;justify-content:flex-start;flex-wrap:wrap">
            <button type="button" class="ui-btn ui-btn--primary ui-btn--sm" id="cSell">استخدام كسعر بيع <kbd class="p3-kbd" dir="ltr">Enter</kbd></button>
            <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="cCard">استخدام كسعر كرت</button>
            <button type="button" class="ui-btn ui-btn--plain ui-btn--sm" id="cNo">إغلاق <kbd class="p3-kbd" dir="ltr">Esc</kbd></button>
        </div>
    </div>
</div>

{{-- حوار الاستيراد (يرفع بـfetch ويُضيف الأسطر داخل الصفحة بلا إعادة تحميل) --}}
@if ($canImport)
<div id="dlgImp" class="sv-dlg" role="dialog" aria-modal="true" aria-label="استيراد من Excel" hidden>
    <div class="ui-card p3e p3e-fs" style="width:460px;max-width:92vw;padding:14px 16px;display:grid;gap:10px;background:#fff">
        <h2 style="margin:0;font-size:14px">استيراد قطع من Excel</h2>
        <p class="cmp-sub__hint" style="margin:0">تُضاف القطع إلى هذه الفاتورة كأسطر قابلة للتعديل قبل الحفظ (قطعة بكل سطر).</p>
        <div id="iErr" class="erp-banner erp-banner--alert" hidden role="alert"></div>
        <div class="ui-field"><label class="ui-field__label" for="i-wh">المستودع *</label><div class="ui-field__control"><select id="i-wh" class="ui-input">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div></div>
        <div class="ui-field"><label class="ui-field__label" for="i-file">ملف Excel *</label><div class="ui-field__control"><input id="i-file" type="file" class="ui-input" accept=".xlsx,.xls"></div></div>
        @if ($canTemplate)<a href="{{ route('purchase-invoices.import.template') }}" class="p3-pick__link" style="font-size:12px" data-nav-stop>تحميل نموذج الملف</a>@endif
        <div style="display:flex;gap:6px;justify-content:flex-start">
            <button type="button" class="ui-btn ui-btn--primary ui-btn--sm" id="iOk">استيراد <kbd class="p3-kbd" dir="ltr">Enter</kbd></button>
            <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="iNo">إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></button>
        </div>
    </div>
</div>
@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
var CFG = @json($cfg), SERVER_ERRORS = @json($fieldErrors->values());
@include('v2.purchase-invoices._create-js')
});
</script>
@endpush
