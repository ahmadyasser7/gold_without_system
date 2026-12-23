{{-- عرض سند العرض (V2 / غيارك): مبني من docs/design-proposals/offer-vouchers/show/A-2-show-frame.html (+show-app.js) ومن عرض فاتورة الشراء V2.
     نفس بيانات وصلاحيات resources/views/offer-vouchers/show.blade.php (القديمة) + المتغيرات الإضافية من OfferVoucherController@show.
     السند دائمًا آجل: لا دفعات ولا ضريبة؛ التسوية لاحقًا بسند صرف أو بمرتجع عرض. الأسطر غنية: لوحة تفاصيل قابلة للطي بكل سطر (Space). --}}
@extends('v2.layouts.gk')

@php
    use App\Models\ActivityLog;

    $inv = $offerVoucher;
    $draft = $inv->status === 'draft';
    $posted = $inv->status === 'posted';
    $canceled = $inv->status === 'canceled';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';

    $canEdit = current_employee_can_route('offer-vouchers.edit');
    $canCancel = current_employee_can_route('offer-vouchers.cancel');
    $canPost = current_employee_can_route('offer-vouchers.post');
    $canReturn = current_employee_can_route('offer-returns.create');
    $canJournal = $inv->journalEntry && current_employee_can_route('accounting.journal-entries.index');
    $showEntry = $canJournal && $posted;
    $draftEditable = $draft && $canEdit && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_OFFER, 'draft');
    $postedEditable = $posted && $canEdit && ($canEditPosted ?? false);
    $showEdit = $draftEditable || $postedEditable;

    $chip = ['draft' => ['مسودة', ''], 'posted' => ['مُرحّل', ' dv-chip--ok'], 'canceled' => ['ملغى', ' dv-chip--err']][$inv->status];
    $itemStatus = ['in_stock' => ['في المخزون', 'in_stock'], 'sold' => ['مباعة', 'sold'], 'returned' => ['مرتجعة', 'returned']];
    $condLabel = ['new' => 'جديد', 'used' => 'مستعمل'];

    $party = $inv->party_type === 'customer' ? $inv->customer : $inv->supplier;
    $kindLabel = $inv->party_type === 'customer' ? 'عميل' : 'مورد';

    $totalWeight = $inv->lines->sum(fn ($l) => (float) $l->weight_g);
    $createdItems = $inv->lines->filter(fn ($l) => $l->line_type !== 'weight_pool' && $l->jewelry_item_id)->count();
    $returns = $inv->offerReturns->sortByDesc('id')->values();
    $returnAmount = fn ($r) => $r->status === 'posted' ? (float) ($r->journalEntry?->lines->sum('debit') ?? 0) : null;
    $linkedCount = $returns->count();
    $movCount = $canceled ? 0 : $movements->count();
    $cmCount = $comments->count();
    $atCount = $attachments->count();
    $me = current_employee();
    $postedBy = $inv->postedBy;
    $canceledBy = $inv->canceledBy;
    $actionLabels = ActivityLog::ACTION_LABELS + ['commented' => 'تعليق', 'attached' => 'إرفاق ملف', 'detached' => 'حذف مرفق', 'posted' => 'ترحيل', 'canceled' => 'إلغاء'];
    $openAll = $draft && $inv->lines->count() <= 10;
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
.gk-root .dv-grid .dv-tg2{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border:1px solid #c3c9d3;border-radius:2px;background:#fff;color:#475569;cursor:pointer;font-size:10px;padding:0;vertical-align:middle}
.gk-root .dv-grid .dv-tg2[aria-expanded=true]{background:#fff0e0;border-color:#b4540a;color:#b4540a}
.gk-root .dv-grid tr.dv-dr>td{background:#fbfaf8;padding:6px 12px 8px;border-bottom:1px solid #e4e7ec}
.gk-root .dv-dp{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px 18px}
.gk-root .dv-dp .dv-dpf span{display:block;font-size:11px;color:var(--c-muted)}.gk-root .dv-dp .dv-dpf b{font-weight:600;font-size:12px}
.gk-root .dv-dp .dv-dpf--w{grid-column:span 2}
.gk-root .dv-dpimg{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.gk-root .dv-dpimg a{display:inline-block;width:42px;height:42px;border:1px solid #d5d9e0;border-radius:3px;overflow:hidden;background:#f1ece4}.gk-root .dv-dpimg img{width:100%;height:100%;object-fit:cover;display:block}
.gk-root .dv-dpv{display:flex;flex-wrap:wrap;gap:4px}.gk-root .dv-dpv em{font-style:normal;background:#eceff4;border-radius:2px;padding:0 6px;font-size:11.5px;line-height:18px}
.gk-root .dv-cd{display:inline-block;padding:0 5px;border-radius:2px;font-size:11.5px;line-height:16px;background:#e6f3ec;color:#087a55}.gk-root .dv-cd.used{background:#fff0cc;color:#7a4a00}
.gk-root .dv-grid .dv-sd.returned{color:#b4540a}
.gk-root .dv-mt tr.dv-cn td{color:#8a8f99}.gk-root .dv-mt tr.dv-cn td.n{text-decoration:line-through}
</style>
@endpush

@section('title', 'سند عرض '.$inv->voucher_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b4540a" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="العروض"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 7h11v9H3z M14 10h4l3 3v3h-7 M7 19.5a1.5 1.5 0 1 0 .01 0 M17 19.5a1.5 1.5 0 1 0 .01 0"></path></svg><span>العروض</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('offer-vouchers.index') }}" class="cmp-bar__page" id="crList">سندات العرض</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>سند عرض</span> <span class="mono dv-no">{{ $inv->voucher_no }}</span> <span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          @if ($prevVoucherId)
            <a class="ui-btn ui-btn--soft dv-b" id="bPrev" href="{{ route('offer-vouchers.show', $prevVoucherId) }}" title="السابق (Alt+→)">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bPrev" aria-disabled="true">السابق <kbd class="dv-k" dir="ltr">Alt+→</kbd></span>
          @endif
          @if ($nextVoucherId)
            <a class="ui-btn ui-btn--soft dv-b" id="bNext" href="{{ route('offer-vouchers.show', $nextVoucherId) }}" title="التالي (Alt+←)">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></a>
          @else
            <span class="ui-btn ui-btn--soft dv-b dv-dis" id="bNext" aria-disabled="true">التالي <kbd class="dv-k" dir="ltr">Alt+←</kbd></span>
          @endif
          <span class="dv-sep" aria-hidden="true"></span>
          <a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('offer-vouchers.print', $inv) }}" target="_blank" title="طباعة السند (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>
          @if (($posted && $createdItems) || $showEntry)
            <div class="p2e-menu" id="moreW"><button type="button" class="ui-btn ui-btn--soft dv-b" id="bMore" aria-haspopup="menu" aria-expanded="false">المزيد <i data-ic="chev-down" data-s="12" data-w="2"></i></button>
              <div class="p2e-menu__list" id="moreM" role="menu" aria-label="المزيد" hidden>
                @if ($posted && $createdItems)<button type="button" role="menuitem" data-m="cards" data-href="{{ route('print-cards.index', ['item_ids' => $cardPrintItemIds ?? []]) }}">طباعة كروت القطع ({{ $createdItems }})</button>@endif
                @if ($showEntry)<button type="button" role="menuitem" data-m="entry">القيد المحاسبي <kbd class="p3-kbd" dir="ltr">Alt+3</kbd></button>@endif
              </div></div>
          @endif
          @if ($draft && $canCancel)
            <button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bDel" title="إلغاء المسودة (Del)">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>
          @endif
          @if ($showEdit)
            <a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route('offer-vouchers.edit', $inv) }}" title="{{ $posted ? 'تصحيح السند وإعادة بناء قيده وأثره على المخزون بلا إلغاء ترحيل (F3)' : 'تعديل (F3)' }}"><span>{{ $posted ? 'تصحيح السند المرحّل' : 'تعديل' }}</span> <kbd class="dv-k" dir="ltr">F3</kbd></a>
          @endif
          @if ($draft && $canPost)
            <button type="button" class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="post" title="ترحيل السند (Ctrl+Enter)"><span>ترحيل السند</span> <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @elseif ($posted && $canReturn)
            <a class="ui-btn ui-btn--primary dv-b" id="bMain" data-act="return" href="{{ route('offer-returns.create', ['party_type' => $inv->party_type, 'party_id' => $inv->party_type === 'customer' ? $inv->customer_id : $inv->supplier_id]) }}" title="إنشاء مرتجع عرض لهذا الطرف (Ctrl+Enter)"><span>مرتجع عرض</span> <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></a>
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
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>المسودة:</b> لم تُنشأ منها قطع بمستودع العرض ولم يُنشأ لها قيد؛ يتم ذلك عند الترحيل.</span></div>
  @elseif ($posted)
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>سند مُرحّل:</b> أُنشئت قطعه في مستودع العرض وقيده. للتصحيح أنشئ مرتجع عرض{{ $postedEditable ? ' أو صحّح السند.' : '.' }}</span></div>
  @else
    <div class="dv-ban dv-ban--err" role="status"><span class="dv-ico dv-ico--w">!</span><span><b>سند ملغى:</b> أُلغيت وهي مسودة، ولا أثر محاسبي ولا مخزني لها.</span></div>
  @endif

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات السند (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات المستند <span class="dv-infos" id="foldS" hidden>{{ $inv->partyName() }} · {{ $fmtDate($inv->voucher_date) }}</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات السند">
      <div class="dv-v"><span>الطرف المصدر</span><b>
        {{-- لا توجد صفحة عرض للمورد (suppliers.show غير معرّف): الاسم رابط للعملاء فقط --}}
        @if ($party && $inv->party_type === 'customer' && current_employee_can_route('customers.show'))<a class="dv-lnk" href="{{ route('customers.show', $party) }}">{{ $party->name }}</a>@else{{ $party?->name ?? '—' }}@endif
        @if ($party?->number) <small class="mono">{{ $party->number }}</small>@endif<span class="dv-chip">{{ $kindLabel }}</span>
      </b></div>
      <div class="dv-v"><span>التاريخ</span><b class="mono">{{ $fmtDate($inv->voucher_date) }}</b></div>
      <div class="dv-v"><span>أنشأه</span><b>{{ $inv->createdBy->name ?? '—' }}</b></div>
      @unless ($canceled)
        <div class="dv-v"><span>تاريخ الترحيل</span><b class="mono">{{ $fmtDt($inv->posted_at) }}</b></div>
      @endunless
      @if ($inv->notes)
        <div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $inv->notes }}</b></div>
      @endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="البنود">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th style="width:26px"></th><th class="dv-pn">كود القطعة</th><th>القطعة</th><th style="width:70px">العيار</th><th class="n" style="width:90px">الوزن (جم)</th><th class="n" style="width:100px">سعر الكرت</th><th class="n" style="width:110px">التكلفة المتفق عليها</th><th class="n" style="width:100px">سعر البيع</th><th style="width:130px">حالة القطعة</th></tr></thead>
        <tbody>
        @foreach ($inv->lines as $line)
          @php
            $pool = $line->line_type === 'weight_pool';
            $item = $line->jewelryItem;
            $open = $openAll || $loop->first;
            $vars = $line->variantValues->filter(fn ($v) => $v->definition);
          @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" @if (! $pool && $item) data-href="{{ route('items.show', $item) }}" @endif class="{{ $loop->first ? 'sel' : '' }}{{ $canceled ? ' dv-cn' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            <td><button type="button" class="dv-tg2" data-tg="{{ $loop->index }}" tabindex="-1" aria-expanded="{{ $open ? 'true' : 'false' }}" title="تفاصيل السطر (Space)">{{ $open ? '▲' : '▼' }}</button></td>
            @if ($pool)
              <td class="dv-pn">ذهب بالوزن</td>
              <td class="dv-nm">{{ filled($line->name) ? $line->name : ($line->category->name ?? '—') }} <span class="erp-sub">{{ $line->category->name ?? '—' }} — مستودع: {{ $line->warehouse->name ?? '—' }}</span></td>
            @else
              <td class="dv-pn mono">@if ($item)<a class="dv-lnk" href="{{ route('items.show', $item) }}">{{ $item->item_code }}</a>@else<span class="dv-dim">لم تُنشأ بعد</span>@endif</td>
              <td class="dv-nm">{{ $line->name ?: ($line->category->name ?? '—') }} <span class="erp-sub">{{ $line->category->name ?? '—' }}</span>@if (isset($condLabel[$line->condition])) <span class="dv-cd {{ $line->condition }}">{{ $condLabel[$line->condition] }}</span>@endif</td>
            @endif
            <td class="mono">{{ $line->karat ?: '—' }}</td>
            <td class="n mono">{{ number_format((float) $line->weight_g, 3) }}</td>
            <td class="n mono">@if ($pool || ! (float) $line->card_price)<span class="dv-dim">—</span>@else{{ $fmt($line->card_price) }}@endif</td>
            <td class="n mono">{{ $fmt($line->cost) }}</td>
            <td class="n mono dv-key">@if ($pool)<span class="dv-dim">—</span>@else{{ $fmt($line->sell_price) }}@endif</td>
            @if ($pool)
              <td class="dv-dim">رصيد الوزن بمستودع العرض</td>
            @else
              @php $st = $item ? ($itemStatus[$item->status] ?? null) : null; @endphp
              <td>@if ($st)<span class="dv-sd {{ $st[1] }}"><i></i>{{ $st[0] }}</span>@elseif ($item){{ $item->statusLabel() }}@else<span class="dv-dim">—</span>@endif</td>
            @endif
          </tr>
          <tr class="dv-dr" data-d="{{ $loop->index }}"@if (! $open) hidden @endif><td colspan="10"><div class="dv-dp">
            <div class="dv-dpf"><span>مستودع العرض</span><b>{{ $line->warehouse->name ?? '—' }}</b></div>
            @unless ($pool)
              <div class="dv-dpf"><span>حالة القطعة (جديد / مستعمل)</span><b>{{ $condLabel[$line->condition] ?? '—' }}</b></div>
              <div class="dv-dpf"><span>التكلفة الإضافية (تُحفظ على القطعة)</span><b class="mono">{{ (float) $line->additional_cost ? $fmt($line->additional_cost) : '—' }}</b></div>
            @endunless
            <div class="dv-dpf"><span>نسبة مشاركة الربح</span><b class="mono">{{ $line->profit_share_percent !== null ? rtrim(rtrim(number_format((float) $line->profit_share_percent, 2), '0'), '.').'%' : 'غير مفعّلة' }}</b></div>
            @unless ($pool)
              <div class="dv-dpf"><span>رقم إضافي</span><b class="mono">{{ $line->extra_number ?: '—' }}</b></div>
              <div class="dv-dpf"><span>رقم الموديل</span><b class="mono">{{ $line->model_number ?: '—' }}</b></div>
              <div class="dv-dpf dv-dpf--w"><span>المتغيرات</span><div class="dv-dpv">@forelse ($vars as $v)<em>{{ $v->definition->name }}: {{ $v->value }}</em>@empty<span class="dv-dim">—</span>@endforelse</div></div>
              <div class="dv-dpf dv-dpf--w"><span>صور المنتج ({{ $line->images->count() }})</span><div class="dv-dpimg">@forelse ($line->images as $img)<a href="{{ Storage::url($img->path) }}" target="_blank" rel="noopener"><img src="{{ Storage::url($img->path) }}" alt="" loading="lazy"></a>@empty<span class="dv-dim">لا صور</span>@endforelse</div></div>
            @endunless
            @if ($line->description)<div class="dv-dpf dv-dpf--w"><span>الوصف</span><b>{{ $line->description }}</b></div>@endif
          </div></td></tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $inv->lines->count() }} سطر · الوزن {{ number_format($totalWeight, 3) }} جم</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">للقراءة فقط · Space يفتح تفاصيل السطر · Enter يفتح بطاقة القطعة</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل السند" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+1">المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></button>
        @unless ($draft || $canceled)<button type="button" class="dv-dk" data-dk="moves" id="dk-moves" aria-expanded="false" title="Alt+2">حركات المخزون <span class="dv-n">{{ $movCount }}</span></button>@endunless
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        @if ($showEntry)<button type="button" class="dv-dk" data-dk="entry" id="dk-entry" aria-expanded="false" title="Alt+3">القيد المحاسبي</button>@endif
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
            @foreach ($returns as $r)
              <tr><td><a class="dv-lnk mono" href="{{ route('offer-returns.show', $r) }}">{{ $r->return_no }}</a></td><td class="dv-dim">مرتجع عرض · {{ $r->status === 'posted' ? 'مرحّل' : ($r->status === 'canceled' ? 'ملغى' : 'مسودة') }} · <bdi class="mono">{{ $fmtDate($r->return_date) }}</bdi></td><td class="n mono">@if (($ra = $returnAmount($r)) !== null){{ $fmt($ra) }}@endif</td></tr>
            @endforeach
          </tbody></table>
        @else
          <p class="dv-none">لا توجد مستندات مرتبطة بهذا السند (مرتجعات العرض تظهر هنا).</p>
        @endif
      </section>

      @unless ($draft || $canceled)
      <section class="dv-gb dv-pop dv-pop--r dv-sf" id="pop-moves" hidden aria-label="حركات المخزون">
        <h3>حركات المخزون <span class="dv-n">{{ $movCount }}</span></h3>
        @if ($movements->isEmpty())
          <p class="dv-none">لا حركات مخزون مسجّلة لهذا السند.</p>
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
        <h3>القيد المحاسبي <a class="dv-lnk mono" href="{{ route('accounting.journal-entries.show', $inv->journalEntry) }}">{{ $inv->journalEntry->entry_no }}</a> <span class="dv-dim dv-end">آلي من السند</span></h3>
        <table class="dv-mt"><thead><tr><th>الحساب</th><th class="n">مدين</th><th class="n">دائن</th></tr></thead><tbody>
          @foreach ($inv->journalEntry->lines as $jl)
            <tr><td>{{ $jl->account->code }} — {{ $jl->account->name_ar }}</td><td class="n mono">{{ $jl->debit > 0 ? $fmt($jl->debit) : '—' }}</td><td class="n mono">{{ $jl->credit > 0 ? $fmt($jl->credit) : '—' }}</td></tr>
          @endforeach
          <tr class="tf"><td>مجموع القيد</td><td class="n mono">{{ $fmt($inv->journalEntry->lines->sum('debit')) }}</td><td class="n mono">{{ $fmt($inv->journalEntry->lines->sum('credit')) }}</td></tr>
        </tbody></table>
      </section>
      @endif

      <section class="dv-gb dv-pop dv-pop--m dv-sf" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! $draft ? ' class="is-now"' : '' !!}><span>أُنشئت المسودة <small class="mono">{{ $inv->voucher_no }}</small><small>بواسطة {{ $inv->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->created_at) }}</time></li>
          @if ($inv->posted_at)
            <li class="is-now"><span>رُحّل السند وأُنشئت قطعه وقيده<small>بواسطة {{ $postedBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->posted_at) }}</time></li>
          @endif
          @if ($canceled)
            <li class="is-now"><span>أُلغي السند وهو مسودة<small>بواسطة {{ $canceledBy->name ?? '—' }}</small></span><time>{{ $fmtDt($inv->canceled_at) }}</time></li>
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
            <form method="POST" action="{{ route('offer-vouchers.comment', $inv) }}" class="dv-cmf">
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
                  <li><a class="dv-lnk" href="{{ route('offer-vouchers.attachment', [$inv, $a]) }}">{{ $a->original_name }}</a> <small class="dv-dim mono">{{ number_format($a->size / 1024, 0) }} ك.ب · {{ $fmtDate($a->created_at) }} · {{ $a->employee->name ?? '—' }}</small>
                    @if (($me && $a->employee_id === $me->id) || ($me && $me->is_admin))
                      <form method="POST" action="{{ route('offer-vouchers.unattach', [$inv, $a]) }}" class="dv-unat" style="display:inline" data-cfm="حذف المرفق «{{ $a->original_name }}»؟">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--plain ui-btn--sm">حذف</button></form>
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              <p class="dv-none">لا مرفقات بعد.</p>
            @endif
            <form method="POST" action="{{ route('offer-vouchers.attach', $inv) }}" enctype="multipart/form-data" id="flForm">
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

  <div class="dv-bot" id="bot" aria-label="التسوية والإجماليات">
    <div class="dv-bot__c" id="botc">
      <button type="button" class="dv-botT" id="bDet" title="طيّ / فتح الدفع والتفاصيل (Alt+D)" aria-expanded="true"><span class="dv-tw" aria-hidden="true">▼</span><span id="bDetT">طيّ</span></button>
      <div class="dv-pay" data-fold><span class="dv-pay__t">التسوية</span><div class="dv-pay__s"><span>تُسوّى مع الطرف لاحقًا بسند صرف أو بمرتجع عرض</span></div></div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>عدد القطع</span><b class="mono">{{ $inv->lines->count() }}</b></div><div><span>إجمالي الوزن (جم)</span><b class="mono">{{ number_format($totalWeight, 3) }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>الإجمالي بالتكلفة</span><b class="mono">{{ $fmt($inv->subtotal) }} <small>ر.س</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords((float) $inv->subtotal) }}</p></div>
    </div>
  </div>
