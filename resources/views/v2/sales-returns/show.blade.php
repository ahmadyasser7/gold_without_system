{{-- عرض مرتجع البيع (V2 / غيارك): مبني من docs/design-proposals/sales-returns/show/A-2-show-frame.html.
     نفس بيانات وصلاحيات resources/views/sales-returns/show.blade.php (القديمة) + المتغيرات الإضافية من SalesReturnController@show.
     المرتجع المُرحَّل: تصحيح (تاريخ/ملاحظات) أو إلغاء بقيد عكسي بسبب مكتوب، ما لم يعتمد عليه مستند لاحق (SalesReturn::blockingReason). المسودة: تعديل/ترحيل/إلغاء. --}}
@extends('v2.layouts.gk')

@php
    use App\Models\ActivityLog;

    $ret = $salesReturn;
    $inv = $ret->salesInvoice;
    $draft = $ret->status === 'draft';
    $posted = $ret->status === 'posted';
    $canceled = $ret->status === 'canceled';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $taxMode = (string) $inv->tax_mode;

    $canEdit = current_employee_can_route('sales-returns.edit');
    $canCancel = current_employee_can_route('sales-returns.cancel');
    $canPost = current_employee_can_route('sales-returns.post');
    $canInvoice = current_employee_can_route('sales-invoices.show');
    $canJournal = $ret->journalEntry && current_employee_can_route('accounting.journal-entries.index');
    $showEntry = $canJournal && ($posted || ($canceled && $ret->journal_entry_id));

    $chip = ['draft' => ['مسودة', ''], 'posted' => ['مُرحّل', ' dv-chip--ok'], 'canceled' => ['ملغاة', ' dv-chip--err']][$ret->status];
    $settleLong = ['cash_refund' => 'رد المبلغ الآن من صندوق/بنك', 'receivable_reversal' => 'إلغاء مديونية قائمة على الفاتورة', 'customer_credit' => 'مبلغ مستحق للعميل (رصيد دائن)', 'reopen_reservation' => 'إعادة فتح الحجز مع إرجاع العربون'];
    $settleText = ($settleLong[$ret->settlement_type] ?? '—').($ret->settlement_type === 'cash_refund' && $ret->cashAccount ? ' — '.$ret->cashAccount->name : '');
    $itemStatusAfter = ['in_stock' => ['عادت للمخزون', 'in_stock'], 'reserved' => ['عادت محجوزة', 'reserved'], 'sold' => ['بيعت مجددًا', 'sold']];

    $weightTotal = $ret->lines->where('line_type', 'weight_pool')->sum(fn ($l) => (float) $l->weight_g_returned);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';

    $linked = [];
    if ($ret->paymentVoucher) {
        $linked[] = ['kind' => 'سند صرف', 'no' => $ret->paymentVoucher->voucher_no, 'url' => current_employee_can_route('accounting.payment-vouchers.show') ? route('accounting.payment-vouchers.show', $ret->paymentVoucher) : null,
            'note' => 'رد للعميل', 'date' => $fmtDate($ret->paymentVoucher->voucher_date), 'amt' => (float) $ret->paymentVoucher->amount];
    }
    if ($ret->settlement_type === 'reopen_reservation' && $inv->customerReservation) {
        $linked[] = ['kind' => 'حجز', 'no' => $inv->customerReservation->reservation_no, 'url' => current_employee_can_route('customer-reservations.show') ? route('customer-reservations.show', $inv->customerReservation) : null,
            'note' => $posted ? 'أُعيد فتحه بالعربون '.$fmt($ret->deposit_reopened) : 'يُعاد فتحه عند الترحيل', 'date' => $fmtDate($ret->return_date), 'amt' => $posted ? (float) $ret->deposit_reopened : (float) $inv->deposit_applied];
    }
    $linkedCount = count($linked);
    $movCount = $posted ? $movements->count() + $weightMovements->count() : 0;
    $cmCount = $comments->count();
    $atCount = $attachments->count();
    $me = current_employee();
    $actionLabels = ActivityLog::ACTION_LABELS + ['commented' => 'تعليق', 'attached' => 'إرفاق ملف', 'detached' => 'حذف مرفق', 'posted' => 'ترحيل', 'canceled' => 'إلغاء'];
@endphp

