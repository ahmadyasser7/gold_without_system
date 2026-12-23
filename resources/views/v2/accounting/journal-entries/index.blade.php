@extends('v2.layouts.gk')
{{-- V2 · قائمة قيود اليومية. المتغيرات: $entries $search $status $summary $statusCounts $filters $sourceOptions --}}
@php
    $rp = 'accounting.journal-entries.';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $can = fn ($a) => current_employee_can_route($rp.$a);
    $canCreate = $can('store');
    $canEdit = $can('edit');
    $canPost = $can('post');
    $canCancel = $can('cancel');
    $canReverse = $can('reverse');
    $canPrint = $can('print');
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    $base = ['search' => $search ?: null, 'status' => $status !== 'all' ? $status : null, 'from' => $filters['from'] ?: null, 'to' => $filters['to'] ?: null,
        'source' => $filters['source'] ?: null, 'per' => $filters['per'] !== 20 ? $filters['per'] : null];
    $url = fn (array $over = []) => route($rp.'index', array_filter(array_merge($base, ['page' => null], $over), fn ($v) => $v !== null && $v !== ''));
    $activeNames = array_values(array_filter([$search !== '' ? 'البحث' : null, ($filters['from'] || $filters['to']) ? 'التاريخ' : null, $filters['source'] ? 'المصدر' : null]));
    $nf = count($activeNames);
    $page = $entries->currentPage();
    $last = max(1, $entries->lastPage());
    $posted = $entries->getCollection()->where('status', 'posted');
    $pageNums = collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $svg = fn ($d, $s = 16, $w = 1.8) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="'.$w.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$d.'"/></svg>';
    $srcLabels = $sourceOptions + ['manual' => 'قيد يدوي'];
@endphp

@push('head')
<style>
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}
.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,480px);display:flex;flex-direction:column;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}
.gk-root .vd .b{padding:12px 16px;display:grid;gap:8px}
.gk-root .vd .b label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .vd .b input[type=text],.gk-root .vd .b input[type=file]{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff}
.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
</style>
@endpush

