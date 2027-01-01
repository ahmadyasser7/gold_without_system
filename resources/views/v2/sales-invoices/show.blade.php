{{-- عرض فاتورة البيع (V2 / غيارك): مبني من docs/design-proposals/sales-invoices/show/A-2-show-frame.html.
     نفس بيانات وصلاحيات resources/views/sales-invoices/show.blade.php (القديمة) + المتغيرات الإضافية من SalesInvoiceController@show. --}}
@extends('v2.layouts.gk')

@php
    use App\Models\ActivityLog;
    use App\Support\IdentityTypes;

    $inv = $salesInvoice;
    $isNs = current_workspace_is_no_stock();
    $draft = $inv->status === 'draft';
    $posted = $inv->status === 'posted';
    $canceled = $inv->status === 'canceled';
    $fmt = fn ($n) => number_format((float) $n, 2);

    $canEdit = current_employee_can_route('sales-invoices.edit');
    $canCancel = current_employee_can_route('sales-invoices.cancel');
    $canReturn = current_employee_can_route('sales-returns.create');
    $canConvert = ! $inv->customer_id && $inv->walk_in_name && current_employee_can_route('sales-invoices.convert-to-customer');
    $canJournal = $inv->journalEntry && current_employee_can_route('accounting.journal-entries.index');
    $showEntry = $canJournal && ! $canceled;

    $chip = ['draft' => ['مسودة', ''], 'posted' => ['مُرحّل', ' dv-chip--ok'], 'canceled' => ['ملغاة', ' dv-chip--err']][$inv->status];
    $taxLabels = ['none' => 'بدون ضريبة', 'exclusive' => 'ضريبة 15% غير شامل', 'inclusive' => 'ضريبة 15% شامل', 'mixed' => 'حسب عيار كل سطر'];
    $lineTaxLabels = ['none' => 'بدون ضريبة', 'inclusive' => 'شامل', 'exclusive' => 'غير شامل'];
    $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $itemStatus = ['in_stock' => ['في المخزون', 'in_stock'], 'sold' => ['مباعة', 'sold']];
    $sourceLabel = ['quotation' => 'تحويل من سند أمانة', 'price_quote' => 'تحويل من عرض سعر'][$inv->source_type] ?? 'بيع مباشر';
    $buyerDocument = $inv->customer
        ? IdentityTypes::describe($inv->customer->identity_type, $inv->customer->identity_number)
        : IdentityTypes::describe($inv->walk_in_identity_type, $inv->walk_in_identity_number);

    $totalWeight = $inv->lines->sum(fn ($l) => (float) ($l->line_type === 'weight_pool' ? $l->weight_g : ($l->jewelryItem->weight_g ?? 0)));
    $due = max(0, (float) $inv->total - (float) $inv->deposit_applied);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';

    // طريقة الدفع (نص مختصر للشريط السفلي + أسطر مفصّلة)
    $payLines = [];
    if (! empty($inv->payment_allocations)) {
        foreach ($inv->payment_allocations as $a) {
            $card = ! empty($a['card_type_id']) ? ($splitCardTypeNames[$a['card_type_id']] ?? '—') : ($a['card_label'] ?? null);
            $payLines[] = [
                'how' => ($methodLabels[$a['method']] ?? $a['method']).' — '.($splitCashAccountNames[$a['cash_account_id']] ?? '—').($card ? ' ('.$card.')' : ''),
                'amt' => (float) $a['amount'],
            ];
        }
    } elseif ($inv->payment_method) {
        $card = $inv->cardType ? $inv->cardType->name : $inv->card_label;
        $payLines[] = [
            'how' => ($methodLabels[$inv->payment_method] ?? '—').($inv->cashAccount ? ' — '.$inv->cashAccount->name : '').($card ? ' ('.$card.')' : ''),
            'amt' => $due,
        ];
    }
    $paySummary = count($payLines) > 1
        ? collect($payLines)->map(fn ($p) => explode(' — ', $p['how'])[0])->implode(' + ')
        : ($payLines[0]['how'] ?? '—');

    $retCount = $returns->count();
    $linkedCount = $retCount + ($inv->source_type && ($inv->priceQuote ?? $inv->quotation) ? 1 : 0) + ((float) $inv->deposit_applied > 0 && $inv->customerReservation ? 1 : 0);
    $movCount = $isNs || $canceled ? 0 : $movements->count();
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
.gk-root .dv-grid .dv-sd{display:inline-flex;align-items:center;gap:5px}.gk-root .dv-grid .dv-sd i{width:6px;height:6px;border-radius:50%;background:currentColor}
.gk-root .dv-grid .dv-sd.sold{color:#087a55}.gk-root .dv-grid .dv-sd.in_stock{color:#0b45c4}
.gk-root .dv-grid tr.dv-cn td{color:#8a8f99}.gk-root .dv-grid tr.dv-cn td.dv-key,.gk-root .dv-grid tr.dv-cn td .dv-lnk{text-decoration:line-through;color:#8a8f99}
.gk-root .dv-grid .dv-tg{display:inline;margin-inline-start:5px;font-size:11.5px;color:var(--c-muted);font-weight:400}
.gk-root .dv-grid .dv-ty{display:inline-block;padding:0 5px;border-radius:2px;font-size:12px;line-height:16px;background:#eceff4;color:#475569}.gk-root .dv-grid .dv-ty.w{background:#fff0cc;color:#7a4a00}
.gk-root .jw-ns{margin-inline-start:6px}
</style>
@endpush

@section('title', 'فاتورة بيع '.$inv->invoice_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المبيعات"><i data-ic="pos" data-s="16"></i><span>المبيعات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('sales-invoices.index') }}" class="cmp-bar__page" id="crList">فواتير البيع</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>فاتورة بيع</span> <span class="mono dv-no">{{ $inv->invoice_no }}</span> <span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span>@if ($isNs)<span class="dv-chip dv-chip--ok jw-ns">وزن بدون مخزون</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          @if ($prevInvoiceId)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route('sales-invoices.show', $prevInvoiceId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextInvoiceId)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route('sales-invoices.show', $nextInvoiceId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          <a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('sales-invoices.print', $inv) }}" target="_blank" title="طباعة الفاتورة (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>
          @php $zs = $posted ? \App\Models\WorkspaceZatcaSetting::forWorkspace((int) current_workspace()->id) : null; @endphp
          @if ($zs && $zs->canSubmit() && ! in_array($inv->zatca_status, ['reported', 'cleared'], true) && ! $zs->excludes($inv))
            <form method="POST" action="{{ route('reports.zatca.retry') }}" style="display:inline" onsubmit="return confirm('إرسال هذه الفاتورة إلى هيئة الزكاة الآن؟');">@csrf<input type="hidden" name="type" value="invoice"><input type="hidden" name="id" value="{{ $inv->id }}"><button type="submit" class="ui-btn ui-btn--primary dv-b" id="bZatca" title="إرسال الفاتورة إلى هيئة الزكاة والضريبة">إرسال للهيئة</button></form>
          @endif
          @if ($canConvert || ($canJournal && $posted))
            <div class="p2e-menu" id="moreW"><button type="button" class="ui-btn ui-btn--soft dv-b" id="bMore" aria-haspopup="menu" aria-expanded="false">المزيد <i data-ic="chev-down" data-s="12" data-w="2"></i></button>
              <div class="p2e-menu__list" id="moreM" role="menu" aria-label="المزيد" hidden>
                @if ($canConvert)<button type="button" role="menuitem" data-m="convert">تحويل لعميل مسجّل</button>@endif
                @if ($canJournal && $posted)<button type="button" role="menuitem" data-m="entry">القيد المحاسبي <kbd class="p3-kbd" dir="ltr">Alt+4</kbd></button>@endif
              </div></div>
          @endif
          @if ($draft && $canCancel)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bDel" title="إلغاء المسودة (Del)">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>
          @endif
          @if ($draft && $canEdit)
            <a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route('sales-invoices.edit', $inv) }}" title="تعديل المسودة (F3)">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>
          @endif
          @if ($draft)
            <button type="button" class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="post" title="ترحيل الفاتورة (Ctrl+Enter)">ترحيل الفاتورة <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @elseif ($posted && $canReturn)
            <a class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="return" href="{{ route('sales-returns.create', ['invoice_id' => $inv->id]) }}" title="إنشاء مرتجع لهذه الفاتورة (Ctrl+Enter)">إنشاء مرتجع <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></a>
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
  @if ($draft)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>المسودة:</b> {{ $isNs ? 'لم يُنشأ لها قيد بعد؛ يُنشأ القيد عند الترحيل.' : 'لم يُخرج منها شيء من المخزون ولم يُنشأ لها قيد؛ يتم ذلك عند الترحيل.' }}</span></div>
  @elseif ($posted)
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>فاتورة مُرحّلة:</b> لا يمكن تعديلها أو حذفها. للتصحيح أنشئ مرتجعًا.</span></div>
  @else
    <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>فاتورة ملغاة:</b> أُلغيت وهي مسودة، ولا أثر محاسبي ولا مخزني لها.</span></div>
  @endif
  @if ($inv->source_type === 'price_quote' && $isNs && $inv->priceQuote)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>محوّلة من عرض السعر {{ $inv->priceQuote->quote_no }}.</b></span><a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ route('price-quotes.show', $inv->priceQuote) }}">فتح عرض السعر</a></div>
  @endif
  @if ($inv->source_type === 'quotation' && $inv->quotation)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>محوّلة من سند الأمانة {{ $inv->quotation->quotation_no }}.</b></span><a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ route('quotations.show', $inv->quotation) }}">فتح السند</a></div>
  @endif

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات الفاتورة (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات المستند <span class="dv-infos" id="foldS" hidden>{{ $inv->partyName() }} · {{ $fmtDate($inv->created_at) }}@if ($inv->seller) · {{ $inv->seller->name }}@endif</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات الفاتورة">
      <div class="dv-v"><span>العميل</span><b>
        @if ($inv->customer)
          @if (current_employee_can_route('customers.show'))<a class="dv-lnk" href="{{ route('customers.show', $inv->customer) }}">{{ $inv->customer->name }}</a>@else{{ $inv->customer->name }}@endif
        @else
          {{ $inv->walk_in_name ?: 'عميل نقدي' }} <span class="dv-chip dv-chip--warnx">نقدي</span>
        @endif
      </b></div>
      <div class="dv-v"><span>القناة</span><b>{{ $inv->channel === 'storefront' ? 'المتجر الإلكتروني' : 'نظام الموظفين' }}</b></div>
      <div class="dv-v"><span>التاريخ</span><b class="mono">{{ $fmtDate($inv->created_at) }}</b></div>
      <div class="dv-v"><span>البائع</span><b>{{ $inv->seller ? $inv->seller->label() : '—' }}</b></div>
      <div class="dv-v"><span>مصدر الفاتورة</span><b>{{ $sourceLabel }}</b></div>
      <div class="dv-v"><span>وضع الضريبة</span><b>{{ $taxLabels[$inv->tax_mode] ?? $inv->tax_mode }}</b></div>
      <div class="dv-v dv-c2"><span>طريقة الدفع</span><b class="dv-notes">
        @forelse ($payLines as $p)
          {{ $p['how'] }}@if (count($payLines) > 1): <span class="mono">{{ $fmt($p['amt']) }}</span>@endif<br>
        @empty — @endforelse
      </b></div>
      <div class="dv-v"><span>أنشأها</span><b>{{ $inv->createdBy->name ?? '—' }}</b></div>
      <div class="dv-v"><span>تاريخ الترحيل</span><b class="mono">{{ $fmtDt($inv->posted_at) }}</b></div>
      @if ($buyerDocument && $isNs)
        <div class="dv-v"><span>وثيقة العميل</span><b>{{ $buyerDocument }}</b></div>
      @endif
      @if ($inv->walk_in_has_tax_number)
        <div class="dv-v"><span>الرقم الضريبي</span><b class="mono">{{ $inv->walk_in_tax_number }}</b></div>
        <div class="dv-v"><span>رقم السجل التجاري</span><b class="mono">{{ $inv->walk_in_commercial_register }}</b></div>
        <div class="dv-v dv-c2"><span>العنوان الوطني</span><b class="dv-notes">{{ $inv->walk_in_national_address }}</b></div>
      @endif
      @if ($inv->notes)
        <div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $inv->notes }}</b></div>
      @endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="البنود">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th class="dv-pn">كود القطعة</th><th>القطعة</th><th style="width:120px">العيار / الوزن</th><th style="width:150px">النوع</th><th class="n" style="width:90px">سعر الوحدة</th><th class="n" style="width:{{ $inv->tax_mode === 'mixed' ? 150 : 90 }}px">الضريبة</th><th class="n" style="width:96px">الإجمالي</th>@unless ($isNs)<th style="width:130px">حالة القطعة</th>@endunless</tr></thead>
        <tbody>
        @foreach ($inv->lines as $line)
          @php $pool = $line->line_type === 'weight_pool'; @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" @if (! $pool) data-href="{{ route('items.show', $line->jewelryItem) }}" @endif class="{{ $loop->first ? 'sel' : '' }}{{ $canceled ? ' dv-cn' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            @if ($pool)
              <td class="dv-pn">ذهب بالوزن</td>
              <td class="dv-nm">{{ filled($line->description) ? $line->description : ($line->category->name ?? '—') }} <span class="erp-sub">{{ $line->category->name ?? '—' }} — مستودع: {{ $line->warehouse->name ?? '—' }}</span></td>
              <td class="mono">{{ $line->category?->karat ?: '—' }} / {{ number_format((float) $line->weight_g, 3) }} جم @if ((float) ($line->stones_weight_g ?? 0) > 0)<span class="erp-sub">فصوص {{ number_format((float) $line->stones_weight_g, 3) }} جم</span>@endif</td>
              <td><span class="dv-ty w">جرام {{ $fmt($line->gold_price_per_gram) }} + مصنعية {{ $fmt($line->manufacturing_fee) }}</span></td>
            @else
              <td class="dv-pn mono"><a class="dv-lnk" href="{{ route('items.show', $line->jewelryItem) }}">{{ $line->jewelryItem->item_code }}</a></td>
              <td class="dv-nm">{{ $line->jewelryItem->name ?: $line->jewelryItem->category->name }} <span class="erp-sub">{{ $line->jewelryItem->category->name }}</span></td>
              <td class="mono">{{ $line->jewelryItem->karat ?: '—' }} / {{ $line->jewelryItem->weight_g ? number_format((float) $line->jewelryItem->weight_g, 3).' جم' : '—' }}</td>
              <td><span class="dv-ty{{ $line->item_condition === 'used' ? ' w' : '' }}">{{ $line->item_condition === 'used' ? 'مستعمل' : 'جديد' }}</span></td>
            @endif
            <td class="n mono">{{ $fmt($line->unit_price) }}</td>
            <td class="n mono">{{ $fmt($line->line_tax) }}@if ($inv->tax_mode === 'mixed' && $line->tax_mode)<span class="dv-tg">{{ $lineTaxLabels[$line->tax_mode] ?? '' }}</span>@endif</td>
            <td class="n mono dv-key">{{ $fmt($line->line_total) }}</td>
            @unless ($isNs)
              @if ($pool)
                <td class="dv-dim">{{ $line->cogs_locked !== null ? 'تكلفة مقفلة: '.$fmt($line->cogs_locked) : '—' }}</td>
              @else
                @php $st = $itemStatus[$line->jewelryItem->status] ?? null; @endphp
                <td>@if ($st)<span class="dv-sd {{ $st[1] }}"><i></i>{{ $st[0] }}</span>@else{{ $line->jewelryItem->statusLabel() }}@endif</td>
              @endif
            @endunless
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $inv->lines->count() }} {{ $isNs ? 'سطر' : 'قطعة' }} · {{ $isNs ? 'إجمالي الوزن القائم' : 'الوزن' }} {{ number_format($totalWeight, 3) }} جم</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">للقراءة فقط@unless ($isNs) · Enter يفتح بطاقة القطعة@endunless</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل الفاتورة" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+1">المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></button>
        @unless ($draft)<button type="button" class="dv-dk" data-dk="moves" id="dk-moves" aria-expanded="false" title="Alt+2">حركات المخزون <span class="dv-n">{{ $movCount }}</span></button>@endunless
        <button type="button" class="dv-dk" data-dk="zatca" id="dk-zatca" aria-expanded="false" title="Alt+3">الفوترة الإلكترونية</button>
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        @if ($showEntry)<button type="button" class="dv-dk" data-dk="entry" id="dk-entry" aria-expanded="false" title="Alt+4">القيد المحاسبي</button>@endif
        @if ($posted || $canceled)<button type="button" class="dv-dk" data-dk="pay" id="dk-pay" aria-expanded="false" title="Alt+5">المدفوعات المسجّلة <span class="dv-n">{{ count($payLines) + ((float) $inv->deposit_applied > 0 ? 1 : 0) }}</span></button>@endif
        <button type="button" class="dv-dk" data-dk="log" id="dk-log" aria-expanded="false" title="Alt+6">سجل المستند</button>
      </div>
      <div class="dv-dock__g dv-dock__g--l">
        <button type="button" class="dv-dk" data-dk="notes" id="dk-notes" aria-expanded="false" title="Alt+7">التعليقات والمرفقات <span class="dv-n">{{ $cmCount + $atCount }}</span></button>
        <button type="button" class="dv-dk" data-dk="acts" id="dk-acts" aria-expanded="false" title="Alt+8">سجل الأنشطة <span class="dv-n">{{ $activity->count() }}</span></button>
      </div>

      <section class="dv-gb dv-pop dv-pop--r" id="pop-linked" hidden aria-label="المستندات المرتبطة">
        <h3>المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></h3>
        @if ($linkedCount)
          <table class="dv-mt"><tbody>
            @if ($inv->source_type === 'price_quote' && $inv->priceQuote)
              <tr><td><a class="dv-lnk mono" href="{{ route('price-quotes.show', $inv->priceQuote) }}">{{ $inv->priceQuote->quote_no }}</a></td><td class="dv-dim">عرض سعر (المصدر)</td><td class="n mono"></td></tr>
            @elseif ($inv->source_type === 'quotation' && $inv->quotation)
              <tr><td><a class="dv-lnk mono" href="{{ route('quotations.show', $inv->quotation) }}">{{ $inv->quotation->quotation_no }}</a></td><td class="dv-dim">سند أمانة (المصدر)</td><td class="n mono"></td></tr>
            @endif
            @if ((float) $inv->deposit_applied > 0 && $inv->customerReservation)
              <tr><td><a class="dv-lnk mono" href="{{ route('customer-reservations.show', $inv->customerReservation) }}">حجز / عربون</a></td><td class="dv-dim">عربون مخصوم</td><td class="n mono">{{ $fmt($inv->deposit_applied) }}</td></tr>
            @endif
            @foreach ($returns as $r)
              <tr><td>@if(current_employee_can_route('sales-returns.show'))<a class="dv-lnk mono" href="{{ route('sales-returns.show', $r) }}">{{ $r->return_no }}</a>@else<span class="mono">{{ $r->return_no }}</span>@endif</td><td class="dv-dim">مرتجع بيع · {{ $r->status === 'posted' ? 'مُرحّل' : 'مسودة' }} · <bdi class="mono">{{ $fmtDate($r->return_date) }}</bdi></td><td class="n mono">{{ $r->lines->count() }} بند</td></tr>
            @endforeach
          </tbody></table>
        @else
          <p class="dv-none">لا توجد مستندات مرتبطة بهذه الفاتورة.</p>
        @endif
      </section>

      @unless ($draft)
      <section class="dv-gb dv-sf dv-pop dv-pop--r" id="pop-moves" hidden aria-label="حركات المخزون">
        <h3>حركات المخزون <span class="dv-n">{{ $movCount }}</span></h3>
        @if ($isNs)
          <p class="dv-none">مساحة «وزن بدون مخزون»: لا تُسجَّل حركات مخزون لهذه الفاتورة.</p>
        @elseif ($canceled)
          <p class="dv-none">فاتورة ملغاة وهي مسودة: لم تُسجَّل حركات مخزون.</p>
        @elseif ($movements->isEmpty())
          <p class="dv-none">لا حركات مخزون مسجّلة لهذه الفاتورة.</p>
        @else
          <table class="dv-mt"><thead><tr><th>النوع</th><th>القطعة</th><th>التاريخ</th></tr></thead><tbody>
            @foreach ($movements as $m)
              <tr><td>{{ $m->label() }}</td><td>{{ $m->item->name ?? '—' }} <span class="erp-code">{{ $m->item->item_code ?? '' }}</span></td><td class="mono">{{ $fmtDt($m->moved_at) }}</td></tr>
            @endforeach
          </tbody></table>
        @endif
      </section>
      @endunless

      <section class="dv-gb dv-sf dv-pop dv-pop--r" id="pop-zatca" hidden aria-label="الفوترة الإلكترونية">
        <h3>الفوترة الإلكترونية <span class="dv-n">جاهزة للربط</span></h3>
        <div class="p3-zatca"><div class="p3-qr" role="img" aria-label="مكان رمز QR">{{ $posted ? 'مكان رمز QR' : 'يظهر بعد الترحيل' }}</div>
          <dl>
            <div><dt>الرقم التسلسلي (ICV)</dt><dd class="p3-later">{{ $inv->zatca_icv ?? ($posted ? 'يُعطى عند الإرسال' : '—') }}</dd></div>
            <div><dt>المعرّف الفريد (UUID)</dt><dd class="p3-later">{{ $inv->zatca_uuid ?? ($posted ? 'يُعطى عند الإرسال' : '—') }}</dd></div>
            <div><dt>وقت الإصدار</dt><dd class="p3-later">{{ $posted ? $fmtDt($inv->posted_at) : '—' }}</dd></div>
            <div><dt>حالة الإرسال</dt><dd class="p3-later">{{ $inv->zatca_status ?? (($zs ?? null)?->canSubmit() ? 'لم تُرسل بعد' : 'غير مفعّل بعد') }}</dd></div>
            @if (($zs ?? null)?->canSubmit() && $zs->isManual() && $posted && ! in_array($inv->zatca_status, ['reported', 'cleared'], true))
            <div><dt>الإرسال التلقائي</dt><dd class="p3-later">{{ $fmtDt(\Illuminate\Support\Carbon::parse($inv->posted_at)->addHours(\App\Models\WorkspaceZatcaSetting::MANUAL_AUTO_AFTER_HOURS)) }}</dd></div>
            @endif
          </dl></div>
      </section>

      @if ($showEntry)
      <section class="dv-gb dv-pop dv-pop--m" id="pop-entry" hidden aria-label="القيد المحاسبي">
        <h3>القيد المحاسبي <a class="dv-lnk mono" href="{{ route('accounting.journal-entries.show', $inv->journalEntry) }}">{{ $inv->journalEntry->entry_no }}</a> <span class="dv-dim dv-end">آلي من الفاتورة</span></h3>
        <table class="dv-mt"><thead><tr><th>الحساب</th><th class="n">مدين</th><th class="n">دائن</th></tr></thead><tbody>
          @foreach ($inv->journalEntry->lines as $jl)
            <tr><td>{{ $jl->account->code }} — {{ $jl->account->name_ar }}</td><td class="n mono">{{ $jl->debit > 0 ? $fmt($jl->debit) : '—' }}</td><td class="n mono">{{ $jl->credit > 0 ? $fmt($jl->credit) : '—' }}</td></tr>
          @endforeach
          <tr class="tf"><td>مجموع القيد</td><td class="n mono">{{ $fmt($inv->journalEntry->lines->sum('debit')) }}</td><td class="n mono">{{ $fmt($inv->journalEntry->lines->sum('credit')) }}</td></tr>
        </tbody></table>
      </section>
      @endif

      @if ($posted || $canceled)
      <section class="dv-gb dv-pop dv-pop--m" id="pop-pay" hidden aria-label="المدفوعات المسجّلة">
        <h3>المدفوعات المسجّلة <span class="dv-n">{{ count($payLines) + ((float) $inv->deposit_applied > 0 ? 1 : 0) }}</span></h3>
        @if ($payLines || (float) $inv->deposit_applied > 0)
          <table class="dv-mt"><thead><tr><th>التاريخ</th><th>الوصف</th><th>الطريقة والحساب</th><th class="n">المبلغ</th></tr></thead><tbody>
            @if ((float) $inv->deposit_applied > 0)
              <tr><td class="mono">{{ $fmtDate($inv->created_at) }}</td><td>عربون عميل مخصوم من الفاتورة</td><td class="dv-dim">—</td><td class="n mono">{{ $fmt($inv->deposit_applied) }}</td></tr>
            @endif
            @foreach ($payLines as $p)
              <tr><td class="mono">{{ $fmtDate($inv->posted_at ?? $inv->created_at) }}</td><td>دفع عند الترحيل</td><td class="dv-dim">{{ $p['how'] }}</td><td class="n mono">{{ $fmt($p['amt']) }}</td></tr>
            @endforeach
            <tr class="tf"><td colspan="3">إجمالي المدفوع</td><td class="n mono">{{ $fmt(collect($payLines)->sum('amt') + (float) $inv->deposit_applied) }}</td></tr>
          </tbody></table>
        @else
          <p class="dv-none">لا توجد مدفوعات مسجّلة لهذه الفاتورة بعد.</p>
        @endif
      </section>
      @endif

      <section class="dv-gb dv-sf dv-pop dv-pop--m" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! $draft ? ' class="is-now"' : '' !!}><span>أُنشئت المسودة <small class="mono">{{ $inv->invoice_no }}</small><small>بواسطة {{ $inv->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->created_at) }}</time></li>
          @if ($inv->posted_at)
            <li class="is-now"><span>رُحّلت الفاتورة{{ $inv->journalEntry ? ' وأُنشئ قيدها' : '' }}<small>بواسطة {{ $postedBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->posted_at) }}</time></li>
          @endif
          @if ($canceled)
            <li class="is-now"><span>أُلغيت الفاتورة وهي مسودة<small>بواسطة {{ $canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->canceled_at) }}</time></li>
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
            <form method="POST" action="{{ route('sales-invoices.comment', $inv) }}" class="dv-cmf">
              @csrf
              <textarea name="body" id="cmText" rows="2" maxlength="2000" required placeholder="اكتب تعليقًا على الفاتورة…"></textarea>
              <button type="submit" class="ui-btn ui-btn--soft ui-btn--sm" id="cmAdd">إضافة تعليق</button>
            </form>
          </div>
          <div class="p56t-panels__side">
            <h4>المرفقات <span class="dv-n">{{ $atCount }}</span></h4>
            @if ($atCount)
              <ul class="dv-cm">
                @foreach ($attachments as $a)
                  <li><a class="dv-lnk" href="{{ route('sales-invoices.attachment', [$inv, $a]) }}">{{ $a->original_name }}</a> <small class="dv-dim mono">{{ number_format($a->size / 1024, 0) }} ك.ب · {{ $fmtDate($a->created_at) }} · {{ $a->employee->name ?? '—' }}</small>
                    @if (($me && $a->employee_id === $me->id) || ($me && $me->is_admin))
                      <form method="POST" action="{{ route('sales-invoices.unattach', [$inv, $a]) }}" class="dv-unat" style="display:inline" data-cfm="حذف المرفق «{{ $a->original_name }}»؟">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--plain ui-btn--sm">حذف</button></form>
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              <p class="dv-none">لا مرفقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('sales-invoices.attach', $inv) }}" enctype="multipart/form-data" id="flForm">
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

  <div class="dv-bot" id="bot" aria-label="الدفع والإجماليات">
    <div class="dv-bot__c" id="botc">
      <button type="button" class="dv-botT" id="bDet" title="طيّ / فتح الدفع والتفاصيل (Alt+D)" aria-expanded="true"><span class="dv-tw" aria-hidden="true">▼</span><span id="bDetT">طيّ</span></button>
      <div class="dv-pay" data-fold><span class="dv-pay__t">الدفع</span><div class="dv-pay__s"><span>{{ $paySummary }}</span></div>
        @if ((float) $inv->deposit_applied > 0)
          <div class="dv-kv"><label>العربون المخصوم</label><div class="dv-in mono">{{ $fmt($inv->deposit_applied) }}</div></div>
          <div class="dv-kv"><label>المتبقي للدفع</label><div class="dv-in dv-in--rem mono">{{ $fmt($due) }}</div></div>
        @endif
      </div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>عدد القطع</span><b class="mono">{{ $inv->lines->count() }}</b></div><div><span>المجموع الفرعي</span><b class="mono">{{ $fmt($inv->subtotal) }}</b></div><div><span>الضريبة ({{ ['none' => 'بدون ضريبة', 'exclusive' => 'غير شامل', 'inclusive' => 'شامل'][$inv->tax_mode] ?? 'حسب السطر' }})</span><b class="mono">{{ $fmt($inv->tax) }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>الإجمالي</span><b class="mono">{{ $fmt($inv->total) }} <small>ر.س</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords((float) $inv->total) }}</p></div>
    </div>
  </div>
