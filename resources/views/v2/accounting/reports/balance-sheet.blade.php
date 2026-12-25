@extends('v2.layouts.gk')
{{-- V2 · الميزانية العمومية (نمط الكشف المعتمد: شريط ملخص + زر «تصفية» + جدول بعرض كامل). المتغيرات: $data $asOf --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $st = $data['statement'];
    $ok = abs($data['difference']) <= 0.01;
    $k = 0;
@endphp
@push('head')
<style>
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
html.v2-framed .gk-root .pv2 .cmp-shell{height:calc((100dvh / var(--v2-zoom,1) - 20.5px) / var(--cmp-scale,.92))}
.gk-root .cmp-sub.bs-page,.gk-root #page.bs-page{flex:1 1 0!important;min-height:0!important;margin:0!important;border-radius:0!important;max-width:none!important;background:#fff!important;display:flex!important;flex-direction:column;padding:0;gap:0;overflow:hidden}
.gk-root .pv2 .cmp-shell__main:has(>.bs-page){padding:0;gap:0;max-width:none}
.gk-root .pv2 .bs-body .ui-table th{height:26px;padding:0 16px;font-size:13px}
.gk-root .pv2 .bs-body .ui-table td{height:24px;padding:0 16px;font-size:13px;line-height:1.3}
.gk-root .bs-sum{display:flex;flex-wrap:wrap;background:#fff;border-bottom:1px solid var(--c-line);padding:0 8px}
.gk-root .bs-sum>div{padding:4px 14px;display:flex;gap:6px;align-items:baseline;font-size:12px;color:var(--c-muted)}
.gk-root .bs-sum b{font-size:15px;color:var(--c-ink)}
.gk-root .bs-sum .big b{font-size:17px;color:#0b7285}
.gk-root .bs-sum .big.bad b{color:#c4293a}
.gk-root .bs-flt{display:flex;gap:8px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--c-line);background:#fff;position:relative;flex:none}
.gk-root .bs-flt .ui-input,.gk-root .bs-flt .ui-btn{height:28px;min-height:28px;padding-block:0;font-size:12px;box-sizing:border-box}
.gk-root .bs-rng{color:var(--c-muted);font-size:12px}
.gk-root .bs-fp{position:absolute;top:100%;inset-inline-start:10px;z-index:30;display:flex;gap:12px;align-items:flex-end;background:#fff;border:1px solid var(--c-line);border-radius:6px;padding:10px 12px;box-shadow:0 8px 24px rgba(0,0,0,.12)}
.gk-root .bs-fp .ui-field--date{width:170px;flex:none}
.gk-root .bs-fp .ui-date__chev{display:none}
.gk-root .bs-alert{margin:8px 10px 0;padding:7px 12px;border-radius:5px;font-size:13px;border:1px solid #f0b4bb;background:#fdecee;color:#8a1a28;flex:none}
.gk-root .bs-body{flex:1 1 0;min-height:0;overflow:auto;background:#fff}
.gk-root .bs-body table{width:100%;table-layout:auto}
.gk-root .bs-body th,.gk-root .bs-body td{white-space:nowrap}
.gk-root .bs-body th.bs-amt,.gk-root .bs-body td.bs-amt{width:190px;text-align:left}
.gk-root .bs-body tr.sec td{background:#eef3f4;font-weight:700;font-size:13px}
.gk-root .bs-body tr.g td{background:#fafbfc;font-weight:700}
.gk-root .pv2 .bs-body .ui-table tr.d1 td:first-child{padding-inline-start:30px}
.gk-root .pv2 .bs-body .ui-table tr.d2 td:first-child{padding-inline-start:56px}
.gk-root .bs-body .dim{color:#888}
.gk-root .bs-body .tg{border:0;background:none;cursor:pointer;width:18px;color:#777;padding:0}
.gk-root .bs-body tfoot td{font-weight:700;background:#f6f8fa;border-top:1px solid var(--c-line)}
.gk-root .bs-body tbody tr:hover td{background:#f6f9ff}
.gk-root .bs-bar{display:flex;gap:12px;padding:5px 12px;font-size:11px;color:var(--c-muted);border-top:1px solid var(--c-line);background:#fff;flex:none}
</style>
@endpush
@section('title', 'الميزانية العمومية')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'الميزانية العمومية', 'rnote' => 'كما بتاريخ '.str_replace('-', '/', $asOf), 'rtools' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bAll">عرض كل التفاصيل</button><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.balance-sheet.print', ['as_of' => $asOf])).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection
@section('gk_main')
<div class="cmp-sub bs-page" id="page">
  <div class="bs-sum">
    <div>إجمالي الموجودات <b class="mono">{{ $fmt($st['assets_total']) }}</b></div>
    <div>المطلوبات + حقوق الملكية <b class="mono">{{ $fmt($st['liabilities_and_equity_total']) }}</b></div>
    <div class="big {{ $ok ? '' : 'bad' }}">الفرق <b class="mono">{{ $fmt($data['difference']) }}</b> <span>{{ $ok ? 'متوازنة · ر.س' : 'غير متوازنة · ر.س' }}</span></div>
  </div>
  <form class="bs-flt" id="sf" method="GET" action="{{ route('accounting.reports.balance-sheet') }}">
    <span class="bs-rng" dir="ltr">كما بتاريخ {{ str_replace('-', '/', $asOf) }}</span>
    <button type="button" class="ui-btn ui-btn--soft" id="fbtn" aria-expanded="false">تصفية ▾</button>
    <div class="bs-fp" id="fp" hidden>
      <div class="ui-field ui-field--date"><label for="f-as" class="ui-field__label">كما بتاريخ</label><input id="f-as" name="as_of" value="{{ str_replace('-', '/', $asOf) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
      <button type="submit" class="ui-btn ui-btn--primary" id="apply">تطبيق</button>
    </div>
  </form>
  @unless ($ok)<div class="bs-alert"><b>تنبيه:</b> فرق بين الأصول والالتزامات + حقوق الملكية = {{ $fmt($data['difference']) }} — يحتاج مراجعة قيود الفترة.</div>@endunless
  <div class="bs-body">
    <table class="ui-table lst-grid" id="grid">
      <thead><tr><th>البند</th><th class="bs-amt">المبلغ (ر.س)</th></tr></thead>
      <tbody>
        @foreach ([['الموجودات', $st['assets'], $st['assets_total'], 'إجمالي الموجودات'], ['المطلوبات', $st['liabilities'], null, null]] as [$hd, $secs, $tot, $totLbl])
          <tr class="sec"><td colspan="2">{{ $hd === 'المطلوبات' ? 'المطلوبات وحقوق الملكية' : $hd }}</td></tr>
          @foreach ($secs as $sec)
            <tr class="g"><td>{{ $sec['label'] }}</td><td class="bs-amt"></td></tr>
            @foreach ($sec['groups'] as $g)
              @php $k++; $hasRows = ($g['rows'] ?? collect())->isNotEmpty(); @endphp
              <tr class="d1"><td>@if ($hasRows)<button type="button" class="tg" data-det="d{{ $k }}" data-open="0">◂</button>@else<span style="display:inline-block;width:18px"></span>@endif{{ $g['label'] }}</td><td class="bs-amt mono">{{ $fmt($g['total']) }}</td></tr>
              @foreach ($g['assets'] ?? [] as $ra)
                <tr class="d2"><td class="dim">{{ $ra['name'] }} — تكلفة {{ $fmt($ra['cost']) }} − مجمع إهلاك {{ $fmt($ra['accumulated_depreciation']) }}</td><td class="bs-amt mono dim">{{ $fmt($ra['net_book_value']) }}</td></tr>
              @endforeach
              @if ($hasRows)
                @foreach ($g['rows'] as $r)<tr class="d2" data-of="d{{ $k }}" hidden><td class="dim"><span class="mono">{{ $r['account']->code }}</span> · {{ $r['account']->name_ar }}</td><td class="bs-amt mono dim">{{ $fmt($r['balance']) }}</td></tr>@endforeach
              @endif
            @endforeach
            <tr class="g"><td>مجموع {{ $sec['label'] }}</td><td class="bs-amt mono">{{ $fmt($sec['total']) }}</td></tr>
          @endforeach
          @if ($tot !== null)<tr class="sec"><td>{{ $totLbl }}</td><td class="bs-amt mono">{{ $fmt($tot) }}</td></tr>@endif
        @endforeach
        <tr class="g"><td>{{ $st['equity']['label'] }}</td><td class="bs-amt"></td></tr>
        @foreach ($st['equity']['groups'] as $g)<tr class="d1"><td>{{ $g['label'] }}</td><td class="bs-amt mono">{{ $fmt($g['total']) }}</td></tr>@endforeach
        <tr class="g"><td>مجموع حقوق الملكية</td><td class="bs-amt mono">{{ $fmt($st['equity']['total']) }}</td></tr>
      </tbody>
      <tfoot><tr><td>إجمالي المطلوبات وحقوق الملكية</td><td class="bs-amt mono">{{ $fmt($st['liabilities_and_equity_total']) }}</td></tr></tfoot>
    </table>
  </div>
  <div class="bs-bar"><span>القيود المرحَّلة حتى تاريخ التقرير · اضغط ◂ بجانب البند لعرض حساباته.</span></div>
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
  var p = $('#bPrint'); document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.code === 'KeyP' && p) { e.preventDefault(); window.open(p.href, '_blank'); } });
  $$('[data-det]').forEach(function (b) { b.addEventListener('click', function () { var k = b.dataset.det, open = b.dataset.open !== '1'; b.dataset.open = open ? '1' : '0'; b.textContent = open ? '▾' : '◂'; $$('tr[data-of="' + k + '"]').forEach(function (r) { r.hidden = !open; }); }); });
  var a = $('#bAll'); a.addEventListener('click', function () { var open = a.dataset.open !== '1'; a.dataset.open = open ? '1' : '0'; a.textContent = open ? 'إخفاء كل التفاصيل' : 'عرض كل التفاصيل'; $$('[data-det]').forEach(function (b) { if ((b.dataset.open === '1') !== open) b.click(); }); });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'الميزانية العمومية' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
});
</script>
@endpush
