{{-- عرض فاتورة الشراء (V2 / غيارك): مبني من docs/design-proposals/purchases/show/A-2-show-frame.html (+show-app.js) ومن عرض فاتورة البيع V2.
     نفس بيانات وصلاحيات resources/views/purchase-invoices/show.blade.php (القديمة) + المتغيرات الإضافية من PurchaseInvoiceController@show.
     الدفعات: كل دفعة سند صرف مربوط بالفاتورة (purchase_invoice_payments / PurchasePaymentService)؛ حالة السداد والمدفوع والمتبقي من PurchaseInvoice::paymentSnapshot()
     (الفوري = مسدد، الآجل = مجموع الدفعات الفعّالة، المتبقي = الإجمالي − المرتجعات المُرحّلة − المدفوع، السالب = رصيد دائن). المتغيّرات الإضافية: $payments $canPay $cashAccounts $nextPaymentNo. --}}
@extends('v2.layouts.gk')

@php
    use App\Models\ActivityLog;

    $inv = $purchaseInvoice;
    $draft = $inv->status === 'draft';
    $posted = $inv->status === 'posted';
    $canceled = $inv->status === 'canceled';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';

    $canEdit = current_employee_can_route('purchase-invoices.edit');
    $canCancel = current_employee_can_route('purchase-invoices.cancel');
    $canPost = current_employee_can_route('purchase-invoices.post');
    $canReturn = current_employee_can_route('purchase-returns.create');
    $canJournal = $inv->journalEntry && current_employee_can_route('accounting.journal-entries.index');
    $showEntry = $canJournal && $posted;
    $canVoucher = current_employee_can_route('purchase-vouchers.show');
    $draftEditable = $draft && $canEdit && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, 'draft');
    $postedEditable = $posted && $canEdit && ($canEditPosted ?? false);
    $showEdit = $draftEditable || $postedEditable;

    $chip = ['draft' => ['مسودة', ''], 'posted' => ['مُرحّل', ' dv-chip--ok'], 'canceled' => ['ملغاة', ' dv-chip--err']][$inv->status];
    $psl = ['unpaid' => ['غير مسدد', ''], 'partial' => ['مسدد جزئيًا', ' dv-chip--warnx'], 'paid' => ['مسدد', ' dv-chip--ok']];
    $taxLabels = ['no_tax' => 'بدون ضريبة', 'vat_15' => 'ضريبة 15% غير شامل', 'vat_15_inclusive' => 'ضريبة 15% شامل'];
    $taxShort = ['no_tax' => 'بدون ضريبة', 'vat_15' => 'غير شامل', 'vat_15_inclusive' => 'شامل'];
    $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $itemStatus = ['in_stock' => ['في المخزون', 'in_stock'], 'sold' => ['مباعة', 'sold']];

    $party = $inv->party_type === 'customer' ? $inv->customer : $inv->supplier;
    $cash = $inv->isCashCustomer();
    $kindLabel = $cash ? 'عميل نقدي' : ($inv->party_type === 'customer' ? 'عميل' : 'مورد');
    $voucher = $inv->purchaseVoucher;
    $immediate = $inv->payment_timing === 'immediate';
    $payHow = ($methodLabels[$inv->payment_method] ?? '—').($inv->cashAccount ? ' — '.$inv->cashAccount->name : '');
    $payText = $immediate ? 'فوري — '.$payHow : 'آجل — يُسجَّل على ذمة الطرف';

    [$psKey, $paid, $remaining] = $inv->paymentSnapshot();
    $retTotal = $posted ? $inv->returned_amount : 0.0;
    $over = $remaining < -0.004;
    $partyWord = $inv->party_type === 'customer' ? 'العميل' : 'المورد';
    $canCancelPay = $posted && current_employee_can_route('purchase-invoices.payments.cancel');
    $canPayVoucher = current_employee_can_route('accounting.payment-vouchers.show');
    $payMethodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $payPct = $posted && (float) $inv->total > 0 ? min(100, (int) round(($paid + $retTotal) / (float) $inv->total * 100)) : 0;

    $totalWeight = $inv->lines->sum(fn ($l) => (float) $l->weight_g);
    $createdItems = $inv->lines->filter(fn ($l) => $l->line_type !== 'weight_pool' && $l->jewelry_item_id)->count();
    $returns = $inv->purchaseReturns->sortByDesc('id')->values();
    $returnAmount = fn ($r) => $r->status === 'posted' ? (float) ($r->journalEntry?->lines->sum('debit') ?? 0) : null;
    $linkedCount = ($voucher ? 1 : 0) + $returns->count();
    $movCount = $canceled ? 0 : $movements->count();
    $payRowsCount = $posted ? ($immediate ? 1 : $payments->count()) : 0;
    $cmCount = $comments->count();
    $atCount = $attachments->count();
    $me = current_employee();
    $postedBy = $inv->postedBy;
    $canceledBy = $inv->canceledBy;
    $actionLabels = ActivityLog::ACTION_LABELS + ['purchase_invoice_payment' => 'تسجيل دفعة', 'purchase_invoice_payment_cancel' => 'إلغاء دفعة', 'commented' => 'تعليق', 'attached' => 'إرفاق ملف', 'detached' => 'حذف مرفق', 'posted' => 'ترحيل', 'canceled' => 'إلغاء'];
    $showMain = ($draft && $canPost) || ($posted && $canReturn);
@endphp

