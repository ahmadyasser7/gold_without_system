{{-- عرض سند الشراء (V2): بنفس نمط عرض فاتورة البيع وعرض السعر. $voucher $setting $warehouses $suggestedWarehouseId $shareUrl $canCreateInvoice --}}
@extends('v2.layouts.gk')

@php
    $v = $voucher;
    $cur = $setting->currency ?: 'ر.س';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $w3 = fn ($n) => rtrim(rtrim(number_format((float) $n, 3), '0'), '.');
    $fmtDate = fn ($d) => $d ? $d->format('Y/m/d') : '—';
    $fmtDt = fn ($d) => $d ? $d->format('Y/m/d h:i A') : '—';
    $locked = $v->isLocked();
    $canInv = $v->canCreatePurchaseInvoice() && $canCreateInvoice;
    $canEdit = current_employee_can_route('purchase-vouchers.edit');
    $canDelete = current_employee_can_route('purchase-vouchers.destroy');
    $canLock = current_employee_can_route('purchase-vouchers.lock');
    $canPrint = current_employee_can_route('purchase-vouchers.print');
    $chip = $locked ? ['مقفل', ''] : ['مفتوح', ' dv-chip--ok'];
    $invStatus = ['draft' => 'مسودة', 'posted' => 'مُرحّلة', 'canceled' => 'ملغاة'];
    $showPrices = ! current_workspace_is_no_stock();
    $typeLabel = $v->isCash() ? 'عميل نقدي' : ($v->isSupplier() ? 'مورد' : 'عميل مسجل');
    $pi = $v->purchaseInvoice;
    $linkedCount = $pi ? 1 : 0;
    $imgUrl = fn ($img) => route('purchase-vouchers.image', [$v, $img]);
    $totalWeight = $v->items->sum(fn ($i) => (float) $i->weight_g);
    $totalCost = (float) $v->items->sum('cost');
    $imgCount = $v->items->sum(fn ($i) => $i->images->count());
@endphp

