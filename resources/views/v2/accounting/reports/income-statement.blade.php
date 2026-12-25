@extends('v2.layouts.gk')
{{-- V2 · قائمة الدخل (التصميم المعتمد: شريط ملخص + زر «تصفية» + جدول بعرض كامل). المتغيرات: $data $from $to --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $neg = fn ($n) => '('.number_format((float) $n, 2).')';
    $lines = [
        ['sec', 'نتائج النشاط'],
        ['row', 'الإيرادات', 'revenue', '+', 'revenue'],
        ['row', '(-) تكلفة الإيرادات', 'cost_of_sales', '-', 'cost_of_sales'],
        ['sub', 'مجمل الدخل', 'gross_profit'],
        ['row', '(-) مصروفات النشاط', 'activity_expenses', '-', 'activity_expenses'],
        ['row', '(-) المصاريف العمومية والإدارية', 'administrative_expenses', '-', 'administrative_expenses'],
        ['sub', 'مجموع المصاريف التشغيلية', 'expenses', '-'],
        ['sub', 'صافي الدخل من النشاط', 'operating_profit'],
        ['sec', 'بنود أخرى'],
        ['row', '(+) إيرادات أخرى', 'other_income', '+', 'other_income'],
        ['row', '(-) مصروفات أخرى', 'other_expense', '-', 'other_expense'],
        ['row', '(-) التكاليف التمويلية', 'finance_costs', '-', 'finance_costs'],
        ['sub', 'صافي الدخل قبل الزكاة', 'profit_before_zakat'],
        ['row', '(-) مخصص الزكاة', 'zakat', '-', 'zakat'],
        ['tot', 'صافي دخل السنة', 'net_profit'],
    ];
    $pos = $data['net_profit'] >= 0;
    $rev = (float) $data['revenue'];
    $pct = fn ($n) => abs($rev) < 0.005 ? '—' : number_format(((float) $n) / $rev * 100, 1).'%';
    $printUrl = route('accounting.reports.income-statement.print', array_filter(['from' => $from, 'to' => $to]));
@endphp

@push('head')
@include('v2.parties._css')
<style>
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#fff!important}
.gk-root .cmp-sub.is-page,.gk-root #page{margin:0!important;border-radius:0!important;max-width:none!important;flex:1 1 0!important;min-height:0!important;background:#fff!important;display:flex!important;flex-direction:column;padding:0}
.gk-root .st-fp{width:auto;gap:12px;align-items:flex-end;right:10px;left:auto;inset-inline-end:auto}.gk-root .st-fp .ui-field--date{width:200px;flex:none}.gk-root .st-fp .ui-date__chev{display:none}
.gk-root #page .is-body{flex:1 1 0!important;min-height:0!important;overflow:auto;background:#fff}.gk-root #page{display:flex!important;flex-direction:column!important}.gk-root #page .st-flt .ui-btn{height:28px!important;min-height:28px!important;padding-block:0!important;font-size:12px}.gk-root #page .st-bar{margin-top:auto}
.gk-root .is-t{width:100%;border-collapse:collapse;table-layout:fixed}
.gk-root .is-t th{height:24px;font-size:13px;font-weight:600;text-align:right;padding:0 12px;background:#e9ecf1;color:#000;border-bottom:1px solid var(--c-line);white-space:nowrap;position:sticky;top:0;z-index:2}
.gk-root .is-t td{height:23px;padding:0 12px;border-bottom:1px solid #eef1f5;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gk-root .is-t .e{text-align:left}
.gk-root .is-t .w0{width:420px}.gk-root .is-t .w1{width:170px}.gk-root .is-t .w2{width:130px}
.gk-root .is-t tbody tr:hover{background:#f6f9ff}
.gk-root .is-t tr.g td{font-weight:700;background:#fafbfc}
.gk-root .is-t tr.sec td{background:#eef3f4;font-weight:700}
.gk-root .is-t tr.tot td{font-weight:700;background:#f1f6f8;border-top:1px solid var(--c-line);height:26px}
.gk-root .is-t .tg{border:0;background:none;cursor:pointer;width:18px;color:#777;padding:0}
.gk-root .is-t .dim{color:#888}
.gk-root .is-t .neg{color:#c4293a}.gk-root .is-t .okc{color:#16856b}
.gk-root .st-sum .big.ok b{color:#16856b}.gk-root .st-sum .big.bad b{color:#c4293a}
</style>
@endpush

@section('title', 'قائمة الدخل')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">قائمة الدخل</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">قائمة الدخل</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts" id="bar">
        <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bAll">عرض كل التفاصيل</button>
        <a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" target="_blank" href="{{ $printUrl }}">طباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></a>
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page is-page" id="page">
  <div class="st-sum">
    <div>الإيرادات <b class="mono">{{ $fmt($data['revenue']) }}</b></div>
    <div>مجمل الدخل <b class="mono">{{ $fmt($data['gross_profit']) }}</b></div>
    <div>صافي الدخل من النشاط <b class="mono">{{ $fmt($data['operating_profit']) }}</b></div>
    <div class="big {{ $pos ? 'ok' : 'bad' }}">صافي الربح <b class="mono">{{ $fmt($data['net_profit']) }}</b> <span>ر.س</span></div>
  </div>
  <form class="st-flt" id="sf" method="GET" action="{{ route('accounting.reports.income-statement') }}">
    <span class="st-rng" dir="ltr">{{ ($from || $to) ? str_replace('-', '/', (string) $from).' – '.str_replace('-', '/', (string) $to) : 'كل الفترات' }}</span>
    <button type="button" class="ui-btn ui-btn--soft" id="fbtn" aria-expanded="false">تصفية ▾</button>
    @if ($from || $to)<a class="ui-btn ui-btn--soft" href="{{ route('accounting.reports.income-statement') }}">إعادة التعيين</a>@endif
    <div class="st-fp" id="fp" hidden>
      <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', (string) $from) }}" class="ui-input ui-input--soft mono" type="text" placeholder="yyyy/mm/dd" data-date></div>
      <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', (string) $to) }}" class="ui-input ui-input--soft mono" type="text" placeholder="yyyy/mm/dd" data-date></div>
      <button type="submit" class="ui-btn ui-btn--primary" id="apply">تطبيق</button>
    </div>
  </form>
  <div class="is-body">
    <table class="is-t" id="grid">
      <thead><tr><th class="w0">البند</th><th class="e w1">المبلغ (ر.س)</th><th class="e w2">% من الإيرادات</th><th></th></tr></thead>
      <tbody>
        @foreach ($lines as $i => $l)
          @if ($l[0] === 'sec')<tr class="sec"><td colspan="4">{{ $l[1] }}</td></tr>
          @elseif ($l[0] === 'row')
            @if ($l[2] === 'other_expense' && abs($data['other_expense']) <= 0.001) @continue @endif
            @php $det = $data['details'][$l[4]] ?? collect(); @endphp
            <tr><td style="padding-inline-start:24px">@if ($det->isNotEmpty())<button type="button" class="tg" data-det="d{{ $i }}" data-open="0">◂</button>@else<span style="display:inline-block;width:18px"></span>@endif{{ $l[1] }}</td><td class="e mono">{{ $l[3] === '-' ? $neg($data[$l[2]]) : $fmt($data[$l[2]]) }}</td><td class="e mono dim">{{ $pct($data[$l[2]]) }}</td><td></td></tr>
            @foreach ($det as $row)<tr data-of="d{{ $i }}" hidden><td style="padding-inline-start:56px" class="dim"><span class="mono">{{ $row['account']->code }}</span> · {{ $row['account']->name_ar }}</td><td class="e mono dim">{{ $fmt($row['balance']) }}</td><td class="e mono dim">{{ $pct($row['balance']) }}</td><td></td></tr>@endforeach
          @elseif ($l[0] === 'sub')<tr class="g"><td>{{ $l[1] }}</td><td class="e mono">{{ ($l[3] ?? '') === '-' ? $neg($data[$l[2]]) : $fmt($data[$l[2]]) }}</td><td class="e mono dim">{{ $pct($data[$l[2]]) }}</td><td></td></tr>
          @else<tr class="tot"><td>{{ $l[1] }}</td><td class="e mono {{ $pos ? 'okc' : 'neg' }}">{{ $fmt($data[$l[2]]) }}</td><td class="e mono dim">{{ $pct($data[$l[2]]) }}</td><td></td></tr>
          @endif
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="st-bar"><span>القيود المرحَّلة فقط · المبالغ بين قوسين تُطرح من النتيجة · اضغط ◂ بجانب البند لعرض حساباته.</span><span class="sp"></span></div>
</div>
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var fp = $('#fp'), fb = $('#fbtn');
  fb.addEventListener('click', function (e) { e.stopPropagation(); fp.hidden = !fp.hidden; fb.setAttribute('aria-expanded', String(!fp.hidden)); });
  document.addEventListener('mousedown', function (e) { if (!fp.hidden && !e.target.closest('#fp, #fbtn, [class*="ui-date"]')) { fp.hidden = true; fb.setAttribute('aria-expanded', 'false'); } });
  var p = $('#bPrint'); document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') { e.preventDefault(); window.open(p.href, '_blank'); } });
  $$('[data-det]').forEach(function (b) { b.addEventListener('click', function () { var k = b.dataset.det; var open = b.dataset.open !== '1'; b.dataset.open = open ? '1' : '0'; b.textContent = open ? '▾' : '◂'; $$('tr[data-of="' + k + '"]').forEach(function (r) { r.hidden = !open; }); }); });
  var a = $('#bAll'); a.addEventListener('click', function () { var open = a.dataset.open !== '1'; a.dataset.open = open ? '1' : '0'; a.textContent = open ? 'إخفاء كل التفاصيل' : 'عرض كل التفاصيل'; $$('[data-det]').forEach(function (b) { if ((b.dataset.open === '1') !== open) b.click(); }); });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'قائمة الدخل' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
});
</script>
@endpush
