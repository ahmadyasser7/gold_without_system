{{-- V2 · مقارنة الجرد: القطع المسجلة (فريدة مع التكرار) والمفقودة + تنزيل Excel بأعمدة مختارة.
     المتغيرات: $stocktakes $warehouse $foundItems $missingItems $exportColumns $defaultExportColumns $dynamicVariantColumns --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.gk-root .cmpv{padding:10px;display:flex;flex-direction:column;gap:8px;flex:1 1 0;min-height:0}
.gk-root .cmpv-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.gk-root .cmpv-stat{background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #5b3fc4;padding:7px 12px}
.gk-root .cmpv-stat small{display:block;color:var(--c-muted);font-size:12px}.gk-root .cmpv-stat b{font-size:20px;font-family:'IBM Plex Mono',monospace}
.gk-root .cmpv-stat.g{border-inline-start-color:#16856b}.gk-root .cmpv-stat.r{border-inline-start-color:#d92d20}.gk-root .cmpv-stat.r b{color:#b42318}.gk-root .cmpv-stat.g b{color:#16856b}
.gk-root .stc-seg{display:inline-flex}.gk-root .stc-seg button{border:1px solid var(--c-line);margin-inline-start:-1px;background:#fff;padding:3px 16px;font:inherit;font-size:12.5px;color:var(--c-muted);cursor:pointer}.gk-root .stc-seg button.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}
.gk-root .cmpv-card{background:#fff;border:1px solid var(--c-line);flex:1;min-height:200px;overflow:auto}
.gk-root .cmpv-card table{width:100%;border-collapse:collapse}.gk-root .cmpv-card th,.gk-root .cmpv-card td{white-space:nowrap}.gk-root .cmpv-card td{height:27px}.gk-root .cmpv-card td.w,.gk-root .cmpv-card th.w{width:100%;white-space:normal}
.gk-root .cmpv-note{font-size:12px;color:var(--c-muted);padding:5px 12px;background:#fff;border:1px solid var(--c-line);border-top:0}
.gk-root .stc-th{width:26px;height:26px;object-fit:cover;border:1px solid #dde1ea;vertical-align:middle;margin-inline-end:6px}
.gk-root .stc-chip{display:inline-block;border-radius:3px;padding:0 6px;margin-inline-end:3px;font-size:11px;line-height:17px;background:#eef0f4;color:#4a5568}
.gk-root .wh-code{font-family:'IBM Plex Mono',monospace;color:var(--c-muted);font-size:11.5px}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#e8eefc;color:#3556b0}
.gk-root .stc-empty{padding:34px 10px;text-align:center;color:var(--c-muted);font-size:13px}
.gk-root .wh-dlg{position:fixed;inset:0;z-index:70;background:var(--c-scrim,rgba(0,0,0,.35));display:grid;place-items:center}.gk-root .wh-dlg[hidden]{display:none}
.gk-root .wh-dlg>form{background:#fff;border-radius:6px;width:min(94%,460px);max-height:90vh;overflow:auto;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .wh-dlg h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px;color:#5b3fc4;background:#f3f0fc}
.gk-root .wh-dlg .b{padding:10px 16px}.gk-root .wh-dlg .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
.gk-root .cols{max-height:300px;overflow:auto;border:1px solid #e1e5ee;padding:4px}.gk-root .cols label{display:flex;gap:8px;align-items:center;padding:4px 6px;font-size:12.5px;cursor:pointer}.gk-root .cols label:hover{background:#f7f5fd}
.gk-root .cols .hd{font-size:11px;font-weight:700;color:var(--c-muted);padding:6px 6px 2px;border-top:1px solid #eef0f4;margin-top:4px}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', 'مقارنة الجرد')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('stocktakes.index') }}" class="cmp-bar__page">جرد المخزون</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">مقارنة</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">مقارنة الجرد</span> <span class="lst-count">{{ $warehouse->name }} · السندات: @foreach ($stocktakes as $s)<b class="mono">{{ $s->stocktake_no }}</b>{{ !$loop->last ? '، ' : '' }}@endforeach</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          <button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bExp">تنزيل Excel <kbd class="dv-k p3-kbd" dir="ltr">Ctrl+E</kbd></button>
          <a class="ui-btn ui-btn--plain fsa-act lst-b" href="{{ route('stocktakes.index') }}">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a>
        </div>
      </div>
    </div>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub cmpv">
  <div class="cmpv-stats">
    <div class="cmpv-stat"><small>عدد السندات المقارنة</small><b>{{ $stocktakes->count() }}</b></div>
    <div class="cmpv-stat g"><small>القطع المسجلة (فريدة)</small><b>{{ number_format($foundItems->count()) }}</b></div>
    <div class="cmpv-stat r"><small>القطع غير المسجلة (مفقودة)</small><b>{{ number_format($missingItems->count()) }}</b></div>
  </div>
  <span class="stc-seg"><button type="button" class="on" data-t="found">المسجلة ({{ $foundItems->count() }})</button><button type="button" data-t="missing">المفقودة ({{ $missingItems->count() }})</button></span>
  <div id="tFound" style="display:flex;flex-direction:column;flex:1;min-height:0">
    <div class="cmpv-card"><table class="ui-table lst-grid"><thead><tr><th class="w">القطعة</th><th>الموديل / الإضافي</th><th>المتغيرات</th><th>العيار / الوزن</th><th>التكرار</th></tr></thead><tbody>
      @forelse ($foundItems as $row)@include('v2.stocktakes._cmp-row', ['item' => $row['item'], 'duplicateCount' => $row['count']])@empty<tr><td colspan="5" class="stc-empty">لا توجد قطع مسجلة بالسندات المحددة.</td></tr>@endforelse
    </tbody></table></div>
    <div class="cmpv-note">{{ $foundItems->count() }} قطعة فريدة — القطع المكررة بين السندات محسوبة مرة واحدة ومُعلَّم عليها.</div>
  </div>
  <div id="tMissing" hidden style="display:flex;flex-direction:column;flex:1;min-height:0">
    <div class="cmpv-card"><table class="ui-table lst-grid"><thead><tr><th class="w">القطعة</th><th>الموديل / الإضافي</th><th>المتغيرات</th><th>العيار / الوزن</th></tr></thead><tbody>
      @forelse ($missingItems as $item)@include('v2.stocktakes._cmp-row', ['item' => $item])@empty<tr><td colspan="4" class="stc-empty">لا توجد قطع مفقودة — كل قطع المستودع مسجلة بالسندات المحددة.</td></tr>@endforelse
    </tbody></table></div>
    <div class="cmpv-note">قطع بحالة «متوفرة بالمخزون» بمستودع {{ $warehouse->name }} ولم تُسجَّل بأي من السندات المحددة.</div>
  </div>
</div>

<div class="wh-dlg" id="expDlg" hidden>
  <form method="GET" action="{{ route('stocktakes.compare.export') }}">
    <h3>تنزيل Excel — اختر الأعمدة</h3>
    <div class="b">
      @foreach ($stocktakes as $s)<input type="hidden" name="ids[]" value="{{ $s->id }}">@endforeach
      <div style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:12.5px"><span>الأعمدة</span><button type="button" class="ui-btn ui-btn--soft" id="expAll" style="height:26px;padding:0 10px">تحديد الكل / إلغاء الكل</button></div>
      <div class="cols">
        @foreach ($exportColumns as $key => $label)
          <label><input type="checkbox" name="columns[]" value="{{ $key }}" data-c {{ in_array($key, $defaultExportColumns, true) ? 'checked' : '' }}><span>{{ $label }}</span>@if ($key === 'duplicate_count')<small style="color:var(--c-muted)">(بجدول القطع المسجلة فقط)</small>@endif</label>
        @endforeach
        @if ($dynamicVariantColumns->isNotEmpty())
          <div class="hd">المتغيرات الديناميكية (حسب أصناف القطع بالمقارنة)</div>
          @foreach ($dynamicVariantColumns as $key => $label)<label><input type="checkbox" name="columns[]" value="{{ $key }}" data-c><span>{{ $label }}</span></label>@endforeach
        @endif
      </div>
    </div>
    <div class="a"><button type="submit" class="ui-btn ui-btn--primary" id="expGo">تنزيل <kbd class="dv-k p3-kbd" dir="ltr">Enter</kbd></button><button type="button" class="ui-btn ui-btn--plain" id="expX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+E</kbd> تنزيل Excel</span>
  <span><kbd dir="ltr">Tab</kbd> تبديل الجدول</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع</span>
@endsection

@push('v2_scripts')
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); }, dlg = $('expDlg'), cks = Array.prototype.slice.call(dlg.querySelectorAll('[data-c]'));
  var tab = 'found';
  function setTab(t) { tab = t; $('tFound').style.display = t === 'found' ? 'flex' : 'none'; $('tMissing').style.display = t === 'missing' ? 'flex' : 'none'; document.querySelectorAll('.stc-seg button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === t); }); }
  document.querySelectorAll('.stc-seg button').forEach(function (b) { b.addEventListener('click', function () { setTab(b.dataset.t); }); });
  function sync() { $('expGo').disabled = !cks.some(function (c) { return c.checked; }); }
  cks.forEach(function (c) { c.addEventListener('change', sync); });
  $('expAll').addEventListener('click', function () { var on = cks.some(function (c) { return !c.checked; }); cks.forEach(function (c) { c.checked = on; }); sync(); });
  function openD() { dlg.hidden = false; sync(); }
  function closeD() { dlg.hidden = true; }
  $('bExp').addEventListener('click', openD); $('expX').addEventListener('click', closeD);
  dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) closeD(); });
  dlg.querySelector('form').addEventListener('submit', function () { setTimeout(closeD, 50); });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 'e' || e.key === 'E')) { e.preventDefault(); openD(); }
    else if (e.key === 'Escape') { if (!dlg.hidden) closeD(); else if (!GkUi.dialogOpen()) location.href = @json(route('stocktakes.index')); }
    else if (e.key === 'Tab' && dlg.hidden && !/input|select|textarea|button/i.test(e.target.tagName || '')) { e.preventDefault(); setTab(tab === 'found' ? 'missing' : 'found'); }
  });
})();
</script>
@endpush
