{{-- عرض القطعة (V2 / غيارك): نفس بيانات وصلاحيات resources/views/items/show.blade.php (القديمة) على v2.layouts.gk.
     التخطيط مأخوذ من صفحة «عرض المنتج» في غيارك (docs/design-proposals/_reference/ghayarak-live/inventory/product-show-*):
     بطاقة جانبية (صورة، اسم، كود، سعر، أزرار) + بطاقة «المصدر والتكلفة» + تبويبات (البيانات، الحركات، الصور، المستندات المرتبطة). --}}
@extends('v2.layouts.gk')

@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $sold = $item->status === 'sold';
    $missing = $item->status === 'missing';
    $canEdit = current_employee_can_route('items.edit') && ! $sold;
    $canRestore = $missing && current_employee_can_route('items.restore-missing');
    $canStore = current_employee_can_route('items.toggle-store') && $item->status === 'in_stock';
    $canImages = current_employee_can_route('items.add-images') && ! $sold;
    $canRemoveImg = current_employee_can_route('items.remove-image') && ! $sold;
    $canPrint = current_employee_can_route('print-cards.index');
    $hideSell = hide_sell_price();
    $chipTone = ['in_stock' => ' is-ok', 'sold' => ' is-mute', 'missing' => ' is-err', 'damaged' => ' is-err', 'purchase_return' => ' is-err', 'reserved' => ' is-wait'][$item->status] ?? '';
    $src = $item->purchaseInvoiceLine?->purchaseInvoice;
    $vsrc = $item->offerVoucherLine?->offerVoucher;
    $movs = $item->movements;
    $imgCount = $item->images->count();
    $varCount = $item->variantValues->count();
    $linked = collect();
    if ($src) { $linked->push(['label' => 'فاتورة شراء (المصدر)', 'no' => $src->invoice_no, 'url' => route('purchase-invoices.show', $src), 'date' => $src->invoice_date ?? null]); }
    if ($vsrc) { $linked->push(['label' => 'سند عرض (المصدر)', 'no' => $vsrc->voucher_no, 'url' => route('offer-vouchers.show', $vsrc), 'date' => $vsrc->voucher_date ?? null]); }
    foreach ($movs->filter(fn ($m) => $m->documentUrl() && ! in_array($m->ref_type, ['purchase_invoice', 'offer_voucher'], true))->unique(fn ($m) => $m->ref_type.$m->ref_id) as $m) {
        $linked->push(['label' => $m->label(), 'no' => $m->ref_no, 'url' => $m->documentUrl(), 'date' => $m->moved_at]);
    }
    $totalCost = (float) $item->total_cost;
    $cover = $item->images->first();
    $margin = $totalCost > 0 && $item->sell_price > 0 ? (($item->sell_price - $totalCost) / $totalCost) * 100 : null;
    $srcDoc = $src ?: $vsrc;
    $srcKind = $src ? 'فاتورة شراء' : ($vsrc ? 'سند عرض' : ($item->customer ? 'عميل' : '—'));
    $srcNo = $src?->invoice_no ?? $vsrc?->voucher_no;
    $srcUrl = $src ? route('purchase-invoices.show', $src) : ($vsrc ? route('offer-vouchers.show', $vsrc) : null);
    $srcDate = $src?->invoice_date ?? $vsrc?->voucher_date ?? null;
    $srcParty = $src ? ($src->party_type === 'customer' ? $src->customer?->name : $src->supplier?->name) : ($vsrc?->partyName() ?? $item->customer?->name);
@endphp

