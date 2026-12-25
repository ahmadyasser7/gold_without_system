@extends('v2.layouts.gk')
{{-- V2 · عرض القيد. المتغيرات: $journalEntry (مع lines.account وعلاقاته) --}}
@php
    $je = $journalEntry;
    $rp = 'accounting.journal-entries.';
    $can = fn ($a) => current_employee_can_route($rp.$a);
    $fmt = fn ($n) => number_format((float) $n, 2);
    $td = (float) $je->lines->sum('debit'); $tc = (float) $je->lines->sum('credit'); $diff = $td - $tc; $unbal = abs($diff) > 0.01;
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    [$sl, $st] = $je->is_imbalance_exception ? ['استثناء معتمد', 'alert'] : ($stl[$je->status] ?? [$je->status, 'neutral']);
    $manualDraft = $je->isManualEntry() && $je->status === 'draft' && ! $je->reversal_of_entry_id;
    $canEdit = $can('edit') && $manualDraft;
    $canPost = $can('post') && $je->status === 'draft' && ! $unbal;
    $canCancel = $can('cancel') && $je->status === 'draft';
    $canReverse = $can('reverse') && $je->isManualEntry() && $je->status === 'posted' && ! $je->reversal_of_entry_id && ! $je->reversedBy;
    $canPrint = $can('print');
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';
    $chipCls = ['wait' => '', 'done' => ' dv-chip--ok', 'alert' => ' dv-chip--err'][$st] ?? '';
    $isAuto = ! $je->isManualEntry();
    // المستند المصدر: (نموذج، مسار العرض، أعمدة الرقم المحتملة)
    $srcMap = [
        'receipt_voucher' => [\App\Models\ReceiptVoucher::class, 'accounting.receipt-vouchers.show'], 'payment_voucher' => [\App\Models\PaymentVoucher::class, 'accounting.payment-vouchers.show'],
        'sales_invoice' => [\App\Models\SalesInvoice::class, 'sales-invoices.show'], 'sales_return' => [\App\Models\SalesReturn::class, 'sales-returns.show'],
        'purchase_invoice' => [\App\Models\PurchaseInvoice::class, 'purchase-invoices.show'], 'purchase_return' => [\App\Models\PurchaseReturn::class, 'purchase-returns.show'],
        'gold_scrap' => [\App\Models\GoldScrap::class, 'gold-scraps.show'], 'asset' => [\App\Models\Asset::class, 'assets.show'], 'payroll_run' => [\App\Models\PayrollRun::class, 'payroll-runs.show'],
        'customer_payout' => [\App\Models\CustomerPayout::class, 'customer-payouts.show'], 'price_quote' => [\App\Models\PriceQuote::class, 'price-quotes.show'],
        'offer_voucher' => [\App\Models\OfferVoucher::class, 'offer-vouchers.show'], 'offer_return' => [\App\Models\OfferReturn::class, 'offer-returns.show'],
        'exhibition_sale' => [\App\Models\ExhibitionSale::class, 'exhibition-sales.show'], 'exhibition_return' => [\App\Models\ExhibitionReturn::class, 'exhibition-returns.show'],
    ];
    $srcDoc = null; $srcUrl = null; $srcNo = null;
    if ($isAuto && $je->source_id && isset($srcMap[$je->source_type]) && class_exists($srcMap[$je->source_type][0])) {
        $srcDoc = $srcMap[$je->source_type][0]::query()->find($je->source_id);
        if ($srcDoc) {
            foreach (['voucher_no', 'invoice_no', 'return_no', 'quote_no', 'payout_no', 'scrap_no', 'asset_no', 'run_no', 'doc_no', 'code', 'number'] as $col) { if (filled($srcDoc->$col ?? null)) { $srcNo = $srcDoc->$col; break; } }
            $srcNo = $srcNo ?: '#'.$srcDoc->getKey();
            $srcUrl = current_employee_can_route($srcMap[$je->source_type][1]) ? route($srcMap[$je->source_type][1], $srcDoc) : null;
        }
    }
@endphp

