@extends('v2.layouts.gk')
{{-- V2 · دفتر الأستاذ — بنمط القوائم المعتمد (فواتير/سندات): شريط ملخص + تبويبات (كل حساب/الطرف) + لوحة «تصفية» + جدول حركات موحّد + صف إجماليات ثابت.
     المتغيرات: $accounts $ledgers $accountIds $from $to $partyType $partyInput $partyLedger $partyOptions
     التصفية بالحساب/الفترة/الطرف من جهة الخادم (GET)؛ التبويب والبحث والترقيم من جهة المتصفح. --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $dash = fn ($n) => (float) $n > 0 ? number_format((float) $n, 2) : '—';
    $accJs = $accounts->map(fn ($a) => ['id' => $a->id, 'c' => $a->code, 'n' => $a->name_ar])->values();
    $printQ = array_filter(['account_id' => $accountIds->all(), 'from' => $from, 'to' => $to, 'party_type' => $partyLedger ? $partyType : null, 'party' => $partyLedger ? $partyInput : null]);
    $has = $ledgers->isNotEmpty() || $partyLedger;
    $gOpen = $ledgers->sum(fn ($l) => (float) ($l['opening_balance'] ?? 0));
    $gDeb = $ledgers->sum(fn ($l) => (float) $l['total_debit']);
    $gCre = $ledgers->sum(fn ($l) => (float) $l['total_credit']);
    $gClo = $ledgers->sum(fn ($l) => (float) $l['closing_balance']);
    $gMov = $ledgers->sum(fn ($l) => $l['rows']->count());
    if ($ledgers->isEmpty() && $partyLedger) { $gOpen = (float) $partyLedger['opening']; $gDeb = (float) $partyLedger['debit']; $gCre = (float) $partyLedger['credit']; $gClo = (float) $partyLedger['closing']; $gMov = $partyLedger['rows']->count(); }
    $canPrint = current_employee_can_route('accounting.reports.general-ledger.print');
    $fd = fn ($d) => str_replace('-', '/', (string) $d);
    /* مصادر الحركة = تبويبات: كل حساب + الطرف */
    $srcs = [];
    foreach ($ledgers as $l) { $srcs[] = ['k' => 'a'.$l['account']->id, 'label' => $l['account']->name_ar, 'code' => $l['account']->code, 'n' => $l['rows']->count(), 'closing' => (float) $l['closing_balance']]; }
    if ($partyLedger) { $srcs[] = ['k' => 'p', 'label' => ($partyLedger['type'] === 'customer' ? 'العميل: ' : 'المورد: ').$partyLedger['party']->name, 'code' => '#'.$partyLedger['party']->number, 'n' => $partyLedger['rows']->count(), 'closing' => (float) $partyLedger['closing']]; }
    $multi = count($srcs) > 1;
    $nf = ($from || $to ? 1 : 0) + ($partyLedger ? 1 : 0) + ($accountIds->count() ? 1 : 0);
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp
@push('head')
<style>
.gk-root{--tt:#0b7285}
.gk-root .tt-bar{--tt:#0b7285}.gk-root .tt-pg.is-on{border-color:#0b7285;background:#0b7285;color:#fff}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root .st-sum{display:flex;gap:0;border:1px solid var(--c-line);background:#fff;margin:8px 10px 0;border-radius:4px;flex-wrap:wrap}
.gk-root .st-sum>div{padding:6px 16px;border-inline-start:1px solid var(--c-line);display:flex;gap:8px;align-items:baseline;font-size:12px;color:var(--c-muted)}
.gk-root .st-sum>div:first-child{border-inline-start:0}
.gk-root .st-sum b{font-size:15px;color:var(--c-ink)}
.gk-root .st-sum .big b{font-size:17px;color:#0b7285}
.gk-root .st-sum .big.cr b{color:#b4540a}
.gk-root .st-sum .note{margin-inline-start:auto;font-size:11.5px}
/* منتقي الحسابات داخل لوحة التصفية */
.gk-root .gl-pick{position:relative;flex:none;width:100%}
.gk-root .gl-pick__box{display:flex;flex-wrap:wrap;gap:4px;align-items:center;border:1px solid var(--c-line);background:#fff;border-radius:4px;padding:3px 6px;min-height:34px;cursor:text}
.gk-root .gl-pick__box input{border:0;outline:0;flex:1;min-width:110px;font:inherit;font-size:12.5px;background:transparent;height:24px}
.gk-root .gl-chip{display:inline-flex;gap:5px;align-items:center;background:#e6f4f7;color:#0b7285;border-radius:3px;padding:1px 6px;font-size:12px}
.gk-root .gl-chip button{border:0;background:none;color:inherit;cursor:pointer;font-size:13px;line-height:1;padding:0}
.gk-root .gl-dd{position:absolute;top:100%;inset-inline:0;z-index:30;background:#fff;border:1px solid var(--c-line);box-shadow:0 6px 18px rgba(11,42,134,.14);max-height:210px;overflow:auto;border-radius:4px;margin-top:2px}
.gk-root .gl-dd div{padding:5px 10px;font-size:12px;cursor:pointer;display:flex;gap:8px}
.gk-root .gl-dd div:hover,.gk-root .gl-dd div.on{background:#eef7f9}
.gk-root .gl-dd .mono{color:#0b7285}
.gk-root .gl-sel select,.gk-root .gl-sel input{width:100%}
.gk-root .gl-t .ac{display:none}.gk-root .gl-t tr.gl-gh td{background:#e6f4f7;color:#0b7285;font-weight:700;padding-block:5px;border-top:1px solid #b9dde4}.gk-root .gl-t tr.gl-gh .m{font-weight:400;color:var(--c-muted);margin-inline-start:10px}
.gk-root .gl-t tr.st-op td{background:#fffdf0;color:#6b5a1a}
.gk-root .gl-t tr.st-op td:last-child{font-weight:600}
.gk-root .gl-tabs .lst-tab .mono{color:#0b7285;margin-inline-end:4px;font-size:11px}
.gk-root .gl-tabs{overflow-x:auto;max-width:100%}.gk-root .gl-tabs .lst-tab{flex:none}
.gk-root .gl-neg{color:#b4540a}.gk-root #lst-fpanel{flex:none!important;height:auto!important;max-height:none!important;display:block}.gk-root #lst-fpanel[hidden]{display:none!important}.gk-root #flt{flex-wrap:wrap;align-items:flex-end}.gk-root .gl-tabs{flex:0 1 auto;width:auto}
</style>
@endpush
@section('title', 'دفتر الأستاذ')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'دفتر الأستاذ', 'rnote' => $has ? $gMov.' حركة' : null, 'rtools' => ($has && $canPrint) ? '<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.general-ledger.print', $printQ)).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>' : ''])
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="st-sum">
    @if ($from)<div>الافتتاحي <b class="mono">{{ $fmt($gOpen) }}</b></div>@endif<div>مدين <b class="mono">{{ $fmt($gDeb) }}</b></div><div>دائن <b class="mono">{{ $fmt($gCre) }}</b></div>
    <div class="big {{ $gClo < 0 ? 'cr' : '' }}">الرصيد الختامي <b class="mono">{{ $fmt($gClo) }}</b> <span>ر.س</span></div><div>الحركات <b class="mono">{{ $gMov }}</b></div>
    <div class="note">{{ ($from || $to) ? $fd($from).' – '.$fd($to) : 'كل الفترات' }} · القيود المرحَّلة فقط</div>
  </div>

  <div class="lst-tabs" role="group" aria-label="الحساب">
    <div class="lst-seg gl-tabs" id="tabs">
      @if ($multi)
        <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true">الكل <b>{{ $gMov }}</b></button>
        @foreach ($srcs as $s)<button type="button" class="lst-tab" data-v="{{ $s['k'] }}" aria-pressed="false" title="{{ $s['label'] }}"><span class="mono">{{ $s['code'] }}</span>{{ \Illuminate\Support\Str::limit($s['label'], 22) }} <b>{{ $s['n'] }}</b></button>@endforeach
      @elseif ($srcs)
        <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true"><span class="mono">{{ $srcs[0]['code'] }}</span>{{ $srcs[0]['label'] }} <b>{{ $srcs[0]['n'] }}</b></button>
      @else
        <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true">لم يُختر حساب</button>
      @endif
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $has ? 0 : 1 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route('accounting.reports.general-ledger') }}" role="search" aria-label="اختيار الحسابات والفترة">
      <div class="ui-field gl-pick-f" style="flex:1 1 100%"><label class="ui-field__label">الحسابات</label>
        <div class="gl-pick" id="pick" style="min-width:0"><div class="gl-pick__box" id="box"><span id="chips" style="display:contents"></span><input id="acq" type="search" autocomplete="off" placeholder="ابحث لإضافة حساب (الكود أو الاسم)…"></div><div class="gl-dd" id="dd" hidden></div></div></div>
      <span id="hid" hidden></span>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ $fd($from) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ $fd($to) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="pt" class="ui-field__label">حركة طرف</label><div class="ui-field__control"><select id="pt" name="party_type" class="ui-input ui-input--soft"><option value="">—</option><option value="customer"@selected($partyType === 'customer')>عميل</option><option value="supplier"@selected($partyType === 'supplier')>مورد</option></select></div></div>
        <div class="ui-field ui-field--src"><label for="pp" class="ui-field__label">الطرف (رقم أو اسم)</label><div class="ui-field__control"><input id="pp" name="party" list="plist" value="{{ $partyInput }}" class="ui-input ui-input--soft" autocomplete="off"><datalist id="plist"></datalist></div></div>
        <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث في الوصف</label>
          <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span><input id="f-q" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="وصف القيد أو رقمه…" autocomplete="off"></div></div>
        <div class="lst-flt__reset"><button type="submit" class="ui-btn ui-btn--primary" id="apply">تطبيق</button>@if ($has)<a class="ui-btn ui-btn--plain" id="rst" href="{{ route('accounting.reports.general-ledger') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a>@endif</div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="دفتر الأستاذ">
      <div class="tt-bar tt-bar--one" id="ttbar" hidden>
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" data-native>@foreach ([25, 50, 100] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select></label>
        <nav class="tt-pager tt-pager--mini" id="pager" aria-label="تنقل الصفحات"><span class="tt-pager__info" id="pinfo"></span>
          <div class="tt-pager__btns"><button type="button" class="tt-pg tt-pg--ico" id="pPrev" aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</button><span class="tt-pg-of" id="pOf"></span><button type="button" class="tt-pg tt-pg--ico" id="pNext" aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</button></div></nav>
      </div>
      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        @if ($has)
        <table class="ui-table lst-grid gl-t{{ $multi ? '' : ' gl-one' }}" id="grid">
          <thead><tr><th style="width:96px">التاريخ</th><th style="width:96px">رقم القيد / المرجع</th><th class="ac" style="width:220px">الحساب</th><th class="lst-grow">الوصف</th><th class="is-end" style="width:130px">مدين</th><th class="is-end" style="width:130px">دائن</th><th class="is-end" style="width:150px">الرصيد (ر.س)</th></tr></thead>
          <tbody id="tb">
          @foreach ($ledgers as $l)
            @php $k = 'a'.$l['account']->id; $al = $l['account']->code.' — '.$l['account']->name_ar; @endphp
            @if ($multi)<tr class="gl-gh" data-k="{{ $k }}" data-h="1" data-d="0" data-c="0" data-s=""><td colspan="6">{{ $l['account']->name_ar }} <span class="mono">{{ $l['account']->code }}</span><span class="m">{{ $l['rows']->count() }} حركة · الختامي <b class="mono">{{ $fmt($l['closing_balance']) }}</b></span></td></tr>@endif
            @if ($from)<tr class="lst-row st-op" data-k="{{ $k }}" data-d="0" data-c="0" data-s="رصيد افتتاحي"><td class="mono">{{ $fd($from) }}</td><td>—</td><td class="ac">{{ $al }}</td><td class="lst-grow">رصيد افتتاحي</td><td class="is-end mono">—</td><td class="is-end mono">—</td><td class="is-end mono">{{ $fmt($l['opening_balance']) }}</td></tr>@endif
            @foreach ($l['rows'] as $r)
              <tr class="lst-row" data-k="{{ $k }}" data-d="{{ (float) $r['debit'] }}" data-c="{{ (float) $r['credit'] }}" data-s="{{ $r['entry_no'].' '.$r['description'] }}"><td class="mono">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('Y/m/d') }}</td><td class="mono">{{ $r['entry_no'] }}</td><td class="ac" title="{{ $al }}">{{ $al }}</td><td class="lst-grow">{{ $r['description'] }}</td><td class="is-end mono">{{ $dash($r['debit']) }}</td><td class="is-end mono">{{ $dash($r['credit']) }}</td><td class="is-end mono{{ $r['running_balance'] < 0 ? ' gl-neg' : '' }}">{{ $fmt($r['running_balance']) }}</td></tr>
            @endforeach
          @endforeach
          @if ($partyLedger)
            @php $pl = $partyLedger; $pn = ($pl['type'] === 'customer' ? 'العميل: ' : 'المورد: ').$pl['party']->name; @endphp
            @if ($multi)<tr class="gl-gh" data-k="p" data-h="1" data-d="0" data-c="0" data-s=""><td colspan="6">{{ $pn }} <span class="m">{{ $pl['rows']->count() }} حركة · الختامي <b class="mono">{{ $fmt($pl['closing']) }}</b></span></td></tr>@endif
            @if ($from)<tr class="lst-row st-op" data-k="p" data-d="0" data-c="0" data-s="رصيد افتتاحي"><td class="mono">{{ $fd($from) }}</td><td>—</td><td class="ac">{{ $pn }}</td><td class="lst-grow">رصيد افتتاحي</td><td class="is-end mono">—</td><td class="is-end mono">—</td><td class="is-end mono">{{ $fmt($pl['opening']) }}</td></tr>@endif
            @foreach ($pl['rows'] as $r)
              <tr class="lst-row" data-k="p" data-d="{{ (float) $r['debit'] }}" data-c="{{ (float) $r['credit'] }}" data-s="{{ $r['ref_no'].' '.$r['type'].' '.$r['note'] }}"><td class="mono">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('Y/m/d') }}</td><td class="mono">{{ $r['ref_no'] }}</td><td class="ac" title="{{ $pn }}">{{ $pn }}</td><td class="lst-grow">{{ $r['type'] }}@if (!empty($r['account'])) · {{ $r['account'] }}@endif @if (!empty($r['note'])) — {{ $r['note'] }}@endif</td><td class="is-end mono">{{ $dash($r['debit']) }}</td><td class="is-end mono">{{ $dash($r['credit']) }}</td><td class="is-end mono{{ $r['running_balance'] < 0 ? ' gl-neg' : '' }}">{{ $fmt($r['running_balance']) }}</td></tr>
            @endforeach
          @endif
          </tbody>
          <tfoot id="tf"><tr data-testid="gl-account-totals"><td colspan="3">الإجمالي · <span id="cn">{{ $gMov }}</span> حركة <span class="lst-dim" id="cbal-l">/ الرصيد الختامي</span></td><td class="is-end mono" id="td">{{ $fmt($gDeb) }}</td><td class="is-end mono" id="tc">{{ $fmt($gCre) }}</td><td class="is-end mono" id="tcl" data-testid="party-ledger-closing">{{ $fmt($gClo) }}</td></tr></tfoot>
        </table>
        <div class="lst-state" id="state" hidden><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد حركات تطابق البحث الحالي.</p><button type="button" class="ui-btn ui-btn--soft" id="rst2">مسح البحث</button></div></div>
        @else
          <div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">اختر حسابًا أو أكثر</b><br>من «تصفية» أضف حسابًا (أو طرفًا) ثم اضغط «تطبيق» لاستعراض حركته.</p></div></div>
        @endif
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $gMov }} حركة · الرصيد الجاري يُحسب لكل حساب على حدة</span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Alt+F</kbd> تصفية</span><span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>@if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var fmt = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var ACC = @json($accJs), SEL = @json($accountIds->all()), CLOSE = @json(collect($srcs)->mapWithKeys(fn ($s) => [$s['k'] => $s['closing']])), TOTAL_CLOSE = {{ (float) $gClo }};
  var PARTY = @json(['customer' => $partyOptions['customer']->map(fn ($p) => $p->number.' — '.$p->name)->values(), 'supplier' => $partyOptions['supplier']->map(fn ($p) => $p->number.' — '.$p->name)->values()]);

  /* ---- لوحة التصفية ---- */
  function openF(open) { $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open)); }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  if ($('#lst-fpanel').dataset.active === '1') openF(true);

  /* ---- منتقي الحسابات ---- */
  var byId = {}; ACC.forEach(function (a) { byId[a.id] = a; });
  var inp = $('#acq'), dd = $('#dd'), list = [], sel = 0;
  function draw() {
    $('#chips').innerHTML = SEL.map(function (id) { var a = byId[id]; return a ? '<span class="gl-chip" data-x="' + id + '"><span class="mono">' + a.c + '</span> ' + a.n + '<button type="button" aria-label="إزالة">×</button></span>' : ''; }).join('');
    $('#hid').innerHTML = SEL.map(function (id) { return '<input type="hidden" name="account_id[]" value="' + id + '">'; }).join('');
  }
  $('#chips').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; var id = b.closest('[data-x]').dataset.x; SEL = SEL.filter(function (i) { return String(i) !== id; }); draw(); });
  $('#box').addEventListener('click', function () { inp.focus(); });
  function show() {
    var q = inp.value.trim().toLowerCase();
    list = ACC.filter(function (a) { return SEL.indexOf(a.id) < 0 && (!q || (a.c + ' ' + a.n).toLowerCase().indexOf(q) > -1); }).slice(0, 60); sel = 0;
    dd.innerHTML = list.map(function (a, i) { return '<div data-i="' + i + '"' + (i ? '' : ' class="on"') + '><b class="mono">' + a.c + '</b>' + a.n + '</div>'; }).join('') || '<div>لا نتائج</div>'; dd.hidden = false;
  }
  function add(i) { var a = list[i]; if (!a) return; SEL.push(a.id); inp.value = ''; dd.hidden = true; draw(); }
  inp.addEventListener('focus', show); inp.addEventListener('input', show);
  dd.addEventListener('mousedown', function (e) { var d = e.target.closest('[data-i]'); if (d) { e.preventDefault(); add(+d.dataset.i); inp.focus(); } });
  document.addEventListener('mousedown', function (e) { if (!e.target.closest('#pick')) dd.hidden = true; });
  inp.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(0, Math.min(list.length - 1, sel + (e.key === 'ArrowDown' ? 1 : -1))); [].forEach.call(dd.children, function (d, i) { d.classList.toggle('on', i === sel); }); }
    else if (e.key === 'Enter') { e.preventDefault(); if (!dd.hidden && list.length) add(sel); else $('#flt').submit(); }
    else if (e.key === 'Escape') { dd.hidden = true; }
  });
  function plist() { var t = $('#pt').value; $('#plist').innerHTML = (PARTY[t] || []).map(function (s) { return '<option value="' + s.replace(/"/g, '&quot;') + '">'; }).join(''); }
  $('#pt').addEventListener('change', plist); plist(); draw();

  /* ---- التبويب + البحث + الترقيم (من جهة المتصفح) ---- */
  var grid = $('#grid'); if (grid) {
    var rows = $$('#tb tr[data-k]'), tab = '', page = 1, per = 25, q = $('#f-q');
    function apply() {
      var s = q.value.trim().toLowerCase(), vis = [], d = 0, c = 0, mov = 0, keys = {};
      rows.forEach(function (r) {
        if (r.dataset.h) return;
        r._ok = (!tab || r.dataset.k === tab) && (!s || r.dataset.s.toLowerCase().indexOf(s) > -1);
        if (r._ok) { d += parseFloat(r.dataset.d); c += parseFloat(r.dataset.c); keys[r.dataset.k] = 1; if (!r.classList.contains("st-op")) mov++; }
      });
      rows.forEach(function (r) { if (r.dataset.h) r._ok = !tab && !!keys[r.dataset.k]; if (r._ok) vis.push(r); });
      var last = Math.max(1, Math.ceil(vis.length / per)); page = Math.min(page, last);
      var from = (page - 1) * per, to = from + per;
      rows.forEach(function (r) { r.hidden = true; });
      vis.forEach(function (r, i) { r.hidden = !(i >= from && i < to); });
      
      var clo = tab ? (CLOSE[tab] || 0) : (s ? null : TOTAL_CLOSE);
      $('#cn').textContent = mov; $('#td').textContent = fmt(d); $('#tc').textContent = fmt(c);
      $('#tcl').textContent = clo === null ? '—' : fmt(clo); $('#cbal-l').hidden = clo === null;
      grid.hidden = !vis.length; $('#state').hidden = !!vis.length;
      $('#ttbar').hidden = vis.length <= 25;
      $('#pinfo').textContent = 'صفحة ' + page + ' من ' + last; $('#pOf').textContent = page + ' / ' + last;
      $('#pPrev').disabled = page <= 1; $('#pNext').disabled = page >= last;
      $('#finfo').textContent = Math.min(per, Math.max(0, vis.length - from)) + ' من ' + vis.length + ' حركة · الرصيد الجاري يُحسب لكل حساب على حدة';
    }
    $('#tabs').addEventListener('click', function (e) { var b = e.target.closest('.lst-tab'); if (!b) return; tab = b.dataset.v; page = 1; $$('#tabs .lst-tab').forEach(function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); });
    q.addEventListener('input', function () { page = 1; apply(); });
    q.form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target === q) e.preventDefault(); });
    $('#per').addEventListener('change', function () { per = +this.value; page = 1; apply(); });
    $('#pPrev').addEventListener('click', function () { page--; apply(); }); $('#pNext').addEventListener('click', function () { page++; apply(); });
    $('#rst2').addEventListener('click', function () { q.value = ''; apply(); });
    apply();
  }

  /* ---- المفضلة + الاختصارات ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'دفتر الأستاذ' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
  var bp = $('#bPrint');
  document.addEventListener('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && !e.shiftKey && e.code === 'KeyF') { e.preventDefault(); openF(true); $('#f-q').focus(); }
    else if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); }
    else if (mod && !e.altKey && e.code === 'KeyP' && bp) { e.preventDefault(); window.open(bp.href, '_blank'); }
  });
});
</script>
@endpush
