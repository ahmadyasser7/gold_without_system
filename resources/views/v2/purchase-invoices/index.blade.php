{{-- V2 · قائمة فواتير الشراء — منقولة من التصميم المعتمد docs/design-proposals/purchases/list/A-1-index-frame.html
     تُقدَّم تلقائيًا لمستخدمي V2 عبر V2ViewFinder (الكنترولر يرجّع view('purchase-invoices.index')).
     الحالة كلها في الـ URL (GET): search/status/from/to/pay/ps/sort/per/page. المتغيرات: $invoices $search $status $sort $summary $statusCounts $filters $warehouses.
     حالة السداد/المدفوع/المتبقي من الدفعات الفعلية (PurchaseInvoice::paymentSnapshot): الفوري = مسدد، الآجل = مجموع الدفعات الفعّالة؛ المتبقي = الإجمالي − المرتجعات المُرحّلة − المدفوع. --}}
@extends('v2.layouts.gk')

@php
    $canCreate = current_employee_can_route('purchase-invoices.create');
    $canCancel = current_employee_can_route('purchase-invoices.cancel');
    $canPrint = current_employee_can_route('purchase-invoices.print');
    $canEditRoute = current_employee_can_route('purchase-invoices.edit') && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, 'draft');
    $canImport = current_employee_can_route('purchase-invoices.import.upload');
    $canVoucher = current_employee_can_route('purchase-vouchers.show');
    $canEntry = current_employee_can_route('accounting.journal-entries.index');
    $fmt = fn ($n) => number_format((float) $n, 2);
    $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $psl = ['unpaid' => ['غير مسدد', 'neutral'], 'partial' => ['مسدد جزئيًا', 'info'], 'paid' => ['مسدد', 'done']];
    $kindLabel = fn ($inv) => $inv->isCashCustomer() ? 'عميل نقدي' : ($inv->party_type === 'customer' ? 'عميل' : 'مورد');
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّلة', 'done'], 'canceled' => ['ملغاة', 'alert']];
    $base = ['search' => $search ?: null, 'status' => $status !== 'all' ? $status : null, 'sort' => $sort !== 'newest' ? $sort : null,
        'from' => $filters['from'] ?: null, 'to' => $filters['to'] ?: null, 'pay' => $filters['pay'] ?: null, 'ps' => $filters['ps'] ?: null, 'per' => $filters['per'] !== 20 ? $filters['per'] : null];
    $url = fn (array $over = []) => route('purchase-invoices.index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([
        $search !== '' ? 'البحث' : null, ($filters['from'] || $filters['to']) ? 'التاريخ' : null, $filters['pay'] ? 'توقيت التسديد' : null, $filters['ps'] ? 'حالة السداد' : null,
    ]));
    $nf = count($activeNames) + ($sort !== 'newest' ? 1 : 0);
    $page = $invoices->currentPage();
    $last = max(1, $invoices->lastPage());
    $postedRows = $invoices->getCollection()->where('status', 'posted');
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp

