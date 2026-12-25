{{-- عرض سعر (V2): مبني من docs/design-proposals/price-quotes/show/A-2-show-frame.html.
     نفس بيانات وصلاحيات resources/views/price-quotes/show.blade.php (القديمة) + المتغيرات الإضافية من PriceQuoteController@show.
     الحالة (مفتوح/جزئي/مغلق) محسوبة من $progress؛ يُعدَّل بلا ترحيل: قيد العرض يُسجَّل عند الحفظ ويُحدَّث بقيد فرق. --}}
@extends('v2.layouts.gk')

@php
    use App\Models\ActivityLog;
    use App\Support\IdentityTypes;

    $totals = $progress['totals'];
    $st = $progress['status'];
    $open = $totals['remaining'] > \App\Models\PriceQuote::EPSILON;
    $fmt = fn ($n) => number_format((float) $n, 2);
    $w3 = fn ($n) => number_format((float) $n, 3);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';

    $canDelete = current_employee_can_route('price-quotes.destroy');
    $canEdit = current_employee_can_route('price-quotes.edit');
    // مسودة الفاتورة لا تحجب الإرجاع: يُحسب المتبقي للإرجاع على المباع المرحّل فقط.
    $canReturn = $totals['return_remaining'] > \App\Models\PriceQuote::EPSILON && current_employee_can_route('price-quote-returns.create');
    $canConvert = $open && current_employee_can_route('price-quotes.convert') && current_employee_can_route('sales-invoices.create');
    $canJournal = false; // قرار المالك: لا ذكر للقيود المحاسبية في واجهة عروض الأسعار (المنطق الخلفي كما هو)
    $canPrint = current_employee_can_route('price-quotes.print');
    $walkIn = ! $quote->customer_id;
    // «الترحيل» حالة فقط (مسودة ⇄ مُرحَّل): لا قيد ولا قيود على التعديل. يُخفى الزر إن لم يُنفَّذ الترحيل المخطط بعد.
    $postable = \Illuminate\Support\Facades\Schema::hasColumn('price_quotes', 'posted_at');
    $isPosted = $postable && $quote->posted_at !== null;
    $canPost = $postable && ! $isPosted && current_employee_can_route('price-quotes.post');

    $chip = ['open' => ['مفتوح', ''], 'partial' => ['جزئي', ''], 'closed' => ['مغلق', ' dv-chip--ok']][$st];
    $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $invStatus = ['draft' => 'مسودة', 'posted' => 'مرحّلة', 'canceled' => 'ملغاة'];
    $document = \App\Http\Controllers\PriceQuoteController::partyDocument($quote);
    $phone = $quote->customer?->phone ?? $quote->walk_in_phone;

    // قيمة ما بقي لدى العميل المسجَّلة بالقيد (المجموع الفرعي + الضريبة) — أرقام الحسابات من PriceQuoteAccountingService.
    $outSub = (float) $outstanding['subtotal'];
    $outTax = (float) $outstanding['tax'];
    $outTotal = round($outSub + $outTax, 2);
    $accName = fn ($code, $fallback) => $entryAccounts[$code] ?? $fallback;
    $entryValue = function ($entry) {
        $line = $entry->lines->first(fn ($l) => $l->account?->code === \App\Services\PriceQuoteAccountingService::RECEIVABLE_CODE) ?? $entry->lines->first();

        return $line ? round((float) $line->debit - (float) $line->credit, 2) : 0.0;
    };
    $entries->load('lines.account');

    $linkedCount = $invoices->count() + $salesReturns->count() + $quote->returns->count();
    $cmCount = $comments->count();
    $atCount = $attachments->count();
    $me = current_employee();
    $actionLabels = ActivityLog::ACTION_LABELS + ['commented' => 'تعليق', 'attached' => 'إرفاق ملف', 'detached' => 'حذف مرفق', 'posted' => 'ترحيل'];
    $showIdentityFields = $open && $walkIn && $canConvert && $cashThreshold !== null;
@endphp

