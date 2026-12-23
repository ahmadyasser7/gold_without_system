@extends('v2.layouts.gk')
{{-- V2 · تفاصيل الأصل وجدول الإهلاك. المتغيرات: $asset $movementJournalEntries --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $configured = $asset->accumulated_depreciation_account_id && $asset->depreciation_expense_account_id;
    $accum = $asset->accumulatedDepreciation(); $remaining = $asset->remainingDepreciableAmount(); $annual = $asset->annualDepreciationAmount(); $next = $asset->nextDepreciationAmount();
    $canDep = current_employee_can_route('assets.depreciations.store'); $canPost = current_employee_can_route('assets.depreciations.post'); $canEdit = current_employee_can_route('assets.update');
    $canAdd = $canDep && $configured && $remaining > 0;
@endphp
@include('v2.accounting.reports._rcss')
@push('head')<style>.gk-root .rp-t td.w{white-space:normal}.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,440px);box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .vd .b{padding:12px 16px;display:grid;gap:8px}.gk-root .vd .b textarea{width:100%;box-sizing:border-box;height:54px;border:1px solid #c9d2e0;border-radius:3px;padding:6px 8px;font:inherit;font-size:13px}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}</style>@endpush
@section('title', 'الأصل — '.$asset->name)
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('assets.index') }}" class="cmp-bar__page">الأصول الثابتة</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">{{ $asset->name }}</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">{{ $asset->name }}</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        @if ($canEdit)<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit" href="{{ route('assets.index', ['edit' => $asset->id]) }}">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>@endif
        <a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('assets.index') }}">القائمة <kbd class="dv-k" dir="ltr">Esc</kbd></a>
        @if ($canAdd)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bDep"><i data-ic="plus" data-s="18" data-w="2"></i>مسودة إهلاك <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <div class="rp-kpis">
    <div class="rp-kpi"><small>تكلفة الأصل</small><b class="mono">{{ $fmt($asset->cost) }}</b></div>
    <div class="rp-kpi"><small>القيمة المتبقية</small><b class="mono">{{ $fmt($asset->residual_value) }}</b></div>
    <div class="rp-kpi"><small>القيمة القابلة للإهلاك</small><b class="mono">{{ $fmt($asset->depreciableBase()) }}</b></div>
    <div class="rp-kpi"><small>مجمع الإهلاك المرحّل</small><b class="mono">{{ $fmt($accum) }}</b></div>
    <div class="rp-kpi ok"><small>صافي القيمة الدفترية</small><b class="mono">{{ $fmt($asset->netBookValue()) }}</b></div>
  </div>
  <div class="rp-card" style="padding:8px 14px;display:flex;flex-wrap:wrap;gap:6px 24px;font-size:13px">
    <span>تاريخ الشراء: <b class="mono">{{ $asset->purchase_date->format('Y/m/d') }}</b></span>
    <span>العمر: <b>{{ $num($asset->useful_life_years) }} سنة</b></span><span>النسبة: <b>{{ $num($asset->depreciation_rate) }}٪</b></span>
    <span>حساب الأصل: <b>{{ $asset->accountingAccount?->name_ar ?? '—' }}</b></span><span>مجمع الإهلاك: <b>{{ $asset->accumulatedDepreciationAccount?->name_ar ?? '—' }}</b></span><span>مصروف الإهلاك: <b>{{ $asset->depreciationExpenseAccount?->name_ar ?? '—' }}</b></span>
    <span>الدفع من: <b>{{ $asset->cashAccount?->name ?? '—' }}</b></span>
    @if ($asset->journalEntry)<span>قيد الشراء: <a class="mono" href="{{ route('accounting.journal-entries.show', $asset->journalEntry) }}">{{ $asset->journalEntry->entry_no }}</a></span>@endif
  </div>
  @if (! $configured)<div class="rp-alert">اربط حساب مجمع الإهلاك وحساب المصروف من تعديل الأصل أولًا.</div>
  @elseif ($remaining <= 0)<div class="rp-alert ok">اكتمل الإهلاك ووصل الأصل إلى قيمته المتبقية {{ $fmt($asset->residual_value) }} ر.س.</div>
  @else<div class="rp-alert blu">الإهلاك السنوي المحسوب <b>{{ $fmt($annual) }}</b> ر.س@if ($next < $annual) · القسط القادم <b>{{ $fmt($next) }}</b> ر.س (المتبقي أقل من القسط السنوي)@endif</div>@endif

  <section class="rp-card"><h3 class="rp-h">جدول الإهلاك <span class="dim">· {{ $asset->depreciations->count() }}</span></h3>
    <table class="rp-t"><thead><tr><th>السنة</th><th>التاريخ</th><th class="e">المبلغ (ر.س)</th><th>الحالة</th><th>رقم القيد</th><th>أنشأها / رحّلها</th><th></th></tr></thead><tbody>
      @forelse ($asset->depreciations as $d)
        <tr><td class="mono">{{ $d->period_year }}</td><td class="mono">{{ $d->depreciation_date->format('Y/m/d') }}</td><td class="e mono">{{ $fmt($d->amount) }}</td>
          <td><span class="ui-chip ui-chip--{{ $d->status === 'posted' ? 'done' : 'wait' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $d->status === 'posted' ? 'مرحَّل' : 'مسودة' }}</span></td>
          <td>@if ($d->journalEntry)<a class="mono" href="{{ route('accounting.journal-entries.show', $d->journalEntry) }}">{{ $d->journalEntry->entry_no }}</a>@else —@endif</td>
          <td>{{ $d->createdBy?->name ?? '—' }}@if ($d->postedBy) <span class="dim">/ {{ $d->postedBy->name }}</span>@endif</td>
          <td>@if ($d->status === 'draft' && $canPost)<form method="POST" action="{{ route('assets.depreciations.post', [$asset, $d]) }}" onsubmit="return confirm('سيتم ترحيل قيد الإهلاك ولا يمكن التراجع. متابعة؟')" style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--soft" type="submit">ترحيل</button></form>@elseif ($d->posted_at)<span class="dim">رُحِّل {{ $d->posted_at->format('Y/m/d') }}</span>@endif</td></tr>
      @empty<tr><td colspan="7" class="dim" style="text-align:center;padding:14px">لا توجد قيود إهلاك بعد.</td></tr>@endforelse
    </tbody></table></section>

  <section class="rp-card"><h3 class="rp-h">سجل حركات الأصل <span class="dim">· {{ $asset->movements->count() }}</span></h3>
    <table class="rp-t"><thead><tr><th>التاريخ</th><th>الحركة</th><th class="e">القيمة السابقة</th><th class="e">القيمة الجديدة</th><th class="e">الفرق</th><th>السبب</th><th>الموظف</th><th>القيود</th></tr></thead><tbody>
      @forelse ($asset->movements as $m)
        @php $old = data_get($m->old_values, 'cost'); $new = data_get($m->new_values, 'cost'); @endphp
        <tr><td class="mono">{{ $m->movement_date->format('Y/m/d') }}</td><td>{{ $m->typeLabel() }}</td><td class="e mono">{{ $old !== null ? $fmt($old) : '—' }}</td><td class="e mono">{{ $new !== null ? $fmt($new) : '—' }}</td><td class="e mono">{{ (float) $m->amount > 0 ? $fmt($m->amount) : '—' }}</td><td class="w">{{ $m->reason ?: '—' }}</td><td>{{ $m->createdBy?->name ?? '—' }}</td>
          <td>@forelse ($m->journal_entry_ids ?? [] as $eid)@if ($en = $movementJournalEntries->get($eid))<a class="mono" href="{{ route('accounting.journal-entries.show', $en) }}">{{ $en->entry_no }}</a> @endif @empty — @endforelse</td></tr>
      @empty<tr><td colspan="8" class="dim" style="text-align:center;padding:14px">لا توجد حركات مسجلة.</td></tr>@endforelse
    </tbody></table></section>
