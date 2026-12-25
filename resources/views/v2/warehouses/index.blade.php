{{-- V2 · المستودعات — بنفس نمط قوائم V2 المعتمدة (فواتير البيع/سندات الشراء): تبويبات النوع، زر «تصفية»، شريط الجدول، جدول lst-grid، إجماليات tfoot، تذييل lst-foot،
     ولوحة تفاصيل حسابات المستودع الحالي أسفل الجدول. الحالة في الـ URL: search/type/sort/per/page. إضافة/تعديل عبر نافذة، والحذف بتأكيد.
     المتغيرات: $warehouses (كل المستودعات للنافذة) $pageRows (صفحة الجدول) $search $type $sort $per $typeCounts $totals $valuations + قوائم الحسابات. --}}
@extends('v2.layouts.gk')

@php
    $canStore = current_employee_can_route('warehouses.store');
    $canUpdate = current_employee_can_route('warehouses.update');
    $canDestroy = current_employee_can_route('warehouses.destroy');
    $acc = fn ($c) => $c->map(fn ($a) => ['id' => $a->id, 'label' => $a->code.' — '.$a->name_ar])->values()->all();
    $opts = ['inv' => $acc($inventoryAccounts), 'rev' => $acc($revenueAccounts), 'cos' => $acc($costOfSalesAccounts), 'lia' => $acc($liabilityAccounts), 'dep' => $acc($depositAccounts)];
    $codeOf = collect([$inventoryAccounts, $revenueAccounts, $costOfSalesAccounts, $liabilityAccounts, $depositAccounts])->flatten(1)->mapWithKeys(fn ($a) => [$a->id => $a->code]);
    $fields = [
        'inventory_account_id' => ['حساب المخزون', 'inv', 'inventory'], 'revenue_account_id' => ['حساب الإيرادات', 'rev', 'inventory'],
        'cost_of_sales_account_id' => ['حساب تكلفة المبيعات', 'cos', 'inventory'], 'manufacturing_revenue_account_id' => ['حساب إيراد المصنعية', 'rev', 'inventory'],
        'offer_holding_account_id' => ['حساب مخزن سجل الأمانات (الحيازة)', 'inv', 'offer'], 'offer_cost_account_id' => ['حساب تكلفة بيع الأمانات', 'cos', 'offer'],
        'offer_revenue_account_id' => ['حساب إيراد مبيعات الأمانات', 'rev', 'offer'], 'offer_liability_customer_account_id' => ['حساب سندات الأمانات — مصدرها عميل', 'lia', 'offer'],
        'offer_liability_supplier_account_id' => ['حساب سندات الأمانات — مصدرها مورد', 'lia', 'offer'],
    ];
    $nameOf = collect([$inventoryAccounts, $revenueAccounts, $costOfSalesAccounts, $liabilityAccounts, $depositAccounts])->flatten(1)->mapWithKeys(fn ($a) => [$a->id => $a->name_ar]);
    $rowsJson = $warehouses->map(fn ($w) => array_merge(['id' => $w->id, 'name' => $w->name, 'code' => $w->code, 'type' => $w->type, 'items' => $w->items_count, 'fixed' => $w->isFixedSalesWarehouse(), 'deposit_account_id' => $w->deposit_account_id], collect(array_keys($fields))->mapWithKeys(fn ($f) => [$f => $w->{$f}])->all()))->values();
    $typeTabs = ['all' => 'الكل', 'inventory' => 'مخزون', 'offer' => 'عرض / أمانة'];
    $sortLabels = ['name' => 'الاسم (أ → ي)', 'name_desc' => 'الاسم (ي → أ)', 'code' => 'الرمز', 'items' => 'الأكثر قطعًا', 'value' => 'الأعلى قيمة', 'balance' => 'الأعلى رصيدًا'];
    $base = ['search' => $search ?: null, 'type' => $type !== 'all' ? $type : null, 'sort' => $sort !== 'name' ? $sort : null, 'per' => $per !== 25 ? $per : null];
    $url = fn (array $over = []) => route('warehouses.index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([$search !== '' ? 'البحث' : null]));
    $nf = count($activeNames) + ($sort !== 'name' ? 1 : 0);
    $page = $pageRows->currentPage();
    $last = max(1, $pageRows->lastPage());
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $fmt = fn ($n) => number_format($n, 2);
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp

@push('head')
<style>
.gk-root{--tt:#5b3fc4}
.gk-root .tt-bar{--tt:#5b3fc4}.gk-root .tt-pg.is-on{border-color:#5b3fc4;background:#5b3fc4;color:#fff}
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
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .wh-code{font-family:'IBM Plex Mono',monospace;font-weight:700}
.gk-root .wh-lnk{white-space:nowrap}.gk-root .wh-lnk b{margin-inline-end:10px}
/* لوحة تفاصيل حسابات المستودع الحالي — أسفل البطاقة بارتفاع محدود */
.gk-root .wh-info{flex:none;max-height:176px;overflow:auto;margin:8px 0 8px;background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #5b3fc4;border-radius:6px;padding:7px 12px;font-size:12.5px}
.gk-root .wh-info table{width:100%;border-collapse:collapse;margin-top:6px}.gk-root .wh-info th,.gk-root .wh-info td{text-align:start;padding:3px 8px;border-top:1px solid #eef0f4;font-size:12.5px}.gk-root .wh-info th{color:var(--c-muted);font-weight:600;background:#f7f8fa}
.gk-root .wh-dlg{position:fixed;inset:0;z-index:70;background:var(--c-scrim,rgba(0,0,0,.35));display:grid;place-items:center}.gk-root .wh-dlg[hidden]{display:none}
.gk-root .wh-dlg>form{background:#fff;border-radius:6px;width:min(94%,640px);max-height:90vh;overflow:auto;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .wh-dlg h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px;color:#5b3fc4;background:#f3f0fc}
.gk-root .wh-dlg .b{padding:12px 16px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}.gk-root .wh-dlg .b label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .wh-dlg .b input[type=text],.gk-root .wh-dlg .b select{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px}
.gk-root .wh-dlg .b .full{grid-column:1/-1}.gk-root .wh-dlg .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
.gk-root .wh-seg{display:inline-flex}.gk-root .wh-seg label{border:1px solid var(--c-line);margin-inline-start:-1px;padding:3px 16px;cursor:pointer;color:var(--c-muted);margin-bottom:0}.gk-root .wh-seg input{display:none}.gk-root .wh-seg label.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}
</style>
@endpush

@section('title', 'المستودعات')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    @if (! \App\Support\NoStockWorkspace::blocks('items.index') && current_employee_can_route('items.index'))<a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>@endif
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('warehouses.index') }}" class="cmp-bar__page" aria-current="page">المستودعات</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">المستودعات</span> <span class="lst-count"><b class="mono" id="cnt">{{ $typeCounts['all'] }}</b>مستودع</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if (! \App\Support\NoStockWorkspace::blocks('stocktakes.index') && current_employee_can_route('stocktakes.index'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('stocktakes.index') }}" title="جرد المستودعات">الجرد</a>@endif
          @if ($canUpdate)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit" title="تعديل المستودع المحدد">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canDestroy)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bDel" title="حذف المستودع المحدد">حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canStore)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="14" data-w="2"></i>مستودع جديد <kbd class="p3-kbd" dir="ltr">Ins</kbd></button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-tabs" role="group" aria-label="تصفية بالنوع">
    <div class="lst-seg" id="tabs">
      @foreach ($typeTabs as $k => $lbl)
        <a class="lst-tab{{ $type === $k ? ' is-on' : '' }}" href="{{ $url(['type' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $type === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $typeCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('warehouses.index') }}" role="search" aria-label="بحث وتصفية">
      @if ($type !== 'all')<input type="hidden" name="type" value="{{ $type }}">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="اسم المستودع أو رمزه…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--src"><label for="f-so" class="ui-field__label">الترتيب</label><div class="ui-field__control"><select id="f-so" name="sort" class="ui-input ui-input--soft">@foreach ($sortLabels as $k => $l)<option value="{{ $k }}"@selected($sort === $k)>{{ $l }}</option>@endforeach</select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route('warehouses.index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="المستودعات">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <button type="button" class="tt-btn tt-fold" aria-expanded="false">⚙ خيارات الجدول</button>
        <span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" class="tt-ico" data-v="roomy" title="مريح" aria-label="مريح" aria-pressed="true">{!! $svg('M4 7h16M4 17h16') !!}</button><button type="button" class="tt-ico" data-v="compact" title="مضغوط" aria-label="مضغوط" aria-pressed="false">{!! $svg('M4 8h16M4 12h16M4 16h16') !!}</button></span>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach ([25, 50, 100] as $n)<option value="{{ $n }}"@selected($per === $n)>{{ $n }}</option>@endforeach</select></label>
        <span class="tt-cols"><button type="button" class="tt-btn tt-ico" id="colsBtn" title="الأعمدة" aria-label="الأعمدة" aria-haspopup="true" aria-expanded="false">{!! $svg('M4 4h16v16H4zM10 4v16M15 4v16') !!}</button><span class="tt-menu" id="colsMenu" hidden></span></span>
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

      <div class="lst-scroll tt-on{{ $pageRows->count() > 12 ? ' tt-tall' : '' }}" id="scroll" tabindex="0" data-nav-stop>
        @if ($pageRows->count())
        <table class="ui-table lst-grid" data-tbar id="grid">
          <thead><tr><th class="lst-ck"><input type="checkbox" class="lst-cb lst-cb--all" tabindex="-1" aria-label="تحديد الكل"></th><th>الرمز</th><th class="lst-grow">اسم المستودع</th><th>النوع</th><th>الحسابات المرتبطة</th><th class="is-end">عدد القطع</th><th class="is-end">قيمة المخزون</th><th class="is-end">رصيد الدفاتر</th></tr></thead>
          <tbody id="tb">
            @foreach ($pageRows as $w)
              @php
                  $links = $w->type === 'offer'
                      ? [['حيازة', $w->offer_holding_account_id], ['تكلفة', $w->offer_cost_account_id], ['إيراد', $w->offer_revenue_account_id]]
                      : [['مخزون', $w->inventory_account_id], ['إيراد', $w->revenue_account_id], ['تكلفة', $w->cost_of_sales_account_id]];
                  $isOffer = $w->type === 'offer';
              @endphp
              <tr class="lst-row" data-id="{{ $w->id }}">
                <td class="lst-ck"><input type="checkbox" class="lst-cb" tabindex="-1" aria-label="تحديد {{ $w->code }}"></td>
                <td><span class="wh-code">{{ $w->code }}</span></td>
                <td class="lst-grow" title="{{ $w->name }}">{{ $w->name }}</td>
                <td><span class="ui-chip ui-chip--{{ $isOffer ? 'wait' : 'done' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $isOffer ? 'عرض / أمانة' : 'مخزون' }}</span></td>
                <td class="wh-lnk">@foreach ($links as [$l, $id])<span class="lst-dim">{{ $l }}</span> <b class="mono">{{ $id ? ($codeOf[$id] ?? '—') : '—' }}</b>@endforeach</td>
                <td class="is-end mono">{{ number_format($w->items_count) }}</td>
                <td class="is-end mono">{{ $fmt($valuations[$w->id]['stock_value'] ?? 0) }}</td>
                <td class="is-end mono">{{ ($valuations[$w->id]['ledger_balance'] ?? null) === null ? '—' : $fmt($valuations[$w->id]['ledger_balance']) }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="5">الإجمالي ({{ $totals['count'] }} مستودع{{ ($search !== '' || $type !== 'all') ? ' · حسب التصفية' : '' }})</td><td class="is-end mono">{{ number_format($totals['items']) }}</td><td class="is-end mono">{{ $fmt($totals['value']) }}</td><td class="is-end mono" title="رصيد دفاتر حسابات المخزون (كل حساب مرة واحدة)">{{ $fmt($totals['balance']) }}</td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $type !== 'all' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد مستودعات تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route('warehouses.index') }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد مستودعات بعد</b>@if ($canStore)<br>اضغط «مستودع جديد» لإضافة أول مستودع.@endif</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-bulk" id="bulk" role="region" aria-label="إجراءات على المحدّد" hidden></div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $pageRows->count() }} من {{ $pageRows->total() }} مستودع · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
    </section>
    <div class="wh-info" id="info"><b>اختر مستودعًا من القائمة</b><br><span class="lst-dim">تظهر هنا حساباته المحاسبية وإجراءاته.</span></div>
  </div>
</div>

<div class="wh-dlg" id="dlg" hidden>
  <form method="POST" action="{{ route('warehouses.store') }}" id="fW" novalidate>@csrf
    <span id="mth"></span>
    <h3 id="dT">مستودع جديد</h3>
    <div class="b">
      <div><label>اسم المستودع <b style="color:#c4293a">*</b></label><input type="text" name="name" id="w-name" maxlength="100" required></div>
      <div><label>رمز المستودع <b style="color:#c4293a">*</b></label><input type="text" name="code" id="w-code" maxlength="10" placeholder="مثال: 01" dir="ltr" required></div>
      <div class="full"><label>نوع المستودع</label><span class="wh-seg" id="seg"><label class="on"><input type="radio" name="type" value="inventory" checked>مخزون (عادي)</label><label><input type="radio" name="type" value="offer">عرض / أمانة</label></span><span class="lst-dim" id="fixedNote" hidden> مستودع ثابت: لا يتغير اسمه أو رمزه أو نوعه.</span></div>
      @foreach ($fields as $name => [$label, $key, $grp])
        <div data-grp="{{ $grp }}"><label>{{ $label }}</label><select name="{{ $name }}" id="w-{{ $name }}"><option value="">— بدون —</option>@foreach ($opts[$key] as $o)<option value="{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</select></div>
      @endforeach
      <div class="full"><label>حساب العربون المُرحّل</label><select name="deposit_account_id" id="w-deposit_account_id"><option value="">— بدون —</option>@foreach ($opts['dep'] as $o)<option value="{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</select></div>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
<form method="POST" id="fDel" action="#" hidden>@csrf @method('DELETE')</form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين المستودعات</span>
  <span><kbd dir="ltr">Space</kbd> تحديد</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  @if ($canStore)<span><kbd dir="ltr">Ins</kbd> مستودع جديد</span>@endif
  @if ($canUpdate)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canDestroy)<span><kbd dir="ltr">Del</kbd> حذف</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var INDEX = @json(route('warehouses.index')), LAST = {{ $last }}, PAGE = {{ $page }};
  var PREV = @json($page > 1 ? $url(['page' => $page - 1]) : null), NEXT = @json($page < $last ? $url(['page' => $page + 1]) : null);
  var TABS = [@json($url(['type' => null])), @json($url(['type' => 'inventory'])), @json($url(['type' => 'offer']))];
  var dlgOpen = function () { return (window.GkUi && GkUi.dialogOpen()) || !$('#dlg').hidden; };
  var rows = function () { return $$('#tb tr.lst-row'); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };

  try { var pt = sessionStorage.getItem('lst.toast'); if (pt) { sessionStorage.removeItem('lst.toast'); GkUi.toast(pt, 2600); } } catch (e) {}
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif

  /* ---- لوحة التصفية (حالة الطي محفوظة) ---- */
  function openF(open, remember) {
    $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open));
    if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} }
  }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || $('#lst-fpanel').dataset.active === '1') openF(true, false);

  /* ---- إرسال التصفية: القوائم فورًا، والبحث بعد توقّف الكتابة ---- */
  var flt = $('#flt'), q = $('#f-q'), q0 = q.value, tmr;
  function submitFlt(refocus) { if (refocus) { try { sessionStorage.setItem('lst.refocus', '1'); } catch (e) {} } flt.submit(); }
  ['#f-so', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  /* ---- كثافة الصفوف + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll'), COLS = ['الرمز', 'اسم المستودع', 'النوع', 'الحسابات المرتبطة', 'عدد القطع', 'قيمة المخزون', 'رصيد الدفاتر'];
  var dense = 'roomy', hid = []; try { dense = localStorage.getItem('lst.dense') || 'roomy'; hid = JSON.parse(localStorage.getItem('lst.wh.hid') || '[]'); } catch (e) {}
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { var pos = 0; [].slice.call(r.cells).forEach(function (c) { var s = c.colSpan || 1, hide = false; for (var k = 0; k < s; k++) { if (pos + k > 0 && hid.indexOf(pos + k - 1) > -1 && s === 1) hide = true; } if (pos > 0) c.classList.toggle('tt-hide', hide); pos += s; }); });
  }
  $('#ttbar .tt-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem('lst.wh.hid', JSON.stringify(hid)); } catch (x) {} paintTable(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tt-cols')) cm.hidden = true; });
  paintTable();

  function jump() { var v = parseInt($('#jumpN').value, 10); if (v > 0) { var u = new URL(location.href); u.searchParams.set('page', Math.min(v, LAST)); location.href = u.toString(); } }
  $('#jumpB').addEventListener('click', jump);

  /* ---- التحديد ---- */
  var ckAll = $('.lst-cb--all');
  function selRows() { return rows().filter(function (r) { return r.classList.contains('lst-chk'); }); }
  function setRow(r, on) { r.classList.toggle('lst-chk', on); var cb = $('.lst-cb', r); if (cb) cb.checked = on; }
  function paintSel() {
    var rs = rows(), s = selRows(), bk = $('#bulk');
    if (ckAll) { ckAll.checked = rs.length > 0 && s.length === rs.length; ckAll.indeterminate = s.length > 0 && s.length < rs.length; }
    bk.hidden = !s.length;
    if (s.length) bk.innerHTML = '<b><span>' + s.length + '</span> <span>مستودعات محدّدة</span></b><span class="lst-foot__sp"></span><button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear">إلغاء التحديد <kbd class="dv-k" dir="ltr">Esc</kbd></button>';
  }
  if (ckAll) ckAll.addEventListener('click', function () { var rs = rows(), on = !rs.every(function (r) { return r.classList.contains('lst-chk'); }); rs.forEach(function (r) { setRow(r, on); }); paintSel(); });
  var tb = $('#tb');
  if (tb) tb.addEventListener('click', function (e) { if (e.target.closest('input.lst-cb')) { var tr = e.target.closest('tr'); setRow(tr, e.target.checked); paintSel(); } });
  document.addEventListener('click', function (e) { if (e.target.closest('#bulkClear')) { rows().forEach(function (r) { setRow(r, false); }); paintSel(); } });

  /* ---- بيانات المستودعات + لوحة التفاصيل + الأزرار على الصف الحالي ---- */
  var DATA = @json($rowsJson), BASE = @json(url('/warehouses')), FIELDS = @json(array_keys($fields)), LABELS = @json(collect($fields)->map(fn ($f) => $f[0])), CODES = @json($codeOf), NAMES = @json($nameOf), OLD = @json(old()), EDIT_ID = @json($editingWarehouse?->id), OLD_ID = @json(old('_wid'));
  var byId = {}; DATA.forEach(function (d) { byId[d.id] = d; });
  var list, shownId = null;
  function curRow() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function dat() { var r = curRow(); return r ? byId[r.dataset.id] : null; }
  var esc = function (s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;'); };
  function paintInfo() {
    var d = dat(), info = $('#info'); if (!d) { shownId = null; return; }
    if (shownId === d.id) return; shownId = d.id;
    var offer = d.type === 'offer';
    var h = '<b>' + esc(d.code) + ' — ' + esc(d.name) + '</b> <span class="lst-dim">· ' + d.items + ' قطعة</span>' + (d.fixed ? ' <span class="lst-dim">· مستودع ثابت</span>' : '') + '<table><thead><tr><th>الدور</th><th>رمز الحساب</th><th>اسم الحساب</th></tr></thead><tbody>';
    FIELDS.forEach(function (f) { var grp = f.indexOf('offer_') === 0 ? 'offer' : 'inventory'; if ((offer ? 'offer' : 'inventory') !== grp) return; h += '<tr><td>' + esc(LABELS[f]) + '</td><td class="mono">' + (d[f] ? esc(CODES[d[f]] || d[f]) : '—') + '</td><td>' + (d[f] ? esc(NAMES[d[f]]) : '') + '</td></tr>'; });
    info.innerHTML = h + '</tbody></table>';
  }
  function paintBtns() {
    var has = !!curRow();
    ['#bEdit', '#bDel'].forEach(function (s) { var b = $(s); if (b) b.classList.toggle('lst-dis', !has); });
    paintInfo();
  }

  /* ---- النافذة (إضافة/تعديل) ---- */
  var dlg = $('#dlg'), form = $('#fW');
  function syncType() { var t = $('input[name=type]:checked', form).value; $$('#seg label').forEach(function (l) { l.classList.toggle('on', l.querySelector('input').checked); }); $$('[data-grp]', form).forEach(function (g) { g.hidden = g.dataset.grp !== t; }); }
  $$('input[name=type]', form).forEach(function (i) { i.addEventListener('change', syncType); });
  function fill(d, old) {
    function g(k) { return old && old[k] !== undefined && old[k] !== null ? old[k] : (d ? d[k] : ''); }
    $('#w-name').value = g('name') || ''; $('#w-code').value = g('code') || '';
    var tv = g('type') || 'inventory'; $$('input[name=type]', form).forEach(function (i) { i.checked = i.value === tv; });
    FIELDS.concat(['deposit_account_id']).forEach(function (f) { var s = $('#w-' + f); if (s) s.value = g(f) ? String(g(f)) : ''; });
    var fx = !!(d && d.fixed); ['#w-name', '#w-code'].forEach(function (s) { $(s).readOnly = fx; }); $$('input[name=type]', form).forEach(function (i) { i.disabled = fx; }); $('#fixedNote').hidden = !fx;
    syncType();
  }
  function open() { dlg.hidden = false; $('#w-name').focus(); }
  function close() { dlg.hidden = true; }
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', close); });
  dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) close(); });
  function add() { form.action = @json(route('warehouses.store')); $('#mth').innerHTML = ''; $('#dT').textContent = 'مستودع جديد'; fill(null, null); open(); }
  function edit(id, old) {
    var d = id ? byId[id] : dat(); if (!d) { GkUi.toast('اختر مستودعًا أولًا', 1800); return; }
    form.action = BASE + '/' + d.id; $('#mth').innerHTML = '<input type="hidden" name="_method" value="PUT"><input type="hidden" name="_wid" value="' + d.id + '">';
    $('#dT').textContent = 'تعديل مستودع — ' + d.code; fill(d, old); open();
  }
  function del(r) {
    var d = r ? byId[r.dataset.id] : dat(); if (!d) { GkUi.toast('اختر مستودعًا أولًا', 1800); return; }
    if (d.fixed) { GkUi.toast('هذا المستودع ثابت ولا يمكن حذفه', 2600); return; }
    if (d.items > 0) { GkUi.toast('لا يمكن حذف مستودع فيه قطع مخزون', 2600); return; }
    GkUi.confirm('هل تريد حذف المستودع «' + d.name + '»؟', { title: 'حذف المستودع', tone: 'danger', ok: 'حذف' }).then(function (ok) { if (ok) { var f = $('#fDel'); f.action = BASE + '/' + d.id; f.submit(); } });
  }
  var bn = $('#bNew'), be = $('#bEdit'), bd = $('#bDel');
  if (bn) bn.addEventListener('click', add); if (be) be.addEventListener('click', function () { edit(); }); if (bd) bd.addEventListener('click', function () { del(); });
  form.addEventListener('submit', function (e) { if (!$('#w-name').value.trim() || !$('#w-code').value.trim()) { e.preventDefault(); GkUi.toast('الاسم والرمز مطلوبان', 2400); } });
  if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr && be) { list.set(rows().indexOf(tr), false); paintBtns(); edit(); } });
  document.addEventListener('keydown', function (e) {
    if (!dlg.hidden) { if (e.key === 'Escape') close(); else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); form.requestSubmit(); } }
  });

  /* ---- المفضلة (نفس مفتاح الغلاف) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: 'المستودعات' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  /* ---- مؤشر الصفوف (GkList) + الأسهم (GkNav) ---- */
  list = GkList.init({
    scroll: '#scroll', rows: '#tb tr.lst-row', modal: dlgOpen,
    onOpen: function () { if (be) edit(); },
    onToggle: function (r) { setRow(r, !r.classList.contains('lst-chk')); paintSel(); },
    onSelectAll: function () { rows().forEach(function (r) { setRow(r, true); }); paintSel(); },
    onDelete: function (r) { if (bd) del(r); },
    onPage: function (d) { var u = d > 0 ? NEXT : PREV; if (u) location.href = u; }
  });
  if (tb) tb.addEventListener('click', function () { setTimeout(paintBtns, 0); });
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
    if (e.key === 'Insert' && bn) { e.preventDefault(); add(); return; }
    if (e.altKey && !mod && /^Digit[1-3]$/.test(e.code)) { e.preventDefault(); location.href = TABS[+e.code.slice(5) - 1]; return; }
    if (e.code === 'F3' && !mod && be) { e.preventDefault(); edit(); return; }
    if (e.key === 'Escape' && !mod) {
      if (selRows().length) { e.preventDefault(); rows().forEach(function (r) { setRow(r, false); }); paintSel(); return; }
      if (typing(t) && t.id === 'f-q' && q.value) { e.preventDefault(); q.value = ''; if (q0 !== '') submitFlt(true); return; }
      if (@json((bool) ($nf || $type !== 'all' || $search !== ''))) { e.preventDefault(); location.href = INDEX; return; }
      if (!$('#lst-fpanel').hidden) { openF(false); $('#fbtn').focus(); }
    }
  });

  if (OLD_ID && byId[OLD_ID]) { var rr = rows().filter(function (r) { return r.dataset.id == OLD_ID; })[0]; if (rr) { list.set(rows().indexOf(rr)); paintBtns(); } edit(OLD_ID, OLD); }
  else if (@json($errors->any()) && !OLD_ID) { add(); fill(null, OLD); }
  else if (EDIT_ID && byId[EDIT_ID]) { var er = rows().filter(function (r) { return r.dataset.id == EDIT_ID; })[0]; if (er) { list.set(rows().indexOf(er)); paintBtns(); } edit(EDIT_ID); }

  if (!document.activeElement || document.activeElement === document.body) { try { sc.focus({ preventScroll: true }); } catch (e) {} }
});
</script>
@endpush