@push('head')
<style>
:root{--iv:#5b3fc4;--iv-t:#f4f0fc;--iv-l:#d9ccf3}
[hidden]{display:none!important}
.gk-root .is-wrap{display:grid;grid-template-columns:270px minmax(0,1fr);gap:10px;padding:8px 10px;align-items:start}
@media (max-width:900px){.gk-root .is-wrap{grid-template-columns:1fr}}
.gk-root .is-side{border:1px solid #d5d9e0;border-radius:4px;background:#fff;padding:10px;position:sticky;top:0}
.gk-root .is-ph{aspect-ratio:1/1;border:1px solid #e0e3ea;background:repeating-linear-gradient(135deg,#f6f3fd 0 8px,#fff 8px 16px);display:flex;align-items:center;justify-content:center;overflow:hidden;color:var(--iv)}
.gk-root .is-ph img{width:100%;height:100%;object-fit:cover;display:block}
.gk-root .is-nm{margin:10px 0 2px;font-size:16px;font-weight:700;line-height:1.5}
.gk-root .is-cd{margin:0;font-size:12.5px}.gk-root .is-cd b{font-weight:700}
.gk-root .is-cat{margin:4px 0 6px;font-size:12px;color:var(--c-muted)}
.gk-root .is-chips{display:flex;flex-wrap:wrap;gap:5px;margin:4px 0 8px}
.gk-root .is-ch{display:inline-flex;align-items:center;gap:5px;padding:0 8px;border-radius:3px;background:#eceff4;color:#475569;font-size:11.5px;line-height:20px}
.gk-root .is-ch::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;opacity:.7}
.gk-root .is-ch.is-ok{background:#e6f3ec;color:#087a55}.gk-root .is-ch.is-err{background:#fde8e6;color:#b42318}.gk-root .is-ch.is-wait{background:#fff0cc;color:#7a4a00}.gk-root .is-ch.is-mute{background:#eceff4;color:#475569}
.gk-root .is-px{border:1px solid var(--iv-l);background:var(--iv-t);padding:8px 10px;margin-bottom:8px}
.gk-root .is-px span{display:block;font-size:11.5px;color:#475569}.gk-root .is-px b{font-size:23px;font-weight:700;color:var(--iv)}.gk-root .is-px small{font-size:12px;margin-inline-start:4px}
.gk-root .is-bx{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px}
.gk-root .is-bx>div{border:1px solid #e0e3ea;padding:7px 10px;background:#fafbfc}.gk-root .is-bx span{display:block;font-size:11.5px;color:#475569}.gk-root .is-bx b{font-size:16px;font-weight:600}.gk-root .is-bx small{display:block;font-size:11px;color:var(--c-muted)}
.gk-root .is-bx .w2{grid-column:1/-1}
.gk-root .is-btn{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;margin:0 0 6px;height:26px;padding:0 10px;border:1px solid #d5dbe6;border-radius:2px;background:#fff;color:#16233b;font:inherit;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none}
.gk-root .is-btn:hover{background:var(--iv-t);border-color:var(--iv)}.gk-root .is-btn.pri{background:var(--iv);color:#fff;font-weight:600}.gk-root .is-btn.pri:hover{background:#4a31a8}
.gk-root .is-btn kbd{font-size:10px;padding:0 4px;border-radius:2px;background:rgba(255,255,255,.85);color:#16233b;margin-inline-start:4px}
.gk-root .is-btn:not(.pri) kbd{background:#eceff4}
.gk-root .is-nav{display:flex;justify-content:space-between;align-items:center;margin-top:6px;font-size:12.5px}
.gk-root .is-nav a,.gk-root .is-nav span{color:#334;text-decoration:none;display:inline-flex;gap:4px;align-items:center}.gk-root .is-nav .dis{color:#b4bac4}
.gk-root .is-back{display:flex;justify-content:center;gap:4px;margin-top:8px;font-size:13px;color:#1f2937;text-decoration:none}
.gk-root .is-main{display:flex;flex-direction:column;gap:10px;min-width:0}
.gk-root .is-card{border:1px solid #d5d9e0;border-radius:4px;background:#fff;overflow:hidden}
.gk-root .is-hd{display:flex;align-items:center;gap:6px;padding:5px 10px;background:#f4f5f8;border-bottom:1px solid #d5d9e0;font-size:12.5px;font-weight:700;color:#334}
.gk-root .is-hd svg{color:var(--iv)}
.gk-root .is-t{width:100%;border-collapse:collapse;font-size:12.5px}.gk-root .is-t th{background:#f4f5f8;color:#475569;font-weight:600;text-align:start;padding:5px 12px;border-bottom:1px solid #d5d9e0;white-space:nowrap}
.gk-root .is-t td{padding:6px 12px;border-bottom:1px solid #eceff4;vertical-align:middle}.gk-root .is-t tr:last-child td{border-bottom:0}
.gk-root .is-t .n{text-align:end}.gk-root .is-t tr.hl td{cursor:pointer}.gk-root .is-t tr.sel td{background:#eeeaf9}
.gk-root .is-tabs{display:flex;gap:2px;padding:6px 8px 0;background:#f4f5f8;border-bottom:1px solid #d5d9e0;flex-wrap:wrap}
.gk-root .is-tab{border:1px solid transparent;border-bottom:0;background:transparent;padding:5px 14px;font:inherit;font-size:13px;color:#475569;cursor:pointer;border-radius:3px 3px 0 0;display:inline-flex;gap:6px;align-items:center}
.gk-root .is-tab[aria-selected=true]{background:#fff;border-color:#d5d9e0;color:var(--iv);font-weight:700;margin-bottom:-1px}
.gk-root .is-tab .nn{background:#e7e1f7;color:var(--iv);font-size:11px;border-radius:9px;padding:0 6px;line-height:16px}
.gk-root .is-pn{padding:0}
.gk-root .is-sh{padding:4px 12px;background:#f4f5f8;border-block:1px solid #e4e7ec;font-size:12px;font-weight:700;color:#475569}
.gk-root .is-fg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 40px;padding:10px 14px}
.gk-root .is-fg>div span{display:block;font-size:12px;color:#475569;margin-bottom:2px}.gk-root .is-fg>div b{font-weight:600;font-size:13px}
.gk-root .is-fg .w2{grid-column:1/-1}
.gk-root .is-vr{display:flex;flex-wrap:wrap;gap:6px;padding:8px 14px}.gk-root .is-vr em{font-style:normal;background:#eceff4;border-radius:3px;padding:2px 9px;font-size:12px}
.gk-root .is-desc{padding:8px 14px;font-size:13px;line-height:1.7;margin:0}
.gk-root .is-none{padding:18px 14px;text-align:center;color:var(--c-muted);margin:0}
.gk-root .is-mv{display:inline-flex;align-items:center;gap:5px}.gk-root .is-mv i{width:6px;height:6px;border-radius:50%;background:currentColor}
.gk-root .is-mv.in{color:#087a55}.gk-root .is-mv.out{color:#b42318}.gk-root .is-mv.return,.gk-root .is-mv.adjust{color:#0b45c4}
.gk-root .is-lnk{color:var(--iv);font-weight:600;text-decoration:underline;cursor:pointer}
.gk-root .is-gal{display:flex;flex-wrap:wrap;gap:10px;padding:12px 14px}
.gk-root .is-gal figure{margin:0;position:relative;width:112px}.gk-root .is-gal a{display:block;width:112px;height:112px;border:1px solid #d5d9e0;border-radius:3px;overflow:hidden;background:#f1ece4}
.gk-root .is-gal img{width:100%;height:100%;object-fit:cover;display:block}
.gk-root .is-gal form{position:absolute;top:3px;inset-inline-start:3px}.gk-root .is-gal form button{border:0;background:rgba(255,255,255,.92);color:#b42318;border-radius:3px;font-size:11px;padding:1px 6px;cursor:pointer;line-height:18px}
.gk-root .is-addimg{display:flex;align-items:center;justify-content:center;width:112px;height:112px;border:1px dashed var(--iv);border-radius:3px;background:var(--iv-t);color:var(--iv);font-size:12.5px;cursor:pointer;gap:4px;flex-direction:column}
.gk-root .is-ban{margin:8px 10px 0;padding:6px 12px;border:1px solid #e0e3ea;background:#f6f7fa;font-size:12.5px}.gk-root .is-ban.err{background:#fde8e6;border-color:#f3c3be;color:#8a1f13}
</style>
@endpush

@section('title', 'قطعة '.$item->item_code)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('items.index') }}" class="cmp-bar__page" id="crList">القطع</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ $item->name ?: $item->category->name }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><span class="cbt__sp"></span></div></div>
    <button type="button" class="p56u-star" id="bFav" title="إضافة إلى المفضلة" aria-label="المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub" id="sv">
  @if (session('error') || $errors->any())
    <div class="is-ban err" role="alert">{{ session('error') ?? $errors->first() }}</div>
  @endif
  @if ($sold)
    <div class="is-ban" role="status"><b>قطعة مباعة:</b> لا تُعدَّل بياناتها ولا صورها.</div>
  @elseif ($missing)
    <div class="is-ban err" role="status"><b>قطعة مفقودة (من الجرد):</b> يمكن إرجاعها لحالة «متوفرة» إن وُجدت.</div>
  @endif

  <div class="is-wrap">
    <aside class="is-side" aria-label="ملخص القطعة">
      <div class="is-ph">
        @if ($cover)<img src="{{ \Illuminate\Support\Facades\Storage::url($cover->path) }}" alt="{{ $item->item_code }}">@else<svg width="54" height="54" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"/></svg>@endif
      </div>
      <h1 class="is-nm">{{ $item->name ?: $item->category->name }}</h1>
      <p class="is-cd">رقم القطعة <b class="mono">{{ $item->item_code }}</b></p>
      <p class="is-cat">{{ $item->category->name }} ‹ {{ $item->warehouse->name }}</p>
      <div class="is-chips">
        <span class="is-ch{{ $chipTone }}">{{ $item->statusLabel() }}</span>
        <span class="is-ch">{{ $item->condition === 'used' ? 'مستعمل' : 'جديد' }}</span>
        @if ($item->show_in_store)<span class="is-ch is-ok">في المتجر</span>@endif
      </div>
      @unless ($hideSell)
        <div class="is-px"><span>سعر البيع</span><b class="mono">{{ $fmt($item->sell_price) }}</b><small>ر.س</small></div>
      @endunless
      <div class="is-bx">
        <div><span>الوزن</span><b class="mono">{{ $item->weight_g ? number_format($item->weight_g, 3) : '—' }}</b><small>جم</small></div>
        <div><span>العيار</span><b class="mono">{{ $item->karat ?: '—' }}</b></div>
        <div class="w2"><span>التكلفة الإجمالية</span><b class="mono">{{ $fmt($totalCost) }}</b> <small style="display:inline">ر.س</small>@if ($margin !== null && ! $hideSell)<small>هامش {{ number_format($margin, 1) }}%</small>@endif</div>
      </div>
      @if ($canEdit)<a class="is-btn pri" id="bEdit" href="{{ route('items.edit', $item) }}" title="تعديل القطعة (F3)">تعديل <kbd dir="ltr">F3</kbd></a>@endif
      @if ($canPrint)<a class="is-btn" id="bPrint" href="{{ route('print-cards.index', ['item_ids' => [$item->id]]) }}" title="طباعة باركود القطعة (Ctrl+P)">طباعة باركود <kbd dir="ltr">Ctrl+P</kbd></a>@endif
      @if ($canStore)<button type="button" class="is-btn" id="bStore" title="{{ $item->show_in_store ? 'إخفاء من المتجر' : 'إضافة للمتجر' }} (Alt+S)">{{ $item->show_in_store ? 'إخفاء من المتجر' : 'إضافة للمتجر' }} <kbd dir="ltr">Alt+S</kbd></button>@endif
      @if ($canRestore)<button type="button" class="is-btn" id="bRestore" title="إرجاع القطعة لحالة متوفرة (Alt+R)">إرجاع لمتوفرة <kbd dir="ltr">Alt+R</kbd></button>@endif
      <button type="button" class="is-btn" id="bMov" title="سجل حركات القطعة (Alt+2)">حركة القطعة <kbd dir="ltr">Alt+2</kbd></button>
      <div class="is-nav">
        @if ($prevItemId)<a id="bPrev" href="{{ route('items.show', $prevItemId) }}" title="القطعة السابقة (Alt+→)">→ السابقة</a>@else<span id="bPrev" class="dis" aria-disabled="true">→ السابقة</span>@endif
        @if ($nextItemId)<a id="bNext" href="{{ route('items.show', $nextItemId) }}" title="القطعة التالية (Alt+←)">التالية ←</a>@else<span id="bNext" class="dis" aria-disabled="true">التالية ←</span>@endif
      </div>
      <a class="is-back" href="{{ route('items.index') }}">‹ رجوع للقائمة</a>
    </aside>

    <div class="is-main">
      <section class="is-card" aria-label="المصدر والتكلفة">
        <div class="is-hd"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 3 8l9 5 9-5-9-5zM3 13l9 5 9-5"/></svg>المصدر والتكلفة</div>
        <table class="is-t">
          <thead><tr><th>المصدر</th><th>المستند</th><th>التاريخ</th><th>الطرف</th><th class="n">التكلفة</th>@if (\App\Support\DocumentEditFeatures::showAdditionalCost())<th class="n">تكلفة إضافية</th>@endif<th class="n">الإجمالي</th></tr></thead>
          <tbody><tr>
            <td><b>{{ $srcKind }}</b></td>
            <td class="mono">@if ($srcUrl)<a class="is-lnk" href="{{ $srcUrl }}">{{ $srcNo }}</a>@else—@endif</td>
            <td class="mono">{{ $srcDate ? \Illuminate\Support\Carbon::parse($srcDate)->format('Y/m/d') : '—' }}</td>
            <td>{{ $srcParty ?: '—' }}</td>
            <td class="n mono">{{ $fmt($item->cost) }}</td>
            @if (\App\Support\DocumentEditFeatures::showAdditionalCost())<td class="n mono">{{ $fmt($item->additional_cost) }}</td>@endif
            <td class="n mono"><b>{{ $fmt($totalCost) }}</b></td>
          </tr></tbody>
        </table>
      </section>

      <section class="is-card" aria-label="تفاصيل القطعة">
        <div class="is-tabs" role="tablist">
          <button type="button" class="is-tab" role="tab" id="t-data" data-tab="data" aria-selected="true" title="Alt+1">البيانات</button>
          <button type="button" class="is-tab" role="tab" id="t-moves" data-tab="moves" aria-selected="false" title="Alt+2">الحركات <span class="nn">{{ $movs->count() }}</span></button>
          <button type="button" class="is-tab" role="tab" id="t-images" data-tab="images" aria-selected="false" title="Alt+3">الصور <span class="nn">{{ $imgCount }}</span></button>
          <button type="button" class="is-tab" role="tab" id="t-linked" data-tab="linked" aria-selected="false" title="Alt+4">المستندات المرتبطة <span class="nn">{{ $linked->count() }}</span></button>
        </div>

        <div class="is-pn" role="tabpanel" id="p-data">
          <div class="is-fg">
            <div><span>الصنف</span><b>{{ $item->category->name }}</b></div>
            <div><span>المستودع</span><b>{{ $item->warehouse->name }}</b></div>
            <div><span>الرقم الإضافي</span><b class="mono">{{ $item->extra_number ?: '—' }}</b></div>
            <div><span>رقم الموديل</span><b class="mono">{{ $item->model_number ?: '—' }}</b></div>
            <div><span>النقاء</span><b>{{ $item->purity ?: '—' }}</b></div>
            <div><span>اللون</span><b>{{ $item->color ?: '—' }}</b></div>
            <div><span>سعر الكرت</span><b class="mono">{{ $item->card_price ? $fmt($item->card_price) : '—' }}</b></div>
            @if ($item->payout_status)<div><span>استحقاق الدفع</span><b>{{ $item->payoutStatusLabel() }}</b></div>@endif
            <div><span>المتجر الإلكتروني</span><b>{{ collect([$item->show_in_store ? 'تظهر بالمتجر' : null, $item->is_featured ? 'مميزة' : null, $item->is_private ? 'خاصة' : null])->filter()->implode('، ') ?: 'غير معروضة' }}</b></div>
          </div>
          @if ($varCount)
            <div class="is-sh">المتغيرات الديناميكية</div>
            <div class="is-vr">@foreach ($item->variantValues as $vv)<em>{{ optional($vv->definition)->name }}: {{ $vv->value }}{{ optional($vv->definition)->unit ? ' '.$vv->definition->unit : '' }}</em>@endforeach</div>
          @endif
          <div class="is-sh">الوصف</div>
          @if ($item->description)<p class="is-desc">{{ $item->description }}</p>@else<p class="is-none">لا وصف.</p>@endif
        </div>

        <div class="is-pn" role="tabpanel" id="p-moves" hidden>
          <table class="is-t" id="grid">
            <thead><tr><th>#</th><th>التاريخ</th><th>الحركة</th><th>المستند</th><th>الطرف</th><th class="n">القيمة (ر.س)</th><th>بواسطة</th><th>ملاحظة</th></tr></thead>
            <tbody>
            @forelse ($movs as $m)
              @php $url = $m->documentUrl(); @endphp
              <tr tabindex="0" class="hl{{ $loop->first ? ' sel' : '' }}" data-i="{{ $loop->index }}" @if ($url) data-href="{{ $url }}" @endif>
                <td class="mono">{{ $loop->iteration }}</td>
                <td class="mono">{{ $fmtDate($m->moved_at) }}</td>
                <td><span class="is-mv {{ $m->category() }}"><i></i>{{ $m->label() }}</span></td>
                <td class="mono">@if ($url)<a class="is-lnk" href="{{ $url }}">{{ $m->ref_no ?: '—' }}</a>@else{{ $m->ref_no ?: '—' }}@endif</td>
                <td>{{ $m->party_name ?: '—' }}</td>
                <td class="n mono">{{ $m->amount !== null ? $fmt($m->amount) : '—' }}</td>
                <td>{{ $m->createdBy->name ?? '—' }}</td>
                <td>{{ $m->note ?: '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="8" class="is-none">لا حركات مسجّلة لهذه القطعة.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>

        <div class="is-pn" role="tabpanel" id="p-images" hidden>
          <div class="is-gal">
            @foreach ($item->images as $img)
              @php
                $usedElsewhere = \App\Support\ImageFileUsage::describe(($imageUsage ?? [])[$img->id] ?? []);
                $cfm = 'حذف هذه الصورة؟ ستُحذف أيضًا من كل مكان يستخدمها (المعارض، أسطر فواتير الشراء وسندات العرض، والقطع المنسوخة منها).'.($usedElsewhere !== '' ? ' مستخدمة الآن في: '.$usedElsewhere.'.' : '');
              @endphp
              <figure>
                <a href="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" target="_blank"><img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" alt="صورة {{ $loop->iteration }}"></a>
                @if ($canRemoveImg)<form method="POST" action="{{ route('items.remove-image', [$item, $img]) }}" class="is-rmi" data-cfm="{{ $cfm }}">@csrf @method('DELETE')<button type="submit" title="حذف الصورة">حذف</button></form>@endif
              </figure>
            @endforeach
            @if ($canImages)
              <form method="POST" action="{{ route('items.add-images', $item) }}" enctype="multipart/form-data" id="imgForm">
                @csrf
                <input type="file" name="images[]" id="imgInput" hidden accept="image/*" multiple>
                <button type="button" class="is-addimg" id="imgAdd"><span style="font-size:20px;line-height:1">+</span>إضافة صور</button>
              </form>
            @endif
          </div>
          @unless ($imgCount || $canImages)<p class="is-none">لا صور مرفوعة لهذه القطعة.</p>@endunless
        </div>

        <div class="is-pn" role="tabpanel" id="p-linked" hidden>
          @if ($linked->isEmpty())
            <p class="is-none">لا مستندات مرتبطة.</p>
          @else
            <table class="is-t"><thead><tr><th>المستند</th><th>النوع</th><th>التاريخ</th></tr></thead><tbody>
              @foreach ($linked as $l)
                <tr><td class="mono"><a class="is-lnk" href="{{ $l['url'] }}">{{ $l['no'] }}</a></td><td>{{ $l['label'] }}</td><td class="mono">{{ $l['date'] ? \Illuminate\Support\Carbon::parse($l['date'])->format('Y/m/d') : '—' }}</td></tr>
              @endforeach
            </tbody></table>
          @endif
        </div>
      </section>
    </div>
  </div>
</div>

@if ($canStore)<form id="fStore" method="POST" action="{{ route('items.toggle-store', $item) }}" hidden>@csrf @method('PATCH')</form>@endif
@if ($canRestore)<form id="fRestore" method="POST" action="{{ route('items.restore-missing', $item) }}" hidden>@csrf @method('PATCH')</form>@endif
@endsection

@section('gk_keys')
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> باركود</span>@endif
  <span><kbd dir="ltr">Alt+1…4</kbd> التبويبات</span>
  <span><kbd dir="ltr">Alt+→</kbd> / <kbd dir="ltr">Alt+←</kbd> السابقة والتالية</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var LIST = @json(route('items.index'));
  var TABS = ['data', 'moves', 'images', 'linked'], cur = 'data', sel = 0;
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif

  function setTab(k) {
    if (TABS.indexOf(k) < 0) return; cur = k;
    $$('.is-tab').forEach(function (b) { b.setAttribute('aria-selected', b.dataset.tab === k ? 'true' : 'false'); });
    $$('.is-pn').forEach(function (p) { p.hidden = p.id !== 'p-' + k; });
    if (k === 'moves') focusRow(sel);
  }
  function confirmForm(form, text, opt) { if (!form || dlgOpen()) return; GkUi.confirm(text, opt).then(function (y) { if (y) { $$('button', form).forEach(function (b) { b.disabled = true; }); form.submit(); } }); }
  function act(k) {
    if (k === 'store') confirmForm($('#fStore'), {{ $item->show_in_store ? "'ستُخفى القطعة من المتجر الإلكتروني ولن تظهر للزبائن.'" : "'ستُضاف القطعة للمتجر الإلكتروني وتظهر للزبائن.'" }}, { title: {{ $item->show_in_store ? "'إخفاء من المتجر؟'" : "'إضافة للمتجر؟'" }}, ok: 'تأكيد', tone: 'info' });
    if (k === 'restore') confirmForm($('#fRestore'), 'إرجاع القطعة لحالة متوفرة بالمخزون؟ تُسجَّل حركة «إرجاع من مفقودة».', { title: 'إرجاع لمتوفرة؟', ok: 'إرجاع', tone: 'info' });
  }
  $$('form.is-rmi').forEach(function (f) { f.addEventListener('submit', function (e) { if (f.dataset.ok) return; e.preventDefault(); GkUi.confirm(f.dataset.cfm, { ok: 'حذف', title: 'حذف الصورة؟', tone: 'danger' }).then(function (y) { if (y) { f.dataset.ok = '1'; f.submit(); } }); }); });
  var fi = $('#imgInput'); if (fi) { $('#imgAdd').addEventListener('click', function () { fi.click(); }); fi.addEventListener('change', function () { if (fi.files.length) $('#imgForm').submit(); }); }

  function favKey() { return 'v2.fav.' + (window.V2 ? V2.ws : ''); }
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'قطعة {{ $item->item_code }}' }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save(favKey(), list); paintFav();
  });
  paintFav();

  var rows = $$('#grid tbody tr[data-i]');
  function focusRow(x) { if (!rows.length) return; sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); rows[sel].focus(); }
  function openRow(r) { if (r && r.dataset.href) location.href = r.dataset.href; }
  rows.forEach(function (r, i) { r.addEventListener('click', function () { focusRow(i); }); r.addEventListener('dblclick', function () { openRow(r); }); });

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tab]'); if (t) { setTab(t.dataset.tab); return; }
    if (e.target.closest('#bMov')) { setTab('moves'); return; }
    if (e.target.closest('#bStore')) { act('store'); return; }
    if (e.target.closest('#bRestore')) { act('restore'); return; }
  });

  document.addEventListener('keydown', function (e) {
    if (dlgOpen()) return;
    var k = e.key, c = e.code, ta = document.activeElement && /^(TEXTAREA|INPUT|SELECT)$/.test(document.activeElement.tagName);
    if (ta && k !== 'Escape' && !(e.altKey || (e.ctrlKey && e.shiftKey))) return;
    if (e.altKey && (c === 'ArrowRight' || c === 'ArrowLeft')) { var a = $(c === 'ArrowRight' ? '#bPrev' : '#bNext'); e.preventDefault(); if (a && a.href) location.href = a.href; else GkUi.toast(c === 'ArrowRight' ? 'هذه أول قطعة' : 'هذه آخر قطعة'); return; }
    var dm = /^Digit([1-4])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setTab(TABS[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyS' && $('#bStore')) { e.preventDefault(); act('store'); return; }
    if (e.altKey && c === 'KeyR' && $('#bRestore')) { e.preventDefault(); act('restore'); return; }
    if (e.ctrlKey && c === 'KeyP' && $('#bPrint')) { e.preventDefault(); location.href = $('#bPrint').href; return; }
    if (c === 'F3') { var ed = $('#bEdit'); if (ed) { e.preventDefault(); location.href = ed.href; } return; }
    if (k === 'Escape') { e.preventDefault(); location.href = LIST; return; }
    var ae = document.activeElement || document.body, onRow = ae.matches && ae.matches('#grid tbody tr');
    if (cur === 'moves' && onRow && !e.altKey && !e.ctrlKey) {
      if (k === 'ArrowDown') { e.preventDefault(); focusRow(sel + 1); } else if (k === 'ArrowUp') { e.preventDefault(); focusRow(sel - 1); }
      else if (k === 'Home') { e.preventDefault(); focusRow(0); } else if (k === 'End') { e.preventDefault(); focusRow(1e3); } else if (k === 'Enter') { openRow(rows[sel]); }
    }
  });
  var hk = (location.hash || '').slice(1); if (TABS.indexOf(hk) > -1) setTab(hk);
});
</script>
@endpush
