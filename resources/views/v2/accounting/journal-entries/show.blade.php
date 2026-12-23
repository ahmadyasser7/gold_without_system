@extends('v2.layouts.gk')
{{-- V2 · عرض القيد. المتغيرات: $journalEntry (مع lines.account وعلاقاته) --}}
@php
    $je = $journalEntry;
    $rp = 'accounting.journal-entries.';
    $can = fn ($a) => current_employee_can_route($rp.$a);
    $fmt = fn ($n) => number_format((float) $n, 2);
    $td = (float) $je->lines->sum('debit'); $tc = (float) $je->lines->sum('credit'); $diff = $td - $tc; $unbal = abs($diff) > 0.01;
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    [$sl, $st] = $je->is_imbalance_exception ? ['استثناء معتمد', 'alert'] : ($stl[$je->status] ?? [$je->status, 'neutral']);
    $manualDraft = $je->isManualEntry() && $je->status === 'draft' && ! $je->reversal_of_entry_id;
    $canEdit = $can('edit') && $manualDraft;
    $canPost = $can('post') && $je->status === 'draft' && ! $unbal;
    $canCancel = $can('cancel') && $je->status === 'draft';
    $canReverse = $can('reverse') && $je->isManualEntry() && $je->status === 'posted' && ! $je->reversal_of_entry_id && ! $je->reversedBy;
    $canPrint = $can('print');
@endphp

@push('head')
<style>
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0!important}
.gk-root .cmp-sub.js-page,.gk-root #page{margin:0!important;border-radius:0!important;max-width:none!important;flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column;padding:10px 12px;gap:8px;overflow:auto}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .js-card{background:#fff;border:1px solid var(--c-line);border-radius:6px}
.gk-root .js-top{display:flex;flex-wrap:wrap;align-items:center;gap:8px 18px;padding:9px 14px}
.gk-root .js-top h2{margin:0;font-size:15px}
.gk-root .js-top .k{font-size:11.5px;color:#666}.gk-root .js-top .v{font-size:13px;font-weight:600}
.gk-root .js-grid{display:grid;grid-template-columns:minmax(0,1fr) 260px;gap:8px;align-items:start}
.gk-root .js-alert{padding:8px 12px;border-radius:5px;font-size:13px;border:1px solid}
.gk-root .js-alert.red{background:#fdecee;border-color:#f0b4bb;color:#8a1a28}.gk-root .js-alert.amb{background:#fff7e0;border-color:#f0d58c;color:#7a5600}.gk-root .js-alert.blu{background:#eaf1ff;border-color:#b6ccf5;color:#1d3f8a}
.gk-root .js-t{width:100%;border-collapse:collapse}.gk-root .js-t th{height:24px;font-size:12.5px;font-weight:600;text-align:right;padding:0 10px;background:#eef3f4;border-bottom:1px solid var(--c-line)}
.gk-root .js-t td{height:23px;padding:0 10px;border-bottom:1px solid #eef1f5;font-size:13px}.gk-root .js-t tfoot td{font-weight:700;background:#f6f8fa;height:24px}
.gk-root .js-t .e{text-align:left}
.gk-root .js-side dl{margin:0;padding:8px 12px;display:grid;gap:7px}.gk-root .js-side dt{font-size:11.5px;color:#666}.gk-root .js-side dd{margin:0;font-size:13px;font-weight:600}
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}
.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,460px);box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}
.gk-root .vd .b{padding:12px 16px}.gk-root .vd .b textarea{width:100%;box-sizing:border-box;height:70px;border:1px solid #c9d2e0;border-radius:3px;padding:6px 8px;font:inherit;font-size:13px}
.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
</style>
@endpush

@section('title', 'قيد '.$je->entry_no)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($rp.'index') }}" class="cmp-bar__page">القيود اليومية</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page mono" aria-current="page">{{ $je->entry_no }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">قيد {{ $je->entry_no }}</span><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if ($canEdit)<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" href="{{ route($rp.'edit', $je) }}">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>@endif
          @if ($canReverse)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bRev">عكس القيد</button>@endif
          @if ($canPrint)<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrint" href="{{ route($rp.'print', $je) }}" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>@endif
          @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bCancel">إلغاء المسودة <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
          <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route($rp.'index') }}">القائمة <kbd class="dv-k" dir="ltr">Esc</kbd></a>
          @if ($canPost)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bPost">ترحيل القيد <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub js-page" id="page">
  <section class="js-card js-top">
    <h2 class="mono">{{ $je->entry_no }}</h2>
    <span><span class="k">التاريخ</span> <span class="v mono">{{ $je->entry_date->format('Y/m/d') }}</span></span>
    <span><span class="k">المصدر</span> <span class="v">{{ $je->sourceLabel() }}</span></span>
    @if ($je->reversalOf)<span class="v">عكس للقيد <a class="mono" href="{{ route($rp.'show', $je->reversalOf) }}">{{ $je->reversalOf->entry_no }}</a></span>@endif
    @if ($je->reversedBy)<span class="v">مُعكوس بالقيد <a class="mono" href="{{ route($rp.'show', $je->reversedBy) }}">{{ $je->reversedBy->entry_no }}</a></span>@endif
    @if ($je->description)<span style="flex:1"><span class="k">البيان</span> <span class="v">{{ $je->description }}</span></span>@endif
  </section>

  @if ($je->status === 'canceled')
    <div class="js-alert red"><b>هذه المسودة ملغاة.</b> {{ $je->cancellation_reason }}<br><small>ألغاها {{ $je->canceledBy?->name ?: 'مستخدم النظام' }}@if ($je->canceled_at) — {{ $je->canceled_at->format('Y/m/d H:i') }}@endif</small></div>
  @endif
  @if ($je->status === 'draft' && $unbal)
    <div class="js-alert red"><b>المسودة غير متوازنة.</b> الفرق الحالي {{ $fmt($diff) }}. لا يمكن ترحيلها؛ عدّل الأسطر حتى يتساوى المدين والدائن.</div>
  @elseif ($je->is_imbalance_exception)
    <div class="js-alert amb"><b>استثناء عدم توازن معتمد.</b> {{ $je->imbalance_exception_reason }}<br><small>الفرق: {{ $fmt($je->imbalance_exception_difference) }} — اعتمده {{ $je->imbalanceExceptionApprovedBy?->name ?: '—' }}</small></div>
  @endif
  @if ($je->status !== 'canceled' && ! $je->isManualEntry() && $je->status !== 'draft')
    <div class="js-alert blu">قيد آلي من «{{ $je->sourceLabel() }}» — للقراءة فقط. يُصحَّح بتعديل المستند المصدر أو بعكس أثره منه.</div>
  @endif

  <div class="js-grid">
    <section class="js-card" style="overflow:hidden">
      <table class="js-t" id="grid">
        <thead><tr><th style="width:34px">#</th><th>الحساب</th><th>بيان السطر</th><th class="e" style="width:130px">مدين (ر.س)</th><th class="e" style="width:130px">دائن (ر.س)</th></tr></thead>
        <tbody>
          @foreach ($je->lines as $l)
            <tr><td class="mono">{{ $loop->iteration }}</td><td><span class="mono" style="color:#666">{{ $l->account->code }}</span> · {{ $l->account->name_ar }}</td><td>{{ $l->description ?: '—' }}</td><td class="e mono">{{ $l->debit > 0 ? $fmt($l->debit) : '—' }}</td><td class="e mono">{{ $l->credit > 0 ? $fmt($l->credit) : '—' }}</td></tr>
          @endforeach
        </tbody>
        <tfoot><tr><td colspan="3">الإجمالي ({{ $je->lines->count() }} أسطر)@if (! $unbal) · <span style="color:#16856b">متوازن ✓</span>@else · <span style="color:#c4293a">الفرق {{ $fmt($diff) }}</span>@endif</td><td class="e mono">{{ $fmt($td) }}</td><td class="e mono">{{ $fmt($tc) }}</td></tr></tfoot>
      </table>
    </section>
    <aside class="js-card js-side"><dl>
      <div><dt>الفترة المحاسبية</dt><dd>{{ $je->period->name ?? '—' }}</dd></div>
      <div><dt>أنشأه</dt><dd>{{ $je->createdBy->name ?? '—' }}</dd></div>
      <div><dt>{{ $je->status === 'posted' ? 'رحّله' : 'الترحيل' }}</dt><dd>@if ($je->status === 'posted'){{ $je->postedBy->name ?? '—' }} — <span class="mono">{{ $je->posted_at?->format('Y/m/d H:i') }}</span>@else — @endif</dd></div>
    </dl></aside>
  </div>
