{{-- مرتجع عرض سعر (V2): مبني من docs/design-proposals/price-quote-returns/show/A-2-show-frame.html.
     يُحفظ نشطًا مباشرة (لا مسودة ولا ترحيل) ولا قيد خاص به؛ أثره قيد تسوية على قيد العرض الأصلي. الإلغاء يعيد الوزن «لدى العميل». --}}
@extends('v2.layouts.gk')

@php
    use App\Models\ActivityLog;

    $quote = $return->priceQuote;
    $active = $return->status === 'active';
    $canceled = ! $active;
    $fmt = fn ($n) => number_format((float) $n, 2);
    $w3 = fn ($n) => number_format((float) $n, 3);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';
    $canEdit = $active && current_employee_can_route('price-quote-returns.edit');
    $canCancel = $active && current_employee_can_route('price-quote-returns.cancel');
    $canPrint = current_employee_can_route('price-quote-returns.print');
    $canJournal = false; // قرار المالك: لا ذكر للقيود المحاسبية في واجهة المرتجعات
    $canQuote = current_employee_can_route('price-quotes.show');
    $chip = $active ? ['نشط', ' dv-chip--ok'] : ['ملغى', ' dv-chip--err'];
    $cmCount = $comments->count();
    $atCount = $attachments->count();
    $me = current_employee();
    $actionLabels = ActivityLog::ACTION_LABELS + ['commented' => 'تعليق', 'attached' => 'إرفاق ملف', 'detached' => 'حذف مرفق'];
    $cancelNote = 'سيعود وزنه ('.number_format($amounts['weight'], 3).' جم) «لدى العميل» على العرض '.$quote->quote_no.'، ولا يمكن إعادة المرتجع. (قيمته '.number_format($amounts['total'], 2).' ر.س)';
    // ترتيب أسطر الأثر كالتصميم: الإيراد/الضريبة (مدين) ثم ذمم العروض (دائن).
    $effectRows = collect($effect)->sortBy(fn ($l) => $l['code'] === \App\Services\PriceQuoteAccountingService::RECEIVABLE_CODE ? 1 : 0)->values();
@endphp

