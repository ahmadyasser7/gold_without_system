{{-- V2 · قائمة القطع (المخزون) — منقولة من التصميم docs/design-proposals/inventory/items/list/A-1-index-frame.html
     تُقدَّم تلقائيًا لمستخدمي V2 عبر V2ViewFinder (الكنترولر يرجّع view('items.index')). لا زر «قطعة جديدة»: القطع تُنشأ من فاتورة شراء/سند عرض.
     الحالة كلها في الـ URL (GET) بنفس بارامترات JewelryItemController@index. المتغيرات: $items $warehouses $categories $karats $selectedParty $stats $perPage $statusCounts. --}}
@extends('v2.layouts.gk')

@php
    $sellHidden = hide_sell_price();
    $priceLbl = $sellHidden ? 'التكلفة' : 'سعر البيع';
    $canEdit = current_employee_can_route('items.edit');
    $canImg = current_employee_can_route('items.add-images');
    $canPrint = current_employee_can_route('print-cards.index');
    $canCat = current_employee_can_route('items.bulk.change-category');
    $canPrice = ! $sellHidden && current_employee_can_route('items.bulk.change-sell-price');
    $canStore = current_employee_can_route('items.bulk.add-to-store');
    $fmt = fn ($n) => number_format((float) $n, 2);
    $stl = [
        'in_stock' => ['متوفرة', 'done'], 'reserved' => ['محجوزة', 'wait'], 'in_exhibition' => ['بمعرض', 'info'], 'sold' => ['مباعة', 'neutral'],
        'returned' => ['مُرجعة', 'neutral'], 'purchase_return' => ['مرتجعة لمورد', 'neutral'], 'damaged' => ['تالفة', 'alert'], 'missing' => ['مفقودة', 'alert'],
        'store_reserved' => ['محجوزة (متجر)', 'wait'],
    ];
    $q = request();
    $status = (string) $q->query('status', '');
    $search = trim((string) $q->query('search', ''));
    $sortKey = in_array($q->query('sort'), ['item_code', 'weight_g', 'sell_price', 'cost'], true) ? $q->query('sort') : null;
    $sortSel = $sortKey === 'item_code' ? 'code' : ($sortKey === 'weight_g' ? 'weight' : ($sortKey ? 'price' : 'newest'));
    $filterKeys = ['warehouse_id' => 'المستودع', 'category_id' => 'الصنف', 'karat' => 'العيار', 'condition' => 'الحالة الفنية', 'source_type' => 'المصدر'];
    $has = fn ($k) => $q->filled($k);
    $activeNames = array_values(array_filter(array_merge(
        [$search !== '' ? 'البحث' : null],
        array_map(fn ($k, $l) => $has($k) ? $l : null, array_keys($filterKeys), $filterKeys),
        [($has('weight_min') || $has('weight_max')) ? 'الوزن' : null, ($has('price_min') || $has('price_max')) ? 'السعر' : null, $selectedParty ? 'الطرف' : null]
    )));
    $nf = count($activeNames) + ($sortSel !== 'newest' ? 1 : 0);
    $base = $q->except(['page']);
    $url = fn (array $over = []) => route('items.index', array_filter(array_merge($base, $over), fn ($v) => $v !== null && $v !== ''));
    $page = $items->currentPage();
    $last = max(1, $items->lastPage());
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $avail = $items->getCollection()->where('status', 'in_stock');
    $priceOf = fn ($i) => $sellHidden ? $i->cost : $i->sell_price;
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
    $uiIcon = fn ($d, $s = 16) => '<svg class="ui-icon" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="'.$d.'"></path></svg>';
    $boxPath = 'M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8';
    $tabs = ['all' => 'الكل', 'in_stock' => 'متوفرة', 'reserved' => 'محجوزة', 'sold' => 'مباعة', 'other' => 'أخرى'];
@endphp

@push('head')
<style>
.gk-root .cmp-d table.ui-table .tt-hide,.gk-root table.ui-table .tt-hide{display:none!important}
.gk-root .tt-bar{--tt:var(--c-brand)}.gk-root .tt-bar .tt-pg.is-on{border-color:#b4540a;background:#b4540a;color:#fff}
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
/* غلاف V2 لا يحسب شريط المضيف (36px) ولا شريط الحالة (20px): نملأ الارتفاع الفعلي */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}
.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
</style>
@endpush

