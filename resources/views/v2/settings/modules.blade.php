{{-- V2 · الوحدات: تفعيل/إطفاء أقسام النظام غير الأصلية لنوع المساحة (SettingController::modules / toggleModule، WorkspaceModules).
     بنمط القوائم المعتمد: شريط ملخص + تبويبات (الكل/مفعّلة/غير مفعّلة/أساسية) + لوحة «تصفية» + جدول كامل العرض. --}}
@extends('v2.layouts.gk')

@php
    $favTitle = 'الوحدات';
    $mods = collect($modules);
    $nNative = $mods->where('is_native', true)->count();
    $nOn = $mods->where('is_native', false)->where('on', true)->count();
    $nOff = $mods->where('is_native', false)->where('on', false)->count();
    $st = fn ($m) => $m['is_native'] ? 'native' : ($m['on'] ? 'on' : 'off');
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
@endphp

@push('head')
<style>
.gk-root{--tt:#0b7285}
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
.gk-root #lst-fpanel{flex:none!important;height:auto!important}
.gk-root .st-sum{display:flex;gap:0;border:1px solid var(--c-line);background:#fff;margin:8px 10px 0;border-radius:4px;flex-wrap:wrap}
.gk-root .st-sum>div{padding:6px 16px;border-inline-start:1px solid var(--c-line);display:flex;gap:8px;align-items:baseline;font-size:12px;color:var(--c-muted)}
.gk-root .st-sum>div:first-child{border-inline-start:0}
.gk-root .st-sum b{font-size:15px;color:var(--c-ink)}
.gk-root .st-sum .big b{font-size:17px;color:#0b7285}
.gk-root .st-sum .note{margin-inline-start:auto;font-size:11.5px}
.gk-root .lst-tab{flex:none}
.gk-root .md-n{font-weight:700;color:var(--c-ink)}
.gk-root .md-d{white-space:normal;line-height:1.55;min-width:260px}
.gk-root .md-d .lst-dim{display:block;margin-top:1px;font-size:11.5px}
.gk-root .md-need{display:inline-block;background:#eef1f5;border:1px solid #d0d7e2;color:#4b5565;font-size:11px;line-height:16px;padding:0 6px;margin:1px 2px}
.gk-root .md-act .ui-btn{height:24px!important;min-height:24px!important;padding:0 14px!important;font-size:12px!important;border-radius:3px!important}
.gk-root #modt td{vertical-align:middle}
</style>
@endpush

@section('title', 'الوحدات')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['الوحدات', null]],
    'titleHtml' => '<span class="sr-only">الوحدات</span> <span class="lst-count"><b class="mono">'.$mods->count().'</b>وحدة</span>',
    'actsHtml' => '',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+F</kbd> بحث</span><span><kbd dir="ltr">Alt+F</kbd> تصفية</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  @error('module')<div class="dv-ban dv-ban--err" role="alert" style="margin:8px 10px 0"><span class="dv-ico dv-ico--w">!</span><span>{{ $message }}</span></div>@enderror
  <div class="st-sum">
    <div>مفعّلة <b class="mono">{{ $nOn }}</b></div><div>غير مفعّلة <b class="mono">{{ $nOff }}</b></div><div>أساسية <b class="mono">{{ $nNative }}</b></div>
    <div class="note">وحدات مساحة «{{ $workspace->name }}» — فعّل ما تحتاجه من الأقسام غير المتاحة لنوع مساحتك</div>
  </div>
  <div class="lst-tabs" role="group" aria-label="تصفية بالحالة">
    <div class="lst-seg" id="tabs">
      <button type="button" class="lst-tab is-on" data-v="" aria-pressed="true">الكل <b>{{ $mods->count() }}</b></button>
      <button type="button" class="lst-tab" data-v="on" aria-pressed="false">مفعّلة <b>{{ $nOn }}</b></button>
      <button type="button" class="lst-tab" data-v="off" aria-pressed="false">غير مفعّلة <b>{{ $nOff }}</b></button>
      <button type="button" class="lst-tab" data-v="native" aria-pressed="false">أساسية <b>{{ $nNative }}</b></button>
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn" hidden>0</b></button>
  </div>
  <div id="lst-fpanel" class="lst-fpanel" hidden>
    <form class="lst-flt" id="flt" onsubmit="return false" role="search" aria-label="بحث">
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span><input id="f-q" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="اسم الوحدة أو وصفها…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open"><div class="lst-flt__reset"><button type="button" class="ui-btn ui-btn--plain" id="rst">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</button></div></div>
    </form>
  </div>
  <div class="lst-body">
    <section class="lst-card" aria-label="الوحدات">
      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        <table class="ui-table lst-grid" id="modt">
          <thead><tr><th style="width:190px">الوحدة</th><th class="lst-grow">ماذا تضيف</th><th style="width:210px">تحتاج</th><th style="width:110px">الحالة</th><th style="width:110px"><span class="sr-only">إجراء</span></th></tr></thead>
          <tbody id="tb">
          @foreach ($modules as $m)
            <tr class="lst-row" data-module="{{ $m['key'] }}" data-s="{{ $st($m) }}" data-q="{{ $m['label'] }} {{ $m['desc'] }} {{ $m['note'] ?? '' }}">
              <td class="md-n">{{ $m['label'] }}</td>
              <td class="lst-grow md-d">{{ $m['desc'] }}@if ($m['note'])<span class="lst-dim">{{ $m['note'] }}</span>@endif</td>
              <td>
                @forelse ($m['needs'] as $n)<span class="md-need">{{ $n }}</span>
                @empty<span class="lst-dim">—</span>
                @endforelse</td>
              <td>@if ($m['is_native'])<span class="ui-chip ui-chip--neutral"><span class="ui-chip__dot" aria-hidden="true"></span>أساسية</span>@elseif ($m['on'])<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>مفعّلة</span>@else<span class="ui-chip ui-chip--neutral"><span class="ui-chip__dot" aria-hidden="true"></span>غير مفعّلة</span>@endif</td>
              <td class="md-act is-end">@unless ($m['is_native'])
                <form method="POST" action="{{ route('settings.modules.toggle', $m['key']) }}" style="margin:0">@csrf
                  <input type="hidden" name="on" value="{{ $m['on'] ? 0 : 1 }}">
                  @if ($m['on'])<button type="submit" class="ui-btn ui-btn--soft" data-confirm="إطفاء وحدة «{{ $m['label'] }}»؟ تختفي صفحاتها وتبقى بياناتها.">إطفاء</button>
                  @else<button type="submit" class="ui-btn ui-btn--primary">تفعيل</button>@endif
                </form>@endunless</td>
            </tr>
          @endforeach
          </tbody>
        </table>
        <div class="lst-state" id="state" hidden><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد وحدات تطابق التصفية الحالية.</p><button type="button" class="ui-btn ui-btn--soft" id="rst2">إعادة ضبط التصفية</button></div></div>
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $mods->count() }} من {{ $mods->count() }} وحدة</span><span class="lst-foot__sp"></span><span class="lst-foot__note">إطفاء وحدة يخفي صفحاتها فقط ولا يحذف بياناتها</span></div>
    </section>
  </div>
</div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 3200); @endif
  $$('[data-confirm]').forEach(function (b) { b.addEventListener('click', function (e) { if (!window.confirm(b.dataset.confirm)) e.preventDefault(); }); });
  var rows = $$('#tb tr.lst-row'), tab = '', q = $('#f-q');
  function openF(o) { $('#lst-fpanel').hidden = !o; $('#fbtn').setAttribute('aria-expanded', String(o)); }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  function apply() {
    var s = q.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = (!tab || r.dataset.s === tab) && (!s || r.dataset.q.toLowerCase().indexOf(s) > -1); r.hidden = !ok; if (ok) n++; });
    $('#modt').hidden = !n; $('#state').hidden = !!n;
    $('#finfo').textContent = n + ' من ' + rows.length + ' وحدة';
    $('#fn').textContent = s ? 1 : 0; $('#fn').hidden = !s;
  }
  function reset() { q.value = ''; tab = ''; $$('#tabs .lst-tab').forEach(function (x) { var on = x.dataset.v === ''; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); }
  $('#tabs').addEventListener('click', function (e) { var t = e.target.closest('.lst-tab'); if (!t) return; tab = t.dataset.v; $$('#tabs .lst-tab').forEach(function (x) { var on = x === t; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', String(on)); }); apply(); });
  q.addEventListener('input', apply); $('#rst').addEventListener('click', reset); $('#rst2').addEventListener('click', reset);
  document.addEventListener('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && !e.shiftKey && e.code === 'KeyF') { e.preventDefault(); openF(true); q.focus(); q.select(); }
    else if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel').hidden); }
  });
});
</script>
@endpush