@push('head')
<style>
.gk-root{--tt:#b4540a}
.gk-root #grid tbody td{color:#000}
.gk-root .tt-bar{--tt:#b4540a}.gk-root .tt-pg.is-on{border-color:#b4540a;background:#b4540a;color:#fff}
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
.gk-root .imp-f{display:grid;gap:10px;margin:8px 0 14px;text-align:start}.gk-root .imp-f label{display:grid;gap:4px}
</style>
@endpush

@section('title', 'فواتير الشراء')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المشتريات"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 7h11v9H3z M14 10h4l3 3v3h-7 M7 19.5a1.5 1.5 0 1 0 .01 0 M17 19.5a1.5 1.5 0 1 0 .01 0"></path></svg><span>المشتريات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('purchase-invoices.index') }}" class="cmp-bar__page" aria-current="page">فواتير الشراء</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">فواتير الشراء</span> <span class="lst-count"><b class="mono" id="cnt">{{ $statusCounts['all'] }}</b>فاتورة</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bOpen" title="فتح الفاتورة المظلّلة">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @if ($canEditRoute)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" title="تعديل المسودة">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canPrint)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrint" title="طباعة">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>@endif
          @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bCancel" title="إلغاء مسودة">إلغاء المسودة <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canImport)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImport" title="استيراد قطع من Excel"><i data-ic="upload" data-s="14"></i>استيراد Excel</button>@endif
          @if ($canCreate)
            <span class="dv-sep" aria-hidden="true"></span>
            <a href="{{ route('purchase-invoices.create') }}" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>فاتورة شراء جديدة <kbd class="p3-kbd" dir="ltr">Ins</kbd></a>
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
      @foreach (['all' => 'الكل', 'draft' => 'مسودة', 'posted' => 'مرحَّلة', 'canceled' => 'ملغاة'] as $k => $lbl)
        <a class="lst-tab{{ $status === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('purchase-invoices.index') }}" role="search" aria-label="بحث وتصفية">
      @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="رقم الفاتورة أو اسم الطرف أو جواله…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', $filters['from']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', $filters['to']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="f-pay" class="ui-field__label">توقيت التسديد</label><div class="ui-field__control"><select id="f-pay" name="pay" class="ui-input ui-input--soft"><option value="">الكل</option><option value="immediate"@selected($filters['pay'] === 'immediate')>فوري</option><option value="deferred"@selected($filters['pay'] === 'deferred')>آجل</option></select></div></div>
        <div class="ui-field ui-field--src"><label for="f-ps" class="ui-field__label">حالة السداد</label><div class="ui-field__control"><select id="f-ps" name="ps" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($psl as $k => $l)<option value="{{ $k }}"@selected($filters['ps'] === $k)>{{ $l[0] }}</option>@endforeach</select></div></div>
        <div class="ui-field ui-field--src"><label for="f-so" class="ui-field__label">الترتيب</label><div class="ui-field__control"><select id="f-so" name="sort" class="ui-input ui-input--soft"><option value="newest"@selected($sort === 'newest')>الأحدث أولًا</option><option value="oldest"@selected($sort === 'oldest')>الأقدم أولًا</option></select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route('purchase-invoices.index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="فواتير الشراء">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <button type="button" class="tt-btn tt-fold" aria-expanded="false">⚙ خيارات الجدول</button>
        <span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" class="tt-ico" data-v="roomy" title="مريح" aria-label="مريح" aria-pressed="true">{!! $svg('M4 7h16M4 17h16') !!}</button><button type="button" class="tt-ico" data-v="compact" title="مضغوط" aria-label="مضغوط" aria-pressed="false">{!! $svg('M4 8h16M4 12h16M4 16h16') !!}</button></span>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach ([20, 25, 50, 100] as $n)<option value="{{ $n }}"@selected($filters['per'] === $n)>{{ $n }}</option>@endforeach</select></label>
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

      <div class="lst-scroll tt-on{{ $invoices->count() > 12 ? ' tt-tall' : '' }}" id="scroll" tabindex="0" data-nav-stop>
        @if ($invoices->count())
        <table class="ui-table lst-grid" data-tbar id="grid">
          <thead><tr><th class="lst-ck"><input type="checkbox" class="lst-cb lst-cb--all" tabindex="-1" aria-label="تحديد الكل"></th><th>رقم الفاتورة</th><th>التاريخ</th><th class="lst-grow">الطرف</th><th>نوع الطرف</th><th>المصدر</th><th>التسديد</th><th>حالة السداد</th><th class="is-end">الإجمالي (ر.س)</th><th class="is-end">المدفوع</th><th class="is-end">المتبقي</th><th>الحالة</th><th>القيد</th></tr></thead>
          <tbody id="tb">
            @foreach ($invoices as $inv)
              @php
                [$sl, $st] = $stl[$inv->status] ?? [$inv->status, 'neutral'];
                [$psKey, $paid, $remaining] = $inv->paymentSnapshot();
                $party = $inv->partyName();
                $voucher = $inv->purchaseVoucher;
              @endphp
              <tr class="lst-row lst-row--{{ $inv->status }}" data-id="{{ $inv->id }}" data-no="{{ $inv->invoice_no }}" data-status="{{ $inv->status }}" data-total="{{ (float) $inv->total }}"
                  data-href="{{ route('purchase-invoices.show', $inv) }}" data-print="{{ route('purchase-invoices.print', $inv) }}"@if ($canEditRoute && $inv->status === 'draft') data-edit="{{ route('purchase-invoices.edit', $inv) }}"@endif @if ($canCancel && $inv->status === 'draft') data-cancel="{{ route('purchase-invoices.cancel', $inv) }}"@endif>
                <td class="lst-ck"><input type="checkbox" class="lst-cb" tabindex="-1" aria-label="تحديد {{ $inv->invoice_no }}"></td>
                <td><a class="lst-no mono" href="{{ route('purchase-invoices.show', $inv) }}" tabindex="-1">{{ $inv->invoice_no }}</a></td>
                <td class="mono">{{ $inv->invoice_date?->format('Y/m/d') }}</td>
                <td class="lst-grow" title="{{ $party }}">{{ $party }}</td>
                <td>{{ $kindLabel($inv) }}</td>
                <td>@if ($voucher)@if ($canVoucher)<a class="lst-no mono" href="{{ route('purchase-vouchers.show', $voucher) }}" tabindex="-1" data-vo="1">{{ $voucher->voucher_no }}</a>@else<span class="mono">{{ $voucher->voucher_no }}</span>@endif @else<span class="lst-dim">مباشر</span>@endif</td>
                <td>@if ($inv->status === 'canceled')<span class="lst-dim">—</span>@elseif ($inv->payment_timing === 'immediate')فوري · {{ $methodLabels[$inv->payment_method] ?? '—' }}@else<span class="lst-owed">آجل</span>@endif</td>
                <td>@if ($psKey)<span class="ui-chip ui-chip--{{ $psl[$psKey][1] }}">{{ $psl[$psKey][0] }}</span>@else<span class="lst-dim">—</span>@endif</td>
                <td class="is-end mono">{{ $fmt($inv->total) }}</td>
                <td class="is-end mono">@if ($inv->status === 'posted')<span{!! $paid <= 0 ? ' class="lst-zero"' : '' !!}>{{ $fmt($paid) }}</span>@else<span class="lst-dim">—</span>@endif</td>
                <td class="is-end mono">
                  @if ($inv->status !== 'posted')
                    <span class="lst-dim">—</span>
                  @elseif ($remaining < -0.004)
                    <span class="lst-zero" title="رصيد دائن (زيادة دفع / مبلغ مستحق الاسترداد)">{{ $fmt(-$remaining) }} <small>رصيد دائن</small></span>
                  @else
                    <span class="{{ $remaining > 0 ? 'lst-owed' : 'lst-zero' }}">{{ $fmt($remaining) }}</span>
                  @endif
                </td>
                <td><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></td>
                <td class="mono lst-keep">@if ($inv->journalEntry){{ $inv->journalEntry->entry_no }}@else<span class="lst-dim">{{ $inv->status === 'draft' ? 'لم يُرحَّل بعد' : '—' }}</span>@endif</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="8">إجمالي المرحَّل في الصفحة ({{ $postedRows->count() }} فواتير · لا يشمل المسودات ولا الملغاة)</td><td class="is-end mono">{{ $fmt($postedRows->sum('total')) }}</td><td colspan="4"></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $status !== 'all' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد فواتير تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route('purchase-invoices.index') }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد فواتير شراء بعد</b><br>أنشئ أول فاتورة شراء لتظهر هنا.</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-bulk" id="bulk" role="region" aria-label="إجراءات على المحدّد" hidden></div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $invoices->count() }} من {{ $invoices->total() }} فاتورة شراء · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>
