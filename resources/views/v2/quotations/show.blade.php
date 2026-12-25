{{-- عرض سند الأمانة (V2 / غيارك): مبني من docs/design-proposals/consignments/show/A-2-show-frame.html.
     نفس بيانات وصلاحيات resources/views/quotations/show.blade.php (القديمة) + المتغيرات الإضافية من QuotationController@show.
     لا قيد محاسبي للسند: الحجز فقط، ويُنشأ القيد عند ترحيل الفاتورة المحوَّلة. --}}
@extends('v2.layouts.gk')

@php
    use App\Models\ActivityLog;

    $q = $quotation;
    $live = in_array($q->status, ['draft', 'sent', 'approved'], true);
    $converted = $q->status === 'converted';
    $canceled = $q->status === 'canceled';
    $expired = $q->status === 'expired';
    $today = now()->toDateString();
    $overdue = $live && $q->valid_until && $q->valid_until->toDateString() < $today;
    $fmt = fn ($n) => number_format((float) $n, 2);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';

    $canConvert = $live && current_employee_can_route('quotations.convert');
    $canCancel = $live && current_employee_can_route('quotations.cancel');
    $canReturn = $live && current_employee_can_route('quotation-returns.create');
    $canPrint = current_employee_can_route('quotations.print');
    $canEdit = current_employee_can_route('quotations.edit');
    $canProfit = current_employee_can_route('quotations.profit');

    $chip = [
        'draft' => ['مسودة', ''], 'sent' => ['ساري', ''], 'approved' => ['ساري', ''],
        'expired' => ['منتهي', ' dv-chip--err'], 'converted' => ['محوَّل لفاتورة', ' dv-chip--ok'], 'canceled' => ['ملغى', ' dv-chip--err'],
    ][$q->status] ?? [$q->status, ''];
    if (in_array($q->status, ['sent', 'approved'], true) && ($relCnt = $q->lines->whereNotNull('released_at')->count()) > 0) {
        $chip = $relCnt >= $q->lines->count() ? ['مرتجع', ' dv-chip--err'] : ['مرتجع جزئيًا', ''];
    }
    $taxLabels = ['none' => 'بدون ضريبة', 'exclusive' => 'ضريبة 15% غير شاملة', 'inclusive' => 'ضريبة 15% شاملة'];
    $taxShort = ['none' => 'بدون', 'exclusive' => 'غير شاملة', 'inclusive' => 'شاملة'];
    $itemSt = [
        'held' => ['محجوزة للعميل', 'reserved'], 'released' => ['محرَّرة (سند)', 'in_stock'],
        'sold' => ['بيعت بالفاتورة', 'sold'], 'inv' => ['في الفاتورة المحوَّلة', 'in_stock'],
    ];
    $lineState = function ($line) use ($converted) {
        if ($line->released_at) {
            return 'released';
        }
        if ($converted) {
            return $line->jewelryItem?->status === 'sold' ? 'sold' : 'inv';
        }

        return 'held';
    };

    $lines = $q->lines;
    $totalWeight = $lines->sum(fn ($l) => (float) ($l->jewelryItem->weight_g ?? 0));
    $retCount = $q->returns->count();
    $linkedCount = $retCount + ($invoice ? 1 : 0);
    $holdCount = $movements->count();
    $cmCount = $comments->count();
    $atCount = $attachments->count();
    $me = current_employee();
    $actionLabels = ActivityLog::ACTION_LABELS + ['commented' => 'تعليق', 'attached' => 'إرفاق ملف', 'detached' => 'حذف مرفق', 'posted' => 'ترحيل', 'canceled' => 'إلغاء'];
    $mvLabel = ['reserved' => 'حجز للسند', 'released' => 'تحرير الحجز'];
@endphp