@push('head')
<style>
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
/* شاشة قصيرة: جدول البنود كان يحتفظ بحدّ أدنى 170px فيُدفع شريط التفاصيل (المستندات المرتبطة…) خلف شريط الدفع والإجماليات. نخفض الحد الأدنى ليتقلص الجدول ويبقى الشريطان ظاهرين تحت دون تداخل. */
.gk-root .dv-body:has(>.dv-dock)>.dv-lines{min-height:56px}
.gk-root .dv-sheet>.dv-bot{position:static}
/* نافذة التعليقات والمرفقات: عمودان متساويان ببطاقتين مرتبتين، حقل التعليق بعرض كامل وزر الإضافة تحته، وحالات فارغة واضحة */
#pop-notes.dv-pop{width:min(760px,100%)}
#pop-notes .p56t-panels{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px;padding:10px;margin-top:0;align-items:stretch}
#pop-notes .p56t-panels__main,#pop-notes .p56t-panels__side{display:flex;flex-direction:column;gap:8px;padding:10px 12px;background:#f8fafc;border:1px solid #dbe2ec;border-radius:4px}
#pop-notes h4{margin:0 0 2px;padding-bottom:6px;border-bottom:1px solid #dbe2ec;font-size:13px;display:flex;align-items:center;gap:6px}
#pop-notes h4 .dv-n,#pop-notes>h3 .dv-n{margin-inline-start:0}
#pop-notes .dv-none{margin:0;padding:14px 0;text-align:center;color:#8a98b0;font-size:12.5px}
#pop-notes .dv-cm{max-height:150px;overflow:auto;margin:0}
#pop-notes .dv-cmf{flex-direction:column;align-items:stretch;gap:6px;margin-top:auto}
#pop-notes .dv-cmf textarea{width:100%;min-height:62px;resize:vertical;padding:6px 8px;border:1px solid #b9c0cb;border-radius:3px;background:#fff}
#pop-notes .dv-cmf textarea:focus{outline:2px solid var(--c-brand,#155eef);outline-offset:-1px}
#pop-notes .dv-cmf .ui-btn,#pop-notes #flForm .ui-btn{align-self:flex-start}
#pop-notes #flForm{margin-top:auto;display:flex}
@media(max-width:700px){#pop-notes .p56t-panels{grid-template-columns:minmax(0,1fr)}}
/* الشريط الفارغ تحت شريط الدفع = حشوة سفلية في main#main (cmp-shell__main): قاعدة الشاشات اللمسية (pointer:coarse) تضع padding-bottom:16vh!important (~81px). صفحة المستند لا تحتاجها فنصفّرها */
html .gk-root .pv2 .cmp-shell__main:has(>.dv-sheet){padding-bottom:0!important}
/* داخل نافذة (iframe): الغلاف يملأ ارتفاع الإطار بالـ flex (كحساب القوائم) — كان الارتفاع الثابت يترك شريطًا فارغًا ملوّنًا تحت شريط الدفع وشريط الحالة غير ملاصق للأسفل */
html.v2-framed .gk-root.cmp-framed .pv2 .cmp-shell{height:auto!important;flex:1 1 auto}
.gk-root .pv2 .dv-sheet .dv-bot{position:static}
[hidden]{display:none!important}
.gk-root .dv-cm{list-style:none;margin:0 0 6px;padding:0}.gk-root .dv-cm li{padding:3px 0;border-bottom:1px solid #e4e7ec}.gk-root .dv-cm p{margin:2px 0 0}.gk-root .dv-cmf{display:flex;gap:6px;align-items:flex-start;margin-top:4px}.gk-root .dv-cmf textarea{flex:1;font:inherit;font-size:12px;border:1px solid #c3c9d3;border-radius:2px;padding:3px 5px}
.gk-root .dv-nw{white-space:nowrap}.gk-root .dv-end{margin-inline-start:auto}.gk-root .dv-lnk{cursor:pointer}
.gk-root .dv-grid tr.dv-cn td{color:#8a8f99}
.gk-root .dv-pop h4{margin:4px 0;font-size:12.5px}
.gk-root .dv-dis{opacity:.45;pointer-events:none}
.gk-root .dv-grid input.wIn{width:100%;text-align:end;height:24px;min-height:0;padding:0 6px;border-radius:2px;font-size:12.5px;box-sizing:border-box}.gk-root .dv-grid td:has(>input.wIn){padding-top:2px;padding-bottom:2px}
.gk-root .dv-idn{display:grid;gap:2px}.gk-root .dv-idn select,.gk-root .dv-idn input{font:inherit;font-size:12px;border:1px solid #c3c9d3;border-radius:2px;padding:2px 5px;background:#fff;min-width:0}
</style>
@endpush

@section('title', 'عرض سعر '.$quote->quote_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('price-quotes.index') }}" class="cmp-bar__page" id="crList">عروض الأسعار</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>عرض سعر</span> <span class="mono dv-no">{{ $quote->quote_no }}</span> @if ($postable)<span class="dv-chip{{ $isPosted ? ' dv-chip--ok' : '' }}" title="{{ $isPosted ? 'رُحِّل '.$fmtDt($quote->posted_at) : 'لم يُرحَّل بعد' }}">{{ $isPosted ? 'مُرحَّل' : 'مسودة' }}</span>@else<span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          @if ($prevQuoteId)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route('price-quotes.show', $prevQuoteId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextQuoteId)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route('price-quotes.show', $nextQuoteId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          @if ($canPrint)<a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('price-quotes.print', $quote) }}" target="_blank" title="طباعة العرض (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>@endif
          @if ($canDelete)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng{{ $hasActiveInvoice ? ' dv-dis' : '' }}" id="bDel" title="{{ $hasActiveInvoice ? 'لا يمكن الحذف: العرض مرتبط بفاتورة بيع' : 'حذف العرض ومرتجعاته نهائيًا (Del)' }}"@if ($hasActiveInvoice) aria-disabled="true"@endif>حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>
          @endif
          @if ($canEdit)
            <a class="ui-btn ui-btn--soft dv-b" id="bModify" href="{{ route('price-quotes.edit', $quote) }}" title="تعديل العرض (F2)">تعديل <kbd class="dv-k" dir="ltr">F2</kbd></a>
          @endif
          @if ($canReturn)
            <a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route('price-quote-returns.create', ['price_quote_id' => $quote->id]) }}" title="مرتجع من هذا العرض (F3)">مرتجع <kbd class="dv-k" dir="ltr">F3</kbd></a>
          @endif
          @if ($canPost)
            <button type="button" class="ui-btn ui-btn--soft dv-b" id="bPost" title="ترحيل العرض — حالة فقط بلا قيد (F9)">ترحيل <kbd class="dv-k" dir="ltr">F9</kbd></button>
          @endif
          @if ($canConvert)
            <button type="button" class="ui-btn ui-btn--primary dv-b" id="bMain" title="إنشاء فاتورة بيع بالأوزان المُدخلة (Ctrl+Enter)">إنشاء فاتورة بيع (مسودة) <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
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
    @if ($st === 'open')
      <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>عرض مفتوح:</b> كامل الوزن ({{ $w3($totals['quoted']) }} جم) لدى العميل؛ لم يُبَع شيء منه.</span></div>
    @elseif ($st === 'partial')
      <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>عرض جزئي:</b> باقٍ لدى العميل {{ $w3($totals['remaining']) }} جم من {{ $w3($totals['quoted']) }} جم.@if ($totals['sold'] > 0) المباع {{ $w3($totals['sold']) }}.@endif @if ($totals['returned'] > 0) المُرتجع {{ $w3($totals['returned']) }}.@endif</span></div>
    @else
      <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>عرض مغلق:</b> لم يبقَ وزن لدى العميل (بيع أو مُرتجع بالكامل). يمكن طباعته وحذفه ما لم يرتبط بفاتورة قائمة.</span></div>
    @endif
    @if ($walkIn)
      <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>عميل نقدي:</b> @if ($cashThreshold !== null)إذا تجاوزت الفاتورة حد المعاملة النقدية ({{ number_format((float) $cashThreshold, 0) }} ر.س) فبيانات الهوية والجنسية مطلوبة عند التحويل.@else بيانات الهوية تُطلب عند التحويل إذا فُعِّل حد المعاملة النقدية في الإعدادات.@endif</span></div>
    @endif
  </div>

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات العرض (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات المستند <span class="dv-infos" id="foldS" hidden>{{ $quote->partyName() }} · {{ $fmtDate($quote->quote_date) }}</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات العرض">
      <div class="dv-v"><span>العميل</span><b>
        @if ($quote->customer)
          @if (current_employee_can_route('customers.show'))<a class="dv-lnk" href="{{ route('customers.show', $quote->customer) }}">{{ $quote->customer->name }}</a>@else{{ $quote->customer->name }}@endif @if ($quote->customer->number)<small class="mono">{{ $quote->customer->number }}</small>@endif
        @else
          {{ $quote->walk_in_name ?: 'عميل نقدي' }} <span class="dv-chip dv-chip--warnx">عميل نقدي</span>
        @endif
      </b></div>
      <div class="dv-v"><span>تاريخ العرض</span><b class="mono">{{ $fmtDate($quote->quote_date) }}</b></div>
      <div class="dv-v"><span>طريقة الدفع</span><b>{{ $methodLabels[$quote->payment_method] ?? '—' }}</b></div>
      @if ($phone)<div class="dv-v"><span>الجوال</span><b class="mono" dir="ltr">{{ $phone }}</b></div>@endif
      @if ($document)<div class="dv-v"><span>الوثيقة</span><b>{{ $document }}</b></div>@endif
      <div class="dv-v"><span>أنشأه</span><b>{{ $quote->createdBy->name ?? '—' }}</b></div>
      @if ($quote->walk_in_has_tax_number)
        <div class="dv-v"><span>الرقم الضريبي</span><b class="mono">{{ $quote->walk_in_tax_number }}</b></div>
        <div class="dv-v"><span>رقم السجل التجاري</span><b class="mono">{{ $quote->walk_in_commercial_register }}</b></div>
        <div class="dv-v dv-c2"><span>العنوان الوطني</span><b class="dv-notes">{{ $quote->walk_in_national_address }}</b></div>
      @endif
      @if ($showIdentityFields)
        <div class="dv-v dv-c2 dv-idn"><span>هوية العميل النقدي (تُطلب عند تجاوز حد المعاملة النقدية)</span>
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            <select form="fConvert" name="walk_in_identity_type" aria-label="نوع الهوية"><option value="">نوع الهوية</option>@foreach (IdentityTypes::labels() as $k => $l)<option value="{{ $k }}" @selected(old('walk_in_identity_type', $quote->walk_in_identity_type) === $k)>{{ $l }}</option>@endforeach</select>
            <input form="fConvert" type="text" name="walk_in_identity_number" value="{{ old('walk_in_identity_number', $quote->walk_in_identity_number) }}" placeholder="رقم الهوية" dir="ltr" aria-label="رقم الهوية">
            <select form="fConvert" name="walk_in_nationality_country_id" aria-label="الجنسية"><option value="">الجنسية</option>@foreach ($countries as $country)<option value="{{ $country->id }}" @selected((string) old('walk_in_nationality_country_id') === (string) $country->id)>{{ $country->country_name_ar }}</option>@endforeach</select>
          </div></div>
      @endif
      @if ($quote->notes)
        <div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $quote->notes }}</b></div>
      @endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="البنود">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th>التصنيف / البيان</th><th class="n" style="width:84px">سعر الجرام</th><th class="n" style="width:84px">المصنعية</th><th class="n" style="width:104px">السعر</th><th class="n" style="width:84px">الوزن</th><th class="n" style="width:92px">المباع</th><th class="n" style="width:84px">المرتجع</th><th class="n" style="width:92px">لدى العميل</th></tr></thead>
        <tbody>
        @foreach ($quote->lines as $line)
          @php $p = $progress['lines'][$line->id]; @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" class="{{ $loop->first ? 'sel' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            <td class="dv-nm">{{ $line->category?->name ?? '—' }} <span class="erp-sub">عيار {{ $line->category?->karat ?: '—' }}@if (filled($line->description)) · {{ $line->description }}@endif @if ((float) ($line->stones_weight_g ?? 0) > 0) · فصوص {{ $w3($line->stones_weight_g) }} جم@endif</span></td>
            <td class="n mono">{{ $fmt($line->gold_price_per_gram) }}</td>
            <td class="n mono">{{ $fmt($line->manufacturing_fee) }}</td>
            <td class="n mono dv-key">{{ $fmt($line->price) }}<div class="erp-sub">{{ $line->tax_mode === 'none' ? 'بدون ضريبة' : 'شامل الضريبة' }}</div></td>
            <td class="n mono">{{ $w3($p['quoted']) }}</td>
            <td class="n mono">{{ $w3($p['sold']) }}@if ($p['draft'] > 0)<div class="erp-sub">منه {{ $w3($p['draft']) }} بمسودة</div>@endif @if ($p['sales_returned'] > 0)<div class="erp-sub">منه {{ $w3($p['sales_returned']) }} رجع بمرتجع بيع</div>@endif</td>
            <td class="n mono">{{ $w3($p['returned']) }}</td>
            <td class="n mono"><b>{{ $w3($p['remaining']) }}</b></td>
          </tr>
        @endforeach
        <tr class="tf"><td colspan="4">الإجمالي (الضريبة {{ $fmt($quote->tax) }})</td><td class="n mono">{{ $fmt($quote->total) }}</td><td class="n mono">{{ $w3($totals['quoted']) }}</td><td class="n mono">{{ $w3($totals['sold']) }}</td><td class="n mono">{{ $w3($totals['returned']) }}</td><td class="n mono">{{ $w3($totals['remaining']) }}</td></tr>
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $quote->lines->count() }} سطر · إجمالي الوزن القائم {{ $w3($totals['quoted']) }} جم</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">{{ $canConvert ? '«إنشاء فاتورة بيع» يحوّل كامل الوزن المتبقي لدى العميل بالسعر المعروض' : 'للقراءة فقط' }}</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل العرض" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+1">المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></button>
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        @if ($canJournal)<button type="button" class="dv-dk" data-dk="entry" id="dk-entry" aria-expanded="false" title="Alt+2">القيد المحاسبي</button>@endif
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
            @foreach ($invoices as $inv)
              <tr><td><a class="dv-lnk mono" href="{{ route('sales-invoices.show', $inv) }}">{{ $inv->invoice_no }}</a></td><td class="dv-dim">فاتورة بيع · {{ $invStatus[$inv->status] ?? $inv->status }} · {{ $w3($invoiceWeights[$inv->id] ?? 0) }} جم · <bdi class="mono">{{ $fmtDate($inv->created_at) }}</bdi></td><td class="n mono">{{ $fmt($inv->total) }}</td></tr>
            @endforeach
            @foreach ($salesReturns as $sr)
              <tr><td><a class="dv-lnk mono" href="{{ route('sales-returns.show', $sr) }}">{{ $sr->return_no }}</a></td><td class="dv-dim">مرتجع بيع · من فاتورة بيع · <bdi class="mono">{{ $fmtDate($sr->return_date) }}</bdi></td><td class="n mono"></td></tr>
            @endforeach
            @foreach ($quote->returns as $r)
              <tr><td><a class="dv-lnk mono" href="{{ route('price-quote-returns.show', $r) }}">{{ $r->return_no }}</a></td><td class="dv-dim">مرتجع عرض · {{ $r->status === 'active' ? 'نشط' : 'ملغى' }} · <bdi class="mono">{{ $fmtDate($r->return_date) }}</bdi></td><td class="n mono"></td></tr>
            @endforeach
          </tbody></table>
        @else
          <p class="dv-none">لا توجد فواتير أو مرتجعات مرتبطة بهذا العرض.</p>
        @endif
      </section>

      @if ($canJournal)
      <section class="dv-gb dv-pop dv-pop--m dv-pop--wide" id="pop-entry" hidden aria-label="القيد المحاسبي">
        <h3>القيد المحاسبي <span class="dv-dim dv-end">يُسجَّل ما بقي لدى العميل فقط</span></h3>
        <table class="dv-mt"><thead><tr><th>الحساب</th><th class="n">مدين</th><th class="n">دائن</th></tr></thead><tbody>
          <tr><td>{{ \App\Services\PriceQuoteAccountingService::RECEIVABLE_CODE }} — {{ $accName(\App\Services\PriceQuoteAccountingService::RECEIVABLE_CODE, 'ذمم عروض الأسعار') }}</td><td class="n mono">{{ $outTotal > 0 ? $fmt($outTotal) : '—' }}</td><td class="n mono">—</td></tr>
          <tr><td>{{ \App\Services\PriceQuoteAccountingService::REVENUE_CODE }} — {{ $accName(\App\Services\PriceQuoteAccountingService::REVENUE_CODE, 'إيرادات عروض الأسعار (مؤقتة)') }}</td><td class="n mono">—</td><td class="n mono">{{ $outSub > 0 ? $fmt($outSub) : '—' }}</td></tr>
          @if ($outTax > 0)<tr><td>22090001 — {{ $accName('22090001', 'ضريبة القيمة المضافة على المبيعات') }}</td><td class="n mono">—</td><td class="n mono">{{ $fmt($outTax) }}</td></tr>@endif
          <tr class="tf"><td>الرصيد الحالي للعرض</td><td class="n mono">{{ $fmt($outTotal) }}</td><td class="n mono">{{ $fmt($outTotal) }}</td></tr>
        </tbody></table>
        <h4 style="margin:10px 0 4px">قيود العرض وتسوياتها <span class="dv-n">{{ $entries->count() }}</span></h4>
        @if ($entries->isEmpty())
          <p class="dv-none">لا قيود مسجّلة لهذا العرض.</p>
        @else
          <table class="dv-mt"><thead><tr><th>القيد</th><th>البيان</th><th class="n">القيمة</th></tr></thead><tbody>
            @foreach ($entries as $en)
              @php $v = $entryValue($en); @endphp
              <tr><td><a class="dv-lnk mono" href="{{ route('accounting.journal-entries.show', $en) }}">{{ $en->entry_no }}</a></td><td class="dv-dim">{{ $en->description }} · <bdi class="mono">{{ $fmtDate($en->entry_date) }}</bdi></td><td class="n mono">{{ $v < 0 ? '−' : '' }}{{ $fmt(abs($v)) }}</td></tr>
            @endforeach
          </tbody></table>
        @endif
        <p class="dv-note">يُحدَّث القيد بقيد فرق عند ترحيل كل فاتورة مرتبطة أو إنشاء/إلغاء مرتجع عرض، فلا تُحسب المبيعات مرتين. أرقام الحسابات من PriceQuoteAccountingService.</p>
      </section>
      @endif

      <section class="dv-gb dv-sf dv-pop dv-pop--m" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! ! $invoices->count() && ! $quote->returns->count() ? ' class="is-now"' : '' !!}><span>أُنشئ العرض وسُجّل قيده <small class="mono">{{ $quote->quote_no }}</small><small>بواسطة {{ $quote->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($quote->created_at) }}</time></li>
          @foreach ($invoices as $inv)
            <li><span>فاتورة بيع <small class="mono">{{ $inv->invoice_no }}</small><small>{{ $invStatus[$inv->status] ?? $inv->status }} · {{ $w3($invoiceWeights[$inv->id] ?? 0) }} جم</small></span><time>{{ $fmtDt($inv->created_at) }}</time></li>
          @endforeach
          @foreach ($quote->returns as $r)
            <li><span>مرتجع عرض <small class="mono">{{ $r->return_no }}</small><small>{{ $r->status === 'active' ? 'نشط' : 'ملغى' }}</small></span><time>{{ $fmtDate($r->return_date) }}</time></li>
          @endforeach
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
            <form method="POST" action="{{ route('price-quotes.comment', $quote) }}" class="dv-cmf">
              @csrf
              <textarea name="body" id="cmText" rows="2" maxlength="2000" required placeholder="اكتب تعليقًا على العرض…"></textarea>
              <button type="submit" class="ui-btn ui-btn--soft ui-btn--sm" id="cmAdd">إضافة تعليق</button>
            </form>
          </div>
          <div class="p56t-panels__side">
            <h4>المرفقات <span class="dv-n">{{ $atCount }}</span></h4>
            @if ($atCount)
              <ul class="dv-cm">
                @foreach ($attachments as $a)
                  <li><a class="dv-lnk" href="{{ route('price-quotes.attachment', [$quote, $a]) }}">{{ $a->original_name }}</a> <small class="dv-dim mono">{{ number_format($a->size / 1024, 0) }} ك.ب · {{ $fmtDate($a->created_at) }} · {{ $a->employee->name ?? '—' }}</small>
                    @if (($me && $a->employee_id === $me->id) || ($me && $me->is_admin))
                      <form method="POST" action="{{ route('price-quotes.unattach', [$quote, $a]) }}" class="dv-unat" style="display:inline" data-cfm="حذف المرفق «{{ $a->original_name }}»؟">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--plain ui-btn--sm">حذف</button></form>
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              <p class="dv-none">لا مرفقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('price-quotes.attach', $quote) }}" enctype="multipart/form-data" id="flForm">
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
      <div class="dv-pay" data-fold><span class="dv-pay__t">لدى العميل</span><div class="dv-pay__s"><span><b class="mono">{{ $w3($totals['remaining']) }}</b> جم من {{ $w3($totals['quoted']) }} · قيمتها بالسعر المعروض <b class="mono">{{ $fmt($outTotal) }}</b> ر.س</span></div></div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>المباع (جم)</span><b class="mono">{{ $w3($totals['sold']) }}</b></div><div><span>المرتجع (جم)</span><b class="mono">{{ $w3($totals['returned']) }}</b></div><div><span>المجموع الفرعي</span><b class="mono">{{ $fmt($quote->subtotal) }}</b></div><div><span>الضريبة</span><b class="mono">{{ $fmt($quote->tax) }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>إجمالي العرض</span><b class="mono">{{ $fmt($quote->total) }} <small>ر.س</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords((float) $quote->total) }}</p></div>
    </div>
  </div>