</div>

{{-- نماذج الإجراءات (تُرسَل بعد تأكيد GkUi.confirm) --}}
@if ($draft)
  <form id="fPost" method="POST" action="{{ route('sales-invoices.post', $inv) }}" hidden>@csrf @method('PATCH')</form>
  @if ($canCancel)<form id="fCancel" method="POST" action="{{ route('sales-invoices.cancel', $inv) }}" hidden>@csrf @method('PATCH')</form>@endif
@endif
@if ($canConvert)
  <form id="fConvert" method="POST" action="{{ route('sales-invoices.convert-to-customer', $inv) }}" hidden>@csrf</form>
@endif
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>
  @if ($draft && $canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($draft)<span><kbd dir="ltr">Ctrl+Enter</kbd> ترحيل</span>@endif
  @if ($posted && $canReturn)<span><kbd dir="ltr">Ctrl+Enter</kbd> إنشاء مرتجع</span>@endif
  @if ($draft && $canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين البنود</span>
  <span><kbd dir="ltr">Alt+1…8</kbd> اللوحات</span>
  <span><kbd dir="ltr">Alt+→</kbd> / <kbd dir="ltr">Alt+←</kbd> السابق والتالي</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var DRAFT = @json($draft), POSTED = @json($posted);
  var LIST = @json(route('sales-invoices.index'));
  var COUNT = {{ $inv->lines->count() }}, UNIT = @json($isNs ? 'سطر' : 'قطعة');
  var TOTAL = @json($fmt($inv->total));
  var DK = ['linked', 'moves', 'zatca', 'entry', 'pay', 'log', 'notes', 'acts'];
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
  function moreRun(k) { setMore(false); if (k === 'convert') act('convert'); else if (k === 'entry') setDock('entry'); }
  /* ---- طيّ بيانات المستند / الشريط السفلي ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  /* ---- إجراءات تحتاج تأكيدًا (نفس نصوص الصفحة القديمة) ---- */
  function act(k) {
    var cfg = {
      post: { f: '#fPost', t: 'ترحيل الفاتورة {{ $inv->invoice_no }}؟', ok: 'ترحيل', tone: 'info', m: @json($isNs ? 'ترحيل الفاتورة سيُنشئ القيد المحاسبي ولا يمكن التراجع إلا عبر مرتجع. متابعة؟' : 'ترحيل الفاتورة سيُخرج القطع من المخزون ويرحّل القيد المحاسبي، ولا يمكن التراجع إلا عبر مرتجع. متابعة؟') },
      cancel: { f: '#fCancel', t: 'إلغاء المسودة {{ $inv->invoice_no }}؟', ok: 'تأكيد الإلغاء', tone: 'danger', m: 'ستتحول الفاتورة إلى «ملغاة» ولا يمكن إعادتها. لم يُنشأ لها قيد ولم تتأثر القطع.' },
      convert: { f: '#fConvert', t: 'تحويل إلى عميل مسجّل؟', ok: 'تحويل', tone: 'info', m: @json('سيتم إنشاء عميل مسجّل جديد ببيانات الزبون النقدي («'.$inv->walk_in_name.'») وربط هذه الفاتورة به فقط. القيد المحاسبي المُرحَّل (إن وُجد) لن يتأثر إطلاقًا. متابعة؟') }
    }[k];
    var form = cfg && $(cfg.f); if (!form || dlgOpen()) return;
    GkUi.confirm(cfg.m + (k === 'convert' ? '' : ' (' + COUNT + ' ' + UNIT + ' · ' + TOTAL + ' ر.س)'), { ok: cfg.ok, title: cfg.t, tone: cfg.tone }).then(function (yes) {
      if (yes) { $$('button', form).forEach(function (b) { b.disabled = true; }); form.submit(); }
    });
  }
  /* تأكيد حذف المرفق */
  $$('form.dv-unat').forEach(function (f) { f.addEventListener('submit', function (e) { if (f.dataset.ok) return; e.preventDefault(); GkUi.confirm(f.dataset.cfm, { ok: 'حذف', tone: 'danger' }).then(function (y) { if (y) { f.dataset.ok = '1'; f.submit(); } }); }); });
  /* رفع الملف: اختيار ثم إرسال تلقائي */
  var fi = $('#flInput'); if (fi) { $('#flAdd').addEventListener('click', function () { fi.click(); }); fi.addEventListener('change', function () { if (fi.files.length) $('#flForm').submit(); }); }

  /* ---- المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) ---- */
  function favKey() { return 'v2.fav.' + (window.V2 ? V2.ws : ''); }
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'فاتورة بيع {{ $inv->invoice_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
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
    if (e.target.closest('#bMain[data-act=post]')) { act('post'); return; }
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
    if (e.altKey && (c === 'ArrowRight' || c === 'ArrowLeft')) { var a = $(c === 'ArrowRight' ? '#bPrev' : '#bNext'); if (a && a.href) { e.preventDefault(); location.href = a.href; } else { e.preventDefault(); GkUi.toast(c === 'ArrowRight' ? 'هذه أول فاتورة في القائمة' : 'هذه آخر فاتورة في القائمة'); } return; }
    var dm = /^Digit([1-8])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyI') { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.altKey && c === 'KeyD') { e.preventDefault(); setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (e.ctrlKey && c === 'KeyP') { e.preventDefault(); window.open($('#bPrint').href, '_blank'); return; }
    if (e.ctrlKey && !e.shiftKey && k === 'Enter') { var mn = $('#bMain'); if (mn) { e.preventDefault(); if (mn.dataset.act === 'post') act('post'); else location.href = mn.href; } return; }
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