@push('head')
<style>
/* ملء ارتفاع الشاشة داخل غلاف V2 (الغلاف لا يحسب شريط المضيف 36px ولا شريط الحالة 20px). */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .dv-sheet .dv-bot{position:static}
[hidden]{display:none!important}
.gk-root .dv-cm{list-style:none;margin:0 0 6px;padding:0}.gk-root .dv-cm li{padding:3px 0;border-bottom:1px solid #e4e7ec}.gk-root .dv-cm p{margin:2px 0 0}.gk-root .dv-cmf{display:flex;gap:6px;align-items:flex-start;margin-top:4px}.gk-root .dv-cmf textarea{flex:1;font:inherit;font-size:12px;border:1px solid #c3c9d3;border-radius:2px;padding:3px 5px}
.gk-root .dv-nw{white-space:nowrap}.gk-root .dv-end{margin-inline-start:auto}.gk-root .dv-lnk{cursor:pointer}
.gk-root .dv-grid .dv-sd{display:inline-flex;align-items:center;gap:5px}.gk-root .dv-grid .dv-sd i{width:6px;height:6px;border-radius:50%;background:currentColor}
.gk-root .dv-grid .dv-sd.sold{color:#087a55}.gk-root .dv-grid .dv-sd.in_stock{color:#0b45c4}.gk-root .dv-grid .dv-sd.reserved{color:#b4540a}
.gk-root .dv-grid tr.dv-cn td{color:#8a8f99}.gk-root .dv-grid tr.dv-cn td.dv-key,.gk-root .dv-grid tr.dv-cn td .dv-lnk{text-decoration:line-through;color:#8a8f99}
.gk-root .dv-late{color:#b4540a;font-weight:600}
</style>
@include('v2.partials._doc-show-fix')
@endpush

@section('title', 'سند أمانة '.$q->quotation_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('quotations.index') }}" class="cmp-bar__page" id="crList">سندات الأمانة</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>سند أمانة</span> <span class="mono dv-no">{{ $q->quotation_no }}</span> <span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          @if ($prevQuotationId)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route('quotations.show', $prevQuotationId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextQuotationId)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route('quotations.show', $nextQuotationId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          @if ($canEdit)<a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route('quotations.edit', $q) }}" title="{{ $live ? 'تعديل السند (F3)' : 'تعديل بيانات السند (F3) — القطع مقفلة بعد التحويل/الإلغاء' }}">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>@endif
          @if ($canProfit)<button type="button" class="ui-btn ui-btn--soft dv-b" id="bProfit" title="ربح السند (Ctrl+Q)">الربح <kbd class="dv-k" dir="ltr">Ctrl+Q</kbd></button>@endif
          @if ($canPrint)<a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('quotations.print', $q) }}" target="_blank" title="طباعة السند (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>@endif
          @if ($canReturn)
            <div class="p2e-menu" id="moreW"><button type="button" class="ui-btn ui-btn--soft dv-b" id="bMore" aria-haspopup="menu" aria-expanded="false">المزيد <i data-ic="chev-down" data-s="12" data-w="2"></i></button>
              <div class="p2e-menu__list" id="moreM" role="menu" aria-label="المزيد" hidden>
                <button type="button" role="menuitem" data-m="return" data-href="{{ route('quotation-returns.create', ['quotation_id' => $q->id]) }}">مرتجع أمانة جديد</button>
              </div></div>
          @endif
          @if ($canCancel)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bDel" title="إلغاء السند وتحرير القطع (Del)">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>
          @endif
          @if ($canConvert)
            <button type="button" class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="convert" title="تحويل السند إلى فاتورة بيع (Ctrl+Enter)">تحويل لفاتورة بيع <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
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
    <div class="dv-ban dv-ban--err" role="alert"><span class="dv-ico dv-ico--w">!</span><span><b>تعذّرت العملية:</b> {{ session('error') ?? $errors->first() }}</span></div>
  @endif
  @if ($live)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>سند ساري:</b> القطع محجوزة للعميل (حالتها «محجوزة»)@if ($q->valid_until) حتى {{ $fmtDate($q->valid_until) }}@endif. لا قيد محاسبي؛ يُنشأ القيد عند ترحيل الفاتورة بعد التحويل.</span></div>
    @if ($overdue)
      <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>تجاوز تاريخ الصلاحية (تذكير فقط):</b> مضى تاريخ {{ $fmtDate($q->valid_until) }}، والسند ما زال ساريًا والقطع محجوزة — يقبل التحويل لفاتورة أو مرتجع أمانة متى رجع العميل.</span></div>
    @endif
  @elseif ($converted)
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>سند محوَّل:</b> حُوِّل إلى فاتورة بيع{{ $invoice ? ' '.$invoice->invoice_no : '' }}؛ لا يمكن إلغاؤه أو تحويله مجددًا.</span>@if ($invoice)<a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ route('sales-invoices.show', $invoice) }}">فتح الفاتورة</a>@endif</div>
  @elseif ($expired)
    <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>سند منتهي:</b> انتهت صلاحيته{{ $q->valid_until ? ' في '.$fmtDate($q->valid_until) : '' }} وحُرِّرت قطعه.</span></div>
  @else
    <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>سند ملغى:</b> أُلغي وحُرِّرت قطعه لتعود متاحة للبيع، بلا أثر محاسبي.</span></div>
  @endif

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات السند (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات المستند <span class="dv-infos" id="foldS" hidden>{{ $q->customer->name ?? '—' }} · {{ $fmtDate($q->created_at) }}@if ($q->valid_until) · صالح حتى {{ $fmtDate($q->valid_until) }}@endif</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات السند">
      <div class="dv-v"><span>العميل</span><b>
        @if ($q->customer)
          @if (current_employee_can_route('customers.show'))<a class="dv-lnk" href="{{ route('customers.show', $q->customer) }}">{{ $q->customer->name }}</a>@else{{ $q->customer->name }}@endif
          @if ($q->customer->number)<small class="mono dv-dim">{{ $q->customer->number }}</small>@endif
        @else — @endif
      </b></div>
      <div class="dv-v"><span>تاريخ السند</span><b class="mono">{{ $fmtDate($q->created_at) }}</b></div>
      <div class="dv-v"><span>صالح حتى</span><b class="mono{{ $overdue ? ' dv-late' : '' }}">{{ $fmtDate($q->valid_until) }}</b></div>
      <div class="dv-v"><span>وضع الضريبة</span><b>{{ $taxLabels[$q->tax_mode] ?? $q->tax_mode }}</b></div>
      <div class="dv-v"><span>سعر الذهب وقت الحجز (ر.س/جم)</span><b class="mono">{{ $q->gold_rate_sar !== null ? $fmt($q->gold_rate_sar) : '—' }}</b></div>
      <div class="dv-v"><span>أنشأه</span><b>{{ $q->createdBy->name ?? '—' }}</b></div>
      @if ($q->notes)
        <div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $q->notes }}</b></div>
      @endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="القطع">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th class="dv-pn">كود القطعة</th><th>القطعة</th><th style="width:70px">العيار</th><th class="n" style="width:90px">الوزن (جم)</th><th class="n" style="width:120px">السعر المتفق عليه</th><th style="width:170px">حالة القطعة</th></tr></thead>
        <tbody>
        @foreach ($lines as $line)
          @php $it = $line->jewelryItem; $stt = $itemSt[$lineState($line)]; @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" @if ($it) data-href="{{ route('items.show', $it) }}" @endif class="{{ $loop->first ? 'sel' : '' }}{{ $canceled ? ' dv-cn' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            <td class="dv-pn mono">@if ($it)<a class="dv-lnk" href="{{ route('items.show', $it) }}">{{ $it->item_code }}</a>@else —@endif</td>
            <td class="dv-nm">{{ $it?->name ?: ($it?->category?->name ?? '—') }} <span class="erp-sub">{{ $it?->category?->name }}</span></td>
            <td class="mono">{{ $it?->karat ?: '—' }}</td>
            <td class="n mono">{{ $it?->weight_g ? number_format((float) $it->weight_g, 3) : '—' }}</td>
            <td class="n mono dv-key">{{ $fmt($line->line_total) }}</td>
            <td><span class="dv-sd {{ $stt[1] }}"><i></i>{{ $stt[0] }}</span></td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $lines->count() }} سطر · الوزن {{ number_format($totalWeight, 3) }} جم</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">للقراءة فقط · Enter يفتح بطاقة القطعة</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل السند" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+1">المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></button>
        <button type="button" class="dv-dk" data-dk="moves" id="dk-moves" aria-expanded="false" title="Alt+2">حجز القطع <span class="dv-n">{{ $lines->count() }}</span></button>
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        <button type="button" class="dv-dk" data-dk="log" id="dk-log" aria-expanded="false" title="Alt+3">سجل المستند</button>
      </div>
      <div class="dv-dock__g dv-dock__g--l">
        <button type="button" class="dv-dk" data-dk="notes" id="dk-notes" aria-expanded="false" title="Alt+4">التعليقات والمرفقات <span class="dv-n">{{ $cmCount + $atCount }}</span></button>
        <button type="button" class="dv-dk" data-dk="acts" id="dk-acts" aria-expanded="false" title="Alt+5">سجل الأنشطة <span class="dv-n">{{ $activity->count() }}</span></button>
      </div>

      <section class="dv-gb dv-pop dv-pop--r" id="pop-linked" hidden aria-label="المستندات المرتبطة">
        <h3>المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></h3>
        @if ($linkedCount)
          <table class="dv-mt"><tbody>
            @if ($invoice)
              <tr><td><a class="dv-lnk mono" href="{{ route('sales-invoices.show', $invoice) }}">{{ $invoice->invoice_no }}</a></td><td class="dv-dim">فاتورة بيع (محوَّلة) · {{ ['draft' => 'مسودة', 'posted' => 'مُرحّلة', 'canceled' => 'ملغاة'][$invoice->status] ?? $invoice->status }}</td><td class="n mono">{{ $fmt($invoice->total) }}</td></tr>
            @endif
            @foreach ($q->returns as $r)
              <tr><td><a class="dv-lnk mono" href="{{ route('quotation-returns.show', $r) }}">{{ $r->return_no }}</a></td><td class="dv-dim">مرتجع أمانة · {{ ['draft' => 'مسودة', 'posted' => 'مرحَّل', 'canceled' => 'ملغى'][$r->status] ?? $r->status }} · <bdi class="mono">{{ $fmtDate($r->return_date) }}</bdi></td><td class="n mono">{{ $r->lines->count() }} قطعة</td></tr>
            @endforeach
          </tbody></table>
        @else
          <p class="dv-none">لا توجد مستندات مرتبطة بهذا السند.</p>
        @endif
      </section>

      <section class="dv-gb dv-sf dv-pop dv-pop--r" id="pop-moves" hidden aria-label="حجز القطع">
        <h3>حجز القطع <span class="dv-n">{{ $lines->count() }}</span></h3>
        <table class="dv-mt"><thead><tr><th>الحركة</th><th>القطعة</th><th>التاريخ</th></tr></thead><tbody>
          @forelse ($movements as $m)
            <tr><td>{{ $mvLabel[$m->movement_type] ?? $m->label() }}@if ($m->ref_no && $m->movement_type === 'released') <small class="mono dv-dim">{{ $m->ref_no }}</small>@endif</td><td>{{ $m->item->name ?? '—' }} <span class="erp-code">{{ $m->item->item_code ?? '' }}</span></td><td class="mono">{{ $fmtDt($m->moved_at) }}</td></tr>
          @empty
            <tr><td colspan="3" class="dv-dim">لا حركات حجز مسجّلة لهذا السند.</td></tr>
          @endforelse
        </tbody></table>
        <p class="dv-none" style="margin-top:4px">لا قيد محاسبي ولا خروج من المخزون: الحجز يغيّر حالة القطعة فقط.</p>
      </section>

      <section class="dv-gb dv-sf dv-pop dv-pop--m" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! $live ? ' class="is-now"' : '' !!}><span>أُصدر السند وحُجزت قطعه <small class="mono">{{ $q->quotation_no }}</small><small>بواسطة {{ $q->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($q->created_at) }}</time></li>
          @if ($converted)
            <li class="is-now"><span>حُوِّل إلى فاتورة بيع{{ $invoice ? ' '.$invoice->invoice_no : '' }}<small>بواسطة {{ $invoice?->createdBy?->name ?? '—' }}</small></span><time>{{ $fmtDt($invoice?->created_at) }}</time></li>
          @endif
          @if ($canceled)
            <li class="is-now"><span>أُلغي السند وحُرِّرت قطعه<small>بواسطة {{ $q->canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($q->canceled_at) }}</time></li>
          @endif
          @if ($expired)
            <li class="is-now"><span>انتهت صلاحية السند<small>{{ $q->valid_until ? 'صالح حتى '.$fmtDate($q->valid_until) : '' }}</small></span><time>{{ $fmtDate($q->valid_until) }}</time></li>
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
            <form method="POST" action="{{ route('quotations.comment', $q) }}" class="dv-cmf">
              @csrf
              <textarea name="body" id="cmText" rows="2" maxlength="2000" required placeholder="اكتب تعليقًا على السند…"></textarea>
              <button type="submit" class="ui-btn ui-btn--soft ui-btn--sm" id="cmAdd">إضافة تعليق</button>
            </form>
          </div>
          <div class="p56t-panels__side">
            <h4>المرفقات <span class="dv-n">{{ $atCount }}</span></h4>
            @if ($atCount)
              <ul class="dv-cm">
                @foreach ($attachments as $a)
                  <li><a class="dv-lnk" href="{{ route('quotations.attachment', [$q, $a]) }}">{{ $a->original_name }}</a> <small class="dv-dim mono">{{ number_format($a->size / 1024, 0) }} ك.ب · {{ $fmtDate($a->created_at) }} · {{ $a->employee->name ?? '—' }}</small>
                    @if (($me && $a->employee_id === $me->id) || ($me && $me->is_admin))
                      <form method="POST" action="{{ route('quotations.unattach', [$q, $a]) }}" class="dv-unat" style="display:inline" data-cfm="حذف المرفق «{{ $a->original_name }}»؟">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--plain ui-btn--sm">حذف</button></form>
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              <p class="dv-none">لا مرفقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('quotations.attach', $q) }}" enctype="multipart/form-data" id="flForm">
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

  <div class="dv-bot" id="bot" aria-label="الحجز والإجماليات">
    <div class="dv-bot__c" id="botc">
      <button type="button" class="dv-botT" id="bDet" title="طيّ / فتح التفاصيل (Alt+D)" aria-expanded="true"><span class="dv-tw" aria-hidden="true">▼</span><span id="bDetT">طيّ</span></button>
      <div class="dv-pay" data-fold><span class="dv-pay__t">الحجز</span><div class="dv-pay__s"><span>{{ $live ? 'القطع محجوزة للعميل بلا فاتورة ولا قيد حتى التحويل' : ($converted ? 'حُوِّل إلى فاتورة بيع — القيد يُنشأ عند ترحيلها' : 'حُرِّر الحجز وعادت القطع إلى المخزون') }}</span></div></div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>عدد القطع</span><b class="mono">{{ $lines->count() }}</b></div><div><span>المجموع الفرعي</span><b class="mono">{{ $fmt($q->subtotal) }}</b></div><div><span>الضريبة ({{ $taxShort[$q->tax_mode] ?? '' }})</span><b class="mono">{{ $fmt($q->tax) }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>الإجمالي</span><b class="mono">{{ $fmt($q->total) }} <small>ر.س</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords((float) $q->total) }}</p></div>
    </div>
  </div>
