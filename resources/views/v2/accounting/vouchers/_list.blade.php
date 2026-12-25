{{-- V2 · قائمة سندات القبض/الصرف (قائمتان منفصلتان بقالب واحد). يُضمَّن من receipt-vouchers/index وpayment-vouchers/index عبر $type = receipt|payment.
     المتغيرات: $vouchers $search $status $summary $statusCounts $filters $cashAccounts $customers $suppliers $employees $accounts --}}
@php
    $isR = $type === 'receipt';
    $rp = $isR ? 'accounting.receipt-vouchers.' : 'accounting.payment-vouchers.';
    $pt = $isR ? 'payer_type' : 'payee_type';
    $pn = $isR ? 'payer_name' : 'payee_name';
    $ptKey = $isR ? 'payer' : 'payee';
    $title = $isR ? 'سندات القبض' : 'سندات الصرف';
    $single = $isR ? 'سند قبض' : 'سند صرف';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $can = fn ($a) => current_employee_can_route($rp.$a);
    $canCreate = $can('store');
    $canPost = $can('post');
    $canCancel = $can('cancel');
    $canEdit = $can('update');
    $canPrint = $can('print');
    $canReturn = $isR ? $can('reverse') : $can('return-receipt');
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    $methods = ['cash' => 'نقدًا', 'transfer' => 'تحويل', 'card' => 'شبكة'];
    $partyTypes = ['customer' => 'عميل', 'supplier' => 'مورد', 'employee' => 'موظف', 'other' => 'آخر'];
    $base = ['search' => $search ?: null, 'status' => $status !== 'all' ? $status : null, 'from' => $filters['from'] ?: null, 'to' => $filters['to'] ?: null,
        'method' => $filters['method'] ?: null, 'cash' => $filters['cash'] ?: null, $ptKey => $filters[$ptKey] ?: null, 'per' => $filters['per'] !== 20 ? $filters['per'] : null];
    $url = fn (array $over = []) => route($rp.'index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([
        $search !== '' ? 'البحث' : null, ($filters['from'] || $filters['to']) ? 'التاريخ' : null, $filters['method'] ? 'الطريقة' : null,
        $filters['cash'] ? 'الصندوق' : null, $filters[$ptKey] ? 'نوع الطرف' : null,
    ]));
    $nf = count($activeNames);
    $page = $vouchers->currentPage();
    $last = max(1, $vouchers->lastPage());
    $postedSum = $vouchers->getCollection()->where('status', 'posted')->sum('amount');
    $postedCount = $vouchers->getCollection()->where('status', 'posted')->count();
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
    $partyJs = $isR
        ? ['customers' => $customers->map(fn ($c) => ['id' => $c->id, 'n' => $c->name, 'a' => $c->accounting_account_id])->values(), 'suppliers' => $suppliers->map(fn ($c) => ['id' => $c->id, 'n' => $c->name, 'a' => $c->accounting_account_id])->values()]
        : ['customers' => $customers->map(fn ($c) => ['id' => $c->id, 'n' => $c->name, 'a' => $c->payable_accounting_account_id])->values(), 'suppliers' => $suppliers->map(fn ($c) => ['id' => $c->id, 'n' => $c->name, 'a' => $c->accounting_account_id])->values()];
@endphp