@push('head')
<style>
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .dv-sheet .dv-bot{position:static}
[hidden]{display:none!important}
.gk-root .dv-cm{list-style:none;margin:0 0 6px;padding:0}.gk-root .dv-cm li{padding:3px 0;border-bottom:1px solid #e4e7ec}.gk-root .dv-cm p{margin:2px 0 0}.gk-root .dv-cmf{display:flex;gap:6px;align-items:flex-start;margin-top:4px}.gk-root .dv-cmf textarea{flex:1;font:inherit;font-size:12px;border:1px solid #c3c9d3;border-radius:2px;padding:3px 5px}
.gk-root .dv-nw{white-space:nowrap}.gk-root .dv-end{margin-inline-start:auto}.gk-root .dv-lnk{cursor:pointer}
.gk-root .dv-grid tr.dv-cn td{color:#8a8f99}.gk-root .dv-grid tr.dv-cn td.dv-key{text-decoration:line-through}
.gk-root .dv-pop h4{margin:4px 0;font-size:12.5px}
</style>
@include('v2.partials._doc-show-fix')
@endpush

@section('title', 'مرتجع عرض سعر '.$return->return_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('price-quote-returns.index') }}" class="cmp-bar__page" id="crList">مرتجعات عروض الأسعار</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>مرتجع عرض سعر</span> <span class="mono dv-no">{{ $return->return_no }}</span> <span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          @if ($prevReturnId)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route('price-quote-returns.show', $prevReturnId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextReturnId)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route('price-quote-returns.show', $nextReturnId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          @if ($canPrint)<a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('price-quote-returns.print', $return) }}" target="_blank" title="طباعة المرتجع (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>@endif
          @if ($canEdit)
            <a class="ui-btn ui-btn--soft dv-b" id="bModify" href="{{ route('price-quote-returns.edit', $return) }}" title="تعديل المرتجع (F2)">تعديل <kbd class="dv-k" dir="ltr">F2</kbd></a>
          @endif
          @if ($canCancel)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bDel" title="إلغاء المرتجع (Del)">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>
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
  <div id="nts" style="display:contents">
    @if (session('error') || $errors->any())
      <div class="dv-ban dv-ban--err" role="alert"><span class="dv-ico dv-ico--w">!</span><span><b>تعذّرت العملية:</b> {{ session('error') ?? $errors->first() }}</span></div>
    @endif
    @if ($active)
      <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>مرتجع نشط:</b> أُعيد وزنه من العرض الأصلي. يمكنك تعديله (إضافة/حذف سطر أو تغيير وزن) أو إلغاؤه ليعود وزنه «لدى العميل».</span></div>
    @else
      <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>مرتجع ملغى:</b> عاد وزنه لدى العميل على العرض <bdi class="mono">{{ $quote->quote_no }}</bdi>. لا يمكن إعادته.</span></div>
    @endif
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>عرض السعر الأصلي <bdi class="mono">{{ $quote->quote_no }}</bdi>.</b></span>@if ($canQuote)<a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ route('price-quotes.show', $quote) }}">فتح العرض</a>@endif</div>
  </div>

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات المرتجع (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات المستند <span class="dv-infos" id="foldS" hidden>{{ $quote->partyName() }} · {{ $fmtDate($return->return_date) }}</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات المرتجع">
      <div class="dv-v"><span>العميل</span><b>
        @if ($quote->customer)
          @if (current_employee_can_route('customers.show'))<a class="dv-lnk" href="{{ route('customers.show', $quote->customer) }}">{{ $quote->customer->name }}</a>@else{{ $quote->customer->name }}@endif @if ($quote->customer->number)<small class="mono">{{ $quote->customer->number }}</small>@endif
        @else
          {{ $quote->walk_in_name ?: 'عميل نقدي' }} <span class="dv-chip dv-chip--warnx">عميل نقدي</span>
        @endif
      </b></div>
      <div class="dv-v"><span>عرض السعر</span><b>@if ($canQuote)<a class="dv-lnk mono" href="{{ route('price-quotes.show', $quote) }}">{{ $quote->quote_no }}</a>@else<span class="mono">{{ $quote->quote_no }}</span>@endif <small class="mono">{{ $fmtDate($quote->quote_date) }}</small></b></div>
      <div class="dv-v"><span>تاريخ المرتجع</span><b class="mono">{{ $fmtDate($return->return_date) }}</b></div>
      <div class="dv-v"><span>أنشأه</span><b>{{ $return->createdBy->name ?? '—' }}</b></div>
      @if ($canceled)
        <div class="dv-v"><span>ألغاه</span><b>{{ $return->canceledBy->name ?? '—' }}</b></div>
        <div class="dv-v"><span>تاريخ الإلغاء</span><b class="mono">{{ $fmtDt($return->canceled_at) }}</b></div>
      @endif
      @if ($return->notes)
        <div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $return->notes }}</b></div>
      @endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="البنود">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th>التصنيف / البيان</th><th class="n" style="width:110px">وزن سطر العرض</th><th class="n" style="width:110px">الوزن المرتجع</th><th class="n" style="width:110px">قيمة المرتجع</th><th class="n" style="width:110px">منها ضريبة</th></tr></thead>
        <tbody>
        @foreach ($return->lines as $line)
          @php
            $ql = $line->quoteLine;
            $calc = \App\Support\SalesLineTaxCalculator::calculate($ql->priceForWeight((float) $line->weight_g), 0.0, 'new', $ql->tax_mode);
          @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" class="{{ $loop->first ? 'sel' : '' }}{{ $canceled ? ' dv-cn' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            <td class="dv-nm">{{ $ql->category?->name ?? '—' }} <span class="erp-sub">عيار {{ $ql->category?->karat ?: '—' }}@if (filled($ql->description)) · {{ $ql->description }}@endif</span></td>
            <td class="n mono">{{ $w3($ql->weight_g) }}</td>
            <td class="n mono"><b>{{ $w3($line->weight_g) }}</b></td>
            <td class="n mono dv-key">{{ $fmt($calc['total']) }}</td>
            <td class="n mono">{{ $calc['tax'] > 0 ? $fmt($calc['tax']) : 'بدون' }}</td>
          </tr>
        @endforeach
        <tr class="tf"><td colspan="3">الإجمالي</td><td class="n mono">{{ $w3($amounts['weight']) }}</td><td class="n mono">{{ $fmt($amounts['total']) }}</td><td class="n mono">{{ $fmt($amounts['tax']) }}</td></tr>
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $return->lines->count() }} سطر · الوزن {{ $w3($amounts['weight']) }} جم</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">للقراءة فقط · القيمة بالتناسب من سعر سطر العرض</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل المرتجع" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+1">المستندات المرتبطة <span class="dv-n">1</span></button>
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        @if ($canJournal)<button type="button" class="dv-dk" data-dk="entry" id="dk-entry" aria-expanded="false" title="Alt+2">أثره على القيد</button>@endif
        <button type="button" class="dv-dk" data-dk="log" id="dk-log" aria-expanded="false" title="Alt+3">سجل المستند</button>
      </div>
      <div class="dv-dock__g dv-dock__g--l">
        <button type="button" class="dv-dk" data-dk="notes" id="dk-notes" aria-expanded="false" title="Alt+4">التعليقات والمرفقات <span class="dv-n">{{ $cmCount + $atCount }}</span></button>
        <button type="button" class="dv-dk" data-dk="acts" id="dk-acts" aria-expanded="false" title="Alt+5">سجل الأنشطة <span class="dv-n">{{ $activity->count() }}</span></button>
      </div>

      <section class="dv-gb dv-pop dv-pop--r" id="pop-linked" hidden aria-label="المستندات المرتبطة">
        <h3>المستندات المرتبطة <span class="dv-n">1</span></h3>
        <table class="dv-mt"><tbody>
          <tr><td>@if ($canQuote)<a class="dv-lnk mono" href="{{ route('price-quotes.show', $quote) }}">{{ $quote->quote_no }}</a>@else<span class="mono">{{ $quote->quote_no }}</span>@endif</td><td class="dv-dim">عرض سعر · العرض الأصلي · <bdi class="mono">{{ $fmtDate($quote->quote_date) }}</bdi></td><td class="n mono">{{ $fmt($quote->total) }}</td></tr>
        </tbody></table>
      </section>

      @if ($canJournal)
      <section class="dv-gb dv-pop dv-pop--m dv-pop--wide" id="pop-entry" hidden aria-label="أثره على القيد">
        <h3>أثره على قيد العرض @if ($canceled)<span class="dv-dim dv-end">مرتجع ملغى — عُكس هذا الأثر</span>@endif</h3>
        <table class="dv-mt"><thead><tr><th>الحساب</th><th class="n">مدين</th><th class="n">دائن</th></tr></thead><tbody>
          @foreach ($effectRows as $l)
            <tr><td>{{ $l['code'] }} — {{ $l['name'] }}</td><td class="n mono">{{ $l['debit'] > 0 ? $fmt($l['debit']) : '—' }}</td><td class="n mono">{{ $l['credit'] > 0 ? $fmt($l['credit']) : '—' }}</td></tr>
          @endforeach
          <tr class="tf"><td>مجموع القيد</td><td class="n mono">{{ $fmt(collect($effect)->sum('debit')) }}</td><td class="n mono">{{ $fmt(collect($effect)->sum('credit')) }}</td></tr>
        </tbody></table>
        <p class="dv-note">للمرتجع نفسه لا قيد خاص: الأثر هو قيد تسوية على قيد العرض الأصلي @if ($quoteEntry)(@if ($canJournal)<a class="dv-lnk mono" href="{{ route('accounting.journal-entries.show', $quoteEntry) }}">{{ $quoteEntry->entry_no }}</a>@endif · {{ $fmtDate($quoteEntry->entry_date) }})@endif. قيود التسوية تظهر في صفحة العرض.</p>
      </section>
      @endif

      <section class="dv-gb dv-sf dv-pop dv-pop--m" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! $active ? ' class="is-now"' : '' !!}><span>أُنشئ المرتجع وحُدِّث قيد العرض <small class="mono">{{ $return->return_no }}</small><small>بواسطة {{ $return->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($return->created_at) }}</time></li>
          @if ($canceled)
            <li class="is-now"><span>أُلغي المرتجع وعاد وزنه لدى العميل<small>بواسطة {{ $return->canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($return->canceled_at) }}</time></li>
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
            <form method="POST" action="{{ route('price-quote-returns.comment', $return) }}" class="dv-cmf">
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
                  <li><a class="dv-lnk" href="{{ route('price-quote-returns.attachment', [$return, $a]) }}">{{ $a->original_name }}</a> <small class="dv-dim mono">{{ number_format($a->size / 1024, 0) }} ك.ب · {{ $fmtDate($a->created_at) }} · {{ $a->employee->name ?? '—' }}</small>
                    @if (($me && $a->employee_id === $me->id) || ($me && $me->is_admin))
                      <form method="POST" action="{{ route('price-quote-returns.unattach', [$return, $a]) }}" class="dv-unat" style="display:inline" data-cfm="حذف المرفق «{{ $a->original_name }}»؟">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--plain ui-btn--sm">حذف</button></form>
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              <p class="dv-none">لا مرفقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('price-quote-returns.attach', $return) }}" enctype="multipart/form-data" id="flForm">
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
      <div class="dv-pay" data-fold><span class="dv-pay__t">الأثر</span><div class="dv-pay__s"><span>@if ($active)عاد <b class="mono">{{ $w3($amounts['weight']) }}</b> جم من العرض بقيمة <b class="mono">{{ $fmt($amounts['total']) }}</b> ر.س@else أُلغي المرتجع: عاد <b class="mono">{{ $w3($amounts['weight']) }}</b> جم «لدى العميل»@endif</span></div></div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>الوزن (جم)</span><b class="mono">{{ $w3($amounts['weight']) }}</b></div><div><span>المجموع الفرعي</span><b class="mono">{{ $fmt($amounts['subtotal']) }}</b></div><div><span>الضريبة</span><b class="mono">{{ $fmt($amounts['tax']) }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>قيمة المرتجع</span><b class="mono">{{ $fmt($amounts['total']) }} <small>ر.س</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords((float) $amounts['total']) }}</p></div>
    </div>
  </div>