</div>

{{-- نماذج الإجراءات (تُرسَل بعد تأكيد GkUi.confirm) --}}
@if ($canConvert)
  <form id="fConvert" method="POST" action="{{ route('quotations.convert', $q) }}" hidden>@csrf<input type="hidden" name="tax_mode" value="{{ $q->tax_mode }}"></form>
@endif
@if ($canCancel)
  <form id="fCancel" method="POST" action="{{ route('quotations.cancel', $q) }}" hidden>@csrf @method('PATCH')</form>
@endif
@if ($canProfit)
  @include('v2.quotations._profit')
@endif
@endsection

@section('gk_keys')
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canProfit)<span><kbd dir="ltr">Ctrl+Q</kbd> ربح السند</span>@endif
  @if ($canConvert)<span><kbd dir="ltr">Ctrl+Enter</kbd> تحويل لفاتورة</span>@endif
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء السند</span>@endif
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين البنود</span>
  <span><kbd dir="ltr">Alt+1…5</kbd> اللوحات</span>
  <span><kbd dir="ltr">Alt+→</kbd> / <kbd dir="ltr">Alt+←</kbd> السابق والتالي</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var LIST = @json(route('quotations.index'));
  var COUNT = {{ $lines->count() }}, TOTAL = @json($fmt($q->total));
  var DK = ['linked', 'moves', 'log', 'notes', 'acts'];
  var sel = 0, dock = null, moreOpen = false, moreHl = 0;
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };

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
  function moreRun(b) { setMore(false); if (b && b.dataset.href) location.href = b.dataset.href; }
  /* ---- طيّ بيانات المستند / الشريط السفلي ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  /* ---- إجراءات تحتاج تأكيدًا ---- */
  function act(k) {
    var cfg = {
      convert: { f: '#fConvert', t: 'تحويل السند {{ $q->quotation_no }} إلى فاتورة بيع؟', ok: 'تحويل', tone: 'info', m: 'تُنشأ فاتورة بيع مسودة بقطع السند وأسعاره المتفق عليها، وتتحوّل حالة السند إلى «محوَّل».' },
      cancel: { f: '#fCancel', t: 'إلغاء السند {{ $q->quotation_no }}؟', ok: 'إلغاء السند', tone: 'danger', m: 'ستُحرَّر قطع السند وتعود متاحة للبيع، ولا يمكن التراجع. لا أثر محاسبي.' }
    }[k];
    var form = cfg && $(cfg.f); if (!form || dlgOpen()) return;
    GkUi.confirm(cfg.m + ' (' + COUNT + ' قطعة · ' + TOTAL + ' ر.س)', { ok: cfg.ok, title: cfg.t, tone: cfg.tone }).then(function (yes) {
      if (yes) { $$('button', form).forEach(function (b) { b.disabled = true; }); form.submit(); }
    });
  }
  /* تأكيد حذف المرفق */
  $$('form.dv-unat').forEach(function (f) { f.addEventListener('submit', function (e) { if (f.dataset.ok) return; e.preventDefault(); GkUi.confirm(f.dataset.cfm, { ok: 'حذف', tone: 'danger' }).then(function (y) { if (y) { f.dataset.ok = '1'; f.submit(); } }); }); });
  /* رفع الملف: اختيار ثم إرسال تلقائي */
  var fi = $('#flInput'); if (fi) { $('#flAdd').addEventListener('click', function () { fi.click(); }); fi.addEventListener('change', function () { if (fi.files.length) $('#flForm').submit(); }); }

  /* ---- المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'سند أمانة {{ $q->quotation_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, list); paintFav();
  });
  paintFav();

  /* ---- ربح السند (Ctrl+Q): من الخادم ---- */
  if (window.QtProfit && $('#bProfit')) {
    QtProfit.provider = function () { return fetch(@json(route('quotations.profit', $q)), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 'تعذّر تحميل ربح السند' + (r.status === 403 ? ' (لا تملك الصلاحية)' : ''); return r.json(); }); };
    $('#bProfit').addEventListener('click', function () { QtProfit.open(); });
  }

  /* ---- الصفوف ---- */
  var rows = $$('#grid tbody tr');
  function focusRow(x) { sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); if (rows[sel]) rows[sel].focus(); }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  rows.forEach(function (r, i) { r.addEventListener('click', function () { focusRow(i); }); r.addEventListener('dblclick', function () { openRow(r); }); });

  /* ---- النقر ---- */
  document.addEventListener('click', function (e) {
    var d = e.target.closest('[data-dk]'); if (d) { setDock(d.dataset.dk); return; }
    var m = e.target.closest('#moreM button'); if (m) { moreRun(m); return; }
    if (e.target.closest('#bMore')) { setMore(!moreOpen); dock && setDock(dock); return; }
    if (e.target.closest('#bMain[data-act=convert]')) { act('convert'); return; }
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
    if (e.altKey && (c === 'ArrowRight' || c === 'ArrowLeft')) { var a = $(c === 'ArrowRight' ? '#bPrev' : '#bNext'); if (a && a.href) { e.preventDefault(); location.href = a.href; } else { e.preventDefault(); GkUi.toast(c === 'ArrowRight' ? 'هذا أول سند في القائمة' : 'هذا آخر سند في القائمة'); } return; }
    var dm = /^Digit([1-5])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyI') { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.altKey && c === 'KeyD') { e.preventDefault(); setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (c === 'F3') { var ed = $('#bEdit'); if (ed) { e.preventDefault(); location.href = ed.href; } return; }
    if (e.ctrlKey && c === 'KeyP') { var pr = $('#bPrint'); if (pr) { e.preventDefault(); window.open(pr.href, '_blank'); } return; }
    if (e.ctrlKey && !e.shiftKey && k === 'Enter') { if ($('#bMain')) { e.preventDefault(); act('convert'); } return; }
    if (moreOpen) {
      var items = $$('#moreM button'), n = items.length;
      if (k === 'ArrowDown' || k === 'ArrowUp') { e.preventDefault(); moreHl = (moreHl + (k === 'ArrowDown' ? 1 : -1) + n) % n; hl(); return; }
      if (k === 'Enter') { e.preventDefault(); items[moreHl] && moreRun(items[moreHl]); return; }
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
  /* «تحويل لفاتورة» من القائمة (F9) يفتح الصفحة مع حوار التأكيد مباشرة */
  if (/[?&]convert=1/.test(location.search) && $('#bMain')) setTimeout(function () { act('convert'); }, 150);
});
</script>
@endpush
