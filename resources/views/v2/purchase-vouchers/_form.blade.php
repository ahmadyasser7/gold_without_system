{{-- نموذج سند شراء V2 (إنشاء/تعديل) بنمط صفحات الفواتير (مثل سند العرض). $voucher|null $countries $categories $variantDefinitions
     الإرسال النموذجي العادي (POST/PUT) بنفس أسماء الحقول القديمة: lines[i][...] و id_images[] و keep_id_image_ids[]. --}}
@php
    $edit = ! empty($voucher);
    $action = $edit ? route('purchase-vouchers.update', $voucher) : route('purchase-vouchers.store');
    $back = $edit ? route('purchase-vouchers.show', $voucher) : route('purchase-vouchers.index');
    $ctype = old('customer_type', $voucher->customer_type ?? \App\Models\PurchaseVoucher::TYPE_REGISTERED);
    $ctype = $ctype === 'cash' ? 'cash' : 'registered';
    $ns = current_workspace_is_no_stock();
    $cid = old('customer_id', $voucher->customer_id ?? null);
    $sid = $ns ? old('supplier_id', $voucher->supplier_id ?? null) : null;
    $sup = $sid ? \App\Models\Supplier::withTrashed()->find($sid) : null;
    $cust = $cid ? \App\Models\Customer::withTrashed()->find($cid) : null;
    $selectedParty = $cust ? ['id' => $cust->id, 'name' => $cust->name, 'number' => $cust->number, 'type' => 'customer'] : ($sup ? ['id' => $sup->id, 'name' => $sup->name, 'number' => $sup->number, 'type' => 'supplier'] : null);
    $existingImages = $edit ? $voucher->images()->get()->keyBy('id') : collect();
    $imgUrl = fn ($img) => $edit ? route('purchase-vouchers.image', [$voucher, $img]) : '';
    $mapImg = fn ($img) => ['id' => $img->id, 'src' => $imgUrl($img)];
    $canQuickCustomer = current_employee_can_route('customers.store');
    if (is_array(old('lines'))) {
        $lines = collect(old('lines'))->map(fn ($r) => [
            'id' => $r['id'] ?? '', 'category_id' => $r['category_id'] ?? '', 'name' => $r['name'] ?? '', 'extra_number' => $r['extra_number'] ?? '', 'model_number' => $r['model_number'] ?? '',
            'karat' => $r['karat'] ?? '', 'purity' => $r['purity'] ?? '', 'color' => $r['color'] ?? '', 'weight_g' => $r['weight_g'] ?? '', 'cost' => $r['cost'] ?? '', 'additional_cost' => $r['additional_cost'] ?? '',
            'sell_price' => $r['sell_price'] ?? '', 'card_price' => $r['card_price'] ?? '', 'condition' => $r['condition'] ?? 'new', 'description' => $r['description'] ?? '',
            'variants' => collect($r['variants'] ?? [])->map(fn ($v) => ['d' => $v['variant_definition_id'] ?? '', 'v' => $v['value'] ?? ''])->values()->all(),
            'images' => collect($r['keep_image_ids'] ?? [])->map(fn ($i) => $existingImages->get((int) $i))->filter()->map($mapImg)->values()->all(),
        ])->values()->all();
        $idImgs = collect(old('keep_id_image_ids', []))->map(fn ($i) => $existingImages->get((int) $i))->filter()->map($mapImg)->values()->all();
        $lineKeys = array_keys(old('lines'));
    } else {
        $lines = $edit ? $voucher->items->map(fn ($it) => [
            'id' => $it->id, 'category_id' => $it->category_id, 'name' => $it->name, 'extra_number' => $it->extra_number, 'model_number' => $it->model_number, 'karat' => $it->karat, 'purity' => $it->purity, 'color' => $it->color,
            'weight_g' => $it->weight_g, 'cost' => $it->cost, 'additional_cost' => $it->additional_cost, 'sell_price' => $it->sell_price, 'card_price' => $it->card_price, 'condition' => $it->condition, 'description' => $it->description,
            'variants' => $it->variantValues->map(fn ($v) => ['d' => $v->variant_definition_id, 'v' => $v->value])->values()->all(),
            'images' => $it->images->map($mapImg)->values()->all(),
        ])->values()->all() : [];
        $idImgs = $edit ? $voucher->idImages->map($mapImg)->values()->all() : [];
        $lineKeys = array_keys($lines);
    }
    // أخطاء الخادم: أخطاء الأسطر تُربط بموضع السطر في الصفحة، والباقي يظهر بالشريط
    $lineErrs = [];
    $fieldErrors = [];
    foreach ($errors->getBag('default')->getMessages() as $k => $msgs) {
        if (preg_match('/^lines\.(\d+)\./', $k, $m)) {
            $pos = array_search((int) $m[1], $lineKeys, false);
            if ($pos !== false) { $lineErrs[$pos] = array_values(array_unique(array_merge($lineErrs[$pos] ?? [], $msgs))); continue; }
        }
        $fieldErrors = array_merge($fieldErrors, $msgs);
    }
    $fieldErrors = array_values(array_unique($fieldErrors));
    $dateV = str_replace('-', '/', old('voucher_date', $edit ? $voucher->voucher_date->format('Y-m-d') : now()->format('Y-m-d')));
    $birthV = str_replace('-', '/', (string) old('customer_birth_date', $edit && $voucher->customer_birth_date ? $voucher->customer_birth_date->format('Y-m-d') : ''));
    $cfg = [
        'lines' => $lines, 'lineErrs' => (object) $lineErrs, 'idImgs' => $idImgs, 'ctype' => $ctype, 'party' => $selectedParty, 'edit' => $edit, 'ns' => $ns,
        'cats' => $categories->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name, 'karat' => $c->karat ? (string) (int) $c->karat : ''])->values(),
        'vdefs' => $variantDefinitions->map(fn ($v) => ['id' => (string) $v->id, 'name' => $v->name])->values(),
        'url' => ['customers' => route('customers.search'), 'suppliers' => $ns ? route('suppliers.search') : null, 'customerStore' => $canQuickCustomer ? route('customers.store') : null, 'index' => route('purchase-vouchers.index'), 'back' => $back],
    ];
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
.pc-grid .ui-input{width:100%;min-width:0}
.pc-grid td{vertical-align:middle}
.pc-det td{background:var(--c-tint,#f4f7fb)}
.pc-det .p3e-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:8px;padding:6px 4px}
.pc-grid .is-invalid{border-color:var(--c-danger)!important;background:var(--c-danger-tint)}
.pc-det .half{grid-column:span 3}.pc-det .w4{grid-column:span 4}.pc-det .w6{grid-column:1/-1}
.pc-sec{border:1px solid var(--c-line,#d9dee7);border-radius:6px;background:#fff;padding:8px}.pc-sec h4{margin:0 0 6px;font-size:12.5px}.pc-sec h4 small{color:var(--c-muted);font-weight:400;margin-inline-start:6px}
.pc-imgs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:6px}.pc-imgs:empty{display:none}
.pc-img{position:relative;width:52px;height:52px;border:1px solid var(--c-line,#d9dee7);border-radius:8px;overflow:hidden;background:#eef1f5}.pc-img img{width:100%;height:100%;object-fit:cover;display:block}.pc-img.is-x{border-color:#16856b}
.pc-img button{position:absolute;top:2px;inset-inline-end:2px;width:18px;height:18px;border-radius:50%;border:0;background:#dc2626;color:#fff;font-size:11px;line-height:18px;cursor:pointer;padding:0}
.pc-drop{display:flex;flex-direction:column;align-items:center;gap:0;border:2px dashed var(--c-line,#d9dee7);border-radius:8px;padding:6px 8px;cursor:pointer;text-align:center;font-size:12px;background:#f8fafc}.pc-drop small{color:var(--c-muted);font-size:10.5px}
.pc-drop.is-over{border-color:var(--c-brand,#3f4f6b);background:#eef3fb}
.pc-sum{font-size:12px;color:var(--c-muted)}
.pc-err{display:block;color:var(--c-danger);font-size:11px;margin-top:2px}
.pc-grid tr.is-err td{background:var(--c-danger-tint)}
.sv-dlg{position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.35);display:flex;align-items:center;justify-content:center}
.sv-dlg[hidden]{display:none}
.gk-root .p3e.p3e-fs .fsa-head>.ui-field:not(.fsa-m-s){flex:1 1 160px}
/* داخل النافذة الجسم بارتفاع الإطار و overflow:hidden (من _list-fit) — صفحة النموذج الطويلة تحتاج تمريرًا */
html.v2-framed body.v2b.min-h-screen:has(#frm){overflow-y:auto}
.pv-tag{display:inline-block;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
.pv-tag--c{background:#e8f0ff;color:#0b45c4}.pv-tag--s{background:#fff1e0;color:#a35200}
.pv-idsec{display:grid;grid-template-columns:minmax(260px,1fr) 2fr;gap:12px;align-items:start}
</style>
@include('v2.partials._quick-party-css')
@endpush
@section('title', $edit ? 'تعديل سند شراء '.$voucher->voucher_no : 'سند شراء جديد')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
    <div class="cmp-bar">
        <a href="{{ route('purchase-invoices.index') }}" class="cmp-bar__sec" aria-label="المشتريات"><i data-ic="truck" data-s="16"></i><span>المشتريات</span></a>
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('purchase-vouchers.index') }}" class="cmp-bar__page">سندات الشراء</a>
        <div class="cmp-bar__tools" id="cmp-bar-tools">
            <div class="cbt cbt--page">
                <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
                <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>{{ $edit ? 'تعديل سند شراء '.$voucher->voucher_no : 'سند جديد' }}</span> <span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $edit ? 'تعديل' : 'مسودة' }}</span></h1></div>
                <span class="cbt__sp"></span>
                <div class="ui-page-header__actions cbt__acts">
                    <a href="{{ $back }}" class="ui-btn ui-btn--plain ui-btn--sm fsa-act" id="bCancel"><i data-ic="x" data-s="15" data-w="2"></i>إلغاء <kbd class="p3-kbd" dir="ltr">Esc</kbd></a>
                    <button class="ui-btn ui-btn--soft ui-btn--sm fsa-act" type="button" id="bPreview" title="حفظ ومعاينة"><i data-ic="print" data-s="15" data-w="1.8"></i>حفظ ومعاينة</button>
                    <button class="ui-btn ui-btn--primary ui-btn--sm fsa-act" type="button" id="bSave" title="حفظ (Ctrl+S)"><i data-ic="doc" data-s="15" data-w="1.8"></i>{{ $edit ? 'حفظ التعديلات' : 'حفظ السند' }} <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>
                </div>
            </div>
        </div>
    </div>
</nav>
@endsection
@section('gk_keys')
    <span><kbd dir="ltr">Insert</kbd> سطر جديد</span>
    <span><kbd dir="ltr">Alt+1/2</kbd> مسجل / نقدي</span>
    <span><kbd dir="ltr">Alt+D</kbd> تفاصيل السطر</span>
    <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
    <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
@endsection
@section('gk_main')
<div class="cmp-sub p3e-page">
    <div id="banner">
        @if ($fieldErrors || session('error'))
            <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> {{ $fieldErrors[0] ?? session('error') }}@if (count($fieldErrors) > 1) <small>(+{{ count($fieldErrors) - 1 }} أخرى)</small>@endif</p></div>
        @elseif ($lineErrs)
            <div class="erp-banner erp-banner--alert" role="alert"><i data-ic="info" data-s="18"></i><p><b>تعذّر الحفظ.</b> راجع الأسطر المظلّلة.</p></div>
        @endif
    </div>

    <form class="p3-doc p3e p3e-fs" id="frm" method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($edit) @method('PUT') @endif
        <div id="hid"></div>
        <input type="hidden" name="customer_type" id="h-ctype" value="{{ $ctype }}">

        <section class="ui-card fsa-card" aria-label="بيانات العميل والسند">
            <div class="p3e-grid fsa-head">
                <div class="ui-field fsa-m-s"><label class="ui-field__label" id="d-kindlbl">{{ $ns ? 'نوع المستخدم' : 'نوع العميل' }}</label>
                    <div class="ui-field__control"><span class="p3-seg" role="group" aria-labelledby="d-kindlbl" id="kindSeg"><button type="button" data-k="registered" aria-pressed="true">مسجل</button><button type="button" data-k="cash" aria-pressed="false">نقدي</button></span></div></div>
                <div class="fsa-c-cust fsa-cust" id="rowReg">
                    <div class="p3-addrow">
                        <div class="ui-field" style="position:relative"><label for="d-psearch" class="ui-field__label">{{ $ns ? 'بحث عن المستخدم *' : 'بحث عن العميل *' }}</label>
                            <div class="ui-field__control"><input id="d-psearch" class="ui-input ease" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="d-pdd" placeholder="ابحث بالاسم أو رقم الـID..."><input type="hidden" id="d-party" name="customer_id" value="{{ $cid }}">@if ($ns)<input type="hidden" id="d-supplier" name="supplier_id" value="{{ $sid }}">@endif</div>
                            <div id="d-pdd" class="fsa-dd" role="listbox" hidden style="position:absolute;inset-inline:0;top:100%;z-index:40"></div>
                            <span id="pBadge" class="ui-chip ui-chip--ok" hidden style="margin-top:4px;align-self:flex-start"></span>@include('v2.partials._party-info')<div id="partyInfo" class="fsa-pinfo" role="status" hidden></div></div>
                        <button class="ui-btn ui-btn--soft ui-btn--sm p3-addrow__btn" data-nav-stop type="button" id="bAddParty" aria-label="إضافة عميل" title="إضافة عميل"><i data-ic="plus" data-s="18" data-w="2"></i></button>
                    </div>
                </div>
                <div class="ui-field" id="rowCashN"><label for="d-cname" class="ui-field__label">اسم العميل *</label><div class="ui-field__control"><input id="d-cname" name="customer_name" class="ui-input ease" maxlength="150" autocomplete="off" value="{{ old('customer_name', $voucher->customer_name ?? '') }}"></div></div>
                <div class="ui-field" id="rowCashP"><label for="d-cphone" class="ui-field__label">جوال العميل *</label><div class="ui-field__control"><input id="d-cphone" name="customer_phone" class="ui-input mono ease" dir="ltr" maxlength="30" autocomplete="off" value="{{ old('customer_phone', $voucher->customer_phone ?? '') }}"></div></div>
                <div class="ui-field" data-kyc><label for="d-idno" class="ui-field__label">رقم الهوية *</label><div class="ui-field__control"><input id="d-idno" name="customer_id_number" class="ui-input mono ease" dir="ltr" maxlength="30" autocomplete="off" value="{{ old('customer_id_number', $voucher->customer_id_number ?? '') }}"></div></div>
                <div class="ui-field" data-kyc><label for="d-nat" class="ui-field__label">الجنسية *</label><div class="ui-field__control"><select id="d-nat" name="customer_nationality_country_id" class="ui-input"><option value="">اختر…</option>@foreach ($countries as $c)<option value="{{ $c->id }}" @selected((string) old('customer_nationality_country_id', $voucher->customer_nationality_country_id ?? '') === (string) $c->id)>{{ $c->country_name_ar }}</option>@endforeach</select></div></div>
                <div class="ui-field ui-field--date fsa-m-s" data-kyc><label for="d-birth" class="ui-field__label">تاريخ الميلاد</label><input id="d-birth" name="customer_birth_date" class="ui-input mono ease" value="{{ $birthV }}" type="text" data-date></div>
                <div class="ui-field ui-field--date fsa-m-s"><label for="d-date" class="ui-field__label">تاريخ السند *</label><input id="d-date" name="voucher_date" class="ui-input mono ease" value="{{ $dateV }}" type="text" data-date></div>
            </div>
            <div class="p3e-grid fsa-more">
                <div class="fsa-m-w" style="grid-column:1/-1"><div class="ui-field p3k-ph"><label for="d-note" class="ui-field__label">ملاحظات (اختياري)</label>
                    <div class="ui-field__control p3k-ph__ctl"><input id="d-note" name="notes" class="ui-input ease" autocomplete="off" maxlength="2000" value="{{ old('notes', $voucher->notes ?? '') }}"></div></div></div>
            </div>
        </section>

        <section class="ui-card fsa-card" id="secId" data-kyc aria-label="صور هوية العميل">
            <div class="pv-idsec">
                <div><b style="font-size:12.5px">صور هوية العميل <span style="color:var(--c-danger)">*</span></b> <small class="pc-sum">(حتى 5 صور — 5MB للصورة)</small>
                    <label class="pc-drop" id="idDrop" style="margin-top:6px"><i data-ic="upload" data-s="16" data-w="2"></i><b>اسحب صور الهوية هنا أو اضغط للاختيار</b><small>يمكنك اختيار عدة صور في المرة الواحدة</small><input type="file" id="idFile" multiple accept="image/*" hidden></label></div>
                <div class="pc-imgs" id="idImgs" style="margin:0"></div>
            </div>
        </section>

        <section class="ui-card fsa-items" aria-label="القطع">
            <div class="fsa-tools p1c-tools">
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bAdd"><i data-ic="plus" data-s="14" data-w="2"></i>إضافة سطر <kbd class="p3-kbd" dir="ltr">Insert</kbd></button>
                <button class="ui-btn ui-btn--soft ui-btn--sm" data-nav-stop type="button" id="bFold" title="طيّ/فتح تفاصيل كل القطع"><i data-ic="list" data-s="14" data-w="1.8"></i><span>فتح كل التفاصيل</span></button>
                <span class="pc-sum" id="lineInfo"></span>
            </div>
            <div class="ui-table-wrap fsa-wrap">
                <table class="ui-table p3-lines fsa-grid pc-grid">
                    <thead><tr><th class="fsa-n">#</th><th style="width:140px">الصنف *</th><th class="p3-wrap">اسم القطعة</th><th class="fsa-c" style="width:78px">العيار</th><th class="fsa-c" style="width:100px">الوزن (جم) *</th><th class="fsa-c" style="width:120px">{{ $ns ? 'التكلفة *' : 'التكلفة المتفق عليها *' }}</th>@unless ($ns)<th class="fsa-c" style="width:100px">تكلفة إضافية</th><th class="fsa-c" style="width:100px">سعر البيع</th>@endunless<th class="fsa-x" style="width:74px"></th></tr></thead>
                    <tbody id="tbLines"></tbody>
                    <tbody>
                        <tr class="fsa-entry">
                            <td class="fsa-n" id="nextNo">1</td>
                            <td colspan="{{ $ns ? 6 : 8 }}" class="fsa-hint" id="hint">أضف قطعة بـ«إضافة سطر» أو <kbd class="p3-kbd" dir="ltr">Insert</kbd>. لكل قطعة صورة واحدة على الأقل، والمستودع يُحدَّد لاحقًا عند إنشاء فاتورة الشراء من السند.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ui-card p3e-bar fsa-bar" aria-label="الإجماليات">
            <div class="fsa-pay">
                <div class="fsa-pay__grp"><span class="fsa-pay__lbl">التسوية</span><span class="pc-sum" style="color:var(--c-ink)">مستند توثيق — بلا قيد ولا مخزون ولا ضريبة</span></div>
                <span class="fsa-sp"></span>
                <dl class="fsa-tot">
                    <div><dt>عدد القطع</dt><dd class="mono" id="tCnt">0</dd></div>
                    <div><dt>{{ $ns ? 'التكلفة' : 'التكلفة المتفق عليها' }}</dt><dd class="mono" id="tNet">0.00</dd></div>
                    @unless ($ns)<div><dt>تكلفة إضافية</dt><dd class="mono" id="tAdd">0.00</dd></div>@endunless
                </dl>
                <span class="fsa-sep"></span>
                <div class="fsa-grand"><small>الإجمالي</small><b class="mono"><span id="tTot">0.00</span> <i>ر.س</i></b></div>
            </div>
        </section>
    </form>
</div>
@include('v2.partials._quick-party-dialog')
@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
var CFG = @json($cfg);
@include('v2.purchase-vouchers._form-js')
});
</script>
@endpush