@endsection

@if ($canImport)
<template id="importTpl">
  <div class="cfm-scrim"></div>
  <form class="cfm-dlg" role="dialog" aria-modal="true" aria-labelledby="imT" tabindex="-1" style="text-align:start" method="POST" action="{{ route('purchase-invoices.import.upload') }}" enctype="multipart/form-data" id="importForm">
    @csrf
    <h2 class="cfm-title" id="imT">استيراد فاتورة شراء من Excel</h2>
    <p class="cfm-text">يُنشأ مسودة فاتورة شراء من ملف Excel (قطعة بكل سطر). لا يُرحَّل شيء قبل مراجعتك للمسودة.</p>
    <div class="imp-f">
      <label>المستودع<select class="ui-input ui-input--soft" id="imWh" name="warehouse_id" required style="width:100%">@foreach ($warehouses as $wh)<option value="{{ $wh->id }}">{{ $wh->name }}</option>@endforeach</select></label>
      <label>ملف Excel<input type="file" class="ui-input ui-input--soft" id="imFile" name="excel_file" accept=".xlsx,.xls" required style="width:100%"></label>
      <a href="{{ route('purchase-invoices.import.template') }}" class="lst-no" style="font-size:12px">تحميل نموذج الملف</a>
    </div>
    <div class="cfm-acts"><button type="submit" class="ui-btn ui-btn--primary cfm-ok">استيراد</button><button type="button" class="ui-btn ui-btn--plain cfm-cancel">إلغاء</button></div>
  </form>