@section('title', 'القطع')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون">{!! $uiIcon($boxPath) !!}<span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('items.index') }}" class="cmp-bar__page" aria-current="page">القطع</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">القطع</span> <span class="lst-count"><b class="mono" id="cnt">{{ $statusCounts['all'] }}</b>قطعة</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bOpen" title="فتح القطعة المظلّلة">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @if ($canEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" title="تعديل القطعة (غير المباعة)">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bMov" title="حركات القطعة">الحركات <kbd class="dv-k" dir="ltr">F4</kbd></button>
          @if ($canImg)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImg" title="إضافة صور للقطعة">صور <kbd class="dv-k" dir="ltr">F6</kbd></button>@endif
          @if ($canPrint)
            <span class="dv-sep" aria-hidden="true"></span>
            <button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" title="طباعة باركود/كروت القطع المحدّدة">{!! $uiIcon('M7 9V4h10v5M7 18H5a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M7 14h10v6H7z') !!}طباعة باركود <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></button>
          @endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-tabs" role="group" aria-label="تصفية بالحالة">
    <div class="lst-seg" id="tabs">
      @foreach ($tabs as $k => $lbl)
        @php $on = ($k === 'all' && $status === '') || $status === $k; @endphp
        <a class="lst-tab{{ $on ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $on ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $uiIcon('M4 5h16l-6 8v6l-4-2v-4z', 14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('items.index') }}" role="search" aria-label="بحث وتصفية">
      @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
      @if ($selectedParty)<input type="hidden" name="party_id" value="{{ $selectedParty['id'] }}"><input type="hidden" name="party_type" value="{{ $selectedParty['type'] }}">@endif
      <input type="hidden" name="direction" id="f-dir" value="{{ $q->query('direction') === 'asc' ? 'asc' : 'desc' }}">
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="الكود أو الرقم الإضافي أو الموديل أو اسم القطعة…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--src"><label for="f-wh" class="ui-field__label">المستودع</label><div class="ui-field__control"><select id="f-wh" name="warehouse_id" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}"@selected((string) $q->query('warehouse_id') === (string) $w->id)>{{ $w->name }}</option>@endforeach</select></div></div>
        <div class="ui-field ui-field--src"><label for="f-cat" class="ui-field__label">الصنف</label><div class="ui-field__control"><select id="f-cat" name="category_id" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($categories as $c)<option value="{{ $c->id }}"@selected((string) $q->query('category_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div></div>
        <div class="ui-field ui-field--src"><label for="f-k" class="ui-field__label">العيار</label><div class="ui-field__control"><select id="f-k" name="karat" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($karats as $k)<option value="{{ $k }}"@selected((string) $q->query('karat') === (string) $k)>{{ $k }}</option>@endforeach</select></div></div>
        <div class="ui-field ui-field--src"><label for="f-cond" class="ui-field__label">الحالة الفنية</label><div class="ui-field__control"><select id="f-cond" name="condition" class="ui-input ui-input--soft"><option value="">الكل</option><option value="new"@selected($q->query('condition') === 'new')>جديدة</option><option value="used"@selected($q->query('condition') === 'used')>مستعملة</option></select></div></div>
        <div class="ui-field ui-field--src"><label for="f-src" class="ui-field__label">المصدر</label><div class="ui-field__control"><select id="f-src" name="source_type" class="ui-input ui-input--soft"><option value="">الكل</option><option value="purchase_invoice"@selected($q->query('source_type') === 'purchase_invoice')>فاتورة شراء</option><option value="offer_voucher"@selected($q->query('source_type') === 'offer_voucher')>سند عرض</option></select></div></div>
        <div class="ui-field ui-field--src"><label for="f-wmin" class="ui-field__label">الوزن من (جم)</label><div class="ui-field__control"><input id="f-wmin" name="weight_min" value="{{ $q->query('weight_min') }}" class="ui-input ui-input--soft mono" inputmode="decimal" dir="ltr" placeholder="0.000"></div></div>
        <div class="ui-field ui-field--src"><label for="f-wmax" class="ui-field__label">الوزن إلى (جم)</label><div class="ui-field__control"><input id="f-wmax" name="weight_max" value="{{ $q->query('weight_max') }}" class="ui-input ui-input--soft mono" inputmode="decimal" dir="ltr" placeholder="0.000"></div></div>
        <div class="ui-field ui-field--src" id="pmin-w"><label for="f-pmin" class="ui-field__label">السعر من</label><div class="ui-field__control"><input id="f-pmin" name="price_min" value="{{ $q->query('price_min') }}" class="ui-input ui-input--soft mono" inputmode="decimal" dir="ltr" placeholder="0.00"></div></div>
        <div class="ui-field ui-field--src" id="pmax-w"><label for="f-pmax" class="ui-field__label">السعر إلى</label><div class="ui-field__control"><input id="f-pmax" name="price_max" value="{{ $q->query('price_max') }}" class="ui-input ui-input--soft mono" inputmode="decimal" dir="ltr" placeholder="0.00"></div></div>
        <div class="ui-field ui-field--src"><label for="f-so" class="ui-field__label">الترتيب</label><div class="ui-field__control"><select id="f-so" name="sort" class="ui-input ui-input--soft">
          <option value="" data-dir="desc"@selected($sortSel === 'newest')>الأحدث أولًا</option>
          <option value="item_code" data-dir="asc"@selected($sortSel === 'code')>الكود</option>
          <option value="weight_g" data-dir="desc"@selected($sortSel === 'weight')>الوزن (الأعلى)</option>
          <option value="{{ $sellHidden ? 'cost' : 'sell_price' }}" data-dir="desc"@selected($sortSel === 'price')>السعر (الأعلى)</option>
        </select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route('items.index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4', 14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="القطع">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <button type="button" class="tt-btn tt-fold" aria-expanded="false">⚙ خيارات الجدول</button>
        <span class="tt-seg" role="group" aria-label="طريقة العرض"><button type="button" class="tt-ico" data-v="table" title="جدول" aria-label="جدول" aria-pressed="true">{!! $svg('M4 6h16M4 12h16M4 18h16') !!}</button><button type="button" class="tt-ico" data-v="cards" title="بطاقات" aria-label="بطاقات" aria-pressed="false">{!! $svg('M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z') !!}</button></span>
        <span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" class="tt-ico" data-v="roomy" title="مريح" aria-label="مريح" aria-pressed="true">{!! $svg('M4 7h16M4 17h16') !!}</button><button type="button" class="tt-ico" data-v="compact" title="مضغوط" aria-label="مضغوط" aria-pressed="false">{!! $svg('M4 8h16M4 12h16M4 16h16') !!}</button></span>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per_page" form="flt" data-native>@foreach ([20, 50, 75, 100, 150, 200] as $n)<option value="{{ $n }}"@selected($perPage === $n)>{{ $n }}</option>@endforeach</select></label>
        <span class="tt-cols"><button type="button" class="tt-btn tt-ico" id="colsBtn" title="الأعمدة" aria-label="الأعمدة" aria-haspopup="true" aria-expanded="false">{!! $svg('M4 4h16v16H4zM10 4v16M15 4v16') !!}</button><span class="tt-menu" id="colsMenu" hidden></span></span>
        <button type="button" class="tt-btn tt-ico" id="expBtn" title="تصدير المعروض" aria-label="تصدير المعروض">{!! $svg('M12 4v12m0 0-4-4m4 4 4-4M5 20h14') !!}</button>
        <nav class="tt-pager tt-pager--mini" id="pager" aria-label="تنقل الصفحات">
          <span class="tt-pager__info">صفحة {{ $page }} من {{ $last }}</span>
          <div class="tt-pager__btns">
            @if ($page > 1)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page - 1]) }}" title="الصفحة السابقة" aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</button>@endif
            @foreach ($pageNums as $i => $n)
              @if ($i && $n - $pageNums[$i - 1] > 1)<span class="tt-gap">…</span>@endif
              <a class="tt-pg tt-pg--n{{ $n === $page ? ' is-on' : '' }}" href="{{ $url(['page' => $n]) }}"@if ($n === $page) aria-current="page"@endif>{{ $n }}</a>
            @endforeach
            <span class="tt-pg-of">{{ $page }} / {{ $last }}</span>
            @if ($page < $last)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page + 1]) }}" title="الصفحة التالية" aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</button>@endif
          </div>
          <span class="tt-jump"><input class="tt-num" id="jumpN" type="number" min="1" max="{{ $last }}" placeholder="{{ $page }}" inputmode="numeric" aria-label="الانتقال إلى صفحة"><button type="button" class="tt-pg tt-pg--go" id="jumpB" title="الانتقال إلى الصفحة المكتوبة">انتقل</button></span>
        </nav>
      </div>

      <div class="lst-scroll tt-on{{ $items->count() > 12 ? ' tt-tall' : '' }}" id="scroll" tabindex="0" data-nav-stop>
        @if ($items->count())
        <table class="ui-table lst-grid" data-tbar id="grid">
          <thead><tr><th class="lst-ck"><input type="checkbox" class="lst-cb lst-cb--all" tabindex="-1" aria-label="تحديد الكل"></th><th>الكود</th><th class="lst-grow">القطعة</th><th>المستودع</th><th>العيار</th><th class="is-end">الوزن (جم)</th><th class="is-end" id="thPrice">{{ $priceLbl }} (ر.س)</th><th>الحالة</th><th>الرقم الإضافي</th><th>الموديل</th><th>المصدر</th></tr></thead>
          <tbody id="tb">
            @foreach ($items as $item)
              @php
                [$sl, $st] = $stl[$item->status] ?? [$item->statusLabel(), 'neutral'];
                $pi = $item->purchaseInvoiceLine?->purchaseInvoice;
                $ov = $item->offerVoucherLine?->offerVoucher;
                $nm = $item->name ?: ($item->category?->name ?? '—');
              @endphp
              <tr class="lst-row lst-row--{{ $item->status }}" data-id="{{ $item->id }}" data-code="{{ $item->item_code }}" data-status="{{ $item->status }}" data-w="{{ (float) $item->weight_g }}" data-p="{{ (float) $priceOf($item) }}"
                  data-href="{{ route('items.show', $item) }}" data-mov="{{ route('items.show', $item) }}#movements"@if ($canEdit && $item->status !== 'sold') data-edit="{{ route('items.edit', $item) }}"@endif @if ($canImg && $item->status !== 'sold') data-img="{{ route('items.add-images', $item) }}"@endif>
                <td class="lst-ck"><input type="checkbox" class="lst-cb" tabindex="-1" aria-label="تحديد {{ $item->item_code }}"></td>
                <td><a class="lst-no mono" href="{{ route('items.show', $item) }}" tabindex="-1">{{ $item->item_code }}</a></td>
                <td class="lst-grow" title="{{ $nm }}">{{ $nm }} <span class="lst-dim">· {{ $item->category?->name ?? '—' }}{{ $item->condition === 'used' ? ' · مستعملة' : '' }}</span></td>
                <td>{{ $item->warehouse?->name ?? '—' }}</td>
                <td class="mono">{{ $item->karat ?: '—' }}</td>
                <td class="is-end mono">{{ number_format((float) $item->weight_g, 3) }}</td>
                <td class="is-end mono">{{ $fmt($priceOf($item)) }}</td>
                <td><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></td>
                <td class="mono">{!! $item->extra_number ? e($item->extra_number) : '<span class="lst-dim">—</span>' !!}</td>
                <td class="mono">{!! $item->model_number ? e($item->model_number) : '<span class="lst-dim">—</span>' !!}</td>
                <td class="mono">@if ($pi)<a class="lst-no" href="{{ route('purchase-invoices.show', $pi->id) }}" tabindex="-1">{{ $pi->invoice_no }}</a>@elseif ($ov)<a class="lst-no" href="{{ route('offer-vouchers.show', $ov->id) }}" tabindex="-1">{{ $ov->voucher_no }}</a>@else<span class="lst-dim">—</span>@endif</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="5">المتوفر في الصفحة ({{ $avail->count() }} قطعة · لا يشمل المباعة والمحجوزة)</td><td class="is-end mono">{{ number_format((float) $avail->sum('weight_g'), 3) }}</td><td class="is-end mono">{{ $fmt($avail->sum(fn ($i) => (float) $priceOf($i))) }}</td><td colspan="4"></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $status !== '' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon">{!! $uiIcon('M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm9 3-4.3-4.3', 28) !!}</span><p><b style="color:var(--c-ink)">لا توجد قطع مطابقة</b><br>غيّر شروط البحث أو <a class="lst-no" href="{{ route('items.index') }}">أعد تعيين التصفية</a>.</p></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon">{!! $uiIcon($boxPath, 28) !!}</span><p><b style="color:var(--c-ink)">لا توجد قطع في المخزون بعد</b><br>تدخل القطع المخزون تلقائيًا من @if(current_employee_can_route('purchase-invoices.index'))<a class="lst-no" href="{{ route('purchase-invoices.index') }}">فاتورة شراء</a>@else فاتورة شراء@endif أو @if(current_employee_can_route('offer-vouchers.index'))<a class="lst-no" href="{{ route('offer-vouchers.index') }}">سند عرض</a>@else سند عرض@endif مُرحَّل.</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-bulk" id="bulk" role="region" aria-label="إجراءات على المحدّد" hidden></div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $items->count() }} من {{ $items->total() }} قطعة · المتوفر بالمخزون <span class="mono">{{ $stats['in_stock'] }}</span> بقيمة <span class="mono">{{ $fmt($stats['in_stock_value']) }}</span> ر.س{{ $sellHidden ? ' (بالتكلفة)' : '' }} · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الصفوف</span>
  <span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>
  <span><kbd dir="ltr">Space</kbd> تحديد</span>
  <span><kbd dir="ltr">Ctrl+A</kbd> تحديد الكل</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  <span><kbd dir="ltr">F5</kbd> تحديث</span>
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  <span><kbd dir="ltr">F4</kbd> الحركات</span>
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> باركود</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var INDEX = @json(route('items.index'));
  var CAN_EDIT = @json($canEdit), CAN_IMG = @json($canImg), CAN_PRINT = @json($canPrint), CAN_CAT = @json($canCat), CAN_PRICE = @json($canPrice), CAN_STORE = @json($canStore);
  var COST = @json($sellHidden), LAST = {{ $last }}, PAGE = {{ $page }};
  var PREV = @json($page > 1 ? $url(['page' => $page - 1]) : null), NEXT = @json($page < $last ? $url(['page' => $page + 1]) : null);
  var TABS = [@json($url(['status' => null])), @json($url(['status' => 'in_stock'])), @json($url(['status' => 'reserved'])), @json($url(['status' => 'sold'])), @json($url(['status' => 'other']))];
  var PRINT_URL = @json(route('print-cards.index')), CSRF = @json(csrf_token());
  var URL_CAT = @json(route('items.bulk.change-category')), URL_PRICE = @json(route('items.bulk.change-sell-price')), URL_STORE = @json(route('items.bulk.add-to-store'));
  var CATS = @json($categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());
  var HAS_FILTER = @json((bool) ($nf || $status !== '' || $search !== ''));
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };
  var rows = function () { return $$('#tb tr.lst-row'); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };
  var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };

  /* رسائل مؤجَّلة بعد إعادة التحميل + رسائل الجلسة */
  try { var pt = sessionStorage.getItem('lst.toast'); if (pt) { sessionStorage.removeItem('lst.toast'); GkUi.toast(pt, 2600); } } catch (e) {}
  @if (session('status')) GkUi.toast(@json(session('status')), 2800); @endif
  @if (session('warning')) GkUi.toast(@json(session('warning')), 3600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif

  /* ---- لوحة التصفية (حالة الطي محفوظة) ---- */
  function openF(open, remember) {
    $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open));
    if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} }
  }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || $('#lst-fpanel').dataset.active === '1') openF(true, false);

  /* ---- إرسال التصفية: القوائم فورًا، والنصوص/الأرقام بعد توقّف الكتابة ---- */
  var flt = $('#flt'), q = $('#f-q'), tmr;
  function submitFlt(refocus, id) { if (refocus) { try { sessionStorage.setItem('lst.refocus', id || 'f-q'); } catch (e) {} } flt.submit(); }
  ['#f-wh', '#f-cat', '#f-k', '#f-cond', '#f-src', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  $('#f-so').addEventListener('change', function () { $('#f-dir').value = this.options[this.selectedIndex].dataset.dir || 'desc'; submitFlt(false); });
  ['#f-q', '#f-wmin', '#f-wmax', '#f-pmin', '#f-pmax'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    if (el.id !== 'f-q') el.addEventListener('input', function () { el.value = el.value.replace(/[^0-9.]/g, ''); });
    el.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (el.value !== v0) submitFlt(true, el.id); }, 600); });
  });
  try { var rf = sessionStorage.getItem('lst.refocus'); if (rf) { sessionStorage.removeItem('lst.refocus'); openF(true, false); var rel = document.getElementById(rf); if (rel) { rel.focus(); rel.setSelectionRange && rel.setSelectionRange(rel.value.length, rel.value.length); } } } catch (e) {}

  /* ---- كثافة الصفوف + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll'), COLS = ['الكود', 'القطعة', 'المستودع', 'العيار', 'الوزن', 'السعر', 'الحالة', 'الرقم الإضافي', 'الموديل', 'المصدر'];
  var dense = 'roomy', hid = [7, 8]; try { dense = localStorage.getItem('lst.dense') || 'roomy'; var hs = localStorage.getItem('lst.it.hid'); if (hs) hid = JSON.parse(hs); } catch (e) {}
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg')[1].querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { [].slice.call(r.cells).forEach(function (c, i) { if (i > 0) c.classList.toggle('tt-hide', hid.indexOf(i - 1) > -1 && c.colSpan === 1); }); });
  }
  $$('#ttbar .tt-seg')[1].addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  $$('#ttbar .tt-seg')[0].addEventListener('click', function (e) { var b = e.target.closest('button'); if (b && b.dataset.v === 'cards') GkUi.toast('عرض البطاقات (صورة القطعة + الوزن والسعر) — بالجوال'); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem('lst.it.hid', JSON.stringify(hid)); } catch (x) {} paintTable(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tt-cols')) cm.hidden = true; });
  paintTable();

  /* ---- تصدير المعروض (CSV بترميز UTF-8) ---- */
  $('#expBtn').addEventListener('click', function () {
    var rs = rows(); if (!rs.length) { GkUi.toast('لا توجد صفوف للتصدير'); return; }
    var head = $$('#grid thead th').slice(1).map(function (th) { return th.textContent.trim(); });
    var lines = [head].concat(rs.map(function (r) { return [].slice.call(r.cells, 1).map(function (c) { return c.textContent.replace(/\s+/g, ' ').trim(); }); }));
    var csv = '\ufeff' + lines.map(function (l) { return l.map(function (v) { return '"' + v.replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'items-page-' + PAGE + '.csv'; document.body.appendChild(a); a.click(); a.remove();
    GkUi.toast('صُدِّرت ' + rs.length + ' قطعة');
  });

  /* ---- الانتقال لرقم صفحة ---- */
  function jump() { var v = parseInt($('#jumpN').value, 10); if (v > 0) { var u = new URL(location.href); u.searchParams.set('page', Math.min(v, LAST)); location.href = u.toString(); } }
  $('#jumpB').addEventListener('click', jump);

  /* ---- التحديد والشريط الجماعي ---- */
  var ckAll = $('.lst-cb--all'), list;
  function selRows() { return rows().filter(function (r) { return r.classList.contains('lst-chk'); }); }
  function setRow(r, on) { r.classList.toggle('lst-chk', on); var cb = $('.lst-cb', r); if (cb) cb.checked = on; }
  function curRow() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function targets() { var s = selRows(); return s.length ? s : (curRow() ? [curRow()] : []); }
  function paintSel() {
    var rs = rows(), s = selRows(), bk = $('#bulk');
    if (ckAll) { ckAll.checked = rs.length > 0 && s.length === rs.length; ckAll.indeterminate = s.length > 0 && s.length < rs.length; }
    bk.hidden = !s.length;
    if (s.length) {
      var av = s.filter(function (r) { return r.dataset.status === 'in_stock'; }).length;
      var w = s.reduce(function (a, r) { return a + (+r.dataset.w || 0); }, 0), p = s.reduce(function (a, r) { return a + (+r.dataset.p || 0); }, 0);
      bk.innerHTML = '<b><span>' + s.length + '</span> <span>قطعة محدّدة</span></b><span class="lst-bulk__d">الوزن <span class="mono">' + w.toFixed(3) + '</span> جم · ' + (COST ? 'التكلفة' : 'القيمة') + ' <span class="mono">' + fmt(p) + '</span> ر.س · ' + av + ' متوفرة</span><span class="lst-foot__sp"></span>' +
        (CAN_CAT ? '<button type="button" class="ui-btn ui-btn--soft lst-bulk__b" id="bulkCat"><span>تغيير الصنف</span></button>' : '') +
        (CAN_PRICE ? '<button type="button" class="ui-btn ui-btn--soft lst-bulk__b" id="bulkPrice"><span>تغيير سعر البيع</span></button>' : '') +
        (CAN_STORE ? '<button type="button" class="ui-btn ui-btn--soft lst-bulk__b" id="bulkStore"' + (av ? '' : ' disabled') + '><span>إضافة للمتجر (' + av + ')</span></button>' : '') +
        (CAN_PRINT ? '<button type="button" class="ui-btn ui-btn--primary lst-bulk__b" id="bulkPrint"><span>طباعة باركود</span> <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>' : '') +
        '<button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear"><span>إلغاء التحديد</span> <kbd class="dv-k" dir="ltr">Esc</kbd></button>';
    }
    paintBtns();
  }
  if (ckAll) ckAll.addEventListener('click', function () { var rs = rows(), on = !rs.every(function (r) { return r.classList.contains('lst-chk'); }); rs.forEach(function (r) { setRow(r, on); }); paintSel(); });
  var tb = $('#tb');
  if (tb) tb.addEventListener('click', function (e) { var tr = e.target.closest('tr'); if (!tr) return; if (e.target.closest('input.lst-cb')) { setRow(tr, e.target.checked); paintSel(); } });

  /* ---- إرسال إجراء جماعي (POST عادي ثم رجوع للقائمة مع رسالة الجلسة) ---- */
  function postBulk(url, ids, extra) {
    var f = document.createElement('form'); f.method = 'POST'; f.action = url; f.style.display = 'none';
    var add = function (n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; f.appendChild(i); };
    add('_token', CSRF); ids.forEach(function (id) { add('item_ids[]', id); }); Object.keys(extra || {}).forEach(function (k) { add(k, extra[k]); });
    document.body.appendChild(f); f.submit();
  }
  var ids = function (rs) { return rs.map(function (r) { return r.dataset.id; }); };
  function bulkDlg(title, text, body, okLabel, done) {
    var prev = document.activeElement, host = document.querySelector('.gk-root.cmp-framed') || document.querySelector('.gk-root') || document.body, r = document.createElement('div'); r.className = 'cfm-root';
    r.innerHTML = '<div class="cfm-scrim"></div><div class="cfm-dlg" role="dialog" aria-modal="true" tabindex="-1" style="text-align:start"><h2 class="cfm-title">' + title + '</h2><p class="cfm-text">' + text + '</p><div style="display:grid;gap:10px;margin:8px 0 14px">' + body + '</div><div class="cfm-acts"><button type="button" class="ui-btn ui-btn--primary cfm-ok">' + okLabel + '</button><button type="button" class="ui-btn ui-btn--plain cfm-cancel">إلغاء</button></div></div>';
    var close = function () { document.removeEventListener('keydown', kd, true); host.classList.remove('cfm-lock'); r.remove(); if (prev && prev.focus) prev.focus(); };
    var kd = function (e) { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); } else if (e.key === 'Enter' && e.ctrlKey) { e.preventDefault(); e.stopPropagation(); r.querySelector('.cfm-ok').click(); } };
    r.querySelector('.cfm-ok').onclick = function () { if (done(r) !== false) close(); }; r.querySelector('.cfm-cancel').onclick = close; r.querySelector('.cfm-scrim').onclick = close;
    document.addEventListener('keydown', kd, true); host.classList.add('cfm-lock'); host.appendChild(r);
    (r.querySelector('select,input') || r.querySelector('.cfm-ok')).focus(); return r;
  }
  function catDlg() {
    var t = targets(); if (!t.length || !CAN_CAT) return;
    bulkDlg('تغيير الصنف', 'سيُغيَّر صنف ' + t.length + ' قطعة. لا يتغيّر الكود ولا السعر.', '<label>الصنف الجديد<select class="ui-input ui-input--soft" id="dC" style="width:100%">' + CATS.map(function (c) { return '<option value="' + c.id + '">' + esc(c.name) + '</option>'; }).join('') + '</select></label>', 'تغيير الصنف',
      function (r) { postBulk(URL_CAT, ids(t), { category_id: r.querySelector('#dC').value }); });
  }
  function priceDlg() {
    var t = targets(); if (!t.length || !CAN_PRICE) return;
    var r = bulkDlg('تغيير سعر البيع', 'سيُعاد تسعير ' + t.length + ' قطعة. لا تتأثر التكلفة.', '<label>الطريقة<select class="ui-input ui-input--soft" id="dM" style="width:100%"><option value="markup">نسبة فوق التكلفة (%)</option><option value="fixed">سعر ثابت (ر.س)</option></select></label><label><span id="dL">النسبة %</span><input class="ui-input ui-input--soft mono" id="dV" dir="ltr" inputmode="decimal" value="12" style="width:100%"></label>', 'تطبيق السعر',
      function (d) {
        var m = d.querySelector('#dM').value, v = parseFloat(d.querySelector('#dV').value);
        if (isNaN(v) || (m === 'fixed' && v < 0)) { GkUi.toast('أدخل قيمة صحيحة'); return false; }
        var x = {}; x.mode = m; if (m === 'markup') x.markup_percent = v; else x.fixed_amount = v; postBulk(URL_PRICE, ids(t), x);
      });
    var m = r.querySelector('#dM'); m.onchange = function () { r.querySelector('#dL').textContent = m.value === 'markup' ? 'النسبة %' : 'السعر (ر.س)'; };
  }
  async function storeDlg() {
    var t = targets().filter(function (r) { return r.dataset.status === 'in_stock'; }); if (!CAN_STORE) return;
    if (!t.length) { GkUi.toast('الإضافة للمتجر للقطع المتوفرة فقط'); return; }
    var ok = await GkUi.confirm('ستُضاف ' + t.length + ' قطعة متوفرة للمتجر الإلكتروني وتظهر للزبائن. القطع غير المتوفرة تُتجاهل. متابعة؟', { ok: 'إضافة للمتجر', tone: 'info' });
    if (ok) postBulk(URL_STORE, ids(t));
  }
  function printSel() {
    if (!CAN_PRINT) return; var t = targets(); if (!t.length) return;
    location.href = PRINT_URL + '?' + ids(t).map(function (i) { return 'item_ids[]=' + encodeURIComponent(i); }).join('&');
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest('#bulkClear')) { rows().forEach(function (r) { setRow(r, false); }); paintSel(); }
    if (e.target.closest('#bulkCat')) catDlg();
    if (e.target.closest('#bulkPrice')) priceDlg();
    if (e.target.closest('#bulkStore')) storeDlg();
    if (e.target.closest('#bulkPrint')) printSel();
  });

  /* ---- أزرار الشريط العلوي حسب الصف الحالي ---- */
  function paintBtns() {
    var r = curRow(), set = function (id, off) { var b = $(id); if (b) b.classList.toggle('lst-dis', off); };
    set('#bOpen', !r); set('#bEdit', !(r && r.dataset.edit)); set('#bMov', !r); set('#bImg', !(r && r.dataset.img)); set('#bPrint', !r && !selRows().length);
  }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  function editRow() { if (!CAN_EDIT) return; var r = curRow(); if (!r) return; if (!r.dataset.edit) { GkUi.toast('القطعة المباعة لا تُعدَّل'); return; } location.href = r.dataset.edit; }
  function movRow() { var r = curRow(); if (r) location.href = r.dataset.mov; }
  var fileIn = document.createElement('input'); fileIn.type = 'file'; fileIn.accept = 'image/*'; fileIn.multiple = true; fileIn.hidden = true; document.body.appendChild(fileIn);
  function imgRow() {
    if (!CAN_IMG) return; var r = curRow(); if (!r) return;
    if (!r.dataset.img) { GkUi.toast('القطعة المباعة لا تُعدَّل صورها'); return; }
    fileIn.value = ''; fileIn.onchange = function () {
      if (!fileIn.files.length) return;
      var f = document.createElement('form'); f.method = 'POST'; f.action = r.dataset.img; f.enctype = 'multipart/form-data'; f.style.display = 'none';
      var t = document.createElement('input'); t.type = 'hidden'; t.name = '_token'; t.value = CSRF; f.appendChild(t);
      fileIn.name = 'images[]'; f.appendChild(fileIn); document.body.appendChild(f); f.submit();
    };
    fileIn.click();
  }
  if ($('#bOpen')) $('#bOpen').addEventListener('click', function () { openRow(curRow()); });
  if ($('#bEdit')) $('#bEdit').addEventListener('click', editRow);
  if ($('#bMov')) $('#bMov').addEventListener('click', movRow);
  if ($('#bImg')) $('#bImg').addEventListener('click', imgRow);
  if ($('#bPrint')) $('#bPrint').addEventListener('click', printSel);
  if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr) openRow(tr); });

  /* ---- المفضلة (نفس مفتاح الغلاف) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: 'القطع' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  /* ---- مؤشر الصفوف (GkList) + Enter/الأسهم (GkNav) ---- */
  list = GkList.init({
    scroll: '#scroll', rows: '#tb tr.lst-row', modal: dlgOpen,
    onOpen: openRow,
    onToggle: function (r) { setRow(r, !r.classList.contains('lst-chk')); paintSel(); },
    onSelectAll: function () { rows().forEach(function (r) { setRow(r, true); }); paintSel(); },
    onPage: function (d) { var u = d > 0 ? NEXT : PREV; if (u) location.href = u; }
  });
  if (tb) tb.addEventListener('click', function () { paintBtns(); });
  document.addEventListener('keydown', function () { setTimeout(paintBtns, 0); });
  paintBtns();
  GkNav.init({
    root: '#page', stops: '#bar a.lst-b, #bar button.lst-b', modal: dlgOpen,
    arrow: function (e, el) { return !!el.closest('#scroll') && el.id === 'scroll'; },
    enter: function (e, el) { if (el.id === 'jumpN' && el.value) { jump(); return true; } return false; }
  });

  /* ---- اختصارات الصفحة ---- */
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    var mod = e.ctrlKey || e.metaKey, t = e.target;
    if (mod && e.shiftKey && e.code === 'KeyF') return;
    if ((mod && !e.shiftKey && e.code === 'KeyF') || (!mod && !e.altKey && e.key === '/' && !typing(t))) { e.preventDefault(); openF(true); q.focus(); q.select(); return; }
    if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); return; }
    if (e.code === 'F3' && !mod) { e.preventDefault(); editRow(); return; }
    if (e.code === 'F4' && !mod) { e.preventDefault(); movRow(); return; }
    if (e.code === 'F6' && !mod) { e.preventDefault(); imgRow(); return; }
    if (e.altKey && !mod && /^Digit[1-5]$/.test(e.code)) { e.preventDefault(); location.href = TABS[+e.code.slice(5) - 1]; return; }
    if (mod && !e.altKey && e.code === 'KeyP') { e.preventDefault(); printSel(); return; }
    if (e.key === 'Escape' && !mod) {
      if (selRows().length) { e.preventDefault(); rows().forEach(function (r) { setRow(r, false); }); paintSel(); return; }
      if (typing(t) && t.id === 'f-q' && q.value) { e.preventDefault(); q.value = ''; submitFlt(true); return; }
      if (HAS_FILTER) { e.preventDefault(); location.href = INDEX; return; }
      if (!$('#lst-fpanel').hidden) { openF(false); $('#fbtn').focus(); }
    }
  });

  /* التركيز الابتدائي على الجدول ليعمل مؤشر الصفوف بالأسهم فورًا */
  if (!document.activeElement || document.activeElement === document.body) { try { sc.focus({ preventScroll: true }); } catch (e) {} }
});
</script>
@endpush