@push('head')
<style>
/* ملء ارتفاع الشاشة داخل غلاف V2 (الغلاف لا يحسب شريط المضيف 36px ولا شريط الحالة 20px). تُنقل للمخطط العام إن اعتمدها الأفق 1. */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .dv-sheet .dv-bot{position:static}
[hidden]{display:none!important}
.gk-root .dv-cm{list-style:none;margin:0 0 6px;padding:0}.gk-root .dv-cm li{padding:3px 0;border-bottom:1px solid #e4e7ec}.gk-root .dv-cm p{margin:2px 0 0}.gk-root .dv-cmf{display:flex;gap:6px;align-items:flex-start;margin-top:4px}.gk-root .dv-cmf textarea{flex:1;font:inherit;font-size:12px;border:1px solid #c3c9d3;border-radius:2px;padding:3px 5px}
.gk-root .dv-nw{white-space:nowrap}.gk-root .dv-end{margin-inline-start:auto}.gk-root .dv-lnk{cursor:pointer}
.gk-root .dv-grid .dv-sd{display:inline-flex;align-items:center;gap:5px}.gk-root .dv-grid .dv-sd i{width:6px;height:6px;border-radius:50%;background:currentColor}
.gk-root .dv-grid .dv-sd.sold{color:#087a55}.gk-root .dv-grid .dv-sd.in_stock{color:#0b45c4}
.gk-root .dv-grid tr.dv-cn td{color:#8a8f99}.gk-root .dv-grid tr.dv-cn td.dv-key,.gk-root .dv-grid tr.dv-cn td .dv-lnk{text-decoration:line-through;color:#8a8f99}
.gk-root .dv-grid .dv-tg{display:inline;margin-inline-start:5px;font-size:11.5px;color:var(--c-muted);font-weight:400}
.gk-root .dv-grid .dv-ty{display:inline-block;padding:0 5px;border-radius:2px;font-size:12px;line-height:16px;background:#eceff4;color:#475569}.gk-root .dv-grid .dv-ty.w{background:#fff0cc;color:#7a4a00}
.gk-root .jw-ns{margin-inline-start:6px}
.gk-root .dv-grid .dv-sd.returned,.gk-root .dv-grid .dv-sd.in_stock{color:#0b7285}.gk-root .dv-grid .dv-sd.reserved{color:#b4540a}.gk-root .dv-rs{color:var(--c-muted);font-size:12px}
</style>
@include('v2.partials._doc-show-fix')
@endpush

@section('title', 'مرتجع بيع '.$ret->return_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('sales-returns.index') }}" class="cmp-bar__page" id="crList">مرتجعات البيع</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>مرتجع بيع</span> <span class="mono dv-no">{{ $ret->return_no }}</span> <span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          @if ($prevReturnId)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route('sales-returns.show', $prevReturnId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextReturnId)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route('sales-returns.show', $nextReturnId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          <a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('sales-returns.print', $ret) }}" target="_blank" title="طباعة المرتجع (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>
          @php $zs = $ret->status === 'posted' ? \App\Models\WorkspaceZatcaSetting::forWorkspace((int) current_workspace()->id) : null; @endphp
          @if ($zs && $zs->canSubmit() && ! in_array($ret->zatca_status, ['reported', 'cleared'], true) && ! $zs->excludes($ret))
            <form method="POST" action="{{ route('reports.zatca.retry') }}" style="display:inline" onsubmit="return confirm('إرسال هذا المرتجع إلى هيئة الزكاة الآن؟');">@csrf<input type="hidden" name="type" value="return"><input type="hidden" name="id" value="{{ $ret->id }}"><button type="submit" class="ui-btn ui-btn--primary dv-b" id="bZatca" title="إرسال المرتجع إلى هيئة الزكاة والضريبة">إرسال للهيئة</button></form>
          @endif
          @if ($showEntry)
            <div class="p2e-menu" id="moreW"><button type="button" class="ui-btn ui-btn--soft dv-b" id="bMore" aria-haspopup="menu" aria-expanded="false">المزيد <i data-ic="chev-down" data-s="12" data-w="2"></i></button>
              <div class="p2e-menu__list" id="moreM" role="menu" aria-label="المزيد" hidden>
                <button type="button" role="menuitem" data-m="entry">القيد المحاسبي <kbd class="p3-kbd" dir="ltr">Alt+3</kbd></button>
              </div></div>
          @endif
          @if ($posted && $canCancel)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bUndo"@if ($blockReason) disabled title="{{ $blockReason }}"@else title="إلغاء المرتجع بقيد عكسي"@endif>إلغاء بقيد عكسي</button>
          @endif
          @if ($posted && $canEdit)
            <button type="button" class="ui-btn ui-btn--soft dv-b" id="bFix"@if ($blockReason) disabled title="{{ $blockReason }}"@else title="تصحيح التاريخ والملاحظات"@endif>تصحيح</button>
          @endif
          @if ($draft && $canCancel)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bDel" title="إلغاء المسودة (Del)">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>
          @endif
          @if ($draft && $canEdit)
            <a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route('sales-returns.edit', $ret) }}" title="تعديل المسودة (F3)">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>
          @endif
          @if ($draft && $canPost)
            <button type="button" class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="post" title="ترحيل المرتجع (Ctrl+Enter)">ترحيل المرتجع <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star" id="bFav" title="إضافة إلى المفضلة" aria-label="المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub dv dv-sheet" id="sv">
  @if (session('error') || $errors->any())
    <div class="dv-ban dv-ban--err" role="alert"><span class="dv-ico dv-ico--w">!</span><span><b>تعذّر الترحيل:</b> {{ session('error') ?? $errors->first() }}@if ($draft) المرتجع ما زال مسودة.@endif</span></div>
  @elseif (session('warning'))
    <div class="dv-ban dv-ban--err" role="alert"><span class="dv-ico dv-ico--w">!</span><span>{{ session('warning') }}</span></div>
  @endif
  @if ($draft)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>المسودة:</b> لم تُعد القطع للمخزون ولم يُنشأ قيد؛ يتم ذلك عند الترحيل.</span></div>
  @elseif ($posted)
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>مرتجع مُرحّل:</b> أُعيدت قطعه وسُجّلت تسويته وقيده. يمكن تصحيح التاريخ والملاحظات أو إلغاؤه بقيد عكسي ما لم يعتمد عليه مستند لاحق.</span></div>
    @if ($blockReason)
      <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>التصحيح والإلغاء غير متاحين:</b> {{ $blockReason }}</span></div>
    @endif
  @else
    <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span>@if ($ret->journal_entry_id)<b>مرتجع ملغى:</b> أُلغي بعد الترحيل بقيد عكسي، وأُعيد أثره على المخزون والتسوية.@else<b>مرتجع ملغى:</b> أُلغي وهو مسودة، ولا أثر محاسبي ولا مخزني له.@endif</span></div>
  @endif
  <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>الفاتورة الأصلية <bdi class="mono">{{ $inv->invoice_no }}</bdi>.</b></span>@if ($canInvoice)<a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ route('sales-invoices.show', $inv) }}">فتح الفاتورة</a>@endif</div>

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات المرتجع (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات المستند <span class="dv-infos" id="foldS" hidden>{{ $inv->partyName() }} · {{ $fmtDate($ret->return_date) }}</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات المرتجع">
      <div class="dv-v"><span>العميل</span><b>
        @if ($inv->customer)
          @if (current_employee_can_route('customers.show'))<a class="dv-lnk" href="{{ route('customers.show', $inv->customer) }}">{{ $inv->customer->name }}</a>@else{{ $inv->customer->name }}@endif @if ($inv->customer->number)<small class="mono">{{ $inv->customer->number }}</small>@endif
        @else
          {{ $inv->walk_in_name ?: 'عميل نقدي' }} <span class="dv-chip dv-chip--warnx">عميل نقدي</span>
        @endif
      </b></div>
      <div class="dv-v"><span>فاتورة البيع</span><b>@if ($canInvoice)<a class="dv-lnk mono" href="{{ route('sales-invoices.show', $inv) }}">{{ $inv->invoice_no }}</a>@else<span class="mono">{{ $inv->invoice_no }}</span>@endif <small class="dv-dim mono">{{ $fmtDate($inv->created_at) }}</small></b></div>
      <div class="dv-v"><span>تاريخ المرتجع</span><b class="mono">{{ $fmtDate($ret->return_date) }}</b></div>
      <div class="dv-v dv-c2"><span>طريقة التسوية</span><b>{{ $settleText }}</b></div>
      @if ((float) $ret->deposit_reopened > 0)<div class="dv-v"><span>عربون معاد</span><b class="mono">{{ $fmt($ret->deposit_reopened) }}</b></div>@endif
      @if ((float) $ret->commission_reversed > 0)<div class="dv-v"><span>عمولة معكوسة</span><b class="mono">{{ $fmt($ret->commission_reversed) }}</b></div>@endif
      <div class="dv-v"><span>أنشأه</span><b>{{ $ret->createdBy->name ?? '—' }}</b></div>
      @unless ($canceled)<div class="dv-v"><span>تاريخ الترحيل</span><b class="mono">{{ $fmtDt($ret->posted_at) }}</b></div>@endunless
      @if ($ret->notes)<div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $ret->notes }}</b></div>@endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="البنود">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th class="dv-pn">كود القطعة</th><th>القطعة</th><th style="width:70px">العيار</th><th class="n" style="width:90px">الوزن (جم)</th><th class="n" style="width:110px">سعر البيع بالفاتورة</th><th class="n" style="width:100px">الضريبة</th><th style="width:150px">حالة القطعة</th></tr></thead>
        <tbody>
        @foreach ($ret->lines as $line)
          @php
            $pool = $line->line_type === 'weight_pool';
            $amt = $line->amounts($taxMode);
            $item = $line->jewelryItem;
            $src = $line->salesInvoiceLine;
            $canItem = ! $pool && $item && current_employee_can_route('items.show');
          @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" @if ($canItem) data-href="{{ route('items.show', $item) }}" @endif class="{{ $loop->first ? 'sel' : '' }}{{ $canceled ? ' dv-cn' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            @if ($pool)
              <td class="dv-pn">ذهب بالوزن</td>
              <td class="dv-nm">{{ filled($src->description) ? $src->description : ($src->category->name ?? '—') }} <span class="erp-sub">{{ $src->category->name ?? '—' }}</span></td>
              <td class="mono">{{ $src->category?->karat ?: '—' }}</td>
              <td class="n mono">{{ number_format((float) $line->weight_g_returned, 3) }}</td>
            @else
              <td class="dv-pn mono">@if ($canItem)<a class="dv-lnk" href="{{ route('items.show', $item) }}">{{ $item->item_code }}</a>@else{{ $item->item_code }}@endif</td>
              <td class="dv-nm">{{ $item->name ?: $item->category->name }} <span class="erp-sub">{{ $item->category->name }}</span></td>
              <td class="mono">{{ $item->karat ?: '—' }}</td>
              <td class="n mono">{{ $item->weight_g ? number_format((float) $item->weight_g, 3) : '—' }}</td>
            @endif
            <td class="n mono dv-key">{{ $fmt($amt['subtotal']) }}</td>
            <td class="n mono">{{ $fmt($amt['tax']) }}</td>
            @if ($pool)
              <td class="dv-dim">{{ $posted ? 'رصيد الوزن بالمستودع' : '—' }}</td>
            @elseif ($draft)
              <td><span class="dv-sd sold"><i></i>مباعة (قبل الترحيل)</span></td>
            @elseif ($canceled)
              <td><span class="dv-sd sold"><i></i>مباعة (لم تُرجَع)</span></td>
            @else
              @php $st = $itemStatusAfter[$item->status] ?? [$item->statusLabel(), 'neutral']; @endphp
              <td><span class="dv-sd {{ $st[1] }}"><i></i>{{ $st[0] }}</span></td>
            @endif
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $ret->lines->count() }} سطر · الوزن {{ number_format($weightTotal, 3) }} جم</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">للقراءة فقط · Enter يفتح بطاقة القطعة</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل المرتجع" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+1">المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></button>
        @if ($posted)<button type="button" class="dv-dk" data-dk="moves" id="dk-moves" aria-expanded="false" title="Alt+2">حركات المخزون <span class="dv-n">{{ $movCount }}</span></button>@endif
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        @if ($showEntry)<button type="button" class="dv-dk" data-dk="entry" id="dk-entry" aria-expanded="false" title="Alt+3">القيد المحاسبي</button>@endif
        <button type="button" class="dv-dk" data-dk="log" id="dk-log" aria-expanded="false" title="Alt+4">سجل المستند</button>
      </div>
      <div class="dv-dock__g dv-dock__g--l">
        <button type="button" class="dv-dk" data-dk="notes" id="dk-notes" aria-expanded="false" title="Alt+5">التعليقات والمرفقات <span class="dv-n">{{ $cmCount + $atCount }}</span></button>
        <button type="button" class="dv-dk" data-dk="acts" id="dk-acts" aria-expanded="false" title="Alt+6">سجل الأنشطة <span class="dv-n">{{ $activity->count() }}</span></button>
      </div>

      <section class="dv-gb dv-pop dv-pop--r" id="pop-linked" hidden aria-label="المستندات المرتبطة">
        <h3>المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></h3>
        @if ($linkedCount)
          <table class="dv-mt"><tbody>
            @foreach ($linked as $l)
              <tr><td>@if ($l['url'])<a class="dv-lnk mono" href="{{ $l['url'] }}">{{ $l['no'] }}</a>@else<span class="mono">{{ $l['no'] }}</span>@endif</td><td class="dv-dim">{{ $l['kind'] }} · {{ $l['note'] }} · <bdi class="mono">{{ $l['date'] }}</bdi></td><td class="n mono">{{ $fmt($l['amt']) }}</td></tr>
            @endforeach
          </tbody></table>
        @else
          <p class="dv-none">لا توجد مستندات مرتبطة بهذا المرتجع.</p>
        @endif
      </section>

      @if ($posted)
      <section class="dv-gb dv-sf dv-pop dv-pop--r" id="pop-moves" hidden aria-label="حركات المخزون">
        <h3>حركات المخزون <span class="dv-n">{{ $movCount }}</span></h3>
        @if ($movCount === 0)
          <p class="dv-none">لا حركات مخزون مسجّلة لهذا المرتجع.</p>
        @else
          <table class="dv-mt"><thead><tr><th>النوع</th><th>القطعة</th><th>المستودع</th><th class="n">الكمية</th></tr></thead><tbody>
            @foreach ($movements as $m)
              <tr><td>{{ $m->label() }}</td><td>{{ $m->item->name ?? '—' }} <span class="erp-code">{{ $m->item->item_code ?? '' }}</span></td><td><span class="erp-code">—</span></td><td class="n mono">+1</td></tr>
            @endforeach
            @foreach ($weightMovements as $m)
              <tr><td>{{ $m->label() }}</td><td>{{ $m->category->name ?? '—' }}</td><td><span class="erp-code">{{ $m->warehouse->name ?? '—' }}</span></td><td class="n mono">+{{ number_format((float) $m->weight_g, 3) }} جم</td></tr>
            @endforeach
          </tbody></table>
        @endif
      </section>
      @endif

      @if ($showEntry)
      <section class="dv-gb dv-pop dv-pop--m" id="pop-entry" hidden aria-label="القيد المحاسبي">
        <h3>القيد المحاسبي <a class="dv-lnk mono" href="{{ route('accounting.journal-entries.show', $ret->journalEntry) }}">{{ $ret->journalEntry->entry_no }}</a> <span class="dv-dim dv-end">آلي من المرتجع</span></h3>
        <table class="dv-mt"><thead><tr><th>الحساب</th><th class="n">مدين</th><th class="n">دائن</th></tr></thead><tbody>
          @foreach ($ret->journalEntry->lines as $jl)
            <tr><td>{{ $jl->account->code }} — {{ $jl->account->name_ar }}</td><td class="n mono">{{ $jl->debit > 0 ? $fmt($jl->debit) : '—' }}</td><td class="n mono">{{ $jl->credit > 0 ? $fmt($jl->credit) : '—' }}</td></tr>
          @endforeach
          <tr class="tf"><td>مجموع القيد</td><td class="n mono">{{ $fmt($ret->journalEntry->lines->sum('debit')) }}</td><td class="n mono">{{ $fmt($ret->journalEntry->lines->sum('credit')) }}</td></tr>
        </tbody></table>
      </section>
      @endif

      <section class="dv-gb dv-sf dv-pop dv-pop--m" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! $draft ? ' class="is-now"' : '' !!}><span>أُنشئت المسودة <small class="mono">{{ $ret->return_no }}</small><small>بواسطة {{ $ret->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($ret->created_at) }}</time></li>
          @if ($ret->posted_at)
            <li class="is-now"><span>رُحّل المرتجع وأُعيدت قطعه وأُنشئ قيده<small>بواسطة {{ $postedBy->name ?? '—' }}</small></span><time>{{ $fmtDt($ret->posted_at) }}</time></li>
          @endif
          @if ($canceled)
            <li class="is-now"><span>@if ($ret->journal_entry_id)أُلغي المرتجع بقيد عكسي@else أُلغي المرتجع وهو مسودة@endif<small>بواسطة {{ $canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($ret->canceled_at) }}</time></li>
          @endif
        </ul>
      </section>

      <section class="dv-gb dv-sf dv-pop dv-pop--l" id="pop-notes" hidden aria-label="التعليقات والمرفقات">
        <h3>التعليقات والمرفقات <span class="dv-n">{{ $cmCount + $atCount }}</span></h3>
        <div class="p56t-panels">
          <div class="p56t-panels__main">
            <h4>التعليقات <span class="dv-n">{{ $cmCount }}</span></h4>
            @if ($cmCount)
              <ul class="dv-cm">@foreach ($comments as $c)<li><b>{{ $c->employee->name ?? '—' }}</b> <time class="mono">{{ $fmtDt($c->created_at) }}</time><p>{{ $c->body }}</p></li>@endforeach</ul>
            @else
              <p class="dv-none">لا تعليقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('sales-returns.comment', $ret) }}" class="dv-cmf">
              @csrf
              <textarea name="body" id="cmText" rows="2" maxlength="2000" required placeholder="اكتب تعليقًا على المرتجع…"></textarea>
              <button type="submit" class="ui-btn ui-btn--soft ui-btn--sm" id="cmAdd">إضافة تعليق</button>
            </form>
          </div>
          <div class="p56t-panels__side">
            <h4>المرفقات <span class="dv-n">{{ $atCount }}</span></h4>
            @if ($atCount)
              <ul class="dv-cm">
                @foreach ($attachments as $a)
                  <li><a class="dv-lnk" href="{{ route('sales-returns.attachment', [$ret, $a]) }}">{{ $a->original_name }}</a> <small class="dv-dim mono">{{ number_format($a->size / 1024, 0) }} ك.ب · {{ $fmtDate($a->created_at) }} · {{ $a->employee->name ?? '—' }}</small>
                    @if (($me && $a->employee_id === $me->id) || ($me && $me->is_admin))
                      <form method="POST" action="{{ route('sales-returns.unattach', [$ret, $a]) }}" class="dv-unat" style="display:inline" data-cfm="حذف المرفق «{{ $a->original_name }}»؟">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--plain ui-btn--sm">حذف</button></form>
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              <p class="dv-none">لا مرفقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('sales-returns.attach', $ret) }}" enctype="multipart/form-data" id="flForm">
              @csrf
              <input type="file" name="file" id="flInput" hidden accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.docx,.doc,.csv,.txt">
              <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="flAdd">إرفاق ملف</button>
            </form>
          </div>
        </div>
      </section>

      <section class="dv-gb dv-sf dv-pop dv-pop--l" id="pop-acts" hidden aria-label="سجل الأنشطة">
        <h3>سجل الأنشطة <span class="dv-n">{{ $activity->count() }}</span></h3>
        @if ($activity->isEmpty())
          <p class="dv-none">لا أنشطة مسجّلة.</p>
        @else
          <table class="dv-mt"><thead><tr><th>متى</th><th>من</th><th>ماذا</th><th>التفاصيل</th></tr></thead><tbody>
            @foreach ($activity as $a)
              <tr><td class="mono dv-nw">{{ $fmtDt($a->created_at) }}</td><td>{{ $a->employee->name ?? '—' }}</td><td><b>{{ $actionLabels[$a->action] ?? $a->action }}</b></td><td class="dv-dim">{{ $a->description ?: '—' }}</td></tr>
            @endforeach
          </tbody></table>
        @endif
      </section>
    </aside>
  </div>

  <div class="dv-bot" id="bot" aria-label="الإجماليات">
    <div class="dv-bot__c" id="botc">
      <button type="button" class="dv-botT" id="bDet" title="طيّ / فتح التفاصيل (Alt+D)" aria-expanded="true"><span class="dv-tw" aria-hidden="true">▼</span><span id="bDetT">طيّ</span></button>
      <div class="dv-pay" data-fold><span class="dv-pay__t">التسوية</span><div class="dv-pay__s"><span>{{ $settleLong[$ret->settlement_type] ?? '—' }}</span></div></div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>عدد القطع</span><b class="mono">{{ $ret->lines->count() }}</b></div>@if ($weightTotal > 0)<div><span>وزن الذهب بالوزن (جم)</span><b class="mono">{{ number_format($weightTotal, 3) }}</b></div>@endif @if ((float) $totals['tax'] > 0)<div><span>الضريبة المردودة</span><b class="mono">{{ $fmt($totals['tax']) }}</b></div>@endif @if ((float) $ret->deposit_reopened > 0)<div><span>عربون معاد</span><b class="mono">{{ $fmt($ret->deposit_reopened) }}</b></div>@endif</div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>قيمة المرتجع</span><b class="mono">{{ $fmt($totals['total']) }} <small>ر.س</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords((float) $totals['total']) }}</p></div>
    </div>
  </div>