@section('title', 'القيود اليومية')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($rp.'index') }}" class="cmp-bar__page" aria-current="page">القيود اليومية</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">القيود اليومية</span> <span class="lst-count"><b class="mono" id="cnt">{{ $summary['total'] }}</b>قيد</span>@if ($activeNames)<span class="lst-note" id="note">تصفية فعّالة: {{ implode('، ', $activeNames) }}</span>@endif</h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen" title="فتح القيد المظلّل">فتح <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
          @if ($canEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit" title="تعديل مسودة قيد يدوي">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
          @if ($canPost)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bPost" title="ترحيل المسودة">ترحيل <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
          @if ($canReverse)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bRev" title="عكس قيد يدوي مرحَّل بقيد عكسي">عكس القيد</button>@endif
          @if ($canPrint)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bPrint" title="طباعة">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></button>@endif
          @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bCancel" title="إلغاء مسودة">إلغاء المسودة <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          @if ($canCreate)
            <span class="dv-sep" aria-hidden="true"></span>
            <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImp">استيراد Excel</button>
            <a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route($rp.'create') }}"><i data-ic="plus" data-s="18" data-w="2"></i>قيد يدوي <kbd class="dv-k" dir="ltr">Ins</kbd></a>
          @endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-tabs" role="group" aria-label="تصفية بالحالة">
    <div class="lst-seg" id="tabs">
      @foreach (['all' => 'الكل', 'draft' => 'مسودة', 'posted' => 'مرحَّل', 'canceled' => 'ملغى'] as $k => $lbl)
        <a class="lst-tab{{ $status === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}" data-v="{{ $k }}" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $lbl }} <b>{{ $statusCounts[$k] }}</b></a>
      @endforeach
    </div>
    <button type="button" class="lst-fbtn" id="fbtn" aria-expanded="false" aria-controls="lst-fpanel" title="إظهار/إخفاء التصفية (Alt+F)">{!! $svg('M4 5h16l-6 8v6l-4-2v-4z',14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>
  </div>

  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt" id="flt" method="GET" action="{{ route($rp.'index') }}" role="search" aria-label="بحث وتصفية">
      @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
      <div class="ui-field ui-field--grow"><label for="f-q" class="ui-field__label">بحث</label>
        <div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true"><i data-ic="search" data-s="18"></i></span>
          <input id="f-q" name="search" value="{{ $search }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="رقم القيد أو البيان…" autocomplete="off"></div></div>
      <div class="lst-fmore is-open">
        <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', (string) $filters['from']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', (string) $filters['to']) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
        <div class="ui-field ui-field--src"><label for="f-src" class="ui-field__label">المصدر</label><div class="ui-field__control"><select id="f-src" name="source" class="ui-input ui-input--soft"><option value="">الكل</option><option value="manual"@selected($filters['source'] === 'manual')>قيد يدوي</option>@foreach ($sourceOptions as $k => $l)<option value="{{ $k }}"@selected($filters['source'] === $k)>{{ $l }}</option>@endforeach</select></div></div>
        <div class="lst-flt__reset"><a class="ui-btn ui-btn--plain" id="rst" href="{{ route($rp.'index') }}">{!! $svg('M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-4',14) !!}إعادة التعيين</a></div>
      </div>
    </form>
  </div>

  <div class="lst-body">
    <section class="lst-card" aria-label="القيود اليومية">
      <div class="tt-bar tt-bar--one" id="ttbar">
        <label class="tt-pick">في الصفحة <select class="tt-sel" id="per" name="per" form="flt" data-native>@foreach ([20, 25, 50, 100] as $n)<option value="{{ $n }}"@selected($filters['per'] === $n)>{{ $n }}</option>@endforeach</select></label>
        <nav class="tt-pager tt-pager--mini" id="pager" aria-label="تنقل الصفحات">
          <span class="tt-pager__info">صفحة {{ $page }} من {{ $last }}</span>
          <div class="tt-pager__btns">
            @if ($page > 1)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page - 1]) }}" title="الصفحة السابقة" aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة السابقة">{!! $svg('m9 6 6 6-6 6') !!}</button>@endif
            @foreach ($pageNums as $i => $n)
              @if ($i && $n - $pageNums[$i - 1] > 1)<span class="tt-gap">…</span>@endif
              <a class="tt-pg tt-pg--n{{ $n === $page ? ' is-on' : '' }}" href="{{ $url(['page' => $n]) }}"@if ($n === $page) aria-current="page"@endif>{{ $n }}</a>
            @endforeach
            @if ($page < $last)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page + 1]) }}" title="الصفحة التالية" aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة التالية">{!! $svg('m15 6-6 6 6 6') !!}</button>@endif
          </div>
        </nav>
      </div>

      <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
        @if ($entries->count())
        <table class="ui-table lst-grid" id="grid">
          <thead><tr><th>رقم القيد</th><th>التاريخ</th><th class="lst-grow">البيان</th><th>المصدر</th><th class="is-end">مدين (ر.س)</th><th class="is-end">دائن (ر.س)</th><th>الحالة</th></tr></thead>
          <tbody id="tb">
            @foreach ($entries as $e)
              @php
                [$sl, $st] = $stl[$e->status] ?? [$e->status, 'neutral'];
                $manualDraft = $e->isManualEntry() && $e->status === 'draft' && ! $e->reversal_of_entry_id;
                $revOk = $e->isManualEntry() && $e->status === 'posted' && ! $e->reversal_of_entry_id && ! $e->reversedBy;
                $dr = (float) $e->total_debit; $cr = (float) $e->total_credit;
              @endphp
              <tr class="lst-row lst-row--{{ $e->status }}" data-id="{{ $e->id }}" data-no="{{ $e->entry_no }}" data-status="{{ $e->status }}" data-href="{{ route($rp.'show', $e) }}"
                  data-print="{{ $canPrint ? route($rp.'print', $e) : '' }}"
                  data-edit="{{ $canEdit && $manualDraft ? route($rp.'edit', $e) : '' }}"
                  data-post="{{ $canPost && $e->status === 'draft' ? route($rp.'post', $e) : '' }}"
                  data-cancel="{{ $canCancel && $e->status === 'draft' ? route($rp.'cancel', $e) : '' }}"
                  data-reverse="{{ $canReverse && $revOk ? route($rp.'reverse', $e) : '' }}">
                <td><a class="lst-no mono" href="{{ route($rp.'show', $e) }}" tabindex="-1">{{ $e->entry_no }}</a></td>
                <td class="mono">{{ $e->entry_date?->format('Y/m/d') }}</td>
                <td class="lst-grow" title="{{ $e->description }}">{{ $e->description ?: '—' }}@if ($e->reversal_of_entry_id) <span class="lst-dim">· عكسي</span>@endif @if ($e->reversedBy) <span class="lst-dim">· عُكس</span>@endif</td>
                <td>{{ $e->sourceLabel() }}</td>
                <td class="is-end mono">{{ $fmt($dr) }}</td>
                <td class="is-end mono">{{ $fmt($cr) }}</td>
                <td>@if ($e->is_imbalance_exception)<span class="ui-chip ui-chip--alert"><span class="ui-chip__dot" aria-hidden="true"></span>استثناء معتمد</span>@else<span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span>@endif</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot id="tf"><tr><td colspan="4">إجمالي المرحَّل في الصفحة ({{ $posted->count() }} قيود · لا يشمل المسودات ولا الملغاة)</td><td class="is-end mono">{{ $fmt($posted->sum('total_debit')) }}</td><td class="is-end mono">{{ $fmt($posted->sum('total_credit')) }}</td><td></td></tr></tfoot>
        </table>
        @else
          <div class="lst-state" id="state">
            @if ($nf || $status !== 'all' || $search !== '')
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="search" data-s="28" data-w="1.6"></i></span><p class="ui-state__text">لا توجد قيود تطابق التصفية الحالية.</p><a class="ui-btn ui-btn--soft" href="{{ route($rp.'index') }}">إعادة ضبط التصفية</a></div>
            @else
              <div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد قيود بعد</b><br>تُولَّد القيود تلقائيًا من العمليات، أو أنشئ قيدًا يدويًا.</p></div>
            @endif
          </div>
        @endif
      </div>
      <div class="lst-foot"><span class="lst-foot__info" id="finfo">{{ $entries->count() }} من {{ $entries->total() }} قيد · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
    </section>
  </div>