</template>
@endif

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الصفوف</span>
  <span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>
  <span><kbd dir="ltr">Space</kbd> تحديد</span>
  <span><kbd dir="ltr">Ctrl+A</kbd> تحديد الكل</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  <span><kbd dir="ltr">F5</kbd> تحديث</span>
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  @if ($canEditRoute)<span><kbd dir="ltr">F3</kbd> تعديل المسودة</span>@endif
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> فاتورة جديدة</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var INDEX = @json(route('purchase-invoices.index')), CREATE = @json($canCreate ? route('purchase-invoices.create') : null);
  var CAN_CANCEL = @json($canCancel), CAN_PRINT = @json($canPrint), CAN_EDIT = @json($canEditRoute), CAN_IMPORT = @json($canImport), LAST = {{ $last }}, PAGE = {{ $page }};
  var PREV = @json($page > 1 ? $url(['page' => $page - 1]) : null), NEXT = @json($page < $last ? $url(['page' => $page + 1]) : null);
  var TABS = [@json($url(['status' => null])), @json($url(['status' => 'draft'])), @json($url(['status' => 'posted'])), @json($url(['status' => 'canceled']))];
  var CSRF = @json(csrf_token());
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };
  var rows = function () { return $$('#tb tr.lst-row'); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };

  /* رسائل مؤجَّلة بعد إعادة التحميل + رسائل الجلسة */
  try { var pt = sessionStorage.getItem('lst.toast'); if (pt) { sessionStorage.removeItem('lst.toast'); GkUi.toast(pt, 2600); } } catch (e) {}
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3200); @endif

  /* ---- لوحة التصفية (حالة الطي محفوظة) ---- */
  function openF(open, remember) {
    $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open));
    if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} }
  }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || $('#lst-fpanel').dataset.active === '1') openF(true, false);

  /* ---- إرسال التصفية: القوائم والتواريخ فورًا، والبحث بعد توقّف الكتابة ---- */
  var flt = $('#flt'), q = $('#f-q'), q0 = q.value, tmr;
  function submitFlt(refocus) { if (refocus) { try { sessionStorage.setItem('lst.refocus', '1'); } catch (e) {} } flt.submit(); }
  ['#f-pay', '#f-ps', '#f-so', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  /* التواريخ: قناع yyyy/mm/dd ثم إرسال عند اكتمال التاريخ أو تفريغه */
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) submitFlt(false); });
  });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  /* ---- كثافة الصفوف + إخفاء الأعمدة (محفوظان محليًا) ---- */
  var sc = $('#scroll'), COLS = ['رقم الفاتورة', 'التاريخ', 'الطرف', 'نوع الطرف', 'المصدر', 'التسديد', 'حالة السداد', 'الإجمالي (ر.س)', 'المدفوع', 'المتبقي', 'الحالة', 'القيد'];
  var dense = 'roomy', hid = []; try { dense = localStorage.getItem('lst.dense') || 'roomy'; hid = JSON.parse(localStorage.getItem('lst.pi.hid') || '[]'); } catch (e) {}
  function paintTable() {
    sc.classList.toggle('tt-compact', dense === 'compact');
    $$('#ttbar .tt-seg button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === dense)); });
    $$('#grid tr').forEach(function (r) { [].slice.call(r.cells).forEach(function (c, i) { if (i > 0) c.classList.toggle('tt-hide', hid.indexOf(i - 1) > -1 && c.colSpan === 1); }); });
  }
  $('#ttbar .tt-seg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; dense = b.dataset.v; try { localStorage.setItem('lst.dense', dense); } catch (x) {} paintTable(); });
  var cm = $('#colsMenu');
  cm.innerHTML = COLS.map(function (n, i) { return '<label><input type="checkbox" data-c="' + i + '"' + (hid.indexOf(i) > -1 ? '' : ' checked') + '> ' + n + '</label>'; }).join('');
  $('#colsBtn').addEventListener('click', function (e) { e.stopPropagation(); cm.hidden = !cm.hidden; this.setAttribute('aria-expanded', String(!cm.hidden)); });
  cm.addEventListener('change', function (e) { var i = +e.target.dataset.c, k = hid.indexOf(i); if (e.target.checked) { if (k > -1) hid.splice(k, 1); } else if (k < 0) hid.push(i); try { localStorage.setItem('lst.pi.hid', JSON.stringify(hid)); } catch (x) {} paintTable(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tt-cols')) cm.hidden = true; });
  paintTable();

  /* ---- الانتقال لرقم صفحة ---- */
  function jump() { var v = parseInt($('#jumpN').value, 10); if (v > 0) { var u = new URL(location.href); u.searchParams.set('page', Math.min(v, LAST)); location.href = u.toString(); } }
  $('#jumpB').addEventListener('click', jump);

  /* ---- التحديد والشريط الجماعي ---- */
  var ckAll = $('.lst-cb--all');
  function selRows() { return rows().filter(function (r) { return r.classList.contains('lst-chk'); }); }
  function setRow(r, on) { r.classList.toggle('lst-chk', on); var cb = $('.lst-cb', r); if (cb) cb.checked = on; }
  function paintSel() {
    var rs = rows(), s = selRows(), bk = $('#bulk');
    if (ckAll) { ckAll.checked = rs.length > 0 && s.length === rs.length; ckAll.indeterminate = s.length > 0 && s.length < rs.length; }
    bk.hidden = !s.length;
    if (s.length) {
      var dr = s.filter(function (r) { return r.dataset.status === 'draft'; }), po = s.filter(function (r) { return r.dataset.status === 'posted'; });
      var tot = s.reduce(function (a, r) { return a + (+r.dataset.total || 0); }, 0);
      bk.innerHTML = '<b><span>' + s.length + '</span> <span>فواتير محدّدة</span></b><span class="lst-bulk__d">الإجمالي <span class="mono">' + fmt(tot) + '</span> ر.س · ' + [dr.length && dr.length + ' مسودة', po.length && po.length + ' مرحَّلة'].filter(Boolean).join(' · ') + '</span><span class="lst-foot__sp"></span>' +
        (CAN_CANCEL ? '<button type="button" class="ui-btn ui-btn--primary lst-bulk__b" id="bulkCancel"' + (dr.length ? '' : ' disabled') + '><span>إلغاء المسودات المحدّدة (' + dr.length + ')</span> <kbd class="dv-k" dir="ltr">Del</kbd></button>' : '') +
        (CAN_PRINT ? '<button type="button" class="ui-btn ui-btn--soft lst-bulk__b" id="bulkPrint"' + (po.length ? '' : ' disabled') + '><span>طباعة المرحَّلة المحدّدة (' + po.length + ')</span> <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>' : '') +
        '<button type="button" class="ui-btn ui-btn--plain lst-bulk__b" id="bulkClear">إلغاء التحديد <kbd class="dv-k" dir="ltr">Esc</kbd></button>';
    }
    paintBtns();
  }
  if (ckAll) ckAll.addEventListener('click', function () { var rs = rows(), on = !rs.every(function (r) { return r.classList.contains('lst-chk'); }); rs.forEach(function (r) { setRow(r, on); }); paintSel(); });
  var tb = $('#tb');
  if (tb) tb.addEventListener('click', function (e) { var tr = e.target.closest('tr'); if (!tr) return; if (e.target.closest('input.lst-cb')) { setRow(tr, e.target.checked); paintSel(); } });
  document.addEventListener('click', function (e) {
    if (e.target.closest('#bulkClear')) { rows().forEach(function (r) { setRow(r, false); }); paintSel(); }
    if (e.target.closest('#bulkCancel')) cancelDrafts();
    if (e.target.closest('#bulkPrint')) selRows().filter(function (r) { return r.dataset.status === 'posted'; }).forEach(function (r) { window.open(r.dataset.print, '_blank'); });
  });

  /* ---- أزرار الشريط العلوي حسب الصف الحالي ---- */
  var list;
  function curRow() { var rs = rows(); return list ? rs[list.cur()] : rs[0]; }
  function paintBtns() {
    var r = curRow(), o = $('#bOpen'), p = $('#bPrint'), c = $('#bCancel'), ed = $('#bEdit');
    if (o) o.classList.toggle('lst-dis', !r);
    if (p) p.classList.toggle('lst-dis', !r || r.dataset.status === 'draft');
    if (ed) ed.classList.toggle('lst-dis', !(r && r.dataset.edit));
    if (c) c.classList.toggle('lst-dis', !(r && r.dataset.status === 'draft') && !selRows().some(function (x) { return x.dataset.status === 'draft'; }));
  }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  function editRow(r) {
    if (!CAN_EDIT) return;
    if (!r) return;
    if (!r.dataset.edit) { GkUi.toast('التعديل للمسودات فقط'); return; }
    location.href = r.dataset.edit;
  }
  /* ---- استيراد Excel: نافذة (مودال) باختيار المستودع والملف ثم رفع إلى مسار الاستيراد الحالي ---- */
  function importModal() {
    var tpl = $('#importTpl'); if (!tpl || dlgOpen()) return;
    var prev = document.activeElement, host = $('.gk-root.cmp-framed') || $('.gk-root') || document.body;
    var r = document.createElement('div'); r.className = 'cfm-root'; r.appendChild(tpl.content.cloneNode(true));
    function close() { document.removeEventListener('keydown', kd, true); host.classList.remove('cfm-lock'); r.remove(); if (prev && prev.focus) prev.focus(); }
    function kd(e) { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); } else if (e.key === 'Enter') { e.stopPropagation(); } }
    $('.cfm-cancel', r).onclick = close; $('.cfm-scrim', r).onclick = close;
    $('#importForm', r).addEventListener('submit', function () { var b = $('.cfm-ok', r); b.disabled = true; b.textContent = 'جارٍ الرفع…'; });
    document.addEventListener('keydown', kd, true); host.classList.add('cfm-lock'); host.appendChild(r); $('#imWh', r).focus();
  }
  function printRow(r) {
    if (!CAN_PRINT) return;
    if (!r) return;
    if (r.dataset.status === 'draft') { GkUi.toast('المسودة لا تُطبع قبل ترحيلها'); return; }
    window.open(r.dataset.print, '_blank');
  }
  async function cancelDrafts() {
    if (!CAN_CANCEL) return;
    var s = selRows(), targets = s.length ? s : (curRow() ? [curRow()] : []);
    if (!targets.length) return;
    var dr = targets.filter(function (r) { return r.dataset.cancel; });
    if (!dr.length) { GkUi.toast('لا يمكن إلغاء فاتورة مُرحّلة أو ملغاة — الإلغاء للمسودات فقط (للتصحيح أنشئ مرتجع شراء)'); return; }
    var ok = await GkUi.confirm(dr.length === 1 ? 'ستُلغى مسودة الشراء ' + dr[0].dataset.no + ' ولا يمكن التراجع عن ذلك. متابعة؟' : 'ستُلغى ' + dr.length + ' مسودات ولا يمكن التراجع عن ذلك. متابعة؟', { ok: 'إلغاء المسودة', tone: 'danger' });
    if (!ok) return;
    var done = 0;
    for (var i = 0; i < dr.length; i++) {
      try {
        var res = await fetch(dr[i].dataset.cancel, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, body: new URLSearchParams({ _method: 'PATCH', _token: CSRF }), credentials: 'same-origin' });
        if (res.ok) done++;
      } catch (e) {}
    }
    try { sessionStorage.setItem('lst.toast', done === dr.length ? 'أُلغيت ' + done + (done === 1 ? ' مسودة' : ' مسودات') : 'أُلغيت ' + done + ' من ' + dr.length + ' — تعذّر إلغاء الباقي'); } catch (e) {}
    location.reload();
  }
  if ($('#bOpen')) $('#bOpen').addEventListener('click', function () { openRow(curRow()); });
  if ($('#bPrint')) $('#bPrint').addEventListener('click', function () { printRow(curRow()); });
  if ($('#bCancel')) $('#bCancel').addEventListener('click', cancelDrafts);
  if ($('#bEdit')) $('#bEdit').addEventListener('click', function () { editRow(curRow()); });
  if ($('#bImport')) $('#bImport').addEventListener('click', importModal);
  if (tb) tb.addEventListener('dblclick', function (e) { var tr = e.target.closest('tr'); if (tr) openRow(tr); });

  /* ---- المفضلة (نفس مفتاح الغلاف) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: 'فواتير الشراء' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  /* ---- مؤشر الصفوف (GkList) + Enter/الأسهم (GkNav) ---- */
  list = GkList.init({
    scroll: '#scroll', rows: '#tb tr.lst-row', modal: dlgOpen,
    onOpen: openRow,
    onToggle: function (r) { setRow(r, !r.classList.contains('lst-chk')); paintSel(); },
    onSelectAll: function () { rows().forEach(function (r) { setRow(r, true); }); paintSel(); },
    onDelete: cancelDrafts,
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
    if ((e.key === 'Insert' || (e.key === 'F7' && !mod)) && CREATE) { e.preventDefault(); location.href = CREATE; return; }
    if (e.code === 'F3' && !mod && CAN_EDIT) { e.preventDefault(); editRow(curRow()); return; }
    if (e.altKey && !mod && /^Digit[1-4]$/.test(e.code)) { e.preventDefault(); location.href = TABS[+e.code.slice(5) - 1]; return; }
    if (mod && !e.altKey && e.code === 'KeyP') { e.preventDefault(); printRow(curRow()); return; }
    if (e.key === 'Escape' && !mod) {
      if (selRows().length) { e.preventDefault(); rows().forEach(function (r) { setRow(r, false); }); paintSel(); return; }
      if (typing(t) && t.id === 'f-q' && q.value) { e.preventDefault(); q.value = ''; if (q0 !== '') submitFlt(true); return; }
      if (@json((bool) ($nf || $status !== 'all' || $search !== ''))) { e.preventDefault(); location.href = INDEX; return; }
      if (!$('#lst-fpanel').hidden) { openF(false); $('#fbtn').focus(); }
    }
  });

  /* التركيز الابتدائي على الجدول ليعمل مؤشر الصفوف بالأسهم فورًا */
  if (!document.activeElement || document.activeElement === document.body) { try { sc.focus({ preventScroll: true }); } catch (e) {} }
});
</script>
@endpush