</div>

@if ($canAdd)
<div class="vd" id="dlgDep" hidden>
  <form method="POST" action="{{ route('assets.depreciations.store', $asset) }}">@csrf
    <h3>مسودة إهلاك — {{ $asset->name }}</h3>
    <div class="b"><div><label style="font-size:12.5px;display:block;margin-bottom:3px">تاريخ الإهلاك <b style="color:#c4293a">*</b></label><input class="rp-in mono" type="text" name="depreciation_date" id="d-date" placeholder="yyyy/mm/dd" required style="width:100%"></div>
      <div><label style="font-size:12.5px;display:block;margin-bottom:3px">ملاحظات</label><textarea name="notes" maxlength="1000"></textarea></div>
      <p class="dim" style="margin:0">القسط المتوقع: <b class="mono">{{ $fmt($next) }}</b> ر.س — يُرحَّل لاحقًا من الجدول.</p></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">إنشاء المسودة</button><button class="ui-btn ui-btn--plain" type="button" id="dX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> القائمة</span>@if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif @if ($canAdd)<span><kbd dir="ltr">Ins</kbd> مسودة إهلاك</span>@endif @endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); };
  @if (session('status')) GkUi.toast(@json(session('status')), 3000); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  var dlg = $('#dlgDep');
  function today() { var d = new Date(); return d.getFullYear() + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + ('0' + d.getDate()).slice(-2); }
  function open() { if (!dlg) return; $('#d-date').value = today(); dlg.hidden = false; $('#d-date').focus(); }
  if (dlg) { $('#bDep').addEventListener('click', open); $('#dX').addEventListener('click', function () { dlg.hidden = true; });
    $('#d-date').addEventListener('input', function () { var el = this, d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    dlg.querySelector('form').addEventListener('submit', function () { $('#d-date').value = $('#d-date').value.replace(/\//g, '-'); }); }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (dlg && !dlg.hidden) { dlg.hidden = true; return; } location.href = $('#bBack').href; return; } if (dlg && !dlg.hidden) return;
    if (e.key === 'Insert' && dlg) { e.preventDefault(); open(); } else if (e.key === 'F3' && $('#bEdit')) { e.preventDefault(); location.href = $('#bEdit').href; }
  });
});
</script>
@endpush