@push('head')
<style>
/* ملء ارتفاع الشاشة داخل غلاف V2 (نفس عرض فاتورة البيع) */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .dv-body:has(>.dv-dock)>.dv-lines{min-height:56px}
.gk-root .dv-sheet>.dv-bot{position:static}
html .gk-root .pv2 .cmp-shell__main:has(>.dv-sheet){padding-bottom:0!important}
html.v2-framed .gk-root.cmp-framed .pv2 .cmp-shell{height:auto!important;flex:1 1 auto}
[hidden]{display:none!important}
.gk-root .dv-nw{white-space:nowrap}.gk-root .dv-end{margin-inline-start:auto}.gk-root .dv-lnk{cursor:pointer}
.gk-root .dv-grid td.ac a{color:inherit}
.gk-root .je-grand small{font-size:12px}
/* نافذة سبب الإلغاء */
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}
.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,460px);box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}
.gk-root .vd .b{padding:12px 16px}.gk-root .vd .b textarea{width:100%;box-sizing:border-box;height:70px;border:1px solid #c9d2e0;border-radius:3px;padding:6px 8px;font:inherit;font-size:13px}
.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
</style>
@endpush

@section('title', 'قيد '.$je->entry_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($rp.'index') }}" class="cmp-bar__page" id="crList">القيود اليومية</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>قيد يومية</span> <span class="mono dv-no">{{ $je->entry_no }}</span> <span class="dv-chip{{ $chipCls }}">{{ $sl }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if ($prevEntryId ?? null)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route($rp.'show', $prevEntryId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextEntryId ?? null)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route($rp.'show', $nextEntryId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          @if ($canPrint)<a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route($rp.'print', $je) }}" target="_blank" title="طباعة القيد (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>@endif
          <a class="ui-btn ui-btn--soft dv-b" id="bBack" href="{{ route($rp.'index') }}" title="القائمة (Esc)">القائمة <kbd class="dv-k" dir="ltr">Esc</kbd></a>
          @if ($srcUrl)<a class="ui-btn ui-btn--soft dv-b" id="bSrc" href="{{ $srcUrl }}">فتح المستند المصدر</a>@endif
          @if ($canReverse)<button type="button" class="ui-btn ui-btn--soft dv-b" id="bRev">عكس القيد</button>@endif
          @if ($canCancel)<button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bCancel" title="إلغاء المسودة (Del)">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canEdit)<a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route($rp.'edit', $je) }}" title="تعديل المسودة (F3)">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>@endif
          @if ($canPost)<button type="button" class="ui-btn ui-btn--primary dv-b" id="bPost" title="ترحيل القيد (F9)">ترحيل القيد <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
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
  @if ($je->status === 'canceled')
    <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>قيد ملغى:</b> أُلغيت هذه المسودة ولا تؤثر في الأرصدة. {{ $je->cancellation_reason }} — ألغاها {{ $je->canceledBy?->name ?: 'مستخدم النظام' }}@if ($je->canceled_at) · {{ $je->canceled_at->format('Y/m/d H:i') }}@endif</span></div>
  @elseif ($je->status === 'draft')
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>مسودة:</b> لم تُرحَّل بعد ولا تؤثر في الأرصدة.</span></div>
  @elseif ($isAuto)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>قيد آلي:</b> من «{{ $je->sourceLabel() }}» — للقراءة فقط. يُصحَّح بتعديل المستند المصدر أو بعكس أثره منه.</span>@if ($srcUrl)<a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ $srcUrl }}">فتح المستند المصدر</a>@endif</div>
  @else
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>قيد مرحَّل:</b> لا يُعدَّل؛ للتصحيح استخدم «عكس القيد».</span></div>
  @endif
  @if ($je->status === 'draft' && $unbal)
    <div class="dv-ban dv-ban--err" role="alert"><span class="dv-ico dv-ico--w">!</span><span><b>المسودة غير متوازنة.</b> الفرق الحالي {{ $fmt($diff) }}. لا يمكن ترحيلها؛ عدّل الأسطر حتى يتساوى المدين والدائن.</span></div>
  @elseif ($je->is_imbalance_exception)
    <div class="dv-ban dv-ban--warn" role="alert"><span class="dv-ico dv-ico--w">!</span><span><b>استثناء عدم توازن معتمد.</b> {{ $je->imbalance_exception_reason }} — الفرق: {{ $fmt($je->imbalance_exception_difference) }} — اعتمده {{ $je->imbalanceExceptionApprovedBy?->name ?: '—' }}</span></div>
  @endif

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات القيد (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات القيد <span class="dv-infos" id="foldS" hidden>{{ $je->entry_date->format('Y/m/d') }} · {{ $je->sourceLabel() }} · {{ $sl }}</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات القيد">
      <div class="dv-v"><span>التاريخ</span><b class="mono">{{ $je->entry_date->format('Y/m/d') }}</b></div>
      <div class="dv-v"><span>المصدر</span><b>{{ $je->sourceLabel() }}</b></div>
      <div class="dv-v"><span>المستند المصدر</span><b>
        @if ($srcNo)
          @if ($srcUrl)<a class="dv-lnk mono" href="{{ $srcUrl }}">{{ $srcNo }}</a>@else<span class="mono">{{ $srcNo }}</span>@endif
        @else — @endif
      </b></div>
      <div class="dv-v"><span>الحالة</span><b>{{ $sl }}@if ($je->status === 'posted' || $je->status === 'draft') · {{ $unbal ? 'غير متوازن' : 'متوازن' }}@endif</b></div>
      <div class="dv-v"><span>الفترة المحاسبية</span><b>{{ $je->period->name ?? '—' }}</b></div>
      <div class="dv-v"><span>أنشأه</span><b>{{ $je->createdBy->name ?? '—' }}</b></div>
      <div class="dv-v"><span>{{ $je->status === 'posted' ? 'رحّله' : 'الترحيل' }}</span><b>@if ($je->status === 'posted'){{ $je->postedBy->name ?? '—' }} · <span class="mono">{{ $fmtDt($je->posted_at) }}</span>@else — @endif</b></div>
      @if ($je->reversalOf)<div class="dv-v"><span>عكس للقيد</span><b><a class="dv-lnk mono" href="{{ route($rp.'show', $je->reversalOf) }}">{{ $je->reversalOf->entry_no }}</a></b></div>@endif
      @if ($je->reversedBy)<div class="dv-v"><span>مُعكوس بالقيد</span><b><a class="dv-lnk mono" href="{{ route($rp.'show', $je->reversedBy) }}">{{ $je->reversedBy->entry_no }}</a></b></div>@endif
      @if ($je->description)<div class="dv-v dv-c2"><span>البيان</span><b class="dv-notes">{{ $je->description }}</b></div>@endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="أسطر القيد">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th style="width:34%">الحساب</th><th>بيان السطر</th><th class="n" style="width:130px">مدين (ر.س)</th><th class="n" style="width:130px">دائن (ر.س)</th></tr></thead>
        <tbody>
          @foreach ($je->lines as $l)
            <tr tabindex="0" class="{{ $loop->first ? 'sel' : '' }}{{ $je->status === 'canceled' ? ' dv-cn' : '' }}">
              <td class="dv-ix mono">{{ $loop->iteration }}</td>
              <td class="ac">@if (current_employee_can_route('accounting.reports.general-ledger'))<a class="dv-lnk" href="{{ route('accounting.reports.general-ledger', ['account_id' => [$l->account_id]]) }}" title="دفتر الأستاذ لهذا الحساب"><span class="mono">{{ $l->account->code }}</span> {{ $l->account->name_ar }}</a>@else<span class="mono">{{ $l->account->code }}</span> {{ $l->account->name_ar }}@endif</td>
              <td>{{ $l->description ?: '—' }}</td>
              <td class="n mono">{{ $l->debit > 0 ? $fmt($l->debit) : '—' }}</td>
              <td class="n mono">{{ $l->credit > 0 ? $fmt($l->credit) : '—' }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot><tr><td colspan="3">الإجمالي · الفرق {{ $fmt(abs($diff)) }}@if (! $unbal) <span style="color:#16856b">✓</span>@endif</td><td class="n mono">{{ $fmt($td) }}</td><td class="n mono">{{ $fmt($tc) }}</td></tr></tfoot>
      </table></div>
      <div class="dv-gfoot"><span>{{ $je->lines->count() }} أسطر</span><span class="dv-gfoot__sp"></span><span class="dv-faint">للقراءة فقط · اسم الحساب يفتح دفتر الأستاذ</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل القيد" id="dock">
      <div class="dv-dock__g dv-dock__g--l">
        <button type="button" class="dv-dk" data-dk="acts" id="dk-acts" aria-expanded="false" title="Alt+1">سجل القيد <span class="dv-n">{{ $activity->count() }}</span></button>
      </div>

      <section class="dv-gb dv-sf dv-pop dv-pop--l" id="pop-acts" hidden aria-label="سجل القيد">
        <h3>سجل القيد <span class="dv-n">{{ $activity->count() }}</span></h3>
        <ul class="erp-log">
          <li{!! $je->status === 'draft' ? ' class="is-now"' : '' !!}><span>أُنشئ القيد <small class="mono">{{ $je->entry_no }}</small><small>بواسطة {{ $je->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($je->created_at) }}</time></li>
          @if ($je->posted_at)
            <li class="is-now"><span>رُحِّل القيد<small>بواسطة {{ $je->postedBy->name ?? '—' }}</small></span><time>{{ $fmtDt($je->posted_at) }}</time></li>
          @endif
          @if ($je->status === 'canceled')
            <li class="is-now"><span>أُلغيت المسودة<small>بواسطة {{ $je->canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($je->canceled_at) }}</time></li>
          @endif
        </ul>
        @if ($activity->isNotEmpty())
          <table class="dv-mt"><thead><tr><th>متى</th><th>من</th><th>ماذا</th><th>التفاصيل</th></tr></thead><tbody>
            @foreach ($activity as $a)
              <tr><td class="mono dv-nw">{{ $fmtDt($a->created_at) }}</td><td>{{ $a->employee->name ?? '—' }}</td><td><b>{{ $a->actionLabel() }}</b></td><td class="dv-dim">{{ $a->description ?: '—' }}</td></tr>
            @endforeach
          </tbody></table>
        @endif
      </section>
    </aside>
  </div>

  <div class="dv-bot" id="bot" aria-label="إجماليات القيد">
    <div class="dv-bot__c" id="botc">
      <span class="dv-bot__sp"></span>
      <div class="dv-totals"><div><span>إجمالي المدين</span><b class="mono">{{ $fmt($td) }}</b></div><div><span>إجمالي الدائن</span><b class="mono">{{ $fmt($tc) }}</b></div><div><span>الفرق</span><b class="mono" @if ($unbal) style="color:#c4293a" @endif>{{ $fmt(abs($diff)) }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true"></span>
      <div class="dv-grand je-grand"><span>إجمالي القيد</span><b class="mono">{{ $fmt($td) }} <small>ر.س</small></b></div>
    </div>
  </div>
</div>

@if ($canCancel)
<div class="vd" id="dlgCancel" hidden>
  <form method="POST" action="{{ route($rp.'cancel', $je) }}">@csrf @method('PATCH')
    <h3>إلغاء مسودة القيد {{ $je->entry_no }}</h3>
    <div class="b"><p class="lst-dim" style="margin:0 0 6px">يتحوّل القيد إلى «ملغى» ولا يمكن تعديله أو ترحيله، ولا يُنشأ قيد عكسي.</p><label style="font-size:12.5px;display:block;margin-bottom:3px">سبب الإلغاء</label><textarea name="cancellation_reason" required minlength="5" maxlength="2000" id="cReason"></textarea></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">تأكيد الإلغاء</button><button class="ui-btn ui-btn--plain" type="button" id="cX">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
<form method="POST" id="fAct" action="#" hidden>@csrf @method('PATCH')</form>
@endsection

@section('gk_keys')
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endif
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الأسطر</span>
  <span><kbd dir="ltr">Alt+→</kbd> / <kbd dir="ltr">Alt+←</kbd> السابق والتالي</span>
  <span><kbd dir="ltr">Esc</kbd> القائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  @if ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  function confirmThen(msg, opts, fn) { if (window.GkUi && GkUi.confirm) GkUi.confirm(msg, opts).then(function (y) { if (y) fn(); }); else if (window.confirm(msg)) fn(); }
  function act(url, msg, ok) { confirmThen(msg, { ok: ok, title: msg, tone: 'info' }, function () { var f = $('#fAct'); f.action = url; f.submit(); }); }
  var dc = $('#dlgCancel');
  function openCancel() { if (dc) { dc.hidden = false; $('#cReason').focus(); } }
  var P = @json($canPost ? route($rp.'post', $je) : ''), R = @json($canReverse ? route($rp.'reverse', $je) : '');
  var on = function (id, fn) { var b = $(id); if (b) b.addEventListener('click', fn); };
  function doPost() { if (P) act(P, 'ترحيل القيد {{ $je->entry_no }}؟', 'ترحيل'); }
  function doRev() { if (R) act(R, 'إنشاء قيد عكسي لهذا القيد وترحيله فورًا؟ لا يمكن التراجع.', 'عكس القيد'); }
  on('#bPost', doPost); on('#bRev', doRev);
  on('#bCancel', openCancel); on('#cX', function () { dc.hidden = true; });

  /* ---- اللوحة السفلية (سجل القيد) ---- */
  var dock = null;
  function setDock(k) {
    if (k && !$('#pop-' + k)) return;
    dock = dock === k ? null : k;
    $$('.dv-dk').forEach(function (b) { var o = b.dataset.dk === dock; b.classList.toggle('is-on', o); b.setAttribute('aria-expanded', o ? 'true' : 'false'); });
    $$('.dv-pop').forEach(function (p) { p.hidden = p.id !== 'pop-' + dock; });
  }
  $$('.dv-dk').forEach(function (b) { b.addEventListener('click', function () { setDock(b.dataset.dk); }); });

  /* ---- طيّ بيانات القيد ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  var shut = false; try { shut = localStorage.getItem('giark.dvInfoShut') === '1'; } catch (e) {}
  setFold(shut);
  $('#foldB').addEventListener('click', function () { setFold(!$('#fold').classList.contains('is-shut')); });

  /* ---- المفضلة ---- */
  function favKey() { return 'v2.fav.' + (window.V2 ? V2.ws : ''); }
  function paintFav() { if (!window.V2) return; var o = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = o ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', o); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'قيد {{ $je->entry_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save(favKey(), list); paintFav();
  });
  paintFav();

  /* ---- الأسطر + الاختصارات ---- */
  var rows = $$('#grid tbody tr'), sel = 0;
  function focusRow(x) { sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); if (rows[sel]) rows[sel].focus(); }
  rows.forEach(function (r, i) { r.addEventListener('click', function () { focusRow(i); }); });
  function go(id) { var b = $(id); if (b && b.href) location.href = b.href; }
  document.addEventListener('keydown', function (e) {
    var dlg = window.GkUi && GkUi.dialogOpen && GkUi.dialogOpen();
    if (e.key === 'Escape') { if (dc && !dc.hidden) { dc.hidden = true; return; } if (dlg) return; if (dock) { setDock(dock); return; } location.href = $('#bBack').href; return; }
    if (dlg || (dc && !dc.hidden)) return;
    if (e.key === 'F9' && P) { e.preventDefault(); doPost(); }
    else if (e.key === 'F3' && $('#bEdit')) { e.preventDefault(); go('#bEdit'); }
    else if (e.key === 'Delete' && dc) { e.preventDefault(); openCancel(); }
    else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p' && $('#bPrint')) { e.preventDefault(); window.open($('#bPrint').href, '_blank'); }
    else if (e.altKey && e.key === 'ArrowRight') { e.preventDefault(); go('#bPrev'); }
    else if (e.altKey && e.key === 'ArrowLeft') { e.preventDefault(); go('#bNext'); }
    else if (e.altKey && e.key === '1') { e.preventDefault(); setDock('acts'); }
    else if (e.altKey && (e.key === 'i' || e.key === 'I')) { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); }
    else if (e.key === 'ArrowDown' && rows.length && !/INPUT|TEXTAREA/.test((e.target || {}).tagName || '')) { e.preventDefault(); focusRow(sel + 1); }
    else if (e.key === 'ArrowUp' && rows.length && !/INPUT|TEXTAREA/.test((e.target || {}).tagName || '')) { e.preventDefault(); focusRow(sel - 1); }
  });
});
</script>
@endpush