</div>

{{-- نماذج الإجراءات (تُرسَل بعد تأكيد GkUi.confirm) --}}
@if ($draft)
  @if ($canPost)<form id="fPost" method="POST" action="{{ route('offer-vouchers.post', $inv) }}" hidden>@csrf @method('PATCH')</form>@endif
  @if ($canCancel)<form id="fCancel" method="POST" action="{{ route('offer-vouchers.cancel', $inv) }}" hidden>@csrf @method('PATCH')</form>@endif
@endif

@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>
  @if ($showEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($draft && $canPost)<span><kbd dir="ltr">Ctrl+Enter</kbd> ترحيل</span>@endif
  @if ($posted && $canReturn)<span><kbd dir="ltr">Ctrl+Enter</kbd> مرتجع عرض</span>@endif
  @if ($draft && $canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين البنود</span>
  <span><kbd dir="ltr">Space</kbd> تفاصيل السطر</span>
  <span><kbd dir="ltr">Alt+1…6</kbd> اللوحات</span>
  <span><kbd dir="ltr">Alt+→</kbd> / <kbd dir="ltr">Alt+←</kbd> السابق والتالي</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var LIST = @json(route('offer-vouchers.index'));
  var COUNT = {{ $inv->lines->count() }}, TOTAL = @json($fmt($inv->subtotal));
  var DK = ['linked', 'moves', 'entry', 'log', 'notes', 'acts'];
  var sel = 0, dock = null, moreOpen = false, moreHl = 0;
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };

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
  function moreRun(b) { setMore(false); if (!b) return; if (b.dataset.m === 'cards') location.href = b.dataset.href; else if (b.dataset.m === 'entry') setDock('entry'); }
  /* ---- طيّ بيانات المستند / الشريط السفلي ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  /* ---- إجراءات تحتاج تأكيدًا (نفس نصوص الصفحة القديمة) ---- */
  function act(k) {
    var cfg = {
      post: { f: '#fPost', t: 'ترحيل السند {{ $inv->voucher_no }}؟', ok: 'ترحيل', tone: 'info', m: 'ترحيل السند سينشئ القطع بمستودع العرض ويرحّل القيد المحاسبي، ولا يمكن التراجع إلا عبر مرتجع عرض. متابعة؟' },
      cancel: { f: '#fCancel', t: 'إلغاء المسودة {{ $inv->voucher_no }}؟', ok: 'تأكيد الإلغاء', tone: 'danger', m: 'سيتحول السند إلى «ملغى» ولا يمكن إعادته. لم تُنشأ لها قطع ولم يُنشأ لها قيد.' }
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

  var CSRF = @json(csrf_token());

  /* ---- المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) ---- */
  function favKey() { return 'v2.fav.' + (window.V2 ? V2.ws : ''); }
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'سند عرض {{ $inv->voucher_no }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save(favKey(), list); paintFav();
  });
  paintFav();

  /* ---- الصفوف ---- */
  var rows = $$('#grid tbody tr[data-i]');
  function toggleRow(i, v) {
    var d = $('#grid tr[data-d="' + i + '"]'), b = $('#grid [data-tg="' + i + '"]'); if (!d) return;
    var open = v === undefined ? d.hidden : v; d.hidden = !open; b.setAttribute('aria-expanded', open ? 'true' : 'false'); b.textContent = open ? '▲' : '▼';
  }
  function focusRow(x) { sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); if (rows[sel]) rows[sel].focus(); }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  $$('#grid [data-tg]').forEach(function (b) { b.addEventListener('click', function (e) { e.stopPropagation(); toggleRow(+b.dataset.tg); }); });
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
    if (e.altKey && (c === 'ArrowRight' || c === 'ArrowLeft')) { var a = $(c === 'ArrowRight' ? '#bPrev' : '#bNext'); if (a && a.href) { e.preventDefault(); location.href = a.href; } else { e.preventDefault(); GkUi.toast(c === 'ArrowRight' ? 'هذا أول سند في القائمة' : 'هذا آخر سند في القائمة'); } return; }
    var dm = /^Digit([1-6])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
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
      else if (k === ' ' && onRow) { e.preventDefault(); toggleRow(sel); }
    }
  });
  if (DK.indexOf((location.hash || '').slice(1)) < 0) focusRow(0);
  var hk = (location.hash || '').slice(1); if (DK.indexOf(hk) > -1) setDock(hk);
});
</script>
@endpush