</div>

{{-- نماذج الإجراءات (تُرسَل بعد تأكيد GkUi.confirm) --}}
@if ($canConvert)<form id="fConvert" method="POST" action="{{ route('price-quotes.convert', $quote) }}" hidden>@csrf
  @foreach ($quote->lines as $line)@php $p = $progress['lines'][$line->id]; @endphp@if ($p['remaining'] > \App\Models\PriceQuote::EPSILON)<input type="hidden" class="wIn" name="weights[{{ $line->id }}]" data-i="{{ $loop->index }}" data-rem="{{ $p['remaining'] }}" data-price="{{ (float) $line->price }}" data-qty="{{ (float) $line->weight_g }}" value="{{ $p['remaining'] }}">@endif @endforeach
</form>@endif
@if ($canPost)<form id="fPost" method="POST" action="{{ route('price-quotes.post', $quote) }}" hidden>@csrf</form>@endif
@if ($canDelete)<form id="fDelete" method="POST" action="{{ route('price-quotes.destroy', $quote) }}" hidden>@csrf @method('DELETE')</form>@endif
@endsection

@section('gk_keys')
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
  @if ($canConvert)<span><kbd dir="ltr">Ctrl+Enter</kbd> إنشاء فاتورة بيع</span>@endif
  @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endif
  @if ($canEdit)<span><kbd dir="ltr">F2</kbd> تعديل</span>@endif
  @if ($canReturn)<span><kbd dir="ltr">F3</kbd> مرتجع</span>@endif
  @if ($canDelete)<span><kbd dir="ltr">Del</kbd> حذف العرض</span>@endif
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
  var LIST = @json(route('price-quotes.index'));
  var EPS = 0.0005, HAS_INV = @json((bool) $hasActiveInvoice), INV_NO = @json($invoices->firstWhere('status', '!=', 'canceled')?->invoice_no);
  var DK = ['linked', 'entry', 'log', 'notes', 'acts'];
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var w3 = function (n) { return Number(n).toFixed(3); };
  var sel = 0, dock = null;
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };

  /* ---- اللوحات (dock) ---- */
  function setDock(k) {
    if (k && !$('#pop-' + k)) return;
    dock = dock === k ? null : k;
    $$('.dv-dk').forEach(function (b) { var on = b.dataset.dk === dock; b.classList.toggle('is-on', on); b.setAttribute('aria-expanded', on ? 'true' : 'false'); });
    $$('.dv-pop').forEach(function (p) { p.hidden = p.id !== 'pop-' + dock; });
  }
  /* ---- طيّ بيانات المستند / الشريط السفلي ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  /* ---- شريط خطأ داخل الصفحة (كالتصميم) ---- */
  function banner(head, msg) {
    var n = $('#nts'); $$('.dv-ban--cli', n).forEach(function (x) { x.remove(); });
    var d = document.createElement('div'); d.className = 'dv-ban dv-ban--err dv-ban--cli'; d.setAttribute('role', 'alert');
    d.innerHTML = '<span class="dv-ico dv-ico--w">!</span><span><b></b> <span></span></span>'; d.querySelector('b').textContent = head; d.querySelector('span span').textContent = msg;
    n.insertBefore(d, n.firstChild);
  }

  /* ---- تحويل لفاتورة بيع بالأوزان المُدخلة ---- */
  function weights() { return $$('input.wIn'); }
  function doConvert() {
    var f = $('#fConvert'); if (!f || dlgOpen()) return;
    var any = false, bad = null, wsum = 0, tot = 0;
    weights().forEach(function (inp) {
      var w = parseFloat(String(inp.value).replace(/,/g, '')) || 0, rem = +inp.dataset.rem;
      if (w > 0) { any = true; wsum += w; tot += (+inp.dataset.price) * w / (+inp.dataset.qty); }
      if (w > rem + EPS && !bad) bad = { i: +inp.dataset.i + 1, w: w, rem: rem, el: inp };
    });
    if (!any) { GkUi.toast('لا وزن متبقٍ لدى العميل للتحويل'); return; }
    if (bad) { banner('تعذّر التحويل:', 'الوزن المُدخل للسطر ' + bad.i + ' (' + w3(bad.w) + ' جم) أكبر من المتبقي لدى العميل (' + w3(bad.rem) + ' جم).'); bad.el.focus(); return; }
    $$('.dv-ban--cli').forEach(function (x) { x.remove(); });
    GkUi.confirm('تُنشأ فاتورة بيع مسودة بالأوزان المُدخلة (' + w3(wsum) + ' جم) بالسعر المعروض بالتناسب (' + fmt(tot) + ' ر.س)، ويمكن تعديلها قبل الترحيل. لا يُرحَّل شيء الآن.', { ok: 'إنشاء المسودة', title: 'إنشاء فاتورة بيع من العرض {{ $quote->quote_no }}؟', tone: 'info' }).then(function (yes) {
      if (yes) { $$('button', f).forEach(function (b) { b.disabled = true; }); f.submit(); }
    });
  }
  /* ---- ترحيل العرض: حالة فقط ---- */
  function doPost() {
    var f = $('#fPost'); if (!f || dlgOpen()) return;
    GkUi.confirm('يصير العرض «مُرحَّل». الترحيل حالة فقط: لا قيد محاسبي ولا أثر على المخزون ولا منع للتعديل.', { ok: 'ترحيل', title: 'ترحيل العرض {{ $quote->quote_no }}؟', tone: 'info' }).then(function (yes) {
      if (yes) { $$('button', f).forEach(function (b) { b.disabled = true; }); f.submit(); }
    });
  }
  /* ---- حذف العرض ---- */
  function doDelete() {
    var f = $('#fDelete'); if (!f || dlgOpen()) return;
    if (HAS_INV) { banner('تعذّر الحذف:', 'لا يمكن حذف العرض لأنه مرتبط بفاتورة البيع ' + (INV_NO || '') + '. ألغِ الفاتورة أولًا إن كانت مسودة.'); return; }
    GkUi.confirm('سيُحذف العرض ومرتجعاته ولا يمكن التراجع. ({{ $quote->lines->count() }} سطر · {{ $fmt($quote->total) }} ر.س)', { ok: 'حذف نهائي', title: 'حذف العرض {{ $quote->quote_no }} نهائيًا؟', tone: 'danger' }).then(function (yes) {
      if (yes) { $$('button', f).forEach(function (b) { b.disabled = true; }); f.submit(); }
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
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'عرض سعر {{ $quote->quote_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, list); paintFav();
  });
  paintFav();

  /* ---- الصفوف ---- */
  var rows = $$('#grid tbody tr[data-i]');
  function focusRow(x) { sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); if (rows[sel]) rows[sel].focus(); }
  rows.forEach(function (r, i) { r.addEventListener('click', function (e) { if (!e.target.closest('.wIn')) focusRow(i); }); });

  /* ---- النقر ---- */
  document.addEventListener('click', function (e) {
    var d = e.target.closest('[data-dk]'); if (d) { setDock(d.dataset.dk); return; }
    if (e.target.closest('#bMain')) { doConvert(); return; }
    if (e.target.closest('#bDel')) { doDelete(); return; }
    if (e.target.closest('#bPost')) { doPost(); return; }
    if (e.target.closest('#foldB')) { setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.target.closest('#bDet')) { setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (!e.target.closest('.dv-pop') && dock) setDock(dock);
  });

  /* ---- لوحة المفاتيح ---- */
  document.addEventListener('keydown', function (e) {
    if (dlgOpen()) return;
    var k = e.key, c = e.code, ta = document.activeElement && /^(TEXTAREA|INPUT|SELECT)$/.test(document.activeElement.tagName);
    if (e.ctrlKey && !e.shiftKey && k === 'Enter' && $('#bMain')) { e.preventDefault(); doConvert(); return; }
    if (ta && k !== 'Escape' && !(e.altKey || (e.ctrlKey && e.shiftKey))) return;
    if (e.altKey && (c === 'ArrowRight' || c === 'ArrowLeft')) { var a = $(c === 'ArrowRight' ? '#bPrev' : '#bNext'); if (a && a.href) { e.preventDefault(); location.href = a.href; } else { e.preventDefault(); GkUi.toast(c === 'ArrowRight' ? 'هذا أول عرض في القائمة' : 'هذا آخر عرض في القائمة'); } return; }
    var dm = /^Digit([1-5])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyI') { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.altKey && c === 'KeyD') { e.preventDefault(); setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (e.ctrlKey && c === 'KeyP') { var pr = $('#bPrint'); if (pr) { e.preventDefault(); window.open(pr.href, '_blank'); } return; }
    if (c === 'F9') { if ($('#bPost')) { e.preventDefault(); doPost(); } return; }
    if (c === 'F2') { var md = $('#bModify'); if (md) { e.preventDefault(); location.href = md.href; } return; }
    if (c === 'F3') { var ed = $('#bEdit'); if (ed) { e.preventDefault(); location.href = ed.href; } return; }
    if (k === 'Escape') { e.preventDefault(); if (dock) { setDock(dock); focusRow(sel); return; } location.href = LIST; return; }
    var ae = document.activeElement || document.body, onRow = ae.matches && ae.matches('#grid tbody tr[data-i]'), inBody = ae === document.body;
    if (k === 'Delete' && !e.ctrlKey && (onRow || inBody) && $('#bDel')) { e.preventDefault(); doDelete(); return; }
    if ((onRow || inBody) && !e.altKey && !e.ctrlKey) {
      if (k === 'ArrowDown') { e.preventDefault(); focusRow(sel + 1); }
      else if (k === 'ArrowUp') { e.preventDefault(); focusRow(sel - 1); }
      else if (k === 'Home') { e.preventDefault(); focusRow(0); }
      else if (k === 'End') { e.preventDefault(); focusRow(1e3); }
    }
  });
  var hk = (location.hash || '').slice(1);
  if (DK.indexOf(hk) > -1) setDock(hk);
  else focusRow(0);
});
</script>
@endpush