</div>

@if ($canCancel)<form id="fCancel" method="POST" action="{{ route('price-quote-returns.cancel', $return) }}" hidden>@csrf @method('PATCH')</form>@endif
@endsection

@section('gk_keys')
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
  @if ($canEdit)<span><kbd dir="ltr">F2</kbd> تعديل</span>@endif
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المرتجع</span>@endif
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
  var LIST = @json(route('price-quote-returns.index'));
  var DK = ['linked', 'entry', 'log', 'notes', 'acts'];
  var sel = 0, dock = null;
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };

  function setDock(k) {
    if (k && !$('#pop-' + k)) return;
    dock = dock === k ? null : k;
    $$('.dv-dk').forEach(function (b) { var on = b.dataset.dk === dock; b.classList.toggle('is-on', on); b.setAttribute('aria-expanded', on ? 'true' : 'false'); });
    $$('.dv-pop').forEach(function (p) { p.hidden = p.id !== 'pop-' + dock; });
  }
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  function doCancel() {
    var f = $('#fCancel'); if (!f || dlgOpen()) return;
    GkUi.confirm(@json($cancelNote), { ok: 'إلغاء المرتجع', title: 'إلغاء المرتجع {{ $return->return_no }}؟', tone: 'danger' }).then(function (yes) {
      if (yes) { $$('button', f).forEach(function (b) { b.disabled = true; }); f.submit(); }
    });
  }
  $$('form.dv-unat').forEach(function (f) { f.addEventListener('submit', function (e) { if (f.dataset.ok) return; e.preventDefault(); GkUi.confirm(f.dataset.cfm, { ok: 'حذف', tone: 'danger' }).then(function (y) { if (y) { f.dataset.ok = '1'; f.submit(); } }); }); });
  var fi = $('#flInput'); if (fi) { $('#flAdd').addEventListener('click', function () { fi.click(); }); fi.addEventListener('change', function () { if (fi.files.length) $('#flForm').submit(); }); }

  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'مرتجع عرض سعر {{ $return->return_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, list); paintFav();
  });
  paintFav();

  var rows = $$('#grid tbody tr[data-i]');
  function focusRow(x) { sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); if (rows[sel]) rows[sel].focus(); }
  rows.forEach(function (r, i) { r.addEventListener('click', function () { focusRow(i); }); });

  document.addEventListener('click', function (e) {
    var d = e.target.closest('[data-dk]'); if (d) { setDock(d.dataset.dk); return; }
    if (e.target.closest('#bDel')) { doCancel(); return; }
    if (e.target.closest('#foldB')) { setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.target.closest('#bDet')) { setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (!e.target.closest('.dv-pop') && dock) setDock(dock);
  });

  document.addEventListener('keydown', function (e) {
    if (dlgOpen()) return;
    var k = e.key, c = e.code, ta = document.activeElement && /^(TEXTAREA|INPUT|SELECT)$/.test(document.activeElement.tagName);
    if (ta && k !== 'Escape' && !(e.altKey || (e.ctrlKey && e.shiftKey))) return;
    if (e.altKey && (c === 'ArrowRight' || c === 'ArrowLeft')) { var a = $(c === 'ArrowRight' ? '#bPrev' : '#bNext'); if (a && a.href) { e.preventDefault(); location.href = a.href; } else { e.preventDefault(); GkUi.toast(c === 'ArrowRight' ? 'هذا أول مرتجع في القائمة' : 'هذا آخر مرتجع في القائمة'); } return; }
    var dm = /^Digit([1-5])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyI') { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.altKey && c === 'KeyD') { e.preventDefault(); setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (c === 'F2') { var md = $('#bModify'); if (md) { e.preventDefault(); location.href = md.href; } return; }
    if (e.ctrlKey && c === 'KeyP') { var pr = $('#bPrint'); if (pr) { e.preventDefault(); window.open(pr.href, '_blank'); } return; }
    if (k === 'Escape') { e.preventDefault(); if (dock) { setDock(dock); focusRow(sel); return; } location.href = LIST; return; }
    var ae = document.activeElement || document.body, onRow = ae.matches && ae.matches('#grid tbody tr[data-i]'), inBody = ae === document.body;
    if (k === 'Delete' && !e.ctrlKey && (onRow || inBody) && $('#bDel')) { e.preventDefault(); doCancel(); return; }
    if ((onRow || inBody) && !e.altKey && !e.ctrlKey) {
      if (k === 'ArrowDown') { e.preventDefault(); focusRow(sel + 1); }
      else if (k === 'ArrowUp') { e.preventDefault(); focusRow(sel - 1); }
      else if (k === 'Home') { e.preventDefault(); focusRow(0); }
      else if (k === 'End') { e.preventDefault(); focusRow(1e3); }
    }
  });
  var hk = (location.hash || '').slice(1);
  if (DK.indexOf(hk) > -1) setDock(hk); else focusRow(0);
});
</script>
@endpush