</div>

@if ($canCancel)
<div class="vd" id="dlgCancel" hidden>
  <form method="POST" action="{{ route($rp.'cancel', $je) }}">@csrf @method('PATCH')
    <h3>إلغاء مسودة القيد {{ $je->entry_no }}</h3>
    <div class="b"><p class="lst-dim" style="margin:0 0 6px">يتحوّل القيد إلى «ملغى» ولا يمكن تعديله أو ترحيله، ولا يُنشأ قيد عكسي.</p><label style="font-size:12.5px;display:block;margin-bottom:3px">سبب الإلغاء</label><textarea name="cancellation_reason" required minlength="5" maxlength="2000" id="cReason"></textarea></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">تأكيد الإلغاء</button><button class="ui-btn ui-btn--plain" type="button" id="cX">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
<form method="POST" id="fAct" action="#" hidden>@csrf @method('PATCH')</form>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Esc</kbd> القائمة</span>
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endif
  @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء المسودة</span>@endif
  @if ($canPrint)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2800); @endif
  @if ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  function act(url, msg) { if (msg && !window.confirm(msg)) return; var f = $('#fAct'); f.action = url; f.submit(); }
  var dc = $('#dlgCancel');
  function openCancel() { if (dc) { dc.hidden = false; $('#cReason').focus(); } }
  var P = @json($canPost ? route($rp.'post', $je) : ''), R = @json($canReverse ? route($rp.'reverse', $je) : '');
  var on = function (id, fn) { var b = $(id); if (b) b.addEventListener('click', fn); };
  on('#bPost', function () { act(P, 'ترحيل القيد {{ $je->entry_no }}؟'); });
  on('#bRev', function () { act(R, 'إنشاء قيد عكسي لهذا القيد وترحيله فورًا؟ لا يمكن التراجع.'); });
  on('#bCancel', openCancel); on('#cX', function () { dc.hidden = true; });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (dc && !dc.hidden) { dc.hidden = true; return; } location.href = $('#bBack').href; return; }
    if (dc && !dc.hidden) return;
    if (e.key === 'F9' && P) { e.preventDefault(); act(P, 'ترحيل القيد {{ $je->entry_no }}؟'); }
    else if (e.key === 'F3' && $('#bEdit')) { e.preventDefault(); location.href = $('#bEdit').href; }
    else if (e.key === 'Delete' && dc) { e.preventDefault(); openCancel(); }
    else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p' && $('#bPrint')) { e.preventDefault(); window.open($('#bPrint').href, '_blank'); }
  });
});
</script>
@endpush