@push('head')
<style>
/* ملء ارتفاع الشاشة داخل غلاف V2 (نفس قواعد عرض فاتورة البيع) */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .dv-body:has(>.dv-dock)>.dv-lines{min-height:56px}
.gk-root .dv-sheet>.dv-bot{position:static}
html .gk-root .pv2 .cmp-shell__main:has(>.dv-sheet){padding-bottom:0!important}
html.v2-framed .gk-root.cmp-framed .pv2 .cmp-shell{height:auto!important;flex:1 1 auto}
.gk-root .pv2 .dv-sheet .dv-bot{position:static}
[hidden]{display:none!important}
.gk-root .dv-nw{white-space:nowrap}.gk-root .dv-end{margin-inline-start:auto}.gk-root .dv-lnk{cursor:pointer}
.gk-root .dv-grid .dv-ty{display:inline-block;padding:0 5px;border-radius:2px;font-size:12px;line-height:16px;background:#eceff4;color:#475569}.gk-root .dv-grid .dv-ty.w{background:#fff0cc;color:#7a4a00}
.gk-root .dv-grid .dv-sp{display:block;font-size:11.5px;color:var(--c-muted);font-weight:400;margin-top:1px}
.gk-root .pv-th{display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap}
.gk-root .pv-th a{display:block;line-height:0}
.gk-root .pv-th img{width:34px;height:34px;object-fit:cover;border-radius:3px;border:1px solid var(--c-line)}
.gk-root .pv-id{display:flex;flex-wrap:wrap;gap:6px}
.gk-root .pv-id img{height:74px;border-radius:4px;border:1px solid var(--c-line);display:block}
/* لوحة المشاركة */
.gk-root .pvs-w{display:grid;gap:10px;padding:10px 12px}
.gk-root .pvs-r{display:grid;gap:4px;margin:0}.gk-root .pvs-r>label{font-size:12px;color:var(--c-muted)}
.gk-root .pvs-i{display:flex;gap:6px}.gk-root .pvs-i input{flex:1;min-width:0;height:28px;padding:0 8px;border:1px solid #b9c0cb;border-radius:3px;background:#fff}
.gk-root .pvs-ck{display:flex;gap:8px;align-items:flex-start;cursor:pointer;font-size:13px}.gk-root .pvs-ck input{margin-top:3px}
</style>
@endpush

@section('title', 'سند شراء '.$v->voucher_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('purchase-invoices.index') }}" class="cmp-bar__sec" aria-label="المشتريات"><i data-ic="pos" data-s="16"></i><span>المشتريات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('purchase-vouchers.index') }}" class="cmp-bar__page" id="crList">سندات الشراء</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>سند شراء</span> <span class="mono dv-no">{{ $v->voucher_no }}</span> <span class="dv-chip{{ $chip[1] }}">{{ $chip[0] }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="acts">
          <a class="ui-btn ui-btn--soft dv-b" id="bBack" href="{{ route('purchase-vouchers.index') }}" title="السندات (Esc)">السندات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
          @if ($canPrint)<a class="ui-btn ui-btn--soft dv-b" id="bPrint" href="{{ route('purchase-vouchers.print', $v) }}" target="_blank" rel="noopener" title="طباعة السند (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>@endif
          @unless ($locked)
            <span class="dv-sep" aria-hidden="true"></span>
            @if ($canDelete)<button type="button" class="ui-btn ui-btn--danger dv-b dv-dng" id="bDel" title="حذف السند (Del)">حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
            @if ($canLock)<button type="button" class="ui-btn ui-btn--soft dv-b" id="bLock" title="قفل السند نهائيًا">قفل السند</button>@endif
            @if ($canEdit)<a class="ui-btn ui-btn--soft dv-b" id="bEdit" href="{{ route('purchase-vouchers.edit', $v) }}" title="تعديل السند (F3)">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>@endif
          @endunless
          @if ($canInv)<button type="button" class="ui-btn ui-btn--primary dv-b" id="bInv" title="{{ $pi ? 'إنشاء فاتورة شراء جديدة من السند' : 'إنشاء فاتورة شراء من السند' }} (Ctrl+Enter)">{{ $pi ? 'إنشاء فاتورة شراء جديدة' : 'إنشاء فاتورة شراء' }} <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>@endif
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
  @if (session('success'))
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span>{{ session('success') }}</span></div>
  @endif
  @if ($locked)
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>سند مقفل:</b> لا يمكن تعديله أو حذفه. قُفل {{ $fmtDt($v->locked_at) }}@if ($v->lockedBy) — {{ $v->lockedBy->name }}@endif.</span></div>
  @else
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>سند مفتوح:</b> يمكن تعديله أو حذفه حتى يُقفل، والقفل نهائي.</span></div>
  @endif
  @if ($pi)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>فاتورة الشراء المرتبطة {{ $pi->invoice_no }}</b> ({{ $invStatus[$pi->status] ?? $pi->status }}).</span><a class="ui-btn ui-btn--soft ui-btn--sm" href="{{ route('purchase-invoices.show', $pi) }}">فتح الفاتورة</a></div>
  @endif

  <div class="dv-infow" id="fold">
    <button type="button" class="dv-infot" id="foldB" aria-expanded="true" title="طيّ / فتح بيانات السند (Alt+I)"><span class="dv-tw" aria-hidden="true">▼</span> بيانات السند <span class="dv-infos" id="foldS" hidden>{{ $v->partyName() ?: '—' }} · {{ $fmtDate($v->voucher_date) }}</span></button>
    <section class="dv-card dv-info" id="info" aria-label="بيانات السند">
      <div class="dv-v"><span>{{ $v->isSupplier() ? 'المورد' : 'العميل' }}</span><b>{{ $v->partyName() ?: '—' }} <span class="dv-chip{{ $v->isCash() ? ' dv-chip--warnx' : '' }}">{{ $typeLabel }}</span></b></div>
      <div class="dv-v"><span>الجوال</span><b class="mono" dir="ltr">{{ $v->partyPhone() ?: '—' }}</b></div>
      <div class="dv-v"><span>تاريخ السند</span><b class="mono">{{ $fmtDate($v->voucher_date) }}</b></div>
      <div class="dv-v"><span>أنشأه</span><b>{{ $v->createdBy->name ?? '—' }}</b></div>
      <div class="dv-v"><span>رقم الهوية</span><b class="mono" dir="ltr">{{ $v->customer_id_number ?: '—' }}</b></div>
      <div class="dv-v"><span>الجنسية</span><b>{{ $v->nationality?->country_name_ar ?: '—' }}</b></div>
      <div class="dv-v"><span>تاريخ الميلاد</span><b class="mono" dir="ltr">{{ $v->customer_birth_date?->format('Y/m/d') ?: '—' }}</b></div>
      <div class="dv-v"><span>تاريخ القفل</span><b class="mono">{{ $locked ? $fmtDt($v->locked_at) : '—' }}</b></div>
      <div class="dv-v dv-c2"><span>صور الهوية</span><b>
        @if ($v->idImages->count())
          <span class="pv-id">@foreach ($v->idImages as $img)<a href="{{ $imgUrl($img) }}" target="_blank" rel="noopener"><img src="{{ $imgUrl($img) }}" loading="lazy" alt="صورة هوية {{ $loop->iteration }}"></a>@endforeach</span>
        @else
          <span class="dv-dim">لا توجد صور هوية.</span>
        @endif
      </b></div>
      @if ($v->notes)
        <div class="dv-v dv-c2"><span>ملاحظات</span><b class="dv-notes">{{ $v->notes }}</b></div>
      @endif
    </section>
  </div>

  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="القطع">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid">
        <thead><tr><th class="dv-ix">#</th><th>القطعة</th><th>المواصفات</th><th style="width:110px">العيار / الوزن</th><th style="width:90px">الحالة</th><th class="n" style="width:100px">التكلفة</th>@if ($showPrices)<th class="n" style="width:100px">سعر البيع</th><th class="n" style="width:100px">سعر الكرت</th>@endif<th style="width:150px">الصور</th></tr></thead>
        <tbody>
        @foreach ($v->items as $i)
          @php
            $specs = array_filter(['النقاء' => $i->purity, 'اللون' => $i->color], fn ($x) => $x !== null && $x !== '');
            foreach ($i->variantValues as $vv) { if ($vv->definition) { $specs[$vv->definition->name] = $vv->value; } }
            $sp = collect($specs)->map(fn ($val, $k) => $k.': '.$val)->implode(' · ');
          @endphp
          <tr tabindex="0" data-i="{{ $loop->index }}" class="{{ $loop->first ? 'sel' : '' }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            <td class="dv-nm">{{ $i->displayName() }}@if ($i->description)<span class="dv-sp">{{ $i->description }}</span>@endif</td>
            <td class="dv-dim">{{ $sp ?: '—' }}</td>
            <td class="mono">{{ $i->karat ?: '—' }} / {{ $i->weight_g !== null ? $w3($i->weight_g).' جم' : '—' }}</td>
            <td><span class="dv-ty{{ $i->condition === 'used' ? ' w' : '' }}">{{ $i->condition === 'used' ? 'مستعمل' : 'جديد' }}</span></td>
            <td class="n mono dv-key">{{ $fmt($i->cost) }}</td>
            @if ($showPrices)
            <td class="n mono">{{ $fmt($i->sell_price) }}</td>
            <td class="n mono">{{ $i->card_price !== null ? $fmt($i->card_price) : '—' }}</td>
            @endif
            <td>@if ($i->images->count())<span class="pv-th">@foreach ($i->images as $img)<a href="{{ $imgUrl($img) }}" target="_blank" rel="noopener"><img src="{{ $imgUrl($img) }}" loading="lazy" alt="صورة القطعة {{ $loop->parent->iteration }}"></a>@endforeach</span>@else<span class="dv-dim">—</span>@endif</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="dv-gfoot"><span>{{ $v->items->count() }} قطعة · الوزن {{ number_format($totalWeight, 3) }} جم · {{ $imgCount }} صورة</span><span class="dv-gfoot__sp"></span><span class="dv-faint" id="gHint">للقراءة فقط</span></div>
    </section>

    <aside class="dv-dock" aria-label="تفاصيل السند" id="dock">
      <div class="dv-dock__g">
        <button type="button" class="dv-dk" data-dk="share" id="dk-share" aria-expanded="false" title="Alt+1">مشاركة السند</button>
        <button type="button" class="dv-dk" data-dk="linked" id="dk-linked" aria-expanded="false" title="Alt+2">المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></button>
      </div>
      <div class="dv-dock__g dv-dock__g--m">
        <button type="button" class="dv-dk" data-dk="log" id="dk-log" aria-expanded="false" title="Alt+3">سجل المستند</button>
      </div>

      @include('v2.purchase-vouchers._share', ['voucher' => $v, 'shareUrl' => $shareUrl, 'canInv' => $canInv, 'warehouses' => $warehouses ?? [], 'suggested' => $suggestedWarehouseId ?? null])

      <section class="dv-gb dv-pop dv-pop--r" id="pop-linked" hidden aria-label="المستندات المرتبطة">
        <h3>المستندات المرتبطة <span class="dv-n">{{ $linkedCount }}</span></h3>
        @if ($pi)
          <table class="dv-mt"><tbody>
            <tr><td><a class="dv-lnk mono" href="{{ route('purchase-invoices.show', $pi) }}">{{ $pi->invoice_no }}</a></td><td class="dv-dim">فاتورة شراء · {{ $invStatus[$pi->status] ?? $pi->status }}</td><td class="n mono"></td></tr>
          </tbody></table>
        @else
          <p class="dv-none">لا توجد فاتورة شراء مرتبطة بهذا السند بعد.</p>
        @endif
      </section>

      <section class="dv-gb dv-sf dv-pop dv-pop--m" id="pop-log" hidden aria-label="سجل المستند">
        <h3>سجل المستند</h3>
        <ul class="erp-log">
          <li{!! ! $locked ? ' class="is-now"' : '' !!}><span>أُنشئ السند <small class="mono">{{ $v->voucher_no }}</small><small>بواسطة {{ $v->createdBy->name ?? '—' }}</small></span><time>{{ $fmtDt($v->created_at) }}</time></li>
          @if ($pi)
            <li><span>رُبط بفاتورة الشراء <small class="mono">{{ $pi->invoice_no }}</small></span><time>{{ $fmtDt($pi->created_at) }}</time></li>
          @endif
          @if ($locked)
            <li class="is-now"><span>قُفل السند<small>بواسطة {{ $v->lockedBy->name ?? '—' }}</small></span><time>{{ $fmtDt($v->locked_at) }}</time></li>
          @endif
        </ul>
      </section>
    </aside>
  </div>

  <div class="dv-bot" id="bot" aria-label="الإجماليات">
    <div class="dv-bot__c" id="botc">
      <button type="button" class="dv-botT" id="bDet" title="طيّ / فتح التفاصيل (Alt+D)" aria-expanded="true"><span class="dv-tw" aria-hidden="true">▼</span><span id="bDetT">طيّ</span></button>
      <div class="dv-pay" data-fold><span class="dv-pay__t">السند</span><div class="dv-pay__s"><span>{{ $v->partyName() ?: '—' }} · {{ $typeLabel }}</span></div></div>
      <span class="dv-bot__sp"></span>
      <div class="dv-totals" data-fold><div><span>عدد القطع</span><b class="mono">{{ $v->items->count() }}</b></div><div><span>إجمالي الوزن (جم)</span><b class="mono">{{ number_format($totalWeight, 3) }}</b></div><div><span>الصور</span><b class="mono">{{ $imgCount + $v->idImages->count() }}</b></div></div>
      <span class="dv-bsep" aria-hidden="true" data-fold></span>
      <div class="dv-grand"><span>إجمالي المبلغ المدفوع للعميل</span><b class="mono">{{ $fmt($totalCost) }} <small>{{ $cur }}</small></b><p data-fold>{{ \App\Support\NumberToArabicWords::amountInWords($totalCost) }}</p></div>
    </div>
  </div>
</div>

@unless ($locked)
  @if ($canLock)<form id="fLock" method="POST" action="{{ route('purchase-vouchers.lock', $v) }}" hidden>@csrf @method('PATCH')</form>@endif
  @if ($canDelete)<form id="fDel" method="POST" action="{{ route('purchase-vouchers.destroy', $v) }}" hidden>@csrf @method('DELETE')</form>@endif
@endunless
@endsection

@section('gk_keys')
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
  @if (! $locked && $canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if (! $locked && $canDelete)<span><kbd dir="ltr">Del</kbd> حذف</span>@endif
  @if ($canInv)<span><kbd dir="ltr">Ctrl+Enter</kbd> إنشاء فاتورة شراء</span>@endif
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين القطع</span>
  <span><kbd dir="ltr">Alt+1…3</kbd> اللوحات</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var LIST = @json(route('purchase-vouchers.index')), NO = @json($v->voucher_no);
  var DK = ['share', 'linked', 'log'];
  var sel = 0, dock = null;
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };

  /* ---- اللوحات (dock) ---- */
  function setDock(k) {
    if (k && !$('#pop-' + k)) return;
    dock = dock === k ? null : k;
    $$('.dv-dk').forEach(function (b) { var on = b.dataset.dk === dock; b.classList.toggle('is-on', on); b.setAttribute('aria-expanded', on ? 'true' : 'false'); });
    $$('.dv-pop').forEach(function (p) { p.hidden = p.id !== 'pop-' + dock; });
  }
  /* ---- طيّ بيانات السند / الشريط السفلي ---- */
  function setFold(v) { $('#fold').classList.toggle('is-shut', v); $('#foldB').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#foldS').hidden = !v; $('#info').hidden = v; try { localStorage.setItem('giark.dvInfoShut', v ? '1' : '0'); } catch (e) {} }
  function setBot(v) { $('#botc').classList.toggle('is-shut', v); $$('#botc [data-fold]').forEach(function (n) { n.style.display = v ? 'none' : ''; }); $('#bDet').setAttribute('aria-expanded', v ? 'false' : 'true'); $('#bDetT').textContent = v ? 'التفاصيل' : 'طيّ'; try { localStorage.setItem('giark.dvBotShut', v ? '1' : '0'); } catch (e) {} }
  var infoShut = false, botShut = false;
  try { infoShut = localStorage.getItem('giark.dvInfoShut') === '1'; botShut = localStorage.getItem('giark.dvBotShut') === '1'; } catch (e) {}
  setFold(infoShut); setBot(botShut);

  /* ---- إجراءات تحتاج تأكيدًا: القفل والحذف وتجديد رابط المشاركة ---- */
  function confirmSubmit(form, msg, ok, tone, title) {
    if (!form || dlgOpen()) return;
    GkUi.confirm(msg, { ok: ok, title: title, tone: tone }).then(function (yes) { if (yes) { form.dataset.ok = '1'; form.submit(); } });
  }
  function act(k) {
    if (k === 'lock') confirmSubmit($('#fLock'), 'بعد القفل لا يمكن تعديل السند أو حذفه نهائيًا. متابعة؟', 'قفل السند', 'info', 'قفل السند ' + NO + '؟');
    else if (k === 'del') confirmSubmit($('#fDel'), 'سيتوقف رابط المشاركة أيضًا ولا يمكن التراجع عن الحذف.', 'حذف', 'danger', 'حذف سند الشراء ' + NO + '؟');
  }
  $$('form[data-cfm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (f.dataset.ok) return; e.preventDefault(); confirmSubmit(f, f.dataset.cfm, 'متابعة', 'danger', 'تأكيد'); }); });

  /* ---- المفضلة (نفس مفتاح الغلاف v2.fav.<ws>) ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#bFav').classList.toggle('is-on', on); }
  $('#bFav').addEventListener('click', function () {
    if (!window.V2) return; var list = V2.favs(), i = list.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { list.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { list.push({ url: V2.currentUrl(), title: 'سند شراء ' + NO }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, list); paintFav();
  });
  paintFav();

  /* ---- الصفوف ---- */
  var rows = $$('#grid tbody tr');
  function focusRow(x) { sel = Math.max(0, Math.min(rows.length - 1, x)); rows.forEach(function (r, i) { r.classList.toggle('sel', i === sel); }); if (rows[sel]) rows[sel].focus(); }
  rows.forEach(function (r, i) { r.addEventListener('click', function () { focusRow(i); }); });

  /* ---- النقر ---- */
  document.addEventListener('click', function (e) {
    var d = e.target.closest('[data-dk]'); if (d) { setDock(d.dataset.dk); return; }
    if (e.target.closest('#bDel')) { act('del'); return; }
    if (e.target.closest('#bLock')) { act('lock'); return; }
    if (e.target.closest('#foldB')) { setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.target.closest('#bDet')) { setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (!e.target.closest('.dv-pop') && dock) setDock(dock);
  });

  /* ---- لوحة المفاتيح ---- */
  document.addEventListener('keydown', function (e) {
    if (dlgOpen()) return;
    var k = e.key, c = e.code, ta = document.activeElement && /^(TEXTAREA|INPUT|SELECT)$/.test(document.activeElement.tagName);
    if (ta && k !== 'Escape' && !(e.altKey || (e.ctrlKey && e.shiftKey))) return;
    var dm = /^Digit([1-3])$/.exec(c); if (e.altKey && dm) { e.preventDefault(); setDock(DK[+dm[1] - 1]); return; }
    if (e.altKey && c === 'KeyI') { e.preventDefault(); setFold(!$('#fold').classList.contains('is-shut')); return; }
    if (e.altKey && c === 'KeyD') { e.preventDefault(); setBot(!$('#botc').classList.contains('is-shut')); return; }
    if (e.ctrlKey && c === 'KeyP') { var pr = $('#bPrint'); if (pr) { e.preventDefault(); window.open(pr.href, '_blank'); } return; }
    if (e.ctrlKey && !e.shiftKey && k === 'Enter') { var iv = $('#bInv'); if (iv) { e.preventDefault(); iv.click(); } return; }
    if (c === 'F3') { var ed = $('#bEdit'); if (ed) { e.preventDefault(); location.href = ed.href; } return; }
    if (k === 'Escape') { e.preventDefault(); var dg = document.getElementById('dlgW'); if (dg && dg.style.display === 'grid') { dg.style.display = 'none'; return; } if (dock) { setDock(dock); focusRow(sel); return; } location.href = LIST; return; }
    var ae = document.activeElement || document.body, onRow = ae.matches && ae.matches('#grid tbody tr'), inBody = ae === document.body;
    if (k === 'Delete' && !e.ctrlKey && (onRow || inBody) && $('#bDel')) { e.preventDefault(); act('del'); return; }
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