</div>

{{-- نماذج الإجراءات (تُرسَل بعد تأكيد GkUi.confirm) --}}
@if ($draft)
  @if ($canPost)<form id="fPost" method="POST" action="{{ route('sales-returns.post', $ret) }}" hidden>@csrf @method('PATCH')</form>@endif
  @if ($canCancel)<form id="fCancel" method="POST" action="{{ route('sales-returns.cancel', $ret) }}" hidden>@csrf @method('PATCH')</form>@endif
@endif
@if ($posted && ! $blockReason && ($canEdit || $canCancel))
<dialog id="dlgP" style="border:1px solid var(--c-line,#d5dae3);border-radius:8px;padding:18px;width:min(460px,92vw);direction:rtl;font:inherit">
  <form method="POST" id="fP" action="">@csrf <input type="hidden" name="_method" id="fPm" value="PUT">
    <h3 id="dpT" style="margin:0 0 8px;font-size:16px"></h3>
    <p id="dpM" class="dv-faint" style="margin:0 0 10px"></p>
    <div id="dpFix" style="display:grid;gap:8px;margin-bottom:8px">
      <label>تاريخ المرتجع<input type="date" name="return_date" class="ui-input" value="{{ $ret->return_date->toDateString() }}" @if ($ret->payment_voucher_id) readonly title="لا يتغير التاريخ مع وجود سند رد مبلغ" @endif style="width:100%"></label>
      <label>الملاحظات<textarea name="notes" class="ui-input" rows="2" maxlength="2000" style="width:100%">{{ $ret->notes }}</textarea></label>
    </div>
    <label>السبب *<textarea name="correction_reason" id="dpR" class="ui-input" rows="2" required minlength="5" maxlength="500" style="width:100%"></textarea></label>
    <div style="display:flex;gap:8px;justify-content:flex-start;margin-top:12px"><button type="submit" class="ui-btn ui-btn--primary" id="dpOk">تأكيد</button><button type="button" class="ui-btn ui-btn--soft" id="dpNo">رجوع</button></div>
  </form>