@push('head')
<style>
/* ملء ارتفاع الشاشة داخل غلاف V2 (الغلاف لا يحسب شريط المضيف 36px ولا شريط الحالة 20px). */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .dv-sheet .dv-bot{position:static}
[hidden]{display:none!important}
.gk-root .dv-cm{list-style:none;margin:0 0 6px;padding:0}.gk-root .dv-cm li{padding:3px 0;border-bottom:1px solid #e4e7ec}.gk-root .dv-cm p{margin:2px 0 0}.gk-root .dv-cmf{display:flex;gap:6px;align-items:flex-start;margin-top:4px}.gk-root .dv-cmf textarea{flex:1;font:inherit;font-size:12px;border:1px solid #c3c9d3;border-radius:2px;padding:3px 5px}.gk-root .dv-pop h4{margin:4px 0;font-size:12.5px}
.gk-root .dv-nw{white-space:nowrap}.gk-root .dv-end{margin-inline-start:auto}.gk-root .dv-lnk{cursor:pointer}
.gk-root .dv-grid .dv-sd{display:inline-flex;align-items:center;gap:5px}.gk-root .dv-grid .dv-sd i{width:6px;height:6px;border-radius:50%;background:currentColor}
.gk-root .dv-grid .dv-sd.sold{color:#087a55}.gk-root .dv-grid .dv-sd.in_stock{color:#0b45c4}
.gk-root .dv-grid tr.dv-cn td{color:#8a8f99}.gk-root .dv-grid tr.dv-cn td.dv-key,.gk-root .dv-grid tr.dv-cn td .dv-lnk{text-decoration:line-through;color:#8a8f99}
.gk-root .dv-pop h3 .dv-lnk{cursor:pointer}
.gk-root .pm-dlg{width:min(100%,560px);background:var(--c-page);border-radius:22px;box-shadow:0 30px 80px #0b2a864d;padding:24px 24px 20px;display:flex;flex-direction:column;gap:12px;max-height:100%;overflow:auto;outline:none}
.gk-root .pm-dlg h3{margin:0;font-size:17px;color:var(--c-ink)}
.gk-root .pm-lead{margin:0;color:var(--c-muted);font-size:13px;line-height:1.8}
.gk-root .pm-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.gk-root .pm-grid label{display:flex;flex-direction:column;gap:5px;font-size:13px;color:var(--c-muted)}
.gk-root .pm-grid .ui-input{min-height:44px}
.gk-root .pm-warn{background:var(--c-warn-tint);border:1px solid var(--c-warn-line);border-radius:8px;color:var(--c-warn);padding:8px 10px}
.gk-root .pm-err{background:var(--c-danger-tint);border:1px solid var(--c-danger-line);border-radius:8px;color:var(--c-danger);padding:8px 10px}
.gk-root .pm-act{display:flex;gap:10px;margin-top:4px}.gk-root .pm-act .ui-btn{flex:1;min-height:44px;justify-content:center}
.gk-root .dv-mt tr.dv-cn td{color:#8a8f99}.gk-root .dv-mt tr.dv-cn td.n{text-decoration:line-through}
</style>
@endpush

@section('title', 'فاتورة شراء '.$inv->invoice_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المشتريات"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 7h11v9H3z M14 10h4l3 3v3h-7 M7 19.5a1.5 1.5 0 1 0 .01 0 M17 19.5a1.5 1.5 0 1 0 .01 0"></path></svg><span>المشتريات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('purchase-invoices.index') }}" class="cmp-bar__page" id="crList">فواتير الشراء</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>فاتورة شراء</span> <span class="mono dv-no">{{ $inv->invoice_no }}</span> <span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span>@if ($psKey)<span class="dv-chip{{ $psl[$psKey][1] }}">{{ $psl[$psKey][0] }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          @if ($prevInvoiceId)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route('purchase-invoices.show', $prevInvoiceId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextInvoiceId)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route('purchase-invoices.show', $nextInvoiceId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          <a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('purchase-invoices.print', $inv) }}" target="_blank" title="طباعة الفاتورة (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>
          @if ($posted || $showEntry)
            <div class="p2e-menu" id="moreW"><button type="button" class="ui-btn ui-btn--soft dv-b" id="bMore" aria-haspopup="menu" aria-expanded="false">المزيد <i data-ic="chev-down" data-s="12" data-w="2"></i></button>
              <div class="p2e-menu__list" id="moreM" role="menu" aria-label="المزيد" hidden>
                @if ($posted && $createdItems)<button type="button" role="menuitem" data-m="cards" data-href="{{ route('print-cards.index', ['item_ids' => $cardPrintItemIds ?? []]) }}">طباعة كروت القطع ({{ $createdItems }})</button>@endif
                @if ($showEntry)<button type="button" role="menuitem" data-m="entry">القيد المحاسبي <kbd class="p3-kbd" dir="ltr">Alt+3</kbd></button>@endif
                @if ($posted)<button type="button" role="menuitem" data-m="pay">المدفوعات <kbd class="p3-kbd" dir="ltr">Alt+4</kbd></button>@endif
              </div></div>
          @endif
          @if ($draft && $canCancel)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bDel" title="إلغاء المسودة (Del)">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>
          @endif
          @if ($showEdit)
            <a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route('purchase-invoices.edit', $inv) }}" title="{{ $posted ? 'تصحيح الفاتورة وإعادة بناء قيدها وأثرها على المخزون بلا إلغاء ترحيل (F3)' : 'تعديل (F3)' }}"><span>{{ $posted ? 'تعديل الفاتورة المرحّلة' : 'تعديل' }}</span> <kbd class="dv-k" dir="ltr">F3</kbd></a>
          @endif
          @if ($draft && $canPost)
            <button type="button" class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="post" title="ترحيل الفاتورة (Ctrl+Enter)"><span>ترحيل الفاتورة</span> <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @elseif ($posted && $canReturn)
            <a class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="return" href="{{ route('purchase-returns.create', ['invoice_id' => $inv->id]) }}" title="إنشاء مرتجع لهذه الفاتورة (Ctrl+Enter)"><span>إنشاء مرتجع</span> <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></a>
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
    <div class="dv-ban dv-ban--err" role="alert"><span class="dv-ico dv-ico--w">!</span><span><b>تعذّر الترحيل:</b> {{ session('error') ?? $errors->first() }}</span></div>
  @endif
  @if ($draft)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>المسودة:</b> لم تُنشأ منها قطع بالمخزون ولم يُنشأ لها قيد؛ يتم ذلك عند الترحيل.</span></div>
  @elseif ($posted)
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>فاتورة مُرحّلة:</b> أُنشئت قطعها بالمخزون وقيدها. للتصحيح أنشئ مرتجع شراء{{ $postedEditable ? ' أو عدّل الفاتورة.' : '.' }}</span></div>
  @else
    <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>فاتورة ملغاة:</b> أُلغيت وهي مسودة، ولا أثر محاسبي ولا مخزني لها.</span></div>
  @endif
  @if ($voucher)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>من سند الشراء {{ $voucher->voucher_no }}.</b></span>@if ($canVoucher)<a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ route('purchase-vouchers.show', $voucher) }}">فتح السند</a>@endif</div>
  @endif

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات الفاتورة (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات المستند <span class="dv-infos" id="foldS" hidden>{{ $inv->partyName() }} · {{ $fmtDate($inv->invoice_date) }}</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات الفاتورة">
      <div class="dv-v"><span>الطرف المصدر</span><b>
        @if ($cash)
          {{ $inv->walk_in_name ?: 'عميل نقدي' }} <span class="dv-chip dv-chip--warnx">عميل نقدي</span>
        @else
          {{-- لا توجد صفحة عرض للمورد (suppliers.show غير معرّف): الاسم رابط للعملاء فقط --}}
          @if ($party && $inv->party_type === 'customer' && current_employee_can_route('customers.show'))<a class="dv-lnk" href="{{ route('customers.show', $party) }}">{{ $party->name }}</a>@else{{ $party?->name ?? '—' }}@endif
          @if ($party?->number) <small class="mono">{{ $party->number }}</small>@endif<span class="dv-chip">{{ $kindLabel }}</span>
        @endif
      </b></div>
      <div class="dv-v"><span>التاريخ</span><b class="mono">{{ $fmtDate($inv->invoice_date) }}</b></div>
      <div class="dv-v dv-c2"><span>توقيت التسديد</span><b>{{ $immediate ? 'فوري — '.$payHow : 'آجل' }}</b></div>
      <div class="dv-v"><span>وضع الضريبة</span><b>{{ $taxLabels[$inv->tax_mode] ?? $inv->tax_mode }}</b></div>
      <div class="dv-v"><span>مصدر الفاتورة</span><b>@if ($voucher)تحويل من سند شراء @if ($canVoucher)<a class="dv-lnk mono" href="{{ route('purchase-vouchers.show', $voucher) }}">{{ $voucher->voucher_no }}</a>@else<span class="mono">{{ $voucher->voucher_no }}</span>@endif @else إدخال مباشر @endif</b></div>
      <div class="dv-v"><span>أنشأها</span><b>{{ $inv->createdBy->name ?? '—' }}</b></div>
      @unless ($canceled)
        <div class="dv-v"><span>تاريخ الترحيل</span><b class="mono">{{ $fmtDt($inv->posted_at) }}</b></div>
      @endunless
      @if ($cash)
        <div class="dv-v"><span>رقم الجوال</span><b class="mono">{{ $inv->walk_in_phone ?: '—' }}</b></div>
        <div class="dv-v"><span>رقم الهوية</span><b class="mono">{{ $inv->walk_in_identity_number ?: '—' }}</b></div>
        <div class="dv-v"><span>الجنسية</span><b>{{ $inv->walkInNationality->country_name_ar ?? '—' }}</b></div>
        <div class="dv-v"><span>تاريخ الميلاد</span><b class="mono">{{ $fmtDate($inv->walk_in_birth_date) }}</b></div>
      @endif
      @if ($inv->notes)
        <div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $inv->notes }}</b></div>
      @endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="البنود">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th class="dv-pn">كود القطعة</th><th>القطعة</th><th style="width:70px">العيار</th><th class="n" style="width:90px">الوزن (جم)</th><th style="width:110px">النقاء / اللون</th><th class="n" style="width:100px">التكلفة</th><th class="n" style="width:100px">سعر البيع</th><th style="width:130px">حالة القطعة</th></tr></thead>
        <tbody>
        @foreach ($inv->lines as $line)
          @php
            $pool = $line->line_type === 'weight_pool';
            $item = $line->jewelryItem;
            $pc = collect([$line->purity, $line->color])->filter()->implode(' / ');
          @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" @if (! $pool && $item) data-href="{{ route('items.show', $item) }}" @endif class="{{ $loop->first ? 'sel' : '' }}{{ $canceled ? ' dv-cn' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            @if ($pool)
              <td class="dv-pn">ذهب بالوزن</td>
              <td class="dv-nm">{{ filled($line->name) ? $line->name : ($line->category->name ?? '—') }} <span class="erp-sub">{{ $line->category->name ?? '—' }} — مستودع: {{ $line->warehouse->name ?? '—' }}</span></td>
            @else
              <td class="dv-pn mono">@if ($item)<a class="dv-lnk" href="{{ route('items.show', $item) }}">{{ $item->item_code }}</a>@else<span class="dv-dim">لم تُنشأ بعد</span>@endif</td>
              <td class="dv-nm">{{ $line->name ?: ($line->category->name ?? '—') }} <span class="erp-sub">{{ $line->category->name ?? '—' }}</span></td>
            @endif
            <td class="mono">{{ $line->karat ?: '—' }}</td>
            <td class="n mono">{{ number_format((float) $line->weight_g, 3) }}</td>
            <td>@if ($pc){{ $pc }}@else<span class="dv-dim">—</span>@endif</td>
            <td class="n mono">{{ $fmt($line->cost) }}</td>
            <td class="n mono dv-key">@if ($pool)<span class="dv-dim">—</span>@else{{ $fmt($line->sell_price) }}@endif</td>
            @if ($pool)
              <td class="dv-dim">رصيد الوزن بالمستودع</td>
            @else
              @php $st = $item ? ($itemStatus[$item->status] ?? null) : null; @endphp
              <td>@if ($st)<span class="dv-sd {{ $st[1] }}"><i></i>{{ $st[0] }}</span>@elseif ($item){{ $item->statusLabel() }}@else<span class="dv-dim">—</span>@endif</td>
            @endif
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $inv->lines->count() }} سطر · الوزن {{ number_format($totalWeight, 3) }} جم</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">للقراءة فقط · Enter يفتح بطاقة القطعة</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل الفاتورة" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+1">المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></button>
        @unless ($draft || $canceled)<button type="button" class="dv-dk" data-dk="moves" id="dk-moves" aria-expanded="false" title="Alt+2">حركات المخزون <span class="dv-n">{{ $movCount }}</span></button>@endunless
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        @if ($showEntry)<button type="button" class="dv-dk" data-dk="entry" id="dk-entry" aria-expanded="false" title="Alt+3">القيد المحاسبي</button>@endif
        @if ($posted)<button type="button" class="dv-dk" data-dk="pay" id="dk-pay" aria-expanded="false" title="Alt+4">المدفوعات المسجّلة <span class="dv-n">{{ $payRowsCount }}</span></button>@endif
        <button type="button" class="dv-dk" data-dk="log" id="dk-log" aria-expanded="false" title="Alt+5">سجل المستند</button>
      </div>
      <div class="dv-dock__g dv-dock__g--l">
        <button type="button" class="dv-dk" data-dk="notes" id="dk-notes" aria-expanded="false" title="Alt+6">التعليقات والمرفقات <span class="dv-n">{{ $cmCount + $atCount }}</span></button>
        <button type="button" class="dv-dk" data-dk="acts" id="dk-acts" aria-expanded="false" title="Alt+7">سجل الأنشطة <span class="dv-n">{{ $activity->count() }}</span></button>
      </div>

      <section class="dv-gb dv-pop dv-pop--r" id="pop-linked" hidden aria-label="المستندات المرتبطة">
        <h3>المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></h3>
        @if ($linkedCount)
          <table class="dv-mt"><tbody>
            @if ($voucher)
              <tr><td>@if ($canVoucher)<a class="dv-lnk mono" href="{{ route('purchase-vouchers.show', $voucher) }}">{{ $voucher->voucher_no }}</a>@else<span class="mono">{{ $voucher->voucher_no }}</span>@endif</td><td class="dv-dim">سند شراء (المصدر) · <bdi class="mono">{{ $fmtDate($voucher->voucher_date ?? $voucher->created_at) }}</bdi></td><td class="n mono"></td></tr>
            @endif
            @foreach ($returns as $r)
              <tr><td><a class="dv-lnk mono" href="{{ route('purchase-returns.show', $r) }}">{{ $r->return_no }}</a></td><td class="dv-dim">مرتجع شراء · {{ $r->status === 'posted' ? 'مرحّل' : ($r->status === 'canceled' ? 'ملغى' : 'مسودة') }} · <bdi class="mono">{{ $fmtDate($r->return_date) }}</bdi></td><td class="n mono">@if (($ra = $returnAmount($r)) !== null){{ $fmt($ra) }}@endif</td></tr>
            @endforeach
          </tbody></table>
        @else
          <p class="dv-none">لا توجد مستندات مرتبطة بهذه الفاتورة.</p>
        @endif
      </section>

      @unless ($draft || $canceled)
      <section class="dv-gb dv-pop dv-pop--r dv-sf" id="pop-moves" hidden aria-label="حركات المخزون">
        <h3>حركات المخزون <span class="dv-n">{{ $movCount }}</span></h3>
        @if ($movements->isEmpty())
          <p class="dv-none">لا حركات مخزون مسجّلة لهذه الفاتورة.</p>
        @else
          <table class="dv-mt"><thead><tr><th>النوع</th><th>القطعة</th><th>المستودع</th><th class="n">الكمية</th></tr></thead><tbody>
            @foreach ($movements as $m)
              <tr><td>{{ $m['type'] }}</td><td>{{ $m['name'] }}</td><td><span class="erp-code">{{ $m['warehouse'] }}</span></td><td class="n mono">{{ $m['qty'] }}</td></tr>
            @endforeach
          </tbody></table>
        @endif
      </section>
      @endunless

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

      @if ($posted)
      <section class="dv-gb dv-pop dv-pop--m dv-pop--wide" id="pop-pay" hidden aria-label="المدفوعات المسجّلة">
        <h3>المدفوعات المسجّلة <span class="dv-n">{{ $payRowsCount }}</span>@if ($canPay) <button type="button" class="ui-btn ui-btn--soft ui-btn--sm dv-end" data-payopen>تسجيل دفعة</button>@endif</h3>
        @if ($immediate)
          <table class="dv-mt"><thead><tr><th>التاريخ</th><th>سند الصرف</th><th>الطريقة والحساب</th><th>سجّلها</th><th class="n">المبلغ</th></tr></thead><tbody>
            <tr><td class="mono">{{ $fmtDate($inv->posted_at ?? $inv->invoice_date) }}</td><td><span class="dv-dim">دفع عند الترحيل</span></td><td class="dv-dim">{{ $payHow }}</td><td>{{ $postedBy->name ?? ($inv->createdBy->name ?? '—') }}</td><td class="n mono">{{ $fmt($paid) }}</td></tr>
            <tr class="tf"><td colspan="4">إجمالي المدفوع — {{ $remaining < -0.004 ? 'رصيد دائن للمورد '.$fmt(-$remaining) : 'المتبقي '.$fmt($remaining) }}@if ($retTotal > 0) (بعد مرتجعات {{ $fmt($retTotal) }})@endif</td><td class="n mono">{{ $fmt($paid) }}</td></tr>
          </tbody></table>
        @elseif ($payments->isEmpty())
          <p class="dv-none">لا توجد دفعات مسجّلة لهذه الفاتورة الآجلة بعد.</p>
        @else
          <table class="dv-mt" id="payTbl"><thead><tr><th>التاريخ</th><th>سند الصرف</th><th>الطريقة والحساب</th><th>سجّلها</th><th class="n">المبلغ</th>@if ($canCancelPay)<th></th>@endif</tr></thead><tbody>
            @foreach ($payments as $p)
              @php $pv = $p->paymentVoucher; @endphp
              <tr data-pay="{{ $p->id }}"{!! $p->isCanceled() ? ' class="dv-cn"' : '' !!}>
                <td class="mono">{{ $fmtDate($p->payment_date) }}</td>
                <td>@if ($canPayVoucher && $pv)<a class="dv-lnk mono" href="{{ route('accounting.payment-vouchers.show', $pv) }}">{{ $pv->voucher_no }}</a>@else<span class="mono">{{ $pv->voucher_no ?? '—' }}</span>@endif
                  @if ($p->isCanceled())<span class="dv-chip dv-chip--err">ملغاة</span> <small class="dv-dim">{{ $fmtDt($p->canceled_at) }}@if ($p->reversalReceiptVoucher) · عكس بسند قبض <bdi class="mono">{{ $p->reversalReceiptVoucher->voucher_no }}</bdi>@endif</small>@endif</td>
                <td class="dv-dim">{{ ($payMethodLabels[$pv->method ?? ''] ?? '—').($pv?->cashAccount ? ' — '.$pv->cashAccount->name : '') }}</td>
                <td>{{ $p->createdBy->name ?? '—' }}</td>
                <td class="n mono">{{ $fmt($p->amount) }}</td>
                @if ($canCancelPay)<td class="n">@unless ($p->isCanceled())<button type="button" class="ui-btn ui-btn--plain ui-btn--sm" data-payc="{{ $p->id }}" data-no="{{ $pv->voucher_no ?? '' }}" data-amt="{{ $fmt($p->amount) }}" data-url="{{ route('purchase-invoices.payments.cancel', [$inv, $p]) }}">إلغاء</button>@endunless</td>@endif
              </tr>
            @endforeach
            <tr class="tf"><td colspan="4">إجمالي المدفوع — {{ $over ? 'رصيد دائن لل'.($inv->party_type === 'customer' ? 'عميل' : 'مورد').' '.$fmt(-$remaining) : 'المتبقي '.$fmt($remaining) }}@if ($retTotal > 0) (بعد مرتجعات {{ $fmt($retTotal) }})@endif</td><td class="n mono">{{ $fmt($paid) }}</td>@if ($canCancelPay)<td></td>@endif</tr>
          </tbody></table>
        @endif
        <p class="dv-note">كل دفعة = سند صرف مربوط بالفاتورة (جدول وسيط purchase_invoice_payments)؛ قيدها من قيد السند فتظهر بكشف الطرف دون ازدواج، وإلغاؤها بسند قبض عكسي. المتبقي = الإجمالي − المرتجعات المرحّلة − المدفوع، وإن صار سالبًا يظهر «رصيد دائن لل{{ $inv->party_type === 'customer' ? 'عميل' : 'مورد' }}».</p>
      </section>
      @endif

      <section class="dv-gb dv-pop dv-pop--m dv-sf" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! $draft ? ' class="is-now"' : '' !!}><span>أُنشئت المسودة <small class="mono">{{ $inv->invoice_no }}</small><small>بواسطة {{ $inv->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->created_at) }}</time></li>
          @php
            $payEvents = collect();
            foreach ($payments as $p) {
                $payEvents->push(['at' => $p->created_at, 'k' => 'add', 'p' => $p]);
                if ($p->isCanceled()) { $payEvents->push(['at' => $p->canceled_at, 'k' => 'cancel', 'p' => $p]); }
            }
            $payEvents = $payEvents->sortBy(fn ($e) => $e['at']?->timestamp)->values();
          @endphp
          @if ($inv->posted_at)
            <li{!! $payEvents->isEmpty() ? ' class="is-now"' : '' !!}><span>رُحّلت الفاتورة وأُنشئت قطعها وقيدها<small>بواسطة {{ $postedBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->posted_at) }}</time></li>
          @endif
          @foreach ($payEvents as $ev)
            @php $p = $ev['p']; @endphp
            @if ($ev['k'] === 'add')
              <li{!! $loop->last ? ' class="is-now"' : '' !!}><span>سُجّلت دفعة <b class="mono">{{ $fmt($p->amount) }}</b> بسند الصرف <small class="mono">{{ $p->paymentVoucher->voucher_no ?? '—' }}</small><small>بواسطة {{ $p->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($ev['at']) }}</time></li>
            @else
              <li{!! $loop->last ? ' class="is-now"' : '' !!}><span>أُلغيت دفعة <b class="mono">{{ $fmt($p->amount) }}</b> (سند <bdi class="mono">{{ $p->paymentVoucher->voucher_no ?? '—' }}</bdi>) بسند قبض عكسي<small>بواسطة {{ $p->canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($ev['at']) }}</time></li>
            @endif
          @endforeach
          @if ($canceled)
            <li class="is-now"><span>أُلغيت الفاتورة وهي مسودة<small>بواسطة {{ $canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->canceled_at) }}</time></li>
          @endif
        </ul>
      </section>

      <section class="dv-gb dv-pop dv-pop--l dv-sf" id="pop-notes" hidden aria-label="التعليقات والمرفقات">
        <h3>التعليقات والمرفقات <span class="dv-n">{{ $cmCount + $atCount }}</span></h3>
        <div class="p56t-panels">
          <div class="p56t-panels__main">
            <h4>التعليقات <span class="dv-n">{{ $cmCount }}</span></h4>
            @if ($cmCount)
              <ul class="dv-cm">@foreach ($comments as $c)<li><b>{{ $c->employee->name ?? '—' }}</b> <time class="mono">{{ $fmtDt($c->created_at) }}</time><p>{{ $c->body }}</p></li>@endforeach</ul>
            @else
              <p class="dv-none">لا تعليقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('purchase-invoices.comment', $inv) }}" class="dv-cmf">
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
                  <li><a class="dv-lnk" href="{{ route('purchase-invoices.attachment', [$inv, $a]) }}">{{ $a->original_name }}</a> <small class="dv-dim mono">{{ number_format($a->size / 1024, 0) }} ك.ب · {{ $fmtDate($a->created_at) }} · {{ $a->employee->name ?? '—' }}</small>
                    @if (($me && $a->employee_id === $me->id) || ($me && $me->is_admin))
                      <form method="POST" action="{{ route('purchase-invoices.unattach', [$inv, $a]) }}" class="dv-unat" style="display:inline" data-cfm="حذف المرفق «{{ $a->original_name }}»؟">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--plain ui-btn--sm">حذف</button></form>
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              <p class="dv-none">لا مرفقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('purchase-invoices.attach', $inv) }}" enctype="multipart/form-data" id="flForm">
              @csrf
              <input type="file" name="file" id="flInput" hidden accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.docx,.doc,.csv,.txt">
              <button type="button" class="ui-btn ui-btn--soft ui-btn--sm" id="flAdd">إرفاق ملف</button>
            </form>
          </div>
        </div>
      </section>

      <section class="dv-gb dv-pop dv-pop--l dv-sf" id="pop-acts" hidden aria-label="سجل الأنشطة">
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
      @if ($canceled)
        <div class="dv-pay" data-fold>
      @else
        <div class="dv-pay" data-fold><span class="dv-pay__t">التسديد</span><div class="dv-pay__s"><span>{{ $payText }}</span></div>
        @if ($posted)
          @if ($retTotal > 0)<div class="dv-kv"><label>المرتجعات</label><div class="dv-in mono">{{ $fmt($retTotal) }}</div></div>@endif
          <div class="dv-kv"><label>المدفوع</label><div class="dv-in mono">{{ $fmt($paid) }}</div></div>
          <div class="dv-kv"><label>{{ $remaining < -0.004 ? 'رصيد دائن لل'.($inv->party_type === 'customer' ? 'عميل' : 'مورد').' (زيادة دفع)' : 'المتبقي لل'.($inv->party_type === 'customer' ? 'عميل' : 'مورد') }}</label><div class="dv-in {{ $remaining < -0.004 ? 'dv-in--ok' : 'dv-in--rem' }} mono">{{ $fmt(abs($remaining)) }}</div></div>
          <div class="dv-kv"><label>نسبة السداد</label><div class="dv-in mono" style="min-width:120px;background:linear-gradient(to left,var(--c-tint) {{ $payPct }}%,transparent {{ $payPct }}%)">{{ $payPct }}%</div></div>
          @if ($canPay)<button type="button" class="ui-btn ui-btn--primary ui-btn--sm" id="bPay" title="تسجيل دفعة لل{{ $partyWord === 'العميل' ? 'عميل' : 'مورد' }} عبر سند صرف">تسجيل دفعة</button>@endif
        @endif
      @endif
      </div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>عدد القطع</span><b class="mono">{{ $inv->lines->count() }}</b></div><div><span>المجموع الفرعي</span><b class="mono">{{ $fmt($inv->subtotal) }}</b></div><div><span>ضريبة المدخلات ({{ $taxShort[$inv->tax_mode] ?? '—' }})</span><b class="mono">{{ $fmt($inv->tax_amount) }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>الإجمالي</span><b class="mono">{{ $fmt($inv->total) }} <small>ر.س</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords((float) $inv->total) }}</p></div>
    </div>
  </div>