@push('head')
<style>
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}
.gk-root .vd>form,.gk-root .vd>.vbox{background:#fff;border-radius:6px;width:min(94%,640px);max-height:92vh;display:flex;flex-direction:column;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}
.gk-root .vd .b{padding:12px 16px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px;overflow:auto}
.gk-root .vd .b label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .vd .b input[type=text],.gk-root .vd .b input[type=number],.gk-root .vd .b input[type=file],.gk-root .vd .b select,.gk-root .vd .b textarea{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff}
.gk-root .vd .b textarea{height:54px;padding:6px 8px}
.gk-root .vd .b .full{grid-column:1/-1}
.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
.gk-root .vd .due{max-height:260px;overflow:auto;border:1px solid var(--c-line)}.gk-root .vd .due div{display:flex;gap:8px;align-items:center;padding:4px 8px;border-bottom:1px solid #eef1f5;font-size:12.5px}.gk-root .vd .due div input[type=number]{width:96px;height:24px}
.gk-root .vd .due div span.sp{flex:1}
.gk-root .lst-note-err{color:#c4293a}
.gk-root #grid th,.gk-root #grid td{padding-inline:6px}.gk-root #grid td{color:#16233b}.gk-root #grid th{height:20px}
</style>
@endpush

@section('title', $title)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($rp.'index') }}" class="cmp-bar__page" aria-current="page">{{ $title }}</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">{{ $title }}</span> <span class="lst-count"><b class="mono" id="cnt">{{ $statusCounts['all'] }}</b>سند</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen" title="فتح السند المظلّل">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @if ($canEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit" title="تعديل السند">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canPost)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bPost" title="ترحيل المسودة">ترحيل <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
          @if ($canReturn)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bRet" title="{{ $isR ? 'إرجاع سند القبض بسند صرف عكسي' : 'إرجاع سند الصرف بسند قبض عكسي' }}">إرجاع</button>@endif
          @if ($canPrint)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bPrint" title="طباعة">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>@endif
          @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bCancel" title="إلغاء مسودة">إلغاء المسودة <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canCreate)
            <span class="dv-sep" aria-hidden="true"></span>
            <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImp">استيراد Excel</button>
            <button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>{{ $single }} جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>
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
      @foreach (['all' => 'الكل', 'draft' => 'مسودة', 'posted' => 'مرحَّل', 'canceled' => 'ملغى'] as $k => $lbl)
        <a class="lst-tab{{ $status === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route($rp.'index') }}" role="search" aria-label="بحث وتصفية">
      @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="رقم السند أو اسم الطرف أو المرجع…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', $filters['from']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', $filters['to']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="f-cash" class="ui-field__label">الصندوق</label><div class="ui-field__control"><select id="f-cash" name="cash" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}"@selected((string) $filters['cash'] === (string) $ca->id)>{{ $ca->name }}</option>@endforeach</select></div></div>
        <div class="ui-field ui-field--src"><label for="f-m" class="ui-field__label">الطريقة</label><div class="ui-field__control"><select id="f-m" name="method" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($methods as $k => $l)<option value="{{ $k }}"@selected($filters['method'] === $k)>{{ $l }}</option>@endforeach</select></div></div>
        <div class="ui-field ui-field--src"><label for="f-pt" class="ui-field__label">نوع الطرف</label><div class="ui-field__control"><select id="f-pt" name="{{ $ptKey }}" class="ui-input ui-input--soft"><option value="">الكل</option>@foreach ($partyTypes as $k => $l)<option value="{{ $k }}"@selected($filters[$ptKey] === $k)>{{ $l }}</option>@endforeach</select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route($rp.'index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="{{ $title }}">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach ([20, 25, 50, 100] as $n)<option value="{{ $n }}"@selected($filters['per'] === $n)>{{ $n }}</option>@endforeach</select></label>
        <nav class="tt-pager tt-pager--mini" id="pager" aria-label="تنقل الصفحات">
          <span class="tt-pager__info">صفحة {{ $page }} من {{ $last }}</span>
          <div class="tt-pager__btns">
            @if ($page > 1)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page - 1]) }}" title="الصفحة السابقة" aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</button>@endif
            @foreach ($pageNums as $i => $n)
              @if ($i && $n - $pageNums[$i - 1] > 1)<span class="tt-gap">…</span>@endif
              <a class="tt-pg tt-pg--n{{ $n === $page ? ' is-on' : '' }}" href="{{ $url(['page' => $n]) }}"@if ($n === $page) aria-current="page"@endif>{{ $n }}</a>
            @endforeach
            @if ($page < $last)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page + 1]) }}" title="الصفحة التالية" aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</button>@endif
          </div>
        </nav>
      </div>

      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        @if ($vouchers->count())
        <table class="ui-table lst-grid" id="grid">
          <thead><tr><th>رقم السند</th><th>التاريخ</th><th class="lst-grow">{{ $isR ? 'الدافع' : 'المستفيد' }}</th><th>نوع الطرف</th><th>الصندوق</th><th>الطريقة</th><th class="is-end">المبلغ (ر.س)</th><th>الحالة</th><th>القيد</th></tr></thead>
          <tbody id="tb">
            @foreach ($vouchers as $v)
              @php
                [$sl, $st] = $stl[$v->status] ?? [$v->status, 'neutral'];
                $party = $isR ? $v->payerLabel() : $v->payeeLabel();
                $ptv = $v->{$pt};
                $returned = $isR ? $v->returnPaymentVoucher : ($v->returnReceiptVoucher);
                $isReturnDoc = ! $isR && $v->returnedReceiptVoucher;
              @endphp
              <tr class="lst-row lst-row--{{ $v->status }}" data-id="{{ $v->id }}" data-no="{{ $v->voucher_no }}" data-status="{{ $v->status }}"
                  data-href="{{ route($rp.'show', $v) }}"@if ($canPrint) data-print="{{ route($rp.'print', $v) }}"@endif
                  data-cash="{{ $v->cash_account_id }}" data-date="{{ $v->voucher_date?->format('Y/m/d') }}" data-pt="{{ $ptv }}" data-cust="{{ $v->customer_id }}" data-supp="{{ $v->supplier_id }}" data-emp="{{ $v->employee_id }}" data-pname="{{ $v->{$pn} }}"
                  data-counter="{{ $v->counter_account_id }}" data-amount="{{ $v->amount }}" data-method="{{ $v->method }}" data-ref="{{ $v->reference }}" data-notes="{{ $v->notes }}"@if (! $isR) data-ept="{{ $v->employee_payment_type }}"@endif
                  data-post="{{ $canPost && $v->status === 'draft' ? route($rp.'post', $v) : '' }}" data-cancel="{{ $canCancel && $v->status === 'draft' ? route($rp.'cancel', $v) : '' }}" data-update="{{ $canEdit && in_array($v->status, ['draft', 'posted']) ? route($rp.'update', $v) : '' }}"
                  data-return="{{ $canReturn && $v->status === 'posted' && ! $returned && ! $isReturnDoc && ($isR || $v->payee_type === 'customer') ? route($rp.($isR ? 'reverse' : 'return-receipt'), $v) : '' }}">
                <td><a class="lst-no mono" href="{{ route($rp.'show', $v) }}" tabindex="-1">{{ $v->voucher_no }}</a></td>
                <td class="mono">{{ $v->voucher_date?->format('Y/m/d') }}</td>
                <td class="lst-grow" title="{{ $party }}">{{ $party }}@if ($returned) <span class="lst-dim">· رُجِّع</span>@endif @if ($isReturnDoc) <span class="lst-dim">· إرجاع لسند قبض</span>@endif</td>
                <td>{{ $partyTypes[$ptv] ?? '—' }}</td>
                <td>{{ $v->cashAccount?->name ?? '—' }}</td>
                <td>{{ $methods[$v->method] ?? $v->method }}</td>
                <td class="is-end mono">{{ $fmt($v->amount) }}</td>
                <td><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></td>
                <td class="mono lst-keep">@if ($v->journalEntry){{ $v->journalEntry->entry_no }}@else<span class="lst-dim">{{ $v->status === 'draft' ? 'لم يُرحَّل بعد' : '—' }}</span>@endif</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="6">إجمالي المرحَّل في الصفحة ({{ $postedCount }} سندات · لا يشمل المسودات ولا الملغاة)</td><td class="is-end mono">{{ $fmt($postedSum) }}</td><td colspan="2"></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $status !== 'all' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد سندات تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route($rp.'index') }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد {{ $title }} بعد</b><br>{{ $isR ? 'يُسجَّل سند القبض عند استلام مبلغ في أحد الصناديق.' : 'يُسجَّل سند الصرف عند دفع مبلغ من أحد الصناديق.' }}</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $vouchers->count() }} من {{ $vouchers->total() }} سند · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>