</div>

@if ($canCreate)
<div class="vd" id="dlgImp" hidden>
  <form method="POST" action="{{ route($rp.'import.upload') }}" enctype="multipart/form-data">@csrf
    <h3>استيراد أسطر قيد من Excel</h3>
    <div class="b"><div><p class="lst-dim" style="margin:0">حمّل القالب، عبّئه، ثم ارفعه؛ تُحمَّل الأسطر في نموذج القيد اليدوي لمراجعتها قبل الحفظ.</p><a href="{{ route($rp.'import.template') }}">تنزيل القالب</a></div><div><label>ملف Excel</label><input type="file" name="excel_file" accept=".xlsx,.xls" required></div></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">رفع</button><button class="ui-btn ui-btn--plain" type="button" data-close>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
<form method="POST" id="fAct" action="#" hidden>@csrf @method('PATCH')<input type="hidden" name="cancellation_reason" id="fReason" disabled></form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الصفوف</span>
  <span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  @if ($canCreate)<span><kbd dir="ltr">Ins</kbd> قيد يدوي</span>@endif
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endif
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var rows = function () { return $$('#tb tr.lst-row'); }, cur = null;
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3600); @endif

  function openF(open, remember) { $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open)); if (remember !== false) { try { localStorage.setItem('lst.filters.open', open ? '1' : '0'); } catch (e) {} } }
  $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
  var saved = null; try { saved = localStorage.getItem('lst.filters.open'); } catch (e) {}
  if (saved === '1' || $('#lst-fpanel').dataset.active === '1') openF(true, false);
  var flt = $('#flt'), q = $('#f-q'), q0 = q.value, tmr;
  function submitFlt(refocus) { if (refocus) { try { sessionStorage.setItem('lst.refocus', '1'); } catch (e) {} } flt.submit(); }
  ['#f-src', '#per'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', function () { submitFlt(false); }); });
  ['#f-from', '#f-to'].forEach(function (s) {
    var el = $(s), v0 = el.value;
    el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    el.addEventListener('change', function () { if ((el.value === '' || /^\d{4}\/\d{2}\/\d{2}$/.test(el.value)) && el.value !== v0) submitFlt(false); });
  });
  q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { if (q.value !== q0) submitFlt(true); }, 500); });
  try { if (sessionStorage.getItem('lst.refocus')) { sessionStorage.removeItem('lst.refocus'); openF(true, false); q.focus(); q.setSelectionRange(q.value.length, q.value.length); } } catch (e) {}

  function setBtn(id, on) { var b = $(id); if (b) b.classList.toggle('lst-dis', !on); }
  function select(r) {
    rows().forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (!r) return;
    r.classList.add('is-sel'); r.scrollIntoView({ block: 'nearest' });
    var d = r.dataset;
    setBtn('#bOpen', true); setBtn('#bPrint', !!d.print); setBtn('#bEdit', !!d.edit); setBtn('#bPost', !!d.post); setBtn('#bCancel', !!d.cancel); setBtn('#bRev', !!d.reverse);
  }
  rows().forEach(function (r) { r.addEventListener('click', function () { select(r); }); r.addEventListener('dblclick', function () { location.href = r.dataset.href; }); });
  function act(url, msg, reason) {
    if (!url) return; var f = $('#fAct'), rs = $('#fReason'); rs.disabled = true;
    if (reason) { var t = window.prompt(msg + '\nسبب الإلغاء (5 أحرف على الأقل):'); if (!t || t.trim().length < 5) return; rs.value = t.trim(); rs.disabled = false; }
    else if (msg && !window.confirm(msg)) return;
    f.action = url; f.submit();
  }
  var on = function (id, fn) { var b = $(id); if (b) b.addEventListener('click', fn); };
  on('#bOpen', function () { if (cur) location.href = cur.dataset.href; });
  on('#bEdit', function () { if (cur && cur.dataset.edit) location.href = cur.dataset.edit; });
  on('#bPrint', function () { if (cur && cur.dataset.print) window.open(cur.dataset.print, '_blank'); });
  on('#bPost', function () { if (cur) act(cur.dataset.post, 'ترحيل القيد ' + cur.dataset.no + '؟'); });
  on('#bCancel', function () { if (cur) act(cur.dataset.cancel, 'إلغاء المسودة ' + cur.dataset.no + '؟', true); });
  on('#bRev', function () { if (cur) act(cur.dataset.reverse, 'إنشاء قيد عكسي للقيد ' + cur.dataset.no + ' وترحيله فورًا؟ لا يمكن التراجع.'); });
  on('#bImp', function () { $('#dlgImp').hidden = false; });
  function closeAll() { $$('.vd').forEach(function (d) { d.hidden = true; }); }
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', closeAll); });
  $$('.vd').forEach(function (d) { d.addEventListener('mousedown', function (e) { if (e.target === d) closeAll(); }); });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeAll(); return; }
    if ($$('.vd').some(function (d) { return !d.hidden; })) return;
    var t = e.target, typing = t && t.matches && t.matches('input:not([type=checkbox]),textarea,select');
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') { e.preventDefault(); openF(true); q.focus(); return; }
    if (e.altKey && e.key.toLowerCase() === 'f') { e.preventDefault(); openF($('#lst-fpanel').hidden); return; }
    if (typing) return;
    var rs = rows(), i = rs.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(rs[Math.min(rs.length - 1, i + 1)]); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); select(rs[Math.max(0, i - 1)]); }
    else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && cur) { e.preventDefault(); location.href = cur.dataset.href; }
    else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p' && cur && cur.dataset.print) { e.preventDefault(); window.open(cur.dataset.print, '_blank'); }
    else if (e.key === 'Insert' && $('#bNew')) { e.preventDefault(); location.href = $('#bNew').href; }
    else if (e.key === 'F3' && cur && cur.dataset.edit) { e.preventDefault(); location.href = cur.dataset.edit; }
    else if (e.key === 'F9' && cur && cur.dataset.post) { e.preventDefault(); act(cur.dataset.post, 'ترحيل القيد ' + cur.dataset.no + '؟'); }
    else if (e.key === 'Delete' && cur && cur.dataset.cancel) { e.preventDefault(); act(cur.dataset.cancel, 'إلغاء المسودة ' + cur.dataset.no + '؟', true); }
  });
  if (rows()[0]) select(rows()[0]);
});
</script>
@endpush