</div>

{{-- نماذج الإجراءات (تُرسَل بعد تأكيد GkUi.confirm) --}}
@if ($draft)
  @if ($canPost)<form id="fPost" method="POST" action="{{ route('purchase-invoices.post', $inv) }}" hidden>@csrf @method('PATCH')</form>@endif
  @if ($canCancel)<form id="fCancel" method="POST" action="{{ route('purchase-invoices.cancel', $inv) }}" hidden>@csrf @method('PATCH')</form>@endif
@endif

@if ($canPay)
{{-- مودال تسجيل دفعة (التصميم A-2: q-over-1366.png): يُرسَل بـfetch إلى purchase-invoices.payments.store مع idempotency_key --}}
<div id="payScrim" hidden style="position:fixed;inset:0;z-index:70;background:var(--c-scrim);display:grid;place-items:center;padding:18px" role="presentation">
  <form class="erp-dialog pm-dlg" id="payForm" role="dialog" aria-modal="true" aria-labelledby="payT" autocomplete="off" novalidate>
    <h3 id="payT">تسجيل دفعة لل{{ $inv->party_type === 'customer' ? 'عميل' : 'مورد' }} — <span class="mono">{{ $inv->invoice_no }}</span></h3>
    <p class="pm-lead">المتبقي على الفاتورة <b class="mono">{{ $fmt($remaining) }} ر.س</b>@if ($retTotal > 0 || $paid > 0) (الإجمالي {{ $fmt($inv->total) }}@if ($retTotal > 0) − مرتجعات {{ $fmt($retTotal) }}@endif − مدفوع {{ $fmt($paid) }})@endif. تُسجَّل الدفعة <b>عبر سند صرف</b> جديد <span class="mono" id="payNo">{{ $nextPaymentNo }}</span> يُربط بهذه الفاتورة، وقيده هو قيد الدفعة (مدين ذمم {{ $inv->party_type === 'customer' ? 'العملاء' : 'الموردين' }}، دائن الصندوق/البنك).</p>
    <div class="pm-grid">
      <label>المبلغ<input id="payAmt" name="amount" class="ui-input" inputmode="decimal" dir="ltr" value="{{ $remaining > 0.004 ? number_format($remaining, 2, '.', '') : '' }}" required></label>
      <label>التاريخ<input id="payDate" name="payment_date" type="date" class="ui-input" dir="ltr" value="{{ now()->toDateString() }}" min="{{ $inv->invoice_date->toDateString() }}" required></label>
      <label>الطريقة<select id="payMethod" name="method" class="ui-input"><option value="cash">نقدًا</option><option value="transfer">تحويل بنكي</option><option value="card">شبكة</option></select></label>
      <label>الحساب<select id="payCash" name="cash_account_id" class="ui-input" required>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}">{{ $ca->name }}</option>@endforeach</select></label>
    </div>
    <p id="payOver" class="dv-note pm-warn" hidden></p>
    <p id="payErr" class="dv-note pm-err" role="alert" hidden></p>
    <div class="pm-act"><button type="submit" class="ui-btn ui-btn--primary" id="payOk">تسجيل الدفعة <kbd class="dv-k" dir="ltr">Enter</kbd></button><button type="button" class="ui-btn ui-btn--plain" id="payNo2">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>
  @if ($showEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($draft && $canPost)<span><kbd dir="ltr">Ctrl+Enter</kbd> ترحيل</span>@endif
  @if ($posted && $canReturn)<span><kbd dir="ltr">Ctrl+Enter</kbd> إنشاء مرتجع</span>@endif
  @if ($draft && $canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين البنود</span>
  <span><kbd dir="ltr">Alt+1…7</kbd> اللوحات</span>
  <span><kbd dir="ltr">Alt+→</kbd> / <kbd dir="ltr">Alt+←</kbd> السابق والتالي</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var LIST = @json(route('purchase-invoices.index'));
  var COUNT = {{ $inv->lines->count() }}, TOTAL = @json($fmt($inv->total));
  var DK = ['linked', 'moves', 'entry', 'pay', 'log', 'notes', 'acts'];
  var sel = 0, dock = null, moreOpen = false, moreHl = 0;
  var dlgOpen = function () { return (window.GkUi && GkUi.dialogOpen()) || (typeof payIsOpen === 'function' && payIsOpen()); };

  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif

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
  function moreRun(b) { setMore(false); if (!b) return; if (b.dataset.m === 'cards') location.href = b.dataset.href; else if (b.dataset.m === 'entry') setDock('entry'); else if (b.dataset.m === 'pay') setDock('pay'); }
  /* ---- طيّ بيانات المستند / الشريط السفلي ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  /* ---- إجراءات تحتاج تأكيدًا (نفس نصوص الصفحة القديمة) ---- */
  function act(k) {
    var cfg = {
      post: { f: '#fPost', t: 'ترحيل الفاتورة {{ $inv->invoice_no }}؟', ok: 'ترحيل', tone: 'info', m: 'ترحيل الفاتورة سينشئ القطع بالمخزون ويرحّل القيد المحاسبي، ولا يمكن التراجع إلا عبر مرتجع. متابعة؟' },
      cancel: { f: '#fCancel', t: 'إلغاء المسودة {{ $inv->invoice_no }}؟', ok: 'تأكيد الإلغاء', tone: 'danger', m: 'ستتحول الفاتورة إلى «ملغاة» ولا يمكن إعادتها. لم تُنشأ لها قطع ولم يُنشأ لها قيد.' }
    }[k];
    var form = cfg && $(cfg.f); if (!form || dlgOpen()) return;
    GkUi.confirm(cfg.m + ' (' + COUNT + ' سطر · ' + TOTAL + ' ر.س)', { ok: cfg.ok, title: cfg.t, tone: cfg.tone }).then(function (yes) {
      if (yes) { $$('button', form).forEach(function (b) { b.disabled = true; }); form.submit(); }
    });
  }
  /* تأكيد حذف المرفق */
  $$('form.dv-unat').forEach(function (f) { f.addEventListener('submit', function (e) { if (f.dataset.ok) return; e.preventDefault(); GkUi.confirm(f.dataset.cfm, { ok: 'حذف', tone: 'danger' }).then(function (y) { if (y) { f.dataset.ok = '1'; f.submit(); } }); }); });
  /* رفع الملف: اختيار ثم إرسال تلقائي */
  var fi = $('#flInput'); if (fi) { $('#flAdd').addEventListener('click', function () { fi.click(); }); fi.addEventListener('change', function () { if (fi.files.length) $('#flForm').submit(); }); }

  /* ---- الدفعات: مودال تسجيل دفعة + إلغاء دفعة (fetch JSON → PurchaseInvoicePaymentController) ---- */
  var CSRF = @json(csrf_token()), REMAINING = {{ json_encode((float) $remaining) }}, PARTY = @json($inv->party_type === 'customer' ? 'للعميل' : 'للمورد');
  var fmtN = function (n) { return (Math.round(n * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  try { var pt = sessionStorage.getItem('pi.toast'); if (pt) { sessionStorage.setItem('pi.toast', ''); GkUi.toast(pt, 3200); } } catch (e) {}
  function post(url, method, body) {
    return fetch(url, { method: method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' }, body: body ? JSON.stringify(body) : null, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
  }
  function errText(res) {
    var j = res.j || {}, e = j.errors ? j.errors[Object.keys(j.errors)[0]] : null;
    return (e && e[0]) || j.message || (res.status === 419 ? 'انتهت الجلسة؛ أعد تحميل الصفحة.' : res.status === 403 ? 'ليس لديك صلاحية لهذا الإجراء.' : 'تعذّر تنفيذ العملية.');
  }
  function done(msg) { try { sessionStorage.setItem('pi.toast', msg); } catch (e) {} location.hash = 'pay'; location.reload(); }

  var payScrim = $('#payScrim'), payKey = null, payBusy = false;
  function payIsOpen() { return !!payScrim && !payScrim.hidden; }
  function payCheck() {
    var v = parseFloat(($('#payAmt').value || '').replace(/,/g, '')) || 0, o = $('#payOver');
    if (v > REMAINING + 0.004) {
      o.hidden = false;
      o.textContent = 'المبلغ أكبر من المتبقي بـ ' + fmtN(v - Math.max(REMAINING, 0)) + ' ر.س: يُسمح بذلك، ويصير المتبقي رصيدًا دائنًا ' + PARTY + ' ' + fmtN(v - REMAINING) + ' ر.س (ذمة مدينة على ' + (PARTY === 'للعميل' ? 'العميل' : 'المورد') + ' تُسوّى بفاتورة أو مرتجع لاحق).';
    } else o.hidden = true;
  }
  function payOpen() {
    if (!payScrim || dlgOpen()) return;
    setMore(false); if (dock) setDock(dock);
    payKey = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2);
    $('#payErr').hidden = true; payBusy = false; $('#payOk').disabled = false;
    payScrim.hidden = false; payCheck(); $('#payAmt').focus(); $('#payAmt').select();
  }
  function payClose() { if (!payScrim) return; payScrim.hidden = true; var b = $('#bPay'); if (b) b.focus(); }
  if (payScrim) {
    $('#payAmt').addEventListener('input', payCheck);
    $('#payNo2').addEventListener('click', payClose);
    payScrim.addEventListener('mousedown', function (e) { if (e.target === payScrim) payClose(); });
    payScrim.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); payClose(); }
      else if (e.key === 'Enter' && e.ctrlKey) { e.preventDefault(); e.stopPropagation(); $('#payForm').requestSubmit(); }
      else if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); e.stopPropagation(); $('#payForm').requestSubmit(); }
      else e.stopPropagation();
    });
    $('#payForm').addEventListener('submit', function (e) {
      e.preventDefault(); if (payBusy) return;
      var er = $('#payErr'), amt = parseFloat(($('#payAmt').value || '').replace(/,/g, ''));
      if (!(amt > 0)) { er.textContent = 'أدخل مبلغًا أكبر من صفر.'; er.hidden = false; $('#payAmt').focus(); return; }
      if (!$('#payCash').value) { er.textContent = 'اختر الصندوق/الحساب.'; er.hidden = false; return; }
      er.hidden = true; payBusy = true; $('#payOk').disabled = true;
      post(@json(route('purchase-invoices.payments.store', $inv)), 'POST', { amount: amt, payment_date: $('#payDate').value, method: $('#payMethod').value, cash_account_id: $('#payCash').value, idempotency_key: payKey })
        .then(function (res) {
          if (res.ok) { done(res.j.message || 'سُجّلت الدفعة.'); return; }
          payBusy = false; $('#payOk').disabled = false; er.textContent = errText(res); er.hidden = false;
        }).catch(function () { payBusy = false; $('#payOk').disabled = false; er.textContent = 'تعذّر الاتصال بالخادم.'; er.hidden = false; });
    });
  }
  $$('[data-payopen]').forEach(function (b) { b.addEventListener('click', payOpen); });
  var bPay = $('#bPay'); if (bPay) bPay.addEventListener('click', payOpen);

  $$('[data-payc]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (dlgOpen()) return;
      GkUi.confirm('سيُلغى سند الصرف ' + b.dataset.no + ' (' + b.dataset.amt + ' ر.س) بسند قبض عكسي بتاريخ اليوم، ويعود المبلغ إلى المتبقي. لا يمكن التراجع عن الإلغاء. متابعة؟', { ok: 'إلغاء الدفعة', title: 'إلغاء الدفعة؟', tone: 'danger' }).then(function (yes) {
        if (!yes) return; b.disabled = true;
        post(b.dataset.url, 'PATCH', {}).then(function (res) {
          if (res.ok) done(res.j.message || 'أُلغيت الدفعة.');
          else { b.disabled = false; GkUi.toast(errText(res), 4200); }
        }).catch(function () { b.disabled = false; GkUi.toast('تعذّر الاتصال بالخادم.', 3000); });
      });
    });
  });

  /* ---- المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) ---- */
  function favKey() { return 'v2.fav.' + (window.V2 ? V2.ws : ''); }
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'فاتورة شراء {{ $inv->invoice_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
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
    var m = e.target.closest('#moreM button'); if (m) { moreRun(m); return; }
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
    var dm = /^Digit([1-7])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyI') { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.altKey && c === 'KeyD') { e.preventDefault(); setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (e.ctrlKey && c === 'KeyP') { e.preventDefault(); window.open($('#bPrint').href, '_blank'); return; }
    if (e.ctrlKey && !e.shiftKey && k === 'Enter') { var mn = $('#bMain'); if (mn) { e.preventDefault(); if (mn.dataset.act === 'post') act('post'); else location.href = mn.href; } return; }
    if (c === 'F3') { var ed = $('#bEdit'); if (ed) { e.preventDefault(); location.href = ed.href; } return; }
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
});
</script>
@endpush