{{-- نافذة السند (إنشاء/تعديل) --}}
@if ($canCreate || $canEdit)
<div class="vd" id="dlgV" hidden>
  <form method="POST" action="{{ route($rp.'store') }}" id="fV" autocomplete="off">@csrf
    <input type="hidden" name="_method" id="v-method" value="POST" disabled>
    <h3 id="vT">{{ $single }} جديد</h3>
    <div class="b">
      <div><label>{{ $isR ? 'الصندوق المستلم' : 'الصندوق الدافع' }} <b style="color:#c4293a">*</b></label><select name="cash_account_id" id="v-cash" required><option value="">اختر صندوقًا…</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}">{{ $ca->name }}</option>@endforeach</select></div>
      <div><label>تاريخ السند <b style="color:#c4293a">*</b></label><input type="text" name="voucher_date" id="v-date" class="mono" required placeholder="yyyy/mm/dd"></div>
      <div><label>نوع الطرف</label><select name="{{ $pt }}" id="v-pt">@foreach ($partyTypes as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
      <div id="w-customer"><label>العميل</label><select name="customer_id" id="v-cust"><option value="">اختر…</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
      <div id="w-supplier" hidden><label>المورد</label><select name="supplier_id" id="v-supp"><option value="">اختر…</option>@foreach ($suppliers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
      <div id="w-employee" hidden><label>الموظف</label><select name="employee_id" id="v-emp"><option value="">اختر…</option>@foreach ($employees as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
      <div id="w-other" hidden><label>اسم الطرف</label><input type="text" name="{{ $pn }}" id="v-pname" maxlength="150"></div>
      @unless ($isR)
        <div id="w-ept" hidden><label>نوع الدفع للموظف</label><select name="employee_payment_type" id="v-ept"><option value="">—</option><option value="salary">راتب</option><option value="advance">سلفة</option><option value="custody">عهدة</option><option value="expense_reimbursement">تعويض مصروف</option></select></div>
      @endunless
      <div class="full"><label>الحساب المقابل <span class="lst-dim">(يُحدَّد تلقائيًا للعميل/المورد، ويمكن تغييره)</span></label><select name="counter_account_id" id="v-counter"><option value="">تلقائي</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} · {{ $a->name_ar }}</option>@endforeach</select></div>
      <div><label>المبلغ (ر.س) <b style="color:#c4293a">*</b></label><input type="number" step="0.01" min="0.01" name="amount" id="v-amount" class="mono" dir="ltr" lang="en" required></div>
      <div><label>طريقة الدفع</label><select name="method" id="v-meth">@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
      <div><label>المرجع <span class="lst-dim">(اختياري)</span></label><input type="text" name="reference" id="v-ref" maxlength="100"></div>
      <div id="w-corr" hidden><label>سبب التصحيح <span class="lst-dim">(سند مرحَّل)</span></label><input type="text" name="correction_reason" id="v-corr" maxlength="200"></div>
      <div class="full"><label>ملاحظات</label><textarea name="notes" id="v-notes" maxlength="1000"></textarea></div>
      @unless ($isR)
        {{-- ربط اختياري بالقطع المستحقة: يظهر فقط حين يكون للعميل/المورد المختار قطع مستحقة (مثل التصميم القديم) --}}
        <div class="full dbox" id="w-due" hidden>
          <button type="button" class="dbtn" id="bDue"><span class="dbtn__t"><i data-ic="list" data-s="16" data-w="1.8"></i><span id="dueBadge"></span></span><span class="dbtn__a">اختيار القطع للسداد</span></button>
          <div id="dueSel" class="dsel" hidden></div>
          <p class="dmsg dmsg--warn" id="dueWarn" hidden></p>
          <p class="dmsg dmsg--err" id="dueErr" hidden></p>
          <p class="lst-dim" id="dueHint" style="margin:6px 0 0" hidden>السند المرتبط بقطع يُرحَّل فور الحفظ، وتُسجَّل تسوية القطع المختارة تلقائيًا (القطعة المسددة كاملًا تخرج من «القطع مستحقة الدفع»، والجزئية تبقى بالمتبقي).</p>
        </div>
        <style>
          .gk-root .vd .dbox{display:block}
          .gk-root .vd .dbtn{display:flex;width:100%;align-items:center;justify-content:space-between;gap:12px;padding:9px 12px;border:1px solid #f0c36a;background:#fff8e6;border-radius:10px;cursor:pointer;font:inherit;text-align:start}
          .gk-root .vd .dbtn:hover{background:#fff1cc}.gk-root .vd .dbtn:focus-visible{outline:2px solid #f0c36a;outline-offset:2px}
          .gk-root .vd .dbtn__t{display:flex;align-items:center;gap:8px;font-weight:700;color:#7a4b00;font-size:13px}
          .gk-root .vd .dbtn__a{flex:none;background:var(--c-primary,#1f6feb);color:#fff;border-radius:8px;padding:4px 10px;font-size:12px;font-weight:700}
          .gk-root .vd .dsel{display:flex;flex-direction:column;gap:6px;margin-top:8px}
          .gk-root .vd .dchip{display:flex;align-items:center;gap:8px;padding:6px 10px;border:1px solid var(--c-line);border-radius:10px;background:#fff}
          .gk-root .vd .dchip__i{flex:1;min-width:0}.gk-root .vd .dchip__i b{display:block;font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
          .gk-root .vd .dchip__i small{color:#7b8696;font-size:11px}
          .gk-root .vd .dchip input[type=number]{width:104px;height:28px}
          .gk-root .vd .dchip__x{border:0;background:none;cursor:pointer;color:#8a94a3;font-size:18px;line-height:1;padding:2px 6px;border-radius:6px}.gk-root .vd .dchip__x:hover{background:#fdecec;color:#c4293a}
          .gk-root .vd .dmsg{margin:8px 0 0;padding:7px 10px;border-radius:8px;font-size:12px;font-weight:600;line-height:1.7}
          .gk-root .vd .dmsg--warn{background:#fff8e6;border:1px solid #f0c36a;color:#7a4b00}.gk-root .vd .dmsg--err{background:#fdecec;border:1px solid #f3b5ba;color:#a4202f}
          .gk-root .vd .dbdg{border-radius:8px;padding:1px 8px;font-size:11px;font-weight:700;background:#fdecec;color:#a4202f}.gk-root .vd .dbdg--p{background:#efe9fd;color:#5b34b5}
          .gk-root .vd .due div .dm{display:block;color:#7b8696;font-size:11px}
        </style>
      @endunless
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit" id="vOk">حفظ كمسودة</button><button class="ui-btn ui-btn--plain" type="button" data-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
@if (! $isR)
<div class="vd" id="dlgDue" hidden><div class="vbox"><h3>القطع المستحقة الدفع <span class="lst-dim" id="dueParty"></span></h3><div class="b" style="display:block"><label><input type="checkbox" id="dueAll"> تحديد الكل بالمتبقي كاملًا</label><div class="due" id="dueList"></div></div><div class="a"><span>المجموع المختار: <b class="mono" id="dueTot">0.00</b></span><span style="flex:1"></span><button class="ui-btn ui-btn--primary" type="button" id="dueApply">اعتماد</button><button class="ui-btn ui-btn--plain" type="button" data-close-due>إلغاء</button></div></div></div>
@endif
@if ($canCreate)
<div class="vd" id="dlgImp" hidden>
  <form method="POST" action="{{ route($rp.'import.upload') }}" enctype="multipart/form-data">@csrf
    <h3>استيراد {{ $title }} من Excel</h3>
    <div class="b"><div class="full"><p class="lst-dim" style="margin:0">حمّل القالب، عبّئه، ثم ارفعه. تُعرض المعاينة قبل أي حفظ.</p><a href="{{ route($rp.'import.template') }}">تنزيل القالب</a></div><div class="full"><label>ملف Excel</label><input type="file" name="excel_file" accept=".xlsx,.xls" required></div></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">رفع ومعاينة</button><button class="ui-btn ui-btn--plain" type="button" data-close>إلغاء</button></div>
  </form>
</div>
@endif
<form method="POST" id="fAct" action="#" hidden>@csrf @method('PATCH')</form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الصفوف</span>
  <span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> {{ $single }} جديد</span>@endif
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endif
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var IS_R = @json($isR), PARTY = @json($partyJs), DUE_URL = @json($isR ? null : route('accounting.payment-vouchers.due-items'));
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var rows = function () { return $$('#tb tr.lst-row'); }, cur = null;
  try { var pt = sessionStorage.getItem('lst.toast'); if (pt) { sessionStorage.removeItem('lst.toast'); GkUi.toast(pt, 2600); } } catch (e) {}
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3600); @endif

  /* ---- لوحة التصفية ---- */
  function openF(open, remember) { $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open)); if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} } }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || $('#lst-fpanel').dataset.active === '1') openF(true, false);
  var flt = $('#flt'), q = $('#f-q'), q0 = q.value, tmr;
  function submitFlt(refocus) { if (refocus) { try { sessionStorage.setItem('lst.refocus', '1'); } catch (e) {} } flt.submit(); }
  ['#f-cash', '#f-m', '#f-pt', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) submitFlt(false); });
  });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  /* ---- تحديد الصف وأزرار الشريط ---- */
  function setBtn(id, on) { var b = $(id); if (b) b.classList.toggle('lst-dis', !on); }
  function select(r) {
    rows().forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (!r) return;
    r.classList.add('is-sel'); r.scrollIntoView({ block: 'nearest' });
    var d = r.dataset;
    setBtn('#bOpen', true); setBtn('#bPrint', !!d.print); setBtn('#bEdit', !!d.update); setBtn('#bPost', !!d.post); setBtn('#bCancel', !!d.cancel); setBtn('#bRet', !!d['return']);
  }
  rows().forEach(function (r) { r.addEventListener('click', function () { select(r); }); r.addEventListener('dblclick', function () { location.href = r.dataset.href; }); });
  function act(url, msg) { if (!url) return; if (msg && !window.confirm(msg)) return; var f = $('#fAct'); f.action = url; f.submit(); }
  var on = function (id, fn) { var b = $(id); if (b) b.addEventListener('click', fn); };
  on('#bOpen', function () { if (cur) location.href = cur.dataset.href; });
  on('#bPrint', function () { if (cur && cur.dataset.print) window.open(cur.dataset.print, '_blank'); });
  on('#bPost', function () { if (cur) act(cur.dataset.post, 'ترحيل السند ' + cur.dataset.no + '؟ لا يمكن تعديله بعد الترحيل إلا بتصحيح.'); });
  on('#bCancel', function () { if (cur) act(cur.dataset.cancel, 'إلغاء المسودة ' + cur.dataset.no + '؟'); });
  on('#bRet', function () { if (cur) act(cur.dataset['return'], 'إرجاع السند ' + cur.dataset.no + ' بسند ' + (IS_R ? 'صرف' : 'قبض') + ' عكسي بتاريخ اليوم؟'); });

  /* ---- نافذة السند ---- */
  function openD(id) { var d = $(id); if (d) d.hidden = false; return d; }
  function closeAll() { $$('.vd').forEach(function (d) { d.hidden = true; }); }
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', closeAll); });
  $$('.vd').forEach(function (d) { d.addEventListener('mousedown', function (e) { if (e.target !== d || d.id === 'dlgV') return; if (d.id === 'dlgDue') d.hidden = true; else closeAll(); }); });
  var ptSel = $('#v-pt'), due = [], dueData = null;
  function syncParty() {
    if (!ptSel) return; var t = ptSel.value;
    ['customer', 'supplier', 'employee', 'other'].forEach(function (k) { var w = $('#w-' + k); if (w) w.hidden = k !== t; });
    var e = $('#w-ept'); if (e) e.hidden = t !== 'employee';
  }
  var counterAuto = false;
  function setCounter(v) { var c = $('#v-counter'); c.value = v || ''; c.dispatchEvent(new Event('change', { bubbles: true })); }
  function autoCounter() {
    var t = ptSel.value, id = t === 'customer' ? $('#v-cust').value : t === 'supplier' ? $('#v-supp').value : '';
    var list = (t === 'customer' || t === 'supplier') ? PARTY[t === 'customer' ? 'customers' : 'suppliers'] : [];
    var p = id ? list.filter(function (x) { return String(x.id) === String(id); })[0] : null;
    if (p && p.a) { setCounter(p.a); counterAuto = true; }
    else if (counterAuto) { setCounter(''); counterAuto = false; }
  }
  if (ptSel) { ptSel.addEventListener('change', function () { syncParty(); autoCounter(); lookupDue(); }); $('#v-cust').addEventListener('change', function () { autoCounter(); lookupDue(); }); $('#v-supp').addEventListener('change', function () { autoCounter(); lookupDue(); }); }
  function today() { var d = new Date(); return d.getFullYear() + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + ('0' + d.getDate()).slice(-2); }
  function fill(r) {
    var d = r ? r.dataset : {}; var f = $('#fV');
    f.reset(); resetDue();
    $('#v-cash').value = d.cash || ''; $('#v-date').value = d.date || today(); ptSel.value = d.pt || 'customer';
    $('#v-cust').value = d.cust || ''; $('#v-supp').value = d.supp || ''; $('#v-emp').value = d.emp || ''; $('#v-pname').value = d.pname || '';
    $('#v-counter').value = d.counter || ''; $('#v-amount').value = d.amount || ''; $('#v-meth').value = d.method || 'cash'; $('#v-ref').value = d.ref || ''; $('#v-notes').value = d.notes || '';
    var e = $('#v-ept'); if (e) e.value = d.ept || '';
    syncParty(); lookupDue();
  }
  function newV() {
    fill(null); $('#fV').action = @json(route($rp.'store')); $('#v-method').disabled = true; $('#vT').textContent = @json($single.' جديد'); dueBase = 'حفظ كمسودة'; setOk(); $('#w-corr').hidden = true;
    openD('#dlgV'); $('#v-cash').focus();
  }
  function editV() {
    if (!cur || !cur.dataset.update) { GkUi.toast('لا يمكن تعديل هذا السند', 1800); return; }
    fill(cur); $('#fV').action = cur.dataset.update; $('#v-method').disabled = false; $('#v-method').value = 'PUT';
    $('#vT').textContent = 'تعديل ' + cur.dataset.no; dueBase = 'حفظ التعديل'; setOk(); $('#w-corr').hidden = cur.dataset.status !== 'posted';
    openD('#dlgV'); $('#v-amount').focus();
  }
  on('#bNew', newV); on('#bEdit', editV); on('#bImp', function () { openD('#dlgImp'); });
  $('#v-date') && $('#v-date').addEventListener('input', function () { var el = this, d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });

  /* ---- ربط القطع المستحقة (سند الصرف فقط) — مثل التصميم القديم: يظهر عند وجود قطع للطرف، شرائح بالمبالغ، ملاحظات تلقائية، تحقق من المبلغ ---- */
  var dueSel = [], dueLast = '', dueTok = 0, dueBase = 'حفظ كمسودة';
  var r2 = function (n) { return Math.round((Number(n) || 0) * 100) / 100; };
  function mk(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; }
  function dueById(id) { return dueData && dueData.items.filter(function (i) { return String(i.item_id) === String(id); })[0]; }
  function dueRef(i) { return i.sale_no ? 'بيع ' + i.sale_no : i.voucher_no ? 'سند عرض ' + i.voucher_no : ''; }
  function dueSum() { return r2(dueSel.reduce(function (t, x) { return t + (Number(x.amount) || 0); }, 0)); }
  function partyNow() { var t = ptSel.value, id = t === 'customer' ? $('#v-cust').value : t === 'supplier' ? $('#v-supp').value : ''; return id ? { type: t, id: id } : null; }
  function setOk() { var b = $('#vOk'); if (b) b.textContent = dueSel.length ? 'حفظ وترحيل' : dueBase; }
  function dueValid() {
    var w = $('#dueWarn'), er = $('#dueErr'); if (!w) return true; w.hidden = true; er.hidden = true;
    if (!dueSel.length) return true;
    var sm = dueSum(), v = r2($('#v-amount').value);
    if (v < sm - 0.004) { er.textContent = 'مبلغ السند (' + fmt(v) + ') أقل من مجموع القطع المختارة (' + fmt(sm) + ') — ارفع المبلغ أو خفّض مبالغ القطع.'; er.hidden = false; return false; }
    if (v > sm + 0.004) { w.textContent = 'المبلغ أكبر من مجموع القطع المختارة — الباقي ' + fmt(v - sm) + ' ر.س يبقى دفعة عامة على حساب الطرف.'; w.hidden = false; }
    return true;
  }
  function dueNotes() {
    var n = $('#v-notes'); if (!n) return;
    var rows2 = dueSel.map(function (x) { var i = dueById(x.item_id); return i ? i.code + (dueRef(i) ? ' (' + dueRef(i) + ')' : '') : null; }).filter(Boolean);
    var t = rows2.length ? 'سداد مستحق ' + (rows2.length > 1 ? 'القطع ' : 'القطعة ') + rows2.join('، ') : '';
    var c = n.value.trim(); if (c === '' || c === dueLast) n.value = t; dueLast = t;
  }
  function dueRender(syncAmt) {
    var box = $('#dueSel'); if (!box) return; box.replaceChildren(); box.hidden = !dueSel.length; $('#dueHint').hidden = !dueSel.length;
    dueSel.forEach(function (x, idx) {
      var i = dueById(x.item_id); if (!i) return;
      var row = mk('div', 'dchip'), inf = mk('div', 'dchip__i');
      inf.appendChild(mk('b', '', (i.code || '') + (i.name ? ' — ' + i.name : '')));
      inf.appendChild(mk('small', '', (dueRef(i) ? dueRef(i) + ' · ' : '') + 'المتبقي ' + fmt(i.due)));
      var hid = mk('input'); hid.type = 'hidden'; hid.name = 'due_items[' + idx + '][item_id]'; hid.value = i.item_id;
      var am = mk('input', 'mono'); am.type = 'number'; am.step = '0.01'; am.min = '0.01'; am.max = i.due; am.name = 'due_items[' + idx + '][amount]'; am.value = x.amount; am.dir = 'ltr'; am.setAttribute('aria-label', 'المبلغ المسدد للقطعة ' + i.code);
      am.addEventListener('input', function () { var v = r2(am.value); if (v > i.due) { v = i.due; am.value = v; } x.amount = v; $('#v-amount').value = dueSum() || ''; dueValid(); });
      var rm = mk('button', 'dchip__x', '×'); rm.type = 'button'; rm.setAttribute('aria-label', 'إزالة القطعة'); rm.addEventListener('click', function () { dueSel.splice(idx, 1); dueChanged(true); });
      row.append(inf, hid, am, mk('span', 'lst-dim', 'ر.س'), rm); box.appendChild(row);
    });
    if (syncAmt) $('#v-amount').value = dueSel.length ? dueSum().toFixed(2) : '';
    setOk(); dueValid();
  }
  function dueChanged(syncAmt) { dueNotes(); dueRender(syncAmt); }
  function dueBox() {
    var w = $('#w-due'); if (!w) return; var p = partyNow(), ok = p && dueData && dueData.count > 0; w.hidden = !ok;
    if (ok) $('#dueBadge').textContent = 'لدى هذا ' + (p.type === 'customer' ? 'العميل' : 'المورد') + ' ' + dueData.count + ' قطعة مستحقة (إجمالي ' + fmt(dueData.total) + ' ر.س)';
  }
  function resetDue() {
    var n = $('#v-notes'); if (dueSel.length && n && n.value.trim() === dueLast) n.value = '';
    dueSel = []; dueLast = ''; dueData = null; dueTok++;
    if ($('#w-due')) { $('#w-due').hidden = true; dueRender(false); }
  }
  function lookupDue() {
    if (IS_R || !$('#w-due')) return; resetDue(); var p = partyNow(); if (!p) return; var mine = dueTok;
    fetch(DUE_URL + '?party_type=' + p.type + '&party_id=' + p.id, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; }).then(function (j) { if (mine !== dueTok || !j) return; dueData = { items: j.items || [], count: j.count || 0, total: j.total || 0 }; dueBox(); }).catch(function () {});
  }
  if (!IS_R) {
    function pickRows() { return $$('#dueList > div[data-id]'); }
    function pickTot() { var t = 0; pickRows().forEach(function (r) { var c = r.querySelector('input[type=checkbox]'); if (c.checked) t += Math.min(r2(r.querySelector('input[type=number]').value), dueById(r.dataset.id).due); }); $('#dueTot').textContent = fmt(t); return t; }
    $('#bDue').addEventListener('click', function () {
      if (!dueData) return;
      $('#dueParty').textContent = '— ' + dueData.count + ' قطعة، إجمالي ' + fmt(dueData.total) + ' ر.س'; $('#dueAll').checked = false;
      var l = $('#dueList'); l.replaceChildren();
      dueData.items.forEach(function (i) {
        var sel = dueSel.filter(function (x) { return String(x.item_id) === String(i.item_id); })[0];
        var row = mk('div'); row.dataset.id = i.item_id;
        var cb = mk('input'); cb.type = 'checkbox'; cb.checked = !!sel;
        var nm = mk('span'); var b = mk('b', 'mono', i.code || ''); nm.append(b, document.createTextNode(' ' + (i.name || '')));
        var meta = []; if (i.voucher_no) meta.push('سند عرض ' + i.voucher_no); if (i.legacy) meta.push('قطعة قديمة' + (i.payout_no ? ' ' + i.payout_no : '')); if (i.sale_no) meta.push('بيع ' + i.sale_no);
        var mt = mk('span', 'sp lst-dim', meta.join(' · '));
        var bd = mk('span', 'dbdg' + (i.status === 'partial' ? ' dbdg--p' : ''), i.status_label || '');
        var du = mk('span', 'lst-dim'); du.append(document.createTextNode('المتبقي '), mk('b', 'mono', fmt(i.due)));
        var am = mk('input'); am.type = 'number'; am.step = '0.01'; am.min = '0.01'; am.max = i.due; am.value = sel ? sel.amount : i.due; am.disabled = !cb.checked; am.dir = 'ltr';
        cb.addEventListener('change', function () { am.disabled = !cb.checked; pickTot(); });
        am.addEventListener('input', function () { if (r2(am.value) > i.due) am.value = i.due; pickTot(); });
        row.append(cb, nm, mt, bd, du, am); l.appendChild(row);
      });
      pickTot(); openD('#dlgDue');
    });
    $('#dueAll').addEventListener('change', function () { var on = this.checked; pickRows().forEach(function (r) { var c = r.querySelector('input[type=checkbox]'), a = r.querySelector('input[type=number]'); c.checked = on; a.disabled = !on; if (on) a.value = dueById(r.dataset.id).due; }); pickTot(); });
    $$('[data-close-due]').forEach(function (b) { b.addEventListener('click', function () { $('#dlgDue').hidden = true; }); });
    $('#dueApply').addEventListener('click', function () {
      var nx = []; pickRows().forEach(function (r) { if (!r.querySelector('input[type=checkbox]').checked) return; var n = Math.min(r2(r.querySelector('input[type=number]').value), dueById(r.dataset.id).due); if (n > 0) nx.push({ item_id: r.dataset.id, amount: n }); });
      dueSel = nx; dueChanged(true); $('#dlgDue').hidden = true;
    });
    $('#v-amount').addEventListener('input', dueValid);
    $('#fV').addEventListener('submit', function (e) { if (!dueValid()) { e.preventDefault(); e.stopImmediatePropagation(); $('#dueErr').scrollIntoView({ block: 'center', behavior: 'smooth' }); } }, true);
  }

  /* ---- لوحة المفاتيح ---- */
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (!$('#dlgDue') || $('#dlgDue').hidden) closeAll(); else $('#dlgDue').hidden = true; return; }
    if ($$('.vd').some(function (d) { return !d.hidden; })) return;
    var t = e.target, typing = t && t.matches && t.matches('input:not([type=checkbox]),textarea,select');
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') { e.preventDefault(); openF(true); q.focus(); return; }
    if (e.altKey && e.key.toLowerCase() === 'f') { e.preventDefault(); openF($('#lst-fpanel').hidden); return; }
    if (typing) return;
    var rs = rows(), i = rs.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(rs[Math.min(rs.length - 1, i + 1)]); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); select(rs[Math.max(0, i)] && rs[Math.max(0, i - 1)]); }
    else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && cur) { e.preventDefault(); location.href = cur.dataset.href; }
    else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p' && cur && cur.dataset.print) { e.preventDefault(); window.open(cur.dataset.print, '_blank'); }
    else if (e.key === 'Insert' && $('#bNew')) { e.preventDefault(); newV(); }
    else if (e.key === 'F3' && $('#bEdit')) { e.preventDefault(); editV(); }
    else if (e.key === 'F9' && cur && cur.dataset.post) { e.preventDefault(); act(cur.dataset.post, 'ترحيل السند ' + cur.dataset.no + '؟'); }
    else if (e.key === 'Delete' && cur && cur.dataset.cancel) { e.preventDefault(); act(cur.dataset.cancel, 'إلغاء المسودة ' + cur.dataset.no + '؟'); }
  });
  if (rows()[0]) select(rows()[0]);
});
</script>
@endpush