</dialog>
@endif
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>
  @if ($draft && $canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($draft && $canPost)<span><kbd dir="ltr">Ctrl+Enter</kbd> ترحيل</span>@endif
  @if ($draft && $canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين البنود</span>
  <span><kbd dir="ltr">Alt+1…6</kbd> اللوحات</span>
  <span><kbd dir="ltr">Alt+→</kbd> / <kbd dir="ltr">Alt+←</kbd> السابق والتالي</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var DRAFT = @json($draft), POSTED = @json($posted);
  var LIST = @json(route('sales-returns.index'));
  var COUNT = {{ $ret->lines->count() }}, UNIT = 'سطر';
  var TOTAL = @json($fmt($totals['total']));
  var DK = ['linked', 'moves', 'entry', 'log', 'notes', 'acts'];
  var sel = 0, dock = null, moreOpen = false, moreHl = 0;
  var dlgOpen = function () { return (window.GkUi && GkUi.dialogOpen()) || !!(document.getElementById('dlgP') && document.getElementById('dlgP').open); };

  /* ---- اللوحات (dock) ---- */
  function setDock(k) {
    if (k && !$('#pop-' + k)) return;
    dock = dock === k ? null : k; setMore(false);
    $$('.dv-dk').forEach(function (b) { var on = b.dataset.dk === dock; b.classList.toggle('is-on', on); b.setAttribute('aria-expanded', on ? 'true' : 'false'); });
    $$('.dv-pop').forEach(function (p) { p.hidden = p.id !== 'pop-' + dock; });
  }
  /* ---- قائمة المزيد ---- */
  function setMore(v) {
    var m = $('#moreM'); if (!m) return; moreOpen = v; m.hidden = !v; $('#bMore').setAttribute('aria-expanded', v ? 'true' : 'false');
    if (v) { moreHl = 0; hl(); }
  }
  function hl() { $$('#moreM button').forEach(function (b, i) { b.style.background = i === moreHl ? 'var(--c-tint)' : ''; }); }
  function moreRun(k) { setMore(false); if (k === 'entry') setDock('entry'); }
  /* ---- طيّ بيانات المستند / الشريط السفلي ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  /* ---- إجراءات تحتاج تأكيدًا (نفس نصوص الصفحة القديمة) ---- */
  function act(k) {
    var cfg = {
      post: { f: '#fPost', t: 'ترحيل المرتجع {{ $ret->return_no }}؟', ok: 'ترحيل', tone: 'info', m: 'ترحيل المرتجع سيُعيد القطع للمخزون ويسجّل التسوية والقيد المحاسبي. يمكنك لاحقًا تصحيحه أو إلغاؤه بقيد عكسي ما لم يعتمد عليه مستند لاحق. متابعة؟' },
      cancel: { f: '#fCancel', t: 'إلغاء المسودة {{ $ret->return_no }}؟', ok: 'تأكيد الإلغاء', tone: 'danger', m: 'ستتحول المرتجع إلى «ملغاة» ولا يمكن إعادتها. لم تُعد لها قطع ولم يُنشأ لها قيد.' }
    }[k];
    var form = cfg && $(cfg.f); if (!form || dlgOpen()) return;
    GkUi.confirm(cfg.m + ' (' + COUNT + ' ' + UNIT + ' · ' + TOTAL + ' ر.س)', { ok: cfg.ok, title: cfg.t, tone: cfg.tone }).then(function (yes) {
      if (yes) { $$('button', form).forEach(function (b) { b.disabled = true; }); form.submit(); }
    });
  }
  /* تصحيح / إلغاء المُرحَّل بسبب مكتوب */
  var dlgP = $('#dlgP');
  function openP(mode) {
    if (!dlgP) return;
    var fix = mode === 'fix';
    $('#fP').action = fix ? @json(route('sales-returns.update', $ret)) : @json(route('sales-returns.cancel', $ret));
    $('#fPm').value = fix ? 'PUT' : 'PATCH';
    $('#dpFix').style.display = fix ? '' : 'none';
    $('#dpT').textContent = fix ? 'تصحيح المرتجع {{ $ret->return_no }}' : 'إلغاء المرتجع {{ $ret->return_no }} بقيد عكسي';
    $('#dpM').textContent = fix ? 'يُصحَّح التاريخ والملاحظات فقط؛ القطع المرتجعة لا تتغير بعد الترحيل.' : 'سيُنشأ قيد عكسي وتعود القطع والوزن والحجز وسند الرد كما كانت قبل المرتجع.';
    $('#dpR').minLength = fix ? 10 : 5; $('#dpR').value = '';
    dlgP.showModal(); $('#dpR').focus();
  }
  if (dlgP) { $('#dpNo').addEventListener('click', function () { dlgP.close(); }); $('#fP').addEventListener('submit', function () { $('#dpOk').disabled = true; }); }
  if ($('#bFix') && !$('#bFix').disabled) $('#bFix').addEventListener('click', function () { openP('fix'); });
  if ($('#bUndo') && !$('#bUndo').disabled) $('#bUndo').addEventListener('click', function () { openP('undo'); });
  /* تأكيد حذف المرفق */
  $$('form.dv-unat').forEach(function (f) { f.addEventListener('submit', function (e) { if (f.dataset.ok) return; e.preventDefault(); GkUi.confirm(f.dataset.cfm, { ok: 'حذف', tone: 'danger' }).then(function (y) { if (y) { f.dataset.ok = '1'; f.submit(); } }); }); });
  /* رفع الملف: اختيار ثم إرسال تلقائي */
  var fi = $('#flInput'); if (fi) { $('#flAdd').addEventListener('click', function () { fi.click(); }); fi.addEventListener('change', function () { if (fi.files.length) $('#flForm').submit(); }); }

  /* ---- المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) ---- */
  function favKey() { return 'v2.fav.' + (window.V2 ? V2.ws : ''); }
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'مرتجع بيع {{ $ret->return_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save(favKey(), list); paintFav();
  });
  paintFav();

  /* ---- الصفوف ---- */
  var rows = $$('#grid tbody tr');
  function focusRow(x) { sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); if (rows[sel]) rows[sel].focus(); }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  rows.forEach(function (r, i) { r.addEventListener('click', function () { focusRow(i); }); r.addEventListener('dblclick', function () { openRow(r); }); });

  /* ---- النقر ---- */
  document.addEventListener('click', function (e) {
    var d = e.target.closest('[data-dk]'); if (d) { setDock(d.dataset.dk); return; }
    var m = e.target.closest('#moreM button'); if (m) { moreRun(m.dataset.m); return; }
    if (e.target.closest('#bMore')) { setMore(!moreOpen); dock && setDock(dock); return; }
    if (e.target.closest('#bMain')) { act('post'); return; }
    if (e.target.closest('#bDel')) { act('cancel'); return; }
    if (e.target.closest('#foldB')) { setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.target.closest('#bDet')) { setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (!e.target.closest('.dv-pop') && !e.target.closest('#moreW') && (dock || moreOpen)) { if (dock) setDock(dock); setMore(false); }
  });

  /* ---- لوحة المفاتيح ---- */
  document.addEventListener('keydown', function (e) {
    if (dlgOpen()) return;
    var k = e.key, c = e.code, ta = document.activeElement && /^(TEXTAREA|INPUT|SELECT)$/.test(document.activeElement.tagName);
    if (ta && k !== 'Escape' && !(e.altKey || (e.ctrlKey && e.shiftKey))) return;
    if (e.altKey && (c === 'ArrowRight' || c === 'ArrowLeft')) { var a = $(c === 'ArrowRight' ? '#bPrev' : '#bNext'); if (a && a.href) { e.preventDefault(); location.href = a.href; } else { e.preventDefault(); GkUi.toast(c === 'ArrowRight' ? 'هذا أول مرتجع في القائمة' : 'هذا آخر مرتجع في القائمة'); } return; }
    var dm = /^Digit([1-6])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyI') { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.altKey && c === 'KeyD') { e.preventDefault(); setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (e.ctrlKey && c === 'KeyP') { e.preventDefault(); window.open($('#bPrint').href, '_blank'); return; }
    if (e.ctrlKey && !e.shiftKey && k === 'Enter') { if ($('#bMain')) { e.preventDefault(); act('post'); } return; }
    if (c === 'F3') { var ed = $('#bEdit'); if (ed) { e.preventDefault(); location.href = ed.href; } return; }
    if (moreOpen) {
      var items = $$('#moreM button'), n = items.length;
      if (k === 'ArrowDown' || k === 'ArrowUp') { e.preventDefault(); moreHl = (moreHl + (k === 'ArrowDown' ? 1 : -1) + n) % n; hl(); return; }
      if (k === 'Enter') { e.preventDefault(); items[moreHl] && moreRun(items[moreHl].dataset.m); return; }
    }
    if (k === 'Escape') { e.preventDefault(); if (moreOpen || dock) { setMore(false); if (dock) setDock(dock); focusRow(sel); return; } location.href = LIST; return; }
    var ae = document.activeElement || document.body, onRow = ae.matches && ae.matches('#grid tbody tr'), inBody = ae === document.body;
    if (k === 'Delete' && !e.ctrlKey && (onRow || inBody) && $('#bDel')) { e.preventDefault(); act('cancel'); return; }
    if ((onRow || inBody) && !e.altKey && !e.ctrlKey) {
      if (k === 'ArrowDown') { e.preventDefault(); focusRow(sel + 1); }
      else if (k === 'ArrowUp') { e.preventDefault(); focusRow(sel - 1); }
      else if (k === 'Home') { e.preventDefault(); focusRow(0); }
      else if (k === 'End') { e.preventDefault(); focusRow(1e3); }
      else if (k === 'Enter') { openRow(rows[sel]); }
    }
  });
  if (DK.indexOf((location.hash || '').slice(1)) < 0) focusRow(0);
  var hk = (location.hash || '').slice(1); if (DK.indexOf(hk) > -1) setDock(hk);
});
</script>
@endpush
